<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

/**
 * Default {@see PhoneNumberCanonicalizerInterface} (2.12.0): the E.164 number without whitespace
 * ({@see PhoneNumberMask::normalize()}). It cannot see trunk-prefix variants: store canonical E.164 numbers on the
 * account (validate them with libphonenumber on save) or install nowo-tech/sms-kit-bundle ^2.1. Stateless.
 */
final class E164PhoneNumberCanonicalizer implements PhoneNumberCanonicalizerInterface
{
    public function canonical(string $number): ?string
    {
        return PhoneNumberMask::normalize($number);
    }
}
