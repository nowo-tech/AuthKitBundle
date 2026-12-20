<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Controller;

use Nowo\AuthKitBundle\DeviceIntelligence\DeviceIntelligenceContext;
use Nowo\AuthKitBundle\Entity\QrLoginChallenge;
use Nowo\AuthKitBundle\Enum\QrLoginApproveMode;
use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use Nowo\AuthKitBundle\Form\FormCsrf;
use Nowo\AuthKitBundle\Form\QrLoginApproveType;
use Nowo\AuthKitBundle\Form\QrLoginDenyType;
use Nowo\AuthKitBundle\Form\SlideToConfirmTypeResolver;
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
use Nowo\AuthKitBundle\QrLogin\QrLoginUserResolver;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\View\AuthPageFactory;
use Nowo\UiKitBundle\View\DetailItem;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Environment;

use function is_string;
use function trim;

/**
 * Handles QR login approval from the phone (GET renders form, POST approves).
 */
final class QrLoginApproveController
{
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
        private readonly DeviceIntelligenceContext $devices = new DeviceIntelligenceContext(),
    ) {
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
        if ($token === '' || !$this->challengeManager->verifyApproveToken($challenge, $token)) {
            return new Response('Invalid approve token', Response::HTTP_FORBIDDEN);
        }

        $approveLimit = (int) ($profile->qrLogin['approve_rate_limit'] ?? 5);
        if (!$this->rateLimiter->allowApprove($challenge->getId(), $approveLimit)) {
            return new Response('Too many attempts', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof UserInterface) {
            return new Response('Authentication required', Response::HTTP_UNAUTHORIZED);
        }

        $phoneResult = $this->userResolver->validatePhone($user, $profile->name);
        if (!$phoneResult['valid']) {
            return new Response('Phone not verified', Response::HTTP_FORBIDDEN);
        }

        // 2.12.0: SMS step-up. Never skipped: without an available notifier the approval is refused.
        $smsStepUp = $this->requiresSmsCode($request, $profile);
        if ($smsStepUp && $this->phoneVerification?->isAvailable() !== true) {
            return new Response('SMS verification unavailable', Response::HTTP_FORBIDDEN);
        }

        $slideProfile = $this->slideToConfirmTypeResolver->resolveQrApproveProfile($profile->slideToConfirm);
        $useSlide     = $slideProfile !== null && $this->slideToConfirmTypeResolver->resolveSwipeType() !== null;

        $form = $this->formFactory->create(QrLoginApproveType::class, ['t' => $token], [
            'slide_profile' => $useSlide ? $slideProfile : null,
            'sms_code'      => $smsStepUp,
            'otp_input'     => $profile->otpInput,
        ]);
        $sms = $smsStepUp ? $this->smsStepUp($request, $profile, $challenge, $token) : null;

        if ($request->isMethod('GET')) {
            return $this->renderApprove(
                $profile,
                $challenge,
                $token,
                $phoneResult['phone_hint'],
                $useSlide ? $slideProfile : null,
                $form->createView(),
                $this->smsView($request, $user, $profile, $challenge, $sms),
            );
        }

        if ($sms instanceof FormInterface && $sms->isSubmitted()) {
            // The "send me a code" form of the step-up (its own CSRF token).
            return $this->sendSmsCode($request, $user, $profile, $challenge, $token, $phoneResult['phone_hint'], $useSlide ? $slideProfile : null, $form, $sms);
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
                $phoneResult['phone_hint'],
                $useSlide ? $slideProfile : null,
                $form->createView(),
                $this->smsView($request, $user, $profile, $challenge, $sms),
            );
        }

        if ($smsStepUp) {
            $denied = $this->checkSmsCode($request, $user, $profile, $challenge, $token, $phoneResult['phone_hint'], $useSlide ? $slideProfile : null, $form, $sms);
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
     * Whether this approval needs an SMS code: `approve_requires: sms_code`, and with `sms_step_up.condition:
     * untrusted_device` only when Device Intelligence does not report the approving phone as trusted.
     */
    private function requiresSmsCode(Request $request, ProfileSettings $profile): bool
    {
        if (($profile->qrLogin['approve_requires'] ?? null) !== QrLoginApproveMode::SmsCode->value) {
            return false;
        }
        $condition = $profile->qrLogin['sms_step_up']['condition'] ?? 'always';

        return $condition !== 'untrusted_device' || !$this->devices->isTrusted($request);
    }

    /**
     * The "send me a code" form of the SMS step-up, handled against the request.
     *
     * @return FormInterface<mixed>
     */
    private function smsStepUp(Request $request, ProfileSettings $profile, QrLoginChallenge $challenge, string $token): FormInterface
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
     * @param FormInterface<mixed> $form the approve form
     * @param FormInterface<mixed> $sms the send form
     */
    private function sendSmsCode(Request $request, UserInterface $user, ProfileSettings $profile, QrLoginChallenge $challenge, string $token, ?string $phoneHint, ?string $slideProfile, FormInterface $form, FormInterface $sms): Response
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

        return $this->renderApprove($profile, $challenge, $token, $phoneHint, $slideProfile, $form->createView(), $this->smsView($request, $user, $profile, $challenge, $sms, $outcome->status, $outcome->retryAfter), $outcome->sent() ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Checks the typed step-up code: null when it matched; otherwise the response (the page again with the error,
     * or 403 once the code died: the sign-in is denied).
     *
     * @param FormInterface<mixed> $form the approve form
     * @param FormInterface<mixed>|null $sms the send form
     */
    private function checkSmsCode(Request $request, UserInterface $user, ProfileSettings $profile, QrLoginChallenge $challenge, string $token, ?string $phoneHint, ?string $slideProfile, FormInterface $form, ?FormInterface $sms): ?Response
    {
        if (!$this->phoneVerification instanceof PhoneVerificationManager) {
            return new Response('SMS verification unavailable', Response::HTTP_FORBIDDEN); // @codeCoverageIgnore
        }
        $code    = $form->get('sms_code')->getData();
        $details = [];
        $result  = $this->phoneVerification->confirm($request, $user, $profile, PhoneVerificationPurpose::StepUp, is_string($code) ? trim($code) : '', $challenge->getId(), $details);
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

        return $this->renderApprove($profile, $challenge, $token, $phoneHint, $slideProfile, $form->createView(), $this->smsView($request, $user, $profile, $challenge, $sms, $result->value, 0, $details['remaining'] ?? 0), Response::HTTP_UNPROCESSABLE_ENTITY);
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
        $details   = [new DetailItem(AuthPageFactory::label('qr_login.approve.device_label'), $challenge->getDesktopUaLabel())];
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
        ]));

        return new Response($content, $status);
    }
}
