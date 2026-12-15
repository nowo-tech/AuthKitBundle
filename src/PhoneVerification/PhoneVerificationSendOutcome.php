<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use DateTimeImmutable;

/**
 * Result of {@see PhoneVerificationManager::send()} (2.12.0). Only {@see self::SENT} handed a code to the notifier.
 */
final readonly class PhoneVerificationSendOutcome
{
    /** A code was sent. */
    public const SENT = 'sent';

    /** The resend cooldown runs ({@see self::$retryAfter} seconds). */
    public const COOLDOWN = 'cooldown';

    /** A send limit refused it. */
    public const THROTTLED = 'throttled';

    /** The account has no E.164 number in `qr_login.phone_field`. */
    public const NO_NUMBER = 'no_number';

    /** The notifier refused the number or the send (generic message only). */
    public const REFUSED = 'refused';

    /** No notifier is available, or the request has no session to bind the code to. */
    public const UNAVAILABLE = 'unavailable';

    public function __construct(
        public string $status,
        public ?DateTimeImmutable $expiresAt = null,
        public int $retryAfter = 0,
    ) {
    }

    public function sent(): bool
    {
        return $this->status === self::SENT;
    }
}
