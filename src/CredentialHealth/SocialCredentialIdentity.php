<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Nowo\CredentialHealthContract\CredentialHealthReport;
use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Nowo\CredentialHealthContract\CredentialKind;
use Nowo\CredentialHealthContract\CredentialRevokedEvent;

use function in_array;
use function is_string;
use function parse_url;
use function preg_match;
use function sprintf;
use function str_ends_with;
use function strtolower;
use function substr;
use function trim;

use const PHP_URL_HOST;

/**
 * 2.16.0 (credential health): how a social credential is named in a {@see CredentialHealthReport}
 * and a {@see CredentialRevokedEvent}, from public, non-secret columns only (the row id,
 * the provider slug, the client id, the issuer / token endpoint host). Never from the secret or the host-typed label.
 *
 * Stateless.
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final class SocialCredentialIdentity
{
    /** The kit id of every AuthKit report ({@see CredentialHealthReporterInterface::kit()}). */
    public const KIT = 'auth-kit';

    /** Slug used in the key when the provider slug cannot appear in it (too long, unexpected characters). */
    public const CUSTOM_SLUG = 'custom';

    /** Key slug of an enterprise SSO credential: neutral, its provider slug is the host's (often a customer) name. */
    public const SSO_SLUG = 'sso';

    /** Longest provider slug kept in a key (a longer token run would read as secret-shaped to the contract). */
    public const SLUG_MAX = 23;

    /** @var array<string, string> provider slug / vendor id => display words */
    private const VENDOR_NAMES = [
        'google'    => 'Google',
        'github'    => 'GitHub',
        'microsoft' => 'Microsoft',
        'gitlab'    => 'GitLab',
        'apple'     => 'Apple',
        'linkedin'  => 'LinkedIn',
        'slack'     => 'Slack',
        'oidc'      => 'OpenID Connect',
        'oauth2'    => 'OAuth',
    ];

    /** @var array<string, string> host suffix of an issuer / token endpoint => vendor id */
    private const VENDOR_HOSTS = [
        'login.microsoftonline.com'        => 'microsoft',
        'login.microsoftonline.us'         => 'microsoft',
        'login.partner.microsoftonline.cn' => 'microsoft',
        'login.microsoft.com'              => 'microsoft',
        'accounts.google.com'              => 'google',
        'gitlab.com'                       => 'gitlab',
        'appleid.apple.com'                => 'apple',
        'www.linkedin.com'                 => 'linkedin',
        'slack.com'                        => 'slack',
        'github.com'                       => 'github',
    ];

    /**
     * `social.<provider>.<id>`: the integer row id makes it unique and stable across a rotation of the secret; the
     * provider slug is kept only when it is short lower-case letters, digits, `_` and `-` ({@see self::CUSTOM_SLUG}
     * otherwise); an enterprise SSO credential is always `social.sso.<id>` ({@see self::SSO_SLUG}).
     */
    public static function key(int $id, string $provider, bool $enterprise = false): string
    {
        $slug = $enterprise ? self::SSO_SLUG : strtolower(trim($provider));
        if (preg_match('/^[a-z][a-z0-9_-]{0,' . (self::SLUG_MAX - 1) . '}$/D', $slug) !== 1) {
            $slug = self::CUSTOM_SLUG;
        }

        return sprintf('social.%s.%d', $slug, $id);
    }

    /**
     * The vendor id: a built-in provider's own slug, else the vendor recognised from the issuer or token endpoint host
     * (an enterprise Microsoft Entra ID credential under a custom slug is `microsoft`), else `oidc` (an issuer is set)
     * or `oauth2`.
     */
    public static function vendor(string $provider, ?string $issuer, ?string $tokenUrl): string
    {
        $slug = strtolower(trim($provider));
        if (isset(self::VENDOR_NAMES[$slug]) && !in_array($slug, ['oidc', 'oauth2'], true)) {
            return $slug;
        }
        foreach ([$issuer, $tokenUrl] as $url) {
            $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
            if (!is_string($host)) {
                continue;
            }
            $host = strtolower($host);
            foreach (self::VENDOR_HOSTS as $suffix => $vendor) {
                if ($host === $suffix || str_ends_with($host, '.' . $suffix)) {
                    return $vendor;
                }
            }
        }

        return is_string($issuer) && trim($issuer) !== '' ? 'oidc' : 'oauth2';
    }

    /** Apple's "secret" is the `.p8` private key AuthKit signs its client secret with; every other one is a client secret. */
    public static function kind(string $vendor): CredentialKind
    {
        return $vendor === 'apple' ? CredentialKind::PrivateKey : CredentialKind::ClientSecret;
    }

    /**
     * Words only, from constants and the vendor: `Microsoft sign-in · client secret · client id …1a2b`. The last 4
     * characters of the client id only for a consumer credential (an application the instance registered itself),
     * never for an enterprise one (a tenant's own application).
     */
    public static function label(string $vendor, bool $enterprise, string $clientId): string
    {
        $label = sprintf('%s %s · %s', self::VENDOR_NAMES[$vendor] ?? 'OAuth', $enterprise ? 'SSO' : 'sign-in', self::kind($vendor) === CredentialKind::PrivateKey ? 'private key' : 'client secret');
        $last4 = substr(trim($clientId), -4);
        if (!$enterprise && preg_match('/^[A-Za-z0-9]{4}$/D', $last4) === 1 && trim($clientId) !== $last4) {
            $label .= ' · client id …' . $last4;
        }

        return $label;
    }
}
