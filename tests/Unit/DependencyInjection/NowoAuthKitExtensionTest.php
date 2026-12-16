<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\DependencyInjection;

use InvalidArgumentException;
use Nowo\AuthKitBundle\Admin\AdminUserCreator;
use Nowo\AuthKitBundle\Command\CreateAdminCommand;
use Nowo\AuthKitBundle\Controller\LoginController;
use Nowo\AuthKitBundle\DependencyInjection\Configuration;
use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use Nowo\AuthKitBundle\Doctrine\IdentityCollationListener;
use Nowo\AuthKitBundle\Doctrine\TablePrefixListener;
use Nowo\AuthKitBundle\Flash\AuthKitFlashMessenger;
use Nowo\AuthKitBundle\Locale\PreferredLocaleAwareRecipientLocaleResolver;
use Nowo\AuthKitBundle\Locale\RecipientLocale;
use Nowo\AuthKitBundle\Locale\RecipientLocaleResolverInterface;
use Nowo\AuthKitBundle\Mailer\AlwaysOutboundMailReadyChecker;
use Nowo\AuthKitBundle\Mailer\OutboundMailReadyCheckerInterface;
use Nowo\AuthKitBundle\Routing\AbsoluteUrlGenerator;
use Nowo\AuthKitBundle\Routing\PublicUrlGenerator;
use Nowo\AuthKitBundle\Security\RegistrationGate;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\SocialLogin\OAuth2Client;
use Nowo\AuthKitBundle\Twig\AuthKitFlashExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

final class NowoAuthKitExtensionTest extends TestCase
{
    private NowoAuthKitExtension $extension;

    private ContainerBuilder $container;

    protected function setUp(): void
    {
        $this->extension = new NowoAuthKitExtension();
        $this->container = new ContainerBuilder();
    }

    public function testGetAlias(): void
    {
        self::assertSame('nowo_auth_kit', $this->extension->getAlias());
    }

    public function testLoadSetsParametersAndServices(): void
    {
        $this->extension->load([[
            'user_class'        => 'App\\Entity\\User',
            'registration_mode' => 'always',
            'registration_role' => 'ROLE_ADMIN',
        ]], $this->container);

        self::assertFalse($this->container->getParameter('nowo_auth_kit.login_throttle_required'));
        self::assertSame('App\\Entity\\User', $this->container->getParameter('nowo_auth_kit.user_class'));
        self::assertSame('always', $this->container->getParameter('nowo_auth_kit.registration_mode'));
        self::assertSame('ROLE_ADMIN', $this->container->getParameter('nowo_auth_kit.registration_role'));
        self::assertSame(3600, $this->container->getParameter('nowo_auth_kit.magic_login.admin_link.lifetime'));
        self::assertSame(['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'], $this->container->getParameter('nowo_auth_kit.magic_login.admin_link.protected_roles'));
        $embed     = $this->container->getParameter('nowo_auth_kit.embed');
        $templates = $this->container->getParameter('nowo_auth_kit.templates');
        $css       = $this->container->getParameter('nowo_auth_kit.css');
        self::assertIsArray($embed);
        self::assertIsArray($templates);
        self::assertIsArray($css);
        self::assertSame('disabled', $embed['mode']);
        self::assertSame(
            ['@NowoUiKit/form/nowo_ui_layout.html.twig', '@NowoAuthKitBundle/form/password_toggle_widget.html.twig'],
            $templates['form_theme'],
        );
        self::assertSame('nowo-auth-kit__button', $css['button_class']);
        self::assertTrue($this->container->hasDefinition(LoginController::class));
        self::assertTrue($this->container->hasDefinition(RegistrationGate::class));
        self::assertTrue($this->container->hasAlias(OutboundMailReadyCheckerInterface::class));
        self::assertSame(
            AlwaysOutboundMailReadyChecker::class,
            (string) $this->container->getAlias(OutboundMailReadyCheckerInterface::class),
        );
    }

    public function testLoadSetsLoginThrottleRequiredTrue(): void
    {
        $this->extension->load([[
            'user_class'              => 'App\\Entity\\User',
            'login_throttle_required' => true,
        ]], $this->container);

        self::assertTrue($this->container->getParameter('nowo_auth_kit.login_throttle_required'));
    }

