<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use DateTimeImmutable;
use LogicException;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationClearedEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationCodeSentEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationFailedEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerifiedEvent;
use Nowo\AuthKitBundle\Port\AuthUserRefs;
use Nowo\AuthKitBundle\Port\Internal\UserWriterInterface;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\RecentSignIn;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function hash_equals;
use function is_array;
use function is_int;
use function is_string;
use function max;
use function min;
use function sprintf;

/**
 * Phone verification of the signed-in account (2.12.0, `profiles.<name>.phone_verification`) and the SMS step-up codes
 * of QR sign-in approvals (`qr_login.approve_requires: sms_code`).
 *
 * The number is always the one stored on the account (`qr_login.phone_field`, read through the property accessor),
 * never request input. A code is sent through the {@see PhoneVerificationNotifierInterface} port after the send limits
 * ({@see PhoneVerificationThrottle}) and kept by {@see PhoneVerificationCodes} (hashed, bound to the session and to the
 * number, single use). A matching verification code sets `qr_login.phone_verified_field` and saves the account
 * through the user store port. Audit events: {@see PhoneVerificationCodeSentEvent}, {@see PhoneVerifiedEvent},
 * {@see PhoneVerificationFailedEvent}, {@see PhoneVerificationClearedEvent}. Logs and events carry the masked number
 * only; the code is never logged.
 *
 * Stateless (FrankenPHP worker mode, kernel reset false).
 */
