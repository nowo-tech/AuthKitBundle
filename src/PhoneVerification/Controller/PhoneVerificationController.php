<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Controller;

use Nowo\AuthKitBundle\Flash\AuthKitFlashMessenger;
use Nowo\AuthKitBundle\Form\FormCsrf;
use Nowo\AuthKitBundle\Mfa\Controller\MfaChallengeController;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\PhoneVerification\Form\PhoneVerificationCodeFormType;
use Nowo\AuthKitBundle\PhoneVerification\Form\PhoneVerificationPasswordFormType;
use Nowo\AuthKitBundle\PhoneVerification\PhoneNumberMask;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationSendOutcome;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationThrottle;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Security\LoginTarget\Reauthentication;
use Nowo\FormKitBundle\Form\CsrfOnlyFormFactory;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Environment;

use function ceil;
use function is_int;
use function is_string;

/**
 * The signed-in user's phone verification page (2.12.0, `profiles.<name>.phone_verification`): the number stored on
 * the account (`qr_login.phone_field`, masked), its state, *send a code* and *confirm the code*.
 *
 * - Answers 404 when the profile has the feature off or no notifier is available (the Null default).
 * - Sending and confirming need a recent full sign-in (`recent_sign_in`); otherwise the page asks for the password
 *   (rate limited per account), links to the host's `reauth_route`, or asks a remember-me session to sign in again.
 *   An account with a second factor (MFA) never confirms with its password alone: it signs in again (audit ZKN-L-4).
 * - Refused while impersonating; every POST is a CSRF-protected form (fail closed: 403 when the form has no CSRF
 *   protection, and the container refuses to compile without it); the number is never request input.
 * - Responses are `private, no-store`; redirects are path-only (303).
 *
 * Stateless (FrankenPHP worker mode).
 */
final class PhoneVerificationController
{
    /** Flash (type, key) by send outcome. */
    private const SEND_FLASHES = [
        PhoneVerificationSendOutcome::SENT        => ['success', 'phone_verification.flash.sent'],
        PhoneVerificationSendOutcome::COOLDOWN    => ['warning', 'phone_verification.flash.cooldown'],
        PhoneVerificationSendOutcome::THROTTLED   => ['error', 'phone_verification.flash.throttled'],
        PhoneVerificationSendOutcome::NO_NUMBER   => ['error', 'phone_verification.flash.no_number'],
        PhoneVerificationSendOutcome::REFUSED     => ['error', 'phone_verification.flash.refused'],
        PhoneVerificationSendOutcome::UNAVAILABLE => ['error', 'phone_verification.flash.unavailable'],
    ];

    /** Flash (type, key) by check result. */
    private const CHECK_FLASHES = [
        'verified'       => ['success', 'phone_verification.flash.verified'],
        'invalid'        => ['error', 'phone_verification.flash.invalid'],
        'exhausted'      => ['error', 'phone_verification.flash.exhausted'],
        'missing'        => ['error', 'phone_verification.flash.missing'],
        'number_changed' => ['error', 'phone_verification.flash.number_changed'],
    ];

    public function __construct(
        private readonly Environment $twig,
        private readonly FormFactoryInterface $forms,
        private readonly CsrfOnlyFormFactory $csrfForms,
        private readonly TokenStorageInterface $tokens,
        private readonly AuthorizationCheckerInterface $authorization,
        private readonly PhoneVerificationManager $manager,
        private readonly PhoneVerificationThrottle $throttle,
        private readonly ProfileRegistry $profiles,
        private readonly AuthKitUrlGenerator $urls,
        private readonly AuthKitFlashMessenger $flash,
        private readonly ?UserPasswordHasherInterface $hasher = null,
        private readonly ?MfaManager $mfa = null,
    ) {
    }

