<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Nowo\CredentialHealthContract\CredentialHealthReport;
use Nowo\CredentialHealthContract\CredentialRevokedEvent;
use Nowo\CredentialHealthContract\FailureCategory;

use function in_array;
use function preg_match;

/**
 * 2.16.0 (credential health): the outcome of one token exchange of a social credential, as AuthKit records it. Ids and
 * machine codes only: no secret, no provider message, no URL. A code outside {@see self::CODES} is never kept.
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final readonly class SocialCredentialOutcome
{
    /**
     * Provider machine codes AuthKit records (allow-list): the OAuth 2.0 token error codes of RFC 6749 §5.2 that say
     * something about the client, and the Microsoft Entra ID codes about the application's secret.
     */
    public const CODES = [
        'invalid_client',
        'unauthorized_client',
        'invalid_grant',
        'invalid_request',
        'invalid_scope',
        'unsupported_grant_type',
        'temporarily_unavailable',
        'server_error',
        self::ENTRA_SECRET_EXPIRED,
        self::ENTRA_INVALID_SECRET,
        self::ENTRA_APP_NOT_FOUND,
        self::ENTRA_APP_DISABLED,
    ];

    /** Entra: the client secret keys of the application are expired. */
    public const ENTRA_SECRET_EXPIRED = 'AADSTS7000222';

    /** Entra: invalid client secret provided. */
    public const ENTRA_INVALID_SECRET = 'AADSTS7000215';

    /** Entra: the application was not found in the directory. */
    public const ENTRA_APP_NOT_FOUND = 'AADSTS700016';

    /** Entra: the application is disabled (an administrator withdrew it). */
    public const ENTRA_APP_DISABLED = 'AADSTS7000112';

    private function __construct(
        public bool $success,
        public ?FailureCategory $category,
        public ?string $statusClass,
        public ?string $code,
    ) {
    }

    /** The token endpoint issued an access token: the credential works. */
    public static function success(): self
    {
        return new self(true, null, null, null);
    }

    /**
     * A failed token exchange attributable to the credential or the transport.
     *
     * @param string|null $statusClass `4xx`, `5xx` or `none`; anything else becomes null
     * @param string|null $code a provider machine code; kept only when it is in {@see self::CODES}
     */
    public static function failure(FailureCategory $category, ?string $statusClass = null, ?string $code = null): self
    {
        if ($statusClass !== null && preg_match(CredentialHealthReport::STATUS_CLASS_PATTERN, $statusClass) !== 1) {
            $statusClass = null;
        }

        return new self(false, $category, $statusClass, $code !== null && in_array($code, self::CODES, true) ? $code : null);
    }

    /**
     * Whether this outcome is a transition the host must hear about at once ({@see CredentialRevokedEvent}):
     * the provider said the secret expired, or that the credential was withdrawn.
     */
    public function isTerminal(): bool
    {
        return $this->category === FailureCategory::Expired || $this->category === FailureCategory::Revoked;
    }
}
