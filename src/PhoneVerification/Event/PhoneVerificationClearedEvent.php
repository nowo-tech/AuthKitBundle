<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Event;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;

/**
 * `qr_login.phone_verified_field` was cleared (2.12.0): by {@see PhoneVerificationManager::clear()}
 * (an administrator, the host) or because the number changed (the new number must be verified again).
 */
final class PhoneVerificationClearedEvent extends PhoneVerificationEvent
{
    /** Cleared through the manager (admin "Clear verification", host code). */
    public const REASON_CLEARED = 'cleared';

    /** The number changed: the verification no longer applies. */
    public const REASON_NUMBER_CHANGED = 'number_changed';

    public function __construct(
        string $profile,
        AuthUserRef $user,
        string $maskedNumber,
        public readonly string $reason = self::REASON_CLEARED,
    ) {
        parent::__construct($profile, $user, $maskedNumber, PhoneVerificationPurpose::Verification);
    }
}
