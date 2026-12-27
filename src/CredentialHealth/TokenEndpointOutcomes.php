<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Nowo\CredentialHealthContract\FailureCategory;

use function in_array;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;
use function reset;

/**
 * 2.16.0 (credential health): classifies the answer of a token endpoint to an authorization-code exchange. Reads the
 * status code, the RFC 6749 `error` code and Microsoft Entra ID's numeric `error_codes` (or the `AADSTS<n>` the
 * `error_description` starts with) only; the description text itself is never kept or logged.
 *
 * - `AADSTS7000222` (the application's client secret expired) → expired;
 * - `AADSTS7000112` (the application was disabled) → revoked;
 * - `AADSTS7000215`, `invalid_client`, `unauthorized_client`, `invalid_grant`, a 401 → auth;
 * - `AADSTS700016` (application not found) → other;
 * - 429 → quota; 5xx, `server_error`, `temporarily_unavailable` → transport; anything else → other.
 *
 * Stateless.
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final class TokenEndpointOutcomes
{
    /** No usable answer (DNS, TLS, timeout, connection reset): status class `none`. */
    public static function transport(): SocialCredentialOutcome
    {
        return SocialCredentialOutcome::failure(FailureCategory::Transport, 'none');
    }

    /**
     * The answer of a token endpoint that did not issue an access token.
     *
     * @param array<mixed> $data the decoded JSON body ([] when it was not JSON)
     */
    public static function failure(int $status, array $data): SocialCredentialOutcome
    {
        $statusClass = $status >= 100 && $status <= 599 ? (int) ($status / 100) . 'xx' : null;
        $error       = is_string($data['error'] ?? null) ? $data['error'] : null;
        $entra       = self::entraCode($data);
        $code        = $entra !== null && in_array($entra, SocialCredentialOutcome::CODES, true) ? $entra : $error;

        $category = match (true) {
            $entra === SocialCredentialOutcome::ENTRA_SECRET_EXPIRED                                            => FailureCategory::Expired,
            $entra === SocialCredentialOutcome::ENTRA_APP_DISABLED                                              => FailureCategory::Revoked,
            $entra === SocialCredentialOutcome::ENTRA_INVALID_SECRET                                            => FailureCategory::Auth,
            $entra === SocialCredentialOutcome::ENTRA_APP_NOT_FOUND                                             => FailureCategory::Other,
            $status === 429                                                                                     => FailureCategory::Quota,
            $status >= 500, in_array($error, ['server_error', 'temporarily_unavailable'], true)                 => FailureCategory::Transport,
            $status === 401, in_array($error, ['invalid_client', 'unauthorized_client', 'invalid_grant'], true) => FailureCategory::Auth,
            default                                                                                             => FailureCategory::Other,
        };

        return SocialCredentialOutcome::failure($category, $statusClass, $code);
    }

    /**
     * `AADSTS<n>` from Entra's `error_codes` (first entry), else from the start of `error_description`; null otherwise.
     *
     * @param array<mixed> $data
     */
    private static function entraCode(array $data): ?string
    {
        $codes = $data['error_codes'] ?? null;
        if (is_array($codes) && $codes !== []) {
            $first = reset($codes);
            if (is_int($first) && $first > 0) {
                return 'AADSTS' . $first;
            }
        }
        $description = $data['error_description'] ?? null;
        if (is_string($description) && preg_match('/^(AADSTS\d{5,8})\b/', $description, $match) === 1) {
            return $match[1];
        }

        return null;
    }
}
