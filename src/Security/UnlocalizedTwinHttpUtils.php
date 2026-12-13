<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Security;

use Nowo\AuthKitBundle\Enum\LocaleInPathMode;
use Nowo\AuthKitBundle\Enum\UnlocalizedLocaleMode;
use Nowo\AuthKitBundle\Routing\AuthKitRouteLoader;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\HttpUtils;

use function in_array;
use function is_array;
use function is_bool;
use function is_string;

/**
 * Decorates {@code security.http_utils} so a firewall path given as an AuthKit route name (form_login check_path,
 * logout.path, login_link check_route, …) also matches that route's bare twin when locale.in_path is "both" and
 * locale.unlocalized is "serve".
 *
 * The bare twin ("nowo_auth_kit_login_unlocalized", "/login") is a different route from the canonical
 * "/{_locale}/login". On Symfony 7.4.26 and 8.2.1, HttpUtils only accepts a route name that designates the matched
 * route (HttpUtils::targetsMatchedRoute), so a POST to the unlocalized twin is no longer recognised as the check path.
 * This decorator accepts exactly the AuthKit twin of the configured path, on every Symfony version. The twin serves
 * the same controller with locale.default: it is the same page, so it is the same firewall path.
 *
 * Every public method of HttpUtils is overridden and delegated (the parent is built without a generator or matcher);
 * UnlocalizedTwinHttpUtilsTest fails when Symfony adds one.
 *
 * Only the route names of the AuthKit profiles are widened; every other path, and every other HttpUtils call, goes to
 * the decorated service unchanged. CSRF, throttling and remember-me stay in the authenticators.
 */
final class UnlocalizedTwinHttpUtils extends HttpUtils
{
    private readonly bool $active;

    /** @var list<string> AuthKit route names of every profile */
    private readonly array $routeNames;

    /**
     * @param array<string, array<string, mixed>> $profiles
     */
    public function __construct(
        private readonly HttpUtils $inner,
        array $profiles,
        string|bool $localeInPath,
        string $unlocalizedMode,
        private readonly string $unlocalizedRouteSuffix = AuthKitRouteLoader::UNLOCALIZED_ROUTE_SUFFIX,
    ) {
        parent::__construct();

        $inPath = is_bool($localeInPath)
            ? ($localeInPath ? LocaleInPathMode::Always : LocaleInPathMode::Never)
            : LocaleInPathMode::from($localeInPath);

        $this->active = $inPath === LocaleInPathMode::Both
            && UnlocalizedLocaleMode::from($unlocalizedMode) === UnlocalizedLocaleMode::Serve;

        $names = [];
        foreach ($profiles as $profile) {
            $routes = $profile['routes'] ?? null;
            if (!is_array($routes)) {
                continue;
            }
            foreach ($routes as $route) {
                $name = is_array($route) ? ($route['name'] ?? null) : null;
                if (is_string($name) && $name !== '' && !in_array($name, $names, true)) {
                    $names[] = $name;
                }
            }
        }
        $this->routeNames = $names;
    }

    public function createRedirectResponse(Request $request, string $path, int $status = 302): RedirectResponse
    {
        return $this->inner->createRedirectResponse($request, $path, $status);
    }

    public function createRequest(Request $request, string $path): Request
    {
        return $this->inner->createRequest($request, $path);
    }

    public function checkRequestPath(Request $request, string $path): bool
    {
        if ($this->inner->checkRequestPath($request, $path)) {
            return true;
        }

        return $this->active
            && in_array($path, $this->routeNames, true)
            && $request->attributes->get('_route') === $path . $this->unlocalizedRouteSuffix;
    }

    public function generateUri(Request $request, string $path): string
    {
        return $this->inner->generateUri($request, $path);
    }
}
