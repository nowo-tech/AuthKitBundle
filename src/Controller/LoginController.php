<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Controller;

use Closure;
use Nowo\AuthKitBundle\Availability\FeatureAvailability;
use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\Entity\SamlProvider;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Form\LoginFormType;
use Nowo\AuthKitBundle\LoginMethod\Controller\LastLoginMethodForgetController;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethod;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\LoginMethod\LoginMethodKey;
use Nowo\AuthKitBundle\MagicLogin\MagicLoginGate;
use Nowo\AuthKitBundle\Mailer\AlwaysOutboundMailReadyChecker;
use Nowo\AuthKitBundle\Mailer\OutboundMailReadyCheckerInterface;
use Nowo\AuthKitBundle\MultiAccount\Twig\AccountSwitcherView;
use Nowo\AuthKitBundle\MultiAccount\Twig\MultiAccountExtension;
use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetGate;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\QrLogin\QrLoginGate;
use Nowo\AuthKitBundle\Repository\SamlProviderRepository;
use Nowo\AuthKitBundle\Repository\SocialLoginCredentialRepository;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Security\LoginTarget\LoginTargetPolicy;
use Nowo\AuthKitBundle\Security\LoginTarget\Reauthentication;
use Nowo\AuthKitBundle\Security\RegistrationGate;
use Nowo\AuthKitBundle\SocialLogin\ProviderMarkResolver;
use Nowo\AuthKitBundle\SocialLogin\SocialLoginGate;
use Nowo\AuthKitBundle\View\AuthPageFactory;
use Nowo\AuthKitBundle\View\ProviderLink;
use Nowo\AuthKitBundle\Webauthn\Controller\WebauthnLoginController;
use Nowo\AuthKitBundle\Webauthn\WebauthnManager;
use Nowo\FormKitBundle\Form\CsrfOnlyFormFactory;
use Nowo\UiKitBundle\View\Label;
use Nowo\UiKitBundle\View\Link;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Twig\Environment;

use function array_map;
use function array_unshift;
use function strtolower;

/**
 * Renders the login page consumed by Symfony form_login (UiKit page/auth, REQ-UI-003).
 */
