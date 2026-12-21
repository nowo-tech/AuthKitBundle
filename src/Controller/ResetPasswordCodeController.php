<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Controller;

use Nowo\AuthKitBundle\Availability\FeatureAvailability;
use Nowo\AuthKitBundle\Flash\AuthKitFlashMessenger;
use Nowo\AuthKitBundle\Form\ResetPasswordCodeFormType;
use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetCompleter;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetGate;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetLinkUsedException;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetTokenManagerInterface;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Security\LoginTarget\Reauthentication;
use Nowo\AuthKitBundle\View\AuthPageFactory;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * Completes password reset with identifier + OTP/code (SMS, email code, authenticator).
 */
final class ResetPasswordCodeController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly FormFactoryInterface $formFactory,
        private readonly PasswordResetGate $passwordResetGate,
        private readonly PasswordResetTokenManagerInterface $tokenManager,
        private readonly PasswordResetCompleter $passwordResetCompleter,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly AuthKitUrlGenerator $urlGenerator,
        private readonly RequestProfileResolver $profileResolver,
        private readonly AuthKitFlashMessenger $flashMessenger = new AuthKitFlashMessenger(),
        private readonly AuthPageFactory $pages = new AuthPageFactory(),
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?AuthKitAttemptLimiter $attemptLimiter = null,
        private readonly FeatureAvailability $availability = new FeatureAvailability(),
    ) {
    }

    #[Route(path: '/reset-password/complete', name: 'nowo_auth_kit_reset_password_code', methods: ['GET', 'POST'])]
    public function complete(Request $request): Response
    {
        $profile = $this->profileResolver->resolve($request);

        // 2.7.1 (audit ZDD-L2): a remember-me session that forgot its password may reset it; only a full sign-in is sent away.
        if (Reauthentication::isSettled($request, $this->tokenStorage->getToken())) {
            $target = $profile->loginSuccessRoute ?? $profile->routes['login']['name'];

            return new Response('', Response::HTTP_FOUND, [
                'Location' => $this->urlGenerator->generate($target),
            ]);
        }

        if (!$this->passwordResetGate->isEnabled($profile->name)) {
            return new Response('', Response::HTTP_FOUND, [
                'Location' => $this->urlGenerator->generate($profile->routes['login']['name']),
            ]);
        }

        if ($this->availability->isUnavailable(FeatureAvailability::PASSWORD_RESET, $profile->name)) {
            throw new NotFoundHttpException();
        }

        $form = $this->formFactory->create(ResetPasswordCodeFormType::class, null, [
            'profile' => $profile->name,
        ]);

        if ($request->isMethod('POST')) {
            $form->handleRequest($request);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{identifier: string, code: string, password: string} $data */
            $data = $form->getData();
            // SEC-004 M3: a per-IP budget on top of the per-account max_code_attempts.
            $ipKey = 'reset_code_ip:' . $profile->name . ':' . ($request->getClientIp() ?? 'unknown');
            $user  = $this->attemptLimiter instanceof AuthKitAttemptLimiter && !$this->attemptLimiter->consume(
                $ipKey,
                (int) ($profile->passwordReset['code_rate_limit'] ?? 10),
                (int) ($profile->passwordReset['code_rate_window'] ?? 900),
            )
                ? null
                : $this->tokenManager->resolveUserByIdentifierAndCode($data['identifier'], $data['code'], $profile->name);

            if ($user === null) {
                $form->get('code')->addError(new FormError(
                    $this->translator?->trans('reset.code.flash_invalid', [], NowoAuthKitBundle::TRANSLATION_DOMAIN) ?? 'reset.code.flash_invalid',
                    'reset.code.flash_invalid',
                ));

                return $this->renderPage($form->createView(), $profile);
            }

            if ($user instanceof PasswordAuthenticatedUserInterface) {
                try {
                    $this->passwordResetCompleter->complete($user, $data['password'], $data['code']);
                } catch (PasswordResetLinkUsedException) {
                    // 2.2.0 (REQ-RUNTIME-003): another request used the code first; this one changed nothing.
                    $form->get('code')->addError(new FormError(
                        $this->translator?->trans('reset.code.flash_invalid', [], NowoAuthKitBundle::TRANSLATION_DOMAIN) ?? 'reset.code.flash_invalid',
                        'reset.code.flash_invalid',
                    ));

                    return $this->renderPage($form->createView(), $profile);
                }
            }

            $this->flashMessenger->flash($request, 'success', 'reset.password.flash_success');

            return new Response('', Response::HTTP_FOUND, [
                'Location' => $this->urlGenerator->generate($profile->routes['login']['name']),
            ]);
        }

        return $this->renderPage($form->createView(), $profile);
    }

    private function renderPage(FormView $formView, ProfileSettings $profile): Response
    {
        $page = $this->pages->create('reset_password_code', $profile, $formView, [
            $this->pages->link('reset.code.request_new', $this->urlGenerator->generate($profile->routes['reset_request']['name'])),
            $this->pages->link('reset.code.back_to_login', $this->urlGenerator->generate($profile->routes['login']['name'])),
        ]);

        return new Response($this->twig->render($profile->template('reset_password_code'), $this->pages->context('reset_password_code', $page, $profile, [
            'reset_password_code_form' => $formView,
            'login_route'              => $profile->routes['login']['name'],
            'reset_request_route'      => $profile->routes['reset_request']['name'],
        ])));
    }
}