    #[Route(path: '/account/phone', name: 'nowo_auth_kit_phone_verification', methods: ['GET'])]
    public function account(Request $request): Response
    {
        [$user, $profile, $remembered] = $this->context(allowRemembered: true);
        $number                        = $this->manager->number($user, $profile);
        $accountUrl                    = $this->route($profile, 'account');
        $variables                     = [
            'phone_profile'  => $profile->name,
            'phone_number'   => $number !== null ? PhoneNumberMask::mask($number) : null,
            'phone_verified' => $this->manager->isVerified($user, $profile),
            'phone_minutes'  => (int) ceil($this->int($profile, 'recent_sign_in', 900) / 60),
        ];
        if ($remembered) {
            $variables['phone_sign_in_again_url'] = $this->urls->generate($profile->routes['login']['name'], [Reauthentication::TARGET_PARAMETER => $accountUrl]);
        } elseif (!$this->manager->isRecent($request, $user, $profile)) {
            $reauthRoute = $profile->phoneVerification['reauth_route'] ?? null;
            if (is_string($reauthRoute) && $reauthRoute !== '') {
                $variables['phone_reauth_url'] = $this->urls->generate($reauthRoute, [Reauthentication::TARGET_PARAMETER => $accountUrl]);
            } elseif ($this->canConfirmPassword($user)) {
                $variables['phone_password_form'] = $this->passwordForm($profile)->createView();
            } else {
                // 2.15.0: the sign-in page shows its form to this full session.
                Reauthentication::request($request);
                $variables['phone_sign_in_again_url'] = $this->urls->generate($profile->routes['login']['name'], [Reauthentication::TARGET_PARAMETER => $accountUrl]);
            }
        } elseif ($number !== null) {
            $variables['phone_send_form'] = $this->sendForm($profile)->createView();
            if ($this->manager->hasPendingCode($request, $user, $profile, PhoneVerificationPurpose::Verification)) {
                $variables['phone_code_form'] = $this->codeForm($profile)->createView();
            }
        }

        return $this->render($profile->template('phone_verification_account'), $variables);
    }

    #[Route(path: '/account/phone/send', name: 'nowo_auth_kit_phone_verification_send', methods: ['POST'])]
    public function send(Request $request): RedirectResponse
    {
        [$user, $profile] = $this->context();
        if (!$this->submitted($request, $this->sendForm($profile)) instanceof FormInterface) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
        if ($this->manager->isRecent($request, $user, $profile)) {
            $outcome      = $this->manager->send($request, $user, $profile, PhoneVerificationPurpose::Verification);
            [$type, $key] = self::SEND_FLASHES[$outcome->status];
            $this->flash->flash($request, $type, $key, [
                '%number%'  => PhoneNumberMask::mask($this->manager->number($user, $profile)),
                '%seconds%' => $outcome->retryAfter,
            ]);
        } else {
            $this->flash->flash($request, 'error', 'phone_verification.flash.sign_in_again');
        }

        return $this->back($profile);
    }

    #[Route(path: '/account/phone/confirm', name: 'nowo_auth_kit_phone_verification_confirm', methods: ['POST'])]
    public function confirm(Request $request): RedirectResponse
    {
        [$user, $profile] = $this->context();
        $form             = $this->submitted($request, $this->codeForm($profile));
        if (!$form instanceof FormInterface) {
            $this->flash->flash($request, 'error', 'phone_verification.flash.invalid_form');

            return $this->back($profile);
        }
        if ($this->manager->isRecent($request, $user, $profile)) {
            $details      = [];
            $result       = $this->manager->confirm($request, $user, $profile, PhoneVerificationPurpose::Verification, PhoneVerificationCodeFormType::submittedCode($form), null, $details);
            [$type, $key] = self::CHECK_FLASHES[$result->value];
            $this->flash->flash($request, $type, $key, ['%count%' => $details['remaining'] ?? 0]);
        } else {
            $this->flash->flash($request, 'error', 'phone_verification.flash.sign_in_again');
        }

        return $this->back($profile);
    }

    #[Route(path: '/account/phone/reauthenticate', name: 'nowo_auth_kit_phone_verification_reauth', methods: ['POST'])]
    public function reauthenticate(Request $request): RedirectResponse
    {
        [$user, $profile] = $this->context();
        if (!$this->canConfirmPassword($user)) {
            throw new NotFoundHttpException('This account cannot confirm its password here.');
        }
        $form = $this->submitted($request, $this->passwordForm($profile));
        if (!$form instanceof FormInterface) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
        $subject = $this->manager->subject($user, $this->manager->secret($profile));
        if (!$this->throttle->allowReauth($profile, $subject)) {
            $this->flash->flash($request, 'error', 'phone_verification.flash.reauth_throttled');

            return $this->back($profile);
        }
        /** @var PasswordAuthenticatedUserInterface&UserInterface $user */
        if ($this->hasher?->isPasswordValid($user, PhoneVerificationPasswordFormType::submittedPassword($form)) !== true) {
            $this->flash->flash($request, 'error', 'phone_verification.flash.reauth_invalid');

            return $this->back($profile);
        }
        $this->throttle->releaseReauth($profile, $subject);
        // @igor-ignore - Writes the request's own session (not an injected service).
        $this->manager->markReauthenticated($request, $user, $profile);

        return $this->back($profile);
    }

