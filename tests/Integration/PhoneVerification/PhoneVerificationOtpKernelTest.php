<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\PhoneVerification\Form\PhoneVerificationCodeFormType;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Symfony\Component\HttpFoundation\Request;

/**
 * OTP boxes on the phone verification and SMS step-up codes (2.12.0, `otp_input.phone_verification_code`), and the
 * host's re-authentication route (`phone_verification.reauth_route`).
 */
final class PhoneVerificationOtpKernelTest extends PhoneVerificationKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return PhoneVerificationOtpTestKernel::class;
    }

    public function testTheCodesRenderAsOtpBoxesAndStillVerify(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/phone');
        $page = $this->submitTestForm($page, 'auth-kit-phone-send');
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-phone-confirm"] nowo-otp-input.' . PhoneVerificationCodeFormType::OTP_CONTAINER_CLASS));
        $this->submitTestForm($page, 'auth-kit-phone-confirm', ['phone_verification_code[code]' => $this->notifier()->lastCode()]);
        self::assertNotNull($this->user('member@example.com')->getPhoneVerifiedAt());

        $manager = self::getContainer()->get(QrLoginChallengeManager::class);
        self::assertInstanceOf(QrLoginChallengeManager::class, $manager);
        $created = $manager->create(Request::create('/login/qr/start', 'POST'));
        $page    = $this->client->request('GET', '/login/qr/' . $created['challenge']->getId() . '/approve?t=' . $created['approve_token']);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('form[name="qr_login_approve"] nowo-otp-input.' . PhoneVerificationCodeFormType::OTP_CONTAINER_CLASS));
    }

    public function testAnOldSignInUsesTheHostReauthenticationRoute(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $this->clock()->modify('+16 minutes');
        $page = $this->client->request('GET', '/account/phone');
        self::assertSame('/home?_target_path=/account/phone', $page->filter('[data-testid="auth-kit-phone-reauth-link"]')->attr('href'));
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-reauth"]'));
    }

    public function testAnAccountWithoutAPasswordSignsInAgain(): void
    {
        $user = $this->user('nophone@example.com');
        $user->setPassword('')->setPhone('+34600222333')->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-01'));
        $this->em()->flush();
        $this->client->loginUser($this->user('nophone@example.com'));

        $page = $this->client->request('GET', '/account/phone');
        self::assertResponseIsSuccessful();
        // reauth_route wins over the password form; the account has none to confirm anyway.
        self::assertCount(1, $page->filter('[data-testid="auth-kit-phone-reauth-link"]'));
        $this->client->request('POST', '/account/phone/reauthenticate');
        self::assertResponseStatusCodeSame(404);
    }
}
