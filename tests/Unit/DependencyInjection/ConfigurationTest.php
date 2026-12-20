<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\DependencyInjection;

use InvalidArgumentException;
use Nowo\AuthKitBundle\DependencyInjection\Configuration;
use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function array_slice;
use function sprintf;

final class ConfigurationTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class' => TestUser::class,
                ],
            ],
        ]]);

        self::assertSame('default', $config['default_profile']);
        self::assertFalse($config['login_throttle_required']);
        self::assertSame(TestUser::class, $config['profiles']['default']['user_class']);
        self::assertSame('email', $config['profiles']['default']['user_identifier_field']);
        self::assertSame('first_user_only', $config['profiles']['default']['registration_mode']);
        self::assertSame('nowo_auth_kit_login', $config['profiles']['default']['routes']['login']['name']);
        self::assertSame('disabled', $config['profiles']['default']['embed']['mode']);
        self::assertFalse($config['profiles']['default']['remember_me']['enabled']);
        self::assertSame(604800, $config['profiles']['default']['remember_me']['lifetime']);
        self::assertFalse($config['profiles']['default']['password_strength']['enabled']);
        self::assertSame('medium', $config['profiles']['default']['password_strength']['level']);
        self::assertFalse($config['profiles']['default']['slide_to_confirm']['enabled']);
        self::assertSame('gate', $config['profiles']['default']['slide_to_confirm']['registration_consent']);
        self::assertFalse($config['profiles']['default']['slide_to_confirm']['qr_login_approve']);
        self::assertFalse($config['profiles']['default']['device_intelligence']['enabled']);
        self::assertTrue($config['profiles']['default']['device_intelligence']['collect_on_auth_pages']);
        self::assertSame('/_device/collect', $config['profiles']['default']['device_intelligence']['collect_endpoint']);
        self::assertFalse($config['profiles']['default']['device_intelligence']['new_device_notify']);
        self::assertFalse($config['profiles']['default']['device_intelligence']['device_rate_limit']);
        self::assertFalse($config['profiles']['default']['device_intelligence']['qr_login']['approve_require_trusted']);
        self::assertFalse($config['profiles']['default']['otp_input']['enabled']);
        self::assertTrue($config['profiles']['default']['otp_input']['password_reset_code']);
        self::assertTrue($config['profiles']['default']['otp_input']['mfa_code']);
        self::assertFalse($config['profiles']['default']['otp_input']['mfa_code_autosubmit']);
        self::assertTrue($config['profiles']['default']['embed']['show_login']);
        self::assertTrue($config['profiles']['default']['embed']['show_register']);
        // web_ui (REQ-UI-003): null form themes = defaults resolved by the extension; read-only templates.* / css.* mirrors
        self::assertNull($config['profiles']['default']['web_ui']['form_themes']);
        self::assertNull($config['profiles']['default']['web_ui']['layout_template']);
        self::assertNull($config['profiles']['default']['web_ui']['brand']);
        self::assertNull($config['profiles']['default']['web_ui']['qr_login']['stimulus_controller']);
        self::assertSame('@NowoAuthKitBundle/security/qr_login_show.html.twig', $config['profiles']['default']['web_ui']['templates']['qr_login_show']);
        self::assertSame('@NowoAuthKitBundle/layout.html.twig', $config['profiles']['default']['templates']['layout']);
        self::assertSame('@NowoAuthKitBundle/security/login.html.twig', $config['profiles']['default']['templates']['login']);
        self::assertNull($config['profiles']['default']['templates']['form_theme']);
        self::assertSame('nowo-auth-kit__button', $config['profiles']['default']['css']['button_class']);
        self::assertSame('nowo-auth-kit__social-button', $config['profiles']['default']['css']['secondary_button_class']);
        self::assertNull($config['outbound_mail_ready_checker']);
        self::assertArrayNotHasKey('locale_in_path', $config);
        self::assertArrayNotHasKey('default_locale', $config);
        self::assertArrayNotHasKey('enabled_locales', $config);
        self::assertSame('never', $config['locale']['in_path']);
        self::assertSame('en', $config['locale']['default']);
        self::assertSame(['en', 'es'], $config['locale']['enabled']);
        self::assertSame('redirect', $config['locale']['unlocalized']);
    }

    /**
     * 2.0: the root keys deprecated in 1.7 (together with "locale") and 1.54 (alone) fail the build with their
     * replacement, alone or with the locale node.
     *
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function removedLocaleKeys(): iterable
    {
        yield 'locale_in_path' => [['locale_in_path' => true], '"nowo_auth_kit.locale_in_path"'];
        yield 'default_locale and enabled_locales' => [['default_locale' => 'es', 'enabled_locales' => ['es', 'fr']], '"nowo_auth_kit.default_locale", "nowo_auth_kit.enabled_locales"'];
        yield 'with the locale node' => [['locale' => ['in_path' => 'both'], 'default_locale' => 'en', 'locale_in_path' => 99], '"nowo_auth_kit.default_locale", "nowo_auth_kit.locale_in_path"'];
    }

    /**
     * @param array<string, mixed> $keys
     */
    #[DataProvider('removedLocaleKeys')]
    public function testTheRemovedLocaleKeysFailTheBuild(array $keys, string $named): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(sprintf(Configuration::REMOVED_LOCALE_KEYS, $named));
        (new Processor())->processConfiguration(new Configuration(), [['profiles' => ['default' => ['user_class' => TestUser::class]]] + $keys]);
    }

    public function testNestedLocaleBoth(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class' => TestUser::class,
                ],
            ],
            'locale' => [
                'in_path'     => 'both',
                'default'     => 'es',
                'enabled'     => ['es', 'en'],
                'unlocalized' => 'serve',
            ],
        ]]);

        self::assertSame('both', $config['locale']['in_path']);
        self::assertSame('es', $config['locale']['default']);
        self::assertSame('serve', $config['locale']['unlocalized']);
    }

    public function testNestedLocaleInPathBoolTrue(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class' => TestUser::class,
                ],
            ],
            'locale' => [
                'in_path' => true,
            ],
        ]]);

        self::assertSame('always', $config['locale']['in_path']);
    }

    public function testPartialLaterBlockKeepsEarlierLocaleAndDefaultProfile(): void
    {
        // e.g. config/packages/prod/*.yaml overriding only registration_mode after the main file.
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [
            [
                'default_profile' => 'admin',
                'profiles'        => [
                    'admin' => [
                        'user_class' => TestUser::class,
                    ],
                ],
                'locale' => [
                    'in_path'     => 'both',
                    'default'     => 'es',
                    'enabled'     => ['es', 'en'],
                    'unlocalized' => 'serve',
                ],
            ],
            [
                'profiles' => [
                    'admin' => [
                        'registration_mode' => 'disabled',
                    ],
                ],
            ],
        ]);

        self::assertSame('admin', $config['default_profile']);
        self::assertSame('disabled', $config['profiles']['admin']['registration_mode']);
        self::assertSame(TestUser::class, $config['profiles']['admin']['user_class']);
        self::assertSame('both', $config['locale']['in_path']);
        self::assertSame('es', $config['locale']['default']);
        self::assertSame(['es', 'en'], $config['locale']['enabled']);
        self::assertSame('serve', $config['locale']['unlocalized']);
    }

    public function testPartialLaterLocaleBlockOnlyOverridesItsKeys(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [
            [
                'profiles' => [
                    'default' => [
                        'user_class' => TestUser::class,
                    ],
                ],
                'locale' => [
                    'in_path'     => 'both',
                    'default'     => 'es',
                    'unlocalized' => 'serve',
                ],
            ],
            [
                'locale' => [
                    'in_path' => true,
                ],
            ],
        ]);

        self::assertSame('always', $config['locale']['in_path']);
        self::assertSame('es', $config['locale']['default']);
        self::assertSame('serve', $config['locale']['unlocalized']);
    }

    public function testDefaultProfileFallsBackToFirstProfile(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'staff' => [
                    'user_class' => TestUser::class,
                ],
            ],
        ]]);

        self::assertSame('staff', $config['default_profile']);
    }

    public function testRegistrationModeValues(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'user_class'        => TestUser::class,
            'registration_mode' => 'always',
            'registration_role' => 'ROLE_ADMIN',
        ]]);

        self::assertSame('always', $config['profiles']['default']['registration_mode']);
        self::assertSame('ROLE_ADMIN', $config['profiles']['default']['registration_role']);
    }

    public function testLegacyFlatConfigurationIsNormalizedToProfiles(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'user_class' => TestUser::class,
        ]]);

        self::assertSame(TestUser::class, $config['profiles']['default']['user_class']);
    }

    public function testLoginThrottleRequiredCanBeEnabled(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'login_throttle_required' => true,
            'profiles'                => [
                'default' => [
                    'user_class' => TestUser::class,
                ],
            ],
        ]]);

        self::assertTrue($config['login_throttle_required']);
    }

    public function testSlideToConfirmCanBeEnabled(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class'       => TestUser::class,
                    'slide_to_confirm' => [
                        'enabled'              => true,
                        'registration_consent' => 'legal',
                        'qr_login_approve'     => 'danger',
                    ],
                ],
            ],
        ]]);

        self::assertTrue($config['profiles']['default']['slide_to_confirm']['enabled']);
        self::assertSame('legal', $config['profiles']['default']['slide_to_confirm']['registration_consent']);
        self::assertSame('danger', $config['profiles']['default']['slide_to_confirm']['qr_login_approve']);
    }

    public function testDeviceIntelligenceCanBeEnabled(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class'          => TestUser::class,
                    'device_intelligence' => [
                        'enabled'           => true,
                        'new_device_notify' => true,
                        'device_rate_limit' => true,
                        'qr_login'          => ['approve_require_trusted' => true],
                    ],
                ],
            ],
        ]]);

        $di = $config['profiles']['default']['device_intelligence'];
        self::assertTrue($di['enabled']);
        self::assertTrue($di['new_device_notify']);
        self::assertTrue($di['device_rate_limit']);
        self::assertTrue($di['qr_login']['approve_require_trusted']);
    }

    public function testOtpInputCanBeEnabled(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class' => TestUser::class,
                    'otp_input'  => [
                        'enabled'             => true,
                        'password_reset_code' => false,
                        'mfa_code'            => false,
                        'mfa_code_autosubmit' => true,
                    ],
                ],
            ],
        ]]);

        $otp = $config['profiles']['default']['otp_input'];
        self::assertTrue($otp['enabled']);
        self::assertFalse($otp['password_reset_code']);
        self::assertFalse($otp['mfa_code']);
        self::assertTrue($otp['mfa_code_autosubmit']);
    }

    public function testDeviceIntelligenceRejectsEmptyCollectEndpoint(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class'          => TestUser::class,
                    'device_intelligence' => ['collect_endpoint' => ''],
                ],
            ],
        ]]);
    }

    public function testSlideToConfirmQrLoginApproveRejectsInvalidValue(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class'       => TestUser::class,
                    'slide_to_confirm' => [
                        'qr_login_approve' => 1,
                    ],
                ],
            ],
        ]]);
    }

    public function testSingleFormThemeStringIsNormalizedToList(): void
    {
        $processor = new Processor();
        $config    = $processor->processConfiguration(new Configuration(), [[
            'profiles' => [
                'default' => [
                    'user_class' => TestUser::class,
                    'web_ui'     => [
                        'form_themes' => 'form/auth_kit_theme.html.twig',
                    ],
                ],
            ],
        ]]);

        self::assertSame(['form/auth_kit_theme.html.twig'], $config['profiles']['default']['web_ui']['form_themes']);
        self::assertSame(['form/auth_kit_theme.html.twig'], $config['profiles']['default']['templates']['form_theme'], 'the read-only mirror');
    }

    public function testAbsoluteUrlBaseUriDefaultsToNull(): void
    {
        self::assertNull($this->processBaseUri(null)['absolute_url']['base_uri']);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function acceptedBaseUris(): iterable
    {
        yield 'https' => ['https://app.example.com'];
        yield 'port and path' => ['http://localhost:8010/portal/'];
        yield 'empty' => [''];
        yield 'env placeholder' => ['env_0123456789abcdef_DEFAULT_URI_0123456789abcdef0123456789abcdef'];
    }

    #[DataProvider('acceptedBaseUris')]
    public function testAbsoluteUrlBaseUriAccepts(mixed $baseUri): void
    {
        self::assertSame($baseUri, $this->processBaseUri($baseUri)['absolute_url']['base_uri']);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function rejectedBaseUris(): iterable
    {
        yield 'relative' => ['/portal', 'expected an absolute URL'];
        yield 'query' => ['https://app.example.com/?x=1', 'query strings and fragments are not allowed.'];
        yield 'scheme' => ['ftp://app.example.com', 'the scheme must be http or https.'];
        yield 'not a string' => [true, 'expected a string or null.'];
    }

    #[DataProvider('rejectedBaseUris')]
    public function testAbsoluteUrlBaseUriRejects(mixed $baseUri, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        $this->processBaseUri($baseUri);
    }

    /**
     * @return array<string, mixed>
     */
    private function processBaseUri(mixed $baseUri): array
    {
        $config = ['profiles' => ['default' => ['user_class' => TestUser::class]]];
        if ($baseUri !== null) {
            $config['absolute_url'] = ['base_uri' => $baseUri];
        }

        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }

    public function testSocialLoginPkceDefaultsToEmptyMapAndKeepsProviderKeys(): void
    {
        $processor = new Processor();
        $defaults  = $processor->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => ['user_class' => TestUser::class]],
        ]]);
        self::assertSame([], $defaults['profiles']['default']['social_login']['pkce']);

        $config = $processor->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['pkce' => ['google' => false, 'my-idp' => true]],
            ]],
        ]]);
        self::assertSame(['google' => false, 'my-idp' => true], $config['profiles']['default']['social_login']['pkce']);
    }

    /**
     * 1.48 social_login.provider_marks: not listed means the mark the bundle ships, `false` or an empty path means
     * none, a bare string is the asset path, a map configures package and the white backdrop.
     */
    public function testSocialLoginProviderMarks(): void
    {
        $processor = new Processor();
        $defaults  = $processor->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => ['user_class' => TestUser::class]],
        ]]);
        self::assertSame([], $defaults['profiles']['default']['social_login']['provider_marks']);

        $config = $processor->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['provider_marks' => [
                    'github' => false,
                    'my-idp' => 'images/idp.svg',
                    'google' => ['path' => 'images/g.svg', 'package' => 'app', 'on_white' => true],
                ]],
            ]],
        ]]);
        self::assertSame([
            'github' => ['path' => null, 'path_dark' => null, 'package' => null, 'on_white' => null],
            'my-idp' => ['path' => 'images/idp.svg', 'path_dark' => null, 'package' => null, 'on_white' => null],
            'google' => ['path' => 'images/g.svg', 'package' => 'app', 'on_white' => true, 'path_dark' => null],
        ], $config['profiles']['default']['social_login']['provider_marks']);
    }

    public function testLoginDefaultsChangeNothing(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => ['user_class' => TestUser::class]],
        ]]);

        self::assertSame([
            'alternatives' => 'inline',
            'last_method'  => [
                'enabled'     => false,
                'cookie_name' => 'nowo_auth_kit_last_method',
                'host_prefix' => true,
                'ttl'         => 15_552_000,
                'consent'     => null,
                'routes'      => ['forget' => ['path' => '/login/last-method/forget', 'name' => 'nowo_auth_kit_last_method_forget']],
            ],
        ], $config['profiles']['default']['login']);
    }

    public function testLoginOptions(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => ['user_class' => TestUser::class, 'login' => [
                'alternatives' => 'collapsed',
                'last_method'  => ['enabled' => true, 'cookie_name' => 'app.last-way_1', 'ttl' => 3600, 'consent' => 'app.consent'],
            ]]],
        ]]);

        self::assertSame('collapsed', $config['profiles']['default']['login']['alternatives']);
        self::assertSame(['enabled' => true, 'cookie_name' => 'app.last-way_1', 'ttl' => 3600, 'consent' => 'app.consent'], array_slice($config['profiles']['default']['login']['last_method'], 0, 4));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidLogin(): iterable
    {
        yield 'unknown layout' => [['alternatives' => 'hidden']];
        yield 'cookie name with a space' => [['last_method' => ['cookie_name' => 'last method']]];
        yield 'cookie name with a newline' => [['last_method' => ['cookie_name' => "last\n"]]];
        yield 'empty cookie name' => [['last_method' => ['cookie_name' => '']]];
        yield 'ttl under an hour' => [['last_method' => ['ttl' => 60]]];
        yield 'ttl over two years' => [['last_method' => ['ttl' => 63_072_001]]];
        yield 'blank consent id' => [['last_method' => ['consent' => '  ']]];
        yield 'consent not a string' => [['last_method' => ['consent' => ['x']]]];
    }

    /**
     * @param array<string, mixed> $login
     */
    #[DataProvider('invalidLogin')]
    public function testInvalidLoginOptions(array $login): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => ['user_class' => TestUser::class, 'login' => $login]],
        ]]);
    }

    public function testSocialLoginProviderMarkOnWhiteAcceptsAuto(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['provider_marks' => ['google' => ['path' => 'images/g.svg', 'on_white' => 'auto']]],
            ]],
        ]]);
        self::assertSame('auto', $config['profiles']['default']['social_login']['provider_marks']['google']['on_white']);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('true, false or "auto"');
        (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['provider_marks' => ['google' => ['path' => 'images/g.svg', 'on_white' => 'dark']]],
            ]],
        ]]);
    }

    public function testSocialLoginProviderMarkRejectsAnUnusableEntry(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('provider_marks');

        (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['provider_marks' => ['google' => 42]],
            ]],
        ]]);
    }

    /**
     * 1.48 social_login.authorization_params: a per-provider map of extra authorization-request parameters; the
     * protocol parameters the bundle owns are refused.
     */
    public function testSocialLoginAuthorizationParams(): void
    {
        $processor = new Processor();
        $defaults  = $processor->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => ['user_class' => TestUser::class]],
        ]]);
        self::assertSame([], $defaults['profiles']['default']['social_login']['authorization_params']);

        $config = $processor->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['authorization_params' => [
                    'google' => ['prompt' => 'select_account', 'access_type' => 'offline'],
                    'my-idp' => ['prompt' => null],
                ]],
            ]],
        ]]);
        self::assertSame([
            'google' => ['prompt' => 'select_account', 'access_type' => 'offline'],
            'my-idp' => ['prompt' => null],
        ], $config['profiles']['default']['social_login']['authorization_params']);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function reservedAuthorizationParams(): iterable
    {
        yield 'state' => ['state'];
        yield 'redirect_uri' => ['redirect_uri'];
        yield 'another case' => ['Scope'];
    }

    #[DataProvider('reservedAuthorizationParams')]
    public function testSocialLoginAuthorizationParamsRefuseTheBundlesOwnParameters(string $name): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('owned by the bundle');

        (new Processor())->processConfiguration(new Configuration(), [[
            'profiles' => ['default' => [
                'user_class'   => TestUser::class,
                'social_login' => ['authorization_params' => ['google' => [$name => 'attacker']]],
            ]],
        ]]);
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function passwordResetFields(): iterable
    {
        yield 'token property' => ['token_field', 'resetToken', true];
        yield 'embeddable path' => ['token_expires_field', 'security.resetExpiresAt', true];
        yield 'dql injection' => ['token_field', 'passwordResetToken IS NOT NULL OR u.id', false];
        yield 'quote' => ['token_field', "x'", false];
        yield 'leading digit' => ['token_expires_field', '1field', false];
        yield 'trailing dot' => ['token_field', 'security.', false];
    }

    #[DataProvider('passwordResetFields')]
    public function testPasswordResetFieldsMustBePropertyPaths(string $key, string $value, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(InvalidConfigurationException::class);
            $this->expectExceptionMessage('password_reset.' . $key);
        }

        // 2.14.3: checked on the processed configuration, in the extension's load().
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        (new NowoAuthKitExtension())->load([[
            'profiles' => ['default' => ['user_class' => TestUser::class, 'password_reset' => [$key => $value]]],
        ]], $container);
        /** @var array<string, array<string, array<string, mixed>>> $profiles */
        $profiles = $container->getParameter('nowo_auth_kit.profiles');

        self::assertSame($value, $profiles['default']['password_reset'][$key]);
    }

    public function testOidcDefaultsAndAlgorithmAllowList(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [['profiles' => ['default' => ['user_class' => TestUser::class]]]]);
        self::assertSame(['RS256', 'RS384', 'RS512', 'ES256', 'ES384', 'ES512'], $config['oidc']['allowed_algorithms']);
        self::assertSame('cache.app', $config['oidc']['cache_pool']);
        self::assertSame(60, $config['oidc']['clock_skew']);
        self::assertSame(30, $config['oidc']['discovery_failure_ttl']);
        self::assertSame(20, $config['profiles']['default']['social_login']['start_rate_limit']);
        self::assertSame(60, $config['profiles']['default']['social_login']['start_rate_window']);

        foreach ([['none'], ['HS256'], []] as $algorithms) {
            try {
                // 2.14.3: checked on the processed configuration, in the extension's load().
                $container = new ContainerBuilder();
                $container->setParameter('kernel.debug', false);
                (new NowoAuthKitExtension())->load([['profiles' => ['default' => ['user_class' => TestUser::class]], 'oidc' => ['allowed_algorithms' => $algorithms]]], $container);
                self::fail('Expected the configuration to be refused.');
            } catch (InvalidConfigurationException $e) {
                self::assertStringContainsString('allowed_algorithms', $e->getMessage());
            }
        }
    }
}
