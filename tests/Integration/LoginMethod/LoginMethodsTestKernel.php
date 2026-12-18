<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\LoginMethod;

use Nowo\AuthKitBundle\Tests\Integration\Oidc\OidcTestKernel;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function sys_get_temp_dir;

/**
 * The OpenID Connect kernel with the 2.13.0 sign-in page options: alternatives collapsed and the last sign-in method
 * cookie, allowed by {@see PreferencesCookieConsent}.
 */
final class LoginMethodsTestKernel extends OidcTestKernel
{
    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/login-methods-' . $this->environment . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/login-methods-' . $this->environment . '/log';
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('nowo_auth_kit', [
            'login' => [
                'alternatives' => 'collapsed',
                'last_method'  => ['enabled' => true, 'consent' => PreferencesCookieConsent::class, 'ttl' => 86400],
            ],
        ]);
        $container->register(PreferencesCookieConsent::class);
    }
}
