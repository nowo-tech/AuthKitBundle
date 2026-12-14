<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The `auth_kit` Instance Settings section (2.11, REQ-RUNTIME-004): the runtime settings of {@see AuthKitSettings}
 * that may come from the database. Registered only with `runtime_settings.source: instance_settings`. Every field left
 * empty falls back to the bundle configuration ({@see InstanceSettingsAuthKitConfigProvider}); the profile settings
 * apply to the default profile. Security controls are not in this section: they stay in the bundle configuration.
 */
final class AuthKitSettingsSection extends AbstractSettingsSection
{
    /**
     * `auth_kit`.
     */
    public function getName(): string
    {
        return AuthKitSettings::SECTION;
    }

    /**
     * Section title key.
     */
    public function getLabel(): string
    {
        return 'settings.label';
    }

    /**
     * `NowoAuthKitBundle`.
     */
    public function getTranslationDomain(): string
    {
        return NowoAuthKitBundle::TRANSLATION_DOMAIN;
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'settings.intro';
    }

    /**
     * `tabler:lock`.
     */
    public function getIcon(): string
    {
        return 'tabler:lock';
    }

    /**
     * Fields in form order; numeric ranges match {@see InstanceSettingsAuthKitConfigProvider::STORED_RANGES}.
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        $ranges = InstanceSettingsAuthKitConfigProvider::STORED_RANGES;

        yield SettingField::float(AuthKitSettings::HTTP_CLIENT_TIMEOUT, null, 'settings.http_client_timeout', 'settings.http_client_help', constraints: [$this->range($ranges, AuthKitSettings::HTTP_CLIENT_TIMEOUT)]);
        yield SettingField::float(AuthKitSettings::HTTP_CLIENT_MAX_DURATION, null, 'settings.http_client_max_duration', 'settings.http_client_help', constraints: [$this->range($ranges, AuthKitSettings::HTTP_CLIENT_MAX_DURATION)]);
        yield SettingField::int(AuthKitSettings::PASSWORD_RESET_TOKEN_TTL, null, 'settings.password_reset_token_ttl', constraints: [$this->range($ranges, AuthKitSettings::PASSWORD_RESET_TOKEN_TTL)]);
        yield SettingField::int(AuthKitSettings::QR_LOGIN_CHALLENGE_TTL, null, 'settings.qr_login_challenge_ttl', constraints: [$this->range($ranges, AuthKitSettings::QR_LOGIN_CHALLENGE_TTL)]);
        yield SettingField::int(AuthKitSettings::QR_LOGIN_POLL_INTERVAL_MS, null, 'settings.qr_login_poll_interval_ms', constraints: [$this->range($ranges, AuthKitSettings::QR_LOGIN_POLL_INTERVAL_MS)]);
        yield SettingField::int(AuthKitSettings::INVITATIONS_TTL_DAYS, null, 'settings.invitations_ttl_days', constraints: [$this->range($ranges, AuthKitSettings::INVITATIONS_TTL_DAYS)]);
        yield SettingField::int(AuthKitSettings::INVITATIONS_PURGE_AFTER_DAYS, null, 'settings.invitations_purge_after_days', 'settings.invitations_purge_after_days_help', constraints: [new Range(min: AuthKitConfig::MIN_INVITATIONS_PURGE_AFTER_DAYS, max: AuthKitConfig::MAX_INVITATIONS_PURGE_AFTER_DAYS)]);
        yield SettingField::string(AuthKitSettings::INVITATIONS_MAIL_FROM, null, 'settings.invitations_mail_from', 'settings.invitations_mail_from_help', constraints: [new Length(max: AuthKitConfig::MAX_TEXT_LENGTH)]);
        yield SettingField::string(AuthKitSettings::MFA_ISSUER, null, 'settings.mfa_issuer', constraints: [new Length(max: InstanceSettingsAuthKitConfigProvider::MAX_ISSUER_LENGTH)]);
        yield SettingField::int(AuthKitSettings::MFA_RECOVERY_CODES_LOW_WARNING, null, 'settings.mfa_recovery_codes_low_warning', constraints: [$this->range($ranges, AuthKitSettings::MFA_RECOVERY_CODES_LOW_WARNING)]);
    }

    /**
     * @param array<string, array{0: float|int, 1: float|int}> $ranges
     */
    private function range(array $ranges, string $field): Range
    {
        return new Range(min: $ranges[$field][0], max: $ranges[$field][1]);
    }
}
