<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\SocialLogin\Oidc;

use JsonException;
use Psr\Log\LoggerInterface;
use RuntimeException;

use function count;
use function explode;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function mb_strtolower;
use function preg_match;
use function sprintf;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Whether Microsoft asserts ownership of the e-mail address of a built-in `microsoft` sign-in (2.12.1, AK-MS-VERIFIED).
 *
 * The Microsoft userinfo endpoint never sends `email_verified`, and the `email` of a work or school account is an
 * attribute the tenant administrator can set to any address, unverified. So the address is never trusted on its own:
 * the decision comes from the ID token of the token response, verified by {@see IdTokenValidator} (signature with a key
 * of Microsoft's JWKS, `iss` equal to the issuer of the token's own `tid`, `aud` the client id, `exp` / `iat` / `nbf`,
 * and the nonce sent with the authorization request). The address is verified only when the validated token
 *
 * - comes from the consumer tenant {@see self::CONSUMER_TENANT} (personal accounts, whose address was verified by
 *   Microsoft; that tenant has no guests), or
 * - carries `xms_edov: true` (a JSON boolean; "email domain owner verified", an optional claim of the application
 *   registration) and is not a guest's (audit ZMV-L2): no `acct` 1, and no `idp` other than `iss`. The resource tenant
 *   administrator can edit a guest's address, and Microsoft does not say whether `xms_edov` follows that edit.
 *
 * Anything else (no ID token, no nonce stored with the state, a token that does not validate, no `email` claim) leaves
 * the verification unknown, and a validated token without either signal makes it false. The address is always the
 * token's `email` claim, never a user principal name. A validated token about another subject, or with another address
 * than the profile (its `email`, `mail` or, with neither, `userPrincipalName`), refuses the sign-in.
 *
 * Stateless: everything is resolved per call, the keys through the cache pool (REQ-RUNTIME-002).
 */
final class MicrosoftEmailVerifier
{
    /** The tenant of personal Microsoft accounts. */
    public const CONSUMER_TENANT = '9188040d-6c67-4c5b-b112-36a304b66dad';

    /** Microsoft's signing keys for every tenant (the `jwks_uri` of the multi-tenant discovery document). */
    public const JWKS_URI = 'https://login.microsoftonline.com/common/discovery/v2.0/keys';

    /** The v2.0 issuer of one tenant; the multi-tenant discovery document publishes it with a `{tenantid}` placeholder. */
    public const ISSUER_FORMAT = 'https://login.microsoftonline.com/%s/v2.0';

    /**
     * @param LoggerInterface|null $logger 2.12.2 (audit ZMV-I3): a token that does not validate is logged with its
     *                                     reason only, never the token or its claims
     */
    public function __construct(
        private readonly IdTokenValidator $validator,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param string|null $idToken the `id_token` of the token response
     * @param string|null $nonce the nonce stored with the state of this authorization
     * @param array<string, mixed> $userinfo the userinfo answer (the OpenID Connect userinfo, or a directory profile
     *                                       with `id`, `mail` and `userPrincipalName` when the host points there)
     *
     * @throws RuntimeException when a validated token names another subject, or another address than the profile's
     *                          `email`, `mail` or (with neither) `userPrincipalName`
     *
     * @return array{email: string, verified: bool}|null the token's address and its verification, or null when unknown
     */
    public function verify(string $clientId, ?string $idToken, ?string $nonce, array $userinfo): ?array
    {
        if ($idToken === null || $idToken === '' || $nonce === null || $nonce === '') {
            return null;
        }
        $tenant = $this->tenantOf($idToken);
        if ($tenant === null) {
            return null;
        }

        try {
            $claims = $this->validator->validate(
                $idToken,
                new OidcProviderMetadata(sprintf(self::ISSUER_FORMAT, $tenant), '', '', self::JWKS_URI, null),
                $clientId,
                $nonce,
                // 2.13.0 (audit ZMV-v, I1): a consumer token is signed by a consumer key only (its issuer written out),
                // never by a work key whose `{tenantid}` issuer the consumer `tid` would fill in.
                $tenant === self::CONSUMER_TENANT ? sprintf(self::ISSUER_FORMAT, self::CONSUMER_TENANT) : null,
            );
        } catch (OidcException $exception) {
            $this->logger?->warning('AuthKit could not validate the Microsoft ID token ({reason}); the e-mail stays unverified.', ['reason' => $exception->reason]);

            return null;
        }
        // `$tenant` is the signed `tid`: the validator required `iss` to be this tenant's issuer, over the same payload.
        // The OpenID Connect userinfo names the token's `sub`; a directory profile names the object id (`oid`). Looked up
        // in the order OAuth2Client reads the profile id (audit ZMV-I5), so the subject checked is the one linked.
        $subject = $this->first($userinfo, ['id', 'sub', 'oid']);
        if ($subject === null || ($subject !== ($claims['sub'] ?? null) && $subject !== ($claims['oid'] ?? null))) {
            throw new RuntimeException('The Microsoft ID token subject is not the userinfo subject.');
        }

        $tokenEmail = $this->first($claims, ['email']);
        if ($tokenEmail === null) {
            return null;
        }
        // A user principal name is a sign-in name, never an address on its own: it is only compared, so a profile that
        // names another account than the token is refused.
        $profileAddress = $this->first($userinfo, ['email', 'mail']) ?? $this->first($userinfo, ['userPrincipalName']);
        if ($profileAddress !== null && mb_strtolower($profileAddress) !== mb_strtolower($tokenEmail)) {
            throw new RuntimeException('The Microsoft ID token e-mail is not the address of the userinfo profile.');
        }

        // `xms_edov`: only a JSON boolean (a string or a number is not the claim Microsoft documents, so it proves
        // nothing), and never for a guest.
        $verified = $tenant === self::CONSUMER_TENANT
            || (($claims['xms_edov'] ?? null) === true && !$this->isGuest($claims));

        return ['email' => $tokenEmail, 'verified' => $verified];
    }

    /**
     * A B2B guest of the token's tenant: the optional `acct` claim is 1, or `idp` (the home identity provider, emitted
     * when it differs from the issuer) names another provider than `iss`.
     *
     * @param array<string, mixed> $claims
     */
    private function isGuest(array $claims): bool
    {
        if (in_array($claims['acct'] ?? null, [1, '1'], true)) {
            return true;
        }
        $idp = $claims['idp'] ?? null;

        return $idp !== null && $idp !== ($claims['iss'] ?? null);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $keys
     */
    private function first(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /**
     * The `tid` of the (not yet verified) payload, when it is a tenant id: it only chooses the issuer the validator
     * then requires, so a forged one fails there.
     */
    private function tenantOf(string $idToken): ?string
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }
        $json = Base64Url::decode($parts[1]);
        if ($json === null) {
            return null;
        }

        try {
            $payload = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
        $tenant = is_array($payload) ? ($payload['tid'] ?? null) : null;

        return is_string($tenant) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $tenant) === 1 ? $tenant : null;
    }
}
