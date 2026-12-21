<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * A host's own decorator of the trust resolver with rules of its own: every token is fully signed in.
 */
final readonly class HostTrustResolver implements AuthenticationTrustResolverInterface
{
    public function __construct(private AuthenticationTrustResolverInterface $inner)
    {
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
        return $token instanceof TokenInterface;
    }
}
