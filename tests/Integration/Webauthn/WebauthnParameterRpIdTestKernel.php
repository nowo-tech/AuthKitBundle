<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * 2.14.2 (audit ZNL-I2): an invalid `webauthn.rp_id` given through a `%parameter%` is still refused when the container
 * is built (only `%env()%` values are left for run time).
 */
final class WebauthnParameterRpIdTestKernel extends WebauthnTestKernel
{
    public const NAME = 'webauthn-parameter-rp-id';

    protected const WEBAUTHN = ['rp_id' => '%app.webauthn_rp_id%'];

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->setParameter('app.webauthn_rp_id', 'https://Login.Example.com');
        parent::configureContainer($container, $loader);
    }
}