    public function testLoadSetsSlideToConfirmAssetsWhenEnabled(): void
    {
        $this->extension->load([[
            'user_class'       => 'App\\Entity\\User',
            'slide_to_confirm' => ['enabled' => true, 'qr_login_approve' => 'danger'],
        ]], $this->container);

        self::assertTrue($this->container->getParameter('nowo_auth_kit.slide_to_confirm_assets'));
        $slide = $this->container->getParameter('nowo_auth_kit.slide_to_confirm');
        self::assertIsArray($slide);
        self::assertTrue($slide['enabled']);
        self::assertSame('danger', $slide['qr_login_approve']);
    }

    public function testLoadSetsSlideToConfirmAssetsFalseByDefault(): void
    {
        $this->extension->load([['user_class' => 'App\\Entity\\User']], $this->container);

        self::assertFalse($this->container->getParameter('nowo_auth_kit.slide_to_confirm_assets'));
        self::assertFalse($this->container->getParameter('nowo_auth_kit.device_intelligence_assets'));
        self::assertFalse($this->container->getParameter('nowo_auth_kit.otp_input_assets'));
    }

    public function testLoadSetsDeviceIntelligenceAssetsWhenEnabled(): void
    {
        $this->extension->load([[
            'user_class'          => 'App\\Entity\\User',
            'device_intelligence' => ['enabled' => true, 'new_device_notify' => true],
        ]], $this->container);

        self::assertTrue($this->container->getParameter('nowo_auth_kit.device_intelligence_assets'));
        $config = $this->container->getParameter('nowo_auth_kit.device_intelligence');
        self::assertIsArray($config);
        self::assertTrue($config['enabled']);
        self::assertTrue($config['new_device_notify']);
        self::assertSame('/_device/collect', $this->container->getParameter('nowo_auth_kit.device_intelligence_collect_endpoint'));
    }

    public function testLoadSkipsDeviceIntelligenceAssetsWhenCollectDisabled(): void
    {
        $this->extension->load([[
            'user_class'          => 'App\\Entity\\User',
            'device_intelligence' => [
                'enabled'               => true,
                'collect_on_auth_pages' => false,
            ],
        ]], $this->container);

        self::assertFalse($this->container->getParameter('nowo_auth_kit.device_intelligence_assets'));
    }

