<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\DependencyInjection;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function is_string;
use function json_encode;
use function preg_match;
use function sprintf;
use function str_starts_with;

/**
 * `profiles.<name>.phone_verification` (2.12.0): the signed-in user verifies the number read through
 * `qr_login.phone_field` with a code sent by SMS (a {@see PhoneVerificationNotifierInterface},
 * e.g. nowo-tech/sms-kit-bundle); success sets `qr_login.phone_verified_field`. Also the store of the QR sign-in SMS
 * step-up codes (`qr_login.approve_requires: sms_code`). Off by default: no service, route or listener.
 */
final class PhoneVerificationConfiguration
{
    /** Route key => [default path, default name]. */
    public const ROUTES = [
        'account' => ['/account/phone', 'nowo_auth_kit_phone_verification'],
        'send'    => ['/account/phone/send', 'nowo_auth_kit_phone_verification_send'],
        'confirm' => ['/account/phone/confirm', 'nowo_auth_kit_phone_verification_confirm'],
        'reauth'  => ['/account/phone/reauthenticate', 'nowo_auth_kit_phone_verification_reauth'],
    ];

    /** Named Symfony rate limiters the host may add (consumed on every send). */
    public const LIMITERS = ['per_user', 'per_number', 'per_ip'];

    /**
     * The format check of `hash_secret` (2.14.3: moved from the tree to the processed configuration, from the
     * extension's `load()`). A value that is or contains an `%env()%` placeholder is only known at run time, so it is not
     * checked here (the tree checked the empty fixture Symfony validates env values with, and failed the build); at run
     * time an empty key refuses every code ({@see PhoneVerificationManager::secret()}).
     * Literal and `%parameter%` values are checked as before, with the same message.
     *
     * @param array<array-key, mixed> $verification the processed `profiles.<name>.phone_verification` block
     *
     * @throws InvalidConfigurationException
     */
    public static function assertValues(ContainerBuilder $container, string $profile, array $verification): void
    {
        $secret = $verification['hash_secret'] ?? null;
        if ($secret !== null && !EnvValues::isEnv($container, $secret) && (!is_string($secret) || $secret === '')) {
            EnvValues::invalid('nowo_auth_kit.profiles.' . $profile . '.phone_verification.hash_secret', sprintf('phone_verification.hash_secret must be a non-empty string (or null for %%kernel.secret%%), got %s.', json_encode($secret)));
        }
    }

