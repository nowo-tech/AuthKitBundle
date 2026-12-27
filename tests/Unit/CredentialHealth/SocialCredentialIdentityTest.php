<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\CredentialHealth;

use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialIdentity;
use Nowo\CredentialHealthContract\CredentialHealthReport;
use Nowo\CredentialHealthContract\CredentialKind;
use Nowo\CredentialHealthContract\CredentialSource;
use Nowo\CredentialHealthContract\CredentialStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 2.16.0: keys, vendors, kinds and labels are built from public columns and accepted by the contract.
 */
final class SocialCredentialIdentityTest extends TestCase
{
    public function testKeys(): void
    {
        self::assertSame('social.microsoft.7', SocialCredentialIdentity::key(7, ' Microsoft '));
        self::assertSame('social.acme-sso_2.12', SocialCredentialIdentity::key(12, 'acme-sso_2'));
        self::assertSame('social.custom.3', SocialCredentialIdentity::key(3, 'a-very-long-provider-slug-1234'));
        self::assertSame('social.custom.4', SocialCredentialIdentity::key(4, 'acme corp'));
        self::assertSame('social.custom.5', SocialCredentialIdentity::key(5, '1password'));
        self::assertSame('social.sso.6', SocialCredentialIdentity::key(6, 'acme-corp', true), 'enterprise SSO: neutral slug');
        self::assertSame('auth-kit', SocialCredentialIdentity::KIT);
    }

    /**
     * @return iterable<string, array{string, string|null, string|null, string}>
     */
    public static function vendors(): iterable
    {
        yield 'built-in' => ['Google', null, null, 'google'];
        yield 'entra under a custom slug' => ['acme', 'https://login.microsoftonline.com/tenant-id/v2.0', null, 'microsoft'];
        yield 'entra token url' => ['acme', null, 'https://login.microsoftonline.com/x/oauth2/v2.0/token', 'microsoft'];
        yield 'sub-domain' => ['acme', 'https://eu.accounts.google.com', null, 'google'];
        yield 'look-alike host' => ['acme', 'https://evilmicrosoftonline.com', null, 'oidc'];
        yield 'generic oidc' => ['keycloak', 'https://sso.example.com/realms/a', null, 'oidc'];
        yield 'generic oauth2' => ['custom', null, 'https://oauth.example.com/token', 'oauth2'];
        yield 'not a url' => ['custom', '   ', 'not a url', 'oauth2'];
        yield 'slug named oidc' => ['oidc', null, null, 'oauth2'];
    }

    #[DataProvider('vendors')]
    public function testVendors(string $provider, ?string $issuer, ?string $tokenUrl, string $vendor): void
    {
        self::assertSame($vendor, SocialCredentialIdentity::vendor($provider, $issuer, $tokenUrl));
    }

    public function testKindsAndLabels(): void
    {
        self::assertSame(CredentialKind::PrivateKey, SocialCredentialIdentity::kind('apple'));
        self::assertSame(CredentialKind::ClientSecret, SocialCredentialIdentity::kind('microsoft'));

        self::assertSame('Microsoft sign-in · client secret · client id …1a2b', SocialCredentialIdentity::label('microsoft', false, '00000000-0000-0000-0000-0000cafe1a2b'));
        self::assertSame('Microsoft SSO · client secret', SocialCredentialIdentity::label('microsoft', true, '00000000-0000-0000-0000-0000cafe1a2b'));
        self::assertSame('Apple sign-in · private key', SocialCredentialIdentity::label('apple', false, 'com.example.web'));
        self::assertSame('OAuth sign-in · client secret', SocialCredentialIdentity::label('unknown', false, 'ab'));
        self::assertSame('OpenID Connect sign-in · client secret', SocialCredentialIdentity::label('oidc', false, 'abcd'));
    }

    public function testTheContractAcceptsEveryLabelAndKey(): void
    {
        foreach (['google', 'github', 'microsoft', 'gitlab', 'apple', 'linkedin', 'slack', 'oidc', 'oauth2'] as $vendor) {
            $report = new CredentialHealthReport(
                SocialCredentialIdentity::key(1, $vendor),
                SocialCredentialIdentity::KIT,
                $vendor,
                SocialCredentialIdentity::kind($vendor),
                null,
                CredentialSource::Db,
                CredentialStatus::Unknown,
                SocialCredentialIdentity::label($vendor, false, '123456789012-abcdefghijklmnopqrstuvwxyz012345.apps.googleusercontent.com'),
            );
            self::assertSame('auth-kit|social.' . $vendor . '.1|', $report->identity());
        }
    }
}
