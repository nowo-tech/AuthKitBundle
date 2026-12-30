<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Health;

use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Another bundle with credential health on: it registers the contract's reporter interface for autoconfiguration in its
 * extension, or in a compiler pass.
 */
final class OtherKitBundle extends Bundle implements CompilerPassInterface
{
    public function __construct(private readonly bool $inPass)
    {
    }

    public function build(ContainerBuilder $container): void
    {
        if ($this->inPass) {
            $container->addCompilerPass($this, PassConfig::TYPE_BEFORE_OPTIMIZATION, 200);
        }
    }

    public function getContainerExtension(): ExtensionInterface
    {
        return new OtherKitExtension(!$this->inPass);
    }

    public function process(ContainerBuilder $container): void
    {
        $definition = $container->registerForAutoconfiguration(CredentialHealthReporterInterface::class);
        if (!$definition->hasTag(CredentialHealthReporterInterface::TAG)) {
            $definition->addTag(CredentialHealthReporterInterface::TAG);
        }
    }
}
