<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod;

use Symfony\Component\HttpFoundation\Request;

use function is_array;
use function is_string;

/**
 * Request and session markers of the sign-in methods (2.13.0). Everything lives on the request or in the visitor's
 * session, never on a service (FrankenPHP worker mode, kernel reset off).
 *
 * - {@see self::mark()}: an AuthKit controller names the method of the sign-in it is about to make (passkey, social,
 *   SSO, magic link), before `Security::login()`; form login and Symfony's login link are recognised by their
 *   authenticator instead.
 * - {@see self::flagAlternativeError()}: a refused passkey, social or SSO sign-in sends the visitor back to the sign-in
 *   page; the page opens the "More ways to sign in" disclosure once ({@see self::takeAlternativeError()}).
 *
 * @internal
 */
final class LastLoginMethod
{
    /** Request attribute: the method of the sign-in this request makes. */
    public const REQUEST_ATTRIBUTE = '_nowo_auth_kit_login_method';

    /** Request attribute: the method to write in the cookie on this response, and the signed-in identifier it is for. */
    public const QUEUED_ATTRIBUTE = '_nowo_auth_kit_login_method_queued';

    /** Session attribute: the method of a sign-in waiting for its second step (MFA). */
    public const PENDING_SESSION = '_nowo_auth_kit_login_method_pending';

    /** Session attribute: a refused sign-in of one of the alternatives (the disclosure opens once). */
    public const ALTERNATIVE_ERROR_SESSION = '_nowo_auth_kit_login_alternative_error';

    public static function mark(Request $request, ?string $key): void
    {
        $key = LoginMethodKey::normalize($key);
        if ($key === null) {
            $request->attributes->remove(self::REQUEST_ATTRIBUTE);

            return;
        }
        $request->attributes->set(self::REQUEST_ATTRIBUTE, $key);
    }

    public static function markedOn(Request $request): ?string
    {
        return LoginMethodKey::normalize($request->attributes->get(self::REQUEST_ATTRIBUTE));
    }

    public static function flagAlternativeError(Request $request): void
    {
        if ($request->hasSession()) {
            $request->getSession()->set(self::ALTERNATIVE_ERROR_SESSION, true);
        }
    }

    public static function takeAlternativeError(Request $request): bool
    {
        if (!$request->hasSession() || !$request->getSession()->has(self::ALTERNATIVE_ERROR_SESSION)) {
            return false;
        }

        return $request->getSession()->remove(self::ALTERNATIVE_ERROR_SESSION) === true;
    }

    /**
     * Queues the cookie of a completed sign-in on this request, bound to the identifier signed in, so a sign-in undone
     * before the response (a rolled-back social callback) writes nothing.
     */
    public static function queue(Request $request, string $key, string $identifier): void
    {
        $request->attributes->set(self::QUEUED_ATTRIBUTE, [$key, $identifier]);
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public static function queued(Request $request): ?array
    {
        $queued = $request->attributes->get(self::QUEUED_ATTRIBUTE);
        if (!is_array($queued) || !is_string($queued[1] ?? null)) {
            return null;
        }
        $key = LoginMethodKey::normalize($queued[0] ?? null);

        return $key === null ? null : [$key, $queued[1]];
    }
}
