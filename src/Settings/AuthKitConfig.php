<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

use function is_finite;
use function max;
use function mb_check_encoding;
use function min;
use function preg_match;
use function strlen;
use function trim;

/**
 * Effective runtime settings of one AuthKit profile at one moment (2.11, REQ-RUNTIME-004), as served by
 * {@see AuthKitConfigProviderInterface}. Framework-free and immutable.
 *
 * The constructor validates and clamps every value (rule 9: a provider is never trusted):
 * - numbers are clamped to the bounds of the bundle configuration (and a sanity ceiling where the configuration is
 *   open-ended); `http_client_max_duration` is never below `http_client_timeout`;
 * - `invitations_purge_after_days` deletes data, so it is never clamped: a value outside 1..3650 (or a store that
 *   could not be read) makes {@see self::invitationsPurgeAfterDays()} throw, and the purge deletes nothing;
 * - the sender and the MFA issuer are plain text: a value that is not valid UTF-8, has a control, format (bidi
 *   override, zero-width), line- or paragraph-separator character (header and display spoofing), or is over the length
 *   limit is dropped (null). Null means the mailer default sender and the "App" issuer. The Instance Settings provider
 *   checks a stored value first and keeps the configured one instead; with `source: config` or a host provider an
 *   invalid configured `from` therefore falls back to the mailer default (before 2.11 it reached the mailer as is).
 */
