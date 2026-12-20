<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\EnvValues;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;

/**
 * A host extension registered after AuthKit's whose prepend adds a parameter (the env placeholder prefix of a bag
 * depends on the parameters it holds; the 2.14.1 trigger).
 */
final class PrependingHostExtension extends Extension implements PrependExtensionInterface
{
    public function prepend(ContainerBuilder $container): void
    {
        $container->setParameter('env_values_test.prepended', true);
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
    }

    public function getAlias(): string
    {
        return 'env_values_test';
    }
}
