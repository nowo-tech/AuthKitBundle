<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod;

use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\Port\AuthRequestContexts;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function array_unique;
use function array_values;
use function is_int;
use function is_string;
use function str_starts_with;
use function time;

/**
 * The "last sign-in method" preference cookie (2.13.0): value = one {@see LoginMethodKey} only, HttpOnly,
 * SameSite=Lax, Secure when the request is (trusted proxies applied), path `/`, no Domain, `login.last_method.ttl`
 * seconds.
 *
 * - Name (audit ZMW-L1): `login.last_method.cookie_name`, prefixed with `__Host-` on an HTTPS request while
 *   `login.last_method.host_prefix` is on (default), so a sibling sub-domain or a plain-HTTP answer cannot plant it.
 *   On HTTPS only the prefixed cookie is trusted (a plain one there is expired, 2.14.1); on plain HTTP the cookie
 *   keeps its plain name, so serve the sign-in page over HTTPS only (audit ZMW-v-I2).
 * - Consent (audit ZMW-L2): {@see self::consented()} asks the profile's {@see LastLoginMethodConsentInterface} (none: no).
 *   The cookie is written, and read on the sign-in page, only while it answers yes.
 *
 * Reading returns a well-formed key or null; whether that method is offered is decided by the sign-in page against
 * the methods enabled for the request. Stateless (worker safe).
 */
final readonly class LastLoginMethodCookie
{
    public const HOST_PREFIX = '__Host-';

    /**
     * @param ContainerInterface|null $consents profile name => {@see LastLoginMethodConsentInterface} (`login.last_method.consent`)
     */
    public function __construct(
        private ?ContainerInterface $consents = null,
    ) {
    }

    /**
     * The well-formed method key of the trusted cookie of this request, or null (feature off, no cookie, tampered).
     */
    public function read(Request $request, ProfileSettings $profile): ?string
    {
        if (!$profile->lastLoginMethodEnabled()) {
            return null;
        }

        return LoginMethodKey::normalize($request->cookies->all()[self::nameFor($request, $profile)] ?? null);
    }

    /**
     * Whether the request carries the cookie under any of its names (the trusted one or, on HTTPS, the plain one).
     */
    public function present(Request $request, ProfileSettings $profile): bool
    {
        if (!$profile->lastLoginMethodEnabled()) {
            return false;
        }
        foreach (self::names($request, $profile) as $name) {
            if ($request->cookies->has($name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The profile's consent hook allows the cookie for this request. No hook, or a service of another type: no.
     */
    public function consented(Request $request, ProfileSettings $profile): bool
    {
        if (!$this->consents instanceof ContainerInterface || !$this->consents->has($profile->name)) {
            return false;
        }
        $consent = $this->consents->get($profile->name);

        return $consent instanceof LastLoginMethodConsentInterface
            && $consent->maySet(AuthRequestContexts::fromRequest($request, $profile->firewall, $profile->name));
    }

    public function write(Response $response, Request $request, ProfileSettings $profile, string $key): void
    {
        $ttl = $profile->login['last_method']['ttl'] ?? null;
        $ttl = is_int($ttl) ? $ttl : LoginConfiguration::DEFAULT_TTL;
        $response->headers->setCookie(Cookie::create(self::nameFor($request, $profile), $key, time() + $ttl, '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX));
    }

    /**
     * Expires the cookie under every name this request could carry it (the `__Host-` one and the plain one).
     */
    public function expire(Response $response, Request $request, ProfileSettings $profile): void
    {
        foreach (self::names($request, $profile) as $name) {
            $response->headers->clearCookie($name, '/', null, $request->isSecure() || str_starts_with($name, self::HOST_PREFIX), true, Cookie::SAMESITE_LAX);
        }
    }

    /**
     * 2.14.1 (audit ZMW-v-I1): on a request that trusts only the `__Host-` name, expires a plain-name cookie it carries
     * (never read there, e.g. planted by a sibling sub-domain), so it does not stay in the browser while consent is
     * given. Nothing on plain HTTP or without one.
     */
    public function expireUntrusted(Response $response, Request $request, ProfileSettings $profile): void
    {
        $name = self::name($profile);
        if (self::nameFor($request, $profile) !== $name && $request->cookies->has($name)) {
            $response->headers->clearCookie($name, '/', null, true, true, Cookie::SAMESITE_LAX);
        }
    }

    /**
     * The configured base name (`login.last_method.cookie_name`).
     */
    public static function name(ProfileSettings $profile): string
    {
        $name = $profile->login['last_method']['cookie_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : LoginConfiguration::DEFAULT_COOKIE_NAME;
    }

    /**
     * The name the cookie is written and trusted under for this request: `__Host-<name>` on HTTPS with
     * `host_prefix` on, the plain name otherwise.
     */
    public static function nameFor(Request $request, ProfileSettings $profile): string
    {
        $name = self::name($profile);
        if (str_starts_with($name, self::HOST_PREFIX) || !$request->isSecure() || ($profile->login['last_method']['host_prefix'] ?? true) !== true) {
            return $name;
        }

        return self::HOST_PREFIX . $name;
    }

    /**
     * @return list<string> the trusted name first, then the plain one when it differs
     */
    private static function names(Request $request, ProfileSettings $profile): array
    {
        return array_values(array_unique([self::nameFor($request, $profile), self::name($profile)]));
    }
}
