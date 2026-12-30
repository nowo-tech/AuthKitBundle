<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Health;

use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

/**
 * The extension of another bundle that registers the credential-health contract's reporter interface for
 * autoconfiguration while it loads (when asked to): ContainerBuilder::merge() refuses a second extension that does it.
 */
final class OtherKitExtension extends Extension
{
    public function __construct(private readonly bool $registers)
    {
    }

    public function getAlias(): string
    {
        return 'other_kit';
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        if ($this->registers) {
            $container->registerForAutoconfiguration(CredentialHealthReporterInterface::class)->addTag(CredentialHealthReporterInterface::TAG);
        }
    }
}
