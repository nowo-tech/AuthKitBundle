<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Entity\QrLoginChallenge;
use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationFailedEvent;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

use function array_filter;
use function array_values;

/**
 * QR sign-in approved with an SMS code (2.12.0, `qr_login.approve_requires: sms_code`): the code is sent to the
 * verified number from the approve page, three wrong codes deny the sign-in, and no notifier refuses the approval.
 */
final class QrLoginSmsStepUpKernelTest extends PhoneVerificationKernelTestCase
{
    public function testTheApprovalNeedsTheSmsCode(): void
    {
        [$id, $url] = $this->verifiedMemberAndChallenge();

        $page = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-qr-sms-send"]'));
        self::assertCount(1, $page->filter('input[name="qr_login_approve[sms_code]"]'));
        self::assertStringContainsString('we send a code by SMS', $page->filter('[data-testid="auth-kit-qr-sms-intro"]')->text());

        // Approving without asking for a code first.
        $page = $this->approve($page, '123456');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('missing', $page->filter('[data-testid="auth-kit-qr-sms-status"]')->attr('data-status'));

        $page = $this->client->submit($page->filter('form[data-testid="auth-kit-qr-sms-send"]')->form());
        self::assertResponseIsSuccessful();
        self::assertSame('sent', $page->filter('[data-testid="auth-kit-qr-sms-status"]')->attr('data-status'));
        self::assertCount(1, $this->notifier()->sent);
        self::assertSame(PhoneVerificationPurpose::StepUp->value, $this->notifier()->sent[0]['purpose']);
        self::assertSame('+34600111222', $this->notifier()->sent[0]['number']);
        $code = $this->notifier()->lastCode();

        $page = $this->approve($page, $code === '000000' ? '111111' : '000000');
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Wrong code. 2 attempt(s) left.', $page->filter('[data-testid="auth-kit-qr-sms-status"]')->text());

        $this->approve($page, $code);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Approved.', (string) $this->client->getResponse()->getContent());
        self::assertSame(QrLoginChallengeStatus::Approved, $this->challenge($id)->getStatus());
    }

    public function testThreeWrongCodesDenyTheSignIn(): void
    {
        [$id, $url] = $this->verifiedMemberAndChallenge();
        $page       = $this->client->request('GET', $url);
        $page       = $this->client->submit($page->filter('form[data-testid="auth-kit-qr-sms-send"]')->form());
        $code       = $this->notifier()->lastCode();
        $wrong      = $code === '000000' ? '111111' : '000000';

        $page = $this->approve($page, $wrong);
        $page = $this->approve($page, $wrong);
        $this->approve($page, $wrong);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(QrLoginChallengeStatus::Denied, $this->challenge($id)->getStatus());
        $failed = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationFailedEvent));
        self::assertCount(1, $failed);
        self::assertSame(PhoneVerificationPurpose::StepUp, $failed[0]->purpose);
    }

    public function testWrongCodesCountForTheSignInOverSeveralCodes(): void
    {
        [$id, $url] = $this->verifiedMemberAndChallenge();
        $page       = $this->client->request('GET', $url);
        $page       = $this->client->submit($page->filter('form[data-testid="auth-kit-qr-sms-send"]')->form());
        $page       = $this->approve($page, $this->notifier()->lastCode() === '000000' ? '111111' : '000000');
        self::assertStringContainsString('2 attempt(s) left', $page->text());

        $this->clock()->sleep(60);
        $page = $this->client->submit($page->filter('form[data-testid="auth-kit-qr-sms-send"]')->form());
        self::assertCount(2, $this->notifier()->sent);
        $wrong = $this->notifier()->lastCode() === '000000' ? '111111' : '000000';
        $page  = $this->approve($page, $wrong);
        self::assertStringContainsString('1 attempt(s) left', $page->text());
        $this->approve($page, $wrong);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(QrLoginChallengeStatus::Denied, $this->challenge($id)->getStatus());
    }

    public function testASendErrorIsShownAndAForgedSendIsRefused(): void
    {
        [, $url]                  = $this->verifiedMemberAndChallenge();
        $page                     = $this->client->request('GET', $url);
        $send                     = $page->filter('form[data-testid="auth-kit-qr-sms-send"]')->form();
        $this->notifier()->refuse = true;
        $page                     = $this->client->submit($send);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('refused', $page->filter('[data-testid="auth-kit-qr-sms-status"]')->attr('data-status'));

        $this->client->request('POST', $url, ['qr_login_sms_send' => ['_csrf_token' => 'forged']]);
        self::assertResponseStatusCodeSame(403);

        // An empty code re-renders the page with the send form.
        $page = $this->client->request('GET', $url);
        $page = $this->approve($page, '');
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-qr-sms-send"]'));
    }

    public function testTheApprovalIsRefusedWithoutANotifier(): void
    {
        [, $url]                     = $this->verifiedMemberAndChallenge();
        $this->notifier()->available = false;
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('SMS verification unavailable', $this->client->getResponse()->getContent());
    }

    /**
     * Signs the member in with a verified number and opens a QR challenge.
     *
     * @return array{0: string, 1: string} challenge id and approve URL
     */
    private function verifiedMemberAndChallenge(): array
    {
        $user = $this->user('member@example.com');
        $user->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-01'));
        $this->em()->flush();
        $this->signIn('member@example.com', 'member-password-123');

        $manager = self::getContainer()->get(QrLoginChallengeManager::class);
        self::assertInstanceOf(QrLoginChallengeManager::class, $manager);
        $created = $manager->create(Request::create('/login/qr/start', 'POST', server: ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => 'Desktop browser']));
        $id      = $created['challenge']->getId();

        return [$id, '/login/qr/' . $id . '/approve?t=' . $created['approve_token']];
    }

    private function approve(Crawler $page, string $code): Crawler
    {
        $form = $page->filter('form[name="qr_login_approve"]')->form(['qr_login_approve[sms_code]' => $code]);

        return $this->client->submit($form);
    }

    private function challenge(string $id): QrLoginChallenge
    {
        $this->em()->clear();
        $manager = self::getContainer()->get(QrLoginChallengeManager::class);
        self::assertInstanceOf(QrLoginChallengeManager::class, $manager);
        $challenge = $manager->find($id);
        self::assertInstanceOf(QrLoginChallenge::class, $challenge);

        return $challenge;
    }
}
