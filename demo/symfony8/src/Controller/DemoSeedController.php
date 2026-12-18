<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\Totp\Totp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

use function array_keys;

/**
 * Demo / e2e helpers (dev only, local demo): seed accounts for the multi-account and MFA scenarios and disable one.
 * `bob@example.com` has MFA with the fixed key below so Playwright can compute codes; `frank@example.com` (1.51) is an
 * administrator whose MFA was reset by an administrator, so his next sign-in goes to the forced setup page.
 */
final class DemoSeedController
{
    public const BOB_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly MfaManager $mfa,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
    }

    #[Route('/_demo/seed', name: 'demo_seed', methods: ['POST'])]
    public function seed(): Response
    {
        $this->guard();
        foreach (['bob@example.com', 'carol@example.com', 'dave@example.com', 'erin@example.com'] as $email) {
            $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]) ?? (new User())->setEmail($email);
            $user->setPassword($this->hasher->hashPassword($user, 'demo-password-123'))->setRoles(['ROLE_USER']);
            $this->em->persist($user);
        }
        $this->em->flush();
        $erin = $this->em->getRepository(User::class)->findOneBy(['email' => 'erin@example.com']);
        if ($erin instanceof User) {
            $this->mfa->forgetUser($erin);
        }
        $bob = $this->em->getRepository(User::class)->findOneBy(['email' => 'bob@example.com']);
        if ($bob instanceof User) {
            $this->mfa->forgetUser($bob);
            $totp = new Totp();
            $this->mfa->enable($bob, self::BOB_SECRET, $totp->code(self::BOB_SECRET, $totp->step(time()) - 1));
        }

        // 1.51: an administrator (mfa.required_roles) reset by an administrator enrols at his next sign-in.
        $frank = $this->em->getRepository(User::class)->findOneBy(['email' => 'frank@example.com']) ?? (new User())->setEmail('frank@example.com');
        $frank->setPassword($this->hasher->hashPassword($frank, 'demo-password-123'))->setRoles(['ROLE_ADMIN']);
        $this->em->persist($frank);
        $this->em->flush();
        $this->mfa->forgetUser($frank);
        $totp = new Totp();
        // Any key does: the reset below clears it before frank ever signs in.
        $this->mfa->enable($frank, self::BOB_SECRET, $totp->code(self::BOB_SECRET, $totp->step(time()) - 1));
        $this->mfa->reset($frank, $frank);

        return new JsonResponse(['seeded' => true]);
    }

    /**
     * AuthKit 2.13.0: placeholder social credentials, so the sign-in page shows every built-in brand mark, and one
     * organization (enterprise OIDC, public client). The client ids are not real: the buttons render, a sign-in with
     * them stops at the provider.
     */
    #[Route('/_demo/seed-providers', name: 'demo_seed_providers', methods: ['POST'])]
    public function seedProviders(): Response
    {
        $this->guard();
        $rows = [
            'google'    => ['Google', null, false],
            'microsoft' => ['Microsoft', null, false],
            'github'    => ['GitHub', null, false],
            'gitlab'    => ['GitLab', 'https://gitlab.com', false],
            'linkedin'  => ['LinkedIn', null, false],
            'slack'     => ['Slack', null, false],
            'acme'      => ['Acme Corp', 'https://idp.acme.example', true],
        ];
        $repository = $this->em->getRepository(SocialLoginCredential::class);
        foreach ($rows as $provider => [$label, $issuer, $enterprise]) {
            $credential = $repository->findOneBy(['provider' => $provider]) ?? (new SocialLoginCredential())->setProvider($provider);
            $credential->setLabel($label)->setEnabled(true)->setClientId('demo-placeholder-client')
                ->setClientSecret($enterprise ? '' : 'demo-placeholder-secret')->setEnterpriseSso($enterprise)->setIssuer($issuer);
            $this->em->persist($credential);
        }
        $this->em->flush();

        return new JsonResponse(['seeded' => array_keys($rows)]);
    }

    #[Route('/_demo/disable/{email}', name: 'demo_disable', methods: ['POST'])]
    public function disable(string $email): Response
    {
        $this->guard();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]) ?? throw new NotFoundHttpException();
        $user->setRoles(['ROLE_DISABLED']);
        $this->em->flush();

        return new JsonResponse(['disabled' => $email]);
    }

    private function guard(): void
    {
        if ($this->environment !== 'dev') {
            throw new NotFoundHttpException();
        }
    }
}
