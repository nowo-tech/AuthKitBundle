<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\SocialLogin;

use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\SocialLogin\OAuth2Client;
use Nowo\AuthKitBundle\SocialLogin\Oidc\MicrosoftEmailVerifier;
use Nowo\AuthKitBundle\SocialLogin\ProviderEndpointCatalog;
use Nowo\AuthKitBundle\SocialLogin\SocialUserProfile;
use Nowo\AuthKitBundle\Tests\Support\Oidc\FakeMicrosoft;
use Nowo\AuthKitBundle\Tests\Support\Oidc\OidcStack;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function json_encode;
use function parse_str;
use function parse_url;
use function strlen;

use const JSON_THROW_ON_ERROR;
use const PHP_URL_QUERY;

/**
 * AK-MS-VERIFIED (2.12.1): the built-in `microsoft` provider takes its e-mail verification from the validated ID token,
 * never from userinfo; every other provider is unchanged.
 */
final class OAuth2ClientMicrosoftTest extends TestCase
{
    private const NOW = 1795600800; // OidcStack's clock

    public function testOnlyMicrosoftGetsANonceAndItIsSentOnTheAuthorizeUrl(): void
    {
        $client = new OAuth2Client(new MockHttpClient(), new ProviderEndpointCatalog());
        $nonce  = $client->nonceFor($this->credential(' Microsoft '));

        self::assertIsString($nonce);
        self::assertSame(43, strlen($nonce));
        self::assertNotSame($nonce, $client->nonceFor($this->credential()));
        self::assertNull($client->nonceFor($this->credential('google')));

        parse_str((string) parse_url($client->buildAuthorizeUrl($this->credential(), 'https://app.test/cb', 'st', null, [], null, $nonce), PHP_URL_QUERY), $query);
        self::assertSame($nonce, $query['nonce']);
        parse_str((string) parse_url($client->buildAuthorizeUrl($this->credential('google'), 'https://app.test/cb', 'st'), PHP_URL_QUERY), $query);
        self::assertArrayNotHasKey('nonce', $query);
    }

    public function testWorkTenantWithoutEdovIsNotVerified(): void
    {
        $profile = $this->fetch(['sub' => 'pairwise-sub', 'email' => 'ada@example.com'], (new FakeMicrosoft(self::NOW))->idToken());

        self::assertSame('ada@example.com', $profile->email);
        self::assertFalse($profile->emailVerified);
    }

    public function testWorkTenantWithEdovIsVerified(): void
    {
        $profile = $this->fetch(['sub' => 'pairwise-sub', 'email' => 'Ada@Example.com'], (new FakeMicrosoft(self::NOW))->idToken(claims: ['xms_edov' => true]));

        // The address is the token's own `email` claim.
        self::assertSame('ada@example.com', $profile->email);
        self::assertTrue($profile->emailVerified);
        self::assertSame('pairwise-sub', $profile->id);
        // Still an OAuth2 profile: existing links (issuer null) keep signing in.
        self::assertNull($profile->issuer);
        self::assertNull($profile->idTokenClaims);
    }

    public function testConsumerTenantIsVerified(): void
    {
        $profile = $this->fetch(['sub' => 'pairwise-sub', 'email' => 'ada@example.com'], (new FakeMicrosoft(self::NOW))->idToken(MicrosoftEmailVerifier::CONSUMER_TENANT));

        self::assertTrue($profile->emailVerified);
    }