final readonly class AuthKitConfig
{
    public const DEFAULT_HTTP_CLIENT_TIMEOUT      = 10.0;
    public const DEFAULT_HTTP_CLIENT_MAX_DURATION = 20.0;
    public const MIN_HTTP_CLIENT_SECONDS          = 0.1;
    /** Sanity ceiling of both HTTP deadlines (the configuration has no maximum). */
    public const MAX_HTTP_CLIENT_SECONDS = 3600.0;

    public const DEFAULT_PASSWORD_RESET_TOKEN_TTL = 3600;
    public const MIN_PASSWORD_RESET_TOKEN_TTL     = 60;
    /** Sanity ceiling, ten years (the configuration has no maximum). */
    public const MAX_PASSWORD_RESET_TOKEN_TTL = 315_360_000;

    public const DEFAULT_QR_LOGIN_CHALLENGE_TTL = 90;
    public const MIN_QR_LOGIN_CHALLENGE_TTL     = 30;
    public const MAX_QR_LOGIN_CHALLENGE_TTL     = 180;

    public const DEFAULT_QR_LOGIN_POLL_INTERVAL_MS = 1500;
    public const MIN_QR_LOGIN_POLL_INTERVAL_MS     = 500;
    /** Sanity ceiling, one hour (the configuration has no maximum). */
    public const MAX_QR_LOGIN_POLL_INTERVAL_MS = 3_600_000;

    public const DEFAULT_INVITATIONS_TTL_DAYS = 7;
    public const MIN_INVITATIONS_TTL_DAYS     = 1;
    public const MAX_INVITATIONS_TTL_DAYS     = 90;

    public const DEFAULT_INVITATIONS_PURGE_AFTER_DAYS = 90;
    public const MIN_INVITATIONS_PURGE_AFTER_DAYS     = 1;
    public const MAX_INVITATIONS_PURGE_AFTER_DAYS     = 3650;

    public const DEFAULT_MFA_RECOVERY_CODES_LOW_WARNING = 3;
    /** `mfa.recovery_codes.count` is at most 20, so a higher threshold behaves exactly like 20 (always warn). */
    public const MAX_MFA_RECOVERY_CODES_LOW_WARNING = 20;

    /** Longest accepted sender (`Name <address>`) and MFA issuer. */
    public const MAX_TEXT_LENGTH = 320;

    /** Characters a sender or issuer never contains: controls, format (bidi, zero-width), line and paragraph separators. */
    public const UNSAFE_TEXT_PATTERN = '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u';

    private float $httpClientTimeout;
    private float $httpClientMaxDuration;
    private int $passwordResetTokenTtl;
    private int $qrLoginChallengeTtl;
    private int $qrLoginPollIntervalMs;
    private int $invitationsTtlDays;
    private ?string $invitationsMailFrom;
    private ?string $mfaIssuer;
    private int $mfaRecoveryCodesLowWarning;

    /**
     * @param int|null $invitationsPurgeAfterDays null when the value could not be read (the purge fails closed)
     * @param string|null $invitationsMailFrom null: the mailer default sender
     * @param string|null $mfaIssuer null when MFA is not configured for the profile
     */
    public function __construct(
        float $httpClientTimeout = self::DEFAULT_HTTP_CLIENT_TIMEOUT,
        float $httpClientMaxDuration = self::DEFAULT_HTTP_CLIENT_MAX_DURATION,
        int $passwordResetTokenTtl = self::DEFAULT_PASSWORD_RESET_TOKEN_TTL,
        int $qrLoginChallengeTtl = self::DEFAULT_QR_LOGIN_CHALLENGE_TTL,
        int $qrLoginPollIntervalMs = self::DEFAULT_QR_LOGIN_POLL_INTERVAL_MS,
        int $invitationsTtlDays = self::DEFAULT_INVITATIONS_TTL_DAYS,
        private ?int $invitationsPurgeAfterDays = self::DEFAULT_INVITATIONS_PURGE_AFTER_DAYS,
        ?string $invitationsMailFrom = null,
        ?string $mfaIssuer = null,
        int $mfaRecoveryCodesLowWarning = self::DEFAULT_MFA_RECOVERY_CODES_LOW_WARNING,
    ) {
        $this->httpClientTimeout          = self::seconds($httpClientTimeout, self::DEFAULT_HTTP_CLIENT_TIMEOUT);
        $this->httpClientMaxDuration      = max($this->httpClientTimeout, self::seconds($httpClientMaxDuration, self::DEFAULT_HTTP_CLIENT_MAX_DURATION));
        $this->passwordResetTokenTtl      = self::clamp($passwordResetTokenTtl, self::MIN_PASSWORD_RESET_TOKEN_TTL, self::MAX_PASSWORD_RESET_TOKEN_TTL);
        $this->qrLoginChallengeTtl        = self::clamp($qrLoginChallengeTtl, self::MIN_QR_LOGIN_CHALLENGE_TTL, self::MAX_QR_LOGIN_CHALLENGE_TTL);
        $this->qrLoginPollIntervalMs      = self::clamp($qrLoginPollIntervalMs, self::MIN_QR_LOGIN_POLL_INTERVAL_MS, self::MAX_QR_LOGIN_POLL_INTERVAL_MS);
        $this->invitationsTtlDays         = self::clamp($invitationsTtlDays, self::MIN_INVITATIONS_TTL_DAYS, self::MAX_INVITATIONS_TTL_DAYS);
        $this->invitationsMailFrom        = self::text($invitationsMailFrom);
        $this->mfaIssuer                  = self::text($mfaIssuer);
        $this->mfaRecoveryCodesLowWarning = self::clamp($mfaRecoveryCodesLowWarning, 0, self::MAX_MFA_RECOVERY_CODES_LOW_WARNING);
    }

    /**
     * A copy with the given values replaced; a null argument keeps the current value.
     */
    public function with(
        ?float $httpClientTimeout = null,
        ?float $httpClientMaxDuration = null,
        ?int $passwordResetTokenTtl = null,
        ?int $qrLoginChallengeTtl = null,
        ?int $qrLoginPollIntervalMs = null,
        ?int $invitationsTtlDays = null,
        ?int $invitationsPurgeAfterDays = null,
        ?string $invitationsMailFrom = null,
        ?string $mfaIssuer = null,
        ?int $mfaRecoveryCodesLowWarning = null,
    ): self {
        return new self(
            $httpClientTimeout ?? $this->httpClientTimeout,
            $httpClientMaxDuration ?? $this->httpClientMaxDuration,
            $passwordResetTokenTtl ?? $this->passwordResetTokenTtl,
            $qrLoginChallengeTtl ?? $this->qrLoginChallengeTtl,
            $qrLoginPollIntervalMs ?? $this->qrLoginPollIntervalMs,
            $invitationsTtlDays ?? $this->invitationsTtlDays,
            $invitationsPurgeAfterDays ?? $this->invitationsPurgeAfterDays,
            $invitationsMailFrom ?? $this->invitationsMailFrom,
            $mfaIssuer ?? $this->mfaIssuer,
            $mfaRecoveryCodesLowWarning ?? $this->mfaRecoveryCodesLowWarning,
        );
    }

    /**
     * A copy whose purge age is unavailable: the purge fails closed (used when the settings store cannot be read).
     */
    public function withPurgeUnavailable(): self
    {
        return new self(
            $this->httpClientTimeout,
            $this->httpClientMaxDuration,
            $this->passwordResetTokenTtl,
            $this->qrLoginChallengeTtl,
            $this->qrLoginPollIntervalMs,
            $this->invitationsTtlDays,
            null,
            $this->invitationsMailFrom,
            $this->mfaIssuer,
            $this->mfaRecoveryCodesLowWarning,
        );
    }

    /**
     * Idle timeout in seconds of each OAuth2 / OIDC request (`http_client.timeout`).
     */
    public function httpClientTimeout(): float
    {
        return $this->httpClientTimeout;
    }

    /**
     * Total time limit in seconds of each OAuth2 / OIDC request (`http_client.max_duration`), never below the timeout.
     */
    public function httpClientMaxDuration(): float
    {
        return $this->httpClientMaxDuration;
    }

    /**
     * Seconds until a new password-reset credential expires (`password_reset.token_ttl`).
     */
    public function passwordResetTokenTtl(): int
    {
        return $this->passwordResetTokenTtl;
    }

    /**
     * Seconds until a new QR login challenge expires (`qr_login.challenge_ttl`, 30..180).
     */
    public function qrLoginChallengeTtl(): int
    {
        return $this->qrLoginChallengeTtl;
    }

    /**
     * Desktop status polling hint in milliseconds (`qr_login.poll_interval_ms`).
     */
    public function qrLoginPollIntervalMs(): int
    {
        return $this->qrLoginPollIntervalMs;
    }

    /**
     * Default validity in days of an invitation link (`invitations.ttl_days`, 1..90).
     */
    public function invitationsTtlDays(): int
    {
        return $this->invitationsTtlDays;
    }

    /**
     * Age in days after which the purge deletes closed invitations (`invitations.purge_after_days`).
     *
     * @throws InvalidAuthKitConfigException when the value is outside 1..3650 or could not be read (fail closed)
     */
    public function invitationsPurgeAfterDays(): int
    {
        $days = $this->invitationsPurgeAfterDays;
        if ($days === null || $days < self::MIN_INVITATIONS_PURGE_AFTER_DAYS || $days > self::MAX_INVITATIONS_PURGE_AFTER_DAYS) {
            throw new InvalidAuthKitConfigException('The invitations.purge_after_days setting is unavailable or outside 1..3650; nothing is purged.');
        }

        return $days;
    }

    /**
     * Sender of the invitation e-mails (`invitations.mail.from`); null for the mailer default.
     */
    public function invitationsMailFrom(): ?string
    {
        return $this->invitationsMailFrom;
    }

    /**
     * Name shown in authenticator apps (`mfa.issuer`); null when not configured.
     */
    public function mfaIssuer(): ?string
    {
        return $this->mfaIssuer;
    }

    /**
     * The account page warns when this many unused recovery codes or fewer are left (`mfa.recovery_codes.low_warning`).
     */
    public function mfaRecoveryCodesLowWarning(): int
    {
        return $this->mfaRecoveryCodesLowWarning;
    }

    private static function clamp(int $value, int $min, int $max): int
    {
        return min($max, max($min, $value));
    }

    private static function seconds(float $value, float $default): float
    {
        if (!is_finite($value)) {
            return $default;
        }

        return min(self::MAX_HTTP_CLIENT_SECONDS, max(self::MIN_HTTP_CLIENT_SECONDS, $value));
    }

    private static function text(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        if ($value === '' || strlen($value) > self::MAX_TEXT_LENGTH || !self::isPlainText($value)) {
            return null;
        }

        return $value;
    }

    /**
     * ZJN-2: valid UTF-8 without control, format (bidi override, zero-width), line- or paragraph-separator characters.
     */
    public static function isPlainText(string $value): bool
    {
        return mb_check_encoding($value, 'UTF-8') && preg_match(self::UNSAFE_TEXT_PATTERN, $value) !== 1;
    }
}
