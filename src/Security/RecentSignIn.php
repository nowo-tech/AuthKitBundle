<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Security;

use Nowo\AuthKitBundle\Mfa\MfaEnrolment;
use Symfony\Component\HttpFoundation\Request;

use function is_int;

/**
 * Whether the session's last full sign-in is recent enough (2.15.0): `phone_verification.recent_sign_in` and
 * `qr_login.approve_recent_sign_in`. The time is written at every full sign-in ({@see MfaEnrolment::SIGNED_IN_AT}); a
 * remember-me session, and a session older than the feature, has none and is never recent.
 *
 * Stateless (worker safe).
 */
final class RecentSignIn
{
    /**
     * @codeCoverageIgnore Static helper: never instantiated
     */
    private function __construct()
    {
    }

    /**
     * @param int $seconds the maximum age of the sign-in
     * @param int $now the current time (Unix timestamp, the bundle's clock)
     */
    public static function within(Request $request, int $seconds, int $now): bool
    {
        $at = $request->hasSession() ? $request->getSession()->get(MfaEnrolment::SIGNED_IN_AT) : null;

        return is_int($at) && $now - $at <= $seconds;
    }
}
