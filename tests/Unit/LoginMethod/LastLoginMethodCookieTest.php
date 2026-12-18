<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\LoginMethod;

use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function time;

/**
 * 2.13.0: the preference cookie holds the method key only: HttpOnly, SameSite=Lax, Secure on HTTPS, path /, TTL.
 */
final class LastLoginMethodCookieTest extends TestCase
{
    public function testReadsOnlyAWellFormedKeyOfAnEnabledProfile(): void
    {
        $cookie  = new LastLoginMethodCookie();
        $request = Request::create('/login', cookies: [LoginConfiguration::DEFAULT_COOKIE_NAME => 'social:github']);

        self::assertNull($cookie->read($request, $this->profile(false)), 'Disabled: the cookie is ignored.');
        self::assertSame('social:github', $cookie->read($request, $this->profile()));

        $tampered = Request::create('/login', cookies: [LoginConfiguration::DEFAULT_COOKIE_NAME => 'social:github"><script>']);
        self::assertNull($cookie->read($tampered, $this->profile()));
        self::assertNull($cookie->read(Request::create('/login'), $this->profile()));
    }

    public function testWritesTheKeyOnlyWithTheSecurityAttributes(): void
    {
        $response = new Response();
        (new LastLoginMethodCookie())->write($response, Request::create('https://app.example.com/login'), $this->profile(true, ['cookie_name' => 'last_way', 'ttl' => 7200]), 'passkey');

        $cookies = $response->headers->getCookies();
        self::assertCount(1, $cookies);
        $written = $cookies[0];
        self::assertSame('last_way', $written->getName());
        self::assertSame('passkey', $written->getValue());
        self::assertTrue($written->isHttpOnly());
        self::assertTrue($written->isSecure());
        self::assertSame(Cookie::SAMESITE_LAX, $written->getSameSite());
        self::assertSame('/', $written->getPath());
        self::assertNull($written->getDomain());
        self::assertEqualsWithDelta(time() + 7200, $written->getExpiresTime(), 5);

        $plain = new Response();
        (new LastLoginMethodCookie())->write($plain, Request::create('http://app.example.com/login'), $this->profile(), 'password');
        self::assertFalse($plain->headers->getCookies()[0]->isSecure(), 'Secure follows the request (trusted proxies applied).');
        self::assertEqualsWithDelta(time() + LoginConfiguration::DEFAULT_TTL, $plain->headers->getCookies()[0]->getExpiresTime(), 5);
    }

    public function testClearsTheCookie(): void
    {
        $response = new Response();
        (new LastLoginMethodCookie())->expire($response, Request::create('https://app.example.com/login'), $this->profile());

        $cleared = $response->headers->getCookies()[0];
        self::assertSame(LoginConfiguration::DEFAULT_COOKIE_NAME, $cleared->getName());
        self::assertTrue($cleared->isCleared());
        self::assertTrue($cleared->isHttpOnly());
    }

    public function testNameFallsBackToTheDefault(): void
    {
        self::assertSame(LoginConfiguration::DEFAULT_COOKIE_NAME, LastLoginMethodCookie::name(ProfileRegistryFactory::single(TestUser::class)->getDefault()));
    }

    /**
     * @param array<string, mixed> $lastMethod
     */
    private function profile(bool $enabled = true, array $lastMethod = []): ProfileSettings
    {
        return ProfileRegistryFactory::single(TestUser::class, ['login' => ['alternatives' => 'inline', 'last_method' => ['enabled' => $enabled] + $lastMethod]])->getDefault();
    }
}
