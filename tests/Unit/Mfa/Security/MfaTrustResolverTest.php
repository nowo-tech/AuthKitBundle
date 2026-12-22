<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Mfa\Security;

use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\Mfa\Security\MfaTrustResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\ErrorHandler\DebugClassLoader;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolverInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function time;

/**
 * 2.15.1: the Symfony 8.2 recency methods of the trust resolver.
 */
final class MfaTrustResolverTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function recencyMethods(): iterable
    {
        yield 'recently' => ['isAuthenticatedRecently'];
        yield 'very recently' => ['isAuthenticatedVeryRecently'];
    }

    #[DataProvider('recencyMethods')]
    public function testAPendingSignInIsNeverRecent(string $method): void
    {
        $inner    = self::innerWithRecency(true);
        $resolver = new MfaTrustResolver($inner);

        self::assertFalse($resolver->{$method}(self::pending()));
        self::assertSame([], $inner->calls, 'The decorated resolver is not asked.');
    }

    #[DataProvider('recencyMethods')]
    public function testAnyOtherTokenIsAnsweredByTheDecoratedResolver(string $method): void
    {
        $token = self::fullToken();

        $granting = self::innerWithRecency(true);
        self::assertTrue((new MfaTrustResolver($granting))->{$method}($token));
        self::assertSame([[$method, $token]], $granting->calls);

        $denying = self::innerWithRecency(false);
        self::assertFalse((new MfaTrustResolver($denying))->{$method}($token));
        self::assertSame([[$method, $token]], $denying->calls);

        $none = self::innerWithRecency(false);
        self::assertFalse((new MfaTrustResolver($none))->{$method}());
        self::assertSame([[$method, null]], $none->calls);
    }

    #[DataProvider('recencyMethods')]
    #[IgnoreDeprecations]
    public function testADecoratedResolverWithoutTheMethodFailsClosed(string $method): void
    {
        $inner = new class implements AuthenticationTrustResolverInterface {
            public function isAuthenticated(?TokenInterface $token = null): bool
            {
                return true;
            }

            public function isRememberMe(?TokenInterface $token = null): bool
            {
                return false;
            }

            public function isFullFledged(?TokenInterface $token = null): bool
            {
                return true;
            }
        };

        $this->expectUserDeprecationMessageMatches('/Not implementing ".+::' . $method . '\(\)" is deprecated, .+ it is denied until then\./');

        self::assertFalse((new MfaTrustResolver($inner))->{$method}(self::fullToken()));
    }

    public function testTheOtherChecksAreUnchanged(): void
    {
        $resolver = new MfaTrustResolver(self::innerWithRecency(true));

        self::assertFalse($resolver->isFullFledged(self::pending()));
        self::assertTrue($resolver->isFullFledged(self::fullToken()));
        self::assertTrue($resolver->isAuthenticated(self::pending()));
        self::assertFalse($resolver->isRememberMe(self::pending()));
    }

    /**
     * Symfony 8.2 flags (through its DebugClassLoader) an implementation without the interface's `@method` methods;
     * before 8.2 the interface has none and nothing is reported either.
     */
    public function testNoMissingInterfaceMethodIsReported(): void
    {
        $loader = new DebugClassLoader(static function (): void {
        });
        $loader->checkAnnotations(new ReflectionClass(AuthenticationTrustResolverInterface::class), AuthenticationTrustResolverInterface::class);

        self::assertSame([], $loader->checkAnnotations(new ReflectionClass(MfaTrustResolver::class), MfaTrustResolver::class));
    }

    private static function pending(): MfaPendingToken
    {
        return new MfaPendingToken(self::fullToken(), 'main', 'default', 'password', MfaPendingToken::MODE_CHALLENGE, time());
    }

    private static function fullToken(): UsernamePasswordToken
    {
        return new UsernamePasswordToken(new InMemoryUser('member@example.com', null, ['ROLE_USER']), 'main', ['ROLE_USER']);
    }

    /**
     * A decorated resolver that already has the Symfony 8.2 methods and records its calls.
     */
    private static function innerWithRecency(bool $answer): RecencyAwareTrustResolver
    {
        return new RecencyAwareTrustResolver($answer);
    }
}
