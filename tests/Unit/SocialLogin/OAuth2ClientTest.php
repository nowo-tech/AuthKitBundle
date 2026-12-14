<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\SocialLogin;

use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Settings\AuthKitConfig;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\SocialLogin\OAuth2Client;
use Nowo\AuthKitBundle\SocialLogin\ProviderEndpointCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use const JSON_THROW_ON_ERROR;
use const PHP_URL_QUERY;

final class OAuth2ClientTest extends TestCase
{
    public function testBuildAuthorizeUrl(): void
    {
        $client     = new OAuth2Client(new MockHttpClient(), new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())
            ->setProvider('google')
            ->setClientId('client-123');

        $url = $client->buildAuthorizeUrl($credential, 'https://app.test/callback', 'state-1');

        self::assertStringContainsString('client_id=client-123', $url);
        self::assertStringContainsString('state=state-1', $url);
        self::assertStringContainsString('redirect_uri=', $url);
    }

    public function testExchangeCodeAndFetchProfile(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'access_token'  => 'tok',
                'refresh_token' => 'ref',
                'expires_in'    => 3600,
            ], JSON_THROW_ON_ERROR), ['http_code' => 200]),
            new MockResponse(json_encode([
                'sub'            => 'uid-1',
                'email'          => 'user@example.com',
                'email_verified' => true,
                'name'           => 'User',
            ], JSON_THROW_ON_ERROR), ['http_code' => 200]),
        ]);

        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())
            ->setProvider('google')
            ->setClientId('id')
            ->setClientSecret('secret');

        $tokens = $client->exchangeCode($credential, 'code', 'https://app.test/callback');
        self::assertSame('tok', $tokens['access_token']);
        self::assertSame('ref', $tokens['refresh_token']);

        $profile = $client->fetchUserProfile($credential, 'tok');
        self::assertSame('uid-1', $profile->id);
        self::assertSame('user@example.com', $profile->email);
        self::assertTrue($profile->emailVerified);
    }

    public function testTokenAndUserinfoCallsUseExplicitTimeouts(): void
    {
        $options = [];
        $http    = new MockHttpClient(static function (string $method, string $url, array $requestOptions) use (&$options): MockResponse {
            $options[] = [$requestOptions['timeout'], $requestOptions['max_duration']];

            return new MockResponse(json_encode(['access_token' => 'tok', 'sub' => 'uid-1'], JSON_THROW_ON_ERROR));
        });

        $client     = new OAuth2Client($http, new ProviderEndpointCatalog(), 3.0, 7.0);
        $credential = (new SocialLoginCredential())
            ->setProvider('google')
            ->setClientId('id')
            ->setClientSecret('secret');

        $client->exchangeCode($credential, 'code', 'https://app.test/callback');
        $client->fetchUserProfile($credential, 'tok');

        self::assertSame([[3.0, 7.0], [3.0, 7.0]], $options);
    }

    public function testExchangeCodeRequiresAccessToken(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['error' => 'invalid'], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('s');

        $this->expectException(RuntimeException::class);
        $client->exchangeCode($credential, 'code', 'https://app.test/callback');
    }

    public function testFetchProfileRequiresSubject(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['email' => 'a@b.c'], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('s');

        $this->expectException(RuntimeException::class);
        $client->fetchUserProfile($credential, 'tok');
    }

    public function testFetchGithubEmailsList(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'id'     => 99,
                'login'  => 'octocat',
                'emails' => [
                    ['email' => 'other@ex.com', 'primary' => false],
                    ['email' => 'primary@ex.com', 'primary' => true, 'verified' => true],
                ],
            ], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('github')->setClientId('id')->setClientSecret('s');

        $profile = $client->fetchUserProfile($credential, 'tok');
        self::assertSame('99', $profile->id);
        self::assertSame('primary@ex.com', $profile->email);
        self::assertTrue($profile->emailVerified);
    }

    public function testFetchGithubEmailsWithoutPrimaryUsesFirst(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'id'     => 1,
                'emails' => [
                    ['email' => 'first@ex.com'],
                ],
            ], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('github')->setClientId('id')->setClientSecret('s');

        $profile = $client->fetchUserProfile($credential, 'tok');
        self::assertSame('first@ex.com', $profile->email);
    }

    public function testFetchGithubEmailsSkipsInvalidRowsAndReturnsNull(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'id'     => 2,
                'emails' => [
                    'not-an-array',
                    ['email' => ''],
                    ['email' => 123],
                    ['no_email' => true],
                ],
            ], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('github')->setClientId('id')->setClientSecret('s');

        $profile = $client->fetchUserProfile($credential, 'tok');
        self::assertNull($profile->email);
    }

    public function testFetchUsesDisplayNameAndSkipsBlankScalars(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'oid'         => 'oid-1',
                'email'       => '',
                'mail'        => 'mail@ex.com',
                'name'        => '   ',
                'displayName' => 'Display',
            ], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('microsoft')->setClientId('id')->setClientSecret('s');

        $profile = $client->fetchUserProfile($credential, 'tok');
        self::assertSame('oid-1', $profile->id);
        self::assertSame('mail@ex.com', $profile->email);
        self::assertSame('Display', $profile->name);
    }

    public function testExchangeCodeHandlesNonStringRefreshAndNonNumericExpires(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'access_token'  => 'tok',
                'refresh_token' => ['x'],
                'expires_in'    => 'nope',
            ], JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('s');

        $tokens = $client->exchangeCode($credential, 'code', 'https://app.test/callback');
        self::assertNull($tokens['refresh_token']);
        self::assertNull($tokens['expires_in']);
    }

    public function testBuildAuthorizeUrlAppendsWithExistingQuery(): void
    {
        $client     = new OAuth2Client(new MockHttpClient(), new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())
            ->setProvider('custom')
            ->setClientId('id')
            ->setAuthorizeUrl('https://idp.example/auth?foo=1')
            ->setTokenUrl('https://idp.example/token')
            ->setUserinfoUrl('https://idp.example/me');

        $url = $client->buildAuthorizeUrl($credential, 'https://app.test/cb', 'st');
        self::assertStringContainsString('foo=1&', $url);
    }

    #[DataProvider('emailVerifiedProvider')]
    public function testParsesEmailVerifiedVariants(mixed $raw, ?bool $expected): void
    {
        $payload = ['sub' => '1', 'email' => 'a@b.c', 'email_verified' => $raw];
        $http    = new MockHttpClient([
            new MockResponse(json_encode($payload, JSON_THROW_ON_ERROR)),
        ]);
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('s');

        $profile = $client->fetchUserProfile($credential, 'tok');
        self::assertSame($expected, $profile->emailVerified);
    }

    /**
     * @return iterable<string, array{0: mixed, 1: ?bool}>
     */
    public static function emailVerifiedProvider(): iterable
    {
        yield 'true string' => ['true', true];
        yield 'one string' => ['1', true];
        yield 'one int' => [1, true];
        yield 'false string' => ['false', false];
        yield 'zero string' => ['0', false];
        yield 'zero int' => [0, false];
        yield 'unknown' => ['maybe', null];
    }

    public function testBuildAuthorizeUrlAddsS256ChallengeWhenVerifierGiven(): void
    {
        $client     = new OAuth2Client(new MockHttpClient(), new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('client-123');
        $verifier   = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

        $url = $client->buildAuthorizeUrl($credential, 'https://app.test/callback', 'state-1', $verifier);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        self::assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', $query['code_challenge'] ?? null);
        self::assertSame('S256', $query['code_challenge_method'] ?? null);
        self::assertStringNotContainsString($verifier, $url, 'The verifier itself must never leave the server in the redirect.');
    }

    public function testBuildAuthorizeUrlOmitsPkceWithoutVerifier(): void
    {
        $client     = new OAuth2Client(new MockHttpClient(), new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('client-123');

        foreach ([null, ''] as $verifier) {
            $url = $client->buildAuthorizeUrl($credential, 'https://app.test/callback', 'state-1', $verifier);
            self::assertStringNotContainsString('code_challenge', $url);
        }
    }

    public function testExchangeCodeSendsCodeVerifier(): void
    {
        $bodies = [];
        $http   = new MockHttpClient(static function (string $method, string $url, array $options) use (&$bodies): MockResponse {
            $bodies[] = $options['body'];

            return new MockResponse(json_encode(['access_token' => 'tok'], JSON_THROW_ON_ERROR));
        });
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog());
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('secret');

        $client->exchangeCode($credential, 'code', 'https://app.test/callback', 'the-verifier');
        $client->exchangeCode($credential, 'code', 'https://app.test/callback');

        parse_str((string) $bodies[0], $withPkce);
        parse_str((string) $bodies[1], $withoutPkce);
        self::assertSame('the-verifier', $withPkce['code_verifier'] ?? null);
        self::assertSame('secret', $withPkce['client_secret'] ?? null);
        self::assertArrayNotHasKey('code_verifier', $withoutPkce);
    }

    public function testUsesPkceDefaultsAndOverrides(): void
    {
        $client = new OAuth2Client(new MockHttpClient(), new ProviderEndpointCatalog());
        $google = (new SocialLoginCredential())->setProvider('google');
        $custom = (new SocialLoginCredential())->setProvider('my_idp');

        self::assertTrue($client->usesPkce($google));
        self::assertFalse($client->usesPkce($custom));
        self::assertFalse($client->usesPkce($google, ['Google' => false]));
        self::assertTrue($client->usesPkce($custom, ['other' => false, 'MY_IDP' => true]));
    }

    public function testDeadlinesComeFromTheSettingsPortOnEveryCall(): void
    {
        $seen = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen): MockResponse {
            $seen[] = [$options['timeout'], $options['max_duration']];

            return new MockResponse(json_encode(['access_token' => 'tok', 'sub' => 'uid-1', 'email' => 'user@example.com'], JSON_THROW_ON_ERROR), ['http_code' => 200]);
        });
        $settings = $this->createMock(AuthKitConfigProviderInterface::class);
        $settings->expects(self::exactly(2))->method('current')->willReturnOnConsecutiveCalls(new AuthKitConfig(2.0, 4.0), new AuthKitConfig(3.0, 1.0));
        $client     = new OAuth2Client($http, new ProviderEndpointCatalog(), 10.0, 20.0, $settings);
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('secret');

        $client->exchangeCode($credential, 'code', 'https://app.test/callback');
        $client->fetchUserProfile($credential, 'tok');

        // The second answer is clamped by AuthKitConfig: the total limit is never below the idle timeout.
        self::assertSame([[2.0, 4.0], [3.0, 3.0]], $seen);
    }

    public function testWithoutThePortTheConfiguredDeadlinesApply(): void
    {
        $seen = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen): MockResponse {
            $seen[] = [$options['timeout'], $options['max_duration']];

            return new MockResponse(json_encode(['access_token' => 'tok'], JSON_THROW_ON_ERROR), ['http_code' => 200]);
        });
        $credential = (new SocialLoginCredential())->setProvider('google')->setClientId('id')->setClientSecret('secret');

        (new OAuth2Client($http, new ProviderEndpointCatalog(), 5.0, 7.0))->exchangeCode($credential, 'code', 'https://app.test/callback');

        self::assertSame([[5.0, 7.0]], $seen);
    }
}
