<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

use function array_filter;
use function array_keys;

/**
 * Declared settings of the bundle (2.11, REQ-RUNTIME-004 rule 5), the same list as the table in
 * docs/CONFIGURATION.md: every env-style setting of the `nowo_auth_kit` configuration (route paths and names,
 * templates, CSS classes and other presentation options are not env-style and are left out).
 *
 * Runtime settings (`env_only` false) are served by {@see AuthKitConfigProviderInterface} and can come from the
 * database. Env-only settings (`env_only` true) are security controls (rate limits, attempt budgets, token entropy,
 * lifetimes written to security.yaml, MFA / passkey / SAML / OIDC checks), signing keys of the system itself,
 * compile-time wiring (services, routes, mappings) or values needed before the database is available: they are read
 * from the bundle configuration when the container is built and never from the database.
 *
 * `key` is the Instance Settings field name (section {@see self::SECTION}) for runtime settings and the configuration
 * path for env-only ones (`profiles.*` = every profile; the Instance Settings section serves the default profile);
 * `config` is the `nowo_auth_kit` configuration path; `env` is null everywhere: the host picks its own variables (for
 * example `token_ttl: '%env(int:AUTH_RESET_TOKEN_TTL)%'`). `secret` marks the signing keys (`hash_secret`), which are
 * env-only.
 */
final class AuthKitSettings
{
    /** Instance Settings section name (key prefix `auth_kit.`). */
    public const SECTION = 'auth_kit';

    public const HTTP_CLIENT_TIMEOUT            = 'http_client_timeout';
    public const HTTP_CLIENT_MAX_DURATION       = 'http_client_max_duration';
    public const PASSWORD_RESET_TOKEN_TTL       = 'password_reset_token_ttl';
    public const QR_LOGIN_CHALLENGE_TTL         = 'qr_login_challenge_ttl';
    public const QR_LOGIN_POLL_INTERVAL_MS      = 'qr_login_poll_interval_ms';
    public const INVITATIONS_TTL_DAYS           = 'invitations_ttl_days';
    public const INVITATIONS_PURGE_AFTER_DAYS   = 'invitations_purge_after_days';
    public const INVITATIONS_MAIL_FROM          = 'invitations_mail_from';
    public const MFA_ISSUER                     = 'mfa_issuer';
    public const MFA_RECOVERY_CODES_LOW_WARNING = 'mfa_recovery_codes_low_warning';

