<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The MFA kernel with `mfa.hash_secret` read from an env var that resolves to "" (2.14.3, audit ZNL-I4): the build
 * accepts the env value; at run time recovery codes and trusted devices are refused.
 */
final class MfaEmptyKeyTestKernel extends MfaTestKernel
{
    public const NAME = 'mfa-empty-key';

    protected const MFA = ['hash_secret' => '%env(AUTH_KIT_TEST_MFA_EMPTY_KEY)%'];

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->setParameter('env(AUTH_KIT_TEST_MFA_EMPTY_KEY)', '');
    }
}
