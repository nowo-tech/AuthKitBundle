<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\LoginMethod;

use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function time;

/**
 * 2.13.0: the preference cookie holds the method key only: HttpOnly, SameSite=Lax, Secure on HTTPS, path /, no Domain,
 * TTL; on HTTPS it is named `__Host-<name>` and only that name is trusted (audit ZMW-L1); the consent hook decides
 * (audit ZMW-L2).
 */
final class LastLoginMethodCookieTest extends TestCase
{
    private const NAME = LoginConfiguration::DEFAULT_COOKIE_NAME;

    private const HOST = '__Host-' . self::NAME;

    public function testReadsOnlyAWellFormedKeyOfAnEnabledProfile(): void
    {
        $cookie  = new LastLoginMethodCookie();
        $request = Request::create('http://app.example.com/login', cookies: [self::NAME => 'social:github']);

        self::assertNull($cookie->read($request, $this->profile(false)), 'Disabled: the cookie is ignored.');
        self::assertFalse($cookie->present($request, $this->profile(false)));
        self::assertSame('social:github', $cookie->read($request, $this->profile()), 'Plain HTTP: the plain name.');
        self::assertTrue($cookie->present($request, $this->profile()));

        $tampered = Request::create('http://app.example.com/login', cookies: [self::NAME => 'social:github"><script>']);
        self::assertNull($cookie->read($tampered, $this->profile()));
        self::assertNull($cookie->read(Request::create('http://app.example.com/login'), $this->profile()));
        self::assertFalse($cookie->present(Request::create('http://app.example.com/login'), $this->profile()));
    }

    public function testOnHttpsOnlyTheHostPrefixedCookieIsTrusted(): void
    {
        $cookie  = new LastLoginMethodCookie();
        $planted = Request::create('https://app.example.com/login', cookies: [self::NAME => 'sso:evil']);
        self::assertNull($cookie->read($planted, $this->profile()), 'A plain cookie (sibling sub-domain, plain HTTP) is not trusted on HTTPS.');
        self::assertTrue($cookie->present($planted, $this->profile()), 'It is still seen, so it can be expired.');

        $prefixed = Request::create('https://app.example.com/login', cookies: [self::HOST => 'passkey', self::NAME => 'sso:evil']);
        self::assertSame('passkey', $cookie->read($prefixed, $this->profile()));

        // host_prefix: false keeps the plain name on HTTPS too; a configured __Host- name is not prefixed twice.
        self::assertSame('sso:evil', $cookie->read($planted, $this->profile(true, ['host_prefix' => false])));
        self::assertSame(self::NAME, LastLoginMethodCookie::nameFor($planted, $this->profile(true, ['host_prefix' => false])));
        self::assertSame('__Host-x', LastLoginMethodCookie::nameFor($planted, $this->profile(true, ['cookie_name' => '__Host-x'])));
        self::assertSame(self::HOST, LastLoginMethodCookie::nameFor($planted, $this->profile()));
        self::assertSame(self::NAME, LastLoginMethodCookie::nameFor(Request::create('http://app.example.com/'), $this->profile()));
    }

    public function testWritesTheKeyOnlyWithTheSecurityAttributes(): void
    {
        $response = new Response();
        (new LastLoginMethodCookie())->write($response, Request::create('https://app.example.com/login'), $this->profile(true, ['cookie_name' => 'last_way', 'ttl' => 7200]), 'passkey');

        $cookies = $response->headers->getCookies();
        self::assertCount(1, $cookies);
        $written = $cookies[0];
        self::assertSame('__Host-last_way', $written->getName());
        self::assertSame('passkey', $written->getValue());
        self::assertTrue($written->isHttpOnly());
        self::assertTrue($written->isSecure());
        self::assertSame(Cookie::SAMESITE_LAX, $written->getSameSite());
        self::assertSame('/', $written->getPath());
        self::assertNull($written->getDomain());
        self::assertEqualsWithDelta(time() + 7200, $written->getExpiresTime(), 5);

        $plain = new Response();
        (new LastLoginMethodCookie())->write($plain, Request::create('http://app.example.com/login'), $this->profile(), 'password');
        self::assertSame(self::NAME, $plain->headers->getCookies()[0]->getName());
        self::assertFalse($plain->headers->getCookies()[0]->isSecure(), 'Secure follows the request (trusted proxies applied).');
        self::assertEqualsWithDelta(time() + LoginConfiguration::DEFAULT_TTL, $plain->headers->getCookies()[0]->getExpiresTime(), 5);
    }

