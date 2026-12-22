<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Controller;

use Nowo\AuthKitBundle\Entity\QrLoginChallenge;
use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeConflictException;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Nowo\AuthKitBundle\QrLogin\QrLoginGate;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Handles QR login denial from the phone.
 *
 * Denying is the safe direction, so it asks for less than approving (2.15.0): the approve token and any signed-in session,
 * a remembered or impersonated one included. It never spends or checks `approve_rate_limit`.
 */
final class QrLoginDenyController
{
    public function __construct(
        private readonly QrLoginGate $gate,
        private readonly QrLoginChallengeManager $challengeManager,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RequestProfileResolver $profileResolver,
    ) {
    }

    #[Route(path: '/login/qr/{id}/deny', name: 'nowo_auth_kit_qr_login_deny', requirements: ['id' => '[0-9a-f\\-]{36}'], methods: ['POST'])]
    public function deny(Request $request, string $id): Response
    {
        $profile = $this->profileResolver->resolve($request);

        if (!$this->gate->isEnabled($profile->name)) {
            return new Response('QR login disabled', Response::HTTP_FORBIDDEN);
        }

        $challenge = $this->challengeManager->find($id);
        if (!$challenge instanceof QrLoginChallenge) {
            return new Response('Challenge not found', Response::HTTP_NOT_FOUND);
        }

        if ($challenge->getStatus() !== QrLoginChallengeStatus::Pending) {
            return new Response('Challenge already resolved', Response::HTTP_CONFLICT);
        }

        $token = (string) ($request->query->get('t') ?? $request->request->get('t') ?? '');
        if ($token === '' || !$this->challengeManager->verifyApproveToken($challenge, $token, $profile->name)) {
            return new Response('Invalid token', Response::HTTP_FORBIDDEN);
        }

        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof UserInterface) {
            return new Response('Authentication required', Response::HTTP_UNAUTHORIZED);
        }

        try {
            $this->challengeManager->deny($challenge, $profile->name);
        } catch (QrLoginChallengeConflictException) {
            return new Response('Challenge already resolved', Response::HTTP_CONFLICT);
        }

        return new Response('Login denied. You can close this window.');
    }
}
