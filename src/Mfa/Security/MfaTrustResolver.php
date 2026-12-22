<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Mfa\Security;

use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

use function get_debug_type;
use function method_exists;
use function trigger_deprecation;

/**
 * Decorates Symfony's trust resolver (2.15.0): a sign-in that waits for its second step ({@see MfaPendingToken}) is not
 * a full one, so `IS_AUTHENTICATED_FULLY` and `IS_AUTHENTICATED_REMEMBERED` refuse it. `IS_AUTHENTICATED` stays true:
 * there is a user, whose first factor passed.
 *
 * Since 2.15.1 it also answers the two methods Symfony 8.2 adds to the interface (`@method`, not implementing them is
 * deprecated): `IS_AUTHENTICATED_RECENTLY` and `IS_AUTHENTICATED_VERY_RECENTLY` refuse a pending sign-in too.
 *
 * Registered with a low decoration priority, so it is the outermost decorator: a host's own resolver keeps its rules for
 * every other token. Stateless (worker safe).
 */
final readonly class MfaTrustResolver implements AuthenticationTrustResolverInterface
{
    public function __construct(
        private AuthenticationTrustResolverInterface $inner,
    ) {
    }

    public function isAuthenticated(?TokenInterface $token = null): bool
    {
        return $this->inner->isAuthenticated($token);
    }

    public function isRememberMe(?TokenInterface $token = null): bool
    {
        return $this->inner->isRememberMe($token);
    }

    public function isFullFledged(?TokenInterface $token = null): bool
    {
        return !$token instanceof MfaPendingToken && $this->inner->isFullFledged($token);
    }

    /**
     * Symfony 8.2 `IS_AUTHENTICATED_RECENTLY`. A pending second step is never recent; any other token is answered by the
     * decorated resolver.
     *
     * Fail closed: when the decorated resolver does not implement the method (Symfony before 8.2, or a host decorator
     * written before it), the answer is `false` with the same deprecation Symfony's `AuthenticatedVoter` triggers for a
     * resolver without it ("denied until then"), naming the decorated class. Symfony before 8.2 has no such attribute,
     * so nothing calls it there. On 8.2 the voter sees this method and may ask for a new sign-in on a denial; with such
     * a host resolver every sign-in is still refused until it implements the method.
     */
    public function isAuthenticatedRecently(?TokenInterface $token = null): bool
    {
        return $this->delegateRecency('isAuthenticatedRecently', $token);
    }

    /**
     * Symfony 8.2 `IS_AUTHENTICATED_VERY_RECENTLY`: as {@see isAuthenticatedRecently()}, a pending second step is never
     * very recent and a decorated resolver without the method fails closed.
     */
    public function isAuthenticatedVeryRecently(?TokenInterface $token = null): bool
    {
        return $this->delegateRecency('isAuthenticatedVeryRecently', $token);
    }

    /**
     * @param 'isAuthenticatedRecently'|'isAuthenticatedVeryRecently' $method
     */
    private function delegateRecency(string $method, ?TokenInterface $token): bool
    {
        if ($token instanceof MfaPendingToken) {
            return false;
        }

        if (!method_exists($this->inner, $method)) {
            trigger_deprecation('symfony/security-core', '8.2', 'Not implementing "%s::%s()" is deprecated, the method will be added to the interface in 9.0; it is denied until then.', get_debug_type($this->inner), $method);

            return false;
        }

        return (bool) $this->inner->{$method}($token);
    }
}
