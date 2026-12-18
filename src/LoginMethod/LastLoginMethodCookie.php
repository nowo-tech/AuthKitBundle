<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod;

use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function is_int;
use function is_string;
use function time;

/**
 * The "last sign-in method" preference cookie (2.13.0): `login.last_method.cookie_name`, value = one
 * {@see LoginMethodKey} only, HttpOnly, SameSite=Lax, Secure when the request is (trusted proxies applied), path `/`,
 * `login.last_method.ttl` seconds. Reading returns a well-formed key or null; whether that method is offered is
 * decided by the sign-in page against the methods enabled for the request.
 *
 * Stateless (worker safe).
 */
final readonly class LastLoginMethodCookie
{
    public function read(Request $request, ProfileSettings $profile): ?string
    {
        if (!$profile->lastLoginMethodEnabled()) {
            return null;
        }

        return LoginMethodKey::normalize($request->cookies->all()[self::name($profile)] ?? null);
    }

    public function write(Response $response, Request $request, ProfileSettings $profile, string $key): void
    {
        $ttl = $profile->login['last_method']['ttl'] ?? null;
        $ttl = is_int($ttl) ? $ttl : LoginConfiguration::DEFAULT_TTL;
        $response->headers->setCookie(Cookie::create(self::name($profile), $key, time() + $ttl, '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX));
    }

    public function expire(Response $response, Request $request, ProfileSettings $profile): void
    {
        $response->headers->clearCookie(self::name($profile), '/', null, $request->isSecure(), true, Cookie::SAMESITE_LAX);
    }

    public static function name(ProfileSettings $profile): string
    {
        $name = $profile->login['last_method']['cookie_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : LoginConfiguration::DEFAULT_COOKIE_NAME;
    }
}
