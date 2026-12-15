<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Internal\HiddenValues;

use function is_string;

/**
 * Result of {@see PhoneVerificationCodes::issue()} (2.12.0): the new code (to hand to the notifier once, never stored
 * in clear) or, while the resend cooldown runs, the seconds to wait. The code is not a property (internal
 * {@see \WeakMap}): a dump of the result never shows it.
 */
final readonly class PhoneVerificationIssue
{
    private const CODE = 'code';

    /**
     * @param string|null $code the new code (null while the cooldown runs; hidden)
     * @param DateTimeImmutable|null $expiresAt when the new code stops being accepted
     * @param int $retryAfter seconds before another code can be sent (0 with a code)
     */
    public function __construct(
        ?string $code,
        public ?DateTimeImmutable $expiresAt,
        public int $retryAfter = 0,
    ) {
        HiddenValues::put($this, [self::CODE => $code]);
    }

    /**
     * The new code, or null while the cooldown runs (also on a clone).
     */
    public function code(): ?string
    {
        $code = HiddenValues::get($this, self::CODE);

        return is_string($code) ? $code : null;
    }
}
