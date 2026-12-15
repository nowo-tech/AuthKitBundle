<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use DateTimeImmutable;
use InvalidArgumentException;
use Nowo\AuthKitBundle\Internal\HiddenValues;
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;

use function is_string;
use function preg_match;

/**
 * One phone verification code to deliver (2.12.0), given to {@see PhoneVerificationNotifierInterface::send()}.
 *
 * The code and the full number are **not** properties: they live in an internal {@see \WeakMap} keyed by this object
 * ({@see self::code()}, {@see self::number()}), so a dump, `var_export()`, `(array)` cast, `json_encode()` or
 * `serialize()` of the message (a logger context, an exception trace) never shows them, and a `clone` or an
 * unserialized copy carries neither. Built per send and never stored by the bundle (worker safe).
 */
final readonly class PhoneVerificationMessage
{
    private const CODE = 'code';

    private const NUMBER = 'number';

    /**
     * @param PhoneVerificationPurpose $purpose why the code is sent (message text)
     * @param string $number the E.164 number stored on the account (hidden, see the class comment)
     * @param string $code the code, digits only (hidden)
     * @param string $maskedNumber the number masked for logs and screens (`+34 ••• •• 12`)
     * @param DateTimeImmutable $expiresAt when the code stops being accepted
     * @param string|null $locale the recipient's locale (null: the request locale)
     * @param string|null $domain host name for the WebOTP / SMS Retriever origin-bound line (`@<domain> #<code>`); null: no line
     * @param AuthUserRef|null $user the account the code belongs to
     *
     * @throws InvalidArgumentException when the code is not digits or the number not E.164
     */
    public function __construct(
        public PhoneVerificationPurpose $purpose,
        string $number,
        string $code,
        public string $maskedNumber,
        public DateTimeImmutable $expiresAt,
        public ?string $locale = null,
        public ?string $domain = null,
        public ?AuthUserRef $user = null,
    ) {
        if (preg_match('/^\d{4,10}$/D', $code) !== 1) {
            throw new InvalidArgumentException('A phone verification code is 4 to 10 digits.');
        }
        if (preg_match('/^\+[1-9]\d{6,14}$/D', $number) !== 1) {
            throw new InvalidArgumentException('A phone verification number must be E.164 (+ and 7 to 15 digits).');
        }
        HiddenValues::put($this, [self::CODE => $code, self::NUMBER => $number]);
    }

    /**
     * The code to deliver ('' on a clone or an unserialized copy).
     */
    public function code(): string
    {
        $code = HiddenValues::get($this, self::CODE);

        return is_string($code) ? $code : '';
    }

    /**
     * The E.164 number to deliver to ('' on a clone or an unserialized copy).
     */
    public function number(): string
    {
        $number = HiddenValues::get($this, self::NUMBER);

        return is_string($number) ? $number : '';
    }
}
