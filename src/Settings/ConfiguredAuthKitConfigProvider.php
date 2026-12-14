<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;

use function is_array;
use function is_numeric;
use function is_string;

/**
 * {@see AuthKitConfigProviderInterface} that reads only the bundle configuration (and the env variables the host put
 * in it): the 2.10 behaviour, and the default unless the host opts in to `runtime_settings.source: instance_settings`
 * or aliases the port to its own provider.
 *
 * Builds the answer from the profile on every call (the profile registry already holds the processed configuration),
 * keeps nothing: worker-safe.
 */
final readonly class ConfiguredAuthKitConfigProvider implements AuthKitConfigProviderInterface
{
    /**
     * @param float $httpClientTimeout `http_client.timeout`
     * @param float $httpClientMaxDuration `http_client.max_duration`
     */
    public function __construct(
        private ProfileRegistry $profiles,
        private float $httpClientTimeout = AuthKitConfig::DEFAULT_HTTP_CLIENT_TIMEOUT,
        private float $httpClientMaxDuration = AuthKitConfig::DEFAULT_HTTP_CLIENT_MAX_DURATION,
    ) {
    }

    /**
     * The configured settings of the profile.
     */
    public function current(?string $profile = null): AuthKitConfig
    {
        $settings = $profile === null ? $this->profiles->getDefault() : $this->profiles->getByName($profile);

        return self::forProfile($settings, $this->httpClientTimeout, $this->httpClientMaxDuration);
    }

    /**
     * The settings of a profile, from the port when the service has one, else from the profile configuration (the
     * 2.10 behaviour of a service built without the port, for example in a host test).
     */
    public static function resolve(?AuthKitConfigProviderInterface $provider, ProfileSettings $profile): AuthKitConfig
    {
        return $provider?->current($profile->name) ?? self::forProfile($profile);
    }

    /**
     * The configured settings of a profile.
     */
    public static function forProfile(
        ProfileSettings $profile,
        float $httpClientTimeout = AuthKitConfig::DEFAULT_HTTP_CLIENT_TIMEOUT,
        float $httpClientMaxDuration = AuthKitConfig::DEFAULT_HTTP_CLIENT_MAX_DURATION,
    ): AuthKitConfig {
        $mail     = is_array($profile->invitations['mail'] ?? null) ? $profile->invitations['mail'] : [];
        $recovery = is_array($profile->mfa['recovery_codes'] ?? null) ? $profile->mfa['recovery_codes'] : [];

        return new AuthKitConfig(
            $httpClientTimeout,
            $httpClientMaxDuration,
            self::int($profile->passwordReset['token_ttl'] ?? null, AuthKitConfig::DEFAULT_PASSWORD_RESET_TOKEN_TTL),
            self::int($profile->qrLogin['challenge_ttl'] ?? null, AuthKitConfig::DEFAULT_QR_LOGIN_CHALLENGE_TTL),
            self::int($profile->qrLogin['poll_interval_ms'] ?? null, AuthKitConfig::DEFAULT_QR_LOGIN_POLL_INTERVAL_MS),
            self::int($profile->invitations['ttl_days'] ?? null, AuthKitConfig::DEFAULT_INVITATIONS_TTL_DAYS),
            self::int($profile->invitations['purge_after_days'] ?? null, AuthKitConfig::DEFAULT_INVITATIONS_PURGE_AFTER_DAYS),
            is_string($mail['from'] ?? null) ? $mail['from'] : null,
            is_string($profile->mfa['issuer'] ?? null) ? $profile->mfa['issuer'] : null,
            self::int($recovery['low_warning'] ?? null, AuthKitConfig::DEFAULT_MFA_RECOVERY_CODES_LOW_WARNING),
        );
    }

    private static function int(mixed $value, int $default): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }
}
