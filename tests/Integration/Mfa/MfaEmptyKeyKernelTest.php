<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Nowo\AuthKitBundle\Mfa\Event\MfaRecoveryCodesRegeneratedEvent;
use Nowo\AuthKitBundle\Mfa\MfaCheck;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\MfaOwnerResolver;
use Nowo\AuthKitBundle\Mfa\MfaStore;
use Nowo\AuthKitBundle\Mfa\MfaTrustedDevices;
use Nowo\AuthKitBundle\Mfa\MfaUnavailableException;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Nowo\AuthKitBundle\Tests\Support\SingleManagerRegistry;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;

/**
 * 2.14.3 (audit ZNL-I4): `mfa.hash_secret` from an env var that resolves to "". The HMAC of recovery codes and
 * trusted-device tokens would be computable, so enrolment and new codes are refused, a recovery code is not accepted
 * and no browser is trusted; the authenticator code keeps working (no MFA bypass).
 */
final class MfaEmptyKeyKernelTest extends MfaKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return MfaEmptyKeyTestKernel::class;
    }

    public function testRecoveryCodesAndTrustedDevicesAreRefused(): void
    {
        $profile = $this->manager()->profileNamed('default');
        self::assertNull($this->manager()->hashSecret($profile));
        $secret = $this->manager()->newSecret();
        try {
            $this->manager()->enable($this->user('member@example.com'), $secret, $this->code($secret));
            self::fail('Enrolment is refused.');
        } catch (MfaUnavailableException $e) {
            self::assertSame('MFA cannot be set up now: mfa.hash_secret is empty.', $e->getMessage());
        }
        self::assertFalse($this->manager()->isEnabled($this->user('member@example.com')));

        // Enrolled while the key was set (another manager on the same database).
        $codes = $this->keyed()->enable($this->user('member@example.com'), $secret, $this->code($secret));
        self::assertIsArray($codes);
        $this->nextStep();
        $member = $this->user('member@example.com');
        self::assertSame(MfaCheck::Invalid, $this->manager()->check($member, $codes[0], null), 'No recovery code is accepted.');
        self::assertSame(MfaCheck::Totp, $this->manager()->check($member, $this->code($secret), null), 'The authenticator code still is.');
        $devices = self::getContainer()->get(MfaTrustedDevices::class);
        self::assertInstanceOf(MfaTrustedDevices::class, $devices);
        self::assertNull($devices->trust(new Request(), $member));
        self::assertFalse($devices->isTrusted(new Request(), $member));
        $this->expectException(MfaUnavailableException::class);
        $this->manager()->regenerateRecoveryCodes($member);
    }

    public function testTheAccountPageRefusesNewRecoveryCodes(): void
    {
        $secret = $this->manager()->newSecret();
        self::assertIsArray($this->keyed()->enable($this->user('member@example.com'), $secret, $this->code($secret)));
        $this->nextStep();
        $this->signIn('member@example.com', 'member-password-123');
        self::assertResponseRedirects('/login/mfa');
        $this->challenge(['code' => $this->code($secret)]);
        self::assertResponseRedirects();
        $this->nextStep();

        $crawler = $this->client->request('GET', '/account/security/mfa');
        $this->client->submit($crawler->filter('form[name="mfa_recovery_codes"]')->form(['mfa_recovery_codes[code]' => $this->code($secret)]));
        self::assertResponseRedirects('/account/security/mfa', 303);
        self::assertSame([], $this->eventsOf(MfaRecoveryCodesRegeneratedEvent::class));
    }

    private function keyed(): MfaManager
    {
        return new MfaManager(
            ProfileRegistryFactory::single(KernelUser::class, ['mfa' => ['enabled' => true, 'issuer' => 'Acme', 'hash_secret' => 'mfa-test-key']]),
            new MfaStore(new SingleManagerRegistry($this->em())),
            new MfaOwnerResolver(),
            $this->clock(),
            new AuthKitAttemptLimiter(new ArrayAdapter()),
        );
    }
}
