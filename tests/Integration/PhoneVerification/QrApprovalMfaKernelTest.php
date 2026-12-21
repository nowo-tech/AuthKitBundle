<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use Nowo\AuthKitBundle\Mfa\MfaOwner;
use Nowo\AuthKitBundle\Mfa\MfaStore;
use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * 2.15.0: a sign-in that waits for its second step neither sees the approve page, nor sends a code, nor approves, even
 * when the host allows the route while it waits.
 */
final class QrApprovalMfaKernelTest extends QrApprovalKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return QrApprovalMfaTestKernel::class;
    }

    /**
     * @param array<string, mixed> $form
     */
    #[DataProviderExternal(QrApprovalFullSignInKernelTest::class, 'requests')]
    public function testAPendingSecondStepIsRefused(string $method, array $form): void
    {
        $store = self::getContainer()->get(MfaStore::class);
        self::assertInstanceOf(MfaStore::class, $store);
        $now        = new DateTimeImmutable('2026-12-15 09:00:00');
        $credential = $store->credentialOrNew('default', new MfaOwner(KernelUser::class, self::MEMBER), $now);
        $credential->enable('JBSWY3DPEHPK3PXP', 1, $now);
        $store->save($credential);
        $this->signInMember();
        [$id, $url] = $this->computerAsks();

        $this->client->request($method, $url, $form);
        $tokens = self::getContainer()->get('security.token_storage');
        self::assertInstanceOf(TokenStorageInterface::class, $tokens);
        self::assertInstanceOf(MfaPendingToken::class, $tokens->getToken());
        self::assertResponseStatusCodeSame(403);
        self::assertSame('Finish signing in before approving', $this->client->getResponse()->getContent());
        self::assertSame([], $this->notifier()->sent);
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());
    }
}
