<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\DependencyInjection;

use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * 2.14.3: the format checks of the keys a host may read from the environment run in `load()` (as webauthn's since
 * 2.14.2), so an `%env()%` value is left for the run time while a literal or `%parameter%` value keeps its message and
 * path. Audit ZNL-I4: `mfa.hash_secret` and `multi_account.hash_secret` must be non-empty too.
 */
final class EnvValuesConfigurationTest extends TestCase
{
    private const USER = 'App\\Entity\\User';

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    public static function invalidLiterals(): iterable
    {
        yield 'mfa.hash_secret empty (ZNL-I4)' => [
            ['mfa' => ['enabled' => true, 'hash_secret' => '']],
            'nowo_auth_kit.profiles.default.mfa.hash_secret',
            'mfa.hash_secret must be a non-empty string (or null for %kernel.secret%), got "".',
        ];
        yield 'mfa.hash_secret not a string (ZNL-I4)' => [
            ['mfa' => ['hash_secret' => 12]],
            'nowo_auth_kit.profiles.default.mfa.hash_secret',
            'mfa.hash_secret must be a non-empty string (or null for %kernel.secret%), got 12.',
        ];
        yield 'mfa.required_roles entry' => [
            ['mfa' => ['required_roles' => ['ROLE_ADMIN', 'admin']]],
            'nowo_auth_kit.profiles.default.mfa.required_roles.1',
            'Invalid mfa.required_roles entry "admin": use ROLE_* names.',
        ];
        yield 'multi_account.hash_secret empty (ZNL-I4)' => [
            ['multi_account' => ['hash_secret' => '']],
            'nowo_auth_kit.profiles.default.multi_account.hash_secret',
            'multi_account.hash_secret must be a non-empty string (or null for %kernel.secret%), got "".',
        ];
        yield 'phone_verification.hash_secret empty' => [
            ['phone_verification' => ['hash_secret' => '']],
            'nowo_auth_kit.profiles.default.phone_verification.hash_secret',
            'phone_verification.hash_secret must be a non-empty string (or null for %kernel.secret%), got "".',
        ];
        yield 'invitations.roles entry' => [
            ['invitations' => ['roles' => ['member']]],
            'nowo_auth_kit.profiles.default.invitations.roles.0',
            'Invalid invitations.roles entry "member": use ROLE_* names.',
        ];
        yield 'invitations.registration_role' => [
            ['invitations' => ['registration_role' => 'member']],
            'nowo_auth_kit.profiles.default.invitations.registration_role',
            'Invalid invitations.registration_role "member": use a ROLE_* name or null.',
        ];
        yield 'password_reset.token_field' => [
            ['password_reset' => ['token_field' => 'token = 1 OR 1']],
            'nowo_auth_kit.profiles.default.password_reset.token_field',
            'Invalid "password_reset.token_field" "token = 1 OR 1": use a property name (letters, digits, "_"; "." for embeddables).',
        ];
        yield 'password_reset.token_expires_field' => [
            ['password_reset' => ['token_expires_field' => '']],
            'nowo_auth_kit.profiles.default.password_reset.token_expires_field',
            'Invalid "password_reset.token_expires_field" "": use a property name (letters, digits, "_"; "." for embeddables).',
        ];
        yield 'password_reset.password_field' => [
            ['password_reset' => ['password_field' => '1password']],
            'nowo_auth_kit.profiles.default.password_reset.password_field',
            'Invalid "password_reset.password_field" "1password": use a property name (letters, digits, "_"; "." for embeddables).',
        ];
        yield 'http_client max_duration below timeout' => [
            ['http_client' => ['timeout' => 10, 'max_duration' => 5]],
            'nowo_auth_kit.http_client',
            'Invalid "nowo_auth_kit.http_client": max_duration (5) must be greater than or equal to timeout (10).',
        ];
        yield 'oidc.allowed_algorithms with HS256' => [
            ['oidc' => ['allowed_algorithms' => ['RS256', 'HS256']]],
            'nowo_auth_kit.oidc.allowed_algorithms',
            'Invalid "nowo_auth_kit.oidc.allowed_algorithms": a non-empty subset of RS256, RS384, RS512, ES256, ES384, ES512 ("none" and HS* are never accepted); got [RS256, HS256].',
        ];
        yield 'oidc.allowed_algorithms empty' => [
            ['oidc' => ['allowed_algorithms' => []]],
            'nowo_auth_kit.oidc.allowed_algorithms',
            'Invalid "nowo_auth_kit.oidc.allowed_algorithms": a non-empty subset of RS256, RS384, RS512, ES256, ES384, ES512 ("none" and HS* are never accepted); got [].',
        ];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('invalidLiterals')]
    public function testInvalidLiteralsKeepTheirMessageAndPath(array $config, string $path, string $message): void
    {
        try {
            $this->load($config);
            self::fail('The value is refused.');
        } catch (InvalidConfigurationException $e) {
            self::assertSame($path, $e->getPath());
            self::assertSame('Invalid configuration for path "' . $path . '": ' . $message, $e->getMessage());
        }
    }