    /**
     * The signed-in user and its profile (404 when the profile has the feature off or no notifier is available).
     *
     * @return array{0: UserInterface, 1: ProfileSettings, 2: bool}
     */
    private function context(bool $allowRemembered = false): array
    {
        $token = $this->tokens->getToken();
        $user  = $token?->getUser();
        if (!$user instanceof UserInterface || $token instanceof MfaPendingToken) {
            throw new AccessDeniedException('Sign in to verify your phone number.');
        }
        if ($token instanceof SwitchUserToken) {
            throw new AccessDeniedHttpException('The phone number cannot be verified while impersonating.');
        }
        $remembered = !$this->authorization->isGranted('IS_AUTHENTICATED_FULLY');
        if ($remembered && (!$allowRemembered || !Reauthentication::isRememberedOnly($token))) {
            throw new AccessDeniedException('Sign in again to verify your phone number.');
        }
        $profile = $this->profiles->resolveForObject($user);
        if (!$profile instanceof ProfileSettings || !$profile->phoneVerificationEnabled() || !$this->manager->isAvailable()) {
            throw new NotFoundHttpException('Phone verification is not available.');
        }

        return [$user, $profile, $remembered];
    }

    /**
     * Whether the page may count a password confirmation as a recent sign-in: the account has a password and no second
     * factor (a full sign-in of an MFA account needs the second factor too).
     */
    private function canConfirmPassword(UserInterface $user): bool
    {
        return $this->hasher instanceof UserPasswordHasherInterface
            && $user instanceof PasswordAuthenticatedUserInterface
            && is_string($hash = $user->getPassword()) && $hash !== ''
            && $this->mfa?->hasSecondFactor($user) !== true;
    }

    /**
     * @return FormInterface<mixed>
     */
    private function sendForm(ProfileSettings $profile): FormInterface
    {
        return $this->csrfForms->createNamed($this->route($profile, 'send'), 'nowo_auth_kit_phone_verification_send.' . $profile->name);
    }

    /**
     * @return FormInterface<mixed>
     */
    private function codeForm(ProfileSettings $profile): FormInterface
    {
        return $this->forms->createNamed('phone_verification_code', PhoneVerificationCodeFormType::class, null, [
            'action'        => $this->route($profile, 'confirm'),
            'csrf_token_id' => 'nowo_auth_kit_phone_verification_confirm.' . $profile->name,
            'otp_input'     => $profile->otpInput,
        ]);
    }

    /**
     * @return FormInterface<mixed>
     */
    private function passwordForm(ProfileSettings $profile): FormInterface
    {
        return $this->forms->createNamed('phone_verification_reauth', PhoneVerificationPasswordFormType::class, null, [
            'action'        => $this->route($profile, 'reauth'),
            'csrf_token_id' => 'nowo_auth_kit_phone_verification_reauth.' . $profile->name,
        ]);
    }

    /**
     * The submitted, valid form (CSRF token checked), or null.
     *
     * @param FormInterface<mixed> $form
     *
     * @throws AccessDeniedHttpException when the form has no CSRF protection (fail closed, audit ZKN-L-3)
     */
    private function submitted(Request $request, FormInterface $form): ?FormInterface
    {
        if (!FormCsrf::isProtected($form)) {
            throw new AccessDeniedHttpException('CSRF protection is required.');
        }
        $form->handleRequest($request);

        return $form->isSubmitted() && $form->isValid() ? $form : null;
    }

    private function route(ProfileSettings $profile, string $key): string
    {
        return $this->urls->generate((string) $profile->phoneVerification['routes'][$key]['name']);
    }

    private function int(ProfileSettings $profile, string $key, int $default): int
    {
        $value = $profile->phoneVerification[$key] ?? null;

        return is_int($value) ? $value : $default;
    }

    private function back(ProfileSettings $profile): RedirectResponse
    {
        return new RedirectResponse($this->route($profile, 'account'), Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context): Response
    {
        return MfaChallengeController::noStore(new Response($this->twig->render($template, $context)));
    }
}
