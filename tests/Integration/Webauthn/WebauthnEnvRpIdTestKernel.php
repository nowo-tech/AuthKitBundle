<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;

/**
 * 2.14.2: `webauthn.rp_id` from an env var (`%env(AUTH_KIT_TEST_WEBAUTHN_RP_ID)%`) next to `rename_dialog.direct_get:
 * true`, so the build-time rename-dialog mark reads the same block. 2.14.1 broke the container build of this kernel.
 */
class WebauthnEnvRpIdTestKernel extends WebauthnTestKernel
{
    public const NAME = 'webauthn-env-rp-id';

    public const RP_ID_ENV = 'AUTH_KIT_TEST_WEBAUTHN_RP_ID';

    protected const WEBAUTHN = [
        'rp_id'           => '%env(AUTH_KIT_TEST_WEBAUTHN_RP_ID)%',
        'allowed_origins' => ['https://%env(AUTH_KIT_TEST_WEBAUTHN_RP_ID)%'],
        'hash_secret'     => '%env(AUTH_KIT_TEST_WEBAUTHN_RP_ID)%',
        'rename_dialog'   => ['inline_forms' => false, 'direct_get' => true],
    ];

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->setParameter('env(' . self::RP_ID_ENV . ')', 'localhost');
        // A host extension after AuthKit's whose prepend adds a parameter (the env placeholder prefix of a bag depends
        // on the parameters it holds), as in a real host application.
        $container->registerExtension(new class extends Extension implements PrependExtensionInterface {
            public function prepend(ContainerBuilder $container): void
            {
                $container->setParameter('webauthn_env_test.prepended', true);
            }

            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'webauthn_env_test';
            }
        });
        parent::configureContainer($container, $loader);
    }
}
