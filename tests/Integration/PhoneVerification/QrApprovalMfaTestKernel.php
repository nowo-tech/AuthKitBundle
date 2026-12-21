<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * QR approval with an SMS code on a profile with MFA whose host lets the approve page run while the second step is
 * pending (`mfa.allowed_routes`): the page itself must refuse.
 */
final class QrApprovalMfaTestKernel extends PhoneVerificationTestKernel
{
    public const NAME = 'qr-approval-mfa';

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('nowo_auth_kit', ['mfa' => [
            'enabled'            => true,
            'issuer'             => 'Acme',
            'require_encryption' => false,
            'allowed_routes'     => ['nowo_auth_kit_qr_login_approve'],
        ]]);
    }
}
