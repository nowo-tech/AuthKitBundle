<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

/**
 * Port (2.12.0): the canonical E.164 form of the number stored on an account. AuthKit keys the per-number send limit and
 * the code binding on it, and sends codes to it, so spellings that reach the same handset (a trunk `0` kept after the
 * country code, such as `+4407911123456` for `+447911123456`) count as one number.
 *
 * The default {@see E164PhoneNumberCanonicalizer} only strips whitespace and checks the E.164 shape;
 * nowo-tech/sms-kit-bundle ^2.1 (with `auth_kit.phone_verification.enabled`) aliases this port to a libphonenumber
 * implementation. Stateless: called on every send and check.
 */
interface PhoneNumberCanonicalizerInterface
{
    /**
     * The canonical E.164 number, or null when the value is not a phone number.
     */
    public function canonical(string $number): ?string;
}
