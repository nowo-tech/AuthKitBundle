<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Settings;

use Nowo\AuthKitBundle\Settings\AuthKitConfig;
use Nowo\AuthKitBundle\Settings\InvalidAuthKitConfigException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

use const INF;
use const NAN;

/**
 * 2.11 (REQ-RUNTIME-004 rule 9): the value object validates and clamps every value a provider gives.
 */
final class AuthKitConfigTest extends TestCase
{
    public function testDefaultsMatchTheBundleConfiguration(): void
    {
        $config = new AuthKitConfig();

        self::assertSame(10.0, $config->httpClientTimeout());
        self::assertSame(20.0, $config->httpClientMaxDuration());
        self::assertSame(3600, $config->passwordResetTokenTtl());
        self::assertSame(90, $config->qrLoginChallengeTtl());
        self::assertSame(1500, $config->qrLoginPollIntervalMs());
        self::assertSame(7, $config->invitationsTtlDays());
        self::assertSame(90, $config->invitationsPurgeAfterDays());
        self::assertNull($config->invitationsMailFrom());
        self::assertNull($config->mfaIssuer());
        self::assertSame(3, $config->mfaRecoveryCodesLowWarning());
    }

    public function testNumbersAreClampedToTheirBounds(): void
    {
        $low = new AuthKitConfig(0.0, 0.0, 1, 1, 1, 0, 1, null, null, -5);
        self::assertSame(0.1, $low->httpClientTimeout());
        self::assertSame(0.1, $low->httpClientMaxDuration());
        self::assertSame(60, $low->passwordResetTokenTtl());
        self::assertSame(30, $low->qrLoginChallengeTtl());
        self::assertSame(500, $low->qrLoginPollIntervalMs());
        self::assertSame(1, $low->invitationsTtlDays());
        self::assertSame(0, $low->mfaRecoveryCodesLowWarning());

        $high = new AuthKitConfig(9999.0, 9999.0, 999_999_999, 999, 99_999_999, 365, 90, null, null, 50);
        self::assertSame(3600.0, $high->httpClientTimeout());
        self::assertSame(3600.0, $high->httpClientMaxDuration());
        self::assertSame(AuthKitConfig::MAX_PASSWORD_RESET_TOKEN_TTL, $high->passwordResetTokenTtl());
        self::assertSame(180, $high->qrLoginChallengeTtl());
        self::assertSame(AuthKitConfig::MAX_QR_LOGIN_POLL_INTERVAL_MS, $high->qrLoginPollIntervalMs());
        self::assertSame(90, $high->invitationsTtlDays());
        self::assertSame(20, $high->mfaRecoveryCodesLowWarning());
    }

    public function testMaxDurationIsNeverBelowTheTimeout(): void
    {
        $config = new AuthKitConfig(15.0, 5.0);

        self::assertSame(15.0, $config->httpClientTimeout());
        self::assertSame(15.0, $config->httpClientMaxDuration());
    }

    public function testNonFiniteDeadlinesFallBackToTheDefaults(): void
    {
        $config = new AuthKitConfig(NAN, INF);

        self::assertSame(10.0, $config->httpClientTimeout());
        self::assertSame(20.0, $config->httpClientMaxDuration());
    }

    /**
     * @return iterable<string, array{0: string|null, 1: string|null}>
     */
    public static function texts(): iterable
    {
        yield 'null' => [null, null];
        yield 'blank' => ['   ', null];
        yield 'trimmed' => ['  Acme <noreply@acme.test> ', 'Acme <noreply@acme.test>'];
        yield 'header injection' => ["a@acme.test\r\nBcc: x@evil.test", null];
        yield 'tab' => ["Acme\tCorp", null];
        yield 'right-to-left override' => ["Acme \u{202E}tset.emca@yrlpeon", null];
        yield 'zero-width space' => ["Ac\u{200B}me", null];
        yield 'line separator' => ["Acme\u{2028}Bcc: x@evil.test", null];
        yield 'paragraph separator' => ["Acme\u{2029}Corp", null];
        yield 'C1 control' => ["Acme\u{0085}Corp", null];
        yield 'invalid UTF-8' => ["Acme \xC3\x28", null];
        yield 'accented name' => ['José <noreply@acme.test>', 'José <noreply@acme.test>'];
        yield 'too long' => [str_repeat('a', AuthKitConfig::MAX_TEXT_LENGTH + 1), null];
    }

