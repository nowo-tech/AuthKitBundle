<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

/**
 * Why a phone verification code is sent (2.12.0): to verify the account's number, or to unlock a QR sign-in approval
 * (`qr_login.approve_requires: sms_code`). Notifiers pick the message text from it.
 */
enum PhoneVerificationPurpose: string
{
    /** Verifies the number stored on the account (sets `qr_login.phone_verified_field`). */
    case Verification = 'verification';

    /** Unlocks one QR sign-in approval on the approving phone (the code dies with the challenge). */
    case StepUp = 'step_up';
}
