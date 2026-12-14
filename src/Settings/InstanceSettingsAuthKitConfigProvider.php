<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

use function filter_var;
use function preg_match;
use function strlen;
use function trim;

use const FILTER_VALIDATE_EMAIL;

/**
 * {@see AuthKitConfigProviderInterface} over the `auth_kit` Instance Settings section ({@see AuthKitSettingsSection});
 * every field left empty falls back to the bundle configuration ({@see ConfiguredAuthKitConfigProvider}). Selected
 * with `runtime_settings.source: instance_settings` (2.11, REQ-RUNTIME-004).
 *
 * - The profile settings of the section apply to the default profile (`default_profile`); the other profiles keep
 *   their configuration (a host that needs per-profile values aliases the port to its own provider). The HTTP
 *   deadlines are global and apply to every profile.
 * - Only the runtime settings of {@see AuthKitSettings::runtimeKeys()} are read; an env-only setting stored under the
 *   section is never looked at.
 * - A stored number outside its stored range ({@see self::STORED_RANGES}, never wider than the configuration) is
 *   ignored (the configured value applies) and a warning names the key, never the value. The purge age is the
 *   exception: it deletes data, so an out-of-range stored value is kept as invalid and the purge fails closed.
 * - A stored timeout / max duration pair whose total limit is below the idle timeout is ignored as a pair.
 * - A stored sender must be an e-mail address (`address` or `Name <address>`); a stored issuer at most 64 characters;
 *   invalid UTF-8 and control, format (bidi, zero-width) and separator characters are refused. Anything else is
 *   ignored with a warning.
 * - A store that cannot be read never breaks a sign-in: the bundle configuration applies, the purge age is marked
 *   unavailable (the purge deletes nothing rather than fall back to another window), and a warning with the exception
 *   class only is logged.
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next use, in FPM and in worker mode.
 */
