<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\AuthKitTestKernel;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function sys_get_temp_dir;

/**
 * The auth pages kernel with phone verification (2.12.0): remember-me, switch_user, QR sign-in approved with an SMS
 * code, a capturing notifier, a named per-IP limiter and a mock clock.
 */
class PhoneVerificationTestKernel extends AuthKitTestKernel
{
    public const NAME = 'phone-verification';

    /** @var array<string, mixed> extra `phone_verification` keys */
    protected const PHONE = [];

    /** @var array<string, mixed> extra `qr_login` keys */
    protected const QR = [];

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/' . static::NAME . '-' . $this->environment . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/' . static::NAME . '-' . $this->environment . '/log';
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('framework', [
            'lock'         => 'flock',
            'rate_limiter' => ['phone_ip' => ['policy' => 'fixed_window', 'limit' => 100, 'interval' => '1 hour']],
        ]);
        $container->loadFromExtension('nowo_auth_kit', [
            'remember_me'        => ['enabled' => true],
            'qr_login'           => static::QR + ['mode' => 'enabled', 'approve_requires' => 'sms_code'],
            'phone_verification' => static::PHONE + ['enabled' => true, 'limiters' => ['per_ip' => 'phone_ip']],
        ]);
        $container->loadFromExtension('security', [
            'firewalls' => ['main' => [
                'remember_me' => ['secret' => 'auth-kit-test', 'remember_me_parameter' => 'login_form[_remember_me]'],
                'switch_user' => true,
            ]],
            'role_hierarchy' => ['ROLE_SUPPORT' => ['ROLE_ALLOWED_TO_SWITCH']],
        ]);
        $container->register(CapturingPhoneVerificationNotifier::class)->setPublic(true);
        $container->setAlias(PhoneVerificationNotifierInterface::class, CapturingPhoneVerificationNotifier::class)->setPublic(true);
    }

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->register(MockClock::class)->setArguments(['2026-12-15 10:00:00'])->setPublic(true);
        $container->setAlias(ClockInterface::class, MockClock::class)->setPublic(true);
        $container->setAlias('clock', MockClock::class)->setPublic(true);
    }
}
