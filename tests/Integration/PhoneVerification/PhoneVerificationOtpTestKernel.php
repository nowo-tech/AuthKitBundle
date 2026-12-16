<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\OtpInputBundle\NowoOtpInputBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The phone verification kernel with nowo-tech/otp-input-bundle and `otp_input.enabled` (2.12.0): the verification
 * and SMS step-up codes render as OTP boxes; the host re-authenticates through its own route.
 */
final class PhoneVerificationOtpTestKernel extends PhoneVerificationTestKernel
{
    public const NAME = 'phone-verification-otp';

    protected const PHONE = ['reauth_route' => 'kernel_home'];

    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new NowoOtpInputBundle();
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('nowo_auth_kit', ['otp_input' => ['enabled' => true]]);
    }
}
