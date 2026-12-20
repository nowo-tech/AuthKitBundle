<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Mfa;

use DateTimeImmutable;
use LogicException;
use Nowo\AuthKitBundle\Entity\MfaCredential;
use Nowo\AuthKitBundle\Mfa\Event\MfaChallengeFailedEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaDisabledEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaEnabledEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaLockedOutEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaRecoveryCodesRegeneratedEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaRecoveryCodeUsedEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaResetByAdminEvent;
use Nowo\AuthKitBundle\Mfa\Event\MfaTrustedDevicesForgottenEvent;
use Nowo\AuthKitBundle\Mfa\Totp\Totp;
use Nowo\AuthKitBundle\Port\Internal\MfaPolicyInterface;
use Nowo\AuthKitBundle\Port\Ports;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use Nowo\AuthKitBundle\Webauthn\WebauthnErasure;
use Nowo\AuthKitBundle\Webauthn\WebauthnManager;
use Nowo\UserKitBundle\Sessions\Model\RevocationReason;
use Nowo\UserKitBundle\Sessions\UserSessionManager;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
use Symfony\Component\Security\Core\User\UserInterface;

use function array_intersect;
use function array_map;
use function count;
use function get_debug_type;
use function in_array;
use function is_array;
use function is_int;
use function is_string;
use function method_exists;
use function preg_match;
use function sprintf;

/**
 * Public API of the second factor (1.34): status, enrolment, code checks (rate limits, lockout, replay), disable,
 * recovery codes, trusted devices, admin reset, requirement and grace. Every write dispatches its audit event after
 * the write. UserKit sessions (optional): disabling / re-enrolling signs the user's other sessions out and an admin
 * reset signs every session out, both with the remember-me epoch (D-M4). Stateless (worker safe).
 */
