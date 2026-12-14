<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Settings;

use Nowo\AuthKitBundle\Settings\AuthKitSettings;
use Nowo\AuthKitBundle\Settings\AuthKitSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

use function array_map;
use function file_get_contents;
use function is_array;
use function iterator_to_array;
use function preg_match_all;
use function str_contains;
use function str_ends_with;
use function str_starts_with;
use function strpos;
use function strstr;
use function substr;

/**
 * 2.11 (REQ-RUNTIME-004 rules 5 and 6): the declared settings, the docs table and the Instance Settings section agree,
 * and every security control, signing key and wiring switch is env-only.
 */
final class AuthKitSettingsTest extends TestCase
{
    public function testRuntimeKeysAreTheOperationalSettingsOnly(): void
    {
        self::assertSame([
            AuthKitSettings::HTTP_CLIENT_TIMEOUT,
            AuthKitSettings::HTTP_CLIENT_MAX_DURATION,
            AuthKitSettings::PASSWORD_RESET_TOKEN_TTL,
            AuthKitSettings::QR_LOGIN_CHALLENGE_TTL,
            AuthKitSettings::QR_LOGIN_POLL_INTERVAL_MS,
            AuthKitSettings::INVITATIONS_TTL_DAYS,
            AuthKitSettings::INVITATIONS_PURGE_AFTER_DAYS,
            AuthKitSettings::INVITATIONS_MAIL_FROM,
            AuthKitSettings::MFA_ISSUER,
            AuthKitSettings::MFA_RECOVERY_CODES_LOW_WARNING,
        ], AuthKitSettings::runtimeKeys());
        self::assertSame(AuthKitSettings::SETTINGS, AuthKitSettings::settings());
    }

    public function testSecurityControlsSigningKeysAndWiringAreEnvOnly(): void
    {
        foreach (AuthKitSettings::SETTINGS as $key => $setting) {
            $config = $setting['config'];
            if (str_contains($config, 'rate_') || str_contains($config, 'attempts') || str_ends_with($config, '.mode')
                || str_ends_with($config, '.enabled') || str_contains($config, 'hash_secret') || str_starts_with($config, 'oidc.')
                || str_starts_with($config, 'profiles.*.magic_login.') || str_starts_with($config, 'profiles.*.webauthn.')
                || str_starts_with($config, 'profiles.*.saml.') || $config === 'absolute_url.base_uri') {
                self::assertTrue($setting['env_only'], $key . ' must be env-only');
            }
            if ($setting['secret']) {
                self::assertTrue($setting['env_only'], $key . ': the secrets of this bundle are signing keys of the system');
            }
        }
    }

    public function testEveryDeclaredSettingIsInTheConfigurationTable(): void
    {
        $doc = (string) file_get_contents(__DIR__ . '/../../../docs/CONFIGURATION.md');
        $doc = (string) strstr((string) strstr($doc, '## Runtime settings (runtime_settings)'), '## Templates', true);

        foreach (AuthKitSettings::SETTINGS as $key => $setting) {
            $cell = $setting['env_only'] ? '| `' . $setting['config'] . '` |' : '| `auth_kit.' . $key . '` (`' . $setting['config'] . '`) |';
            self::assertStringContainsString($cell, $doc, $key);
            // ZJN-3: a pipe inside a cell is escaped, so every row keeps its six columns (env_only renders right).
            $line = (string) strstr(substr($doc, (int) strpos($doc, $cell)), "\n", true);
            self::assertSame(7, preg_match_all('/(?<!\\\\)\|/', $line), $key . ': ' . $line);
        }
    }

    public function testTheSectionHoldsExactlyTheRuntimeSettings(): void
    {
        $section = new AuthKitSettingsSection();

        self::assertSame('auth_kit', $section->getName());
        self::assertSame('NowoAuthKitBundle', $section->getTranslationDomain());
        self::assertSame('settings.label', $section->getLabel());
        self::assertSame('settings.intro', $section->getIntro());
        self::assertSame('tabler:lock', $section->getIcon());

        $fields = iterator_to_array($section->getFields(), false);
        self::assertSame(AuthKitSettings::runtimeKeys(), array_map(static fn (SettingField $field): string => $field->name, $fields));
    }

    public function testEverySectionLabelIsTranslatedInEveryLocale(): void
    {
        $fields = iterator_to_array((new AuthKitSettingsSection())->getFields(), false);
        foreach (['de', 'en', 'es', 'fr', 'it', 'nl', 'pt'] as $locale) {
            $messages = Yaml::parseFile(__DIR__ . '/../../../src/Resources/translations/NowoAuthKitBundle.' . $locale . '.yaml');
            self::assertIsArray($messages);
            $settings = is_array($messages['settings'] ?? null) ? $messages['settings'] : [];
            foreach (['label', 'intro', 'http_client_help', 'invitations_purge_after_days_help', 'invitations_mail_from_help'] as $key) {
                self::assertArrayHasKey($key, $settings, $locale . ': settings.' . $key);
            }
            foreach ($fields as $field) {
                self::assertArrayHasKey($field->name, $settings, $locale . ': settings.' . $field->name);
            }
        }
    }
}