    public function testAnInvalidParameterIsStillRefused(): void
    {
        // A %parameter% is resolved before load() (MergeExtensionConfigurationPass), so it is checked as a literal.
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $container->setParameter('mfa_key', '');
        $config = $container->getParameterBag()->resolveValue(['mfa' => ['enabled' => true, 'hash_secret' => '%mfa_key%']]);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('mfa.hash_secret must be a non-empty string');
        (new NowoAuthKitExtension())->load([['user_class' => self::USER] + $config], $container);
    }

    public function testEnvValuesAreLeftForTheRunTime(): void
    {
        // An env value is only known at run time; the build no longer checks its placeholder (nor the empty fixture
        // Symfony validates env values with). The typed http_client env values need the env processors of a kernel:
        // EnvValuesKernelTest.
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $config = $container->getParameterBag()->resolveValue([
            'mfa'                => ['enabled' => true, 'issuer' => 'Acme', 'require_encryption' => false, 'hash_secret' => '%env(MFA_KEY)%', 'required_roles' => ['ROLE_ADMIN', '%env(MFA_ROLE)%']],
            'multi_account'      => ['hash_secret' => '%env(VAULT_KEY)%'],
            'phone_verification' => ['hash_secret' => '%env(PHONE_KEY)%'],
            'invitations'        => ['roles' => ['%env(INVITE_ROLE)%'], 'registration_role' => '%env(INVITE_BASE_ROLE)%'],
            'password_reset'     => ['token_field' => '%env(RESET_TOKEN_FIELD)%', 'token_expires_field' => '%env(RESET_EXPIRES_FIELD)%', 'password_field' => '%env(RESET_PASSWORD_FIELD)%'],
            'oidc'               => ['allowed_algorithms' => ['%env(OIDC_ALGORITHM)%']],
        ]);
        (new NowoAuthKitExtension())->load([['user_class' => self::USER] + $config], $container);

        /** @var array<string, array<string, array<string, mixed>>> $profiles */
        $profiles = $container->getParameter('nowo_auth_kit.profiles');
        $profile  = $profiles['default'];
        self::assertSame([
            'mfa'           => '%env(MFA_KEY)%',
            'roles'         => ['ROLE_ADMIN', '%env(MFA_ROLE)%'],
            'vault'         => '%env(VAULT_KEY)%',
            'phone'         => '%env(PHONE_KEY)%',
            'invite_roles'  => ['%env(INVITE_ROLE)%'],
            'invite_base'   => '%env(INVITE_BASE_ROLE)%',
            'token_field'   => '%env(RESET_TOKEN_FIELD)%',
            'expires_field' => '%env(RESET_EXPIRES_FIELD)%',
            'password'      => '%env(RESET_PASSWORD_FIELD)%',
            'algorithms'    => ['%env(OIDC_ALGORITHM)%'],
        ], $container->resolveEnvPlaceholders([
            'mfa'           => $profile['mfa']['hash_secret'],
            'roles'         => $profile['mfa']['required_roles'],
            'vault'         => $profile['multi_account']['hash_secret'],
            'phone'         => $profile['phone_verification']['hash_secret'],
            'invite_roles'  => $profile['invitations']['roles'],
            'invite_base'   => $profile['invitations']['registration_role'],
            'token_field'   => $profile['password_reset']['token_field'],
            'expires_field' => $profile['password_reset']['token_expires_field'],
            'password'      => $profile['password_reset']['password_field'],
            'algorithms'    => $container->getParameter('nowo_auth_kit.oidc.allowed_algorithms'),
        ]));
    }

    public function testAnEnvAlgorithmNextToAnUnsupportedLiteralIsStillRefused(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $config = $container->getParameterBag()->resolveValue(['oidc' => ['allowed_algorithms' => ['%env(OIDC_ALGORITHM)%', 'none']]]);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"none" and HS* are never accepted');
        (new NowoAuthKitExtension())->load([['user_class' => self::USER] + $config], $container);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        (new NowoAuthKitExtension())->load([['user_class' => self::USER] + $config], $container);

        return $container;
    }
}
