<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\SocialLogin\Oidc;

use Nowo\AuthKitBundle\SocialLogin\Oidc\Base64Url;
use Nowo\AuthKitBundle\SocialLogin\Oidc\MicrosoftEmailVerifier;
use Nowo\AuthKitBundle\Tests\Support\Oidc\FakeMicrosoft;
use Nowo\AuthKitBundle\Tests\Support\Oidc\OidcStack;
use Nowo\AuthKitBundle\Tests\Support\Oidc\TestKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function json_encode;

use const JSON_THROW_ON_ERROR;

/**
 * AK-MS-VERIFIED (2.12.1): Microsoft's e-mail verification comes from its validated ID token only.
 */
final class MicrosoftEmailVerifierTest extends TestCase
{
    private const NOW = 1795600800; // OidcStack's clock

    private FakeMicrosoft $microsoft;

    private MicrosoftEmailVerifier $verifier;

    protected function setUp(): void
    {
        $this->microsoft = new FakeMicrosoft(self::NOW);
        $this->verifier  = new MicrosoftEmailVerifier((new OidcStack($this->microsoft))->validator);
    }

    public function testAWorkTenantWithoutEdovIsNotVerified(): void
    {
        self::assertSame(['email' => 'ada@example.com', 'verified' => false], $this->verify($this->microsoft->idToken()));
        self::assertSame([MicrosoftEmailVerifier::JWKS_URI], $this->microsoft->requests);
    }

    public function testAWorkTenantWithEdovTrueIsVerified(): void
    {
        self::assertSame(['email' => 'ada@example.com', 'verified' => true], $this->verify($this->microsoft->idToken(claims: ['xms_edov' => true])));
    }

