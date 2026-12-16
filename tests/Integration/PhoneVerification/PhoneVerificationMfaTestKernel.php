<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The phone verification kernel with MFA on (2.12.0, audit ZKN-L-4): an account with a second factor never confirms
 * its password alone on the verification page.
 */
final class PhoneVerificationMfaTestKernel extends PhoneVerificationTestKernel
{
    public const NAME = 'phone-verification-mfa';

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('nowo_auth_kit', ['mfa' => ['enabled' => true, 'issuer' => 'Acme', 'require_encryption' => false]]);
    }
}
