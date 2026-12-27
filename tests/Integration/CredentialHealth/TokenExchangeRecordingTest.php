<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\CredentialHealth;

use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\SocialLogin\OAuth2Client;
use Nowo\AuthKitBundle\SocialLogin\Oidc\OidcException;
use Nowo\AuthKitBundle\SocialLogin\ProviderEndpointCatalog;
use Nowo\AuthKitBundle\Tests\Support\Oidc\FakeIdp;
use Nowo\AuthKitBundle\Tests\Support\Oidc\OidcStack;
use Nowo\CredentialHealthContract\CredentialRevokedEvent;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;

use function json_encode;
use function parse_url;
use function str_ends_with;

use const PHP_URL_PATH;

/**
 * 2.16.0: both token-exchange call sites (OAuth2Client for the OAuth2 providers and Microsoft, OidcClient for the OIDC
 * providers) record their outcome; the exchange itself behaves exactly as before.
 */
final class TokenExchangeRecordingTest extends TestCase
{
    private CredentialHealthHarness $db;

    private SocialCredentialOutcomeRecorder $recorder;

    protected function setUp(): void
    {
        $this->db       = new CredentialHealthHarness();
        $this->recorder = new SocialCredentialOutcomeRecorder($this->db->registry, null, $this->db->dispatcher());
    }

    public function testOAuth2Exchanges(): void
    {
        $credential = $this->db->credential('microsoft');
        $client     = static fn (MockResponse $response, ?SocialCredentialOutcomeRecorder $outcomes): OAuth2Client => new OAuth2Client(new MockHttpClient($response), new ProviderEndpointCatalog(), outcomes: $outcomes);
        $entra      = (string) json_encode(['error' => 'invalid_client', 'error_description' => 'AADSTS7000222: The provided client secret keys for app are expired.', 'error_codes' => [7000222]]);

        $tokens = $client(new MockResponse((string) json_encode(['access_token' => 'at']), ['http_code' => 200]), $this->recorder)->exchangeCode($credential, 'code', 'https://app.example.com/cb');
        self::assertSame('at', $tokens['access_token']);
        self::assertNotNull($this->db->row($credential)['last_success_at']);

        $this->expect(RuntimeException::class, fn (): array => $client(new MockResponse($entra, ['http_code' => 401]), $this->recorder)->exchangeCode($credential, 'code', 'https://app.example.com/cb'));
        $row = $this->db->row($credential);
        self::assertSame('expired', $row['last_failure_category']);
        self::assertSame('AADSTS7000222', $row['last_failure_code']);
        self::assertCount(1, $this->db->events);
        self::assertInstanceOf(CredentialRevokedEvent::class, $this->db->events[0]);

        // An expired secret stays so until a success: a later gateway error is not written over it.
        $this->expect(DecodingExceptionInterface::class, fn (): array => $client(new MockResponse('<html>Bad gateway</html>', ['http_code' => 502]), $this->recorder)->exchangeCode($credential, 'code', 'https://app.example.com/cb'));
        self::assertSame('expired', $this->db->row($credential)['last_failure_category']);
        $this->db->em->getConnection()->executeStatement("UPDATE auth_kit_social_credential SET last_success_at = '2999-01-01 00:00:00'");

        $this->expect(DecodingExceptionInterface::class, fn (): array => $client(new MockResponse('<html>Bad gateway</html>', ['http_code' => 502]), $this->recorder)->exchangeCode($credential, 'code', 'https://app.example.com/cb'));
        self::assertSame('transport', $this->db->row($credential)['last_failure_category']);
        self::assertSame('5xx', $this->db->row($credential)['last_failure_status_class']);

        $this->expect(TransportExceptionInterface::class, fn (): array => $client(new MockResponse('', ['error' => 'connection reset']), $this->recorder)->exchangeCode($credential, 'code', 'https://app.example.com/cb'));
        self::assertSame('none', $this->db->row($credential)['last_failure_status_class']);

        // An anonymous callback with a bad code (invalid_grant): about the caller, not the credential: nothing changes.
        $before = $this->db->row($credential);
        $this->expect(RuntimeException::class, fn (): array => $client(new MockResponse((string) json_encode(['error' => 'invalid_grant', 'error_description' => 'AADSTS70008: The provided authorization code has expired.', 'error_codes' => [70008]]), ['http_code' => 400]), $this->recorder)->exchangeCode($credential, 'forged', 'https://app.example.com/cb'));
        self::assertSame($before, $this->db->row($credential));

        // Without a recorder (health disabled) the exchange is unchanged and nothing is written.
        $before = $this->db->row($credential);
        $this->expect(RuntimeException::class, static fn (): array => $client(new MockResponse($entra, ['http_code' => 401]), null)->exchangeCode($credential, 'code', 'https://app.example.com/cb'));
        self::assertSame($before, $this->db->row($credential));
    }

