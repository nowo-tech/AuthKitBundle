<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\DependencyInjection;

use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;

use function is_string;
use function preg_match;
use function trim;

/**
 * `profiles.<name>.login` (2.13.0): how the sign-in page lays out the other ways to sign in, and the "last used"
 * hint. Defaults change nothing: alternatives inline, no hint cookie.
 */
final class LoginConfiguration
{
    public const ALTERNATIVES_INLINE = 'inline';

    public const ALTERNATIVES_COLLAPSED = 'collapsed';

    public const DEFAULT_COOKIE_NAME = 'nowo_auth_kit_last_method';

    /** 180 days. */
    public const DEFAULT_TTL = 15_552_000;

    /** Route key => [default path, default name]. */
    public const ROUTES = [
        'forget' => ['/login/last-method/forget', 'nowo_auth_kit_last_method_forget'],
    ];

    public static function createNode(): ArrayNodeDefinition
    {
        $node = (new TreeBuilder('login'))->getRootNode();
        $node
            ->info('Sign-in page layout (2.13.0): where the other sign-in methods go, and the optional "last used" hint.')
            ->addDefaultsIfNotSet()
            ->children()
                ->enumNode('alternatives')
                    ->values([self::ALTERNATIVES_INLINE, self::ALTERNATIVES_COLLAPSED])
                    ->info('inline: passkey, social / SSO buttons and the magic link / QR links on the page, as before. collapsed: the form (identifier, password, remember me, submit) and "Forgot password" stay visible; every other method goes inside one native <details> disclosure ("More ways to sign in"), open when the page shows an error of one of them.')
                    ->defaultValue(self::ALTERNATIVES_INLINE)
                ->end()
                ->arrayNode('last_method')
                    ->info('Remember the method of the last successful sign-in in a preference cookie holding only the method key (password, passkey, sso:<key>, social:<key>, magic_link) and offer it first on the sign-in page. Never written without a consent hook that allows it.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Write the cookie after a successful sign-in (when the consent hook allows it), read it on the sign-in page and register the "Use another method" route.')
                            ->defaultFalse()
                        ->end()
                        ->scalarNode('cookie_name')
                            ->info('Base name of the preference cookie (on HTTPS with host_prefix: __Host-<name>).')
                            ->defaultValue(self::DEFAULT_COOKIE_NAME)
                            ->validate()
                                ->ifTrue(static fn (mixed $name): bool => !is_string($name) || preg_match('/^[A-Za-z0-9_.\-]{1,64}$/D', $name) !== 1)
                                ->thenInvalid('login.last_method.cookie_name must be 1-64 letters, digits, "_", "." or "-", got %s.')
                            ->end()
                        ->end()
                        ->booleanNode('host_prefix')
                            ->info('On HTTPS the cookie is named __Host-<cookie_name> (Secure, Path=/, no Domain): a sibling sub-domain or a plain-HTTP answer cannot plant it, and only the prefixed cookie is trusted there. Plain HTTP keeps the plain name. Behind a TLS-terminating proxy set framework.trusted_proxies / trusted_headers so the request is seen as HTTPS. false: always the plain name.')
                            ->defaultTrue()
                        ->end()
                        ->integerNode('ttl')
                            ->info('Lifetime of the cookie in seconds (default 180 days). Each successful sign-in renews it.')
                            ->defaultValue(self::DEFAULT_TTL)
                            ->min(3600)
                            ->max(63_072_000)
                        ->end()
                        ->scalarNode('consent')
                            ->info('Id of a service implementing ' . LastLoginMethodConsentInterface::class . ' (e.g. the host\'s cookie-consent "preferences" category). null: the cookie is never written (fail closed).')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $id): bool => $id !== null && (!is_string($id) || trim($id) === ''))
                                ->thenInvalid('login.last_method.consent must be null or a service id, got %s.')
                            ->end()
                        ->end()
                        ->arrayNode('routes')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->arrayNode('forget')
                                    ->info('POST route of "Use another method": removes the cookie (CSRF-protected form) and returns to the sign-in page.')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->scalarNode('path')->defaultValue(self::ROUTES['forget'][0])->cannotBeEmpty()->end()
                                        ->scalarNode('name')->defaultValue(self::ROUTES['forget'][1])->cannotBeEmpty()->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $node;
    }
}
