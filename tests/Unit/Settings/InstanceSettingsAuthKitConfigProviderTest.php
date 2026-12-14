<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Settings;

use Nowo\AuthKitBundle\Settings\AuthKitConfig;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\AuthKitSettings;
use Nowo\AuthKitBundle\Settings\InstanceSettingsAuthKitConfigProvider;
use Nowo\AuthKitBundle\Settings\InvalidAuthKitConfigException;
use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;

use function array_keys;
use function is_float;
use function is_int;
use function is_string;
use function json_encode;
use function str_repeat;
use function substr;

use const JSON_INVALID_UTF8_SUBSTITUTE;

/**
 * 2.11 (REQ-RUNTIME-004): the `auth_kit` Instance Settings section over the bundle configuration. Stored values are
 * validated (rule 9), env-only settings are never read (rule 6), a changed value applies to the next call of the same
 * provider instance (rule 3, worker mode) and a store failure never breaks a sign-in.
 */
final class InstanceSettingsAuthKitConfigProviderTest extends TestCase
{
    /** @var array<string, bool|float|int|string|null> */
    private array $store = [];

    /** @var list<string> */
    private array $readKeys = [];

    private ?RuntimeException $failure = null;

    /** @var list<array{message: string, context: array<string, mixed>}> */
    private array $logs = [];

    public function testEmptyFieldsKeepTheConfiguration(): void
    {
        $config = $this->provider()->current();

        self::assertEquals($this->configured(), $config);
        self::assertSame([], $this->logs);
    }

    public function testStoredValuesApplyToTheDefaultProfile(): void
    {
        $this->store = [
            'auth_kit.http_client_timeout'            => 2.5,
            'auth_kit.http_client_max_duration'       => 5.0,
            'auth_kit.password_reset_token_ttl'       => 1800,
            'auth_kit.qr_login_challenge_ttl'         => 60,
            'auth_kit.qr_login_poll_interval_ms'      => 2500,
            'auth_kit.invitations_ttl_days'           => 3,
            'auth_kit.invitations_purge_after_days'   => 30,
            'auth_kit.invitations_mail_from'          => ' Acme <noreply@acme.test> ',
            'auth_kit.mfa_issuer'                     => 'Acme',
            'auth_kit.mfa_recovery_codes_low_warning' => 5,
        ];

        foreach ([null, 'default'] as $profile) {
            $config = $this->provider()->current($profile);
            self::assertSame(2.5, $config->httpClientTimeout());
            self::assertSame(5.0, $config->httpClientMaxDuration());
            self::assertSame(1800, $config->passwordResetTokenTtl());
            self::assertSame(60, $config->qrLoginChallengeTtl());
            self::assertSame(2500, $config->qrLoginPollIntervalMs());
            self::assertSame(3, $config->invitationsTtlDays());
            self::assertSame(30, $config->invitationsPurgeAfterDays());
            self::assertSame('Acme <noreply@acme.test>', $config->invitationsMailFrom());
            self::assertSame('Acme', $config->mfaIssuer());
            self::assertSame(5, $config->mfaRecoveryCodesLowWarning());
        }
    }

    public function testAnotherProfileTakesOnlyTheGlobalDeadlines(): void
    {
        $this->store = [
            'auth_kit.http_client_timeout'      => 2.5,
            'auth_kit.password_reset_token_ttl' => 1800,
        ];

        $config = $this->provider()->current('staff');

        self::assertSame(2.5, $config->httpClientTimeout());
        self::assertSame(3600, $config->passwordResetTokenTtl());
        self::assertNotContains('auth_kit.password_reset_token_ttl', $this->readKeys);
    }

    public function testAChangedValueAppliesToTheNextCallWithoutARebuild(): void
    {
        $provider    = $this->provider();
        $this->store = ['auth_kit.password_reset_token_ttl' => 600];
        self::assertSame(600, $provider->current()->passwordResetTokenTtl());

        $this->store = ['auth_kit.password_reset_token_ttl' => 900];
        self::assertSame(900, $provider->current()->passwordResetTokenTtl());

        $this->store = [];
        self::assertSame(3600, $provider->current()->passwordResetTokenTtl());
    }

    public function testEnvOnlySettingsAreNeverRead(): void
    {
        foreach (AuthKitSettings::SETTINGS as $key => $setting) {
            $this->store['auth_kit.' . $key] = 1;
        }

        $this->provider()->current();

        foreach ($this->readKeys as $key) {
            self::assertContains(substr($key, 9), AuthKitSettings::runtimeKeys(), $key . ' is not a runtime setting');
        }
        self::assertNotContains('auth_kit.profiles.*.password_reset.max_code_attempts', $this->readKeys);
    }

