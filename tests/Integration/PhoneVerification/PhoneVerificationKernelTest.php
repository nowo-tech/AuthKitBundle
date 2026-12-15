<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationClearedEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationCodeSentEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationFailedEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerifiedEvent;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;

use function array_filter;
use function array_values;
use function count;

/**
 * The phone verification page end to end (2.12.0): send, confirm, attempts, re-authentication, number change, clear.
 */
final class PhoneVerificationKernelTest extends PhoneVerificationKernelTestCase
{
    public function testVerifiesTheAccountNumberWithTheSmsCode(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertStringContainsString('+34 ••• •• 22', $page->filter('[data-testid="auth-kit-phone-number"]')->text());
        self::assertStringContainsString('Not verified yet.', $page->filter('[data-testid="auth-kit-phone-state"]')->text());
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-confirm"]'));

        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        self::assertStringContainsString('We sent a code to +34 ••• •• 22.', (string) $this->client->getResponse()->getContent());
        self::assertCount(1, $this->notifier()->sent);
        self::assertSame('+34600111222', $this->notifier()->sent[0]['number']);
        self::assertSame('verification', $this->notifier()->sent[0]['purpose']);
        self::assertSame('localhost', $this->notifier()->sent[0]['domain']);
        $code = $this->notifier()->lastCode();
        self::assertMatchesRegularExpression('/^\d{6}$/', $code);

        $wrong = $code === '000000' ? '111111' : '000000';
        $page  = $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $wrong]);
        self::assertStringContainsString('Wrong code. 4 attempt(s) left.', (string) $this->client->getResponse()->getContent());
        self::assertNull($this->user('member@example.com')->getPhoneVerifiedAt());

        $page = $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $code]);
        self::assertStringContainsString('Your phone number is verified.', (string) $this->client->getResponse()->getContent());
        self::assertSame('Verified.', $page->filter('[data-testid="auth-kit-phone-state"]')->text());
        self::assertNotNull($this->user('member@example.com')->getPhoneVerifiedAt());

        $sent     = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationCodeSentEvent));
        $verified = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerifiedEvent));
        self::assertCount(1, $sent);
        self::assertCount(1, $verified);
        self::assertSame('+34 ••• •• 22', $verified[0]->maskedNumber);
        self::assertSame(PhoneVerificationPurpose::Verification, $verified[0]->purpose);

        // A used code is never accepted again.
        $this->client->request('GET', '/account/phone');
        self::assertCount(0, $this->client->getCrawler()->filter('form[data-testid="auth-kit-phone-confirm"]'));
    }

    public function testTheCooldownAndTheAttemptLimitKillTheCode(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        self::assertStringContainsString('Wait 60 seconds before asking for another code.', (string) $this->client->getResponse()->getContent());
        self::assertCount(1, $this->notifier()->sent);

        $code  = $this->notifier()->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 4; ++$i) {
            $page = $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $wrong]);
        }
        $page = $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $wrong]);
        self::assertStringContainsString('Too many wrong codes. Ask for a new code.', (string) $this->client->getResponse()->getContent());
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-confirm"]'));
        $failed = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationFailedEvent));
        self::assertCount(1, $failed);
        self::assertSame(PhoneVerificationFailedEvent::REASON_ATTEMPTS, $failed[0]->reason);

        // A dead code is refused even when it is the right one (the form is posted directly).
        $this->clock()->modify('+61 seconds');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        self::assertCount(2, $this->notifier()->sent);
        $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $this->notifier()->lastCode()]);
        self::assertNotNull($this->user('member@example.com')->getPhoneVerifiedAt());
    }

    public function testAnEmptyCodeAndARefusedSendAreReported(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => '']);
        self::assertStringContainsString('Enter the 6-digit code.', (string) $this->client->getResponse()->getContent());

        $this->clock()->modify('+61 seconds');
        $this->notifier()->refuse = true;
        $page                     = $this->client->request('GET', '/account/phone');
        $page                     = $this->submitTestForm($page, 'auth-kit-phone-send');
        self::assertStringContainsString('The code could not be sent to this number.', (string) $this->client->getResponse()->getContent());
        // The refused code died: the code form is gone.
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-confirm"]'));
        $failed = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationFailedEvent));
        self::assertSame(PhoneVerificationFailedEvent::REASON_DELIVERY, $failed[0]->reason);
    }

    public function testAnAccountWithoutANumberCannotSend(): void
    {
        $this->signIn('nophone@example.com', 'nophone-password-123');
        $page = $this->client->request('GET', '/account/phone');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('[data-testid="auth-kit-phone-no-number"]'));
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-send"]'));
    }

    public function testAnOldSignInConfirmsThePasswordFirst(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        $send = $page->filter('form[data-testid="auth-kit-phone-send"]')->form();
        $this->clock()->modify('+16 minutes');

        $page = $this->client->request('GET', '/account/phone');
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-phone-reauth"]'));
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-send"]'));

        // A send posted from an old page is refused.
        $this->client->submit($send);
        $page = $this->client->followRedirect();
        self::assertStringContainsString('Confirm it is you first.', (string) $this->client->getResponse()->getContent());
        self::assertCount(0, $this->notifier()->sent);

        $page = $this->submitTestForm($page, 'auth-kit-phone-reauth', ['phone_verification_reauth[password]' => 'wrong-password']);
        self::assertStringContainsString('Wrong password.', (string) $this->client->getResponse()->getContent());

        $page = $this->submitTestForm($page, 'auth-kit-phone-reauth', ['phone_verification_reauth[password]' => 'member-password-123']);
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-phone-send"]'));
        $this->submitTestForm($page, 'auth-kit-phone-send');
        self::assertCount(1, $this->notifier()->sent);
    }

    public function testThePasswordConfirmationIsRateLimited(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $this->clock()->modify('+16 minutes');
        $page = $this->client->request('GET', '/account/phone');
        for ($i = 0; $i < 5; ++$i) {
            $page = $this->submitTestForm($page, 'auth-kit-phone-reauth', ['phone_verification_reauth[password]' => 'wrong-password']);
        }
        $page = $this->submitTestForm($page, 'auth-kit-phone-reauth', ['phone_verification_reauth[password]' => 'member-password-123']);
        self::assertStringContainsString('Too many attempts. Try again later.', (string) $this->client->getResponse()->getContent());
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-phone-reauth"]'));
    }

    public function testARememberedSessionSignsInAgain(): void
    {
        $this->signIn('member@example.com', 'member-password-123', true);
        $cookie = $this->client->getCookieJar()->get('REMEMBERME');
        self::assertNotNull($cookie);
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($cookie);

        $page = $this->client->request('GET', '/account/phone');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('/login?_target_path=', (string) $page->filter('[data-testid="auth-kit-phone-sign-in-again-link"]')->attr('href'));

        $this->client->request('POST', '/account/phone/send');
        self::assertResponseRedirects();
        self::assertCount(0, $this->notifier()->sent);
    }

    public function testCsrfAndAnonymousAndImpersonationAreRefused(): void
    {
        $this->client->request('GET', '/account/phone');
        self::assertResponseRedirects();

        $this->signIn('member@example.com', 'member-password-123');
        $this->client->request('POST', '/account/phone/send', ['_csrf_token' => 'forged']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/account/phone/reauthenticate', ['phone_verification_reauth' => ['password' => 'x', '_token' => 'forged']]);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/logout');
        $this->signIn('support@example.com', 'support-password-123');
        $this->client->request('GET', '/account/phone?_switch_user=member@example.com');
        $this->client->request('GET', '/account/phone');
        self::assertResponseStatusCodeSame(403);
    }

    public function testTheFeatureIsHiddenWithoutANotifier(): void
    {
        $this->notifier()->available = false;
        $this->signIn('member@example.com', 'member-password-123');
        $this->client->request('GET', '/account/phone');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAChangedNumberClearsTheVerificationAndKillsTheCode(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        $code = $this->notifier()->lastCode();

        $user = $this->user('member@example.com');
        $user->setPhone('+34 611 000 333');
        $this->em()->flush();

        $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $code]);
        self::assertStringContainsString('Your number changed. Ask for a new code.', (string) $this->client->getResponse()->getContent());
        self::assertNull($this->user('member@example.com')->getPhoneVerifiedAt());

        // A verified number that changes is no longer verified (same flush), with an event.
        $user = $this->user('member@example.com');
        $user->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-01'));
        $this->em()->flush();
        $user = $this->user('member@example.com');
        $user->setPhone('+34 622 000 444');
        $this->em()->flush();
        self::assertNull($this->user('member@example.com')->getPhoneVerifiedAt());
        $cleared = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationClearedEvent));
        self::assertCount(1, $cleared);
        self::assertSame(PhoneVerificationClearedEvent::REASON_NUMBER_CHANGED, $cleared[0]->reason);
        self::assertSame('+34 ••• •• 44', $cleared[0]->maskedNumber);

        // Both fields in one flush (a form that binds the verified field): the new number is not verified (ZKN-L-1).
        $user = $this->user('member@example.com');
        $user->setPhone('+34622000555')->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-02'));
        $this->em()->flush();
        self::assertNull($this->user('member@example.com')->getPhoneVerifiedAt());

        // A seed sets the number, then the verified field in a later flush; the same number written differently keeps it.
        $user = $this->user('member@example.com');
        $user->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-02'));
        $this->em()->flush();
        $user = $this->user('member@example.com');
        $user->setPhone('+34 622 000 555');
        $this->em()->flush();
        self::assertNotNull($this->user('member@example.com')->getPhoneVerifiedAt());
        self::assertSame(1, count(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationClearedEvent)));
    }

    public function testAnAdministratorClearsTheVerification(): void
    {
        $user = $this->user('member@example.com');
        $user->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-01'));
        $this->em()->flush();

        $this->manager()->clear($this->user('member@example.com'));
        self::assertNull($this->user('member@example.com')->getPhoneVerifiedAt());
        $cleared = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationClearedEvent));
        self::assertCount(1, $cleared);
        self::assertSame(PhoneVerificationClearedEvent::REASON_CLEARED, $cleared[0]->reason);

        // Not verified: a no-op (no event).
        $this->manager()->clear($this->user('member@example.com'), 'default');
        self::assertCount(1, array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationClearedEvent));
    }

    public function testAConfirmFromAnOldPageAsksToSignInAgain(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        $this->clock()->modify('+16 minutes');
        $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $this->notifier()->lastCode()]);
        self::assertStringContainsString('Confirm it is you first.', (string) $this->client->getResponse()->getContent());
        self::assertNull($this->user('member@example.com')->getPhoneVerifiedAt());
    }

    public function testAnAccountWithoutAPasswordSignsInAgain(): void
    {
        $user = $this->user('member@example.com');
        $user->setPassword('');
        $this->em()->flush();
        $this->client->loginUser($this->user('member@example.com'));

        $page = $this->client->request('GET', '/account/phone');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('[data-testid="auth-kit-phone-sign-in-again-link"]'));
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-reauth"]'));
    }
}
