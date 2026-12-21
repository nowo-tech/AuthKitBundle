<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Entity\QrLoginChallenge;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

/**
 * Helpers of the QR approval tests: the member with a verified number, a computer's challenge, the forms of the approve
 * page.
 */
abstract class QrApprovalKernelTestCase extends PhoneVerificationKernelTestCase
{
    protected const MEMBER = 'member@example.com';

    protected const SUPPORT = 'support@example.com';

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([self::MEMBER, self::SUPPORT] as $email) {
            $this->user($email)->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-01'));
            $this->em()->flush();
        }
    }

    protected function signInMember(bool $remember = false): void
    {
        $this->signIn(self::MEMBER, 'member-password-123', $remember);
    }

    /**
     * A browser that only has the member's remember-me cookie left (the session expired).
     */
    protected function rememberedMember(): void
    {
        $this->signInMember(true);
        $cookie = $this->client->getCookieJar()->get('REMEMBERME');
        self::assertNotNull($cookie);
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($cookie);
    }

    /**
     * @return array{0: string, 1: string} challenge id and approve URL
     */
    protected function computerAsks(string $ip = '10.0.0.1', ?string $profile = null): array
    {
        $created = $this->challenges()->create(Request::create('/login/qr', 'GET', server: ['REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => 'Desktop browser']), $profile);
        $id      = $created['challenge']->getId();

        return [$id, '/login/qr/' . $id . '/approve?t=' . $created['approve_token']];
    }

    protected function submitApproval(Crawler $page, ?string $code = null): Crawler
    {
        return $this->client->submit($page->filter('form[name="qr_login_approve"]')->form($code === null ? [] : ['qr_login_approve[sms_code]' => $code]));
    }

    protected function submitSend(Crawler $page): Crawler
    {
        return $this->client->submit($page->filter('form[data-testid="auth-kit-qr-sms-send"]')->form());
    }

    protected function wrongCode(): string
    {
        return $this->notifier()->lastCode() === '000000' ? '111111' : '000000';
    }

    protected function challenge(string $id): QrLoginChallenge
    {
        $this->em()->clear();
        $challenge = $this->challenges()->find($id);
        self::assertInstanceOf(QrLoginChallenge::class, $challenge);

        return $challenge;
    }

    protected function challenges(): QrLoginChallengeManager
    {
        $manager = self::getContainer()->get(QrLoginChallengeManager::class);
        self::assertInstanceOf(QrLoginChallengeManager::class, $manager);

        return $manager;
    }
}
