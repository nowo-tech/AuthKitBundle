<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\LoginMethod;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use Nowo\AuthKitBundle\Tests\Support\Oidc\FakeIdp;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Cookie as ResponseCookie;

use function parse_str;
use function parse_url;

use const PHP_URL_QUERY;

/**
 * 2.13.0 through the real kernel: the sign-in page with the alternatives collapsed, and the last sign-in method cookie
 * written after a form login and a social sign-in (only with the host's consent), offered first on the next visit,
 * validated against what the page offers, and forgotten by "Use another method".
 */
final class LoginMethodsKernelTest extends WebTestCase
{
    private const COOKIE = LoginConfiguration::DEFAULT_COOKIE_NAME;

    private KernelBrowser $client;

    protected static function getKernelClass(): string
    {
        return LoginMethodsTestKernel::class;
    }

    protected function setUp(): void
    {
        $this->client = self::createClient(['environment' => 'login_methods']);
        $this->client->disableReboot();
        foreach ([LoginMethodsTestKernel::POOL, 'cache.app'] as $id) {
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
        $em->persist($this->credential('gitlab')->setIssuer('https://git.example.org'));
        $em->persist($this->credential('github'));
        $em->persist($this->credential('hidden')->setListed(false));
        $em->persist($this->credential('okta')->setIssuer('https://idp.example.com')->setEnterpriseSso(true)->setClientSecret(''));
        $em->flush();
        $em->clear();
    }

    public function testCollapsedPageKeepsTheFormAndForgotPasswordOutside(): void
    {
        $crawler = $this->client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        $details = $crawler->filter('details[data-testid="auth-kit-login-alternatives"]');
        self::assertCount(1, $details);
        self::assertNull($details->attr('open'));
        self::assertCount(1, $details->filter('[data-nowo-auth-kit-provider="gitlab"] img[src$="img/social/gitlab.svg"]'));
        self::assertCount(1, $details->filter('[data-nowo-auth-kit-region="sso"] [data-nowo-auth-kit-provider="okta"]'));
        self::assertCount(1, $details->filter('a[href="/magic-login"]'));
        // 2.15.2: forgot password stays outside the disclosure, always visible: right after the password field (once).
        self::assertCount(1, $crawler->filter('a[href="/reset-password"]'));
        self::assertCount(0, $details->filter('a[href="/reset-password"]'));
        self::assertCount(1, $crawler->filter('form[data-nowo-ui-region="form"] [data-testid="auth-kit-forgot-password"] a[href="/reset-password"]'));
        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'));
        self::assertNull($this->cookie());
    }

    public function testFormLoginWritesTheMethodOnlyWithConsent(): void
    {
        $this->signIn();
        self::assertNull($this->cookie(), 'No consent: no cookie (fail closed).');

        $this->client->request('GET', '/logout');
        $this->client->getCookieJar()->set(new Cookie('consent', 'preferences'));
        $this->signIn();

        $cookie = $this->cookie();
        self::assertInstanceOf(ResponseCookie::class, $cookie);
        self::assertSame('password', $cookie->getValue());
        self::assertTrue($cookie->isHttpOnly());
        self::assertSame('lax', $cookie->getSameSite());
        self::assertSame('/', $cookie->getPath());

        // Password is already the first choice: nothing is added to the page; sign-out keeps the cookie.
        $this->client->request('GET', '/logout');
        self::assertSame('password', $this->client->getCookieJar()->get(self::COOKIE)?->getValue());
        $crawler = $this->client->request('GET', '/login');
        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'));
    }

    public function testSocialSignInIsOfferedFirstNextTimeAndCanBeForgotten(): void
    {
        $this->client->getCookieJar()->set(new Cookie('consent', 'preferences'));
        $idp        = $this->idp('https://git.example.org');
        $query      = $this->start('gitlab');
        $idp->nonce = $query['nonce'] ?? null;
        $this->client->request('GET', '/login/social/gitlab/check', ['code' => 'code-1', 'state' => $query['state']]);
        self::assertResponseRedirects('/home');
        self::assertSame('social:gitlab', $this->cookie()?->getValue());

        $this->client->request('GET', '/logout');
        $crawler = $this->client->request('GET', '/login');
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        $last = $crawler->filter('[data-testid="auth-kit-last-method"]');
        self::assertCount(1, $last);
        self::assertSame('/login/social/gitlab', $last->filter('a')->attr('href'));
        self::assertSame('Last used', trim($last->filter('.nowo-auth-kit-last-method__hint')->text()));
        self::assertCount(0, $crawler->filter('details [data-nowo-auth-kit-provider="gitlab"]'));
        self::assertStringNotContainsString('ada@example.com', (string) $this->client->getResponse()->getContent());

        $this->client->submit($last->filter('form')->form());
        self::assertResponseRedirects('/login', 303);
        self::assertNull($this->client->getCookieJar()->get(self::COOKIE));
        $crawler = $this->client->followRedirect();
        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'));
        self::assertCount(1, $crawler->filter('details [data-nowo-auth-kit-provider="gitlab"]'));
    }

    public function testForgedForgetKeepsTheCookie(): void
    {
        $this->client->getCookieJar()->set(new Cookie('consent', 'preferences'));
        $this->client->getCookieJar()->set(new Cookie(self::COOKIE, 'social:github'));
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->filter('[data-testid="auth-kit-last-method"] form')->form(['csrf_only[_token]' => 'forged']));

        self::assertResponseRedirects('/login', 303);
        self::assertSame('social:github', $this->client->getCookieJar()->get(self::COOKIE)?->getValue());

        $this->client->request('GET', '/login/last-method/forget');
        self::assertResponseStatusCodeSame(405);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ignoredValues(): iterable
    {
        yield 'unknown provider' => ['social:bitbucket'];
        yield 'unlisted provider' => ['social:hidden'];
        yield 'social key used as sso' => ['sso:github'];
        yield 'sso key used as social' => ['social:okta'];
        yield 'passkeys are off' => ['passkey'];
        yield 'markup' => ['social:github"><script>alert(1)</script>'];
        yield 'an e-mail address' => ['ada@example.com'];
    }

    #[DataProvider('ignoredValues')]
    public function testATamperedOrStaleValueIsIgnored(string $value): void
    {
        $this->client->getCookieJar()->set(new Cookie('consent', 'preferences'));
        $this->client->getCookieJar()->set(new Cookie(self::COOKIE, $value));
        $crawler = $this->client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'));
        self::assertStringNotContainsString('<script>alert(1)', (string) $this->client->getResponse()->getContent());
    }

    /**
     * Audit ZMW-L2: consent withdrawn while the cookie exists — the page shows no hint and expires it (never cached).
     */
    public function testWithdrawnConsentIgnoresAndExpiresTheCookieOnTheLoginPage(): void
    {
        $this->client->getCookieJar()->set(new Cookie(self::COOKIE, 'social:github'));
        $crawler = $this->client->request('GET', '/login');

        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'));
        self::assertCount(1, $crawler->filter('details [data-nowo-auth-kit-provider="github"]'));
        self::assertTrue($this->cookie()?->isCleared());
        $cache = (string) $this->client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('no-store', $cache);
        self::assertStringContainsString('private', $cache);
    }

    /**
     * Audit ZMW-L2: a sign-in after the consent was withdrawn expires the cookie of the earlier consent.
     */
    public function testWithdrawnConsentExpiresTheCookieAtSignIn(): void
    {
        $this->client->getCookieJar()->set(new Cookie(self::COOKIE, 'social:github'));
        $crawler = $this->client->request('GET', '/login');
        $this->client->getCookieJar()->set(new Cookie(self::COOKIE, 'social:github'));
        $this->client->submit($crawler->filter('[data-nowo-ui-region="form"]')->form([
            'login_form[_username]' => 'ada@example.com',
            'login_form[_password]' => 'old-password-123',
        ]));

        self::assertResponseRedirects('/home');
        self::assertTrue($this->cookie()?->isCleared());
    }

    /**
     * Audit ZMW-L1: on HTTPS the cookie is written and read as `__Host-<name>`; a planted plain cookie is ignored.
     */
    public function testOnHttpsTheCookieIsHostPrefixedAndAPlantedPlainOneIsIgnored(): void
    {
        $this->client->setServerParameter('HTTPS', 'on');
        $this->client->getCookieJar()->set(new Cookie('consent', 'preferences', null, '/', 'localhost', true));
        $this->client->getCookieJar()->set(new Cookie(self::COOKIE, 'social:github', null, '/', 'localhost', true));
        $crawler = $this->client->request('GET', 'https://localhost/login');
        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'), 'A plain cookie is not trusted on HTTPS.');

        $this->client->submit($crawler->filter('[data-nowo-ui-region="form"]')->form([
            'login_form[_username]' => 'ada@example.com',
            'login_form[_password]' => 'old-password-123',
        ]));
        $written = null;
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if ($cookie->getName() === '__Host-' . self::COOKIE) {
                $written = $cookie;
            }
        }
        self::assertInstanceOf(ResponseCookie::class, $written);
        self::assertSame('password', $written->getValue());
        self::assertTrue($written->isSecure());
        self::assertSame('/', $written->getPath());
        self::assertNull($written->getDomain());

        $this->client->request('GET', 'https://localhost/logout');
        $this->client->getCookieJar()->set(new Cookie('__Host-' . self::COOKIE, 'social:github', null, '/', 'localhost', true));
        $crawler = $this->client->request('GET', 'https://localhost/login');
        self::assertSame('/login/social/github', $crawler->filter('[data-testid="auth-kit-last-method"] a')->attr('href'));
    }

