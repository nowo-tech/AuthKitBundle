<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

/**
 * Default {@see PhoneVerificationNotifierInterface} (2.12.0): never available, so the phone verification routes answer
 * 404 and an SMS step-up refuses the approval until a real notifier is aliased.
 */
final class NullPhoneVerificationNotifier implements PhoneVerificationNotifierInterface
{
    public function isAvailable(): bool
    {
        return false;
    }

    /**
     * @throws PhoneVerificationDeliveryException always
     */
    public function send(PhoneVerificationMessage $message): void
    {
        throw new PhoneVerificationDeliveryException('No phone verification notifier is configured (alias Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface).');
    }
}
