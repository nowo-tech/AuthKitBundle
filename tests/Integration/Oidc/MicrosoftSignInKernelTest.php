<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Oidc;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nowo\AuthKitBundle\Entity\SocialLoginAccount;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\SocialLogin\Oidc\MicrosoftEmailVerifier;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use Nowo\AuthKitBundle\Tests\Support\Oidc\FakeIdp;
use Nowo\AuthKitBundle\Tests\Support\Oidc\FakeMicrosoft;
use Nowo\AuthKitBundle\Tests\Support\Oidc\TestKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

use function parse_str;
use function parse_url;
use function str_contains;
use function str_starts_with;
use function time;

use const PHP_URL_QUERY;

/**
 * AK-MS-VERIFIED (2.12.1): the built-in `microsoft` provider through the real kernel and database. An existing account
 * is linked only when the validated ID token asserts the address (`xms_edov: true`, or the consumer tenant); and with
 * `create_user_if_missing: false` (the default) a verified identity without a local account creates nothing.
 */
final class MicrosoftSignInKernelTest extends WebTestCase
{
    private KernelBrowser $client;

    protected static function getKernelClass(): string
    {
        return OidcTestKernel::class;
    }

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        foreach ([OidcTestKernel::POOL, 'cache.app'] as $id) {
            $pool = self::getContainer()->get($id);
            self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
            $pool->clear();
        }

        $em       = $this->em();
        $schema   = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        $em->persist((new KernelUser())->setEmail('ada@example.com')->setPassword('old-password-123'));
        $em->persist((new SocialLoginCredential())->setProvider('microsoft')->setLabel('Microsoft')->setEnabled(true)->setClientId(FakeMicrosoft::CLIENT_ID)->setClientSecret('secret-placeholder'));
        $em->flush();
        $em->clear();
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function verified(): iterable
    {
        yield 'work tenant with xms_edov' => [FakeMicrosoft::WORK_TENANT, ['xms_edov' => true]];
        yield 'consumer tenant' => [MicrosoftEmailVerifier::CONSUMER_TENANT, []];
    }

    /**
     * @param array<string, mixed> $claims
     */
    #[DataProvider('verified')]
    public function testAVerifiedIdentityLinksTheExistingAccount(string $tenant, array $claims): void
    {
        $this->signIn($tenant, $claims);

        self::assertResponseRedirects('/home');
        self::assertSame('ada@example.com', $this->tokens()->getToken()?->getUserIdentifier());
        $link = $this->em()->getRepository(SocialLoginAccount::class)->findOneBy(['provider' => 'microsoft', 'providerUserId' => 'subject-1']);
        self::assertInstanceOf(SocialLoginAccount::class, $link);
        self::assertNull($link->getIssuer(), 'Still an OAuth2 link: the issuer is not recorded.');
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, bool}>
     */
    public static function refused(): iterable
    {
        yield 'work tenant without xms_edov' => [FakeMicrosoft::WORK_TENANT, [], false];
        yield 'xms_edov as a string' => [FakeMicrosoft::WORK_TENANT, ['xms_edov' => 'true'], false];
        yield 'forged signature' => [MicrosoftEmailVerifier::CONSUMER_TENANT, [], true];
        yield 'another audience' => [MicrosoftEmailVerifier::CONSUMER_TENANT, ['aud' => 'another-client'], false];
        yield 'issuer of another tenant' => [MicrosoftEmailVerifier::CONSUMER_TENANT, ['iss' => 'https://login.microsoftonline.com/' . FakeMicrosoft::WORK_TENANT . '/v2.0'], false];
        yield 'nonce of another request' => [MicrosoftEmailVerifier::CONSUMER_TENANT, ['nonce' => 'replayed'], false];
        yield 'another address than userinfo' => [MicrosoftEmailVerifier::CONSUMER_TENANT, ['email' => 'mallory@example.com'], false];
    }

    /**
     * @param array<string, mixed> $claims
     */
    #[DataProvider('refused')]
    public function testAnUnverifiedIdentityIsRefusedAndLinksNothing(string $tenant, array $claims, bool $forged): void
    {
        $this->signIn($tenant, $claims, $forged);

        self::assertResponseRedirects('/login');
        self::assertNull($this->tokens()->getToken());
        self::assertSame(0, $this->em()->getRepository(SocialLoginAccount::class)->count([]));
    }

    public function testWithoutAnIdTokenTheLinkIsRefused(): void
    {
        $this->signIn(MicrosoftEmailVerifier::CONSUMER_TENANT, [], false, ['id_token' => null]);

        self::assertResponseRedirects('/login');
        self::assertSame(0, $this->em()->getRepository(SocialLoginAccount::class)->count([]));
    }

    /**
     * `create_user_if_missing: false`: a verified identity with no local account signs nobody in and writes nothing.
     *
     * @param array<string, mixed> $claims
     */
    #[DataProvider('verified')]
    public function testAVerifiedIdentityWithoutLocalAccountCreatesNothing(string $tenant, array $claims): void
    {
        $this->signIn($tenant, ['email' => 'grace@example.com'] + $claims, false, [], ['email' => 'grace@example.com']);

        self::assertResponseRedirects('/login');
        self::assertNull($this->tokens()->getToken());
        $em = $this->em();
        $em->clear();
        self::assertSame(1, $em->getRepository(KernelUser::class)->count([]));
        self::assertNull($em->getRepository(KernelUser::class)->findOneBy(['email' => 'grace@example.com']));
        self::assertSame(0, $em->getRepository(SocialLoginAccount::class)->count([]));
    }

    /**
     * @param array<string, mixed> $claims
     * @param array<string, mixed> $tokenResponse
     * @param array<string, mixed> $userinfo
     */
    private function signIn(string $tenant, array $claims, bool $forged = false, array $tokenResponse = [], array $userinfo = ['email' => 'ada@example.com']): void
    {
        $this->client->request('GET', '/login/social/microsoft');
        self::assertResponseStatusCodeSame(302);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertTrue(str_starts_with($location, 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize?'));
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        self::assertIsString($query['state'] ?? null);
        self::assertIsString($query['nonce'] ?? null);

        $idp                = $this->idp();
        $idp->rawIdToken    = (new FakeMicrosoft(time()))->idToken($tenant, $claims + ['sub' => 'subject-1', 'nonce' => $query['nonce']], key: $forged ? TestKeys::rsa('attacker') : null);
        $idp->tokenResponse = $tokenResponse;
        $idp->userinfo      = $userinfo;

        $this->client->request('GET', '/login/social/microsoft/check', ['code' => 'code-1', 'state' => $query['state']]);
        $jwks = 0;
        foreach ($idp->requests as $request) {
            $jwks += str_contains($request['url'], MicrosoftEmailVerifier::JWKS_URI) ? 1 : 0;
        }
        self::assertLessThanOrEqual(1, $jwks);
    }

    private function idp(): FakeIdp
    {
        $idp = self::getContainer()->get(FakeIdp::class);
        self::assertInstanceOf(FakeIdp::class, $idp);

        return $idp;
    }

    private function tokens(): TokenStorageInterface
    {
        $tokens = self::getContainer()->get(TokenStorageInterface::class);
        self::assertInstanceOf(TokenStorageInterface::class, $tokens);

        return $tokens;
    }

    private function em(): EntityManagerInterface
    {
        $em = self::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }
}
