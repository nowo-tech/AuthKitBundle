<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\CredentialHealth;

use Nowo\AuthKitBundle\Tests\Integration\Kernel\AuthKitTestKernel;
use Nowo\AuthKitBundle\Tests\Support\Health\HostReporter;
use Nowo\AuthKitBundle\Tests\Support\Health\OtherKitBundle;
use Nowo\AuthKitBundle\Tests\Support\Health\ReporterCollector;
use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function str_contains;
use function sys_get_temp_dir;

/**
 * 2.16.2: the auth pages kernel with another bundle that registers the credential-health contract's reporter interface,
 * and a collector of the host. The environment says how: `off` (AuthKit's health off), `extension` / `pass` (where the
 * other bundle registers it), `first` / `last` (its place among the bundles).
 */
final class SeveralKitsTestKernel extends AuthKitTestKernel
{
    public function registerBundles(): iterable
    {
        $other = str_contains($this->environment, 'extension') || str_contains($this->environment, 'pass')
            ? [new OtherKitBundle(str_contains($this->environment, 'pass'))]
            : [];
        if (str_contains($this->environment, 'first')) {
            yield from $other;
        }
        yield from parent::registerBundles();
        if (str_contains($this->environment, 'last')) {
            yield from $other;
        }
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/several-kits/' . $this->environment . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/several-kits/' . $this->environment . '/log';
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('nowo_auth_kit', ['health' => ['enabled' => !str_contains($this->environment, 'off')]]);
        $container->register('host.autoconfigured', HostReporter::class)->setAutoconfigured(true);
        $container->register('host.tagged_too', HostReporter::class)->setAutoconfigured(true)->addTag(CredentialHealthReporterInterface::TAG);
        $container->register('host.not_autoconfigured', HostReporter::class);
        $container->register('host.collector', ReporterCollector::class)
            ->setArguments([new TaggedIteratorArgument(CredentialHealthReporterInterface::TAG, needsIndexes: true)])
            ->setPublic(true);
    }
}
