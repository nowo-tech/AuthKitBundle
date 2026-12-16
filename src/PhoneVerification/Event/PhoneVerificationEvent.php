<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Event;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Base of the phone verification audit events (2.12.0). Payloads carry the masked number (`+34 ••• •• 12`) only: never
 * the code nor the full number.
 */
abstract class PhoneVerificationEvent extends Event
{
    /**
     * @param string $profile AuthKit profile name
     * @param AuthUserRef $user the account (framework-free)
     * @param string $maskedNumber the number, masked
     * @param PhoneVerificationPurpose $purpose verification or QR step-up
     */
    public function __construct(
        public readonly string $profile,
        public readonly AuthUserRef $user,
        public readonly string $maskedNumber,
        public readonly PhoneVerificationPurpose $purpose = PhoneVerificationPurpose::Verification,
    ) {
    }
}