final readonly class InstanceSettingsAuthKitConfigProvider implements AuthKitConfigProviderInterface
{
    /**
     * Accepted range of each stored number (tighter than the configuration where the configuration is open-ended:
     * a database value cannot stretch a reset credential past one day, nor an outbound call past two minutes).
     *
     * @var array<string, array{0: float|int, 1: float|int}>
     */
    public const STORED_RANGES = [
        AuthKitSettings::HTTP_CLIENT_TIMEOUT            => [0.1, 60.0],
        AuthKitSettings::HTTP_CLIENT_MAX_DURATION       => [0.1, 120.0],
        AuthKitSettings::PASSWORD_RESET_TOKEN_TTL       => [AuthKitConfig::MIN_PASSWORD_RESET_TOKEN_TTL, 86400],
        AuthKitSettings::QR_LOGIN_CHALLENGE_TTL         => [AuthKitConfig::MIN_QR_LOGIN_CHALLENGE_TTL, AuthKitConfig::MAX_QR_LOGIN_CHALLENGE_TTL],
        AuthKitSettings::QR_LOGIN_POLL_INTERVAL_MS      => [AuthKitConfig::MIN_QR_LOGIN_POLL_INTERVAL_MS, 10000],
        AuthKitSettings::INVITATIONS_TTL_DAYS           => [AuthKitConfig::MIN_INVITATIONS_TTL_DAYS, AuthKitConfig::MAX_INVITATIONS_TTL_DAYS],
        AuthKitSettings::MFA_RECOVERY_CODES_LOW_WARNING => [0, AuthKitConfig::MAX_MFA_RECOVERY_CODES_LOW_WARNING],
    ];

    /** Longest stored MFA issuer. */
    public const MAX_ISSUER_LENGTH = 64;

    /**
     * @param string $defaultProfile `default_profile`: the profile the section serves
     */
    public function __construct(
        private InstanceSettingsInterface $settings,
        private AuthKitConfigProviderInterface $fallback,
        private string $defaultProfile,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the bundle configuration.
     */
    public function current(?string $profile = null): AuthKitConfig
    {
        $fallback = $this->fallback->current($profile);
        $default  = $profile === null || $profile === $this->defaultProfile;

        try {
            [$timeout, $maxDuration] = $this->deadlines($fallback);
            $config                  = $fallback->with(httpClientTimeout: $timeout, httpClientMaxDuration: $maxDuration);
            if (!$default) {
                return $config;
            }

            return $config->with(
                passwordResetTokenTtl: $this->int(AuthKitSettings::PASSWORD_RESET_TOKEN_TTL),
                qrLoginChallengeTtl: $this->int(AuthKitSettings::QR_LOGIN_CHALLENGE_TTL),
                qrLoginPollIntervalMs: $this->int(AuthKitSettings::QR_LOGIN_POLL_INTERVAL_MS),
                invitationsTtlDays: $this->int(AuthKitSettings::INVITATIONS_TTL_DAYS),
                // Deletes data: kept as stored, out of range included, so the purge fails closed on a bad value.
                invitationsPurgeAfterDays: $this->settings->getInt($this->key(AuthKitSettings::INVITATIONS_PURGE_AFTER_DAYS)),
                invitationsMailFrom: $this->sender(),
                mfaIssuer: $this->issuer(),
                mfaRecoveryCodesLowWarning: $this->int(AuthKitSettings::MFA_RECOVERY_CODES_LOW_WARNING),
            );
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value.
            $this->logger?->warning('AuthKit settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => $e::class]);

            return $default ? $fallback->withPurgeUnavailable() : $fallback;
        }
    }

    private function key(string $field): string
    {
        return AuthKitSettings::SECTION . '.' . $field;
    }

    private function int(string $field): ?int
    {
        $value = $this->settings->getInt($this->key($field));
        if ($value === null) {
            return null;
        }
        [$min, $max] = self::STORED_RANGES[$field];
        if ($value < $min || $value > $max) {
            $this->outOfRange($field);

            return null;
        }

        return $value;
    }

    private function float(string $field): ?float
    {
        $value = $this->settings->getFloat($this->key($field));
        if ($value === null) {
            return null;
        }
        [$min, $max] = self::STORED_RANGES[$field];
        if ($value < $min || $value > $max) {
            $this->outOfRange($field);

            return null;
        }

        return $value;
    }

    /**
     * The stored deadlines in range; a pair whose total limit ends up below the idle timeout is dropped.
     *
     * @return array{0: float|null, 1: float|null}
     */
    private function deadlines(AuthKitConfig $fallback): array
    {
        $timeout     = $this->float(AuthKitSettings::HTTP_CLIENT_TIMEOUT);
        $maxDuration = $this->float(AuthKitSettings::HTTP_CLIENT_MAX_DURATION);
        if (($maxDuration ?? $fallback->httpClientMaxDuration()) < ($timeout ?? $fallback->httpClientTimeout())) {
            $this->logger?->warning('AuthKit: the stored {low} and {high} do not fit together and are ignored; using the configured values.', ['low' => $this->key(AuthKitSettings::HTTP_CLIENT_TIMEOUT), 'high' => $this->key(AuthKitSettings::HTTP_CLIENT_MAX_DURATION)]);

            return [null, null];
        }

        return [$timeout, $maxDuration];
    }

    private function sender(): ?string
    {
        $value = $this->text(AuthKitSettings::INVITATIONS_MAIL_FROM);
        if ($value === null) {
            return null;
        }
        $address = preg_match('/^[^<>]*<([^<>]+)>$/', $value, $matches) === 1 ? trim($matches[1]) : $value;
        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            $this->rejected(AuthKitSettings::INVITATIONS_MAIL_FROM);

            return null;
        }

        return $value;
    }

    private function issuer(): ?string
    {
        $value = $this->text(AuthKitSettings::MFA_ISSUER);
        if ($value !== null && strlen($value) > self::MAX_ISSUER_LENGTH) {
            $this->rejected(AuthKitSettings::MFA_ISSUER);

            return null;
        }

        return $value;
    }

    /**
     * A stored text, trimmed; null when empty, or when it is not plain text ({@see AuthKitConfig::isPlainText()}, warned).
     */
    private function text(string $field): ?string
    {
        $value = $this->settings->getString($this->key($field));
        $value = $value === null ? '' : trim($value);
        if ($value === '') {
            return null;
        }
        if (!AuthKitConfig::isPlainText($value)) {
            $this->rejected($field);

            return null;
        }

        return $value;
    }

    private function outOfRange(string $field): void
    {
        [$min, $max] = self::STORED_RANGES[$field];
        $this->logger?->warning('AuthKit: the stored {key} is outside {min}..{max} and is ignored; using the configured value.', ['key' => $this->key($field), 'min' => $min, 'max' => $max]);
    }

    private function rejected(string $field): void
    {
        $this->logger?->warning('AuthKit: the stored {key} is not an accepted value and is ignored; using the configured value.', ['key' => $this->key($field)]);
    }
}
