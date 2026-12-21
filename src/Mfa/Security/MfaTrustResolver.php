<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Mfa\Security;

use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Decorates Symfony's trust resolver (2.15.0): a sign-in that waits for its second step ({@see MfaPendingToken}) is not
 * a full one, so `IS_AUTHENTICATED_FULLY` and `IS_AUTHENTICATED_REMEMBERED` refuse it. `IS_AUTHENTICATED` stays true:
 * there is a user, whose first factor passed.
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
}
