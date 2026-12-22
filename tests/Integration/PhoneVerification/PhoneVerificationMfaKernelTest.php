<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Mfa\MfaOwner;
use Nowo\AuthKitBundle\Mfa\MfaStore;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;

/**
 * Audit ZKN-L-4 (2.12.0): the verification page never counts a password alone as a recent sign-in for an account with
 * a second factor; it signs in again (password and second factor). Accounts without one keep the password form.
 */
final class PhoneVerificationMfaKernelTest extends PhoneVerificationKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return PhoneVerificationMfaTestKernel::class;
    }

    public function testAnAccountWithASecondFactorSignsInAgain(): void
    {
        $store = self::getContainer()->get(MfaStore::class);
        self::assertInstanceOf(MfaStore::class, $store);
        $now        = new DateTimeImmutable('2026-12-15 09:00:00');
        $credential = $store->credentialOrNew('default', new MfaOwner(KernelUser::class, 'member@example.com'), $now);
        $credential->enable('JBSWY3DPEHPK3PXP', 1, $now);
        $store->save($credential);
        // A session without a recent sign-in (no SIGNED_IN_AT).
        $this->client->loginUser($this->user('member@example.com'));

        $page = $this->client->request('GET', '/account/phone');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('[data-testid="auth-kit-phone-sign-in-again-link"]'));
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-phone-reauth"]'));
        // 2.15.0: the link opens the sign-in form, although the session is fully signed in.
        $login = $this->client->click($page->filter('[data-testid="auth-kit-phone-sign-in-again-link"]')->link());
        self::assertResponseIsSuccessful();
        self::assertCount(1, $login->filter('input[name="login_form[_password]"]'));

        $this->client->request('POST', '/account/phone/reauthenticate', ['phone_verification_reauth' => ['password' => 'member-password-123']]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testAnAccountWithoutASecondFactorConfirmsItsPassword(): void
    {
        $this->client->loginUser($this->user('member@example.com'));

        $page = $this->client->request('GET', '/account/phone');
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-phone-reauth"]'));
    }
}
