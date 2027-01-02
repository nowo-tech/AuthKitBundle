<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\SocialLogin\Oidc;

use InvalidArgumentException;
use OpenSSLAsymmetricKey;
use SensitiveParameter;

use function base64_decode;
use function chunk_split;
use function in_array;
use function is_array;
use function openssl_error_string;
use function openssl_pkey_get_details;
use function openssl_pkey_get_private;
use function ord;
use function preg_match;
use function preg_replace;
use function str_contains;
use function str_replace;
use function strlen;
use function trim;

use const OPENSSL_KEYTYPE_EC;

/**
 * The Sign in with Apple private key (the `.p8` file), as a person pastes it (2.16.4).
 *
 * A form field that drops or mangles line breaks (a password input strips them) turns the PEM into something
 * OpenSSL refuses. {@see self::normalise()} accepts the PEM on one line, with spaces, tabs, `\r\n` or `\r` instead of
 * line feeds, or with literal `\n` / `\r\n` sequences (a key copied out of JSON or an `.env` file), and rebuilds it as
 * the label line, the base64 body in 64-column lines, and the end line.
 *
 * Labels: `PRIVATE KEY` (PKCS#8, what Apple ships) and `EC PRIVATE KEY` (SEC1, the same key converted by
 * `openssl ec`) are kept as they are; any other label (`ENCRYPTED PRIVATE KEY`, `RSA PRIVATE KEY`, a certificate) is
 * refused.
 *
 * A bare base64 body with no BEGIN / END lines is accepted and wrapped as `PRIVATE KEY` (PKCS#8): that is the only
 * form Apple hands out, the body must decode strictly to a DER SEQUENCE, and {@see self::error()} (used on save and on
 * every signature) still requires OpenSSL to parse the result as a P-256 private key, so a body of any other kind is
 * refused, never misread.
 *
 * The body may hold base64 characters only, and the input is at most {@see self::MAX_LENGTH} bytes (a P-256 `.p8` is
 * about 250). Messages are fixed strings: no key material ever reaches an exception message or a log.
 */
final class ApplePrivateKey
{
    /** Upper bound for the pasted value, in bytes (a P-256 PKCS#8 PEM is about 250; a SEC1 one about 230). */
    public const MAX_LENGTH = 4096;

    public const LABEL_PKCS8 = 'PRIVATE KEY';

    private const LABELS = [self::LABEL_PKCS8, 'EC PRIVATE KEY'];

    private const ERROR_SHAPE = 'The Apple private key must be the PEM of the .p8 file (-----BEGIN PRIVATE KEY----- … -----END PRIVATE KEY-----).';

    private const ERROR_LENGTH = 'The Apple private key is too long to be a .p8 key.';

    private const ERROR_LABEL = 'The Apple private key must be an unencrypted PRIVATE KEY (.p8), not another kind of PEM.';

    private const ERROR_BODY = 'The Apple private key body must be base64 (letters, digits, +, / and trailing =).';

    private const ERROR_KEY = 'The Apple private key must be the P-256 private key (.p8) of a Sign in with Apple key.';

    /**
     * @throws InvalidArgumentException when the value is not a PEM (or a bare base64 body) of a private key
     */
    public static function normalise(#[SensitiveParameter] string $value): string
    {
        if (strlen($value) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(self::ERROR_LENGTH);
        }

        // Literal escape sequences first (`\r\n`, `\n`, `\r`), then real CR / CRLF, all to one line feed.
        $text = trim(str_replace(['\r\n', '\n', '\r', "\r\n", "\r"], "\n", $value));
        if ($text === '') {
            throw new InvalidArgumentException(self::ERROR_SHAPE);
        }

        $label = self::LABEL_PKCS8;
        $body  = $text;
        if (preg_match('/\A-----BEGIN ([A-Z]+(?:\s+[A-Z]+)*)-----(.*)-----END ([A-Z]+(?:\s+[A-Z]+)*)-----\z/s', $text, $m) === 1) {
            $label = (string) preg_replace('/\s+/', ' ', $m[1]);
            if ($label !== (string) preg_replace('/\s+/', ' ', $m[3])) {
                throw new InvalidArgumentException(self::ERROR_SHAPE);
            }
            if (!in_array($label, self::LABELS, true)) {
                throw new InvalidArgumentException(self::ERROR_LABEL);
            }
            $body = $m[2];
        } elseif (str_contains($text, '-----')) {
            throw new InvalidArgumentException(self::ERROR_SHAPE);
        }

        $body = (string) preg_replace('/\s+/', '', $body);
        if (preg_match('/\A[A-Za-z0-9+\/]+={0,2}\z/', $body) !== 1 || strlen($body) % 4 !== 0) {
            throw new InvalidArgumentException(self::ERROR_BODY);
        }
        $der = base64_decode($body, true);
        // A private key, in either encoding, is a DER SEQUENCE (0x30).
        if ($der === false || $der === '' || ord($der[0]) !== 0x30) {
            throw new InvalidArgumentException(self::ERROR_BODY);
        }

        return '-----BEGIN ' . $label . "-----\n" . chunk_split($body, 64, "\n") . '-----END ' . $label . "-----\n";
    }

    /**
     * The P-256 private key the value holds, after {@see self::normalise()}.
     *
     * @throws InvalidArgumentException when the value is not the PEM of a P-256 private key
     */
    public static function load(#[SensitiveParameter] string $value): OpenSSLAsymmetricKey
    {
        $key     = @openssl_pkey_get_private(self::normalise($value));
        $details = $key === false ? false : openssl_pkey_get_details($key);
        // Drain OpenSSL's error queue so nothing about the key surfaces in a later, unrelated error.
        while (openssl_error_string() !== false) {
        }
        $curve = null;
        if (is_array($details) && $details['type'] === OPENSSL_KEYTYPE_EC) {
            /** @var array{curve_name?: string} $ec */
            $ec    = $details['ec'];
            $curve = $ec['curve_name'] ?? null;
        }
        if ($key === false || $curve !== 'prime256v1') {
            throw new InvalidArgumentException(self::ERROR_KEY);
        }

        return $key;
    }

    /**
     * For save-time validation (a form constraint, a seeder): why the value is refused, or null when it is a P-256
     * private key AuthKit can sign with. The message never carries the key.
     */
    public static function error(#[SensitiveParameter] string $value): ?string
    {
        try {
            self::load($value);
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }

        return null;
    }
}
