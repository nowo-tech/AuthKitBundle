<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * 2.14.2 (audit ZNL-L1): `webauthn.hash_secret` from an env var (`%env(AUTH_KIT_TEST_WEBAUTHN_KEY)%`, default
 * `webauthn-test-key`), so a test can make it resolve to an empty string after a reboot.
 */
final class WebauthnEmptyKeyTestKernel extends WebauthnTestKernel
{
    public const NAME = 'webauthn-empty-key';

    public const KEY_ENV = 'AUTH_KIT_TEST_WEBAUTHN_KEY';

    protected const WEBAUTHN = ['hash_secret' => '%env(AUTH_KIT_TEST_WEBAUTHN_KEY)%'];

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->setParameter('env(' . self::KEY_ENV . ')', 'webauthn-test-key');
        parent::configureContainer($container, $loader);
    }
}