    public function testLoadSetsOtpInputAssetsWhenEnabled(): void
    {
        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'otp_input'  => ['enabled' => true],
        ]], $this->container);

        self::assertTrue($this->container->getParameter('nowo_auth_kit.otp_input_assets'));
        $config = $this->container->getParameter('nowo_auth_kit.otp_input');
        self::assertIsArray($config);
        self::assertTrue($config['enabled']);
        self::assertTrue($config['password_reset_code']);
    }

    /**
     * Audit QV-L1: the package installed but its bundle not registered has no `nowo_otp_input` asset package.
     */
    public function testLoadSkipsOtpInputAssetsWhenTheBundleIsNotRegistered(): void
    {
        $this->container->setParameter('kernel.bundles', []);
        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'otp_input'  => ['enabled' => true],
        ]], $this->container);
        self::assertFalse($this->container->getParameter('nowo_auth_kit.otp_input_assets'));

        $registered = new ContainerBuilder();
        $registered->setParameter('kernel.bundles', ['NowoOtpInputBundle' => 'Nowo\\OtpInputBundle\\NowoOtpInputBundle']);
        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'otp_input'  => ['enabled' => true],
        ]], $registered);
        self::assertTrue($registered->getParameter('nowo_auth_kit.otp_input_assets'));
    }

    public function testLoadSkipsOtpInputAssetsWhenNoFieldUsesIt(): void
    {
        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'otp_input'  => [
                'enabled'             => true,
                'password_reset_code' => false,
                'mfa_code'            => false,
            ],
        ]], $this->container);

        self::assertFalse($this->container->getParameter('nowo_auth_kit.otp_input_assets'));
    }

    public function testLoadSetsOtpInputAssetsForTheMfaCodeAlone(): void
    {
        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'otp_input'  => [
                'enabled'             => true,
                'password_reset_code' => false,
            ],
        ]], $this->container);

        self::assertTrue($this->container->getParameter('nowo_auth_kit.otp_input_assets'), '1.51: mfa_code defaults to true.');
        $config = $this->container->getParameter('nowo_auth_kit.otp_input');
        self::assertIsArray($config);
        self::assertTrue($config['mfa_code']);
        self::assertFalse($config['mfa_code_autosubmit']);
    }

    public function testLoadRejectsUnknownDefaultProfile(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->extension->load([[
            'default_profile' => 'missing',
            'profiles'        => [
                'default' => ['user_class' => 'App\\Entity\\User'],
            ],
        ]], $this->container);
    }

    public function testLoadRejectsDuplicateUserClasses(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->extension->load([[
            'profiles' => [
                'default' => ['user_class' => 'App\\Entity\\User'],
                'admin'   => ['user_class' => 'App\\Entity\\User'],
            ],
        ]], $this->container);
    }

    public function testLoadRejectsDuplicateRouteNames(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->extension->load([[
            'profiles' => [
                'default' => [
                    'user_class' => 'App\\Entity\\User',
                    'routes'     => [
                        'login' => ['path' => '/login', 'name' => 'app_login'],
                    ],
                ],
                'admin' => [
                    'user_class' => 'App\\Entity\\Admin',
                    'routes'     => [
                        'login' => ['path' => '/admin/login', 'name' => 'app_login'],
                    ],
                ],
            ],
        ]], $this->container);
    }

    public function testPhoneVerificationProfilesShareOneCodePool(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('phone_verification.cache_pool" must be the same pool in every profile');

        // The admin profile renames every default route (only the pools may clash).
        $defaults    = (new Processor())->processConfiguration(new Configuration(), [['profiles' => ['default' => ['user_class' => 'App\\Entity\\User']]]]);
        $adminRoutes = [];
        foreach ($defaults['profiles']['default']['routes'] as $key => $route) {
            $adminRoutes[$key] = ['path' => '/admin' . $route['path'], 'name' => 'admin_' . $route['name']];
        }

        $this->extension->load([[
            'profiles' => [
                'default' => [
                    'user_class'         => 'App\\Entity\\User',
                    'phone_verification' => ['enabled' => true, 'cache_pool' => 'cache.app'],
                ],
                'admin' => [
                    'user_class'         => 'App\\Entity\\Admin',
                    'routes'             => $adminRoutes,
                    'phone_verification' => ['enabled' => true, 'cache_pool' => 'cache.admin', 'routes' => [
                        'account' => ['name' => 'admin_phone'],
                        'send'    => ['name' => 'admin_phone_send'],
                        'confirm' => ['name' => 'admin_phone_confirm'],
                        'reauth'  => ['name' => 'admin_phone_reauth'],
                    ]],
                ],
            ],
        ]], $this->container);
    }

    public function testLoadRejectsEmptyUserClass(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->extension->load([[
            'profiles' => [
                'default' => ['user_class' => ''],
            ],
        ]], $this->container);
    }

    public function testLoadUsesConfiguredOutboundMailReadyChecker(): void
    {
        $this->extension->load([[
            'user_class'                  => 'App\\Entity\\User',
            'outbound_mail_ready_checker' => 'app.auth_kit.mail_ready_checker',
        ]], $this->container);

        self::assertSame(
            'app.auth_kit.mail_ready_checker',
            (string) $this->container->getAlias(OutboundMailReadyCheckerInterface::class),
        );
    }

    public function testPrependRegistersAuthKitAssetPackage(): void
    {
        $container = new ContainerBuilder();
        // An unrelated extension: a real one, a mock's null namespace is a deprecated array offset on PHP 8.5.
        $container->registerExtension(new class extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'other';
            }
        });
        $container->registerExtension($this->createFrameworkExtensionStub());

        $this->extension->prepend($container);

        self::assertSame(
            [['assets' => ['packages' => ['nowo_auth_kit' => ['base_path' => '/bundles/nowoauthkit']]]]],
            $container->getExtensionConfig('framework'),
        );
    }

    public function testPrependSkipsWhenFrameworkExtensionIsMissing(): void
    {
        $container = new ContainerBuilder();

        $this->extension->prepend($container);

        self::assertSame([], $container->getExtensionConfig('framework'));
    }

    public function testPrependSeedsFormKitAuthKitProfileWhenHostUnset(): void
    {
        $container = new ContainerBuilder();
        $this->registerStubExtension($container, 'nowo_form_kit');
        $container->registerExtension($this->createFrameworkExtensionStub());

        $this->extension->prepend($container);

        $found = false;
        foreach ($container->getExtensionConfig('nowo_form_kit') as $cfg) {
            if (($cfg['css_framework'] ?? null) === 'bootstrap'
                && isset($cfg['profiles']['auth_kit']['alias'])
                && $cfg['profiles']['auth_kit']['alias'] === 'auth_kit'
            ) {
                $found = true;
                self::assertSame('NowoAuthKitBundle', $cfg['profiles']['auth_kit']['translation_domain']);
                self::assertFalse($cfg['profiles']['auth_kit']['auto_placeholder']);
                self::assertFalse($cfg['profiles']['auth_kit']['auto_help']);
                // REQ-UI-003: no framework classes seeded; the UiKit form theme paints inputs through theme slots
                self::assertArrayNotHasKey('defaults', $cfg['profiles']['auth_kit']);
                self::assertArrayNotHasKey('field_types', $cfg['profiles']['auth_kit']);
                break;
            }
        }
        self::assertTrue($found, 'Expected nowo_form_kit auth_kit profile and css_framework bootstrap.');
    }

    public function testPrependDoesNotOverrideExplicitFormKitHostConfig(): void
    {
        $container = new ContainerBuilder();
        $this->registerStubExtension($container, 'nowo_form_kit');
        $container->prependExtensionConfig('nowo_form_kit', [
            'css_framework' => 'none',
            'profiles'      => [
                'auth_kit' => [
                    'alias'              => 'auth_kit',
                    'translation_domain' => 'HostDomain',
                ],
            ],
        ]);
        $container->registerExtension($this->createFrameworkExtensionStub());

        $this->extension->prepend($container);

        $bootstrapSeed = false;
        $authKitReseed = false;
        foreach ($container->getExtensionConfig('nowo_form_kit') as $cfg) {
            if (($cfg['css_framework'] ?? null) === 'bootstrap') {
                $bootstrapSeed = true;
            }
            if (isset($cfg['profiles']['auth_kit']['translation_domain'])
                && $cfg['profiles']['auth_kit']['translation_domain'] === 'NowoAuthKitBundle'
            ) {
                $authKitReseed = true;
            }
        }
        self::assertFalse($bootstrapSeed, 'Must not prepend FormKit css_framework when host already set it.');
        self::assertFalse($authKitReseed, 'Must not re-seed auth_kit profile when host already defined it.');
    }

    public function testPrependSeedsOnlyFormKitProfileWhenHostCssFrameworkSet(): void
    {
        $container = new ContainerBuilder();
        $this->registerStubExtension($container, 'nowo_form_kit');
        $container->prependExtensionConfig('nowo_form_kit', [
            'css_framework' => 'foundation',
        ]);
        $container->registerExtension($this->createFrameworkExtensionStub());

        $this->extension->prepend($container);

        $profileSeeded = false;
        foreach ($container->getExtensionConfig('nowo_form_kit') as $cfg) {
            if (($cfg['css_framework'] ?? null) === 'bootstrap') {
                self::fail('Must not re-seed css_framework when host already set it.');
            }
            if (isset($cfg['profiles']['auth_kit'])) {
                $profileSeeded = true;
            }
        }
        self::assertTrue($profileSeeded);
    }

    public function testPrependSkipsFormKitWhenExtensionMissing(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->createFrameworkExtensionStub());

        $this->extension->prepend($container);

        self::assertSame([], $container->getExtensionConfig('nowo_form_kit'));
    }

    private function registerStubExtension(ContainerBuilder $container, string $alias): void
    {
        $container->registerExtension(new class($alias) extends Extension {
            public function __construct(private readonly string $extensionAlias)
            {
            }

            public function getAlias(): string
            {
                return $this->extensionAlias;
            }

            public function load(array $configs, ContainerBuilder $container): void
            {
            }
        });
    }

    private function createFrameworkExtensionStub(): ExtensionInterface
    {
        return new class implements ExtensionInterface {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getNamespace(): string
            {
                return 'http://example.com/schema/dic/framework';
            }

            public function getXsdValidationBasePath(): string
            {
                return __DIR__;
            }

            public function getAlias(): string
            {
                return 'framework';
            }
        };
    }

    public function testLoadRegistersFlashRecipientLocaleAndCreateAdminDefaults(): void
    {
        $this->extension->load([['user_class' => 'App\\Entity\\User']], $this->container);

        self::assertTrue($this->container->getParameter('nowo_auth_kit.flash.translate'));
        self::assertSame(['messages', 'NowoAuthKitBundle'], $this->container->getParameter('nowo_auth_kit.flash.twig_filter_domains'));
        self::assertTrue($this->container->getParameter('nowo_auth_kit.recipient_locale.enabled'));
        self::assertSame(12, $this->container->getParameter('nowo_auth_kit.create_admin.min_password_length'));
        self::assertSame(['ROLE_ADMIN'], $this->container->getParameter('nowo_auth_kit.create_admin.roles'));
        self::assertTrue($this->container->hasDefinition(AuthKitFlashExtension::class));
        self::assertTrue($this->container->hasDefinition(AuthKitFlashMessenger::class));
        self::assertTrue($this->container->hasDefinition(CreateAdminCommand::class));
        self::assertTrue($this->container->hasDefinition(AdminUserCreator::class));
        self::assertTrue($this->container->hasDefinition(RecipientLocale::class));
        self::assertSame(
            PreferredLocaleAwareRecipientLocaleResolver::class,
            (string) $this->container->getAlias(RecipientLocaleResolverInterface::class),
        );
    }

    public function testLoadAppliesFlashRecipientLocaleAndCreateAdminOverrides(): void
    {
        $this->extension->load([[
            'user_class'       => 'App\\Entity\\User',
            'flash'            => ['translate' => false, 'twig_filter' => false, 'twig_filter_domains' => ['NowoAuthKitBundle']],
            'recipient_locale' => ['enabled' => false, 'resolver' => 'app.recipient_locale_resolver'],
            'create_admin'     => ['min_password_length' => 16, 'roles' => ['ROLE_SUPER_ADMIN']],
        ]], $this->container);

        self::assertFalse($this->container->getParameter('nowo_auth_kit.flash.translate'));
        self::assertSame(['NowoAuthKitBundle'], $this->container->getParameter('nowo_auth_kit.flash.twig_filter_domains'));
        self::assertFalse($this->container->hasDefinition(AuthKitFlashExtension::class));
        self::assertFalse($this->container->getParameter('nowo_auth_kit.recipient_locale.enabled'));
        self::assertSame('app.recipient_locale_resolver', (string) $this->container->getAlias(RecipientLocaleResolverInterface::class));
        self::assertSame(16, $this->container->getParameter('nowo_auth_kit.create_admin.min_password_length'));
        self::assertSame(['ROLE_SUPER_ADMIN'], $this->container->getParameter('nowo_auth_kit.create_admin.roles'));
    }

    public function testHttpClientTimeoutsDefaultAndWireOAuth2Client(): void
    {
        $this->extension->load([['user_class' => 'App\\Entity\\User']], $this->container);

        self::assertSame(10.0, $this->container->getParameter('nowo_auth_kit.http_client.timeout'));
        self::assertSame(20.0, $this->container->getParameter('nowo_auth_kit.http_client.max_duration'));
        $client = $this->container->getDefinition(OAuth2Client::class);
        self::assertSame('%nowo_auth_kit.http_client.timeout%', $client->getArgument('$timeout'));
        self::assertSame('%nowo_auth_kit.http_client.max_duration%', $client->getArgument('$maxDuration'));
    }

    public function testHttpClientTimeoutsCanBeConfigured(): void
    {
        $this->extension->load([[
            'user_class'  => 'App\\Entity\\User',
            'http_client' => ['timeout' => 3, 'max_duration' => 8.5],
        ]], $this->container);

        self::assertSame(3.0, $this->container->getParameter('nowo_auth_kit.http_client.timeout'));
        self::assertSame(8.5, $this->container->getParameter('nowo_auth_kit.http_client.max_duration'));
    }

    public function testHttpClientRejectsMaxDurationBelowTimeout(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('max_duration (5) must be greater than or equal to timeout (10)');

        $this->extension->load([[
            'user_class'  => 'App\\Entity\\User',
            'http_client' => ['timeout' => 10, 'max_duration' => 5],
        ]], $this->container);
    }

    public function testTablePrefixListenerIsRemovedWhenPrefixIsEmpty(): void
    {
        $this->extension->load([['user_class' => 'App\\Entity\\User']], $this->container);

        self::assertSame('', $this->container->getParameter('nowo_auth_kit.doctrine.table_prefix'));
        self::assertFalse($this->container->hasDefinition(TablePrefixListener::class));
    }

    public function testTablePrefixListenerIsRegisteredWhenPrefixIsSet(): void
    {
        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'doctrine'   => ['table_prefix' => 'app_'],
        ]], $this->container);

        self::assertSame('app_', $this->container->getParameter('nowo_auth_kit.doctrine.table_prefix'));
        $listener = $this->container->getDefinition(TablePrefixListener::class);
        self::assertSame('%nowo_auth_kit.doctrine.table_prefix%', $listener->getArgument('$tablePrefix'));
        self::assertSame([['event' => 'loadClassMetadata']], $listener->getTag('doctrine.event_listener'));
    }

    /** REQ-SEC-006 (1.47.0): the identity collation listener is tagged only when the bundle maps its entities. */
    public function testTheIdentityCollationListenerFollowsTheMapping(): void
    {
        $this->extension->load([['user_class' => 'App\\Entity\\User', 'doctrine' => ['register_mapping' => true]]], $this->container);
        self::assertSame([['event' => 'postGenerateSchema']], $this->container->getDefinition(IdentityCollationListener::class)->getTag('doctrine.event_listener'));

        $container = new ContainerBuilder();
        $this->extension->load([['user_class' => 'App\\Entity\\User', 'doctrine' => ['register_mapping' => false]]], $container);
        self::assertSame([], $container->getDefinition(IdentityCollationListener::class)->getTag('doctrine.event_listener'));
    }

    public function testTablePrefixRejectsInvalidCharacters(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('use letters, digits and underscores only');

        $this->extension->load([[
            'user_class' => 'App\\Entity\\User',
            'doctrine'   => ['table_prefix' => 'app-'],
        ]], $this->container);
    }

    public function testAbsoluteUrlBaseUriDefaultsToNullAndRegistersGenerator(): void
    {
        $this->extension->load([['user_class' => 'App\\Entity\\User']], $this->container);

        self::assertNull($this->container->getParameter('nowo_auth_kit.absolute_url.base_uri'));
        self::assertSame(
            '%nowo_auth_kit.absolute_url.base_uri%',
            $this->container->getDefinition(AbsoluteUrlGenerator::class)->getArgument('$baseUri'),
        );
    }

    public function testAbsoluteUrlBaseUriFromEnvIsResolvedAndValidatedAtRuntime(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->extension);
        $container->loadFromExtension('nowo_auth_kit', [
            'user_class'   => 'App\\Entity\\User',
            'absolute_url' => ['base_uri' => '%env(AUTH_KIT_TEST_BASE_URI)%'],
        ]);
        $container->register('router', UrlGenerator::class)
            ->setArguments([new RouteCollection(), new RequestContext()]);
        $container->setAlias(UrlGeneratorInterface::class, 'router');
        $container->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                // Keep only the generator under test (the rest of the bundle needs Doctrine, cache, Twig…).
                foreach (array_keys($container->getDefinitions()) as $id) {
                    if (str_starts_with($id, 'Nowo\\') && $id !== AbsoluteUrlGenerator::class && $id !== PublicUrlGenerator::class) {
                        $container->removeDefinition($id);
                    }
                }
                // 2.11: the public settings-port alias would point at a removed provider.
                $container->removeAlias(AuthKitConfigProviderInterface::class);
                $container->getDefinition(AbsoluteUrlGenerator::class)->setPublic(true);
            }
        });

        $_SERVER['AUTH_KIT_TEST_BASE_URI'] = 'https://app.example.com/portal';

        try {
            $container->compile(true);
            $generator = $container->get(AbsoluteUrlGenerator::class);
            self::assertInstanceOf(AbsoluteUrlGenerator::class, $generator);
            self::assertTrue($generator->isEnabled());
            self::assertInstanceOf(PublicUrlGenerator::class, $container->get('nowo_auth_kit.public_url_generator'));
        } finally {
            unset($_SERVER['AUTH_KIT_TEST_BASE_URI']);
        }
    }
}
