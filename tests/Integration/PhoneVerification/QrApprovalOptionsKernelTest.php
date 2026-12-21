<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * 2.15.0: `qr_login.approve_recent_sign_in`, `qr_login.sms_step_up.mode_provider` (read when the approval is submitted)
 * and the place of the computer.
 */
final class QrApprovalOptionsKernelTest extends QrApprovalKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return QrApprovalOptionsTestKernel::class;
    }

    public function testAnOldSignInSignsInAgainAndComesBack(): void
    {
        $this->signInMember();
        $this->clock()->sleep(300);
        [, $url] = $this->computerAsks();
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful('300 seconds are still accepted.');

        $this->clock()->sleep(1);
        [$id, $url] = $this->computerAsks();
        $this->client->request('POST', $url, ['qr_login_sms_send' => ['_csrf_token' => 'x']]);
        self::assertResponseRedirects('/login', 303);
        self::assertSame([], $this->notifier()->sent);
        $login = $this->client->followRedirect();
        self::assertResponseIsSuccessful('A full session sees the form while a page waits for a newer sign-in.');
        self::assertStringContainsString("Confirm it's you to continue.", $login->text());

        $this->signInMember();
        self::assertSame('http://localhost' . $url, $this->client->getResponse()->headers->get('Location'));
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());

        // Settled: the sign-in page sends the session to the success route again.
        $this->client->request('GET', '/login');
        self::assertResponseRedirects('/home');
    }

    /**
     * @return iterable<string, array{string|null, bool, bool}>
     */
    public static function modes(): iterable
    {
        yield 'always' => ['always', false, true];
        yield 'untrusted device, without Device Intelligence' => ['untrusted_device', false, true];
        yield 'never' => ['never', false, false];
        yield 'null keeps the configuration' => [null, false, true];
        yield 'unknown' => ['sometimes', false, true];
        yield 'the provider fails' => ['never', true, true];
    }

    #[DataProvider('modes')]
    public function testTheModeDecidesWhetherACodeIsAsked(?string $mode, bool $fails, bool $asks): void
    {
        $this->settings()->mode  = $mode;
        $this->settings()->fails = $fails;
        $this->signInMember();
        [$id, $url] = $this->computerAsks();

        $page = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertCount($asks ? 1 : 0, $page->filter('input[name="qr_login_approve[sms_code]"]'));
        $this->submitApproval($page, $asks ? '123456' : null);
        self::assertResponseStatusCodeSame($asks ? 422 : 200);
        self::assertSame($asks ? QrLoginChallengeStatus::Pending : QrLoginChallengeStatus::Approved, $this->challenge($id)->getStatus());
    }

    public function testAStricterSettingAppliesToAPageAlreadyOpen(): void
    {
        $this->settings()->mode = 'never';
        $this->signInMember();
        [$id, $url] = $this->computerAsks();
        $page       = $this->client->request('GET', $url);

        $this->settings()->mode = 'always';
        $page                   = $this->submitApproval($page);
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());
        self::assertCount(1, $page->filter('input[name="qr_login_approve[sms_code]"]'));
        $page = $this->submitSend($page);
        $this->submitApproval($page, $this->notifier()->lastCode());
        self::assertSame(QrLoginChallengeStatus::Approved, $this->challenge($id)->getStatus());
    }

    public function testALooserSettingAcceptsAPageThatStillHasTheCodeField(): void
    {
        $this->settings()->mode = 'always';
        $this->signInMember();
        [$id, $url] = $this->computerAsks();
        $page       = $this->client->request('GET', $url);

        $this->settings()->mode = 'never';
        $this->submitApproval($page, '123456');
        self::assertResponseIsSuccessful();
        self::assertSame(QrLoginChallengeStatus::Approved, $this->challenge($id)->getStatus());
    }

    public function testNeverStillNeedsTheFormToken(): void
    {
        $this->settings()->mode = 'never';
        $this->signInMember();
        [$id, $url] = $this->computerAsks();
        $this->client->request('POST', $url, ['qr_login_approve' => ['_csrf_token' => 'forged']]);
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());

        // And the verified phone.
        $this->user(self::MEMBER)->setPhoneVerifiedAt(null);
        $this->em()->flush();
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(403);
    }

    public function testThePlaceOfTheComputerIsShownWhenTheHostKnowsIt(): void
    {
        $this->signInMember();
        [, $url] = $this->computerAsks('10.0.0.1');
        $page    = $this->client->request('GET', $url);
        self::assertStringContainsString('Madrid, Spain', $page->text());
        self::assertStringNotContainsString('10.0.0.1', (string) $this->client->getResponse()->getContent());

        [, $url] = $this->computerAsks('10.0.0.2');
        self::assertStringNotContainsString('Approximate place', $this->client->request('GET', $url)->text());
    }

    private function settings(): QrApprovalHostSettings
    {
        $settings = self::getContainer()->get(QrApprovalHostSettings::class);
        self::assertInstanceOf(QrApprovalHostSettings::class, $settings);

        return $settings;
    }
}
