<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\SocialLogin\Oidc;

use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

use function is_string;
use function json_encode;
use function openssl_sign;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const OPENSSL_ALGO_SHA256;

/**
 * Sign in with Apple's client secret (2.3.0): a short-lived ES256 JWT signed with the team's private key (the `.p8`
 * file from the Apple developer account, stored PEM-encoded as the credential's client secret, encrypted at rest).
 *
 * Header `{alg: ES256, kid: <key_id>}`; claims `iss` = team id, `iat` = now, `exp` = now + 5 minutes (Apple allows up to
 * six months; a fresh one per token request keeps a leaked one short-lived), `aud` = https://appleid.apple.com,
 * `sub` = the Services ID (client id). Built per call; nothing is kept. The key never reaches a message or a log.
 *
 * 2.16.4: the stored key goes through {@see ApplePrivateKey::normalise()} first, so a PEM whose line breaks a form
 * field dropped or mangled still signs.
 */
final class AppleClientSecret
{
    public const LIFETIME = 300;

    public function __construct(
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @throws OidcException when the stored key is not a P-256 private key
     */
    public function generate(string $teamId, string $keyId, string $clientId, #[SensitiveParameter] string $privateKeyPem): string
    {
        try {
            $key = ApplePrivateKey::load($privateKeyPem);
        } catch (InvalidArgumentException $e) {
            // The previous exception carries the precise, fixed reason (never the key).
            throw new OidcException(OidcException::REASON_CLIENT_SECRET, 'the Apple client secret must be the PEM of the P-256 private key (.p8) of the Sign in with Apple key.', $e);
        }

        $now     = $this->clock->now()->getTimestamp();
        $header  = Base64Url::encode(json_encode(['alg' => 'ES256', 'kid' => $keyId], JSON_THROW_ON_ERROR));
        $payload = Base64Url::encode(json_encode([
            'iss' => $teamId,
            'iat' => $now,
            'exp' => $now + self::LIFETIME,
            'aud' => OidcProviderCatalog::APPLE_ISSUER,
            'sub' => $clientId,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        $der = '';
        openssl_sign($header . '.' . $payload, $der, $key, OPENSSL_ALGO_SHA256);
        $signature = JwkConverter::derToJose(is_string($der) ? $der : '', 32);
        if ($signature === null) {
            throw new OidcException(OidcException::REASON_CLIENT_SECRET, 'the Apple client secret could not be signed.'); // @codeCoverageIgnore
        }

        return $header . '.' . $payload . '.' . Base64Url::encode($signature);
    }
}
