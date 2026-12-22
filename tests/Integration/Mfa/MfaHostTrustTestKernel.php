<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The same with a host decorator of the trust resolver ({@see HostTrustResolver}).
 */
final class MfaHostTrustTestKernel extends MfaAllowedRoutesTestKernel
{
    public const NAME = 'mfa-host-trust';

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(HostTrustResolver::class)
            ->setDecoratedService('security.authentication.trust_resolver')
            ->setArguments([new Reference('.inner')]);
    }
}