    /**
     * @return iterable<string, array{0: string, 1: float|int}>
     */
    public static function outOfRange(): iterable
    {
        yield 'timeout' => [AuthKitSettings::HTTP_CLIENT_TIMEOUT, 61.0];
        yield 'max duration' => [AuthKitSettings::HTTP_CLIENT_MAX_DURATION, 121.0];
        yield 'token ttl above one day' => [AuthKitSettings::PASSWORD_RESET_TOKEN_TTL, 86401];
        yield 'token ttl below one minute' => [AuthKitSettings::PASSWORD_RESET_TOKEN_TTL, 59];
        yield 'qr challenge' => [AuthKitSettings::QR_LOGIN_CHALLENGE_TTL, 181];
        yield 'poll interval' => [AuthKitSettings::QR_LOGIN_POLL_INTERVAL_MS, 10001];
        yield 'invitation validity' => [AuthKitSettings::INVITATIONS_TTL_DAYS, 0];
        yield 'low warning' => [AuthKitSettings::MFA_RECOVERY_CODES_LOW_WARNING, 21];
    }

    #[DataProvider('outOfRange')]
    public function testAStoredNumberOutOfRangeIsIgnoredWithAWarningThatNamesOnlyTheKey(string $field, float|int $value): void
    {
        $this->store = ['auth_kit.' . $field => $value];

        self::assertEquals($this->configured(), $this->provider()->current());
        self::assertCount(1, $this->logs);
        self::assertSame('auth_kit.' . $field, $this->logs[0]['context']['key']);
        self::assertSame(['key', 'min', 'max'], array_keys($this->logs[0]['context']));
    }

    public function testAStoredPurgeAgeOutOfRangeFailsClosed(): void
    {
        $this->store = ['auth_kit.invitations_purge_after_days' => 0];

        $config = $this->provider()->current();

        $this->expectException(InvalidAuthKitConfigException::class);
        $config->invitationsPurgeAfterDays();
    }

    public function testADeadlinePairThatDoesNotFitIsIgnoredAsAPair(): void
    {
        $this->store = ['auth_kit.http_client_timeout' => 30.0];

        $config = $this->provider()->current();

        self::assertSame(10.0, $config->httpClientTimeout());
        self::assertSame(20.0, $config->httpClientMaxDuration());
        self::assertCount(1, $this->logs);
        self::assertSame('auth_kit.http_client_timeout', $this->logs[0]['context']['low']);
    }

    /**
     * @return iterable<string, array{0: string, 1: string|null}>
     */
    public static function senders(): iterable
    {
        yield 'address' => ['noreply@acme.test', 'noreply@acme.test'];
        yield 'name and address' => ['Acme <noreply@acme.test>', 'Acme <noreply@acme.test>'];
        yield 'not an address' => ['Acme', null];
        yield 'bad address in brackets' => ['Acme <nobody>', null];
        yield 'header injection' => ["noreply@acme.test\nBcc: x@evil.test", null];
        yield 'right-to-left override' => ["Acme \u{202E} <noreply@acme.test>", null];
        yield 'zero-width space' => ["Ac\u{200B}me <noreply@acme.test>", null];
        yield 'line separator' => ["noreply@acme.test\u{2028}Bcc: x@evil.test", null];
        yield 'C1 control' => ["Acme\u{0085} <noreply@acme.test>", null];
        yield 'invalid UTF-8' => ["Acme \xC3\x28 <noreply@acme.test>", null];
        yield 'blank' => ['  ', null];
    }

