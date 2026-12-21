<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Controller;

use DateTimeImmutable;
use Nowo\AuthKitBundle\DeviceIntelligence\DeviceIntelligenceContext;
use Nowo\AuthKitBundle\Entity\QrLoginChallenge;
use Nowo\AuthKitBundle\Enum\QrLoginApproveMode;
use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use Nowo\AuthKitBundle\Enum\QrLoginSmsStepUpCondition;
use Nowo\AuthKitBundle\Form\FormCsrf;
use Nowo\AuthKitBundle\Form\QrLoginApproveType;
use Nowo\AuthKitBundle\Form\QrLoginDenyType;
use Nowo\AuthKitBundle\Form\SlideToConfirmTypeResolver;
use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\Port\Internal\QrLoginStepUpInterface;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeConflictException;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Nowo\AuthKitBundle\QrLogin\QrLoginGate;
use Nowo\AuthKitBundle\QrLogin\QrLoginRateLimiter;
use Nowo\AuthKitBundle\QrLogin\QrLoginSmsStepUp;
use Nowo\AuthKitBundle\QrLogin\QrLoginUserResolver;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Security\LoginTarget\Reauthentication;
use Nowo\AuthKitBundle\Security\RecentSignIn;
use Nowo\AuthKitBundle\View\AuthPageFactory;
use Nowo\UiKitBundle\View\DetailItem;
use Nowo\UiKitBundle\View\Label;
use Psr\Clock\ClockInterface;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Environment;

use function http_build_query;
use function is_string;
use function trim;

/**
 * Handles QR login approval from the phone (GET renders form, POST approves).
 *
 * 2.15.0: showing the page, asking for an SMS code and approving need a full sign-in (`IS_AUTHENTICATED_FULLY`), at most
 * `qr_login.approve_recent_sign_in` seconds old when that is set. A remembered or older session goes to the sign-in page
 * and comes back; a pending second step and an impersonated session are refused. The page shows the public code, the
 * time and (when known) the place of the computer's request.
 */
final class QrLoginApproveController
{
    private readonly QrLoginSmsStepUp $smsStepUp;

    public function __construct(
        private readonly Environment $twig,
        private readonly QrLoginGate $gate,
        private readonly QrLoginChallengeManager $challengeManager,
        private readonly QrLoginUserResolver $userResolver,
        private readonly QrLoginRateLimiter $rateLimiter,
        private readonly QrLoginStepUpInterface $stepUp,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RequestProfileResolver $profileResolver,
        private readonly FormFactoryInterface $formFactory,
        private readonly SlideToConfirmTypeResolver $slideToConfirmTypeResolver = new SlideToConfirmTypeResolver(),
        private readonly ?AuthKitUrlGenerator $urlGenerator = null,
        private readonly AuthPageFactory $pages = new AuthPageFactory(),
        private readonly ?PhoneVerificationManager $phoneVerification = null,
        // 2.15.0: only used to build the default of $smsStepUp (a controller built by hand).
        DeviceIntelligenceContext $devices = new DeviceIntelligenceContext(),
        private readonly ?AuthorizationCheckerInterface $authorization = null,
        ?QrLoginSmsStepUp $smsStepUp = null,
        private readonly ?ClockInterface $clock = null,
    ) {
        $this->smsStepUp = $smsStepUp ?? new QrLoginSmsStepUp($devices);
    }

