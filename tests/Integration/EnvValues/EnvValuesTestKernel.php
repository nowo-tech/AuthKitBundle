<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\EnvValues;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;
use Nowo\AuthKitBundle\Tests\Integration\MultiAccount\MultiAccountTestKernel;
use Nowo\AuthKitBundle\Tests\Integration\PhoneVerification\CapturingPhoneVerificationNotifier;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * 2.14.3: every key whose format check moved from the configuration tree to `load()` read from an env var without a
 * default (Symfony validated such a value as the empty fixture, so each of them failed the container build), with
 * MFA, multi-account and phone verification enabled. A host extension whose prepend adds a parameter runs after
 * AuthKit's, as in a real host application.
 */
class EnvValuesTestKernel extends MultiAccountTestKernel
{
    public const NAME = 'env-values';

    /** Env var => the value the tests give it. */
    public const ENV = [
        'AUTH_KIT_TEST_MFA_KEY'        => 'mfa-env-key',
        'AUTH_KIT_TEST_MFA_ROLE'       => 'ROLE_SUPPORT',
        'AUTH_KIT_TEST_VAULT_KEY'      => 'vault-env-key',
        'AUTH_KIT_TEST_PHONE_KEY'      => 'phone-env-key',
        'AUTH_KIT_TEST_INVITE_ROLE'    => 'ROLE_EDITOR',
        'AUTH_KIT_TEST_INVITE_BASE'    => 'ROLE_MEMBER',
        'AUTH_KIT_TEST_TOKEN_FIELD'    => 'passwordResetToken',
        'AUTH_KIT_TEST_EXPIRES_FIELD'  => 'passwordResetExpiresAt',
        'AUTH_KIT_TEST_PASSWORD_FIELD' => 'password',
        'AUTH_KIT_TEST_HTTP_TIMEOUT'   => '4.5',
        'AUTH_KIT_TEST_HTTP_TOTAL'     => '12',
        'AUTH_KIT_TEST_OIDC_ALGORITHM' => 'ES256',
    ];

    protected const MFA = [
        'hash_secret'    => '%env(AUTH_KIT_TEST_MFA_KEY)%',
        'required_roles' => ['ROLE_ADMIN', '%env(AUTH_KIT_TEST_MFA_ROLE)%'],
    ];

    protected const MULTI_ACCOUNT = ['hash_secret' => '%env(AUTH_KIT_TEST_VAULT_KEY)%'];

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('framework', ['rate_limiter' => ['phone_ip' => ['policy' => 'fixed_window', 'limit' => 100, 'interval' => '1 hour']]]);
        $container->loadFromExtension('nowo_auth_kit', [
            'phone_verification' => ['enabled' => true, 'limiters' => ['per_ip' => 'phone_ip'], 'hash_secret' => '%env(AUTH_KIT_TEST_PHONE_KEY)%'],
            'invitations'        => ['roles' => ['%env(AUTH_KIT_TEST_INVITE_ROLE)%'], 'registration_role' => '%env(AUTH_KIT_TEST_INVITE_BASE)%'],
            'password_reset'     => [
                'token_field'         => '%env(AUTH_KIT_TEST_TOKEN_FIELD)%',
                'token_expires_field' => '%env(AUTH_KIT_TEST_EXPIRES_FIELD)%',
                'password_field'      => '%env(AUTH_KIT_TEST_PASSWORD_FIELD)%',
            ],
            'http_client' => ['timeout' => '%env(float:AUTH_KIT_TEST_HTTP_TIMEOUT)%', 'max_duration' => '%env(float:AUTH_KIT_TEST_HTTP_TOTAL)%'],
            'oidc'        => ['allowed_algorithms' => ['RS256', '%env(AUTH_KIT_TEST_OIDC_ALGORITHM)%']],
        ]);
        $container->register(CapturingPhoneVerificationNotifier::class)->setPublic(true);
        $container->setAlias(PhoneVerificationNotifierInterface::class, CapturingPhoneVerificationNotifier::class)->setPublic(true);
        $container->registerExtension(new PrependingHostExtension());
    }
}
