<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Security;

use Nowo\AuthKitBundle\Security\UnlocalizedTwinHttpUtils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Http\HttpUtils;

final class UnlocalizedTwinHttpUtilsTest extends TestCase
{
    private const PROFILES = [
        'default' => ['routes' => [
            'login'  => ['path' => '/login', 'name' => 'nowo_auth_kit_login'],
            'logout' => ['path' => '/logout', 'name' => 'nowo_auth_kit_logout'],
        ]],
        // Same names in a second profile are listed once; malformed entries are skipped.
        'admin'      => ['routes' => ['login' => ['path' => '/login', 'name' => 'nowo_auth_kit_login'], 'bad' => 'x', 'empty' => ['name' => '']]],
        'no_routes'  => ['routes' => 'not-a-list'],
        'no_section' => [],
    ];

    public function testTheBareTwinMatchesTheCanonicalAuthKitRoute(): void
    {
        $request = $this->request('/login', 'nowo_auth_kit_login_unlocalized');

        self::assertFalse($this->inner()->checkRequestPath($request, 'nowo_auth_kit_login'));
        self::assertTrue($this->utils()->checkRequestPath($request, 'nowo_auth_kit_login'));
        self::assertTrue($this->utils()->checkRequestPath($this->request('/logout', 'nowo_auth_kit_logout_unlocalized'), 'nowo_auth_kit_logout'));
    }

    public function testACustomSuffixIsHonoured(): void
    {
        $utils = new UnlocalizedTwinHttpUtils($this->inner(), self::PROFILES, 'both', 'serve', '.default');

        self::assertTrue($utils->checkRequestPath($this->request('/login', 'nowo_auth_kit_login.default'), 'nowo_auth_kit_login'));
        self::assertFalse($utils->checkRequestPath($this->request('/login', 'nowo_auth_kit_login_unlocalized'), 'nowo_auth_kit_login'));
    }

    public function testTheDecoratedServiceStillDecidesFirst(): void
    {
        self::assertTrue($this->utils()->checkRequestPath($this->request('/es/login', 'nowo_auth_kit_login'), 'nowo_auth_kit_login'));
        self::assertTrue($this->utils()->checkRequestPath($this->request('/login', 'nowo_auth_kit_login_unlocalized'), '/login'));
        self::assertFalse($this->utils()->checkRequestPath($this->request('/es/login', 'nowo_auth_kit_login'), 'nowo_auth_kit_logout'));
    }

    /**
     * @return iterable<string, array{Request, string}>
     */
    public static function unrelatedRequests(): iterable
    {
        yield 'another twin' => [self::staticRequest('/logout', 'nowo_auth_kit_logout_unlocalized'), 'nowo_auth_kit_login'];
        yield 'a route that is not an AuthKit route' => [self::staticRequest('/home', 'kernel_home_unlocalized'), 'kernel_home'];
        yield 'no matched route' => [new Request(), 'nowo_auth_kit_login'];
    }

    #[DataProvider('unrelatedRequests')]
    public function testOnlyTheTwinOfTheGivenAuthKitRouteMatches(Request $request, string $path): void
    {
        self::assertFalse($this->utils()->checkRequestPath($request, $path));
    }

    /**
     * @return iterable<string, array{bool|string, string}>
     */
    public static function inactiveModes(): iterable
    {
        yield 'in_path both, unlocalized redirect' => ['both', 'redirect'];
        yield 'in_path always' => ['always', 'serve'];
        yield 'in_path never' => ['never', 'serve'];
        yield 'legacy locale_in_path true' => [true, 'serve'];
        yield 'legacy locale_in_path false' => [false, 'serve'];
    }

    #[DataProvider('inactiveModes')]
    public function testOtherLocaleModesKeepTheDecoratedAnswer(string|bool $inPath, string $unlocalized): void
    {
        $utils = new UnlocalizedTwinHttpUtils($this->inner(), self::PROFILES, $inPath, $unlocalized);

        self::assertFalse($utils->checkRequestPath($this->request('/login', 'nowo_auth_kit_login_unlocalized'), 'nowo_auth_kit_login'));
    }

    public function testTheOtherMethodsAreDelegated(): void
    {
        $utils   = $this->utils();
        $request = $this->request('/login', 'nowo_auth_kit_login_unlocalized');

        self::assertSame('http://localhost/en/login', $utils->generateUri($request, 'nowo_auth_kit_login'));
        self::assertSame('http://localhost/en/login', $utils->createRedirectResponse($request, 'nowo_auth_kit_login', 303)->getTargetUrl());
        self::assertSame(303, $utils->createRedirectResponse($request, '/home', 303)->getStatusCode());
        self::assertSame('/home', $utils->createRequest($request, '/home')->getPathInfo());
    }

    /**
     * The parent is built without a generator or matcher: a public HttpUtils method added by Symfony and not
     * delegated would run against them. Every public method must be one this decorator overrides.
     */
    public function testEveryPublicHttpUtilsMethodIsOverridden(): void
    {
        $public = static fn (ReflectionClass $class): array => array_values(array_filter(
            array_map(static fn (ReflectionMethod $method): string => $method->getName(), $class->getMethods(ReflectionMethod::IS_PUBLIC)),
            static fn (string $name): bool => $name !== '__construct',
        ));
        $parent = $public(new ReflectionClass(HttpUtils::class));
        sort($parent);

        self::assertSame(['checkRequestPath', 'createRedirectResponse', 'createRequest', 'generateUri'], $parent);
        foreach ($parent as $name) {
            self::assertSame(UnlocalizedTwinHttpUtils::class, (new ReflectionMethod(UnlocalizedTwinHttpUtils::class, $name))->getDeclaringClass()->getName(), $name);
        }
    }

    private function utils(): UnlocalizedTwinHttpUtils
    {
        return new UnlocalizedTwinHttpUtils($this->inner(), self::PROFILES, 'both', 'serve');
    }

    private function inner(): HttpUtils
    {
        $routes = new RouteCollection();
        foreach (['login', 'logout'] as $page) {
            $routes->add('nowo_auth_kit_' . $page, new Route('/{_locale}/' . $page, ['_locale' => 'en'], ['_locale' => 'en|es']));
            $routes->add('nowo_auth_kit_' . $page . '_unlocalized', new Route('/' . $page, ['_locale' => 'en']));
        }
        $routes->add('kernel_home', new Route('/{_locale}/home', ['_locale' => 'en']));
        $routes->add('kernel_home_unlocalized', new Route('/home', ['_locale' => 'en']));
        $context = new RequestContext();

        return new HttpUtils(new UrlGenerator($routes, $context), new UrlMatcher($routes, $context));
    }

    private function request(string $path, string $route): Request
    {
        return self::staticRequest($path, $route);
    }

    private static function staticRequest(string $path, string $route): Request
    {
        $request = Request::create($path, 'POST');
        $request->attributes->set('_route', $route);
        $request->attributes->set('_route_params', ['_locale' => 'en']);

        return $request;
    }
}
