<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\LoginMethod;

use Nowo\AuthKitBundle\LoginMethod\LastLoginMethod;
use Nowo\AuthKitBundle\LoginMethod\LoginMethodKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

use function str_repeat;

/**
 * 2.13.0: the cookie value is untrusted input; only the exact shape of a method key is accepted.
 */
final class LoginMethodKeyTest extends TestCase
{
    /**
     * @return iterable<string, array{0: mixed, 1: string|null}>
     */
    public static function values(): iterable
    {
        yield 'password' => ['password', 'password'];
        yield 'passkey' => ['passkey', 'passkey'];
        yield 'magic link' => ['magic_link', 'magic_link'];
        yield 'social' => ['social:github', 'social:github'];
        yield 'sso' => ['sso:acme-okta_1', 'sso:acme-okta_1'];
        yield 'unknown method' => ['totp', null];
        yield 'upper case' => ['social:GitHub', null];
        yield 'empty provider' => ['social:', null];
        yield 'no prefix' => ['github', null];
        yield 'markup' => ['social:<script>', null];
        yield 'an e-mail address' => ['password:ada@example.com', null];
        yield 'trailing newline' => ["password\n", null];
        yield 'too long' => ['social:' . str_repeat('a', 60), null];
        yield 'not a string' => [['password'], null];
        yield 'null' => [null, null];
    }

    #[DataProvider('values')]
    public function testNormalize(mixed $value, ?string $expected): void
    {
        self::assertSame($expected, LoginMethodKey::normalize($value));
    }

    public function testProviderKeys(): void
    {
        self::assertSame('social:github', LoginMethodKey::social(' GitHub '));
        self::assertSame('sso:okta', LoginMethodKey::sso('Okta'));
        self::assertNull(LoginMethodKey::social('bad key'));
        self::assertSame(['social', 'github'], LoginMethodKey::provider('social:github'));
        self::assertSame(['sso', 'okta'], LoginMethodKey::provider('sso:okta'));
        self::assertNull(LoginMethodKey::provider('passkey'));
    }

    public function testRequestMarkers(): void
    {
        $request = new Request();
        self::assertNull(LastLoginMethod::markedOn($request));
        LastLoginMethod::mark($request, 'passkey');
        self::assertSame('passkey', LastLoginMethod::markedOn($request));
        LastLoginMethod::mark($request, 'not a key');
        self::assertNull(LastLoginMethod::markedOn($request));

        self::assertNull(LastLoginMethod::queued($request));
        LastLoginMethod::queue($request, 'password', 'ada@example.com');
        self::assertSame(['password', 'ada@example.com'], LastLoginMethod::queued($request));
        $request->attributes->set(LastLoginMethod::QUEUED_ATTRIBUTE, ['tampered', 'ada@example.com']);
        self::assertNull(LastLoginMethod::queued($request));
        $request->attributes->set(LastLoginMethod::QUEUED_ATTRIBUTE, 'password');
        self::assertNull(LastLoginMethod::queued($request));
    }

    public function testAlternativeErrorIsTakenOnce(): void
    {
        $withoutSession = new Request();
        LastLoginMethod::flagAlternativeError($withoutSession);
        self::assertFalse(LastLoginMethod::takeAlternativeError($withoutSession));

        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::assertFalse(LastLoginMethod::takeAlternativeError($request));
        LastLoginMethod::flagAlternativeError($request);
        self::assertTrue(LastLoginMethod::takeAlternativeError($request));
        self::assertFalse(LastLoginMethod::takeAlternativeError($request));
    }
}
