<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Psr\Container\ContainerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

use function hash_hmac;
use function is_array;
use function is_int;
use function is_string;

/**
 * Send limits of the phone verification codes (2.12.0), checked before every send (verification and QR step-up):
 *
 * - built-in windows (`phone_verification.rate_limit`, {@see AuthKitAttemptLimiter}): per account, per number
 *   fingerprint and per client IP;
 * - the host's named Symfony rate limiters (`phone_verification.limiters`), keyed the same way.
 *
 * 2.15.0: the windows are asked in the order person, address, number, and the first refusal ends the check: a refused
 * person spends nothing of an address or a number other people share. What earlier windows accepted stays consumed (a
 * send refused by the number still counts for the person). The QR step-up has its own counters
 * (`rate_limit.step_up_*`, the same limits as the verification when unset; its named limiters use other keys), so the
 * two purposes never use up each other's sends. Every counter is consumed under its own lock, so parallel sends never
 * pass a limit. Keys hold HMACs, never a number.
 * Stateless (worker safe): the counters live in the limiter stores.
 */
final readonly class PhoneVerificationThrottle
{
    /**
     * @param ContainerInterface|null $limiters the host's limiters by name (`limiter.<name>` services)
     */
    public function __construct(
        private AuthKitAttemptLimiter $limiter,
        private ?ContainerInterface $limiters = null,
    ) {
    }

    /**
     * Consumes one send for the account, the number and the client IP; false when any window refuses it.
     *
     * @param string $secret HMAC key of the number fingerprint
     * @param string $subject account key ({@see PhoneVerificationCodes::subject()})
     * @param PhoneVerificationPurpose $purpose 2.15.0: the counters of the QR step-up are separate
     */
    public function allowSend(ProfileSettings $profile, string $secret, string $subject, string $number, ?string $clientIp, PhoneVerificationPurpose $purpose = PhoneVerificationPurpose::Verification): bool
    {
        $keys = [
            'per_user'   => 'u:' . $subject,
            'per_ip'     => 'i:' . ($clientIp ?? 'unknown'),
            'per_number' => 'n:' . hash_hmac('sha256', 'number' . "\0" . $number, $secret),
        ];
        // The verification keeps its keys from before 2.15.0 (no counter restarts on upgrade).
        $prefix = $purpose === PhoneVerificationPurpose::StepUp ? 'step_up:' : '';
        foreach ($keys as $window => $key) {
            [$limit, $seconds] = $this->sendWindow($profile, $window, $purpose);
            if (!$this->limiter->consume('phone_verification:' . $profile->name . ':' . $prefix . $key, $limit, $seconds)
                || !$this->namedLimiterAccepts($profile, $window, $prefix . $key)) {
                return false;
            }
        }

        return true;
    }

    private function namedLimiterAccepts(ProfileSettings $profile, string $window, string $key): bool
    {
        $named = $profile->phoneVerification['limiters'][$window] ?? null;
        if (!is_string($named) || $named === '' || $this->limiters?->has($named) !== true) {
            return true;
        }
        $factory = $this->limiters->get($named);

        return !$factory instanceof RateLimiterFactoryInterface || $factory->create($key)->consume()->isAccepted();
    }

    /**
     * Consumes one password confirmation attempt of the account; false over `rate_limit.reauth`.
     */
    public function allowReauth(ProfileSettings $profile, string $subject): bool
    {
        [$limit, $seconds] = $this->window($profile, 'reauth');

        return $this->limiter->consume('phone_verification:' . $profile->name . ':r:' . $subject, $limit, $seconds);
    }

    /**
     * Gives back the attempt of a successful password confirmation (only failures count).
     */
    public function releaseReauth(ProfileSettings $profile, string $subject): void
    {
        [, $seconds] = $this->window($profile, 'reauth');
        $this->limiter->release('phone_verification:' . $profile->name . ':r:' . $subject, $seconds);
    }

    /**
     * The send window of a purpose: `rate_limit.step_up_<window>` for the QR step-up when it is set, else
     * `rate_limit.<window>`.
     *
     * @return array{0: int, 1: int}
     */
    private function sendWindow(ProfileSettings $profile, string $window, PhoneVerificationPurpose $purpose): array
    {
        $stepUp = 'step_up_' . $window;

        return $this->window($profile, $purpose === PhoneVerificationPurpose::StepUp && is_array($profile->phoneVerification['rate_limit'][$stepUp] ?? null) ? $stepUp : $window);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function window(ProfileSettings $profile, string $name): array
    {
        $window = $profile->phoneVerification['rate_limit'][$name] ?? null;
        $limit  = is_array($window) && is_int($window['limit'] ?? null) ? $window['limit'] : 5;
        $period = is_array($window) && is_int($window['window'] ?? null) ? $window['window'] : 3600;

        return [$limit, $period];
    }
}