    public static function createNode(): ArrayNodeDefinition
    {
        $node = (new TreeBuilder('phone_verification'))->getRootNode();
        $node
            ->info('Phone verification by SMS code (2.12.0): verifies qr_login.phone_field and sets qr_login.phone_verified_field; also stores the QR SMS step-up codes. Off by default. Needs symfony/lock and a PhoneVerificationNotifierInterface (nowo-tech/sms-kit-bundle).')
            ->addDefaultsIfNotSet()
            ->validate()
                ->always(static function (array $verification): array {
                    // The kernel secret is referenced only by enabled profiles (a disabled profile adds no parameter dependency).
                    if ($verification['enabled'] === true && $verification['hash_secret'] === null) {
                        $verification['hash_secret'] = '%kernel.secret%';
                    }

                    return $verification;
                })
            ->end()
            ->children()
                ->booleanNode('enabled')
                    ->info('Register the verification page and routes, the code store and the number-change listener for this profile.')
                    ->defaultFalse()
                ->end()
                ->integerNode('code_ttl')
                    ->info('Seconds a verification code is accepted (a step-up code never outlives its QR challenge).')
                    ->defaultValue(600)->min(60)->max(3600)
                ->end()
                ->integerNode('max_attempts')
                    ->info('Wrong codes accepted before the code dies (a new one must be sent).')
                    ->defaultValue(5)->min(1)->max(10)
                ->end()
                ->integerNode('resend_cooldown')
                    ->info('Seconds before another code can be sent to the same account (a new code replaces the live one).')
                    ->defaultValue(60)->min(0)->max(3600)
                ->end()
                ->integerNode('recent_sign_in')
                    ->info('Seconds after a full sign-in (or a password confirmation on the page) during which the account may verify its number; later it confirms its password (or uses reauth_route) first.')
                    ->defaultValue(900)->min(60)->max(86400)
                ->end()
                ->scalarNode('reauth_route')
                    ->info('Host route that re-authenticates the user (called with _target_path = the verification page) instead of the bundle password form; null = the password form, or a new sign-in for accounts without a password.')
                    ->defaultNull()
                    ->validate()
                        ->ifTrue(static fn (mixed $route): bool => $route !== null && (!is_string($route) || preg_match('/^[A-Za-z0-9_.\-]+$/', $route) !== 1))
                        ->thenInvalid('phone_verification.reauth_route must be a route name, got %s.')
                    ->end()
                ->end()
                ->scalarNode('hash_secret')
                    ->info('HMAC key of the stored code, number and session fingerprints (null: %kernel.secret% when enabled). Rotating it voids the live codes only.')
                    ->defaultNull()
                ->end()
                ->scalarNode('cache_pool')
                    ->info('PSR-6 pool of the live codes (shared by every host of the instance, never an array pool in production).')
                    ->defaultValue('cache.app')
                    ->cannotBeEmpty()
                ->end()
                ->arrayNode('rate_limit')
                    ->info('Built-in send windows (AuthKitAttemptLimiter): asked in the order account, client IP, number; the first refusal ends the check (2.15.0). step_up_* (2.15.0): the separate counters of the QR sign-in codes; unset = the same limits as the verification.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->append(self::limitNode('per_user', 5, 3600))
                        ->append(self::limitNode('per_number', 5, 3600))
                        ->append(self::limitNode('per_ip', 20, 3600))
                        ->append(self::stepUpLimitNode('step_up_per_user'))
                        ->append(self::stepUpLimitNode('step_up_per_number'))
                        ->append(self::stepUpLimitNode('step_up_per_ip'))
                        ->append(self::limitNode('reauth', 5, 900))
                    ->end()
                ->end()
                ->arrayNode('limiters')
                    ->info('Names of Symfony rate limiters (framework.rate_limiter.<name>) also consumed on every send, keyed by account, number fingerprint and client IP (the QR step-up uses its own keys since 2.15.0). null = none.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('per_user')->defaultNull()->end()
                        ->scalarNode('per_number')->defaultNull()->end()
                        ->scalarNode('per_ip')->defaultNull()->end()
                    ->end()
                ->end()
                ->append(self::routesNode())
            ->end();

        return $node;
    }

    private static function limitNode(string $name, int $limit, int $window): ArrayNodeDefinition
    {
        $node = (new TreeBuilder($name))->getRootNode();
        $node
            ->addDefaultsIfNotSet()
            ->children()
                ->integerNode('limit')->defaultValue($limit)->min(1)->end()
                ->integerNode('window')->defaultValue($window)->min(60)->end()
            ->end();

        return $node;
    }

    /**
     * A window of the QR step-up (2.15.0): absent by default, then the verification window of the same name applies
     * (with separate counters); both values are required once it is set.
     */
    private static function stepUpLimitNode(string $name): ArrayNodeDefinition
    {
        $node = (new TreeBuilder($name))->getRootNode();
        $node
            ->children()
                ->integerNode('limit')->isRequired()->min(1)->end()
                ->integerNode('window')->isRequired()->min(60)->end()
            ->end();

        return $node;
    }

    private static function routesNode(): ArrayNodeDefinition
    {
        $node     = (new TreeBuilder('routes'))->getRootNode();
        $children = $node
            ->info('Paths and names of the phone verification routes (registered only with enabled: true).')
            ->addDefaultsIfNotSet()
            ->children();
        foreach (self::ROUTES as $key => [$path, $name]) {
            $children->arrayNode($key)
                ->addDefaultsIfNotSet()
                ->children()
                    ->scalarNode('path')
                        ->defaultValue($path)
                        ->validate()
                            ->ifTrue(static fn (mixed $value): bool => !is_string($value) || !str_starts_with($value, '/') || str_starts_with($value, '//') || str_starts_with($value, '/\\'))
                            ->thenInvalid('Invalid phone verification route path %s: it must start with a single "/".')
                        ->end()
                    ->end()
                    ->scalarNode('name')->defaultValue($name)->cannotBeEmpty()->end()
                ->end()
            ->end();
        }
        $children->end();

        return $node;
    }
}
