<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use function preg_match;
use function preg_replace;
use function substr;

/**
 * Masked phone numbers for logs, event payloads and screens (2.12.0): `+34 ••• •• 12` (the `+`, the first two digits
 * and the last two). Anything that is not an E.164 number becomes `•••`. Stateless.
 */
final class PhoneNumberMask
{
    /** Pattern of an E.164 number. */
    public const E164 = '/^\+[1-9]\d{6,14}$/D';

    /**
     * @codeCoverageIgnore Static helper: never instantiated
     */
    private function __construct()
    {
    }

    /**
     * The masked number.
     */
    public static function mask(?string $number): string
    {
        $number = self::normalize($number);
        if ($number === null) {
            return '•••';
        }

        return substr($number, 0, 3) . ' ••• •• ' . substr($number, -2);
    }

    /**
     * The E.164 number without whitespace, or null when the value is not one.
     */
    public static function normalize(?string $number): ?string
    {
        if ($number === null) {
            return null;
        }
        $number = (string) preg_replace('/\s+/u', '', $number);

        return preg_match(self::E164, $number) === 1 ? $number : null;
    }
}
