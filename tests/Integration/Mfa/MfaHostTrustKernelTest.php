<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Nowo\AuthKitBundle\Mfa\Security\MfaTrustResolver;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * 2.15.0: a host's own trust resolver keeps its rules for every token but the one that waits for its second step.
 */
final class MfaHostTrustKernelTest extends MfaPendingTrustKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return MfaHostTrustTestKernel::class;
    }

    public function testAPermissiveHostResolverDoesNotCompleteAPendingSignIn(): void
    {
        $this->pendingMember();
        self::assertSame(self::PENDING, $this->checks());

        $resolver = self::getContainer()->get('security.authentication.trust_resolver');
        self::assertInstanceOf(AuthenticationTrustResolverInterface::class, $resolver);
        self::assertInstanceOf(MfaTrustResolver::class, $resolver, 'Around the host decorator.');
        self::assertTrue($resolver->isFullFledged(new UsernamePasswordToken($this->user('member@example.com'), 'main')));
        self::assertFalse($resolver->isFullFledged());
    }
}