    public function testARefusedSocialSignInOpensTheDisclosureOnce(): void
    {
        $this->client->request('GET', '/login/social/github/check', ['error' => 'access_denied']);
        self::assertResponseRedirects('/login');

        $crawler = $this->client->followRedirect();
        self::assertNotNull($crawler->filter('details[data-testid="auth-kit-login-alternatives"]')->attr('open'));
        $crawler = $this->client->request('GET', '/login');
        self::assertNull($crawler->filter('details[data-testid="auth-kit-login-alternatives"]')->attr('open'));
    }

    private function signIn(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->filter('[data-nowo-ui-region="form"]')->form([
            'login_form[_username]' => 'ada@example.com',
            'login_form[_password]' => 'old-password-123',
        ]));
        self::assertResponseRedirects('/home');
    }

    private function cookie(): ?ResponseCookie
    {
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if ($cookie->getName() === self::COOKIE) {
                return $cookie;
            }
        }

        return null;
    }

    private function idp(string $issuer): FakeIdp
    {
        $idp = self::getContainer()->get(FakeIdp::class);
        self::assertInstanceOf(FakeIdp::class, $idp);
        $idp->issuer   = $issuer;
        $idp->clientId = 'client-placeholder';

        return $idp;
    }

    /**
     * @return array<string, string>
     */
    private function start(string $provider): array
    {
        $this->client->request('GET', '/login/social/' . $provider);
        self::assertResponseStatusCodeSame(302);
        parse_str((string) parse_url((string) $this->client->getResponse()->headers->get('Location'), PHP_URL_QUERY), $query);
        self::assertIsString($query['state'] ?? null);

        /** @var array<string, string> $typed */
        $typed = $query;

        return $typed;
    }

    private function credential(string $provider): SocialLoginCredential
    {
        return (new SocialLoginCredential())->setProvider($provider)->setLabel($provider)->setEnabled(true)->setClientId('client-placeholder')->setClientSecret('secret-placeholder');
    }

    private function em(): EntityManagerInterface
    {
        $em = self::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }
}