    /**
     * Every env-style setting: type, default, secret, env_only, configuration path and environment variable.
     *
     * @var array<string, array{type: string, default: bool|float|int|list<int|string>|string|null, secret: bool, env_only: bool, config: string, env: string|null}>
     */
    public const SETTINGS = [
        self::HTTP_CLIENT_TIMEOUT                                         => ['type' => 'float', 'default' => 10.0, 'secret' => false, 'env_only' => false, 'config' => 'http_client.timeout', 'env' => null],
        self::HTTP_CLIENT_MAX_DURATION                                    => ['type' => 'float', 'default' => 20.0, 'secret' => false, 'env_only' => false, 'config' => 'http_client.max_duration', 'env' => null],
        self::PASSWORD_RESET_TOKEN_TTL                                    => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.password_reset.token_ttl', 'env' => null],
        self::QR_LOGIN_CHALLENGE_TTL                                      => ['type' => 'int', 'default' => 90, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.qr_login.challenge_ttl', 'env' => null],
        self::QR_LOGIN_POLL_INTERVAL_MS                                   => ['type' => 'int', 'default' => 1500, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.qr_login.poll_interval_ms', 'env' => null],
        self::INVITATIONS_TTL_DAYS                                        => ['type' => 'int', 'default' => 7, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.invitations.ttl_days', 'env' => null],
        self::INVITATIONS_PURGE_AFTER_DAYS                                => ['type' => 'int', 'default' => 90, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.invitations.purge_after_days', 'env' => null],
        self::INVITATIONS_MAIL_FROM                                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.invitations.mail.from', 'env' => null],
        self::MFA_ISSUER                                                  => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.mfa.issuer', 'env' => null],
        self::MFA_RECOVERY_CODES_LOW_WARNING                              => ['type' => 'int', 'default' => 3, 'secret' => false, 'env_only' => false, 'config' => 'profiles.*.mfa.recovery_codes.low_warning', 'env' => null],
        'runtime_settings.source'                                         => ['type' => 'string', 'default' => 'config', 'secret' => false, 'env_only' => true, 'config' => 'runtime_settings.source', 'env' => null],
        'default_profile'                                                 => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'default_profile', 'env' => null],
        'identifier_normalizer'                                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'identifier_normalizer', 'env' => null],
        'login_throttle_required'                                         => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'login_throttle_required', 'env' => null],
        'absolute_url.base_uri'                                           => ['type' => 'url', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'absolute_url.base_uri', 'env' => null],
        'oidc.allowed_algorithms'                                         => ['type' => 'list', 'default' => ['RS256', 'RS384', 'RS512', 'ES256', 'ES384', 'ES512'], 'secret' => false, 'env_only' => true, 'config' => 'oidc.allowed_algorithms', 'env' => null],
        'oidc.clock_skew'                                                 => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'config' => 'oidc.clock_skew', 'env' => null],
        'oidc.max_id_token_age'                                           => ['type' => 'int', 'default' => 600, 'secret' => false, 'env_only' => true, 'config' => 'oidc.max_id_token_age', 'env' => null],
        'oidc.metadata_cache_ttl'                                         => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => true, 'config' => 'oidc.metadata_cache_ttl', 'env' => null],
        'oidc.jwks_cache_ttl'                                             => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => true, 'config' => 'oidc.jwks_cache_ttl', 'env' => null],
        'oidc.jwks_refresh_interval'                                      => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'config' => 'oidc.jwks_refresh_interval', 'env' => null],
        'oidc.discovery_failure_ttl'                                      => ['type' => 'int', 'default' => 30, 'secret' => false, 'env_only' => true, 'config' => 'oidc.discovery_failure_ttl', 'env' => null],
        'oidc.max_response_bytes'                                         => ['type' => 'int', 'default' => 524288, 'secret' => false, 'env_only' => true, 'config' => 'oidc.max_response_bytes', 'env' => null],
        'oidc.trusted_private_hosts'                                      => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'config' => 'oidc.trusted_private_hosts', 'env' => null],
        'oidc.cache_pool'                                                 => ['type' => 'string', 'default' => 'cache.app', 'secret' => false, 'env_only' => true, 'config' => 'oidc.cache_pool', 'env' => null],
        'doctrine.table_prefix'                                           => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'config' => 'doctrine.table_prefix', 'env' => null],
        'doctrine.entity_manager'                                         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.entity_manager', 'env' => null],
        'doctrine.private_entity_manager'                                 => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.private_entity_manager', 'env' => null],
        'doctrine.mapping_type'                                           => ['type' => 'string', 'default' => 'attribute', 'secret' => false, 'env_only' => true, 'config' => 'doctrine.mapping_type', 'env' => null],
        'doctrine.register_mapping'                                       => ['type' => 'bool|string', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.register_mapping', 'env' => null],
        'doctrine.require_enterprise_secret_encryption'                   => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.require_enterprise_secret_encryption', 'env' => null],
        'routing.skip_disabled_features'                                  => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'routing.skip_disabled_features', 'env' => null],
        'conflict_response.status'                                        => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'conflict_response.status', 'env' => null],
        'conflict_response.retry_after'                                   => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'conflict_response.retry_after', 'env' => null],
        'conflict_response.commit_detection'                              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'conflict_response.commit_detection', 'env' => null],
        'attempt_limiter.cache_pool'                                      => ['type' => 'string', 'default' => 'cache.app', 'secret' => false, 'env_only' => true, 'config' => 'attempt_limiter.cache_pool', 'env' => null],
        'personal_data.enabled'                                           => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'personal_data.enabled', 'env' => null],
        'create_admin.min_password_length'                                => ['type' => 'int', 'default' => 12, 'secret' => false, 'env_only' => true, 'config' => 'create_admin.min_password_length', 'env' => null],
        'create_admin.roles'                                              => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'config' => 'create_admin.roles', 'env' => null],
        'session_expired.enabled'                                         => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'session_expired.enabled', 'env' => null],
        'login_target.enabled'                                            => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'login_target.enabled', 'env' => null],
        'profiles.*.user_class'                                           => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.user_class', 'env' => null],
        'profiles.*.user_identifier_field'                                => ['type' => 'string', 'default' => 'email', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.user_identifier_field', 'env' => null],
        'profiles.*.firewall'                                             => ['type' => 'string', 'default' => 'main', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.firewall', 'env' => null],
        'profiles.*.registration_mode'                                    => ['type' => 'string', 'default' => 'first_user_only', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.registration_mode', 'env' => null],
        'profiles.*.registration_role'                                    => ['type' => 'string', 'default' => 'ROLE_USER', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.registration_role', 'env' => null],
        'profiles.*.registration_rate_limit'                              => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.registration_rate_limit', 'env' => null],
        'profiles.*.registration_rate_window'                             => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.registration_rate_window', 'env' => null],
        'profiles.*.remember_me.enabled'                                  => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.remember_me.enabled', 'env' => null],
        'profiles.*.remember_me.lifetime'                                 => ['type' => 'int', 'default' => 604800, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.remember_me.lifetime', 'env' => null],
        'profiles.*.password_strength.enabled'                            => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_strength.enabled', 'env' => null],
        'profiles.*.password_strength.level'                              => ['type' => 'string', 'default' => 'medium', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_strength.level', 'env' => null],
        'profiles.*.password_strength.policy_mode'                        => ['type' => 'string', 'default' => 'level', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_strength.policy_mode', 'env' => null],
        'profiles.*.password_policy.min_length'                           => ['type' => 'int', 'default' => 12, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_policy.min_length', 'env' => null],
        'profiles.*.password_policy.not_compromised'                      => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_policy.not_compromised', 'env' => null],
        'profiles.*.device_intelligence.enabled'                          => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.device_intelligence.enabled', 'env' => null],
        'profiles.*.device_intelligence.collect_on_auth_pages'            => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.device_intelligence.collect_on_auth_pages', 'env' => null],
        'profiles.*.device_intelligence.collect_endpoint'                 => ['type' => 'string', 'default' => '/_device/collect', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.device_intelligence.collect_endpoint', 'env' => null],
        'profiles.*.device_intelligence.new_device_notify'                => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.device_intelligence.new_device_notify', 'env' => null],
        'profiles.*.device_intelligence.device_rate_limit'                => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.device_intelligence.device_rate_limit', 'env' => null],
        'profiles.*.device_intelligence.qr_login.approve_require_trusted' => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.device_intelligence.qr_login.approve_require_trusted', 'env' => null],
        'profiles.*.otp_input.enabled'                                    => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.otp_input.enabled', 'env' => null],
        'profiles.*.otp_input.password_reset_code'                        => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.otp_input.password_reset_code', 'env' => null],
        'profiles.*.otp_input.mfa_code'                                   => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.otp_input.mfa_code', 'env' => null],
        'profiles.*.otp_input.mfa_code_autosubmit'                        => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.otp_input.mfa_code_autosubmit', 'env' => null],
        'profiles.*.password_reset.mode'                                  => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.mode', 'env' => null],
        'profiles.*.password_reset.storage'                               => ['type' => 'string', 'default' => 'user_entity', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.storage', 'env' => null],
        'profiles.*.password_reset.delivery'                              => ['type' => 'string', 'default' => 'link', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.delivery', 'env' => null],
        'profiles.*.password_reset.token_bytes'                           => ['type' => 'int', 'default' => 32, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.token_bytes', 'env' => null],
        'profiles.*.password_reset.code_length'                           => ['type' => 'int', 'default' => 6, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.code_length', 'env' => null],
        'profiles.*.password_reset.code_charset'                          => ['type' => 'string', 'default' => 'numeric', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.code_charset', 'env' => null],
        'profiles.*.password_reset.max_code_attempts'                     => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.max_code_attempts', 'env' => null],
        'profiles.*.password_reset.code_rate_limit'                       => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.code_rate_limit', 'env' => null],
        'profiles.*.password_reset.code_rate_window'                      => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.code_rate_window', 'env' => null],
        'profiles.*.password_reset.request_rate_limit'                    => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.request_rate_limit', 'env' => null],
        'profiles.*.password_reset.request_rate_window'                   => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.request_rate_window', 'env' => null],
        'profiles.*.password_reset.token_field'                           => ['type' => 'string', 'default' => 'passwordResetToken', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.token_field', 'env' => null],
        'profiles.*.password_reset.token_expires_field'                   => ['type' => 'string', 'default' => 'passwordResetExpiresAt', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.token_expires_field', 'env' => null],
        'profiles.*.password_reset.password_field'                        => ['type' => 'string', 'default' => 'password', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.password_field', 'env' => null],
        'profiles.*.password_reset.token_in_session'                      => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.password_reset.token_in_session', 'env' => null],
        'profiles.*.magic_login.mode'                                     => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.mode', 'env' => null],
        'profiles.*.magic_login.lifetime'                                 => ['type' => 'int', 'default' => 600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.lifetime', 'env' => null],
        'profiles.*.magic_login.max_uses'                                 => ['type' => 'int', 'default' => 1, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.max_uses', 'env' => null],
        'profiles.*.magic_login.request_rate_limit'                       => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.request_rate_limit', 'env' => null],
        'profiles.*.magic_login.request_rate_window'                      => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.request_rate_window', 'env' => null],
        'profiles.*.magic_login.confirm_interstitial'                     => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.confirm_interstitial', 'env' => null],
        'profiles.*.magic_login.admin_link.lifetime'                      => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.admin_link.lifetime', 'env' => null],
        'profiles.*.magic_login.admin_link.protected_roles'               => ['type' => 'list', 'default' => ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'], 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.magic_login.admin_link.protected_roles', 'env' => null],
        'profiles.*.social_login.mode'                                    => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.social_login.mode', 'env' => null],
        'profiles.*.social_login.create_user_if_missing'                  => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.social_login.create_user_if_missing', 'env' => null],
        'profiles.*.social_login.link_existing_account'                   => ['type' => 'string', 'default' => 'reset_password', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.social_login.link_existing_account', 'env' => null],
        'profiles.*.social_login.require_verified_email'                  => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.social_login.require_verified_email', 'env' => null],
        'profiles.*.social_login.start_rate_limit'                        => ['type' => 'int', 'default' => 20, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.social_login.start_rate_limit', 'env' => null],
        'profiles.*.social_login.start_rate_window'                       => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.social_login.start_rate_window', 'env' => null],
        'profiles.*.qr_login.mode'                                        => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.qr_login.mode', 'env' => null],
        'profiles.*.qr_login.approve_requires'                            => ['type' => 'string', 'default' => 'session', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.qr_login.approve_requires', 'env' => null],
        'profiles.*.qr_login.desktop_binding'                             => ['type' => 'string', 'default' => 'strict', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.qr_login.desktop_binding', 'env' => null],
        'profiles.*.qr_login.create_rate_limit'                           => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.qr_login.create_rate_limit', 'env' => null],
        'profiles.*.qr_login.create_rate_window'                          => ['type' => 'int', 'default' => 600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.qr_login.create_rate_window', 'env' => null],
        'profiles.*.qr_login.approve_rate_limit'                          => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.qr_login.approve_rate_limit', 'env' => null],
        'profiles.*.invitations.mode'                                     => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.mode', 'env' => null],
        'profiles.*.invitations.admin_routes'                             => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.admin_routes', 'env' => null],
        'profiles.*.invitations.ttl_choices'                              => ['type' => 'list', 'default' => [1, 3, 7, 14, 30], 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.ttl_choices', 'env' => null],
        'profiles.*.invitations.lock_email'                               => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.lock_email', 'env' => null],
        'profiles.*.invitations.roles'                                    => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.roles', 'env' => null],
        'profiles.*.invitations.registration_role'                        => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.registration_role', 'env' => null],
        'profiles.*.invitations.show_link_when_undelivered'               => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.show_link_when_undelivered', 'env' => null],
        'profiles.*.invitations.invite_rate_limit'                        => ['type' => 'int', 'default' => 20, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.invite_rate_limit', 'env' => null],
        'profiles.*.invitations.invite_rate_window'                       => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.invite_rate_window', 'env' => null],
        'profiles.*.invitations.resend_rate_limit'                        => ['type' => 'int', 'default' => 3, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.resend_rate_limit', 'env' => null],
        'profiles.*.invitations.resend_rate_window'                       => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.resend_rate_window', 'env' => null],
        'profiles.*.invitations.accept_rate_limit'                        => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.accept_rate_limit', 'env' => null],
        'profiles.*.invitations.accept_rate_window'                       => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.accept_rate_window', 'env' => null],
        'profiles.*.invitations.batch.max_size'                           => ['type' => 'int', 'default' => 0, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.batch.max_size', 'env' => null],
        'profiles.*.invitations.batch.rate_limit'                         => ['type' => 'int', 'default' => 3, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.batch.rate_limit', 'env' => null],
        'profiles.*.invitations.batch.rate_window'                        => ['type' => 'int', 'default' => 3600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.batch.rate_window', 'env' => null],
        'profiles.*.invitations.security.access_roles'                    => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.security.access_roles', 'env' => null],
        'profiles.*.invitations.security.allow_unauthenticated'           => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.invitations.security.allow_unauthenticated', 'env' => null],
        'profiles.*.mfa.enabled'                                          => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.enabled', 'env' => null],
        'profiles.*.mfa.require_encryption'                               => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.require_encryption', 'env' => null],
        'profiles.*.mfa.totp.digits'                                      => ['type' => 'int', 'default' => 6, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.totp.digits', 'env' => null],
        'profiles.*.mfa.totp.period'                                      => ['type' => 'int', 'default' => 30, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.totp.period', 'env' => null],
        'profiles.*.mfa.totp.window'                                      => ['type' => 'int', 'default' => 1, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.totp.window', 'env' => null],
        'profiles.*.mfa.recovery_codes.count'                             => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.recovery_codes.count', 'env' => null],
        'profiles.*.mfa.required_roles'                                   => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.required_roles', 'env' => null],
        'profiles.*.mfa.grace_period'                                     => ['type' => 'int', 'default' => 604800, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.grace_period', 'env' => null],
        'profiles.*.mfa.pending_lifetime'                                 => ['type' => 'int', 'default' => 300, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.pending_lifetime', 'env' => null],
        'profiles.*.mfa.recent_sign_in'                                   => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.recent_sign_in', 'env' => null],
        'profiles.*.mfa.max_attempts'                                     => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.max_attempts', 'env' => null],
        'profiles.*.mfa.rate_limit.*'                                     => ['type' => 'map', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.rate_limit.*', 'env' => null],
        'profiles.*.mfa.first_factors.*'                                  => ['type' => 'map', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.first_factors.*', 'env' => null],
        'profiles.*.mfa.remember_me'                                      => ['type' => 'string', 'default' => 'trusted', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.remember_me', 'env' => null],
        'profiles.*.mfa.trusted_devices.lifetime'                         => ['type' => 'int', 'default' => 2592000, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.trusted_devices.lifetime', 'env' => null],
        'profiles.*.mfa.trusted_devices.max'                              => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.mfa.trusted_devices.max', 'env' => null],
        'profiles.*.mfa.hash_secret'                                      => ['type' => 'string', 'default' => null, 'secret' => true, 'env_only' => true, 'config' => 'profiles.*.mfa.hash_secret', 'env' => null],
        'profiles.*.multi_account.enabled'                                => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.enabled', 'env' => null],
        'profiles.*.multi_account.max_accounts'                           => ['type' => 'int', 'default' => 5, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.max_accounts', 'env' => null],
        'profiles.*.multi_account.max_lifetime'                           => ['type' => 'int', 'default' => 2592000, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.max_lifetime', 'env' => null],
        'profiles.*.multi_account.rotation_grace'                         => ['type' => 'int', 'default' => 30, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.rotation_grace', 'env' => null],
        'profiles.*.multi_account.hash_secret'                            => ['type' => 'string', 'default' => null, 'secret' => true, 'env_only' => true, 'config' => 'profiles.*.multi_account.hash_secret', 'env' => null],
        'profiles.*.multi_account.cookie.lifetime'                        => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.cookie.lifetime', 'env' => null],
        'profiles.*.multi_account.cookie.samesite'                        => ['type' => 'string', 'default' => 'lax', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.cookie.samesite', 'env' => null],
        'profiles.*.multi_account.cookie.secure'                          => ['type' => 'string', 'default' => 'auto', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.cookie.secure', 'env' => null],
        'profiles.*.multi_account.rate_limit.*'                           => ['type' => 'map', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.multi_account.rate_limit.*', 'env' => null],
        'profiles.*.webauthn.mode'                                        => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.mode', 'env' => null],
        'profiles.*.webauthn.rp_id'                                       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.rp_id', 'env' => null],
        'profiles.*.webauthn.allowed_origins'                             => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.allowed_origins', 'env' => null],
        'profiles.*.webauthn.allow_http_localhost'                        => ['type' => 'bool', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.allow_http_localhost', 'env' => null],
        'profiles.*.webauthn.timeout_ms'                                  => ['type' => 'int', 'default' => 60000, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.timeout_ms', 'env' => null],
        'profiles.*.webauthn.attestation'                                 => ['type' => 'string', 'default' => 'none', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.attestation', 'env' => null],
        'profiles.*.webauthn.max_credentials'                             => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.max_credentials', 'env' => null],
        'profiles.*.webauthn.recent_sign_in'                              => ['type' => 'int', 'default' => 900, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.recent_sign_in', 'env' => null],
        'profiles.*.webauthn.hash_secret'                                 => ['type' => 'string', 'default' => null, 'secret' => true, 'env_only' => true, 'config' => 'profiles.*.webauthn.hash_secret', 'env' => null],
        'profiles.*.webauthn.rate_limit.*'                                => ['type' => 'map', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.webauthn.rate_limit.*', 'env' => null],
        'profiles.*.saml.mode'                                            => ['type' => 'string', 'default' => 'disabled', 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.saml.mode', 'env' => null],
        'profiles.*.saml.clock_skew'                                      => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.saml.clock_skew', 'env' => null],
        'profiles.*.saml.request_lifetime'                                => ['type' => 'int', 'default' => 600, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.saml.request_lifetime', 'env' => null],
        'profiles.*.saml.start_rate_limit'                                => ['type' => 'int', 'default' => 20, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.saml.start_rate_limit', 'env' => null],
        'profiles.*.saml.start_rate_window'                               => ['type' => 'int', 'default' => 60, 'secret' => false, 'env_only' => true, 'config' => 'profiles.*.saml.start_rate_window', 'env' => null],
    ];

    /**
     * The declared settings (same as {@see self::SETTINGS}), for a host settings screen or a generic seed.
     *
     * @return array<string, array{type: string, default: bool|float|int|list<int|string>|string|null, secret: bool, env_only: bool, config: string, env: string|null}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys served by {@see AuthKitConfigProviderInterface} (the settings that may come from the database).
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        return array_keys(array_filter(self::SETTINGS, static fn (array $s): bool => !$s['env_only']));
    }
}
