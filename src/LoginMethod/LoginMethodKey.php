<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod;

use function is_string;
use function preg_match;
use function strtolower;
use function trim;

/**
 * The key of a sign-in method (2.13.0), the only value the "last sign-in method" cookie holds: `password`, `passkey`,
 * `magic_link`, `social:<provider>` or `sso:<provider>`. No e-mail, no user id, no other personal data.
 *
 * Pure functions, no state (worker safe).
 */
final class LoginMethodKey
{
    public const PASSWORD = 'password';

    public const PASSKEY = 'passkey';

    public const MAGIC_LINK = 'magic_link';

    public const SOCIAL = 'social';

    public const SSO = 'sso';

    /** The provider keys AuthKit routes accept (`[a-z0-9_-]`), at most 59 characters as SAML ones. */
    private const PATTERN = '/^(?:password|passkey|magic_link|(?:social|sso):[a-z0-9_\-]{1,59})$/D';

    public static function social(string $provider): ?string
    {
        return self::normalize(self::SOCIAL . ':' . strtolower(trim($provider)));
    }

    public static function sso(string $provider): ?string
    {
        return self::normalize(self::SSO . ':' . strtolower(trim($provider)));
    }

    /**
     * The key when the value has the exact shape of one, else null: a cookie value is untrusted input.
     */
    public static function normalize(mixed $value): ?string
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1 ? $value : null;
    }

    /**
     * `social` or `sso` and the provider key of a provider method, else null.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function provider(string $key): ?array
    {
        return preg_match('/^(social|sso):(.+)$/D', $key, $match) === 1 ? [$match[1], $match[2]] : null;
    }
}
