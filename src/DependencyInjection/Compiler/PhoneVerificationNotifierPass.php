<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\DependencyInjection\Compiler;

use Nowo\AuthKitBundle\PhoneVerification\E164PhoneNumberCanonicalizer;
use Nowo\AuthKitBundle\PhoneVerification\NullPhoneVerificationNotifier;
use Nowo\AuthKitBundle\PhoneVerification\PhoneNumberCanonicalizerInterface;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The phone verification notifier port (2.12.0): aliased to {@see NullPhoneVerificationNotifier} (never available)
 * unless the host or another bundle (nowo-tech/sms-kit-bundle) aliased or defined
 * {@see PhoneVerificationNotifierInterface}, whatever the bundle registration order. Likewise the number canonicalizer
 * port {@see PhoneNumberCanonicalizerInterface} defaults to {@see E164PhoneNumberCanonicalizer}.
 */
final class PhoneVerificationNotifierPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        self::default($container, PhoneVerificationNotifierInterface::class, NullPhoneVerificationNotifier::class);
        self::default($container, PhoneNumberCanonicalizerInterface::class, E164PhoneNumberCanonicalizer::class);
    }

    private static function default(ContainerBuilder $container, string $port, string $default): void
    {
        if ($container->hasAlias($port) || $container->hasDefinition($port)) {
            return;
        }
        if (!$container->hasDefinition($default)) {
            $container->register($default);
        }
        $container->setAlias($port, $default)->setPublic(true);
    }
}
