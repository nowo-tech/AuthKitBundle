<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\DependencyInjection\Compiler;

use LogicException;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\MfaLockRequiredPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\PhoneVerificationNotifierPass;
use Nowo\AuthKitBundle\PhoneVerification\E164PhoneNumberCanonicalizer;
use Nowo\AuthKitBundle\PhoneVerification\NullPhoneVerificationNotifier;
use Nowo\AuthKitBundle\PhoneVerification\PhoneNumberCanonicalizerInterface;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The phone verification notifier default (2.12.0) and its lock requirement.
 */
final class PhoneVerificationNotifierPassTest extends TestCase
{
    public function testTheNullNotifierIsTheDefault(): void
    {
        $container = new ContainerBuilder();
        (new PhoneVerificationNotifierPass())->process($container);
        self::assertTrue($container->hasDefinition(NullPhoneVerificationNotifier::class));
        self::assertSame(NullPhoneVerificationNotifier::class, (string) $container->getAlias(PhoneVerificationNotifierInterface::class));
        self::assertSame(E164PhoneNumberCanonicalizer::class, (string) $container->getAlias(PhoneNumberCanonicalizerInterface::class));
    }

    public function testAnAliasedNotifierIsKept(): void
    {
        $container = new ContainerBuilder();
        $container->register('app.sms_notifier', NullPhoneVerificationNotifier::class);
        $container->setAlias(PhoneVerificationNotifierInterface::class, 'app.sms_notifier');
        (new PhoneVerificationNotifierPass())->process($container);
        self::assertSame('app.sms_notifier', (string) $container->getAlias(PhoneVerificationNotifierInterface::class));
        self::assertFalse($container->hasDefinition(NullPhoneVerificationNotifier::class));
    }

    public function testPhoneVerificationNeedsALockFactory(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('nowo_auth_kit.profiles', ['default' => ['phone_verification' => ['enabled' => true]]]);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('profiles.default.phone_verification requires symfony/lock');
        (new MfaLockRequiredPass())->process($container);
    }
}