    #[DataProvider('texts')]
    public function testTextValuesRefuseControlCharactersAndOverLongValues(?string $value, ?string $expected): void
    {
        $config = new AuthKitConfig(invitationsMailFrom: $value, mfaIssuer: $value);

        self::assertSame($expected, $config->invitationsMailFrom());
        self::assertSame($expected, $config->mfaIssuer());
    }

    public function testWithReplacesOnlyTheGivenValues(): void
    {
        $config = (new AuthKitConfig(invitationsMailFrom: 'a@acme.test', mfaIssuer: 'Acme'))->with(
            httpClientTimeout: 2.0,
            httpClientMaxDuration: 4.0,
            passwordResetTokenTtl: 600,
            qrLoginChallengeTtl: 60,
            qrLoginPollIntervalMs: 2000,
            invitationsTtlDays: 14,
            invitationsPurgeAfterDays: 30,
            mfaRecoveryCodesLowWarning: 5,
        );

        self::assertSame(2.0, $config->httpClientTimeout());
        self::assertSame(4.0, $config->httpClientMaxDuration());
        self::assertSame(600, $config->passwordResetTokenTtl());
        self::assertSame(60, $config->qrLoginChallengeTtl());
        self::assertSame(2000, $config->qrLoginPollIntervalMs());
        self::assertSame(14, $config->invitationsTtlDays());
        self::assertSame(30, $config->invitationsPurgeAfterDays());
        self::assertSame('a@acme.test', $config->invitationsMailFrom());
        self::assertSame('Acme', $config->mfaIssuer());
        self::assertSame(5, $config->mfaRecoveryCodesLowWarning());

        $other = $config->with(invitationsMailFrom: 'b@acme.test', mfaIssuer: 'Other');
        self::assertSame('b@acme.test', $other->invitationsMailFrom());
        self::assertSame('Other', $other->mfaIssuer());
        self::assertSame(600, $other->passwordResetTokenTtl());
    }

    /**
     * @return iterable<string, array{0: int|null}>
     */
    public static function invalidPurgeAges(): iterable
    {
        yield 'unavailable' => [null];
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'above ten years' => [3651];
    }

    #[DataProvider('invalidPurgeAges')]
    public function testAnInvalidPurgeAgeFailsClosed(?int $days): void
    {
        $config = new AuthKitConfig(invitationsPurgeAfterDays: $days);

        $this->expectException(InvalidAuthKitConfigException::class);
        $this->expectExceptionMessage('invitations.purge_after_days');

        $config->invitationsPurgeAfterDays();
    }

    public function testPurgeAgeBoundsAreAccepted(): void
    {
        self::assertSame(1, (new AuthKitConfig(invitationsPurgeAfterDays: 1))->invitationsPurgeAfterDays());
        self::assertSame(3650, (new AuthKitConfig(invitationsPurgeAfterDays: 3650))->invitationsPurgeAfterDays());
    }

    public function testWithPurgeUnavailableKeepsEveryOtherValue(): void
    {
        $config = (new AuthKitConfig(3.0, 6.0, 120, 45, 900, 3, 30, 'a@acme.test', 'Acme', 2))->withPurgeUnavailable();

        self::assertSame(3.0, $config->httpClientTimeout());
        self::assertSame(6.0, $config->httpClientMaxDuration());
        self::assertSame(120, $config->passwordResetTokenTtl());
        self::assertSame(45, $config->qrLoginChallengeTtl());
        self::assertSame(900, $config->qrLoginPollIntervalMs());
        self::assertSame(3, $config->invitationsTtlDays());
        self::assertSame('a@acme.test', $config->invitationsMailFrom());
        self::assertSame('Acme', $config->mfaIssuer());
        self::assertSame(2, $config->mfaRecoveryCodesLowWarning());

        $this->expectException(InvalidAuthKitConfigException::class);
        $config->invitationsPurgeAfterDays();
    }
}