    public function testOidcExchanges(): void
    {
        $credential = $this->db->credential('okta', secret: 'secret-placeholder', issuer: 'https://idp.example.com', clientId: 'client-placeholder');
        $idp        = new FakeIdp();
        $idp->nonce = 'n';
        $stack      = new OidcStack($idp, outcomes: $this->recorder);

        $stack->client->authenticate($credential, 'c', 'https://app.example.com/cb', null, 'n');
        self::assertNotNull($this->db->row($credential)['last_success_at']);

        $idp->tokenStatus   = 401;
        $idp->tokenResponse = ['error' => 'invalid_client', 'access_token' => null];
        $this->expect(OidcException::class, static fn (): array => $stack->client->authenticate($credential, 'c', 'https://app.example.com/cb', null, 'n'));
        self::assertSame('auth', $this->db->row($credential)['last_failure_category']);
        self::assertSame('invalid_client', $this->db->row($credential)['last_failure_code']);

        // A refused endpoint address is configuration, not the credential: nothing recorded.
        $before                   = $this->db->row($credential);
        $stack->resolver->default = ['10.0.0.1'];
        $this->expect(OidcException::class, static fn (): array => $stack->client->authenticate($credential, 'c', 'https://app.example.com/cb', null, 'n'));
        self::assertSame($before, $this->db->row($credential));
    }

    public function testOidcTransportFailure(): void
    {
        $credential = $this->db->credential('okta', secret: 'secret-placeholder', issuer: 'https://idp.example.com', clientId: 'client-placeholder');
        $idp        = new FakeIdp();
        $idp->nonce = 'n';
        $stack      = new OidcStack(static function (string $method, string $url, array $options = []) use ($idp): ResponseInterface {
            if (str_ends_with((string) parse_url($url, PHP_URL_PATH), '/token')) {
                return new MockResponse('', ['error' => 'timeout']);
            }

            return $idp($method, $url, $options);
        }, outcomes: $this->recorder);
        $idp->now = $stack->clock->now()->getTimestamp();

        $this->expect(OidcException::class, static fn (): array => $stack->client->authenticate($credential, 'c', 'https://app.example.com/cb', null, 'n'));
        self::assertSame('transport', $this->db->row($credential)['last_failure_category']);
        self::assertSame('none', $this->db->row($credential)['last_failure_status_class']);
    }

    public function testABrokenApplePrivateKeyIsAnAuthFailure(): void
    {
        $credential = $this->db->credential('apple', secret: 'not a pem key', clientId: 'com.example.web');
        $credential->setProviderSettings(['team_id' => 'TEAM123456', 'key_id' => 'KEY1234567']);
        $this->db->em->flush();
        $stack = new OidcStack(new FakeIdp('https://appleid.apple.com', 'com.example.web'), outcomes: $this->recorder);

        $this->expect(OidcException::class, static fn (): array => $stack->client->authenticate($credential, 'c', 'https://app.example.com/cb', null, 'n'));
        $row = $this->db->row($credential);
        self::assertSame('auth', $row['last_failure_category']);
        self::assertNull($row['last_failure_status_class']);
        self::assertNull($row['last_failure_code']);
    }

    /**
     * @param class-string<Throwable> $class
     */
    private function expect(string $class, callable $call): void
    {
        try {
            $call();
            self::fail('Expected ' . $class);
        } catch (Throwable $e) {
            self::assertInstanceOf($class, $e);
            self::assertStringNotContainsString('not-a-real-secret', $e->getMessage());
            self::assertStringNotContainsString('secret-placeholder', $e->getMessage());
        }
    }
}
