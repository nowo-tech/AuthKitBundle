<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Webauthn\Controller;

use Nowo\AuthKitBundle\DependencyInjection\WebauthnConfiguration;
use Nowo\AuthKitBundle\Flash\AuthKitFlashMessenger;
use Nowo\AuthKitBundle\Mfa\Controller\MfaChallengeController;
use Nowo\AuthKitBundle\Mfa\MfaEnrolment;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\MfaRequirement;
use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Security\LoginTarget\Reauthentication;
use Nowo\AuthKitBundle\Webauthn\Form\WebauthnCredentialFormType;
use Nowo\AuthKitBundle\Webauthn\Form\WebauthnRenameFormType;
use Nowo\AuthKitBundle\Webauthn\WebauthnFailure;
use Nowo\AuthKitBundle\Webauthn\WebauthnManager;
use Nowo\AuthKitBundle\Webauthn\WebauthnPasskey;
use Nowo\AuthKitBundle\Webauthn\WebauthnRemoval;
use Nowo\FormKitBundle\Form\CsrfOnlyFormFactory;
use Nowo\UiKitBundle\Dialog\RemoteDialogResponder;
use Psr\Clock\ClockInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Environment;

use function ceil;
use function count;
use function is_int;
use function is_string;

/**
 * The signed-in user's passkeys (2.4.0): list, add (options + registration form), rename and remove. Adding, renaming
 * and removing need a recent full sign-in (`webauthn.recent_sign_in`; a hijacked long-lived session cannot bind the
 * attacker's authenticator or remove the owner's). Refused while impersonating and for remember-me sessions (2.7.1: the
 * page itself shows them its "sign in again" state, linking to the login page with the page as `_target_path`). Removing
 * the last passkey is refused while a second factor is required and TOTP is off. Every POST is a CSRF-protected form;
 * an unknown passkey and another account's passkey get the same answer. Responses are `private, no-store`.
 *
 * 2.14.0: the rename route also answers GET, behind the same checks (signed in, the passkey is the user's, else 404):
 * the rename form alone for a UiKit remote dialog request, else a small page with it. A dialog POST answers `204` + the
 * redirect header once saved and `422` with the form when the name is invalid; `webauthn.rename_dialog.inline_forms:
 * false` stops building one rename form per passkey on the account page.
 */
final class WebauthnAccountController
{
    /** Flash of a refused registration by reason (2.6.0: an invalid relying party asks for the password). */
    private const REGISTER_FLASHES = [
        WebauthnFailure::LIMIT         => 'webauthn.flash.limit',
        WebauthnFailure::RELYING_PARTY => 'webauthn.flash.unavailable',
    ];

    /** Headers of the 403/404 refusals (2.14.1, audits ZNH-I1 / ZNK-I1): never stored, like the other answers. */
    private const NO_STORE = ['Cache-Control' => 'no-store, private'];

    public function __construct(
        private readonly Environment $twig,
        private readonly FormFactoryInterface $forms,
        private readonly CsrfOnlyFormFactory $csrfForms,
        private readonly TokenStorageInterface $tokens,
        private readonly WebauthnManager $passkeys,
        private readonly AuthKitUrlGenerator $urls,
        private readonly AuthKitFlashMessenger $flash,
        private readonly AuthorizationCheckerInterface $authorization,
        private readonly ClockInterface $clock,
        private readonly ?MfaManager $mfa = null,
        private readonly RemoteDialogResponder $dialog = new RemoteDialogResponder(),
    ) {
    }