    #[Route(path: '/login/qr/{id}/approve', name: 'nowo_auth_kit_qr_login_approve', requirements: ['id' => '[0-9a-f\\-]{36}'], methods: ['GET', 'POST'])]
    public function approve(Request $request, string $id): Response
    {
        $profile = $this->profileResolver->resolve($request);

        if (!$this->gate->isEnabled($profile->name)) {
            return new Response('QR login disabled', Response::HTTP_FORBIDDEN);
        }

        $challenge = $this->challengeManager->find($id);
        if (!$challenge instanceof QrLoginChallenge) {
            return new Response('Challenge not found', Response::HTTP_NOT_FOUND);
        }

        if ($this->challengeManager->isExpiredOrInvalid($challenge)) {
            return new Response('Challenge expired', Response::HTTP_GONE);
        }

        if ($challenge->getStatus() !== QrLoginChallengeStatus::Pending) {
            return new Response('Challenge already resolved', Response::HTTP_CONFLICT);
        }

        $token = $this->approveToken($request);
        // A wrong token (256 random bits) spends no attempt: the id alone never blocks the person with the token.
        if ($token === '' || !$this->challengeManager->verifyApproveToken($challenge, $token, $profile->name)) {
            return new Response('Invalid approve token', Response::HTTP_FORBIDDEN);
        }

        $user    = $this->tokenStorage->getToken()?->getUser();
        $refused = $this->requireFullSignIn($request, $profile, $token);
        if ($refused instanceof Response || !$user instanceof UserInterface) {
            return $refused ?? new Response('Authentication required', Response::HTTP_UNAUTHORIZED);
        }

        // 2.15.0: showing the page spends no attempt, every submission does.
        $approveLimit = (int) ($profile->qrLogin['approve_rate_limit'] ?? 5);
        $allowed      = $request->isMethod('POST')
            ? $this->rateLimiter->allowApprove($challenge->getId(), $approveLimit)
            : $this->rateLimiter->approveAllowed($challenge->getId(), $approveLimit);
        if (!$allowed) {
            return new Response('Too many attempts', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $phoneResult = $this->userResolver->validatePhone($user, $profile->name);
        if (!$phoneResult['valid']) {
            return new Response('Phone not verified', Response::HTTP_FORBIDDEN);
        }

        // 2.12.0: SMS step-up. Never skipped: without an available notifier the approval is refused. 2.15.0: the condition
        // is read on every request, so a submission follows the setting of that moment.
        $condition = $this->smsStepUp->condition($profile);
        $smsStepUp = $this->smsStepUp->required($condition, $request);
        if ($smsStepUp && $this->phoneVerification?->isAvailable() !== true) {
            return new Response('SMS verification unavailable', Response::HTTP_FORBIDDEN);
        }

        $slideProfile = $this->slideToConfirmTypeResolver->resolveQrApproveProfile($profile->slideToConfirm);
        $useSlide     = $slideProfile !== null && $this->slideToConfirmTypeResolver->resolveSwipeType() !== null;

        $form = $this->formFactory->create(QrLoginApproveType::class, ['t' => $token], [
            'slide_profile' => $useSlide ? $slideProfile : null,
            'sms_code'      => $smsStepUp,
            'otp_input'     => $profile->otpInput,
            // 2.15.0: a page shown while a code was asked still approves once the setting asks for none.
            'allow_extra_fields' => $condition instanceof QrLoginSmsStepUpCondition && !$smsStepUp,
        ]);
        $sms = $smsStepUp ? $this->sendForm($request, $profile, $challenge, $token) : null;

        if ($request->isMethod('GET')) {
            return $this->renderApprove(
                $profile,
                $challenge,
                $token,
                $condition,
                $phoneResult['phone_hint'],
                $useSlide ? $slideProfile : null,
                $form->createView(),
                $this->smsView($request, $user, $profile, $challenge, $sms),
            );
        }

        if ($sms instanceof FormInterface && $sms->isSubmitted()) {
            // The "send me a code" form of the step-up (its own CSRF token).
            return $this->sendSmsCode($request, $user, $profile, $challenge, $token, $condition, $phoneResult['phone_hint'], $useSlide ? $slideProfile : null, $form, $sms);
        }

        // SEC-004 P2: never approve through a form without CSRF protection (fails closed).
        if (!FormCsrf::isProtected($form)) {
            return new Response('CSRF protection is not available', Response::HTTP_FORBIDDEN);
        }

        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->renderApprove(
                $profile,
                $challenge,
                $token,
                $condition,
                $phoneResult['phone_hint'],
                $useSlide ? $slideProfile : null,
                $form->createView(),
                $this->smsView($request, $user, $profile, $challenge, $sms),
            );
        }

        if ($smsStepUp) {
            $denied = $this->checkSmsCode($request, $user, $profile, $challenge, $token, $condition, $phoneResult['phone_hint'], $useSlide ? $slideProfile : null, $form, $sms);
            if ($denied instanceof Response) {
                return $denied;
            }
        }

        $approveMode = QrLoginApproveMode::from($profile->qrLogin['approve_requires'] ?? 'session');
        if ($approveMode === QrLoginApproveMode::SessionStepUp) {
            try {
                $this->stepUp->assertUnlocked($request);
            } catch (AccessDeniedException) {
                return new Response('Step-up verification failed', Response::HTTP_FORBIDDEN);
            }
        }

        try {
            $this->challengeManager->approve($challenge, $user, $phoneResult['phone_hint'], $profile->name);
        } catch (QrLoginChallengeConflictException) {
            return new Response('Challenge already resolved', Response::HTTP_CONFLICT);
        }

        return new Response('Approved. You can close this window and continue on your computer.');
    }

    /**
     * 2.15.0: the answer to a session that may not approve, or null when it is fully signed in (recently enough).
     */
    private function requireFullSignIn(Request $request, ProfileSettings $profile, string $approveToken): ?Response
    {
        $current = $this->tokenStorage->getToken();
        if (!$current?->getUser() instanceof UserInterface) {
            return new Response('Authentication required', Response::HTTP_UNAUTHORIZED);
        }
        // Symfony counts a token waiting for its second step as fully authenticated: refused by its own mark.
        if ($current->hasAttribute(MfaPendingToken::PENDING_ATTRIBUTE)) {
            return new Response('Finish signing in before approving', Response::HTTP_FORBIDDEN);
        }
        if ($current instanceof SwitchUserToken) {
            return new Response('A sign-in cannot be approved while impersonating', Response::HTTP_FORBIDDEN);
        }
        $fully = $this->authorization?->isGranted('IS_AUTHENTICATED_FULLY') ?? (new AuthenticationTrustResolver())->isFullFledged($current);
        if (!$fully) {
            return Reauthentication::isRememberedOnly($current)
                ? $this->signInAgain($request, $profile, $approveToken)
                : new Response('A full sign-in is required', Response::HTTP_FORBIDDEN);
        }
        $seconds = (int) ($profile->qrLogin['approve_recent_sign_in'] ?? 0);
        $now     = ($this->clock?->now() ?? new DateTimeImmutable())->getTimestamp();
        if ($seconds > 0 && !RecentSignIn::within($request, $seconds, $now)) {
            if ($request->hasSession()) {
                Reauthentication::request($request);
            }

            return $this->signInAgain($request, $profile, $approveToken);
        }

        return null;
    }

    /**
     * To the sign-in page and back to this approve page. The target goes through the session, never in the sign-in URL:
     * the approve token stays out of its logs and referrers.
     */
    private function signInAgain(Request $request, ProfileSettings $profile, string $approveToken): Response
    {
        if (!$request->hasSession() || !$this->urlGenerator instanceof AuthKitUrlGenerator) {
            return new Response('A full sign-in is required', Response::HTTP_FORBIDDEN);
        }
        Reauthentication::saveTarget($request, $profile->firewall, $request->getPathInfo(), http_build_query(['t' => $approveToken]));

        $response = new RedirectResponse($this->urlGenerator->generate($profile->routes['login']['name']), Response::HTTP_SEE_OTHER);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    /**
     * The "send me a code" form of the SMS step-up, handled against the request.
     *
     * @return FormInterface<mixed>
     */
    private function sendForm(Request $request, ProfileSettings $profile, QrLoginChallenge $challenge, string $token): FormInterface
    {
        $form = $this->formFactory->createNamed('qr_login_sms_send', FormType::class, null, [
            'csrf_protection' => true,
            'csrf_field_name' => '_csrf_token',
            'csrf_token_id'   => 'qr_login_sms_send.' . $challenge->getId(),
            'action'          => $this->urlGenerator?->generate($profile->routes['qr_login_approve']['name'], ['id' => $challenge->getId(), 't' => $token]),
        ]);
        if ($request->isMethod('POST')) {
            $form->handleRequest($request);
        }

        return $form;
    }

    /**
     * Sends a step-up code to the verified number; the code never outlives the challenge.
     *
     * @param QrLoginSmsStepUpCondition|null $condition the condition in force for this request
     * @param FormInterface<mixed> $form the approve form
     * @param FormInterface<mixed> $sms the send form
     */
    private function sendSmsCode(Request $request, UserInterface $user, ProfileSettings $profile, QrLoginChallenge $challenge, string $token, ?QrLoginSmsStepUpCondition $condition, ?string $phoneHint, ?string $slideProfile, FormInterface $form, FormInterface $sms): Response
    {
        if (!FormCsrf::isProtected($sms) || !$sms->isValid() || !$this->phoneVerification instanceof PhoneVerificationManager) {
            return new Response('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }
        $outcome = $this->phoneVerification->send(
            $request,
            $user,
            $profile,
            PhoneVerificationPurpose::StepUp,
            $challenge->getId(),
            $this->challengeManager->expiresIn($challenge),
            (int) ($profile->qrLogin['sms_step_up']['max_attempts'] ?? 3),
        );

        return $this->renderApprove($profile, $challenge, $token, $condition, $phoneHint, $slideProfile, $form->createView(), $this->smsView($request, $user, $profile, $challenge, $sms, $outcome->status, $outcome->retryAfter), $outcome->sent() ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Checks the typed step-up code: null when it matched; otherwise the response (the page again with the error,
     * or 403 once the code died: the sign-in is denied).
     *
     * @param FormInterface<mixed> $form the approve form
     * @param FormInterface<mixed>|null $sms the send form
     */
    private function checkSmsCode(Request $request, UserInterface $user, ProfileSettings $profile, QrLoginChallenge $challenge, string $token, ?QrLoginSmsStepUpCondition $condition, ?string $phoneHint, ?string $slideProfile, FormInterface $form, ?FormInterface $sms): ?Response
    {
        if (!$this->phoneVerification instanceof PhoneVerificationManager) {
            return new Response('SMS verification unavailable', Response::HTTP_FORBIDDEN); // @codeCoverageIgnore
        }
        $code    = $form->get('sms_code')->getData();
        $details = [];
        $result  = $this->phoneVerification->confirm($request, $user, $profile, PhoneVerificationPurpose::StepUp, is_string($code) ? trim($code) : '', $challenge->getId(), $details, (int) ($profile->qrLogin['sms_step_up']['max_attempts'] ?? 3));
        if ($result === PhoneVerificationCheck::Verified) {
            return null;
        }
        if ($result === PhoneVerificationCheck::Exhausted || $result === PhoneVerificationCheck::NumberChanged) {
            $this->phoneVerification->discard($user, $profile, PhoneVerificationPurpose::StepUp);
            try {
                $this->challengeManager->deny($challenge, $profile->name);
                // @codeCoverageIgnoreStart
            } catch (QrLoginChallengeConflictException) {
                // Race only: another request resolved the challenge meanwhile; this phone's approval is refused either way.
            }
            // @codeCoverageIgnoreEnd

            return new Response('Sign-in denied: SMS verification failed', Response::HTTP_FORBIDDEN);
        }

        return $this->renderApprove($profile, $challenge, $token, $condition, $phoneHint, $slideProfile, $form->createView(), $this->smsView($request, $user, $profile, $challenge, $sms, $result->value, 0, $details['remaining'] ?? 0), Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Template variables of the SMS step-up (null without one).
     *
     * @param FormInterface<mixed>|null $sms
     *
     * @return array{send_form: FormView, code_sent: bool, status: string|null, retry_after: int, remaining: int}|null
     */
    private function smsView(Request $request, UserInterface $user, ProfileSettings $profile, QrLoginChallenge $challenge, ?FormInterface $sms, ?string $status = null, int $retryAfter = 0, int $remaining = 0): ?array
    {
        if (!$sms instanceof FormInterface || !$this->phoneVerification instanceof PhoneVerificationManager) {
            return null;
        }

        return [
            'send_form'   => $sms->createView(),
            'code_sent'   => $this->phoneVerification->hasPendingCode($request, $user, $profile, PhoneVerificationPurpose::StepUp, $challenge->getId()),
            'status'      => $status,
            'retry_after' => $retryAfter,
            'remaining'   => $remaining,
        ];
    }

    private function approveToken(Request $request): string
    {
        $token = $request->query->get('t') ?? $request->request->get('t');
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $formData = $request->request->all('qr_login_approve');
        if (isset($formData['t']) && is_string($formData['t']) && $formData['t'] !== '') {
            return $formData['t'];
        }

        return '';
    }

    /**
     * @param array{send_form: FormView, code_sent: bool, status: string|null, retry_after: int, remaining: int}|null $sms SMS step-up variables (2.12.0)
     */
    private function renderApprove(
        ProfileSettings $profile,
        QrLoginChallenge $challenge,
        string $token,
        ?QrLoginSmsStepUpCondition $condition,
        ?string $phoneHint,
        ?string $slideProfile,
        FormView $formView,
        ?array $sms = null,
        int $status = Response::HTTP_OK,
    ): Response {
        $denyRoute = $profile->routes['qr_login_deny']['name'];
        $denyUrl   = $this->urlGenerator?->generate($denyRoute, ['id' => $challenge->getId(), 't' => $token]);
        $denyForm  = $this->formFactory->createNamed('', QrLoginDenyType::class);
        $page      = $this->pages->create('qr_login_approve', $profile, $formView);
        $age       = $this->challengeManager->age($challenge);
        $place     = $this->challengeManager->place($challenge);
        $details   = [
            new DetailItem(AuthPageFactory::label('qr_login.approve.code_label'), $challenge->getPublicCode(), valueAttributes: ['data-testid' => 'auth-kit-qr-public-code']),
            new DetailItem(AuthPageFactory::label('qr_login.approve.device_label'), $challenge->getDesktopUaLabel()),
            new DetailItem(AuthPageFactory::label('qr_login.approve.requested_label'), new Label('qr_login.approve.requested_value', NowoAuthKitBundle::TRANSLATION_DOMAIN, ['%time%' => $challenge->getCreatedAt()->format('H:i T'), '%seconds%' => $age])),
        ];
        // The account that approves: another person may have signed in on this phone meanwhile.
        $account = $this->tokenStorage->getToken()?->getUserIdentifier() ?? '';
        if ($account !== '') {
            $details[] = new DetailItem(AuthPageFactory::label('qr_login.approve.account_label'), $account);
        }
        if ($place !== null) {
            $details[] = new DetailItem(AuthPageFactory::label('qr_login.approve.place_label'), $place);
        }
        if ($phoneHint !== null && $phoneHint !== '') {
            $details[] = new DetailItem(AuthPageFactory::label('qr_login.approve.phone_label'), $phoneHint);
        }

        $content = $this->twig->render($profile->template('qr_login_approve'), $this->pages->context('qr_login_approve', $page, $profile, [
            'challenge_id'          => $challenge->getId(),
            'desktop_label'         => $challenge->getDesktopUaLabel(),
            'phone_hint'            => $phoneHint,
            'approve_token'         => $token,
            'deny_route'            => $denyRoute,
            'deny_url'              => $denyUrl,
            'deny_form'             => $denyForm->createView(),
            'approve_form'          => $formView,
            'approve_details'       => $details,
            'slide_to_confirm_mode' => $slideProfile,
            'sms_step_up'           => $sms,
            // 2.15.0
            'public_code'           => $challenge->getPublicCode(),
            'requested_at'          => $challenge->getCreatedAt(),
            'requested_seconds_ago' => $age,
            'desktop_place'         => $place,
            'sms_step_up_condition' => $condition?->value,
            'sms_step_up_required'  => $sms !== null,
        ]));

        return new Response($content, $status);
    }
}
