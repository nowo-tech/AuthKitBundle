<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod\Controller;

use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\FormKitBundle\Form\CsrfOnlyFormFactory;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use function is_string;

/**
 * "Use another method" (2.13.0, `login.last_method`): removes the last sign-in method cookie and returns to the
 * sign-in page, where every method is offered again.
 *
 * A POST with a CSRF token (FormKit CSRF-only form, token id `nowo_auth_kit_last_method_forget.<profile>`), not a
 * GET link: it changes state (a cookie), so a link prefetcher or a cross-site image must not be able to trigger it.
 * Idempotent: an invalid or missing token, or no cookie, changes nothing and still returns to the sign-in page (303).
 * Stateless (worker safe).
 */
final readonly class LastLoginMethodForgetController
{
    public function __construct(
        private CsrfOnlyFormFactory $forms,
        private AuthKitUrlGenerator $urls,
        private RequestProfileResolver $profiles,
        private LastLoginMethodCookie $cookie = new LastLoginMethodCookie(),
    ) {
    }

    #[Route(path: '/login/last-method/forget', name: 'nowo_auth_kit_last_method_forget', methods: ['POST'])]
    public function forget(Request $request): RedirectResponse
    {
        $profile  = $this->profiles->resolve($request);
        $response = new RedirectResponse($this->urls->generate($profile->routes['login']['name']), Response::HTTP_SEE_OTHER);
        if (!$profile->lastLoginMethodEnabled()) {
            return $response;
        }
        $form = self::form($this->forms, $profile, $this->urls);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->cookie->expire($response, $request, $profile);
        }

        return $response;
    }

    /**
     * The "Use another method" form of the sign-in page: no field, only the CSRF token.
     *
     * @return FormInterface<mixed>
     */
    public static function form(CsrfOnlyFormFactory $forms, ProfileSettings $profile, AuthKitUrlGenerator $urls): FormInterface
    {
        $route = $profile->login['last_method']['routes']['forget']['name'] ?? null;

        return $forms->createNamed($urls->generate(is_string($route) ? $route : 'nowo_auth_kit_last_method_forget'), 'nowo_auth_kit_last_method_forget.' . $profile->name);
    }
}
