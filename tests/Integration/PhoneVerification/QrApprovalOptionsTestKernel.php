<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\QrLogin\ChallengePlaceResolverInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The options of the QR approval (2.15.0): a maximum age of the sign-in, the SMS mode read at run time and the place of
 * the computer.
 */
final class QrApprovalOptionsTestKernel extends PhoneVerificationTestKernel
{
    public const NAME = 'qr-approval-options';

    protected const QR = [
        'approve_recent_sign_in' => 300,
        'approve_rate_limit'     => 0,
        'sms_step_up'            => ['mode_provider' => QrApprovalHostSettings::class],
    ];

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(QrApprovalHostSettings::class)->setPublic(true);
        $container->setAlias(ChallengePlaceResolverInterface::class, QrApprovalHostSettings::class)->setPublic(true);
    }
}
