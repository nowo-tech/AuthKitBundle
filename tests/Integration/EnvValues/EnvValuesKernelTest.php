<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\EnvValues;

use LogicException;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\MultiAccount\AccountVault;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

use function dirname;

/**
 * 2.14.3: the container builds (debug and non-debug) with an env value without a default on every key whose format
 * check moved from the configuration tree to `load()`: `mfa.hash_secret` and `required_roles` entries,
 * `multi_account.hash_secret`, `phone_verification.hash_secret`, `invitations.roles` entries and `registration_role`,
 * the three `password_reset` property names, `http_client.timeout` / `max_duration` and an `oidc.allowed_algorithms`
 * entry. Each one failed the build before. The values resolve at run time; an empty key (audit ZNL-I4) refuses what it
 * signs.
 */
final class EnvValuesKernelTest extends TestCase
{
    protected function tearDown(): void
    {
        foreach (EnvValuesTestKernel::ENV as $name => $value) {
            unset($_SERVER[$name]);
        }
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function modes(): iterable
    {
        yield 'debug' => [true];
        yield 'non-debug' => [false];
    }

    #[DataProvider('modes')]
    public function testEnvValuesBuildAndResolveAtRunTime(bool $debug): void
    {
        $this->env([]);
        $kernel = $this->booted(new EnvValuesTestKernel('test', $debug));
        try {
            $container = $this->container($kernel);
            $profile   = $this->profile($container);
            self::assertSame('mfa-env-key', $profile->mfa['hash_secret']);
            self::assertSame(['ROLE_ADMIN', 'ROLE_SUPPORT'], $profile->mfa['required_roles']);
            self::assertSame('vault-env-key', $profile->multiAccount['hash_secret']);
            self::assertSame('phone-env-key', $profile->phoneVerification['hash_secret']);
            self::assertSame(['ROLE_EDITOR'], $profile->invitations['roles']);
            self::assertSame('ROLE_MEMBER', $profile->invitations['registration_role']);
            self::assertSame(['passwordResetToken', 'passwordResetExpiresAt', 'password'], [$profile->passwordReset['token_field'], $profile->passwordReset['token_expires_field'], $profile->passwordReset['password_field']]);
            self::assertSame(['RS256', 'ES256'], $container->getParameter('nowo_auth_kit.oidc.allowed_algorithms'));
            $settings = $container->get(ConfiguredAuthKitConfigProvider::class);
            self::assertInstanceOf(ConfiguredAuthKitConfigProvider::class, $settings);
            self::assertSame([4.5, 12.0], [$settings->current()->httpClientTimeout(), $settings->current()->httpClientMaxDuration()]);
            self::assertTrue($profile->multiAccountEnabled());
            self::assertSame('mfa-env-key', $this->mfa($container)->hashSecret($profile));
            self::assertInstanceOf(ProfileSettings::class, $this->vault($container)->profile('default'));
        } finally {
            $kernel->shutdown();
        }
    }

    public function testEmptyEnvKeysRefuseWhatTheySign(): void
    {
        $this->env(['AUTH_KIT_TEST_MFA_KEY' => '', 'AUTH_KIT_TEST_VAULT_KEY' => '', 'AUTH_KIT_TEST_PHONE_KEY' => '']);
        $kernel = $this->booted(new EnvValuesTestKernel('test', false));
        try {
            $container = $this->container($kernel);
            $profile   = $this->profile($container);
            // ZNL-I4: no recovery codes nor trusted devices; the account switcher is off; no phone code.
            self::assertNull($this->mfa($container)->hashSecret($profile));
            self::assertFalse($profile->multiAccountEnabled());
            self::assertNull($this->vault($container)->profile('default'));
            $phone = $container->get(PhoneVerificationManager::class);
            self::assertInstanceOf(PhoneVerificationManager::class, $phone);
            $this->expectException(LogicException::class);
            $phone->secret($profile);
        } finally {
            $kernel->shutdown();
        }
    }

    /**
     * @param array<string, string> $overrides
     */
    private function env(array $overrides): void
    {
        foreach ($overrides + EnvValuesTestKernel::ENV as $name => $value) {
            $_SERVER[$name] = $value;
        }
    }

    private function booted(KernelInterface $kernel): KernelInterface
    {
        (new Filesystem())->remove(dirname($kernel->getCacheDir()));
        $kernel->boot();

        return $kernel;
    }

    private function container(KernelInterface $kernel): ContainerInterface
    {
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);

        return $container;
    }

    private function profile(ContainerInterface $container): ProfileSettings
    {
        $profiles = $container->get(ProfileRegistry::class);
        self::assertInstanceOf(ProfileRegistry::class, $profiles);

        return $profiles->getByName('default');
    }

    private function mfa(ContainerInterface $container): MfaManager
    {
        $mfa = $container->get(MfaManager::class);
        self::assertInstanceOf(MfaManager::class, $mfa);

        return $mfa;
    }

    private function vault(ContainerInterface $container): AccountVault
    {
        $vault = $container->get(AccountVault::class);
        self::assertInstanceOf(AccountVault::class, $vault);

        return $vault;
    }
}
