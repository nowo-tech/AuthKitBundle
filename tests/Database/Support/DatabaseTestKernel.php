<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Database\Support;

use Composer\InstalledVersions;
use Nowo\AuthKitBundle\Admin\AdminUserCreator;
use Nowo\AuthKitBundle\Doctrine\PrivateEntityManagerSubscriber;
use Nowo\AuthKitBundle\Invitation\InvitationAcceptor;
use Nowo\AuthKitBundle\Invitation\InvitationManager;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetCompleter;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetTokenManagerInterface;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengeManager;
use Nowo\AuthKitBundle\Repository\InvitationRepository;
use Nowo\AuthKitBundle\Security\UserRegistrar;
use Nowo\AuthKitBundle\SocialLogin\SocialAccountLinker;
use Nowo\AuthKitBundle\Tests\Integration\Invitation\InvitationsTestKernel;
use Nowo\AuthKitBundle\Transaction\AuthKitTransactionRunner;
use Nowo\AuthKitBundle\Webauthn\WebauthnManager;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

use function getenv;
use function is_string;
use function md5;
use function sys_get_temp_dir;
use function version_compare;

use const PHP_VERSION_ID;

/**
 * 1.50.0 (Beacon spec 239): the invitations kernel on the server of `AUTH_KIT_LOAD_DATABASE_URL` (MySQL 8.4 or
 * PostgreSQL 16 in CI, job "Load readiness"), with public ids for the services the load tests and the concurrent
 * writers drive. Environment `*_private` turns `doctrine.private_entity_manager` on; environment `test_first` is
 * `registration_mode: first_user_only` with social sign-up (`create_user_if_missing`), for the first-account races
 * (audit QG-M1); environment `test_webauthn` turns passkeys on (`load.webauthn`, 2.5.0); environment `test_phone` turns phone verification on (2.12.0). {@see SlowUserPersist} makes a writer process hold its unit open.
 */
final class DatabaseTestKernel extends InvitationsTestKernel
{
    /** @var array<string, string> public id => service */
    public const SERVICES = [
        'load.registrar'   => UserRegistrar::class,
        'load.acceptor'    => InvitationAcceptor::class,
        'load.admin'       => AdminUserCreator::class,
        'load.invitations' => InvitationRepository::class,
        'load.inviter'     => InvitationManager::class,
        'load.runner'      => AuthKitTransactionRunner::SERVICE_ID,
        'load.boundary'    => PrivateEntityManagerSubscriber::class,
        'load.social'      => SocialAccountLinker::class,
        'load.profiles'    => ProfileRegistry::class,
        'load.reset'       => PasswordResetCompleter::class,
        'load.reset_store' => PasswordResetTokenManagerInterface::class,
        'load.hasher'      => UserPasswordHasherInterface::class,
        'load.qr'          => QrLoginChallengeManager::class,
    ];

    public static function databaseUrl(): ?string
    {
        $url = getenv('AUTH_KIT_LOAD_DATABASE_URL');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * 2.16.0 (audit ZRC-H1): AUTH_KIT_LOAD_DATABASE_PERSISTENT=1 runs the suite on a persistent connection
     * (DoctrineBundle `persistent: true`), as a host with pooled PDO / mysqli sessions.
     */
    public static function persistent(): bool
    {
        return getenv('AUTH_KIT_LOAD_DATABASE_PERSISTENT') === '1';
    }

    /** Whether doctrine/dbal 3 is installed (DBAL 4 always nests transactions with savepoints). */
    public static function dbal3(): bool
    {
        return version_compare((string) InstalledVersions::getVersion('doctrine/dbal'), '4.0.0', '<');
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/load-database/' . $this->environment . '/' . md5(self::databaseUrl() . (self::persistent() ? '#persistent' : '')) . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/nowo-auth-kit-tests/load-database/' . $this->environment . '/log';
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('doctrine', ['dbal' => ['url' => (string) self::databaseUrl()] + (self::dbal3() ? ['use_savepoints' => true] : []) + (self::persistent() ? ['persistent' => true] : [])]);
        if (version_compare((string) InstalledVersions::getVersion('doctrine/doctrine-bundle'), '3.0.0', '<') && PHP_VERSION_ID >= 80400) {
            // DoctrineBundle 2 (the DBAL 3 legs): native lazy objects, as DoctrineBundle 3 always uses them.
            $container->loadFromExtension('doctrine', ['orm' => ['enable_native_lazy_objects' => true]]);
        }
        if ($this->environment === 'test_first') {
            $container->loadFromExtension('nowo_auth_kit', [
                'registration_mode' => 'first_user_only',
                'social_login'      => ['mode' => 'enabled', 'create_user_if_missing' => true],
            ]);
        }
        if ($this->environment === 'test_table') {
            // 2.2.0: the reset credential in AuthKit's own table (password_reset.storage: table).
            $container->loadFromExtension('nowo_auth_kit', ['password_reset' => ['storage' => 'table']]);
        }
        if ($this->environment === 'test_webauthn') {
            // 2.5.0 (audit ZCH-M1): passkeys on, for the manager-level rename tests on a real server.
            $container->loadFromExtension('framework', ['lock' => 'flock']);
            $container->loadFromExtension('nowo_auth_kit', ['webauthn' => ['mode' => 'enabled', 'hash_secret' => 'webauthn-test-key']]);
            $container->setAlias('load.webauthn', WebauthnManager::class)->setPublic(true);
        }
        if ($this->environment === 'test_phone') {
            // 2.12.0 (audit ZKN-M-1): phone verification on, for the confirm / number change races on a real server.
            $container->loadFromExtension('framework', ['lock' => 'flock']);
            $container->loadFromExtension('nowo_auth_kit', ['phone_verification' => ['enabled' => true, 'hash_secret' => 'phone-test-key']]);
        }
        if ($this->environment === 'test_saml') {
            // 2.10.0: SAML on with just-in-time creation, for the SAML identity locks on a real server.
            $container->loadFromExtension('framework', ['lock' => 'flock']);
            $container->loadFromExtension('nowo_auth_kit', [
                'registration_mode' => 'always',
                'social_login'      => ['create_user_if_missing' => true],
                'saml'              => ['mode' => 'enabled'],
                'doctrine'          => ['require_enterprise_secret_encryption' => false],
            ]);
        }
        $container->register(SlowUserPersist::class)->addTag('doctrine.event_listener', ['event' => 'prePersist']);
        foreach (self::SERVICES as $id => $service) {
            $container->setAlias($id, $service)->setPublic(true);
        }
        $container->register(CommitThenConflictController::class)
            ->setArguments([new Reference(AuthKitTransactionRunner::SERVICE_ID), new Reference(InvitationRepository::class)])
            ->addTag('controller.service_arguments')
            ->setPublic(true);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->add('load_commit_then_conflict', CommitThenConflictController::PATH)->controller(CommitThenConflictController::class);
    }
}