final readonly class PhoneVerificationManager
{
    /** Session attribute of a password confirmation on the verification page: ['owner' => subject, 'at' => timestamp]. */
    public const REAUTH_AT = '_nowo_auth_kit_phone_reauth_at';

    private PhoneVerificationRecorder $recorder;

    public function __construct(
        private PhoneVerificationNotifierInterface $notifier,
        private PhoneVerificationCodes $codes,
        private PhoneVerificationThrottle $throttle,
        private ProfileRegistry $profiles,
        private PropertyAccessorInterface $propertyAccessor,
        private UserWriterInterface $users,
        private ClockInterface $clock,
        private ?EventDispatcherInterface $dispatcher = null,
        private LoggerInterface $logger = new NullLogger(),
        ?PhoneVerificationRecorder $recorder = null,
        private PhoneNumberCanonicalizerInterface $canonicalizer = new E164PhoneNumberCanonicalizer(),
    ) {
        $this->recorder = $recorder ?? new PhoneVerificationRecorder($propertyAccessor, $users, $canonicalizer);
    }

    /**
     * Whether a notifier can deliver codes now.
     */
    public function isAvailable(): bool
    {
        return $this->notifier->isAvailable();
    }

    /**
     * The account's number (`qr_login.phone_field`) in canonical E.164 ({@see PhoneNumberCanonicalizerInterface}), or
     * null when it has none or not a phone number. Codes are sent to it, and the per-number limit and the code binding
     * are keyed on it.
     */
    public function number(UserInterface $user, ProfileSettings $profile): ?string
    {
        $field = $profile->qrLogin['phone_field'] ?? 'phone';
        $value = is_string($field) && $this->propertyAccessor->isReadable($user, $field) ? $this->propertyAccessor->getValue($user, $field) : null;

        return is_string($value) ? $this->canonicalizer->canonical($value) : null;
    }

    /**
     * Whether `qr_login.phone_verified_field` is set on the account.
     */
    public function isVerified(UserInterface $user, ProfileSettings $profile): bool
    {
        $field = $profile->qrLogin['phone_verified_field'] ?? 'phoneVerifiedAt';

        return is_string($field) && $this->propertyAccessor->isReadable($user, $field) && $this->propertyAccessor->getValue($user, $field) !== null;
    }

    /**
     * Sends a code to the account's number.
     *
     * @param string|null $challengeId the QR challenge a step-up code is bound to (null for a verification)
     * @param int|null $ttl seconds the code lives (null: `phone_verification.code_ttl`); capped by it
     * @param int|null $maxAttempts wrong codes accepted (null: `phone_verification.max_attempts`)
     */
    public function send(Request $request, UserInterface $user, ProfileSettings $profile, PhoneVerificationPurpose $purpose, ?string $challengeId = null, ?int $ttl = null, ?int $maxAttempts = null): PhoneVerificationSendOutcome
    {
        $binding = $this->binding($request, $challengeId);
        if ($binding === null || !$this->notifier->isAvailable()) {
            return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::UNAVAILABLE);
        }
        $number = $this->number($user, $profile);
        if ($number === null) {
            return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::NO_NUMBER);
        }
        $secret   = $this->secret($profile);
        $subject  = $this->subject($user, $secret);
        $masked   = PhoneNumberMask::mask($number);
        $context  = ['profile' => $profile->name, 'purpose' => $purpose->value, 'to' => $masked];
        $cooldown = $this->int($profile, 'resend_cooldown', 60);
        // Audit ZKN-I-3: a send refused by the cooldown does not use up the hourly send windows.
        $wait = $this->codes->cooldownRemaining($secret, $subject, $purpose, $cooldown);
        if ($wait > 0) {
            return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::COOLDOWN, retryAfter: $wait);
        }
        if (!$this->throttle->allowSend($profile, $secret, $subject, $number, $request->getClientIp(), $purpose)) {
            $this->logger->notice('Phone verification code not sent: send limit reached.', $context);

            return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::THROTTLED);
        }

        $codeTtl = $this->int($profile, 'code_ttl', 600);
        $issue   = $this->codes->issue(
            $secret,
            $subject,
            $purpose,
            $number,
            $binding,
            max(1, min($ttl ?? $codeTtl, $codeTtl)),
            $maxAttempts ?? $this->int($profile, 'max_attempts', 5),
            $cooldown,
        );
        $code = $issue->code();
        if ($code === null || !$issue->expiresAt instanceof DateTimeImmutable) {
            // A concurrent send won between the cooldown read above and the lock.
            return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::COOLDOWN, retryAfter: $issue->retryAfter); // @codeCoverageIgnore
        }

        $ref = AuthUserRefs::fromUser($user);
        try {
            $this->notifier->send(new PhoneVerificationMessage($purpose, $number, $code, $masked, $issue->expiresAt, $request->getLocale(), $request->getHttpHost(), $ref));
        } catch (PhoneVerificationDeliveryException $e) {
            // The issued code is useless: drop it (the send time stays for the cooldown).
            $this->codes->invalidate($secret, $subject, $purpose);
            $this->logger->notice('Phone verification code refused by the notifier.', $context + ['exception_class' => $e::class]);
            $this->dispatcher?->dispatch(new PhoneVerificationFailedEvent($profile->name, $ref, $masked, $purpose, PhoneVerificationFailedEvent::REASON_DELIVERY));

            return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::REFUSED);
        }

        $this->logger->info('Phone verification code sent.', $context);
        $this->dispatcher?->dispatch(new PhoneVerificationCodeSentEvent($profile->name, $ref, $masked, $purpose));

        return new PhoneVerificationSendOutcome(PhoneVerificationSendOutcome::SENT, $issue->expiresAt);
    }

    /**
     * Checks a code typed on the page. A matching verification code sets `qr_login.phone_verified_field` and saves the
     * account; a dead code dispatches {@see PhoneVerificationFailedEvent}.
     *
     * @param array{remaining?: int} $details receives the attempts left after a wrong code
     * @param int|null $challengeAttempts 2.15.0: wrong codes accepted for the QR challenge in all, whatever the number of
     *                                    codes sent for it (null: each code counts its own, as before)
     */
    public function confirm(Request $request, UserInterface $user, ProfileSettings $profile, PhoneVerificationPurpose $purpose, string $code, ?string $challengeId = null, array &$details = [], ?int $challengeAttempts = null): PhoneVerificationCheck
    {
        $binding = $this->binding($request, $challengeId);
        $number  = $this->number($user, $profile);
        if ($binding === null || $number === null) {
            return PhoneVerificationCheck::Missing;
        }
        $secret  = $this->secret($profile);
        $subject = $this->subject($user, $secret);
        $result  = $challengeId !== null && $challengeAttempts !== null
            ? $this->codes->checkForChallenge($secret, $subject, $purpose, $number, $binding, $code, $challengeId, max(1, $challengeAttempts), $details)
            : $this->codes->check($secret, $subject, $purpose, $number, $binding, $code, $details);
        $masked = PhoneNumberMask::mask($number);
        $ref    = AuthUserRefs::fromUser($user);

        // Audit ZKN-M-1: the flag is written only while the stored number is still the one the code was sent to.
        if ($result === PhoneVerificationCheck::Verified && $purpose === PhoneVerificationPurpose::Verification
            && !$this->recorder->record($profile, $user, $number, $this->clock->now())) {
            $result = PhoneVerificationCheck::NumberChanged;
        }

        if ($result === PhoneVerificationCheck::Verified) {
            $this->logger->info('Phone verification code verified.', ['profile' => $profile->name, 'purpose' => $purpose->value, 'to' => $masked]);
            $this->dispatcher?->dispatch(new PhoneVerifiedEvent($profile->name, $ref, $masked, $purpose));
        } elseif ($result === PhoneVerificationCheck::Exhausted || $result === PhoneVerificationCheck::NumberChanged) {
            $reason = $result === PhoneVerificationCheck::Exhausted ? PhoneVerificationFailedEvent::REASON_ATTEMPTS : PhoneVerificationFailedEvent::REASON_NUMBER_CHANGED;
            $this->logger->notice('Phone verification code died.', ['profile' => $profile->name, 'purpose' => $purpose->value, 'to' => $masked, 'reason' => $reason]);
            $this->dispatcher?->dispatch(new PhoneVerificationFailedEvent($profile->name, $ref, $masked, $purpose, $reason));
        }

        return $result;
    }

    /**
     * Whether the session has a live code of this purpose for the account (the page then shows the code field).
     */
    public function hasPendingCode(Request $request, UserInterface $user, ProfileSettings $profile, PhoneVerificationPurpose $purpose, ?string $challengeId = null): bool
    {
        $binding = $this->binding($request, $challengeId);
        $secret  = $this->secret($profile);

        return $binding !== null && $this->codes->hasLive($secret, $this->subject($user, $secret), $purpose, $binding);
    }

    /**
     * Drops the account's live code of a purpose (a step-up code when its challenge is approved or denied).
     */
    public function discard(UserInterface $user, ProfileSettings $profile, PhoneVerificationPurpose $purpose): void
    {
        $secret = $this->secret($profile);
        $this->codes->discard($secret, $this->subject($user, $secret), $purpose);
    }

    /**
     * Clears `qr_login.phone_verified_field` (admin "Clear verification", host code), drops the live codes and saves
     * the account. A no-op for an account that is not verified.
     *
     * @param string|null $profileName the profile of the account (null: the default profile)
     */
    public function clear(UserInterface $user, ?string $profileName = null, string $reason = PhoneVerificationClearedEvent::REASON_CLEARED): void
    {
        $profile = $profileName !== null ? $this->profiles->getByName($profileName) : $this->profiles->getDefault();
        foreach (PhoneVerificationPurpose::cases() as $purpose) {
            $this->discard($user, $profile, $purpose);
        }
        if (!$this->isVerified($user, $profile)) {
            return;
        }
        $this->propertyAccessor->setValue($user, (string) ($profile->qrLogin['phone_verified_field'] ?? 'phoneVerifiedAt'), null);
        $this->users->save($profile, $user);
        $masked = PhoneNumberMask::mask($this->number($user, $profile));
        $this->logger->info('Phone verification cleared.', ['profile' => $profile->name, 'to' => $masked, 'reason' => $reason]);
        $this->dispatcher?->dispatch(new PhoneVerificationClearedEvent($profile->name, AuthUserRefs::fromUser($user), $masked, $reason));
    }

    /**
     * Whether the session signed in (or confirmed its password on the verification page) within
     * `phone_verification.recent_sign_in` seconds.
     */
    public function isRecent(Request $request, UserInterface $user, ProfileSettings $profile): bool
    {
        if (!$request->hasSession()) {
            return false;
        }
        $window = $this->int($profile, 'recent_sign_in', 900);
        $now    = $this->clock->now()->getTimestamp();
        if (RecentSignIn::within($request, $window, $now)) {
            return true;
        }
        $reauth = $request->getSession()->get(self::REAUTH_AT);

        return is_array($reauth) && is_string($reauth['owner'] ?? null) && is_int($reauth['at'] ?? null)
            && hash_equals($reauth['owner'], $this->subject($user, $this->secret($profile)))
            && $now - $reauth['at'] <= $window;
    }

    /**
     * Records a password confirmation of the account in the session (the page counts it as a recent sign-in).
     */
    public function markReauthenticated(Request $request, UserInterface $user, ProfileSettings $profile): void
    {
        // @igor-ignore - The request's own session (not an injected service).
        $request->getSession()->set(self::REAUTH_AT, ['owner' => $this->subject($user, $this->secret($profile)), 'at' => $this->clock->now()->getTimestamp()]);
    }

    /**
     * The account key of the codes and limits (HMAC of the user class and id, or identifier).
     */
    public function subject(UserInterface $user, string $secret): string
    {
        $ref = AuthUserRefs::fromUser($user);

        return PhoneVerificationCodes::subject($secret, $ref->userClass, $ref->id ?? $ref->identifier);
    }

    /**
     * The HMAC key of the profile (`phone_verification.hash_secret`, %kernel.secret% by default).
     *
     * @throws LogicException when the profile has no key (phone verification disabled)
     */
    public function secret(ProfileSettings $profile): string
    {
        $secret = $profile->phoneVerification['hash_secret'] ?? null;
        if (!is_string($secret) || $secret === '') {
            throw new LogicException(sprintf('AuthKit profile "%s" has no phone_verification.hash_secret (enable phone_verification).', $profile->name));
        }

        return $secret;
    }

    /**
     * The value a code is bound to: the session id, and the QR challenge for a step-up. Null without a started session.
     */
    private function binding(Request $request, ?string $challengeId): ?string
    {
        if (!$request->hasSession()) {
            return null;
        }
        $session = $request->getSession();
        if (!$session->isStarted()) {
            $session->start();
        }
        $id = $session->getId();

        return $id === '' ? null : 'session:' . $id . "\0" . 'challenge:' . ($challengeId ?? '');
    }

    private function int(ProfileSettings $profile, string $key, int $default): int
    {
        $value = $profile->phoneVerification[$key] ?? null;

        return is_int($value) ? $value : $default;
    }
}
