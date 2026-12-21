<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Tests\Integration\Kernel\CapturingPasswordResetNotifier;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;

use function date;

/**
 * 2.15.0: signing in with a QR code is not a recent sign-in, and "sign in again" shows the sign-in form to a session
 * that is already signed in. An account that has no password gets through with the password reset.
 */
final class QrSignInAgeKernelTest extends QrApprovalKernelTestCase
{
    private const HTTPS = ['HTTPS' => 'on', 'HTTP_USER_AGENT' => 'Computer Firefox Linux'];

    public function testASessionOpenedByQrIsNotARecentSignIn(): void
    {
        $this->computerSignedInByQr();
        $page = $this->open('/account/phone');
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-send"]'));
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-phone-reauth"]'), 'The account confirms its password.');
    }

    public function testAnEarlierSignInOfTheSameBrowserDoesNotCountForTheQrOne(): void
    {
        $this->clock()->modify(date('Y-m-d H:i:s'));
        // Somebody signed in with a password on this computer a moment ago, and the session lives on.
        $this->client->request('GET', 'https://localhost/login', server: self::HTTPS);
        $this->signInHttps(self::SUPPORT, 'support-password-123');
        self::assertCount(1, $this->open('/account/phone')->filter('form[data-testid="auth-kit-phone-send"]'));

        $this->computerSignedInByQr();
        self::assertCount(0, $this->open('/account/phone')->filter('form[data-testid="auth-kit-phone-send"]'));
    }

    public function testAnAccountWithoutAPasswordGetsThroughWithThePasswordReset(): void
    {
        $this->computerSignedInByQr(withoutPassword: true);
        $page = $this->open('/account/phone');
        $link = $page->filter('[data-testid="auth-kit-phone-sign-in-again-link"]');
        self::assertCount(1, $link);

        // The sign-in page and the password reset answer a session that must sign in again.
        $login = $this->client->click($link->link());
        self::assertResponseIsSuccessful();
        self::assertCount(1, $login->filter('input[name="login_form[_password]"]'));
        self::assertStringContainsString("Confirm it's you to continue.", $login->text());
        $request = $this->open('/reset-password');
        self::assertResponseIsSuccessful();
        $this->client->submit($request->filter('[data-nowo-ui-region="form"]')->form(['reset_password_request_form[identifier]' => self::MEMBER]));
        $notifier = self::getContainer()->get(CapturingPasswordResetNotifier::class);
        self::assertInstanceOf(CapturingPasswordResetNotifier::class, $notifier);
        $reset = $this->open('/reset-password/reset/' . $notifier->last?->linkToken());
        self::assertResponseIsSuccessful();
        $this->client->submit($reset->filter('[data-testid="auth-kit-reset_password"] form')->form([
            'reset_password_form[password][first]'  => 'new-password-456',
            'reset_password_form[password][second]' => 'new-password-456',
        ]));
        self::assertResponseRedirects();

        $this->signInHttps(self::MEMBER, 'new-password-456');
        self::assertResponseRedirects('https://localhost/account/phone', null, 'Back to the page that asked.');
        self::assertCount(1, $this->client->followRedirect()->filter('form[data-testid="auth-kit-phone-send"]'));
    }

    /**
     * The computer shows a QR code, the member approves it with a phone, the computer is signed in.
     */
    private function computerSignedInByQr(bool $withoutPassword = false): void
    {
        // The desktop cookie of the challenge lives in real time.
        $this->clock()->modify(date('Y-m-d H:i:s'));
        $this->client->request('GET', 'https://localhost/login/qr', server: self::HTTPS);
        $page     = $this->client->followRedirect();
        $approve  = (string) $page->filter('[data-nowo-auth-kit-qr-region="image"] a, [data-nowo-auth-kit-qr-region="link"] a')->first()->attr('href');
        $complete = $this->client->getRequest()->getPathInfo() . '/complete';
        $computer = $this->client->getCookieJar()->all();

        $this->client->getCookieJar()->clear();
        $this->signInMember();
        if ($withoutPassword) {
            $this->user(self::MEMBER)->setPassword('');
            $this->em()->flush();
            $this->client->loginUser($this->user(self::MEMBER));
        }
        $phone = $this->submitSend($this->client->request('GET', $approve));
        $this->submitApproval($phone, $this->notifier()->lastCode());
        self::assertResponseIsSuccessful();

        $this->client->getCookieJar()->clear();
        foreach ($computer as $cookie) {
            self::assertInstanceOf(Cookie::class, $cookie);
            $this->client->getCookieJar()->set($cookie);
        }
        $this->open($complete);
        self::assertResponseRedirects('/home');
    }

    private function open(string $path): Crawler
    {
        return $this->client->request('GET', 'https://localhost' . $path, server: self::HTTPS);
    }

    private function signInHttps(string $email, string $password): void
    {
        $form = $this->open('/login')->filter('form')->form(['login_form[_username]' => $email, 'login_form[_password]' => $password]);
        $this->client->submit($form, [], self::HTTPS);
    }
}
