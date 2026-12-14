<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Settings;

use Nowo\AuthKitBundle\Profile\UnknownProfileException;
use Nowo\AuthKitBundle\Settings\AuthKitConfig;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use Nowo\AuthKitBundle\Tests\Stub\ChildTestUser;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;

/**
 * 2.11 (REQ-RUNTIME-004 rule 2): the default provider answers the bundle configuration (the 2.10 behaviour).
 */
final class ConfiguredAuthKitConfigProviderTest extends TestCase
{
    public function testAnswersTheConfiguredValuesOfTheProfile(): void
    {
        $registry = ProfileRegistryFactory::fromProfiles([
            'default' => ProfileRegistryFactory::defaultProfileConfig(TestUser::class) + [
                'invitations' => ['mode' => 'enabled', 'ttl_days' => 14, 'purge_after_days' => 30, 'mail' => ['from' => 'Acme <noreply@acme.test>']],
                'mfa'         => ['enabled' => true, 'issuer' => 'Acme', 'recovery_codes' => ['count' => 10, 'low_warning' => 4]],
            ],
            'staff' => ProfileRegistryFactory::defaultProfileConfig(ChildTestUser::class),
        ]);
        $provider = new ConfiguredAuthKitConfigProvider($registry, 4.0, 8.0);

        $default = $provider->current();
        self::assertSame(4.0, $default->httpClientTimeout());
        self::assertSame(8.0, $default->httpClientMaxDuration());
        self::assertSame(14, $default->invitationsTtlDays());
        self::assertSame(30, $default->invitationsPurgeAfterDays());
        self::assertSame('Acme <noreply@acme.test>', $default->invitationsMailFrom());
        self::assertSame('Acme', $default->mfaIssuer());
        self::assertSame(4, $default->mfaRecoveryCodesLowWarning());

        $staff = $provider->current('staff');
        self::assertSame(4.0, $staff->httpClientTimeout());
        self::assertSame(7, $staff->invitationsTtlDays());
        self::assertNull($staff->invitationsMailFrom());
        self::assertNull($staff->mfaIssuer());
        self::assertSame(3, $staff->mfaRecoveryCodesLowWarning());
    }

    public function testReadsThePasswordResetAndQrLoginValues(): void
    {
        $registry = ProfileRegistryFactory::single(TestUser::class, [
            'password_reset' => ['token_ttl' => '900'],
            'qr_login'       => ['challenge_ttl' => 120, 'poll_interval_ms' => 3000],
        ]);

        $config = (new ConfiguredAuthKitConfigProvider($registry))->current('default');

        self::assertSame(900, $config->passwordResetTokenTtl());
        self::assertSame(120, $config->qrLoginChallengeTtl());
        self::assertSame(3000, $config->qrLoginPollIntervalMs());
        self::assertSame(AuthKitConfig::DEFAULT_HTTP_CLIENT_TIMEOUT, $config->httpClientTimeout());
    }

    public function testMissingOrNonNumericValuesUseTheBundleDefaults(): void
    {
        $registry = ProfileRegistryFactory::single(TestUser::class, [
            'password_reset' => ['token_ttl' => 'soon'],
            'qr_login'       => ['challenge_ttl' => null],
        ]);

        $config = ConfiguredAuthKitConfigProvider::forProfile($registry->getDefault());

        self::assertSame(3600, $config->passwordResetTokenTtl());
        self::assertSame(90, $config->qrLoginChallengeTtl());
        self::assertSame(90, $config->invitationsPurgeAfterDays());
    }

    public function testAnUnknownProfileIsRefused(): void
    {
        $this->expectException(UnknownProfileException::class);

        (new ConfiguredAuthKitConfigProvider(ProfileRegistryFactory::single(TestUser::class)))->current('missing');
    }

    public function testResolveAsksThePortWithTheProfileNameWhenThereIsOne(): void
    {
        $profile  = ProfileRegistryFactory::single(TestUser::class, [], 'members')->getDefault();
        $answer   = new AuthKitConfig(passwordResetTokenTtl: 120);
        $provider = $this->createMock(AuthKitConfigProviderInterface::class);
        $provider->expects(self::once())->method('current')->with('members')->willReturn($answer);

        self::assertSame($answer, ConfiguredAuthKitConfigProvider::resolve($provider, $profile));
        self::assertSame(3600, ConfiguredAuthKitConfigProvider::resolve(null, $profile)->passwordResetTokenTtl());
    }
}
