<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Oidc;

use Nowo\AuthKitBundle\SocialLogin\Oidc\MicrosoftEmailVerifier;
use OpenSSLAsymmetricKey;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

use function array_merge;
use function json_encode;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * A fake Microsoft identity platform for the tests: the multi-tenant JWKS, and ID tokens of one tenant signed with a
 * key generated in the test run.
 */
final class FakeMicrosoft
{
    public const WORK_TENANT = '11111111-2222-4333-8444-555555555555';

    public const CLIENT_ID = 'client-placeholder';

    /** @var list<string> */
    public array $requests = [];

    /** Kid of the consumer-tenant key, which names the consumer issuer as Microsoft's consumer keys do (2.13.0). */
    public const CONSUMER_KID = 'ms-consumer-key';

    /** @var array<string, mixed> merged into the work signing key's JWK (`ms-key`, e.g. its own `issuer`) */
    public array $jwk = [];

    /** false: the key set has no consumer key (audit ZMV-v I1: a consumer token then has no key to verify it) */
    public bool $consumerKeys = true;

    public function __construct(public int $now)
    {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options = []): ResponseInterface
    {
        $this->requests[] = $url;
        if ($url !== MicrosoftEmailVerifier::JWKS_URI) {
            return new MockResponse('{}', ['http_code' => 404]);
        }

        $keys = [TestKeys::jwk(TestKeys::rsa(), 'ms-key', ['use' => 'sig'] + $this->jwk)];
        if ($this->consumerKeys) {
            $keys[] = TestKeys::jwk(TestKeys::rsa(), self::CONSUMER_KID, ['use' => 'sig', 'issuer' => sprintf(MicrosoftEmailVerifier::ISSUER_FORMAT, MicrosoftEmailVerifier::CONSUMER_TENANT)]);
        }

        return new MockResponse(json_encode(['keys' => $keys], JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $claims merged into the defaults (a null value removes a claim)
     * @param array<string, mixed> $header
     */
    public function idToken(string $tenant = self::WORK_TENANT, array $claims = [], array $header = [], ?OpenSSLAsymmetricKey $key = null): string
    {
        $claims = array_merge([
            'iss'   => sprintf(MicrosoftEmailVerifier::ISSUER_FORMAT, $tenant),
            'aud'   => self::CLIENT_ID,
            'sub'   => 'pairwise-sub',
            'oid'   => 'object-id',
            'tid'   => $tenant,
            'exp'   => $this->now + 300,
            'iat'   => $this->now,
            'nonce' => 'nonce-1',
            'email' => 'ada@example.com',
        ], $claims);
        foreach ($claims as $name => $value) {
            if ($value === null) {
                unset($claims[$name]);
            }
        }

        $kid = $tenant === MicrosoftEmailVerifier::CONSUMER_TENANT ? self::CONSUMER_KID : 'ms-key';

        return TestKeys::sign(array_merge(['alg' => 'RS256', 'kid' => $kid, 'typ' => 'JWT'], $header), $claims, $key ?? TestKeys::rsa());
    }
}
