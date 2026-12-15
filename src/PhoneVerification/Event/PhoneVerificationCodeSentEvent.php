<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Event;

/**
 * A code was handed to the notifier (2.12.0), for a verification or a QR step-up.
 */
final class PhoneVerificationCodeSentEvent extends PhoneVerificationEvent
{
}