    #[Route(path: '/account/webauthn', name: 'nowo_auth_kit_webauthn_account', methods: ['GET'])]
    public function account(Request $request): Response
    {
        // 2.7.1: a remember-me session sees the page in its "sign in again" state (no form, no signal) instead of a
        // redirect; the POST and options endpoints still refuse it.
        [$user, $profile, $remembered] = $this->context(allowRemembered: true);
        $passkeys                      = $this->passkeys->passkeys($user);
        $variables                     = [
            'webauthn_profile'              => $profile->name,
            'webauthn_passkeys'             => $passkeys,
            'webauthn_max'                  => (int) ($profile->webauthn['max_credentials'] ?? 10),
            'nowo_auth_kit_webauthn_assets' => true,
            'webauthn_signal'               => $remembered ? null : $this->signal($user, $request),
        ];
        if ($remembered) {
            $variables += [
                'webauthn_sign_in_again'     => (int) ceil($this->recentWindow($profile) / 60),
                'webauthn_logout_route'      => $profile->routes['logout']['name'],
                'webauthn_sign_in_again_url' => $this->urls->generate($profile->routes['login']['name'], [
                    Reauthentication::TARGET_PARAMETER => $this->urls->generate((string) $profile->webauthn['routes']['account']['name']),
                ]),
            ];
        } elseif (!$this->isRecent($request, $profile)) {
            $variables += ['webauthn_sign_in_again' => (int) ceil($this->recentWindow($profile) / 60), 'webauthn_logout_route' => $profile->routes['logout']['name']];
        } else {
            // 2.14.0: with rename_dialog.inline_forms: false no rename form is built here; each Rename links to the
            // rename route (its GET serves the form when the dialog opens).
            $inline  = ($profile->webauthn['rename_dialog']['inline_forms'] ?? true) !== false;
            $renames = [];
            $links   = [];
            $deletes = [];
            foreach ($passkeys as $passkey) {
                if ($inline) {
                    $renames[$passkey->publicId] = $this->renameForm($profile, $passkey->publicId, $passkey->label)->createView();
                }
                $links[$passkey->publicId]   = $this->renameUrl($profile, $passkey->publicId);
                $deletes[$passkey->publicId] = $this->deleteForm($profile, $passkey->publicId)->createView();
            }
            $variables += [
                'webauthn_register_form'        => count($passkeys) < $variables['webauthn_max'] ? $this->registerForm($profile)->createView() : null,
                'webauthn_register_options_url' => $this->urls->generate((string) $profile->webauthn['routes']['register_options']['name']),
                'webauthn_rename_urls'          => $links,
                'webauthn_rename_dialog_id'     => $this->renameDialogId($profile),
                'webauthn_delete_forms'         => $deletes,
            ] + ($inline ? ['webauthn_rename_forms' => $renames] : []);
        }

        return $this->render($profile->template('webauthn_account'), $variables);
    }

    #[Route(path: '/account/webauthn/register/options', name: 'nowo_auth_kit_webauthn_register_options', methods: ['GET'])]
    public function registerOptions(Request $request): JsonResponse
    {
        [$user, $profile] = $this->context();
        if (!$this->isRecent($request, $profile)) {
            return WebauthnLoginController::json(['error' => 'sign_in_again'], Response::HTTP_FORBIDDEN);
        }
        try {
            return WebauthnLoginController::json($this->passkeys->registrationOptions($user, $request));
        } catch (WebauthnFailure $failure) {
            return match ($failure->reason) {
                // 2.6.0: passkeys are disabled (invalid relying party); the script shows the "unavailable" state.
                WebauthnFailure::RELYING_PARTY => WebauthnLoginController::refused($failure),
                default                        => WebauthnLoginController::json(['error' => $failure->reason], $failure->reason === WebauthnFailure::RATE_LIMITED ? Response::HTTP_TOO_MANY_REQUESTS : Response::HTTP_CONFLICT),
            };
        }
    }

    #[Route(path: '/account/webauthn/register', name: 'nowo_auth_kit_webauthn_register', methods: ['POST'])]
    public function register(Request $request): RedirectResponse
    {
        [$user, $profile] = $this->context();
        if (!$this->isRecent($request, $profile)) {
            return $this->back($profile);
        }
        $form = $this->submitted($request, $this->registerForm($profile));
        if (!$form instanceof FormInterface || WebauthnCredentialFormType::credential($form) === '') {
            $this->flash->flash($request, 'error', 'webauthn.flash.register_failed');

            return $this->back($profile);
        }
        try {
            // @igor-ignore - Stateless service call (the passkey is stored in the database), not a mutation of worker state.
            $this->passkeys->register($user, $request, WebauthnCredentialFormType::credential($form), WebauthnCredentialFormType::label($form));
        } catch (WebauthnFailure $failure) {
            $this->flash->flash($request, 'error', self::REGISTER_FLASHES[$failure->reason] ?? 'webauthn.flash.register_failed');

            return $this->back($profile);
        }
        $this->flash->flash($request, 'success', 'webauthn.flash.added');

        return $this->back($profile);
    }

