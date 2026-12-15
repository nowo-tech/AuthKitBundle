<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

/**
 * Delivers a phone verification code (2.12.0, REQ-ARCH-001 rule 3: framework-free port), for the `phone_verification`
 * feature and the QR sign-in SMS step-up (`qr_login.approve_requires: sms_code`).
 *
 * Alias this interface to your notifier; nowo-tech/sms-kit-bundle ships one
 * (`Nowo\SmsKitBundle\AuthKit\SmsPhoneVerificationNotifier`, `nowo_sms_kit.auth_kit.phone_verification.enabled`). The
 * default ({@see NullPhoneVerificationNotifier}) is never available: the verification routes then answer 404 and an
 * SMS step-up refuses the approval (never skipped).
 *
 * Security contract: send the code only to {@see PhoneVerificationMessage::number()} (the number stored on the
 * account, never request input), never log the code nor the full number (use
 * {@see PhoneVerificationMessage::$maskedNumber}), and throw {@see PhoneVerificationDeliveryException} when the number
 * or a send budget refuses the delivery. Implementations must be stateless (FrankenPHP worker mode).
 */
interface PhoneVerificationNotifierInterface
{
    /**
     * Whether codes can be delivered now (a transport is configured). False hides the feature (404) and refuses an SMS
     * step-up.
     */
    public function isAvailable(): bool;

    /**
     * Sends (or schedules) the code.
     *
     * @throws PhoneVerificationDeliveryException when the delivery is refused (generic error, nothing else is sent)
     */
    public function send(PhoneVerificationMessage $message): void;
}
