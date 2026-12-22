<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\DependencyInjection\Configuration;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Two profiles: the default one approves with an SMS code, `staff` (under `/staff`) with the session.
 */
final class QrTwoProfilesTestKernel extends PhoneVerificationTestKernel
{
    public const NAME = 'qr-two-profiles';

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        // Every route of the second profile: the default ones under /staff.
        $config = (new Processor())->processConfiguration(new Configuration(), [['user_class' => TestUser::class]]);
        $routes = [];
        foreach ($config['profiles']['default']['routes'] as $key => $route) {
            $routes[$key] = ['path' => '/staff' . $route['path'], 'name' => 'staff_' . $route['name']];
        }
        $container->loadFromExtension('nowo_auth_kit', ['profiles' => ['staff' => [
            'user_class' => TestUser::class,
            'qr_login'   => ['mode' => 'enabled', 'approve_requires' => 'session'],
            'routes'     => $routes,
        ]]]);
    }
}