    #[DataProvider('senders')]
    public function testAStoredSenderMustBeAnAddress(string $stored, ?string $expected): void
    {
        $this->store = ['auth_kit.invitations_mail_from' => $stored];

        self::assertSame($expected ?? 'Configured <configured@acme.test>', $this->provider()->current()->invitationsMailFrom());
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function spoofedIssuers(): iterable
    {
        yield 'right-to-left override' => ["Acme\u{202E}"];
        yield 'zero-width space' => ["Ac\u{200B}me"];
        yield 'line separator' => ["Acme\u{2028}"];
        yield 'paragraph separator' => ["Acme\u{2029}"];
        yield 'C1 control' => ["Acme\u{009B}"];
        yield 'invalid UTF-8' => ["Acme\xFF"];
    }

    #[DataProvider('spoofedIssuers')]
    public function testAStoredIssuerWithUnsafeCharactersIsRejectedWithoutLoggingIt(string $stored): void
    {
        $this->store = ['auth_kit.mfa_issuer' => $stored];

        self::assertSame('Configured', $this->provider()->current()->mfaIssuer());
        self::assertSame('auth_kit.mfa_issuer', $this->logs[0]['context']['key']);
        self::assertStringNotContainsString('Acme', json_encode($this->logs, JSON_INVALID_UTF8_SUBSTITUTE) ?: '');
    }

    public function testAStoredIssuerIsLimitedTo64Characters(): void
    {
        $this->store = ['auth_kit.mfa_issuer' => str_repeat('a', 65)];
        self::assertSame('Configured', $this->provider()->current()->mfaIssuer());
        self::assertSame('auth_kit.mfa_issuer', $this->logs[0]['context']['key']);

        $this->store = ['auth_kit.mfa_issuer' => str_repeat('a', 64)];
        self::assertSame(str_repeat('a', 64), $this->provider()->current()->mfaIssuer());
    }

    public function testAStoreFailureKeepsTheConfigurationAndMakesThePurgeFailClosed(): void
    {
        $this->failure = new RuntimeException('connection refused for secret-host');

        $config = $this->provider()->current();

        self::assertSame(3600, $config->passwordResetTokenTtl());
        self::assertCount(1, $this->logs);
        self::assertSame(['exception_class' => RuntimeException::class], $this->logs[0]['context']);
        self::assertStringNotContainsString('secret-host', $this->logs[0]['message']);

        $this->expectException(InvalidAuthKitConfigException::class);
        $config->invitationsPurgeAfterDays();
    }

    public function testAStoreFailureForAnotherProfileKeepsItsPurgeAge(): void
    {
        $this->failure = new RuntimeException('down');

        self::assertSame(90, $this->provider()->current('staff')->invitationsPurgeAfterDays());
    }

    public function testWorksWithoutALogger(): void
    {
        $this->store = ['auth_kit.qr_login_challenge_ttl' => 999, 'auth_kit.mfa_issuer' => "A\x01"];
        $provider    = new InstanceSettingsAuthKitConfigProvider($this->settings(), $this->fallback(), 'default');

        self::assertSame(90, $provider->current()->qrLoginChallengeTtl());
        self::assertSame('Configured', $provider->current()->mfaIssuer());
    }

    private function configured(): AuthKitConfig
    {
        return new AuthKitConfig(invitationsMailFrom: 'Configured <configured@acme.test>', mfaIssuer: 'Configured');
    }

    private function provider(): InstanceSettingsAuthKitConfigProvider
    {
        $logs   = &$this->logs;
        $logger = new class($logs) extends AbstractLogger {
            /**
             * @param list<array{message: string, context: array<string, mixed>}> $logs
             */
            public function __construct(private array &$logs)
            {
            }

            /**
             * @param array<string, mixed> $context
             */
            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->logs[] = ['message' => (string) $message, 'context' => $context];
            }
        };

        return new InstanceSettingsAuthKitConfigProvider($this->settings(), $this->fallback(), 'default', $logger);
    }

    private function fallback(): AuthKitConfigProviderInterface
    {
        $configured = $this->configured();
        $fallback   = $this->createStub(AuthKitConfigProviderInterface::class);
        $fallback->method('current')->willReturn($configured);

        return $fallback;
    }

    private function settings(): InstanceSettingsInterface
    {
        $read = function (string $key): bool|float|int|string|null {
            if ($this->failure instanceof RuntimeException) {
                throw $this->failure;
            }
            $this->readKeys[] = $key;

            return $this->store[$key] ?? null;
        };
        $settings = $this->createStub(InstanceSettingsInterface::class);
        $settings->method('getInt')->willReturnCallback(static function (string $key) use ($read): ?int {
            $value = $read($key);

            return is_int($value) ? $value : null;
        });
        $settings->method('getFloat')->willReturnCallback(static function (string $key) use ($read): ?float {
            $value = $read($key);

            return is_float($value) || is_int($value) ? (float) $value : null;
        });
        $settings->method('getString')->willReturnCallback(static function (string $key) use ($read): ?string {
            $value = $read($key);

            return is_string($value) ? $value : null;
        });

        return $settings;
    }
}
