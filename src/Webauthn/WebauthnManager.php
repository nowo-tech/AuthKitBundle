<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Webauthn;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\MfaOwner;
use Nowo\AuthKitBundle\Mfa\MfaOwnerResolver;
use Nowo\AuthKitBundle\Port\Internal\UserLookupInterface;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnAuthenticationFailedEvent;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnCredentialAddedEvent;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnCredentialRemovedEvent;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnCredentialRenamedEvent;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnCredentialUsedEvent;
use Nowo\TransactionContract\TransientStorageFailure;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Security\Core\User\UserInterface;

use function array_map;
use function array_values;
use function bin2hex;
use function count;
use function hash;
use function hash_hmac;
use function is_array;
use function is_int;
use function mb_substr;
use function preg_replace;
use function random_bytes;
use function sprintf;
use function strtolower;
use function trim;

/**
 * Public API of the passkeys (2.4.0): list, register (options + verification), passwordless sign-in, second step,
 * rename, remove, personal data. Users are referenced by their MFA owner key ({@see MfaOwnerResolver}); the opaque
 * WebAuthn user handle is an HMAC of it (`webauthn.hash_secret`), never personal data.
 *
 * Deny by default: an unknown credential, another profile's credential and another user's credential fail in the same
 * way ({@see WebauthnFailure}; the controllers answer every failure with one generic message). Registration, removal
 * and (since 2.5.0) renaming run under a per-owner lock (symfony/lock), so `webauthn.max_credentials`, the last-factor
 * guard and the label a rename replaced hold under parallel requests; the sign counter moves by a conditional UPDATE
 * ({@see WebauthnStore::recordUse()}).
 *
 * Stateless (worker safe): every call resolves the profile, the owner and the passkeys again; events follow the write.
 */
