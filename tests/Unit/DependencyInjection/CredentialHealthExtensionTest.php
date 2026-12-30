<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\DependencyInjection;

use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialHealthReporter;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialSecretChangeListener;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\HealthReporterAutoconfigurationPass;
use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use Nowo\AuthKitBundle\SocialLogin\OAuth2Client;
use Nowo\AuthKitBundle\SocialLogin\Oidc\OidcClient;
use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * 2.16.0: `health.enabled` (default true) registers the recorder and the tagged reporter, with the AuthKit entities mapped.
 */
final class CredentialHealthExtensionTest extends TestCase
{
    public function testEnabledByDefault(): void
    {
        $container = $this->load(['doctrine' => ['register_mapping' => true]]);

        self::assertTrue($container->hasDefinition(SocialCredentialOutcomeRecorder::class));
        $reporter = $container->getDefinition(SocialCredentialHealthReporter::class);
        self::assertTrue($reporter->isAutoconfigured());
        self::assertTrue($reporter->isPublic());
        self::assertNull($reporter->getArgument('$manageRoute'));
        self::assertNull($reporter->getArgument('$manageRouteParameter'), 'provider, and id for enterprise SSO');
        self::assertSame(
            ['doctrine.event_listener' => [['event' => 'postPersist'], ['event' => 'postUpdate']]],
            $container->getDefinition(SocialCredentialSecretChangeListener::class)->getTags(),
        );
        self::assertArrayNotHasKey(CredentialHealthReporterInterface::class, $container->getAutoconfiguredInstanceof(), 'never registered by the extension: another bundle may do it too');
        (new HealthReporterAutoconfigurationPass())->process($container);
        (new HealthReporterAutoconfigurationPass())->process($container);
        self::assertSame([CredentialHealthReporterInterface::TAG => [[]]], $container->getAutoconfiguredInstanceof()[CredentialHealthReporterInterface::class]->getTags());
        foreach ([OAuth2Client::class, OidcClient::class] as $client) {
            $outcomes = $container->getDefinition($client)->getArgument('$outcomes');
            self::assertInstanceOf(Reference::class, $outcomes);
            self::assertSame(SocialCredentialOutcomeRecorder::class, (string) $outcomes);
        }
        // The private entity manager's registry, as every AuthKit store.
        self::assertSame('Nowo\\AuthKitBundle\\Doctrine\\AuthKitManagerRegistry', (string) $container->getDefinition(SocialCredentialOutcomeRecorder::class)->getArgument('$doctrine'));
        self::assertSame('Nowo\\AuthKitBundle\\Doctrine\\AuthKitManagerRegistry', (string) $reporter->getArgument('$doctrine'));
    }

    public function testManageRoute(): void
    {
        $reporter = $this->load(['doctrine' => ['register_mapping' => true], 'health' => ['manage_route' => 'admin_social_login_edit', 'manage_route_parameter' => 'id']])
            ->getDefinition(SocialCredentialHealthReporter::class);

        self::assertSame('admin_social_login_edit', $reporter->getArgument('$manageRoute'));
        self::assertSame('id', $reporter->getArgument('$manageRouteParameter'));
    }

    public function testAPathIsNotARouteName(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('health.manage_route must be a route name');

        $this->load(['doctrine' => ['register_mapping' => true], 'health' => ['manage_route' => '/admin/social']]);
    }

    public function testDisabledOrUnmappedRegistersNothing(): void
    {
        foreach ([['doctrine' => ['register_mapping' => true], 'health' => ['enabled' => false]], ['doctrine' => ['register_mapping' => false]]] as $config) {
            $container = $this->load($config);

            self::assertFalse($container->hasDefinition(SocialCredentialOutcomeRecorder::class));
            self::assertFalse($container->hasDefinition(SocialCredentialHealthReporter::class));
            (new HealthReporterAutoconfigurationPass())->process($container);
            self::assertArrayNotHasKey(CredentialHealthReporterInterface::class, $container->getAutoconfiguredInstanceof());
            self::assertArrayNotHasKey('$outcomes', $container->getDefinition(OAuth2Client::class)->getArguments());
        }
        self::assertTrue($this->load(['doctrine' => ['register_mapping' => true], 'health' => ['enabled' => false]])->hasDefinition(SocialCredentialSecretChangeListener::class), 'a new secret still clears the columns');
        self::assertFalse($this->load(['doctrine' => ['register_mapping' => false]])->hasDefinition(SocialCredentialSecretChangeListener::class));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new NowoAuthKitExtension())->load([['user_class' => 'App\\Entity\\User'] + $config], $container);

        return $container;
    }
}
