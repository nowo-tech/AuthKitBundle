<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle;

use Doctrine\Bundle\DoctrineBundle\DependencyInjection\Compiler\DoctrineOrmMappingsPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\AuthKitPortsPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\AvailabilityCheckersPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\ConflictResponsePass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\CsrfProtectionPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\EntityManagerOptionPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\HealthReporterAutoconfigurationPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\InvitationsPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\LoginLinkHandlerLocatorPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\LoginThrottleRequiredPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\MfaLockRequiredPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\MultiAccountPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\PhoneVerificationNotifierPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\PrivateEntityManagerPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\ProgrammaticLoginAuthenticatorPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\QrCodeGeneratorPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\RemovedPortsPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\SamlSharedClaimPoolPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\TwigPathsPass;
use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Symfony bundle for configurable login and registration flows.
 */
class NowoAuthKitBundle extends Bundle
{
    public const TRANSLATION_DOMAIN = 'NowoAuthKitBundle';

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new TwigPathsPass());
        $container->addCompilerPass(new QrCodeGeneratorPass());
        $container->addCompilerPass(new PhoneVerificationNotifierPass());
        $container->addCompilerPass(new LoginThrottleRequiredPass());
        $container->addCompilerPass(new LoginLinkHandlerLocatorPass());
        $container->addCompilerPass(new CsrfProtectionPass());
        $container->addCompilerPass(new MfaLockRequiredPass());
        $container->addCompilerPass(new SamlSharedClaimPoolPass());
        $container->addCompilerPass(new InvitationsPass());
        $container->addCompilerPass(new MultiAccountPass());
        $container->addCompilerPass(new ProgrammaticLoginAuthenticatorPass());
        $container->addCompilerPass(new AvailabilityCheckersPass());
        // 2.0 (XR-WF-M1): a service on a port interface removed in 2.0 fails the build: at 1000, while the loader errors
        // still sit on the definitions, and at 99, once the #[AsDecorator] / #[AsAlias] attributes are applied (100).
        // Then the ports themselves (after the autoconfiguration tags, before decorators).
        $container->addCompilerPass(new RemovedPortsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1000);
        $container->addCompilerPass(new RemovedPortsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 99);
        $container->addCompilerPass(new AuthKitPortsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 0);
        // 1.53.0 (REQ-RUNTIME-003): the commit ledger of the conflict answer, before DoctrineBundle reads doctrine.middleware.
        $container->addCompilerPass(new ConflictResponsePass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, ConflictResponsePass::PRIORITY);
        // 2.16.2: the tag of the credential health reporters, whose interface other bundles register too.
        $container->addCompilerPass(new HealthReporterAutoconfigurationPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, HealthReporterAutoconfigurationPass::PRIORITY);

        $entityDir = __DIR__ . '/Entity';
        if (is_dir($entityDir)) {
            $container->addCompilerPass(DoctrineOrmMappingsPass::createAttributeMappingDriver(
                ['Nowo\\AuthKitBundle\\Entity'],
                [$entityDir],
                [],
                NowoAuthKitExtension::MAPPING_ENABLED_PARAMETER,
            ));
        }
        // 1.46.0: doctrine.mapping_type xml maps the same tables from XML (enabled by its own parameter).
        $container->addCompilerPass(DoctrineOrmMappingsPass::createXmlMappingDriver(
            [__DIR__ . '/Resources/config/doctrine-xml' => 'Nowo\\AuthKitBundle\\Entity'],
            [],
            NowoAuthKitExtension::XML_MAPPING_ENABLED_PARAMETER,
        ));
        // 1.46.0 (audit NV-I3): the reset table is mapped only when a profile uses password_reset.storage: table, so the
        // migrations of the other hosts never gain it. Outside Entity/ on purpose (DoctrineBundle auto_mapping scans it).
        $container->addCompilerPass(DoctrineOrmMappingsPass::createAttributeMappingDriver(
            ['Nowo\\AuthKitBundle\\PasswordReset\\Entity'],
            [__DIR__ . '/PasswordReset/Entity'],
            [],
            NowoAuthKitExtension::PASSWORD_RESET_MAPPING_PARAMETER,
        ));
        $container->addCompilerPass(DoctrineOrmMappingsPass::createXmlMappingDriver(
            [__DIR__ . '/Resources/config/doctrine-xml-password-reset' => 'Nowo\\AuthKitBundle\\PasswordReset\\Entity'],
            [],
            NowoAuthKitExtension::PASSWORD_RESET_XML_MAPPING_PARAMETER,
        ));
        // 1.43.0 (audit LD-AK-M1): after the mapping passes, so the named manager's driver chain is complete.
        $container->addCompilerPass(new EntityManagerOptionPass());
        // 1.46.0: before DoctrineBundle's MiddlewaresPass (the rollback middleware of the private entity manager).
        $container->addCompilerPass(new PrivateEntityManagerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);
    }

    public function getContainerExtension(): ?ExtensionInterface
    {
        if (!$this->extension instanceof ExtensionInterface) {
            // @igor-ignore - Boot-time Symfony Bundle extension cache (not request state).
            $this->extension = new NowoAuthKitExtension();
        }

        $extension = $this->extension;

        /* @phpstan-ignore identical.alwaysFalse */
        return $extension === false ? null : $extension;
    }
}
