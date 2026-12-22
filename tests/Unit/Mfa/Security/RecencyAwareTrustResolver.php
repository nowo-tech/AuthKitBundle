<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Mfa\Security;

use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * A decorated trust resolver that already has the Symfony 8.2 recency methods and records their calls.
 */
final class RecencyAwareTrustResolver implements AuthenticationTrustResolverInterface
{
    /** @var list<array{string, ?TokenInterface}> */
    public array $calls = [];

    public function __construct(private readonly bool $answer)
    {
    }

    public function isAuthenticated(?TokenInterface $token = null): bool
    {
        return $token instanceof TokenInterface;
    }

    public function isRememberMe(?TokenInterface $token = null): bool
    {
        return false;
    }

    public function isFullFledged(?TokenInterface $token = null): bool
    {
        return $token instanceof TokenInterface;
    }

    public function isAuthenticatedRecently(?TokenInterface $token = null): bool
    {
        $this->calls[] = ['isAuthenticatedRecently', $token];

        return $this->answer;
    }

    public function isAuthenticatedVeryRecently(?TokenInterface $token = null): bool
    {
        $this->calls[] = ['isAuthenticatedVeryRecently', $token];

        return $this->answer;
    }
}
