<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\DependencyInjection\Compiler;

use Nowo\AuthKitBundle\PhoneVerification\NullPhoneVerificationNotifier;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The phone verification notifier port (2.12.0): aliased to {@see NullPhoneVerificationNotifier} (never available)
 * unless the host or another bundle (nowo-tech/sms-kit-bundle) aliased or defined
 * {@see PhoneVerificationNotifierInterface}, whatever the bundle registration order.
 */
final class PhoneVerificationNotifierPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasAlias(PhoneVerificationNotifierInterface::class) || $container->hasDefinition(PhoneVerificationNotifierInterface::class)) {
            return;
        }
        if (!$container->hasDefinition(NullPhoneVerificationNotifier::class)) {
            $container->register(NullPhoneVerificationNotifier::class);
        }
        $container->setAlias(PhoneVerificationNotifierInterface::class, NullPhoneVerificationNotifier::class)->setPublic(true);
    }
}