    public function testUserinfoEmailVerifiedIsNeverTrustedForMicrosoft(): void
    {
        $userinfo = ['sub' => 'pairwise-sub', 'email' => 'ada@example.com', 'email_verified' => true];

        // No ID token, no verifier, or a forged token: unknown, whatever userinfo claims.
        self::assertNull($this->fetch($userinfo, null)->emailVerified);
        self::assertNull($this->fetch($userinfo, (new FakeMicrosoft(self::NOW))->idToken(claims: ['xms_edov' => true]), 'nonce-1', false)->emailVerified);
        self::assertNull($this->fetch($userinfo, (new FakeMicrosoft(self::NOW))->idToken(claims: ['xms_edov' => true]), null)->emailVerified);
        self::assertNull($this->fetch($userinfo, (new FakeMicrosoft(self::NOW))->idToken(claims: ['xms_edov' => true, 'aud' => 'other']))->emailVerified);
        self::assertSame('ada@example.com', $this->fetch($userinfo, null)->email);
    }

    public function testAUserPrincipalNameIsNeverTheAddress(): void
    {
        // A directory profile with only a UPN, and no usable ID token: no address at all, so nothing can be linked.
        $profile = $this->fetch(['id' => 'object-id', 'mail' => null, 'userPrincipalName' => 'ada@example.com'], null);
        self::assertNull($profile->email);
        self::assertNull($profile->emailVerified);

        // With a work token without `xms_edov`: the token's address, not verified.
        $profile = $this->fetch(['id' => 'object-id', 'mail' => null, 'userPrincipalName' => 'ada@example.com'], (new FakeMicrosoft(self::NOW))->idToken());
        self::assertSame('ada@example.com', $profile->email);
        self::assertFalse($profile->emailVerified);
    }

    public function testAUserPrincipalNameOtherThanTheTokenEmailRefusesTheSignIn(): void
    {
        $this->expectException(RuntimeException::class);
        $this->fetch(['id' => 'object-id', 'mail' => null, 'userPrincipalName' => 'mallory@example.com'], (new FakeMicrosoft(self::NOW))->idToken(claims: ['xms_edov' => true]));
    }

    public function testAnotherUserinfoEmailRefusesTheSignIn(): void
    {
        $this->expectException(RuntimeException::class);
        $this->fetch(['sub' => 'pairwise-sub', 'email' => 'mallory@example.com'], (new FakeMicrosoft(self::NOW))->idToken(MicrosoftEmailVerifier::CONSUMER_TENANT));
    }

    public function testGoogleIsUnchanged(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['sub' => 'g-1', 'email' => 'ada@example.com', 'email_verified' => true], JSON_THROW_ON_ERROR)),
            new MockResponse(json_encode(['sub' => 'g-1', 'email' => 'ada@example.com'], JSON_THROW_ON_ERROR)),
        ]);
        $microsoft = new FakeMicrosoft(self::NOW);
        $client    = new OAuth2Client($http, new ProviderEndpointCatalog(), microsoftEmail: new MicrosoftEmailVerifier((new OidcStack($microsoft))->validator));

        self::assertTrue($client->fetchUserProfile($this->credential('google'), 'tok', 'not-checked', 'nonce-1')->emailVerified);
        self::assertNull($client->fetchUserProfile($this->credential('google'), 'tok')->emailVerified);
        // The Microsoft keys are never fetched for another provider.
        self::assertSame([], $microsoft->requests);
    }

    /**
     * @param array<string, mixed> $userinfo
     */
    private function fetch(array $userinfo, ?string $idToken, ?string $nonce = 'nonce-1', bool $withVerifier = true): SocialUserProfile
    {
        $http   = new MockHttpClient([new MockResponse(json_encode($userinfo, JSON_THROW_ON_ERROR))]);
        $client = new OAuth2Client(
            $http,
            new ProviderEndpointCatalog(),
            microsoftEmail: $withVerifier ? new MicrosoftEmailVerifier((new OidcStack(new FakeMicrosoft(self::NOW)))->validator) : null,
        );

        return $client->fetchUserProfile($this->credential(), 'tok', $idToken, $nonce);
    }

    private function credential(string $provider = 'microsoft'): SocialLoginCredential
    {
        return (new SocialLoginCredential())->setProvider($provider)->setClientId(FakeMicrosoft::CLIENT_ID)->setClientSecret('s');
    }
}