    public function testExpiresEveryName(): void
    {
        $response = new Response();
        (new LastLoginMethodCookie())->expire($response, Request::create('https://app.example.com/login'), $this->profile());

        $cleared = $response->headers->getCookies();
        self::assertSame([self::HOST, self::NAME], [$cleared[0]->getName(), $cleared[1]->getName()]);
        foreach ($cleared as $cookie) {
            self::assertTrue($cookie->isCleared());
            self::assertTrue($cookie->isHttpOnly());
            self::assertTrue($cookie->isSecure());
        }

        $plain = new Response();
        (new LastLoginMethodCookie())->expire($plain, Request::create('http://app.example.com/login'), $this->profile());
        self::assertCount(1, $plain->headers->getCookies());
        self::assertSame(self::NAME, $plain->headers->getCookies()[0]->getName());
    }

    public function testExpiresAnUntrustedPlainCookieOnHttps(): void
    {
        // 2.14.1 (audit ZMW-v-I1): a plain cookie on HTTPS is never read, and is expired even while consent is given.
        $cookie   = new LastLoginMethodCookie();
        $response = new Response();
        $cookie->expireUntrusted($response, Request::create('https://app.example.com/login', cookies: [self::HOST => 'passkey', self::NAME => 'sso:evil']), $this->profile());
        $cleared = $response->headers->getCookies();
        self::assertCount(1, $cleared);
        self::assertSame(self::NAME, $cleared[0]->getName());
        self::assertTrue($cleared[0]->isCleared());
        self::assertTrue($cleared[0]->isSecure());
        self::assertTrue($cleared[0]->isHttpOnly());

        // Nothing without one, on plain HTTP (the plain name is the trusted one), or with host_prefix off.
        foreach ([
            [Request::create('https://app.example.com/login', cookies: [self::HOST => 'passkey']), $this->profile()],
            [Request::create('http://app.example.com/login', cookies: [self::NAME => 'passkey']), $this->profile()],
            [Request::create('https://app.example.com/login', cookies: [self::NAME => 'passkey']), $this->profile(true, ['host_prefix' => false])],
        ] as [$request, $profile]) {
            $none = new Response();
            $cookie->expireUntrusted($none, $request, $profile);
            self::assertSame([], $none->headers->getCookies());
        }
    }

    public function testExpireUntrustedSkipsAHostPrefixedBaseName(): void
    {
        // 2.14.1 (audit ZNK-I3): a base name that already starts with __Host- is the trusted name itself.
        $none = new Response();
        (new LastLoginMethodCookie())->expireUntrusted($none, Request::create('https://app.example.com/login', cookies: ['__Host-x' => 'passkey']), $this->profile(true, ['cookie_name' => '__Host-x']));
        self::assertSame([], $none->headers->getCookies());
    }

    public function testTheUntrustedExpiryHasTheCookieAttributes(): void
    {
        // 2.14.1 (audit ZNK-I3): Path=/, no Domain, Secure, HttpOnly, SameSite=Lax.
        $response = new Response();
        (new LastLoginMethodCookie())->expireUntrusted($response, Request::create('https://app.example.com/login', cookies: [self::NAME => 'sso:evil']), $this->profile());
        $cleared = $response->headers->getCookies();
        self::assertCount(1, $cleared);
        self::assertSame(self::NAME, $cleared[0]->getName());
        self::assertTrue($cleared[0]->isCleared());
        self::assertSame('/', $cleared[0]->getPath());
        self::assertNull($cleared[0]->getDomain());
        self::assertTrue($cleared[0]->isSecure());
        self::assertTrue($cleared[0]->isHttpOnly());
        self::assertSame(Cookie::SAMESITE_LAX, $cleared[0]->getSameSite());
    }

    public function testConsentComesFromTheProfileHook(): void
    {
        $request = Request::create('/login', cookies: ['consent' => 'preferences']);
        $hook    = new class implements LastLoginMethodConsentInterface {
            public function maySet(AuthRequestContext $context): bool
            {
                return $context->cookie('consent') === 'preferences';
            }
        };

        self::assertFalse((new LastLoginMethodCookie())->consented($request, $this->profile()), 'No hook: no.');
        self::assertFalse((new LastLoginMethodCookie(new ServiceLocator([])))->consented($request, $this->profile()));
        self::assertFalse((new LastLoginMethodCookie(new ServiceLocator(['default' => static fn (): object => new stdClass()])))->consented($request, $this->profile()));
        $cookie = new LastLoginMethodCookie(new ServiceLocator(['default' => static fn (): LastLoginMethodConsentInterface => $hook]));
        self::assertTrue($cookie->consented($request, $this->profile()));
        self::assertFalse($cookie->consented(Request::create('/login'), $this->profile()));
    }

    public function testNameFallsBackToTheDefault(): void
    {
        self::assertSame(self::NAME, LastLoginMethodCookie::name(ProfileRegistryFactory::single(TestUser::class)->getDefault()));
    }

    /**
     * @param array<string, mixed> $lastMethod
     */
    private function profile(bool $enabled = true, array $lastMethod = []): ProfileSettings
    {
        return ProfileRegistryFactory::single(TestUser::class, ['login' => ['alternatives' => 'inline', 'last_method' => ['enabled' => $enabled] + $lastMethod]])->getDefault();
    }
}