final readonly class MfaManager
{
    /**
     * @param ContainerInterface|null $policies `mfa.policy` services by profile name
     */
    public function __construct(
        private ProfileRegistry $profiles,
        private MfaStore $store,
        private MfaOwnerResolver $owners,
        private ClockInterface $clock,
        private AuthKitAttemptLimiter $limiter,
        private ?RoleHierarchyInterface $roleHierarchy = null,
        private ?EventDispatcherInterface $dispatcher = null,
        private ?ContainerInterface $policies = null,
        private ?UserSessionManager $sessions = null,
        private LoggerInterface $logger = new NullLogger(),
        private ?WebauthnManager $passkeys = null,
        private ?WebauthnErasure $passkeyErasure = null,
        private ?AuthKitConfigProviderInterface $settings = null,
    ) {
    }

    /**
     * MFA-enabled profile of a user (by its class), or null when the user cannot have MFA.
     */
    public function profileFor(UserInterface $user): ?ProfileSettings
    {
        $profile = $this->profiles->resolveForObject($user);

        return $profile instanceof ProfileSettings && $profile->mfaEnabled() ? $profile : null;
    }

    /**
     * An MFA-enabled profile by name.
     *
     * @throws LogicException when the profile does not exist or has MFA off
     */
    public function profileNamed(string $name): ProfileSettings
    {
        $profile = $this->profiles->getByName($name);
        if (!$profile->mfaEnabled()) {
            throw new LogicException(sprintf('The AuthKit profile "%s" has mfa.enabled: false.', $name));
        }

        return $profile;
    }

    /**
     * Whether the user has TOTP on (the authenticator-app factor; see {@see self::hasSecondFactor()} for any factor).
     */
    public function isEnabled(UserInterface $user): bool
    {
        return $this->credential($user)?->isEnabled() === true;
    }

    /**
     * Whether the user has any second factor (2.4.0): TOTP, or a passkey when the profile sets `webauthn.mfa` (a passkey
     * then satisfies a required second factor and is offered on the challenge page).
     */
    public function hasSecondFactor(UserInterface $user): bool
    {
        return $this->isEnabled($user) || $this->passkeys?->hasSecondFactor($user) === true;
    }

    public function status(UserInterface $user): ?MfaStatus
    {
        $profile = $this->profileFor($user);
        if (!$profile instanceof ProfileSettings) {
            return null;
        }
        $credential = $this->credential($user);
        $enabled    = $credential instanceof MfaCredential && $credential->isEnabled() ? $credential : null;
        $required   = $this->requirement($user) === MfaRequirement::Required;

        return new MfaStatus(
            $profile->name,
            $enabled instanceof MfaCredential,
            $enabled?->getEnabledAt(),
            $enabled instanceof MfaCredential ? $this->store->unusedRecoveryCodes($enabled) : 0,
            $enabled instanceof MfaCredential ? $this->store->devices($enabled, $this->now()) : [],
            $required,
            $required && !$enabled instanceof MfaCredential ? $this->graceEndsAt($profile, $credential) : null,
            ConfiguredAuthKitConfigProvider::resolve($this->settings, $profile)->mfaRecoveryCodesLowWarning(),
        );
    }

    /**
     * Whether the user must have MFA: `mfa.required_roles` (role hierarchy aware), then the `mfa.policy` service.
     */
    public function requirement(UserInterface $user): MfaRequirement
    {
        $profile = $this->profileFor($user);
        if (!$profile instanceof ProfileSettings) {
            return MfaRequirement::Optional;
        }
        $required = $this->requiredRoles($profile);
        if ($required !== []) {
            $roles = $this->roleHierarchy?->getReachableRoleNames($user->getRoles()) ?? $user->getRoles();
            if (array_intersect($required, $roles) !== []) {
                return MfaRequirement::Required;
            }
        }
        if ($this->policies?->has($profile->name) === true) {
            // The port through its gate.
            $service = $this->policies->get($profile->name);
            $policy  = Ports::mfaPolicy($service);
            if (!$policy instanceof MfaPolicyInterface) {
                // Audit NV-L4: fail closed. 1.45 fell back to "optional" (the build already refuses a class known before
                // compilation; this covers factory services).
                throw new LogicException(sprintf('The mfa.policy service of the AuthKit profile "%s" (%s) must implement "%s".', $profile->name, get_debug_type($service), MfaRequirementPolicyInterface::class));
            }

            return $policy->requirement($user, $profile->name);
        }

        return MfaRequirement::Optional;
    }

    /**
     * The `mfa.required_roles` of a profile. 2.14.3 (audit ZNP-L2): an env entry is only checked at run time; one that
     * resolved to "" or to a name that is not `ROLE_*` is skipped with an error log (it matches no user, so the role it
     * was meant to be no longer requires MFA until the variable is fixed). Not "everyone": that would force every user
     * to enrol, and lock out after the grace period, on a typo.
     *
     * @return list<string>
     */
    private function requiredRoles(ProfileSettings $profile): array
    {
        $required = [];
        foreach (is_array($profile->mfa['required_roles'] ?? null) ? $profile->mfa['required_roles'] : [] as $role) {
            if (is_string($role) && preg_match('/^ROLE_[A-Z0-9_]+$/', $role) === 1) {
                $required[] = $role;

                continue;
            }
            $this->logger->error('An mfa.required_roles entry is not a ROLE_* name and is ignored; fix the variable it comes from.', ['profile' => $profile->name, 'role' => is_string($role) ? $role : get_debug_type($role)]);
        }

        return $required;
    }

    /**
     * A required user without MFA whose grace period is over must enrol before signing in. Starts the grace period at
     * the first such check (the first sign-in after the requirement appeared).
     */
    public function mustEnrolNow(UserInterface $user): bool
    {
        $profile = $this->profileFor($user);
        if (!$profile instanceof ProfileSettings) {
            return false;
        }
        $owner = $this->owners->resolve($user);
        if (!$owner instanceof MfaOwner) {
            // A user that cannot have MFA (composite, empty or over-long id; REQ-SEC-006 1.47.0: an id refused as a key)
            // must not sign in with the first factor alone when MFA is required (audit OG-3: it failed open before 1.47.0),
            // nor when it enrolled under a now refused id: the enrolment step refuses it, so the sign-in stays closed
            // until the host fixes the identifier.
            $refused = $this->owners->refusedReference($user);
            if ($this->requirement($user) === MfaRequirement::Required
                || ($refused !== null && $this->store->hasEnabledCredentialFor($profile->name, $refused[0], $refused[1]))) {
                $this->logger->warning('MFA is required or was enrolled, but this user has no usable MFA owner id; the sign-in stays closed.', ['profile' => $profile->name]);

                return true;
            }

            return false;
        }
        if ($this->requirement($user) !== MfaRequirement::Required) {
            return false;
        }
        if ($this->passkeys?->hasSecondFactor($user) === true) {
            // 2.4.0: a passkey is the required second factor.
            return false;
        }
        try {
            $credential = $this->store->credentialOrNew($profile->name, $owner, $this->now());
        } catch (MfaUnavailableException) {
            // A look-alike owner's row blocks this user's credential (folding unique key): fail closed at the setup step,
            // which shows the refusal instead of an error page.
            return true;
        }
        if ($credential->isEnabled()) {
            return false;
        }
        if (!$credential->getRequiredSince() instanceof DateTimeImmutable) {
            // 1.50.0: under the credential's lock (an enrolment or reset may be running).
            $credential = $this->store->locked($credential, function (MfaCredential $locked): MfaCredential {
                if (!$locked->getRequiredSince() instanceof DateTimeImmutable) {
                    $locked->markRequiredSince($this->now(), $this->now());
                }

                return $locked;
            }) ?? $credential;
        }

        return !$this->graceEndsAt($profile, $credential) instanceof DateTimeImmutable;
    }

    /**
     * A fresh secret for an enrolment (kept in the session by the caller until confirmed, never stored before).
     */
    public function newSecret(): string
    {
        return Totp::generateSecret();
    }

    /**
     * The `otpauth://` URI of an enrolment QR code. Never log, flash or cache it.
     */
    public function provisioningUri(UserInterface $user, string $secret): string
    {
        $profile = $this->requireProfile($user);

        return $this->totp($profile)->provisioningUri($this->issuer($profile) ?? 'App', $user->getUserIdentifier(), $secret);
    }

    /**
     * The name authenticator apps show for this profile (`mfa.issuer`, 2.11: from the settings port, asked now); null
     * when the profile has none.
     */
    public function issuer(ProfileSettings $profile): ?string
    {
        return ConfiguredAuthKitConfigProvider::resolve($this->settings, $profile)->mfaIssuer();
    }

    /**
     * Confirms an enrolment: the code must match `$secret`; MFA is turned on (replacing a previous secret and its
     * trusted devices), recovery codes are generated and returned once (display form). Null when the code is wrong.
     *
     * @return list<string>|null
     */
    public function enable(UserInterface $user, string $secret, string $code, ?Request $request = null): ?array
    {
        $profile = $this->requireProfile($user);
        // 1.47.0 (REQ-SEC-006): a user without a usable owner id is refused with an exception the enrolment pages turn
        // into a message (1.46 threw a LogicException, an error page).
        $owner = $this->owners->resolve($user) ?? throw new MfaUnavailableException('This user cannot have MFA: its identifier is not a usable MFA owner id.');
        // 2.14.3 (audit ZNL-I4): no enrolment while the recovery codes have no key.
        $key  = $this->hashSecret($profile) ?? throw new MfaUnavailableException('MFA cannot be set up now: mfa.hash_secret is empty.');
        $step = $this->totp($profile)->verify($secret, $code, $this->now()->getTimestamp());
        if ($step === null) {
            return null;
        }
        $credential = $this->store->credentialOrNew($profile->name, $owner, $this->now());
        // 1.50.0 (Beacon spec 239): the secret, the recovery codes and the trusted devices change in one unit of work under
        // the credential's lock: a concurrent disabling or second enrolment runs before or after it, never in between.
        // @igor-ignore - A unit of work run at once and not kept (AuthKit's transaction runner).
        $enrolment = $this->store->locked($credential, function (MfaCredential $locked) use ($profile, $secret, $step, $key): array {
            $reEnrolled = $locked->isEnabled();
            // @igor-ignore - A Doctrine entity of this request, not a shared service.
            $locked->enable($secret, $step, $this->now());

            return [$reEnrolled, $this->newRecoveryCodes($profile, $locked, $key), $reEnrolled ? $this->store->deleteDevices($locked) : []];
        }) ?? throw new MfaUnavailableException('The MFA credential was removed meanwhile; try again.');
        [$reEnrolled, $codes, $deviceIds] = $enrolment;
        if ($reEnrolled) {
            $this->devicesForgotten($profile, $user, 're_enrolled', $deviceIds);
            $this->signOutOthers($user, $request);
        }
        $this->dispatch(new MfaEnabledEvent($profile->name, $user));
        $this->logger->info('MFA enabled.', ['profile' => $profile->name, 'owner' => $owner->key()]);

        return $codes;
    }

    /**
     * Checks a code (TOTP, or a recovery code when it has the recovery format): rate limits per account and client
     * IP, replay protection, single-use recovery codes. Failures are counted and audited; reaching the account limit
     * dispatches {@see MfaLockedOutEvent}.
     *
     * @param string $context `challenge` (sign-in) or `step_up` (account page)
     */
    public function check(UserInterface $user, string $code, ?string $clientIp, string $context = 'challenge'): MfaCheck
    {
        $profile    = $this->requireProfile($user);
        $credential = $this->credential($user);
        $secret     = $credential?->getTotpSecret();
        if (!$credential instanceof MfaCredential || !$credential->isEnabled() || $secret === null) {
            return MfaCheck::Invalid;
        }
        $limits     = $profile->mfa['rate_limit'] ?? [];
        $accountKey = 'mfa:account:' . $profile->name . ':' . $credential->owner()->key();
        $ipKey      = 'mfa:ip:' . ($clientIp ?? 'unknown');
        $account    = $this->limit($limits, 'account', 10, 900);
        $ip         = $this->limit($limits, 'ip', 30, 900);
        // DD-M1: one attempt is consumed atomically (under the limiter lock) BEFORE the code is verified, so concurrent
        // guesses cannot all pass a check-then-act window.
        if (!$this->limiter->consume($accountKey, $account[0], $account[1]) || !$this->limiter->consume($ipKey, $ip[0], $ip[1])) {
            return MfaCheck::LockedOut;
        }
        $recovery = RecoveryCodes::normalize($code);
        $kind     = $recovery !== null ? 'recovery' : 'totp';
        $result   = $kind === 'recovery'
            ? $this->checkRecovery($profile, $user, $credential, (string) $recovery)
            : $this->checkTotp($profile, $credential, $secret, $code);
        if ($result->isValid()) {
            $this->limiter->reset($accountKey);
            // DD-I7: the per-IP key counts wrong codes only (a busy shared NAT is not locked out by valid sign-ins).
            $this->limiter->release($ipKey, $ip[1]);

            return $result;
        }
        $this->dispatch(new MfaChallengeFailedEvent($profile->name, $user, $kind, $context));
        if ($this->limiter->count($accountKey) === $account[0]) {
            $this->dispatch(new MfaLockedOutEvent($profile->name, $user));
            $this->logger->warning('MFA locked out after too many wrong codes.', ['profile' => $profile->name, 'owner' => $credential->owner()->key()]);
        }

        return MfaCheck::Invalid;
    }

    /**
     * Turns MFA off (the caller checked a current code): secret, recovery codes and trusted devices go, the user's
     * other sessions are signed out with the remember-me epoch (UserKit).
     */
    public function disable(UserInterface $user, ?Request $request = null): void
    {
        $profile    = $this->requireProfile($user);
        $credential = $this->credential($user);
        if (!$credential instanceof MfaCredential || !$credential->isEnabled()) {
            return;
        }
        $this->clear($profile, $user, $credential, 'disabled');
        $this->signOutOthers($user, $request);
        $this->dispatch(new MfaDisabledEvent($profile->name, $user));
        $this->logger->info('MFA disabled.', ['profile' => $profile->name, 'owner' => $credential->owner()->key()]);
    }

    /**
     * Administrator reset (lost device): clears the factor without revealing it, signs every session of the user out
     * with the remember-me epoch, and makes a required user enrol at the next sign-in (no grace, D-M5).
     */
    public function reset(UserInterface $user, UserInterface $actor): bool
    {
        $profile    = $this->requireProfile($user);
        $credential = $this->credential($user);
        if (!$credential instanceof MfaCredential || !$credential->isEnabled()) {
            return false;
        }
        // Grace 0 after a reset: the required user enrols at the next sign-in.
        $this->clear($profile, $user, $credential, 'reset', $actor->getUserIdentifier(), new DateTimeImmutable('@0'));
        $this->sessions?->revokeAll($user, $actor, RevocationReason::Admin);
        $this->dispatch(new MfaResetByAdminEvent($profile->name, $user, $actor));
        $this->logger->warning('MFA reset by an administrator.', ['profile' => $profile->name, 'owner' => $credential->owner()->key(), 'actor' => $actor->getUserIdentifier()]);

        return true;
    }

    /**
     * New recovery codes (the caller checked a current code), returned once in display form.
     *
     * @throws MfaUnavailableException while `mfa.hash_secret` is empty (2.14.3); the current codes are kept
     *
     * @return list<string>
     */
    public function regenerateRecoveryCodes(UserInterface $user): array
    {
        $profile    = $this->requireProfile($user);
        $credential = $this->credential($user);
        if (!$credential instanceof MfaCredential || !$credential->isEnabled()) {
            return [];
        }
        $key = $this->hashSecret($profile) ?? throw new MfaUnavailableException('New recovery codes cannot be made now: mfa.hash_secret is empty.');
        // 1.50.0: under the credential's lock, and only while it is still enabled.
        $codes = $this->store->locked($credential, fn (MfaCredential $locked): ?array => $locked->isEnabled() ? $this->newRecoveryCodes($profile, $locked, $key) : null);
        if ($codes === null) {
            return [];
        }
        $this->dispatch(new MfaRecoveryCodesRegeneratedEvent($profile->name, $user));

        return $codes;
    }

    /**
     * Forgets trusted devices of the user: one (`$publicId`) or all. Returns how many were forgotten. With reason
     * `user` and UserKit device ids, the sessions of those devices are signed out too (the caller's own session, from
     * `$request`, is kept).
     */
    public function forgetDevices(UserInterface $user, string $reason = 'user', ?string $publicId = null, ?Request $request = null): int
    {
        $profile    = $this->profileFor($user);
        $credential = $this->credential($user);
        if (!$profile instanceof ProfileSettings || !$credential instanceof MfaCredential) {
            return 0;
        }

        return $this->dropDevices($profile, $user, $credential, $reason, $publicId, $request);
    }

    /**
     * Deletes everything MFA knows about a user (account removal / personal data erasure), passkeys included (2.4.0;
     * since 2.4.1 whatever the passkey mode, audit ZBX-v-I2).
     */
    public function forgetUser(UserInterface $user): void
    {
        $credential = $this->personalDataCredential($user);
        if ($credential instanceof MfaCredential) {
            $this->store->delete($credential);
        }
        // 2.4.0 (audit ZBX-L3): the user's passkeys go too; since 2.4.1 (audit ZBX-v-I2) also while no profile enables
        // passkeys (the bundle wires $passkeyErasure whatever the mode; $passkeys alone is the 2.4.0 direct construction).
        ($this->passkeyErasure ?? $this->passkeys)?->forgetUser($user);
    }

    /**
     * Personal-data erasure (1.36): deletes the user's TOTP secret, recovery codes and trusted devices in **every**
     * profile, without flushing (inside UserKit's erasure transaction). Returns whether there was anything to delete.
     *
     * Rows are found by the owner reference (user class and id). When that id is the user identifier (an e-mail
     * natural key, or a user that is not a Doctrine entity), a host identity eraser that ran first has already changed
     * it: `$originalIdentifier` (UserKit's `ErasureRequest::identifier()`, captured before any eraser ran) is then looked
     * up as well. It is never used for surrogate ids, so it cannot reach another user's rows.
     *
     * Trust and natural keys (audit FH-I7 / FH-I8): pass only the identifier captured from **this** user before the
     * erasure started (UserKit's `PersonalDataEraser` does). It is trusted input: a wrong value deletes the MFA rows of
     * the user owning that identifier in the same class. The fallback assumes that the owner id **is** the user
     * identifier whenever the current id equals the current identifier (an e-mail natural key, a non-Doctrine user).
     * An entity keyed by another free-text field (e.g. `username`) whose identifier eraser sets the e-mail to exactly
     * that key would also erase `MfaOwner(class, original e-mail)`, i.e. another user only if one has that e-mail as
     * its primary key. Integer and UUID keys cannot match.
     */
    public function eraseUser(UserInterface $user, ?string $originalIdentifier = null): bool
    {
        $erased = false;
        foreach ($this->erasureOwners($user, $originalIdentifier) as $owner) {
            foreach ($this->store->credentialsOf($owner) as $credential) {
                $this->store->deleteWithoutFlush($credential);
                $erased = true;
            }
        }

        return $erased;
    }

    /**
     * Whether MFA keeps rows of the user in any profile (1.36, personal data), see {@see self::eraseUser()} (the same
     * trust rule for `$originalIdentifier`).
     */
    public function hasStoredCredentials(UserInterface $user, ?string $originalIdentifier = null): bool
    {
        foreach ($this->erasureOwners($user, $originalIdentifier) as $owner) {
            if ($this->store->credentialsOf($owner) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Personal-data export (1.36): what MFA keeps about the user, never the secret or the codes — enrolment date, method,
     * number of unused recovery codes and the trusted devices (label, created, last used, expiry). Null without a
     * credential.
     *
     * @return array{profile: string, method: string|null, enabled: bool, enabled_at: DateTimeImmutable|null, required_since: DateTimeImmutable|null, reset_at: DateTimeImmutable|null, unused_recovery_codes: int, trusted_devices: list<array{label: string, created_at: DateTimeImmutable, last_used_at: DateTimeImmutable, expires_at: DateTimeImmutable}>}|null
     */
    public function exportUser(UserInterface $user): ?array
    {
        $credential = $this->personalDataCredential($user);
        if (!$credential instanceof MfaCredential) {
            return null;
        }
        $enabled = $credential->isEnabled();

        return [
            'profile'               => $credential->getProfile(),
            'method'                => $enabled ? 'totp' : null,
            'enabled'               => $enabled,
            'enabled_at'            => $credential->getEnabledAt(),
            'required_since'        => $credential->getRequiredSince(),
            'reset_at'              => $credential->getResetAt(),
            'unused_recovery_codes' => $enabled ? $this->store->unusedRecoveryCodes($credential) : 0,
            'trusted_devices'       => array_map(static fn (array $device): array => [
                'label'        => $device['label'],
                'created_at'   => $device['created_at'],
                'last_used_at' => $device['last_used_at'],
                'expires_at'   => $device['expires_at'],
            ], $credential->getId() !== null ? $this->store->devices($credential, $this->now()) : []),
        ];
    }

    /**
     * The credential of a user in its MFA profile (null without one).
     */
    public function credential(UserInterface $user): ?MfaCredential
    {
        $profile = $this->profileFor($user);
        $owner   = $this->owners->resolve($user);

        return $profile instanceof ProfileSettings && $owner instanceof MfaOwner ? $this->store->credential($profile->name, $owner) : null;
    }

    /**
     * The credential for personal data and user removal (1.47.0, audit OG-4): also the one stored before 1.47.0 under a
     * reference refused since REQ-SEC-006 ({@see MfaOwnerResolver::personalDataOwner()}).
     */
    private function personalDataCredential(UserInterface $user): ?MfaCredential
    {
        $profile = $this->profileFor($user);
        $owner   = $this->owners->personalDataOwner($user);

        return $profile instanceof ProfileSettings && $owner instanceof MfaOwner ? $this->store->credential($profile->name, $owner) : null;
    }

    public function totp(ProfileSettings $profile): Totp
    {
        $totp = is_array($profile->mfa['totp'] ?? null) ? $profile->mfa['totp'] : [];

        return new Totp((int) ($totp['digits'] ?? 6), (int) ($totp['period'] ?? 30), (int) ($totp['window'] ?? 1));
    }

    /**
     * The HMAC key of the recovery codes and trusted-device tokens of a profile (`mfa.hash_secret`), or null while it is
     * empty (2.14.3, audit ZNL-I4: an env value that resolved to "", logged as an error). An empty HMAC key would make
     * the stored hashes computable from a guessed code or token, so recovery codes and trusted devices are refused
     * meanwhile: enrolment and new codes are refused ({@see MfaUnavailableException}), a recovery code is not accepted
     * and no browser is trusted (the second step is asked). The authenticator code keeps working.
     */
    public function hashSecret(ProfileSettings $profile): ?string
    {
        $secret = (string) ($profile->mfa['hash_secret'] ?? '');
        if ($secret !== '') {
            return $secret;
        }
        $this->logger->error('Recovery codes and trusted devices are disabled: mfa.hash_secret is empty.', ['profile' => $profile->name]);

        return null;
    }

    public function now(): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($this->clock->now());
    }

    private function checkTotp(ProfileSettings $profile, MfaCredential $credential, string $secret, string $code): MfaCheck
    {
        $step = $this->totp($profile)->verify($secret, $code, $this->now()->getTimestamp());

        return $step !== null && $this->store->claimStep($credential, $step) ? MfaCheck::Totp : MfaCheck::Invalid;
    }

    private function checkRecovery(ProfileSettings $profile, UserInterface $user, MfaCredential $credential, string $normalized): MfaCheck
    {
        // 2.14.3 (audit ZNL-I4): no recovery code is accepted while the key is empty (an authenticator code still is).
        $key = $this->hashSecret($profile);
        if ($key === null || !$this->store->useRecoveryCode($credential, (new RecoveryCodes($key))->hash($normalized), $this->now())) {
            return MfaCheck::Invalid;
        }
        $this->dispatch(new MfaRecoveryCodeUsedEvent($profile->name, $user, $this->store->unusedRecoveryCodes($credential)));

        return MfaCheck::Recovery;
    }

    /**
     * @return list<string>
     */
    private function newRecoveryCodes(ProfileSettings $profile, MfaCredential $credential, string $key): array
    {
        $generator = new RecoveryCodes($key);
        $codes     = $generator->generate((int) ($profile->mfa['recovery_codes']['count'] ?? 10));
        $hashes    = [];
        foreach ($codes as $code) {
            $hashes[] = $generator->hash((string) RecoveryCodes::normalize($code));
        }
        $this->store->replaceRecoveryCodes($credential, $hashes, $this->now());

        return $codes;
    }

    /**
     * 1.50.0 (Beacon spec 239): the secret, the recovery codes and the trusted devices go in one unit of work under the
     * credential's lock (a concurrent enrolment runs before or after it, never in between); the device sessions and the
     * event follow the commit.
     */
    private function clear(ProfileSettings $profile, UserInterface $user, MfaCredential $credential, string $reason, ?string $resetBy = null, ?DateTimeImmutable $requiredSince = null): void
    {
        // @igor-ignore - A unit of work run at once and not kept (AuthKit's transaction runner).
        $deviceIds = $this->store->locked($credential, function (MfaCredential $locked) use ($resetBy, $requiredSince): array {
            $locked->disable($this->now(), $resetBy);
            if ($requiredSince instanceof DateTimeImmutable) {
                $locked->markRequiredSince($requiredSince, $this->now());
            }
            $this->store->replaceRecoveryCodes($locked, [], $this->now());

            return $this->store->deleteDevices($locked);
        }) ?? [];
        $this->devicesForgotten($profile, $user, $reason, $deviceIds);
    }

    private function dropDevices(ProfileSettings $profile, UserInterface $user, MfaCredential $credential, string $reason, ?string $publicId = null, ?Request $request = null): int
    {
        return $this->devicesForgotten($profile, $user, $reason, $this->store->deleteDevices($credential, $publicId), $request);
    }

    /**
     * The sessions of the forgotten devices (reason `user`) and the event, after the devices were deleted.
     *
     * @param list<string|null> $deviceIds
     */
    private function devicesForgotten(ProfileSettings $profile, UserInterface $user, string $reason, array $deviceIds, ?Request $request = null): int
    {
        $current = $this->currentSessionHash($request);
        foreach ($deviceIds as $deviceId) {
            if ($deviceId !== null && $reason === 'user') {
                $this->sessions?->revokeDevice($user, $deviceId, $current, $user);
            }
        }
        if ($deviceIds !== []) {
            $this->dispatch(new MfaTrustedDevicesForgottenEvent($profile->name, $user, $reason, count($deviceIds)));
        }

        return count($deviceIds);
    }

    private function signOutOthers(UserInterface $user, ?Request $request): void
    {
        if (!$this->sessions instanceof UserSessionManager) {
            return;
        }
        $this->sessions->revokeOthers($user, $this->currentSessionHash($request));
    }

    /**
     * The UserKit registry hash of the request's session (null without a request, a registered session or UserKit).
     * UserKit >= 1.15 deprecates `currentHash()`: its framework-free `sessionHash(sessionRef())` gives the same hash.
     */
    private function currentSessionHash(?Request $request): ?string
    {
        if (!$request instanceof Request || !$this->sessions instanceof UserSessionManager) {
            return null;
        }
        // @phpstan-ignore function.alreadyNarrowedType (UserKit < 1.15 has no sessionRef())
        if (method_exists($this->sessions, 'sessionRef')) {
            return $this->sessions->sessionHash($this->sessions->sessionRef($request));
        }

        // UserKit < 1.15 (never installed in the suite).
        return $this->sessions->currentHash($request); // @codeCoverageIgnore
    }

    private function graceEndsAt(ProfileSettings $profile, ?MfaCredential $credential): ?DateTimeImmutable
    {
        $grace = (int) ($profile->mfa['grace_period'] ?? 604800);
        $since = $credential?->getRequiredSince() ?? $this->now();
        $ends  = $since->modify(sprintf('+%d seconds', $grace));

        return $ends > $this->now() ? $ends : null;
    }

    /**
     * @param array<string, mixed> $limits
     *
     * @return array{0: int, 1: int} limit, window
     */
    private function limit(array $limits, string $key, int $limit, int $window): array
    {
        $node = is_array($limits[$key] ?? null) ? $limits[$key] : [];

        return [is_int($node['limit'] ?? null) ? $node['limit'] : $limit, is_int($node['window'] ?? null) ? $node['window'] : $window];
    }

    /**
     * Owner references to erase (1.36): the current one and, when it is keyed by the user identifier and that changed
     * since the erasure started, the one under the original identifier.
     *
     * @return list<MfaOwner>
     */
    private function erasureOwners(UserInterface $user, ?string $originalIdentifier): array
    {
        return $this->owners->erasureOwners($user, $originalIdentifier);
    }

    private function requireProfile(UserInterface $user): ProfileSettings
    {
        return $this->profileFor($user) ?? throw new LogicException(sprintf('No AuthKit profile with mfa.enabled for %s.', $user::class));
    }

    private function dispatch(object $event): void
    {
        $this->dispatcher?->dispatch($event);
    }

    /**
     * Whether `$reason` is one of the UserKit revocation reasons that forget trusted devices.
     */
    public static function forgetsDevices(string $reason): bool
    {
        return in_array($reason, ['everywhere', 'admin', 'account_disabled', 'password_changed'], true);
    }
}