final class LoginController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly FormFactoryInterface $formFactory,
        private readonly AuthenticationUtils $authenticationUtils,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly AuthKitUrlGenerator $urlGenerator,
        private readonly RegistrationGate $registrationGate,
        private readonly PasswordResetGate $passwordResetGate,
        private readonly MagicLoginGate $magicLoginGate,
        private readonly SocialLoginGate $socialLoginGate,
        private readonly QrLoginGate $qrLoginGate,
        private readonly SocialLoginCredentialRepository $socialLoginCredentials,
        private readonly RequestProfileResolver $profileResolver,
        private readonly OutboundMailReadyCheckerInterface $outboundMailReadyChecker = new AlwaysOutboundMailReadyChecker(),
        private readonly AuthPageFactory $pages = new AuthPageFactory(),
        private readonly ?MultiAccountExtension $accounts = null,
        private readonly FeatureAvailability $availability = new FeatureAvailability(),
        private readonly ProviderMarkResolver $marks = new ProviderMarkResolver(),
        private readonly ?WebauthnManager $passkeys = null,
        private readonly ?LoginTargetPolicy $targets = null,
        private readonly LastLoginMethodCookie $lastMethods = new LastLoginMethodCookie(),
        private readonly ?SamlProviderRepository $samlProviders = null,
        private readonly ?CsrfOnlyFormFactory $csrfForms = null,
    ) {
    }

    #[Route(path: '/login', name: 'nowo_auth_kit_login', methods: ['GET', 'POST'])]
    public function login(Request $request): Response
    {
        $profile = $this->profileResolver->resolve($request);

        $token = $this->tokenStorage->getToken();
        // 2.7.1: only a fully authenticated user goes to the success route. A remember-me session sees the form to
        // confirm its identity, and the saved target path (the page that needed a full sign-in) is kept.
        if (Reauthentication::isFullySignedIn($token)) {
            $target = $profile->loginSuccessRoute ?? 'homepage';

            return new Response('', Response::HTTP_FOUND, [
                'Location' => $this->urlGenerator->generate($target),
            ]);
        }
        $reauthenticate = Reauthentication::isRememberedOnly($token);
        if ($reauthenticate) {
            Reauthentication::keepTarget($request, $profile->firewall, $this->targets);
        }

        $form = $this->formFactory->create(LoginFormType::class, null, [
            'action'  => $this->urlGenerator->generate($profile->routes['login']['name']),
            'method'  => 'POST',
            'profile' => $profile->name,
        ]);
        $lastUsername = $this->authenticationUtils->getLastUsername();
        if ($lastUsername !== '') {
            $form->get('_username')->setData($lastUsername);
        }

        $credentials = $this->socialLoginGate->isEnabled($profile->name)
            ? $this->socialLoginCredentials->findEnabledOrdered()
            : [];

        $socialProviders = [];
        $ssoProviders    = [];
        foreach ($credentials as $credential) {
            // 2.7.0: an unlisted credential is started only by name from the host, never offered as a button.
            if (!$credential->isListed()) {
                continue;
            }
            if ($credential->isEnterpriseSso()) {
                $ssoProviders[] = $credential;
            } else {
                $socialProviders[] = $credential;
            }
        }

        $registrationAllowed = $this->registrationGate->isRegistrationAllowed($profile->name);
        // A configured availability checker answers for its feature: its route 404s, its link goes, and an answer of
        // true shows the link whatever the mail hint says (a reset may go by SMS). No checker: as before 1.37.
        $resetAvailable       = $this->availability->decision(FeatureAvailability::PASSWORD_RESET, $profile->name);
        $magicAvailable       = $this->availability->decision(FeatureAvailability::MAGIC_LOGIN, $profile->name);
        $passwordResetEnabled = $resetAvailable !== false && $this->passwordResetGate->isEnabled($profile->name);
        $magicLoginEnabled    = $magicAvailable !== false && $this->magicLoginGate->isEnabled($profile->name);
        $qrLoginEnabled       = $this->qrLoginGate->isEnabled($profile->name);
        $error                = $this->authenticationUtils->getLastAuthenticationError();
        $formView             = $form->createView();

        $mailReady = $this->outboundMailReadyChecker->isReady();
        // 2.13.0 (login.alternatives: collapsed): the magic link and QR links go inside "More ways to sign in"; forgot
        // password and register stay in the footer.
        $collapsed    = $profile->loginAlternativesCollapsed();
        $links        = [];
        $alternatives = [];
        $magicLink    = null;
        if (($magicAvailable ?? $mailReady) && $magicLoginEnabled) {
            $magicLink = $this->pages->link('login.magic_login_link', $this->urlGenerator->generate($profile->routes['magic_login_request']['name']));
        }
        if ($qrLoginEnabled) {
            $alternatives[] = $this->pages->link('login.qr_login_link', $this->urlGenerator->generate($profile->routes['qr_login_start']['name']));
        }
        if (($resetAvailable ?? $mailReady) && $passwordResetEnabled) {
            $links[] = $this->pages->link('login.forgot_password_link', $this->urlGenerator->generate($profile->routes['reset_request']['name']));
        }
        // 2.7.1 (audit ZDD-L2): no "Create an account" on the re-authentication form (a signed-in session is sent away).
        if ($registrationAllowed && !$reauthenticate) {
            $links[] = $this->pages->link('login.register_link', $this->urlGenerator->generate($profile->routes['register']['name']));
        }

        /** @var array<string, mixed> $markOverrides */
        $markOverrides = $profile->socialLogin['provider_marks'] ?? [];
        $providerLink  = fn (SocialLoginCredential $credential, string $key): ProviderLink => new ProviderLink(
            $credential->getProvider(),
            new Label($key, NowoAuthKitBundle::TRANSLATION_DOMAIN, ['%provider%' => $credential->getLabel()]),
            $this->urlGenerator->generate($profile->routes['social_login_start']['name'], ['provider' => $credential->getProvider()]),
            $this->marks->resolve($credential->getProvider(), $markOverrides),
        );

        $passkey = $this->passkeySignIn($profile);
        // The 1.x variables keep every provider; the buttons leave out the one offered as the last sign-in method.
        $socialButtons = $socialProviders;
        $ssoButtons    = $ssoProviders;
        $lastMethod    = $this->lastMethod($request, $profile, $passkey !== [], $magicLink, $socialButtons, $ssoButtons, $providerLink);
        if ($magicLink instanceof Link && ($lastMethod['key'] ?? null) !== LoginMethodKey::MAGIC_LINK) {
            array_unshift($alternatives, $magicLink);
        }
        if (!$collapsed) {
            // As before 2.13.0: magic link, QR, then forgot password and register.
            $links        = [...$alternatives, ...$links];
            $alternatives = [];
        }
        $page = $this->pages->create('login', $profile, $formView, $links, $this->pages->authenticationError($error), intro: $reauthenticate ? 'login.reauthenticate' : null);

        // 1.34 multi_account: the accounts of this browser above the form (name + masked identifier, D4).
        $accounts = $this->accounts instanceof MultiAccountExtension && $profile->multiAccountEnabled() && ($profile->multiAccount['chooser']['on_login_page'] ?? true) === true
            ? $this->accounts->view($request, $profile, (string) ($profile->multiAccount['chooser']['identifier_display'] ?? 'masked'))
            : null;

        $content = $this->twig->render($profile->template('login'), $this->pages->context('login', $page, $profile, [
            'reauthenticate'         => $reauthenticate,
            'accounts_switcher'      => $accounts instanceof AccountSwitcherView && !$accounts->isEmpty() ? $accounts : null,
            'login_form'             => $formView,
            'error'                  => $error,
            'register_route'         => $profile->routes['register']['name'],
            'reset_password_route'   => $profile->routes['reset_request']['name'],
            'magic_login_route'      => $profile->routes['magic_login_request']['name'],
            'social_login_route'     => $profile->routes['social_login_start']['name'],
            'password_reset_enabled' => $passwordResetEnabled,
            'magic_login_enabled'    => $magicLoginEnabled,
            'social_login_enabled'   => $socialProviders !== [],
            'social_login_providers' => $socialProviders,
            'sso_login_enabled'      => $ssoProviders !== [],
            'sso_login_providers'    => $ssoProviders,
            'registration_allowed'   => $registrationAllowed && !$reauthenticate,
            'qr_login_enabled'       => $qrLoginEnabled,
            'qr_login_start_route'   => $profile->routes['qr_login_start']['name'],
            'social_links'           => array_map(static fn (SocialLoginCredential $c): ProviderLink => $providerLink($c, 'social.continue_with'), $socialButtons),
            'sso_links'              => array_map(static fn (SocialLoginCredential $c): ProviderLink => $providerLink($c, 'sso.continue_with'), $ssoButtons),
            // 2.13.0: login.alternatives, the links inside the disclosure (collapsed only), whether it opens (an error
            // of one of those methods), and the last sign-in method (null, or key / kind / link / forget_form).
            'login_alternatives' => $collapsed ? LoginConfiguration::ALTERNATIVES_COLLAPSED : LoginConfiguration::ALTERNATIVES_INLINE,
            'alternative_links'  => $alternatives,
            'alternatives_open'  => LastLoginMethod::takeAlternativeError($request),
            'last_method'        => $lastMethod,
        ] + $passkey));

        $response = new Response($content);
        // 2.7.1: the re-authentication page belongs to a remembered session; like the account list, never cached.
        // 2.13.0: a page that offers this browser's last sign-in method is not shared from a cache either.
        if ($reauthenticate || $lastMethod !== null || ($accounts instanceof AccountSwitcherView && !$accounts->isEmpty())) {
            // 1.35 (audit EC-I2): the accounts of a shared browser stay out of any cache, like the /accounts chooser.
            $response->setPrivate();
            $response->headers->addCacheControlDirective('no-store');
        }

        return $response;
    }

    /**
     * 2.13.0 (`login.last_method`): the method of this browser's last sign-in, when the cookie names one this page
     * offers right now (an unknown, disabled, unlisted or tampered value is ignored). Its button leaves its group (the
     * caller's lists are narrowed). Password: the form is already the first choice, nothing is added.
     *
     * @param list<SocialLoginCredential> $social
     * @param list<SocialLoginCredential> $sso
     * @param Closure(SocialLoginCredential, string): ProviderLink $providerLink
     *
     * @return array{key: string, kind: string, link: Link|ProviderLink|null, forget_form: FormView}|null
     */
    private function lastMethod(Request $request, ProfileSettings $profile, bool $passkey, ?Link $magicLink, array &$social, array &$sso, Closure $providerLink): ?array
    {
        $key = $this->lastMethods->read($request, $profile);
        if ($key === null) {
            return null;
        }
        $kind = $key;
        $link = null;
        if ($key === LoginMethodKey::MAGIC_LINK) {
            $link = $magicLink;
        } elseif (($provider = LoginMethodKey::provider($key)) !== null) {
            [$kind, $name] = $provider;
            $link          = $kind === LoginMethodKey::SOCIAL
                ? $this->takeProvider($social, $name, 'social.continue_with', $providerLink)
                : ($this->takeProvider($sso, $name, 'sso.continue_with', $providerLink) ?? $this->samlLink($profile, $name));
        }
        $offered = match ($kind) {
            LoginMethodKey::PASSKEY  => $passkey,
            LoginMethodKey::PASSWORD => false,
            default                  => $link !== null,
        };

        return $offered ? [
            'key'         => $key,
            'kind'        => $kind,
            'link'        => $link,
            'forget_form' => LastLoginMethodForgetController::form($this->csrfForms ?? new CsrfOnlyFormFactory($this->formFactory), $profile, $this->urlGenerator)->createView(),
        ] : null;
    }

    /**
     * @param list<SocialLoginCredential> $credentials
     * @param Closure(SocialLoginCredential, string): ProviderLink $providerLink
     *
     * @param-out list<SocialLoginCredential> $credentials
     */
    private function takeProvider(array &$credentials, string $provider, string $label, Closure $providerLink): ?ProviderLink
    {
        $found = null;
        $rest  = [];
        foreach ($credentials as $credential) {
            if (!$found instanceof SocialLoginCredential && strtolower($credential->getProvider()) === $provider) {
                $found = $credential;

                continue;
            }
            $rest[] = $credential;
        }
        $credentials = $rest;

        return $found instanceof SocialLoginCredential ? $providerLink($found, $label) : null;
    }

    /**
     * A SAML provider of the `sso:` hint (2.13.0): enabled and completely set up, with `saml.mode: enabled`.
     */
    private function samlLink(ProfileSettings $profile, string $provider): ?ProviderLink
    {
        $row = $profile->samlEnabled() && $this->samlProviders instanceof SamlProviderRepository ? $this->samlProviders->findOneByProvider($provider) : null;
        if (!$row instanceof SamlProvider || !$row->isEnabled() || !$row->isComplete()) {
            return null;
        }

        return new ProviderLink(
            $row->getProvider(),
            new Label('sso.continue_with', NowoAuthKitBundle::TRANSLATION_DOMAIN, ['%provider%' => $row->getLabel()]),
            $this->urlGenerator->generate((string) ($profile->saml['routes']['start']['name'] ?? 'nowo_auth_kit_saml_login_start'), ['provider' => $row->getProvider()]),
        );
    }

    /**
     * 2.4.0 (`webauthn.passwordless`): the passkey form and options URL of the login page (`webauthn_login`), and the
     * script flag. Empty when passkeys do not sign in on this profile.
     *
     * @return array<string, mixed>
     */
    private function passkeySignIn(ProfileSettings $profile): array
    {
        if (!$this->passkeys instanceof WebauthnManager || !$profile->webauthnPasswordless()) {
            return [];
        }

        return [
            'nowo_auth_kit_webauthn_assets' => true,
            'webauthn_login'                => [
                'form'        => WebauthnLoginController::form($this->formFactory, $profile, $this->urlGenerator)->createView(),
                'options_url' => $this->urlGenerator->generate((string) $profile->webauthn['routes']['login_options']['name']),
            ],
        ];
    }
}
