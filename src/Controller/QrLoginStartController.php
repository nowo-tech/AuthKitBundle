<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Controller;

use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Nowo\AuthKitBundle\QrLogin\QrLoginGate;
use Nowo\AuthKitBundle\QrLogin\QrLoginRateLimiter;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Creates a new QR login challenge and redirects to the show page.
 */
final class QrLoginStartController
{
    public function __construct(
        private readonly QrLoginGate $gate,
        private readonly QrLoginChallengeManager $challengeManager,
        private readonly QrLoginRateLimiter $rateLimiter,
        private readonly AuthKitUrlGenerator $urlGenerator,
        private readonly RequestProfileResolver $profileResolver,
        private readonly ?AuthKitConfigProviderInterface $settings = null,
    ) {
    }

    #[Route(path: '/login/qr', name: 'nowo_auth_kit_qr_login_start', methods: ['GET'])]
    public function start(Request $request): Response
    {
        $profile = $this->profileResolver->resolve($request);

        if (!$this->gate->isEnabled($profile->name)) {
            return new Response('', Response::HTTP_FOUND, [
                'Location' => $this->urlGenerator->generate($profile->routes['login']['name']),
            ]);
        }

        $rateLimit  = (int) ($profile->qrLogin['create_rate_limit'] ?? 5);
        $rateWindow = (int) ($profile->qrLogin['create_rate_window'] ?? 600);

        if (!$this->rateLimiter->allowCreate($request->getClientIp() ?? 'unknown', $rateLimit, $rateWindow)) {
            return new Response('Too many requests', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $result    = $this->challengeManager->create($request, $profile->name);
        $challenge = $result['challenge'];
        // 2.11 (ZJN-6): the lifetime the challenge was created with; an override without `ttl` asks the port.
        $ttl    = $result['ttl'] ?? ConfiguredAuthKitConfigProvider::resolve($this->settings, $profile)->qrLoginChallengeTtl();
        $cookie = $this->challengeManager->createDesktopCookie($result['cookie_value'], $ttl + 60);

        $request->getSession()->set(
            'ak_qr_approve_' . $challenge->getId(),
            $result['approve_token'],
        );

        $response = new Response('', Response::HTTP_FOUND, [
            'Location' => $this->urlGenerator->generate(
                $profile->routes['qr_login_show']['name'],
                ['id' => $challenge->getId()],
            ),
        ]);
        $response->headers->setCookie($cookie);

        return $response;
    }
}
