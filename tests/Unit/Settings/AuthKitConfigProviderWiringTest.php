<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Settings;

use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\AuthKitSettingsSection;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use Nowo\AuthKitBundle\Settings\InstanceSettingsAuthKitConfigProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

/**
 * 2.11 (REQ-RUNTIME-004 rules 2 and 4): the port is aliased to the configured provider by default, to the Instance
 * Settings provider when the host opts in, and a host overrides it by alias only.
 */
final class AuthKitConfigProviderWiringTest extends TestCase
{
    public function testTheDefaultAliasIsTheConfiguredProvider(): void
    {
        $container = $this->load([]);

        self::assertSame('config', $container->getParameter('nowo_auth_kit.runtime_settings.source'));
        self::assertSame(ConfiguredAuthKitConfigProvider::class, (string) $container->getAlias(AuthKitConfigProviderInterface::class));
        self::assertTrue($container->getAlias(AuthKitConfigProviderInterface::class)->isPublic());
        self::assertFalse($container->hasDefinition(InstanceSettingsAuthKitConfigProvider::class));
        self::assertFalse($container->hasDefinition(AuthKitSettingsSection::class));
        self::assertSame(['%nowo_auth_kit.http_client.timeout%', '%nowo_auth_kit.http_client.max_duration%'], [
            $container->getDefinition(ConfiguredAuthKitConfigProvider::class)->getArgument(1),
            $container->getDefinition(ConfiguredAuthKitConfigProvider::class)->getArgument(2),
        ]);
    }

    public function testInstanceSettingsNeedsTheBundle(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('NowoInstanceSettingsBundle is not registered');

        $this->load(['runtime_settings' => ['source' => 'instance_settings']], []);
    }

    public function testInstanceSettingsRegistersTheProviderAndTheSection(): void
    {
        $container = $this->load(['runtime_settings' => ['source' => 'instance_settings']], ['NowoInstanceSettingsBundle' => 'Nowo\\InstanceSettingsBundle\\NowoInstanceSettingsBundle']);

        self::assertSame(InstanceSettingsAuthKitConfigProvider::class, (string) $container->getAlias(AuthKitConfigProviderInterface::class));
        $provider = $container->getDefinition(InstanceSettingsAuthKitConfigProvider::class);
        self::assertEquals(new Reference(ConfiguredAuthKitConfigProvider::class), $provider->getArgument(1));
        self::assertSame('default', $provider->getArgument(2));
        self::assertTrue($container->getDefinition(AuthKitSettingsSection::class)->hasTag('nowo_instance_settings.section'));
    }

    public function testInstanceSettingsAcceptsTheExtensionWithoutKernelBundles(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new class extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'nowo_instance_settings';
            }
        });
        (new NowoAuthKitExtension())->load([['user_class' => 'App\\Entity\\User', 'runtime_settings' => ['source' => 'instance_settings']]], $container);

        self::assertSame(InstanceSettingsAuthKitConfigProvider::class, (string) $container->getAlias(AuthKitConfigProviderInterface::class));
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, string>|null $bundles
     */
    private function load(array $config, ?array $bundles = null): ContainerBuilder
    {
        $container = new ContainerBuilder();
        if ($bundles !== null) {
            $container->setParameter('kernel.bundles', $bundles);
        }
        (new NowoAuthKitExtension())->load([['user_class' => 'App\\Entity\\User'] + $config], $container);

        return $container;
    }
}
