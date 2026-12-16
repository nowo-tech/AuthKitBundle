<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Event;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;

/**
 * A code died unused (2.12.0): its attempts were exhausted (a QR step-up then denies the sign-in) or the account's
 * number changed meanwhile. Also dispatched when the notifier refused a send.
 */
final class PhoneVerificationFailedEvent extends PhoneVerificationEvent
{
    /** Wrong codes beyond the attempts allowed. */
    public const REASON_ATTEMPTS = 'attempts_exhausted';

    /** The number changed after the code was sent. */
    public const REASON_NUMBER_CHANGED = 'number_changed';

    /** The notifier refused the send (number policy, send budget, no transport). */
    public const REASON_DELIVERY = 'delivery_refused';

    public function __construct(
        string $profile,
        AuthUserRef $user,
        string $maskedNumber,
        PhoneVerificationPurpose $purpose,
        public readonly string $reason,
    ) {
        parent::__construct($profile, $user, $maskedNumber, $purpose);
    }
}