    public function testTheConsumerTenantIsVerified(): void
    {
        self::assertSame(['email' => 'ada@example.com', 'verified' => true], $this->verify($this->microsoft->idToken(MicrosoftEmailVerifier::CONSUMER_TENANT)));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function edovNotABoolean(): iterable
    {
        yield 'string "true"' => ['true'];
        yield 'string "1"' => ['1'];
        yield 'integer 1' => [1];
        yield 'false' => [false];
    }

    /** Only the JSON boolean `true` Microsoft documents counts; any other spelling proves nothing. */
    #[DataProvider('edovNotABoolean')]
    public function testEdovOtherThanTheBooleanTrueIsNotVerified(mixed $edov): void
    {
        self::assertSame(['email' => 'ada@example.com', 'verified' => false], $this->verify($this->microsoft->idToken(claims: ['xms_edov' => $edov])));
    }

    public function testADirectoryProfileNamesTheObjectId(): void
    {
        $decision = $this->verifier->verify(FakeMicrosoft::CLIENT_ID, $this->microsoft->idToken(claims: ['xms_edov' => true]), 'nonce-1', ['id' => 'object-id', 'mail' => null, 'userPrincipalName' => 'ADA@example.com']);

        self::assertSame(['email' => 'ada@example.com', 'verified' => true], $decision);
    }

    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function unknown(): iterable
    {
        yield 'no ID token' => [null, 'nonce-1'];
        yield 'empty ID token' => ['', 'nonce-1'];
        yield 'no stored nonce' => ['token', null];
        yield 'empty stored nonce' => ['token', ''];
    }

    #[DataProvider('unknown')]
    public function testWithoutTokenOrNonceTheVerificationIsUnknown(?string $token, ?string $nonce): void
    {
        $token = $token === 'token' ? $this->microsoft->idToken(claims: ['xms_edov' => true]) : $token;

        self::assertNull($this->verifier->verify(FakeMicrosoft::CLIENT_ID, $token, $nonce, ['sub' => 'pairwise-sub', 'email' => 'ada@example.com']));
        self::assertSame([], $this->microsoft->requests);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notATenantToken(): iterable
    {
        yield 'two parts' => ['a.b'];
        yield 'payload not base64url' => ['a.b+c.d'];
        yield 'payload not JSON' => ['a.' . Base64Url::encode('nope') . '.d'];
        yield 'payload a scalar' => ['a.' . Base64Url::encode('7') . '.d'];
        yield 'no tid' => ['a.' . Base64Url::encode('{"sub":"x"}') . '.d'];
        yield 'tid not a tenant id' => ['a.' . Base64Url::encode('{"tid":"common"}') . '.d'];
        yield 'tid with a path' => ['a.' . Base64Url::encode('{"tid":"11111111-2222-4333-8444-555555555555/x"}') . '.d'];
    }

    #[DataProvider('notATenantToken')]
    public function testATokenWithoutATenantIdIsUnknown(string $token): void
    {
        self::assertNull($this->verify($token));
        self::assertSame([], $this->microsoft->requests);
    }

    public function testAForgedSignatureIsUnknown(): void
    {
        self::assertNull($this->verify($this->microsoft->idToken(claims: ['xms_edov' => true], key: TestKeys::rsa('attacker'))));
    }

    public function testAnUnsignedTokenIsUnknown(): void
    {
        $payload = Base64Url::encode(json_encode(['iss' => 'https://login.microsoftonline.com/' . MicrosoftEmailVerifier::CONSUMER_TENANT . '/v2.0', 'tid' => MicrosoftEmailVerifier::CONSUMER_TENANT, 'aud' => FakeMicrosoft::CLIENT_ID, 'sub' => 'pairwise-sub', 'exp' => self::NOW + 300, 'iat' => self::NOW, 'nonce' => 'nonce-1', 'email' => 'ada@example.com'], JSON_THROW_ON_ERROR));

        self::assertNull($this->verify(Base64Url::encode('{"alg":"none"}') . '.' . $payload . '.'));
        self::assertNull($this->verify(Base64Url::encode('{"alg":"none"}') . '.' . $payload . '.c2ln'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function badClaims(): iterable
    {
        yield 'another audience' => [['aud' => 'another-client'], FakeMicrosoft::WORK_TENANT];
        yield 'issuer of another tenant' => [['iss' => 'https://login.microsoftonline.com/' . MicrosoftEmailVerifier::CONSUMER_TENANT . '/v2.0'], FakeMicrosoft::WORK_TENANT];
        // The consumer `tid` with a work tenant's issuer: the issuer must be the one of the token's own tenant.
        yield 'consumer tid, work issuer' => [['iss' => 'https://login.microsoftonline.com/' . FakeMicrosoft::WORK_TENANT . '/v2.0'], MicrosoftEmailVerifier::CONSUMER_TENANT];
        yield 'multi-tenant placeholder issuer' => [['iss' => 'https://login.microsoftonline.com/{tenantid}/v2.0'], FakeMicrosoft::WORK_TENANT];
        yield 'v1 issuer' => [['iss' => 'https://sts.windows.net/' . FakeMicrosoft::WORK_TENANT . '/'], FakeMicrosoft::WORK_TENANT];
        yield 'expired' => [['exp' => self::NOW - 3600, 'iat' => self::NOW - 7200], FakeMicrosoft::WORK_TENANT];
        yield 'another nonce' => [['nonce' => 'nonce-2'], FakeMicrosoft::WORK_TENANT];
        yield 'no nonce' => [['nonce' => null], FakeMicrosoft::WORK_TENANT];
    }

    /**
     * @param array<string, mixed> $claims
     */
    #[DataProvider('badClaims')]
    public function testATokenThatDoesNotValidateIsUnknown(array $claims, string $tenant): void
    {
        self::assertNull($this->verify($this->microsoft->idToken($tenant, ['xms_edov' => true] + $claims)));
    }

    public function testATokenWithoutEmailIsUnknown(): void
    {
        self::assertNull($this->verify($this->microsoft->idToken(MicrosoftEmailVerifier::CONSUMER_TENANT, ['email' => null])));
        self::assertNull($this->verify($this->microsoft->idToken(MicrosoftEmailVerifier::CONSUMER_TENANT, ['email' => '  '])));
    }

    public function testAnotherSubjectRefusesTheSignIn(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('subject');
        $this->verifier->verify(FakeMicrosoft::CLIENT_ID, $this->microsoft->idToken(claims: ['xms_edov' => true]), 'nonce-1', ['sub' => 'someone-else', 'email' => 'ada@example.com']);
    }

    public function testAProfileWithoutSubjectRefusesTheSignIn(): void
    {
        $this->expectException(RuntimeException::class);
        $this->verifier->verify(FakeMicrosoft::CLIENT_ID, $this->microsoft->idToken(claims: ['xms_edov' => true]), 'nonce-1', ['email' => 'ada@example.com']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function otherAddress(): iterable
    {
        yield 'userinfo email' => [['sub' => 'pairwise-sub', 'email' => 'mallory@example.com']];
        yield 'directory mail' => [['id' => 'object-id', 'mail' => 'mallory@example.com', 'userPrincipalName' => 'ada@example.com']];
        yield 'user principal name only' => [['id' => 'object-id', 'mail' => null, 'userPrincipalName' => 'ada@tenant.example.net']];
    }

    /**
     * @param array<string, mixed> $userinfo
     */
    #[DataProvider('otherAddress')]
    public function testAnotherAddressThanTheTokenRefusesTheSignIn(array $userinfo): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('e-mail');
        $this->verifier->verify(FakeMicrosoft::CLIENT_ID, $this->microsoft->idToken(claims: ['xms_edov' => true]), 'nonce-1', $userinfo);
    }

    /** A work account whose profile has only its user principal name and no `xms_edov`: never verified. */
    public function testAWorkTenantWithOnlyAUserPrincipalNameIsNotVerified(): void
    {
        $decision = $this->verifier->verify(FakeMicrosoft::CLIENT_ID, $this->microsoft->idToken(), 'nonce-1', ['id' => 'object-id', 'mail' => null, 'userPrincipalName' => 'ada@example.com']);

        self::assertSame(['email' => 'ada@example.com', 'verified' => false], $decision);
    }

    /**
     * @return array{email: string, verified: bool}|null
     */
    private function verify(string $token): ?array
    {
        return $this->verifier->verify(FakeMicrosoft::CLIENT_ID, $token, 'nonce-1', ['sub' => 'pairwise-sub', 'email' => 'ada@example.com']);
    }
}