final readonly class WebauthnManager
{
    public const LABEL_MAX_LENGTH = 100;

    /** Compare-and-set attempts of a rename before it answers a conflict (2.5.0, audit ZCH-M1). */
    public const RENAME_ATTEMPTS = 3;

    /** Seconds a per-owner lock survives if the process dies before releasing it. */
    private const LOCK_TTL = 10.0;

    public function __construct(
        private ProfileRegistry $profiles,
        private WebauthnStore $store,
        private WebauthnCeremonies $ceremonies,
        private MfaOwnerResolver $owners,
        private UserLookupInterface $users,
        private ClockInterface $clock,
        private AuthKitAttemptLimiter $limiter,
        private ?LockFactory $locks = null,
        private ?EventDispatcherInterface $dispatcher = null,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * The WebAuthn-enabled profile of a user (by its class), or null.
     */
    public function profileFor(UserInterface $user): ?ProfileSettings
    {
        $profile = $this->profiles->resolveForObject($user);

        return $profile instanceof ProfileSettings && $profile->webauthnEnabled() ? $profile : null;
    }

    /**
     * The user's passkeys in its profile, oldest first (empty without a profile or a usable owner id).
     *
     * @return list<WebauthnPasskey>
     */
    public function passkeys(UserInterface $user): array
    {
        return array_map(static fn (WebauthnCredentialRecord $record): WebauthnPasskey => $record->passkey(), $this->records($user));
    }

    /**
     * Whether the user has at least one passkey that counts as a second factor (`webauthn.mfa` with `mfa.enabled`).
     */
    public function hasSecondFactor(UserInterface $user): bool
    {
        $profile = $this->profileFor($user);

        return $profile instanceof ProfileSettings && $profile->webauthnMfa() && $this->records($user) !== [];
    }

    /**
     * What the account page hands to the browser's Signal API (`PublicKeyCredential.signalAllAcceptedCredentials()`,
     * Chrome Modern Web Guidance "passkey-management"): the RP id, the user handle and the credential ids the server
     * still accepts, all unpadded base64url, so a password manager drops the passkeys removed here. The signed-in
     * user's own data only.
     *
     * @throws WebauthnFailure `user`, or `relying_party` (2.6.0) when the relying party is invalid
     *
     * @return array{rpId: string, userId: string, allAcceptedCredentialIds: list<string>}
     */
    public function acceptedCredentials(UserInterface $user, Request $request): array
    {
        [$profile, $owner] = $this->context($user);

        return [
            'rpId'                     => $this->ceremonies->rpId($profile, $request),
            'userId'                   => Base64Url::encode($this->userHandle($profile, $owner)),
            'allAcceptedCredentialIds' => array_map(static fn (WebauthnCredentialRecord $record): string => $record->credentialId, $this->store->credentialsOf($profile->name, $owner)),
        ];
    }

    /**
     * Creation options for a new passkey of the signed-in user (JSON for `navigator.credentials.create()`).
     *
     * @throws WebauthnFailure `limit`, `rate_limited`, `user`, or `relying_party` (an empty `hash_secret`, 2.14.2)
     */
    public function registrationOptions(UserInterface $user, Request $request): string
    {
        [$profile, $owner] = $this->context($user);
        $register          = $this->limit($profile, 'register', 10, 900);
        if (!$this->limiter->consume('webauthn:register:' . $profile->name . ':' . $owner->key(), $register[0], $register[1])) {
            throw $this->failed(new WebauthnFailure(WebauthnFailure::RATE_LIMITED), $profile, 'register', $owner);
        }
        $records = $this->store->credentialsOf($profile->name, $owner);
        if (count($records) >= $this->max($profile)) {
            throw $this->failed(new WebauthnFailure(WebauthnFailure::LIMIT), $profile, 'register', $owner);
        }

        return $this->ceremonies->creationOptions(
            $profile,
            $request,
            $this->registrationHandle($profile, $owner),
            $user->getUserIdentifier(),
            $user->getUserIdentifier(),
            array_map(static fn (WebauthnCredentialRecord $record): string => (string) Base64Url::decode($record->credentialId), $records),
        );
    }

    /**
     * Verifies a registration response and stores the passkey (label trimmed and capped; empty = "Passkey").
     *
     * @throws WebauthnFailure
     */
    public function register(UserInterface $user, Request $request, string $json, string $label): WebauthnPasskey
    {
        [$profile, $owner] = $this->context($user);
        $handle            = $this->registrationHandle($profile, $owner);
        try {
            [$credential, $rpId] = $this->ceremonies->verifyCreation($profile, $request, $json);
        } catch (WebauthnFailure $failure) {
            throw $this->failed($failure, $profile, 'register', $owner);
        }
        if ($credential->userHandle !== $handle) {
            // The options of this session were built for another owner (a session that changed user in between).
            throw $this->failed(new WebauthnFailure(WebauthnFailure::INVALID, 'The registration belongs to another account.'), $profile, 'register', $owner);
        }
        $publicId = bin2hex(random_bytes(16));
        $label    = self::label($label);
        $now      = $this->now();
        $outcome  = $this->locked($profile, $owner, function () use ($profile, $owner, $credential, $handle, $publicId, $label, $now, $rpId): string {
            if (count($this->store->credentialsOf($profile->name, $owner)) >= $this->max($profile)) {
                return WebauthnFailure::LIMIT;
            }
            $stored = $this->store->insert(
                $publicId,
                $profile->name,
                $owner,
                $credential->publicKeyCredentialId,
                Base64Url::encode($handle),
                Base64Url::encode($credential->credentialPublicKey),
                $credential->counter,
                array_values($credential->transports),
                $credential->aaguid->toRfc4122(),
                $credential->backupEligible,
                $credential->backupStatus,
                $label,
                $now,
                $rpId,
            );

            return $stored ? '' : WebauthnFailure::DUPLICATE;
        });
        if ($outcome !== '') {
            throw $this->failed(new WebauthnFailure($outcome), $profile, 'register', $owner);
        }
        $this->dispatch(new WebauthnCredentialAddedEvent($profile->name, $owner->type, $owner->id, $publicId, $label, $credential->backupStatus === true));
        $this->logger->info('Passkey registered.', ['profile' => $profile->name, 'owner' => $owner->key(), 'passkey' => $publicId]);

        return new WebauthnPasskey($publicId, $label, $now, null, array_values($credential->transports), $credential->backupStatus === true, $credential->aaguid->toRfc4122());
    }

    /**
     * Request options of a passwordless sign-in (discoverable credentials, conditional UI), rate limited per client IP.
     *
     * @throws WebauthnFailure `rate_limited`
     */
    public function loginOptions(ProfileSettings $profile, Request $request): string
    {
        $this->rateLimit($profile, 'options', 30, 300, $request, 'login');

        return $this->ceremonies->requestOptions($profile, $request, 'login');
    }

    /**
     * Verifies a passwordless assertion and returns the user to sign in (the caller signs it in).
     *
     * @throws WebauthnFailure every refusal, with the same meaning for the browser
     */
    public function login(ProfileSettings $profile, Request $request, string $json): UserInterface
    {
        $this->rateLimit($profile, 'assert', 20, 300, $request, 'login');
        $record = $this->assert($profile, $request, 'login', $json, null);
        $user   = $this->loadUser($profile, $record);
        if (!$user instanceof UserInterface) {
            throw $this->failed(new WebauthnFailure(WebauthnFailure::USER), $profile, 'login', null, $record);
        }
        $this->release($profile, $request);
        $this->dispatch(new WebauthnCredentialUsedEvent($profile->name, $record->userType, $record->userId, $record->publicId, WebauthnCredentialUsedEvent::CONTEXT_LOGIN));

        return $user;
    }

    /**
     * Request options of the second step for the pending user (its passkeys only), rate limited per client IP.
     *
     * @throws WebauthnFailure `rate_limited` or `user`
     */
    public function mfaOptions(UserInterface $user, Request $request): string
    {
        [$profile] = $this->context($user);
        $this->rateLimit($profile, 'options', 30, 300, $request, 'mfa');
        $allow = array_map(static fn (WebauthnCredentialRecord $record): array => ['id' => (string) Base64Url::decode($record->credentialId), 'transports' => $record->transports], $this->records($user));

        return $this->ceremonies->requestOptions($profile, $request, 'mfa', $allow);
    }

    /**
     * Verifies the second step of the pending user: the passkey must be one of the user's.
     *
     * @throws WebauthnFailure
     */
    public function verifyMfa(UserInterface $user, Request $request, string $json): WebauthnPasskey
    {
        [$profile, $owner] = $this->context($user);
        $this->rateLimit($profile, 'assert', 20, 300, $request, 'mfa');
        $record = $this->assert($profile, $request, 'mfa', $json, $owner);
        $this->release($profile, $request);
        $this->dispatch(new WebauthnCredentialUsedEvent($profile->name, $record->userType, $record->userId, $record->publicId, WebauthnCredentialUsedEvent::CONTEXT_MFA));

        return $record->passkey();
    }

    /**
     * Renames one of the user's passkeys; false when it is unknown (or another account's: the same answer). True without
     * a write when the cleaned label is the current one. Under the per-owner lock, and the UPDATE only matches the label
     * it read ({@see WebauthnStore::rename()}): a rename that lost a race to a write outside the lock reads the row again
     * and decides on it (REQ-RUNTIME-003). The re-read is a locking read inside an open transaction, so it sees the
     * latest committed row also under REPEATABLE READ (audit ZCH-M1); after {@see self::RENAME_ATTEMPTS} attempts the
     * rename gives up with a {@see TransientStorageFailure} (409 `CONFLICT_001` on AuthKit's pages) instead of looping
     * while it holds the owner lock. A {@see WebauthnCredentialRenamedEvent} follows the write.
     *
     * @throws TransientStorageFailure when the label kept changing under the rename
     */
    public function rename(UserInterface $user, string $publicId, string $label): bool
    {
        [$profile, $owner] = $this->context($user);
        $label             = self::label($label);
        $renamed           = $this->locked($profile, $owner, function () use ($profile, $owner, $publicId, $label): bool|WebauthnCredentialRecord {
            $record = $this->store->findForOwner($profile->name, $owner, $publicId);
            for ($attempt = 1; $record instanceof WebauthnCredentialRecord && $record->label !== $label; ++$attempt) {
                if ($this->store->rename($record, $label)) {
                    return $record;
                }
                if ($attempt >= self::RENAME_ATTEMPTS) {
                    // Bounded work under the owner lock (REQ-RUNTIME-003 rules 6 and 9): a conflict, never a hang.
                    $this->logger->warning('Passkey rename gave up: the label kept changing under it.', ['profile' => $profile->name, 'passkey' => $record->publicId]);

                    throw new TransientStorageFailure(1);
                }
                // Another writer changed (or removed) the row since it was read, or it already holds the new label:
                // decide again on the latest committed row (a locking read inside an open transaction).
                $record = $this->store->findForOwner($profile->name, $owner, $publicId, true);
            }

            return $record instanceof WebauthnCredentialRecord;
        });
        if (!$renamed instanceof WebauthnCredentialRecord) {
            return $renamed;
        }
        $this->dispatch(new WebauthnCredentialRenamedEvent($profile->name, $owner->type, $owner->id, $renamed->publicId, $renamed->label, $label));
        $this->logger->info('Passkey renamed.', ['profile' => $profile->name, 'owner' => $owner->key(), 'passkey' => $renamed->publicId]);

        return true;
    }

    /**
     * Removes one of the user's passkeys. `$keepOne`: refuse to remove the last one (the caller's last-factor guard,
     * e.g. a required second factor without TOTP).
     */
    public function remove(UserInterface $user, string $publicId, bool $keepOne = false): WebauthnRemoval
    {
        [$profile, $owner] = $this->context($user);
        $removed           = $this->locked($profile, $owner, function () use ($profile, $owner, $publicId, $keepOne): WebauthnRemoval|WebauthnCredentialRecord {
            $record = $this->store->findForOwner($profile->name, $owner, $publicId);
            if (!$record instanceof WebauthnCredentialRecord) {
                return WebauthnRemoval::Unknown;
            }
            if ($keepOne && count($this->store->credentialsOf($profile->name, $owner)) <= 1) {
                return WebauthnRemoval::LastFactor;
            }

            return $this->store->delete($record) ? $record : WebauthnRemoval::Unknown;
        });
        if ($removed instanceof WebauthnRemoval) {
            return $removed;
        }
        $this->dispatch(new WebauthnCredentialRemovedEvent($profile->name, $owner->type, $owner->id, $removed->publicId, $removed->label, WebauthnCredentialRemovedEvent::REASON_USER));
        $this->logger->info('Passkey removed.', ['profile' => $profile->name, 'owner' => $owner->key(), 'passkey' => $removed->publicId]);

        return WebauthnRemoval::Removed;
    }

    /**
     * 2.6.0: how many passkeys were created for exactly this RP id (in one profile, or in all), e.g. to show "N passkeys
     * use example.com". Passkeys created before 2.6.0 whose `rp_id` was not backfilled are not counted.
     */
    public function countCredentialsForRpId(string $rpId, ?string $profile = null): int
    {
        return $this->store->countForRpId(strtolower($rpId), $profile);
    }

    /**
     * 2.6.0: how many passkeys stop working if the RP id becomes `$newRpId` (in one profile, or in all): those created
     * for another RP id and those whose RP id is unknown (`rp_id` null). Warn before saving a new RP id: "N passkeys will
     * stop working".
     */
    public function countCredentialsOutsideRpId(string $newRpId, ?string $profile = null): int
    {
        return $this->store->countOutsideRpId(strtolower($newRpId), $profile);
    }

    /**
     * Deletes every passkey of the user, in every profile (audit ZBX-L3): call it when the account is deleted without
     * UserKit's erasure (which runs {@see PersonalData\WebauthnPersonalDataEraser}); {@see MfaManager::forgetUser()}
     * calls it. Passkey rows reference the user by owner id without a foreign key: a passkey left behind would sign in
     * a later account that gets the same id. One {@see WebauthnCredentialRemovedEvent} (`reason: erasure`) per passkey.
     * Returns how many were deleted.
     */
    public function forgetUser(UserInterface $user): int
    {
        return (new WebauthnErasure($this->store, $this->owners, $this->dispatcher))->forgetUser($user);
    }

    /**
     * A label as stored: control and format characters, line and paragraph separators, private-use and unassigned code
     * points and the invisible "letters" (Hangul fillers U+115F, U+1160, U+3164, U+FFA0, Braille blank U+2800; audit
     * ZCH-L1) replaced by a space, white space trimmed, at most {@see self::LABEL_MAX_LENGTH} characters; "Passkey"
     * when nothing is left.
     */
    public static function label(string $label): string
    {
        $clean = trim((string) preg_replace('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}\p{Co}\p{Cn}\x{115F}\x{1160}\x{2800}\x{3164}\x{FFA0}]+/u', ' ', $label));
        $clean = trim(mb_substr($clean, 0, self::LABEL_MAX_LENGTH, 'UTF-8'));

        return $clean !== '' ? $clean : 'Passkey';
    }

    /**
     * The verified passkey of an assertion: the challenge is consumed, then the credential is looked up (in the
     * profile, and among the expected owner's passkeys for a second step), then the signature, user verification,
     * origin and counter are checked and the counter recorded.
     *
     * @throws WebauthnFailure
     */
    private function assert(ProfileSettings $profile, Request $request, string $context, string $json, ?MfaOwner $owner): WebauthnCredentialRecord
    {
        $record = null;
        try {
            [$credential, $response, $options] = $this->ceremonies->assertion($profile, $request, $context, $json);
            $record                            = $this->store->findByCredentialId($profile->name, $credential->rawId);
            if (!$record instanceof WebauthnCredentialRecord || ($owner instanceof MfaOwner && ($record->userType !== $owner->type || $record->userId !== $owner->id))) {
                // Deny by default: unknown, another profile's or another user's credential — one answer.
                $record = null;

                throw new WebauthnFailure(WebauthnFailure::UNKNOWN_CREDENTIAL);
            }
            // The handle stored with the passkey (audit ZBX-L2): the row is already bound to the pending owner above, and
            // a rotated webauthn.hash_secret must not lock out the passkeys registered before it.
            $expected = $owner instanceof MfaOwner ? (string) Base64Url::decode($record->userHandle) : null;
            $checked  = $this->ceremonies->verifyAssertion($profile, $request, $record, $response, $options, $expected);
            if (!$this->store->recordUse($record, $checked['counter'], $checked['backup'], $this->now())) {
                throw new WebauthnFailure(WebauthnFailure::COUNTER, 'The sign counter was already moved (parallel use, replay or clone).');
            }
        } catch (WebauthnFailure $failure) {
            if ($failure->reason === WebauthnFailure::COUNTER) {
                $this->logger->warning('Passkey sign counter did not increase: a replay, a parallel use or a cloned authenticator.', ['profile' => $profile->name, 'passkey' => $record?->publicId]);
            }
            if ($failure->reason === WebauthnFailure::RP_ID_MISMATCH) {
                $this->logger->warning('Passkey refused: it (or its challenge) belongs to another RP id than the current one.', ['profile' => $profile->name, 'passkey' => $record?->publicId, 'passkey_rp_id' => $record?->rpId]);
            }

            throw $this->failed($failure, $profile, $context, $owner, $record);
        }

        return $record;
    }

    /**
     * The user of a passkey, found again by its owner id and checked to resolve to exactly that owner, in the profile's
     * user class (null when it is gone, changed class or resolves elsewhere).
     */
    private function loadUser(ProfileSettings $profile, WebauthnCredentialRecord $record): ?UserInterface
    {
        $user = $this->users->findById($profile, $record->userId) ?? $this->users->findByIdentifier($profile, $record->userId);
        if (!$user instanceof $profile->userClass) {
            return null;
        }
        $owner = $this->owners->resolve($user);

        return $owner instanceof MfaOwner && $owner->type === $record->userType && $owner->id === $record->userId ? $user : null;
    }

    /**
     * @return list<WebauthnCredentialRecord>
     */
    private function records(UserInterface $user): array
    {
        $profile = $this->profileFor($user);
        $owner   = $this->owners->resolve($user);

        return $profile instanceof ProfileSettings && $owner instanceof MfaOwner ? $this->store->credentialsOf($profile->name, $owner) : [];
    }

    /**
     * @throws WebauthnFailure `user` when the user has no WebAuthn profile or no usable owner id
     *
     * @return array{0: ProfileSettings, 1: MfaOwner}
     */
    private function context(UserInterface $user): array
    {
        $profile = $this->profileFor($user) ?? throw new WebauthnFailure(WebauthnFailure::USER, sprintf('No AuthKit profile with webauthn enabled for %s.', $user::class));
        $owner   = $this->owners->resolve($user) ?? throw new WebauthnFailure(WebauthnFailure::USER, 'This user cannot have passkeys: its identifier is not a usable owner id.');

        return [$profile, $owner];
    }

    /**
     * The user handle of a new passkey (2.14.2, audit ZNL-L1): refused (`relying_party`, logged as an error) while
     * `webauthn.hash_secret` is empty. An env key is only checked at run time, and an empty HMAC key would make the
     * handles of new passkeys predictable. Signing in with a registered passkey does not need the key (each row keeps
     * its handle), so it keeps working.
     *
     * @throws WebauthnFailure `relying_party`
     */
    private function registrationHandle(ProfileSettings $profile, MfaOwner $owner): string
    {
        if ((string) ($profile->webauthn['hash_secret'] ?? '') === '') {
            $this->logger->error('Passkey registration is disabled: webauthn.hash_secret is empty.', ['profile' => $profile->name]);

            throw $this->failed(new WebauthnFailure(WebauthnFailure::RELYING_PARTY, 'webauthn.hash_secret is empty.'), $profile, 'register', $owner);
        }

        return $this->userHandle($profile, $owner);
    }

    /**
     * Raw bytes of the opaque user handle of an owner in a profile (32 bytes, HMAC-SHA-256).
     */
    private function userHandle(ProfileSettings $profile, MfaOwner $owner): string
    {
        return hash_hmac('sha256', 'auth_kit_webauthn_user_handle|' . $profile->name . '|' . $owner->key(), (string) ($profile->webauthn['hash_secret'] ?? ''), true);
    }

    /**
     * @throws WebauthnFailure `rate_limited`
     */
    private function rateLimit(ProfileSettings $profile, string $kind, int $limit, int $window, Request $request, string $context): void
    {
        [$max, $seconds] = $this->limit($profile, $kind, $limit, $window);
        if (!$this->limiter->consume($this->ipKey($profile, $kind, $request), $max, $seconds)) {
            throw $this->failed(new WebauthnFailure(WebauthnFailure::RATE_LIMITED), $profile, $context);
        }
    }

    /**
     * A successful assertion gives its per-IP slot back (only failures count against a busy shared address).
     */
    private function release(ProfileSettings $profile, Request $request): void
    {
        $this->limiter->release($this->ipKey($profile, 'assert', $request), $this->limit($profile, 'assert', 20, 300)[1]);
    }

    private function ipKey(ProfileSettings $profile, string $kind, Request $request): string
    {
        return 'webauthn:' . $kind . ':' . $profile->name . ':' . ($request->getClientIp() ?? 'unknown');
    }

    /**
     * @return array{0: int, 1: int} limit, window
     */
    private function limit(ProfileSettings $profile, string $kind, int $limit, int $window): array
    {
        $limits = is_array($profile->webauthn['rate_limit'] ?? null) ? $profile->webauthn['rate_limit'] : [];
        $node   = is_array($limits[$kind] ?? null) ? $limits[$kind] : [];

        return [is_int($node['limit'] ?? null) ? $node['limit'] : $limit, is_int($node['window'] ?? null) ? $node['window'] : $window];
    }

    private function max(ProfileSettings $profile): int
    {
        $max = $profile->webauthn['max_credentials'] ?? 10;

        return is_int($max) ? $max : 10;
    }

    /**
     * Runs `$work` under the owner's lock (count-then-write rules: the passkey limit, the last-factor guard).
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function locked(ProfileSettings $profile, MfaOwner $owner, callable $work): mixed
    {
        if (!$this->locks instanceof LockFactory) {
            // WebauthnLockRequiredPass refuses to build without a lock factory; a hand-built manager is unguarded.
            return $work();
        }
        $lock = $this->locks->createLock('auth_kit_webauthn_owner_' . hash('sha256', $profile->name . '|' . $owner->key()), self::LOCK_TTL);
        $lock->acquire(true);
        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    private function failed(WebauthnFailure $failure, ProfileSettings $profile, string $context, ?MfaOwner $owner = null, ?WebauthnCredentialRecord $record = null): WebauthnFailure
    {
        $this->dispatch(new WebauthnAuthenticationFailedEvent(
            $profile->name,
            $context,
            $failure->reason,
            $record->userType ?? $owner->type ?? '',
            $record->userId ?? $owner->id ?? '',
            $record->publicId ?? '',
        ));

        return $failure;
    }

    private function dispatch(object $event): void
    {
        $this->dispatcher?->dispatch($event);
    }

    private function now(): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($this->clock->now());
    }
}