    /**
     * GET (2.14.0): the rename form of one of the user's passkeys, alone for a remote dialog request
     * (`web_ui.templates.webauthn_rename_dialog`), else on a small page (`web_ui.templates.webauthn_rename`). POST: the
     * rename. Both answer 404 for a passkey that is not the user's (unknown or another account's: the same answer,
     * before the token is read) and go back to the account page without a recent sign-in. A forged or missing token
     * is refused (403); an invalid name answers 422 with the form and its errors.
     */
    #[Route(path: '/account/webauthn/{id}/rename', name: 'nowo_auth_kit_webauthn_rename', requirements: ['id' => '[0-9a-f]{32}'], methods: ['GET', 'POST'])]
    public function rename(Request $request, string $id): Response
    {
        [$user, $profile] = $this->context();
        $passkey          = $this->ownPasskey($user, $id) ?? throw new NotFoundHttpException('Unknown passkey.', null, 0, self::NO_STORE);
        if (!$this->isRecent($request, $profile)) {
            return $this->renamed($request, $profile);
        }
        $form = $this->renameForm($profile, $id, $passkey->label);
        if (!$request->isMethod('POST')) {
            return $this->renameView($request, $profile, $passkey, $form, Response::HTTP_OK);
        }
        $form->handleRequest($request);
        // A root error is the token (or a field the form does not have): refused as before, never shown in the form.
        if (!$form->isSubmitted() || count($form->getErrors()) > 0) {
            throw new AccessDeniedHttpException('Invalid form.', null, 0, self::NO_STORE);
        }
        $label = $form->get('label')->getData();
        if (!$form->isValid() || !is_string($label)) {
            return $this->renameView($request, $profile, $passkey, $form, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $renamed = $this->passkeys->rename($user, $id, $label);
        $this->flash->flash($request, $renamed ? 'success' : 'warning', $renamed ? 'webauthn.flash.renamed' : 'webauthn.flash.unknown');

        return $this->renamed($request, $profile);
    }

    #[Route(path: '/account/webauthn/{id}/delete', name: 'nowo_auth_kit_webauthn_delete', requirements: ['id' => '[0-9a-f]{32}'], methods: ['POST'])]
    public function delete(Request $request, string $id): RedirectResponse
    {
        [$user, $profile] = $this->context();
        if (!$this->isRecent($request, $profile)) {
            return $this->back($profile);
        }
        if (!$this->submitted($request, $this->deleteForm($profile, $id)) instanceof FormInterface) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
        // @igor-ignore - Stateless service call (database write), not a mutation of worker state.
        $result = $this->passkeys->remove($user, $id, $this->keepLastPasskey($user, $profile));
        $this->flash->flash($request, match ($result) {
            WebauthnRemoval::Removed    => 'success',
            WebauthnRemoval::LastFactor => 'error',
            WebauthnRemoval::Unknown    => 'warning',
        }, 'webauthn.flash.' . $result->value);

        return $this->back($profile);
    }

    /**
     * A required second factor must keep one factor: with TOTP off, the last passkey stays (the last-factor guard).
     */
    /**
     * The Signal API data of the page, or null when the relying party is invalid (2.6.0: passkeys are disabled; the page
     * still lists, renames and removes them).
     *
     * @return array{rpId: string, userId: string, allAcceptedCredentialIds: list<string>}|null
     */
    private function signal(UserInterface $user, Request $request): ?array
    {
        try {
            return $this->passkeys->acceptedCredentials($user, $request);
        } catch (WebauthnFailure) {
            return null;
        }
    }

    private function keepLastPasskey(UserInterface $user, ProfileSettings $profile): bool
    {
        return $profile->webauthnMfa() && $this->mfa instanceof MfaManager
            && $this->mfa->requirement($user) === MfaRequirement::Required && !$this->mfa->isEnabled($user);
    }

    /**
     * The signed-in user, the profile and whether the session is a remember-me one (only with `$allowRemembered`: the
     * account page; every other endpoint refuses it).
     *
     * @return array{0: UserInterface, 1: ProfileSettings, 2: bool}
     */
    private function context(bool $allowRemembered = false): array
    {
        $token = $this->tokens->getToken();
        $user  = $token?->getUser();
        if (!$user instanceof UserInterface || $token instanceof MfaPendingToken) {
            throw new AccessDeniedException('Sign in to manage your passkeys.');
        }
        if ($token instanceof SwitchUserToken) {
            throw new AccessDeniedHttpException('Passkeys cannot be managed while impersonating.', null, 0, self::NO_STORE);
        }
        $remembered = !$this->authorization->isGranted('IS_AUTHENTICATED_FULLY');
        if ($remembered && (!$allowRemembered || !Reauthentication::isRememberedOnly($token))) {
            throw new AccessDeniedException('Sign in again to manage your passkeys.');
        }
        $profile = $this->passkeys->profileFor($user) ?? throw new NotFoundHttpException('Passkeys are not enabled for this account type.', null, 0, self::NO_STORE);

        return [$user, $profile, $remembered];
    }

    private function isRecent(Request $request, ProfileSettings $profile): bool
    {
        $at = $request->hasSession() ? $request->getSession()->get(MfaEnrolment::SIGNED_IN_AT) : null;

        return is_int($at) && $this->clock->now()->getTimestamp() - $at <= $this->recentWindow($profile);
    }

    private function recentWindow(ProfileSettings $profile): int
    {
        $window = $profile->webauthn['recent_sign_in'] ?? 900;

        return is_int($window) ? $window : 900;
    }

    /**
     * @return FormInterface<mixed>
     */
    private function registerForm(ProfileSettings $profile): FormInterface
    {
        return $this->forms->createNamed('webauthn_register', WebauthnCredentialFormType::class, null, [
            'action'        => $this->urls->generate((string) $profile->webauthn['routes']['register']['name']),
            'csrf_token_id' => 'nowo_auth_kit_webauthn_register.' . $profile->name,
            'label_field'   => true,
        ]);
    }

    /**
     * @return FormInterface<mixed>
     */
    private function renameForm(ProfileSettings $profile, string $id, ?string $label): FormInterface
    {
        return $this->forms->createNamed('webauthn_rename_' . $id, WebauthnRenameFormType::class, $label !== null ? ['label' => $label] : null, [
            'action'        => $this->renameUrl($profile, $id),
            'csrf_token_id' => 'nowo_auth_kit_webauthn_rename.' . $profile->name . '.' . $id,
        ]);
    }

    private function renameUrl(ProfileSettings $profile, string $id): string
    {
        return $this->urls->generate((string) $profile->webauthn['routes']['rename']['name'], ['id' => $id]);
    }

    private function renameDialogId(ProfileSettings $profile): string
    {
        $id = $profile->webauthn['rename_dialog']['dialog_id'] ?? null;

        return is_string($id) && $id !== '' ? $id : WebauthnConfiguration::RENAME_DIALOG_ID;
    }

    /** One of the user's passkeys by public id, or null (unknown, or another account's). */
    private function ownPasskey(UserInterface $user, string $id): ?WebauthnPasskey
    {
        foreach ($this->passkeys->passkeys($user) as $passkey) {
            if ($passkey->publicId === $id) {
                return $passkey;
            }
        }

        return null;
    }

    /**
     * The rename form, alone for a remote dialog request, else on its page. Context: `form`, `passkey`, `dialog` (bool),
     * `webauthn_profile`, `webauthn_account_url`, `webauthn_rename_actions_order` and, for the page,
     * `webauthn_rename_dialog_template` (the fragment it includes). `private, no-store` and `Vary` on the dialog header.
     *
     * @param FormInterface<mixed> $form
     */
    private function renameView(Request $request, ProfileSettings $profile, WebauthnPasskey $passkey, FormInterface $form, int $status): Response
    {
        $dialog   = $this->dialog->isDialog($request);
        $fragment = $profile->template('webauthn_rename_dialog');
        $order    = $profile->webauthn['rename_dialog']['actions_order'] ?? null;
        $response = $this->render($dialog ? $fragment : $profile->template('webauthn_rename'), [
            'form'                            => $form->createView(),
            'passkey'                         => $passkey,
            'dialog'                          => $dialog,
            'webauthn_profile'                => $profile->name,
            'webauthn_account_url'            => $this->urls->generate((string) $profile->webauthn['routes']['account']['name']),
            'webauthn_rename_actions_order'   => is_string($order) ? $order : null,
            'webauthn_rename_dialog_template' => $fragment,
        ]);
        $response->setStatusCode($status);

        return $this->dialog->fragment($response);
    }

    /**
     * Back to the account page after a rename (or without a recent sign-in): `204` + the redirect header for a remote
     * dialog request (the flash stays for the page), else a `303`. Both `private, no-store` (2.14.1, audit ZNH-I1).
     */
    private function renamed(Request $request, ProfileSettings $profile): Response
    {
        return MfaChallengeController::noStore($this->dialog->redirect($this->urls->generate((string) $profile->webauthn['routes']['account']['name']), Response::HTTP_SEE_OTHER, $request));
    }

    /**
     * @return FormInterface<mixed>
     */
    private function deleteForm(ProfileSettings $profile, string $id): FormInterface
    {
        return $this->csrfForms->createNamed(
            $this->urls->generate((string) $profile->webauthn['routes']['delete']['name'], ['id' => $id]),
            'nowo_auth_kit_webauthn_delete.' . $profile->name . '.' . $id,
        );
    }

    /**
     * The submitted, valid form (CSRF token checked), or null.
     *
     * @param FormInterface<mixed> $form
     */
    private function submitted(Request $request, FormInterface $form): ?FormInterface
    {
        $form->handleRequest($request);

        return $form->isSubmitted() && $form->isValid() ? $form : null;
    }

    private function back(ProfileSettings $profile): RedirectResponse
    {
        return new RedirectResponse($this->urls->generate((string) $profile->webauthn['routes']['account']['name']), Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context): Response
    {
        return MfaChallengeController::noStore(new Response($this->twig->render($template, $context)));
    }
}
