<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\DependencyInjection;

use InvalidArgumentException;
use LogicException;
use Nowo\AuthKitBundle\Availability\FeatureAvailability;
use Nowo\AuthKitBundle\Command\PurgeInvitationsCommand;
use Nowo\AuthKitBundle\Config\FieldConfigNormalizer;
use Nowo\AuthKitBundle\Config\RememberMeConfigResolver;
use Nowo\AuthKitBundle\Controller\InvitationAcceptController;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialHealthReporter;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialSecretChangeListener;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\AuthKitPortsPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\AvailabilityCheckersPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\ConflictResponsePass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\EntityManagerOptionPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\MultiAccountPass;
use Nowo\AuthKitBundle\DependencyInjection\Compiler\PrivateEntityManagerPass;
use Nowo\AuthKitBundle\Doctrine\AuthKitEntityManager;
use Nowo\AuthKitBundle\Doctrine\AuthKitExactKeyColumns;
use Nowo\AuthKitBundle\Doctrine\AuthKitManagerRegistry;
use Nowo\AuthKitBundle\Doctrine\EnterpriseSecretEncryptionGuard;
use Nowo\AuthKitBundle\Doctrine\EntityManagerRecovery;
use Nowo\AuthKitBundle\Doctrine\IdentityCollationListener;
use Nowo\AuthKitBundle\Doctrine\PasswordResetCollationListener;
use Nowo\AuthKitBundle\Doctrine\PasswordResetTableInvalidationListener;
use Nowo\AuthKitBundle\Doctrine\PrivateEntityManagerMiddleware;
use Nowo\AuthKitBundle\Doctrine\PrivateEntityManagerSubscriber;
use Nowo\AuthKitBundle\Doctrine\TablePrefixListener;
use Nowo\AuthKitBundle\Doctrine\UnitOfWorkBoundaries;
use Nowo\AuthKitBundle\Enum\RegistrationMode;
use Nowo\AuthKitBundle\EventSubscriber\StorageFailureSubscriber;
use Nowo\AuthKitBundle\Form\OtpInputTypeResolver;
use Nowo\AuthKitBundle\Identity\ExactIdentifierNormalizer;
use Nowo\AuthKitBundle\Identity\LowercaseAsciiEmailIdentifierNormalizer;
use Nowo\AuthKitBundle\Identity\UserIdentifierNormalizerInterface;
use Nowo\AuthKitBundle\Invitation\InvitationAcceptor;
use Nowo\AuthKitBundle\Invitation\InvitationGrantHandlerInterface;
use Nowo\AuthKitBundle\Invitation\Security\InvitationActionPolicyInterface;
use Nowo\AuthKitBundle\Invitation\Security\InvitationsAccessGuard;
use Nowo\AuthKitBundle\Invitation\Security\RoleInvitationsAccessChecker;
use Nowo\AuthKitBundle\Locale\RecipientLocaleResolverInterface;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\MagicLogin\AdminMagicLinkIssuer;
use Nowo\AuthKitBundle\Mailer\AlwaysOutboundMailReadyChecker;
use Nowo\AuthKitBundle\Mailer\OutboundMailReadyCheckerInterface;
use Nowo\AuthKitBundle\Mfa\EventSubscriber\MfaAuthenticationSubscriber;
use Nowo\AuthKitBundle\Mfa\EventSubscriber\MfaSessionsSubscriber;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\MfaOwnerResolver;
use Nowo\AuthKitBundle\Mfa\MfaStore;
use Nowo\AuthKitBundle\Mfa\PersonalData\MfaPersonalDataEraser;
use Nowo\AuthKitBundle\Mfa\PersonalData\MfaPersonalDataExportProvider;
use Nowo\AuthKitBundle\MultiAccount\AccountVault;
use Nowo\AuthKitBundle\MultiAccount\AccountVaultStore;
use Nowo\AuthKitBundle\MultiAccount\EventSubscriber\MultiAccountSubscriber;
use Nowo\AuthKitBundle\MultiAccount\PersonalData\AccountSwitcherPersonalDataEraser;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetTokenManagerInterface;
use Nowo\AuthKitBundle\PasswordReset\ProfilePasswordResetTokenManager;
use Nowo\AuthKitBundle\PersonalData\DefaultInvitationPersonalDataSubjectResolver;
use Nowo\AuthKitBundle\PersonalData\DoctrineInvitationPersonalData;
use Nowo\AuthKitBundle\PersonalData\DoctrineSocialAccountPersonalDataExporter;
use Nowo\AuthKitBundle\PersonalData\DormantAccountSwitcherPersonalDataEraser;
use Nowo\AuthKitBundle\PersonalData\DormantMfaPersonalDataEraser;
use Nowo\AuthKitBundle\PersonalData\InvitationPersonalDataEraserInterface;
use Nowo\AuthKitBundle\PersonalData\InvitationPersonalDataExporterInterface;
use Nowo\AuthKitBundle\PersonalData\InvitationPersonalDataSubjectResolverInterface;
use Nowo\AuthKitBundle\PersonalData\InvitationUserKitEraser;
use Nowo\AuthKitBundle\PersonalData\InvitationUserKitExportProvider;
use Nowo\AuthKitBundle\PersonalData\SocialAccountPersonalDataEraser;
use Nowo\AuthKitBundle\PersonalData\SocialAccountPersonalDataExporterInterface;
use Nowo\AuthKitBundle\PersonalData\SocialAccountUserKitExportProvider;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationThrottle;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\QrLogin\QrLoginSmsStepUp;
use Nowo\AuthKitBundle\Repository\InvitationRepository;
use Nowo\AuthKitBundle\Repository\QrLoginChallengeRepository;
use Nowo\AuthKitBundle\Repository\SocialLoginAccountRepository;
use Nowo\AuthKitBundle\Repository\SocialLoginCredentialRepository;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Security\LoginTarget\BackgroundTargetPathPreserver;
use Nowo\AuthKitBundle\Security\LoginTarget\LoginTargetCacheWarmer;
use Nowo\AuthKitBundle\Security\LoginTarget\LoginTargetGuard;
use Nowo\AuthKitBundle\Security\LoginTarget\LoginTargetPolicy;
use Nowo\AuthKitBundle\Security\LoginTarget\LoginTargetVoterInterface;
use Nowo\AuthKitBundle\Security\SessionExpired\SessionExpiredResponder;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\AuthKitSettingsSection;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use Nowo\AuthKitBundle\Settings\InstanceSettingsAuthKitConfigProvider;
use Nowo\AuthKitBundle\SocialLogin\OAuth2Client;
use Nowo\AuthKitBundle\SocialLogin\Oidc\JwksProvider;
use Nowo\AuthKitBundle\SocialLogin\Oidc\OidcClient;
use Nowo\AuthKitBundle\SocialLogin\Oidc\OidcDiscovery;
use Nowo\AuthKitBundle\SocialLogin\SocialAccountLinker;
use Nowo\AuthKitBundle\SocialLogin\SocialCallbackStepInterface;
use Nowo\AuthKitBundle\SocialLogin\SocialLoginTestHandlerInterface;
use Nowo\AuthKitBundle\Transaction\AuthKitTransactionRunner;
use Nowo\AuthKitBundle\Twig\AuthKitFlashExtension;
use Nowo\AuthKitBundle\Webauthn\Controller\WebauthnMfaController;
use Nowo\AuthKitBundle\Webauthn\EventSubscriber\WebauthnSignedInSubscriber;
use Nowo\AuthKitBundle\Webauthn\PersonalData\WebauthnPersonalDataEraser;
use Nowo\AuthKitBundle\Webauthn\PersonalData\WebauthnPersonalDataExportProvider;
use Nowo\AuthKitBundle\Webauthn\WebauthnErasure;
use Nowo\AuthKitBundle\Webauthn\WebauthnStore;
use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Nowo\TransactionDoctrine\Symfony\Conflict\ConflictResponsePolicy;
use Nowo\UserKitBundle\PersonalData\PersonalDataEraserInterface;
use Nowo\UserKitBundle\PersonalData\PersonalDataExportProviderInterface;
use Nowo\UserKitBundle\Sessions\Event\UserSessionsRevokedEvent;
use OneLogin\Saml2\Auth;
use Psr\Clock\ClockInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Argument\BoundArgument;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\ParameterCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\AuthenticationTokenCreatedEvent;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_replace_recursive;
use function array_unique;
use function array_values;
use function class_exists;
use function function_exists;
use function in_array;
use function interface_exists;
use function is_array;
use function is_bool;
use function is_string;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function trim;

use const ARRAY_FILTER_USE_KEY;

/**
 * Loads bundle configuration and registers services.
 */
final class NowoAuthKitExtension extends Extension implements PrependExtensionInterface
{
    /** Present only when the bundle entities are mapped (doctrine.register_mapping). */
    public const MAPPING_ENABLED_PARAMETER = 'nowo_auth_kit.doctrine.mapping_enabled';

    public const BUNDLE_NAME = 'NowoAuthKitBundle';

    /** 1.46.0: present when doctrine.mapping_type is xml and the bundle entities are mapped. */
    public const XML_MAPPING_ENABLED_PARAMETER = 'nowo_auth_kit.doctrine.xml_mapping_enabled';

    /** 1.46.0: present when a profile uses password_reset.storage table (attribute mapping of the reset table). */
    public const PASSWORD_RESET_MAPPING_PARAMETER = 'nowo_auth_kit.doctrine.password_reset_mapping_enabled';

    /** 1.46.0: same, with doctrine.mapping_type xml. */
    public const PASSWORD_RESET_XML_MAPPING_PARAMETER = 'nowo_auth_kit.doctrine.password_reset_xml_mapping_enabled';

    /** 2.0: the build error of `doctrine.private_entity_manager: false` (the private manager is the only mode). */
    public const PRIVATE_ENTITY_MANAGER_FALSE_ERROR = '"nowo_auth_kit.doctrine.private_entity_manager: false" is no longer supported: since 2.0 AuthKit always reads and writes its rows through its own private entity manager and never flushes the application\'s entity manager for them. Remove the option (true is accepted until 3.0 and has no effect) and flush your own pending changes yourself. See UPGRADING.md, "To 2.0.0".';

    /**
     * 1.46.0: whether AuthKit's private entity manager is registered. 2.0: always true when the AuthKit entities are
     * mapped (the private manager is the only mode), false without them. Kept for host code that reads it.
     */
    public const PRIVATE_ENTITY_MANAGER_PARAMETER = 'nowo_auth_kit.doctrine.private_entity_manager';

    /** 1.53.0: NowoTransactionDoctrineBundle's conflict policy (its `conflict_response`), when the host has it. */
    public const HOST_CONFLICT_POLICY = 'nowo_transaction_doctrine.conflict_response_policy';

    /** 1.46.0: service id prefix of the repositories bound to the private entity manager (followed by the class). */
    public const PRIVATE_REPOSITORY_PREFIX = 'nowo_auth_kit.private_entity_manager.repository.';

    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config        = $this->processConfiguration($configuration, $configs);

        $defaultProfileName = $config['default_profile'];
        if (!isset($config['profiles'][$defaultProfileName])) {
            throw new InvalidArgumentException(sprintf('The "nowo_auth_kit.default_profile" value "%s" does not match any configured profile.', $defaultProfileName));
        }

        $profiles = $config['profiles'];
        $this->assertUniqueUserClasses($profiles);
        $this->assertUniqueRouteNames($profiles);
        // 2.14.2 (webauthn) / 2.14.3: format checks of the keys a host may read from the environment, on the processed
        // configuration (an env value is checked at run time; see EnvValues).
        Configuration::assertValues($container, $config);
        foreach ($profiles as $name => $profile) {
            Configuration::assertProfileValues($container, (string) $name, $profile);
            WebauthnConfiguration::assertValues($container, (string) $name, $profile['webauthn']);
            MfaConfiguration::assertValues($container, (string) $name, $profile['mfa']);
            MultiAccountConfiguration::assertValues($container, (string) $name, $profile['multi_account']);
            PhoneVerificationConfiguration::assertValues($container, (string) $name, $profile['phone_verification']);
            InvitationsConfiguration::assertValues($container, (string) $name, $profile['invitations']);
        }
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : null;
        /* @var array<string, string>|null $bundles */
        $this->normalizeProfiles($profiles, is_array($bundles) ? $bundles : null);
        $this->assertInvitations($profiles, $config, $container);

        $defaultProfile = $profiles[$defaultProfileName];

        $container->setParameter('nowo_auth_kit.default_profile', $defaultProfileName);
        $container->setParameter('nowo_auth_kit.profiles', $profiles);
        $container->setParameter('nowo_auth_kit.user_class', $defaultProfile['user_class']);
        $container->setParameter('nowo_auth_kit.user_identifier_field', $defaultProfile['user_identifier_field']);
        $container->setParameter('nowo_auth_kit.registration_role', $defaultProfile['registration_role']);
        $container->setParameter('nowo_auth_kit.registration_mode', $defaultProfile['registration_mode']);
        $container->setParameter('nowo_auth_kit.login_fields', $defaultProfile['login_fields']);
        $container->setParameter('nowo_auth_kit.remember_me', $defaultProfile['remember_me']);
        $container->setParameter('nowo_auth_kit.password_strength', $defaultProfile['password_strength']);
        $container->setParameter('nowo_auth_kit.password_policy', $defaultProfile['password_policy']);
        $container->setParameter('nowo_auth_kit.slide_to_confirm', $defaultProfile['slide_to_confirm']);
        $container->setParameter('nowo_auth_kit.slide_to_confirm_assets', $this->anySlideToConfirmEnabled($profiles));
        $container->setParameter('nowo_auth_kit.device_intelligence', $defaultProfile['device_intelligence']);
        $container->setParameter('nowo_auth_kit.device_intelligence_assets', $this->anyDeviceIntelligenceAssets($profiles));
        $container->setParameter(
            'nowo_auth_kit.device_intelligence_collect_endpoint',
            $defaultProfile['device_intelligence']['collect_endpoint'],
        );
        $container->setParameter('nowo_auth_kit.otp_input', $defaultProfile['otp_input']);
        // 1.51 (audit QV-L1): only with NowoOtpInputBundle registered — its `nowo_otp_input` asset package is used.
        $container->setParameter(
            'nowo_auth_kit.otp_input_assets',
            $this->anyOtpInputAssets($profiles)
                && (is_array($bundles) ? isset($bundles['NowoOtpInputBundle']) : class_exists(OtpInputTypeResolver::OTP_TYPE)),
        );
        $container->setParameter(
            'nowo_auth_kit.password_toggle_assets',
            is_array($bundles) ? isset($bundles['NowoPasswordToggleBundle']) : class_exists(Configuration::PASSWORD_TOGGLE_TYPE),
        );
        $container->setParameter('nowo_auth_kit.registration_fields', $defaultProfile['registration_fields']);
        $container->setParameter('nowo_auth_kit.templates', $defaultProfile['templates']);
        $container->setParameter('nowo_auth_kit.css', $defaultProfile['css']);
        $container->setParameter('nowo_auth_kit.embed', $defaultProfile['embed']);
        $container->setParameter('nowo_auth_kit.routes', $defaultProfile['routes']);
        // Multi-account routes of the default profile, made public by nowo:auth-kit:configure-security (an anonymous
        // browser still reaches the chooser and switches to a parked account).
        $container->setParameter('nowo_auth_kit.multi_account.public_routes', ($defaultProfile['multi_account']['enabled'] ?? false) === true ? $defaultProfile['multi_account']['routes'] : []);
        $container->setParameter('nowo_auth_kit.password_reset', $defaultProfile['password_reset']);
        $container->setParameter('nowo_auth_kit.password_reset.mode', $defaultProfile['password_reset']['mode']);
        $container->setParameter('nowo_auth_kit.password_reset.delivery', $defaultProfile['password_reset']['delivery']);
        $container->setParameter('nowo_auth_kit.password_reset.token_ttl', $defaultProfile['password_reset']['token_ttl']);
        $container->setParameter('nowo_auth_kit.password_reset.token_bytes', $defaultProfile['password_reset']['token_bytes']);
        $container->setParameter('nowo_auth_kit.password_reset.code_length', $defaultProfile['password_reset']['code_length']);
        $container->setParameter('nowo_auth_kit.password_reset.code_charset', $defaultProfile['password_reset']['code_charset']);
        $container->setParameter('nowo_auth_kit.password_reset.token_field', $defaultProfile['password_reset']['token_field']);
        $container->setParameter('nowo_auth_kit.password_reset.token_expires_field', $defaultProfile['password_reset']['token_expires_field']);
        $container->setParameter('nowo_auth_kit.magic_login', $defaultProfile['magic_login']);
        $container->setParameter('nowo_auth_kit.magic_login.mode', $defaultProfile['magic_login']['mode']);
        $container->setParameter('nowo_auth_kit.magic_login.lifetime', $defaultProfile['magic_login']['lifetime']);
        $container->setParameter('nowo_auth_kit.magic_login.max_uses', $defaultProfile['magic_login']['max_uses']);
        $container->setParameter('nowo_auth_kit.magic_login.admin_link.lifetime', $defaultProfile['magic_login']['admin_link']['lifetime']);
        $container->setParameter('nowo_auth_kit.magic_login.admin_link.protected_roles', $defaultProfile['magic_login']['admin_link']['protected_roles']);
        $container->setParameter('nowo_auth_kit.social_login', $defaultProfile['social_login']);
        $container->setParameter('nowo_auth_kit.social_login.mode', $defaultProfile['social_login']['mode']);
        $container->setParameter('nowo_auth_kit.social_login.create_user_if_missing', $defaultProfile['social_login']['create_user_if_missing']);
        $container->setParameter('nowo_auth_kit.social_login.require_verified_email', $defaultProfile['social_login']['require_verified_email']);
        $container->setParameter('nowo_auth_kit.qr_login', $defaultProfile['qr_login']);
        $container->setParameter('nowo_auth_kit.qr_login.mode', $defaultProfile['qr_login']['mode']);
        $container->setParameter('nowo_auth_kit.firewall', $defaultProfile['firewall']);
        $container->setParameter('nowo_auth_kit.login_success_route', $defaultProfile['login_success_route']);
        $container->setParameter('nowo_auth_kit.locale', $config['locale']);
        $container->setParameter('nowo_auth_kit.locale.in_path', $config['locale']['in_path']);
        $container->setParameter('nowo_auth_kit.locale.default', $config['locale']['default']);
        $container->setParameter('nowo_auth_kit.locale.enabled', $config['locale']['enabled']);
        $container->setParameter('nowo_auth_kit.locale.unlocalized', $config['locale']['unlocalized']);
        $container->setParameter('nowo_auth_kit.default_locale', $config['locale']['default']);
        $container->setParameter('nowo_auth_kit.enabled_locales', $config['locale']['enabled']);
        $container->setParameter('nowo_auth_kit.locale_in_path', $config['locale']['in_path']);
        $container->setParameter('nowo_auth_kit.outbound_mail_ready_checker', $config['outbound_mail_ready_checker']);
        $container->setParameter('nowo_auth_kit.login_throttle_required', $config['login_throttle_required']);
        $container->setParameter('nowo_auth_kit.flash.translate', $config['flash']['translate']);
        $container->setParameter('nowo_auth_kit.flash.twig_filter_domains', array_values($config['flash']['twig_filter_domains']));
        $container->setParameter('nowo_auth_kit.recipient_locale.enabled', $config['recipient_locale']['enabled']);
        $container->setParameter('nowo_auth_kit.create_admin.min_password_length', $config['create_admin']['min_password_length']);
        $container->setParameter('nowo_auth_kit.create_admin.roles', array_values($config['create_admin']['roles']));
        $container->setParameter('nowo_auth_kit.absolute_url.base_uri', $config['absolute_url']['base_uri']);
        // 2.14.3: an env value (`%env(float:...)%`) is kept as written and resolves at run time; a cast made it 0.0.
        foreach (['timeout', 'max_duration'] as $httpKey) {
            $httpValue = $config['http_client'][$httpKey];
            $container->setParameter('nowo_auth_kit.http_client.' . $httpKey, EnvValues::isEnv($container, $httpValue) ? $httpValue : (float) $httpValue);
        }
        foreach (['allowed_algorithms', 'clock_skew', 'max_id_token_age', 'metadata_cache_ttl', 'jwks_cache_ttl', 'jwks_refresh_interval', 'max_response_bytes', 'discovery_failure_ttl'] as $oidcKey) {
            $container->setParameter('nowo_auth_kit.oidc.' . $oidcKey, $oidcKey === 'allowed_algorithms' ? array_values($config['oidc'][$oidcKey]) : $config['oidc'][$oidcKey]);
        }
        // 2.9.0: relaxes the SSRF guard of the OIDC fetches; honoured only in the test environment, refused anywhere else.
        $trustedPrivateHosts = array_values($config['oidc']['trusted_private_hosts']);
        $environment         = $container->hasParameter('kernel.environment') ? $container->getParameter('kernel.environment') : null;
        if ($trustedPrivateHosts !== [] && $environment !== 'test') {
            throw new InvalidArgumentException(sprintf('"nowo_auth_kit.oidc.trusted_private_hosts" lets the OIDC fetches reach private addresses and is honoured only when kernel.environment is "test" (got %s). Set it under when@test only, or remove it.', is_string($environment) ? '"' . $environment . '"' : 'none'));
        }
        $container->setParameter('nowo_auth_kit.oidc.trusted_private_hosts', $trustedPrivateHosts);
        $container->setParameter('nowo_auth_kit.doctrine.table_prefix', $config['doctrine']['table_prefix']);
        $container->setParameter('nowo_auth_kit.locale.unlocalized_route_suffix', $config['locale']['unlocalized_route_suffix']);
        $container->setParameter('nowo_auth_kit.locale.localized_logout_redirect', $config['locale']['localized_logout_redirect']);
        $container->setParameter('nowo_auth_kit.routing.skip_disabled_features', $config['routing']['skip_disabled_features']);
        $container->setParameter('nowo_auth_kit.invitations.allow_unauthenticated', $this->allowUnauthenticated($profiles));

        $registerMapping = $this->resolveRegisterMapping($config['doctrine']['register_mapping'], $profiles);
        $container->setParameter('nowo_auth_kit.doctrine.register_mapping', $registerMapping);
        if ($registerMapping) {
            // Read by the DoctrineOrmMappingsPass of NowoAuthKitBundle::build() (enabled when the parameter exists);
            // 1.46.0: the XML driver instead of the attribute one with doctrine.mapping_type xml.
            $container->setParameter($config['doctrine']['mapping_type'] === Configuration::MAPPING_TYPE_XML ? self::XML_MAPPING_ENABLED_PARAMETER : self::MAPPING_ENABLED_PARAMETER, true);
            if ($this->profilesUseResetTable($profiles)) {
                $container->setParameter($config['doctrine']['mapping_type'] === Configuration::MAPPING_TYPE_XML ? self::PASSWORD_RESET_XML_MAPPING_PARAMETER : self::PASSWORD_RESET_MAPPING_PARAMETER, true);
            }
        }

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
        $this->registerConfigProvider($container, $config['runtime_settings']['source'], $defaultProfileName, is_array($bundles) ? $bundles : null);
        // 1.46.0: the per-profile port services checked by AuthKitPortsPass (filled by the register* methods below).
        $container->setParameter(AuthKitPortsPass::SERVICES_PARAMETER, []);
        // 1.42: the pool of the rate-limit / lockout counters (default cache.app, as before).
        $container->getDefinition(AuthKitAttemptLimiter::class)->setArgument('$cache', new Reference((string) $config['attempt_limiter']['cache_pool']));
        // 2.3.0: the pool of the OIDC discovery documents and key sets (default cache.app).
        foreach ([OidcDiscovery::class, JwksProvider::class] as $oidcCacheUser) {
            $container->getDefinition($oidcCacheUser)->setArgument('$cache', new Reference((string) $config['oidc']['cache_pool']));
        }
        // 1.42: the accept page owns the OAuth callback of a social acceptance only where a profile opts in.
        foreach ($profiles as $profile) {
            if (($profile['invitations']['mode'] ?? InvitationsConfiguration::MODE_DISABLED) === InvitationsConfiguration::MODE_ENABLED && ($profile['invitations']['social']['accept_page'] ?? false) === true) {
                $container->getDefinition(InvitationAcceptController::class)->addTag('nowo_auth_kit.social_callback_handler');

                break;
            }
        }

        // 1.43.0: the closed-manager recovery resets only the bundle's own entity managers, never a host one. The named
        // manager must exist and map the AuthKit entities (EntityManagerOptionPass).
        $container->setParameter(EntityManagerOptionPass::PARAMETER, $config['doctrine']['entity_manager']);
        $container->getDefinition(EntityManagerRecovery::class)->setArgument('$entityManagerName', $config['doctrine']['entity_manager']);

        if ($config['doctrine']['table_prefix'] === '') {
            $container->removeDefinition(TablePrefixListener::class);
        }
        // 2.8.0 (fail closed): enterprise client secrets are written encrypted or not at all, unless turned off (tests, demos).
        if ($config['doctrine']['require_enterprise_secret_encryption'] === false) {
            $container->removeDefinition(EnterpriseSecretEncryptionGuard::class);
        }
        // REQ-SEC-006 (1.47.0): binary NO PAD collation of the MFA, social, vault and invitation identity columns.
        if ($registerMapping) {
            $container->getDefinition(IdentityCollationListener::class)
                ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema']);
        }

        // REQ-SEC-006: the bundle's own declaration of its identity / access-key columns. Autoconfigured, so
        // MigrationsKit tags it (nowo:migrations:check-key-collations) with no registration by the host; unmapped
        // entities and a reset table no profile uses declare their columns inactive rather than omitting them.
        $container->setDefinition(AuthKitExactKeyColumns::class, (new Definition(AuthKitExactKeyColumns::class, [
            (string) $config['doctrine']['table_prefix'],
            $registerMapping,
            $this->profilesUseResetTable($profiles),
        ]))->setAutoconfigured(true));

        $this->registerPasswordResetStorage($container, $profiles);
        $this->registerLoginTarget($container, $config, $profiles);
        $this->registerAvailabilityCheckers($container, $profiles);
        $this->registerLastLoginMethodConsents($container, $profiles);
        $this->registerInvitations($container, $profiles);
        $this->registerMfa($container, $profiles, $loader, is_array($bundles) ? $bundles : null);
        $this->registerMultiAccount($container, $profiles, $loader);
        $this->registerWebauthn($container, $profiles, $loader);
        $this->registerSaml($profiles, $loader);
        $this->registerPhoneVerification($container, $profiles, $loader);
        $this->registerQrLoginApproval($container, $profiles);
        $this->registerPersonalDataPorts($container, $config['personal_data']);
        $this->registerPersonalDataErasers($container, $registerMapping, $config['personal_data']['enabled'] === true);
        $this->registerCredentialHealth($container, $config['health'], $registerMapping);
        $container->registerForAutoconfiguration(SocialCallbackStepInterface::class)->addTag('nowo_auth_kit.social_callback_handler');
        // 2.7.0: the host's answer to a test sign-in (SocialLoginTestStart).
        $container->registerForAutoconfiguration(SocialLoginTestHandlerInterface::class)->addTag(SocialLoginTestHandlerInterface::TAG);

        if ($config['flash']['twig_filter'] !== true) {
            $container->removeDefinition(AuthKitFlashExtension::class);
        }

        $this->registerPrivateEntityManager($container, $config['doctrine']['private_entity_manager'], $registerMapping);
        $this->registerConflictResponse($container, $config['conflict_response']);

        $resolverServiceId = $config['recipient_locale']['resolver'];
        if (is_string($resolverServiceId) && $resolverServiceId !== '') {
            $container->setAlias(RecipientLocaleResolverInterface::class, $resolverServiceId);
        }

        // 1.49.0: identifier normaliser (an application alias of the interface wins over this one).
        $container->setAlias(UserIdentifierNormalizerInterface::class, match ($config['identifier_normalizer'] ?? null) {
            null, 'exact'           => ExactIdentifierNormalizer::class,
            'lowercase_ascii_email' => LowercaseAsciiEmailIdentifierNormalizer::class,
            default                 => (string) $config['identifier_normalizer'],
        })->setPublic(false);

        $checkerServiceId = $config['outbound_mail_ready_checker'];
        if (is_string($checkerServiceId) && $checkerServiceId !== '') {
            $container->setAlias(OutboundMailReadyCheckerInterface::class, $checkerServiceId);

            return;
        }

        $container->setAlias(OutboundMailReadyCheckerInterface::class, AlwaysOutboundMailReadyChecker::class);
    }

    /**
     * 1.53.0 (REQ-RUNTIME-003 rule 6): the status and Retry-After of the conflict answer. Both options unset follow
     * NowoTransactionDoctrineBundle's `conflict_response` when the host has it (409 + 1 s otherwise); either one set
     * gives AuthKit its own policy. The commit ledger is resolved by {@see ConflictResponsePass}.
     *
     * @param array{status: int|null, retry_after: int|null, commit_detection: bool} $conflict
     */
    private function registerConflictResponse(ContainerBuilder $container, array $conflict): void
    {
        $container->setParameter(ConflictResponsePass::COMMIT_DETECTION_PARAMETER, $conflict['commit_detection']);
        $policy = $conflict['status'] === null && $conflict['retry_after'] === null
            ? new Reference(self::HOST_CONFLICT_POLICY, ContainerInterface::NULL_ON_INVALID_REFERENCE)
            : new Definition(ConflictResponsePolicy::class, [
                $conflict['status'] ?? ConflictResponsePolicy::STATUS_CONFLICT,
                $conflict['retry_after'] ?? ConflictResponsePolicy::DEFAULT_RETRY_AFTER,
            ]);
        $container->getDefinition(StorageFailureSubscriber::class)->setArguments([
            $policy,
            new Reference(ConflictResponsePass::LEDGER, ContainerInterface::NULL_ON_INVALID_REFERENCE),
            new Reference('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ]);
    }

    /**
     * 1.46.0 (REQ-ARCH-001 rule 6): with the AuthKit entities mapped, every service that reads or writes them is pointed
     * at {@see AuthKitEntityManager} / {@see AuthKitManagerRegistry} (inline definitions included), the boundary
     * subscriber is registered and, with doctrine/dbal 4, the rollback middleware (attached to the connection by
     * {@see PrivateEntityManagerPass}).
     *
     * 2.0: the private entity manager is the only mode. `doctrine.private_entity_manager: false` fails the build;
     * `true` is a deprecated no-op (removed in 3.0) and still refused without the AuthKit entities mapped, as in 1.x.
     * Without the entities mapped (`register_mapping: false`, or `auto` without a feature that uses them) there are no
     * AuthKit rows: no private manager is registered.
     *
     * @throws InvalidConfigurationException when the option is false, or true without the AuthKit entities mapped
     */
    private function registerPrivateEntityManager(ContainerBuilder $container, ?bool $private, bool $registerMapping): void
    {
        if ($private === false) {
            throw new InvalidConfigurationException(self::PRIVATE_ENTITY_MANAGER_FALSE_ERROR);
        }
        if ($private === true && !$registerMapping) {
            throw new InvalidArgumentException('"nowo_auth_kit.doctrine.private_entity_manager: true" needs the AuthKit entities mapped on the default entity manager (doctrine.register_mapping: true or auto with a feature that uses them).');
        }
        $container->setParameter(self::PRIVATE_ENTITY_MANAGER_PARAMETER, $registerMapping);
        // Never autowired: a host entity manager named like the parameter must not become the private one.
        foreach ([SocialAccountLinker::class, InvitationAcceptor::class] as $service) {
            if ($container->hasDefinition($service)) {
                $container->getDefinition($service)->setArgument('$privateEntityManager', null);
            }
        }
        // 1.50.0 (Beacon spec 239): every AuthKit service gets AuthKit's own runner for its AuthKitTransactionRunner
        // argument (a binding, untracked: services of disabled features may not exist), never a runner the application
        // binds to TransactionRunnerInterface (that one drives the application's entity manager).
        $runner = [AuthKitTransactionRunner::class => new BoundArgument(new Reference(AuthKitTransactionRunner::SERVICE_ID), false)];
        foreach ($container->getDefinitions() as $id => $definition) {
            if (str_starts_with($definition->getClass() ?? $id, 'Nowo\\AuthKitBundle\\') && $id !== AuthKitTransactionRunner::SERVICE_ID) {
                $definition->setBindings($definition->getBindings() + $runner);
            }
        }
        // 1.50.0 (Beacon spec 239): the unit-of-work boundaries are tracked in every mode. At each outermost boundary a
        // manager closed by a failed AuthKit write is replaced (never in the middle of the request that closed it), and
        // the private manager is dropped too.
        $resettables = [
            new Reference(AuthKitTransactionRunner::SERVICE_ID, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE),
            new Reference(EntityManagerRecovery::class, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE),
        ];
        if ($registerMapping) {
            $resettables[] = new Reference(AuthKitEntityManager::class, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
        }
        $container->register(UnitOfWorkBoundaries::class, UnitOfWorkBoundaries::class)
            ->addTag('kernel.event_subscriber');
        $container->register(PrivateEntityManagerSubscriber::class, PrivateEntityManagerSubscriber::class)
            ->setArguments([new Reference(UnitOfWorkBoundaries::class), new IteratorArgument($resettables)])
            ->addTag('kernel.event_subscriber');
        if (!$registerMapping) {
            return;
        }

        $container->register(AuthKitEntityManager::class, AuthKitEntityManager::class)
            ->setArguments([new Reference('doctrine'), 'default', new Reference('logger', ContainerInterface::IGNORE_ON_INVALID_REFERENCE)])
            ->addTag('kernel.reset', ['method' => 'reset'])
            // Audit NJV-1 (Vault): loads of the private manager inside a transaction are tracked like its writes.
            ->addTag('doctrine.event_listener', ['event' => 'postLoad', 'method' => 'postLoad', 'lazy' => true]);
        $container->register(AuthKitManagerRegistry::class, AuthKitManagerRegistry::class)
            ->setArguments([new Reference('doctrine'), new Reference(AuthKitEntityManager::class), 'default']);
        // 1.50.0: AuthKit's runner writes the AuthKit rows through the private manager (accounts stay on the application's).
        if ($container->hasDefinition(AuthKitTransactionRunner::SERVICE_ID)) {
            $container->getDefinition(AuthKitTransactionRunner::SERVICE_ID)->replaceArgument(0, new Reference(AuthKitEntityManager::class));
        }
        if (PrivateEntityManagerPass::supportsRollbackMiddleware()) {
            $container->register(PrivateEntityManagerMiddleware::class, PrivateEntityManagerMiddleware::class)
                ->setArguments([new Reference(AuthKitEntityManager::class)])
                ->addTag('doctrine.middleware');
        }

        $entityManager = new Reference(AuthKitEntityManager::class);
        $registry      = new Reference(AuthKitManagerRegistry::class);
        // The two Doctrine service repositories are what $entityManager->getRepository() returns for the social rows,
        // whichever manager asks: they stay exactly as in 1.45 (bound to the application's manager), so host code that
        // edits social credentials or accounts through them and flushes its own manager keeps working. The bundle
        // services get private copies bound to the private manager instead (type bindings).
        $bindings = [];
        foreach ([SocialLoginAccountRepository::class, SocialLoginCredentialRepository::class] as $class) {
            $id = self::PRIVATE_REPOSITORY_PREFIX . $class;
            $container->register($id, $class)->setAutowired(true)->setArgument('$registry', $registry);
            $bindings[$class] = new BoundArgument(new Reference($id), false);
        }
        foreach ($container->getDefinitions() as $id => $definition) {
            $class = $definition->getClass() ?? $id;
            if (str_starts_with($class, 'Nowo\\AuthKitBundle\\') && !isset($bindings[$class]) && !str_starts_with($id, self::PRIVATE_REPOSITORY_PREFIX)) {
                $definition->setBindings($definition->getBindings() + $bindings);
            }
        }

        $arguments = [
            // Plain repositories (not reachable through getRepository()): the bundle's own, bound to the private manager.
            QrLoginChallengeRepository::class                => ['$em' => $entityManager],
            InvitationRepository::class                      => ['$em' => $entityManager],
            MfaStore::class                                  => ['$doctrine' => $registry],
            AccountVaultStore::class                         => ['$doctrine' => $registry],
            DoctrineInvitationPersonalData::class            => ['$doctrine' => $registry],
            DoctrineSocialAccountPersonalDataExporter::class => ['$doctrine' => $registry],
            SocialAccountPersonalDataEraser::class           => ['$doctrine' => $registry],
            SocialCredentialOutcomeRecorder::class           => ['$doctrine' => $registry],
            SocialCredentialHealthReporter::class            => ['$doctrine' => $registry],
            SocialAccountLinker::class                       => ['$privateEntityManager' => $entityManager],
            InvitationAcceptor::class                        => ['$privateEntityManager' => $entityManager],
        ];
        foreach ($container->getDefinitions() as $id => $definition) {
            $this->usePrivateEntityManager($definition, $arguments, $id);
        }
    }

    /**
     * 2.16.0 (nowo-tech/credential-health-contract): with `health.enabled` (default) and the AuthKit entities mapped, the
     * token exchanges record their outcome on the credential ({@see SocialCredentialOutcomeRecorder}, also the
     * dispatcher of CredentialRevokedEvent) and {@see SocialCredentialHealthReporter} is tagged
     * `nowo.credential_health_reporter` for the host's collector. Otherwise nothing is registered.
     *
     * @param array{enabled: bool, manage_route: string|null, manage_route_parameter: string|null} $health
     */
    private function registerCredentialHealth(ContainerBuilder $container, array $health, bool $registerMapping): void
    {
        if (!$registerMapping) {
            return;
        }
        // A replaced client secret clears the recorded health columns, also with health off (they may hold values from
        // when it was on).
        $container->register(SocialCredentialSecretChangeListener::class, SocialCredentialSecretChangeListener::class)
            ->addTag('doctrine.event_listener', ['event' => 'postPersist'])
            ->addTag('doctrine.event_listener', ['event' => 'postUpdate']);
        if ($health['enabled'] !== true) {
            return;
        }
        $clock = new Reference(ClockInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE);
        $container->register(SocialCredentialOutcomeRecorder::class, SocialCredentialOutcomeRecorder::class)
            ->setArguments([
                '$doctrine'   => new Reference('doctrine'),
                '$clock'      => $clock,
                '$dispatcher' => new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                '$logger'     => new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                // The outcome write never turns a later conflict answer into CONFLICT_002 (see the recorder).
                '$ledger'   => new Reference(ConflictResponsePass::LEDGER, ContainerInterface::NULL_ON_INVALID_REFERENCE),
                '$requests' => new Reference('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ])
            ->addTag('monolog.logger', ['channel' => 'security']);
        $container->registerForAutoconfiguration(CredentialHealthReporterInterface::class)->addTag(CredentialHealthReporterInterface::TAG);
        $container->register(SocialCredentialHealthReporter::class, SocialCredentialHealthReporter::class)
            ->setArguments([
                '$doctrine'             => new Reference('doctrine'),
                '$clock'                => $clock,
                '$manageRoute'          => $health['manage_route'],
                '$manageRouteParameter' => $health['manage_route_parameter'],
            ])
            ->setAutoconfigured(true)
            ->setPublic(true);
        foreach ([OAuth2Client::class, OidcClient::class] as $client) {
            if ($container->hasDefinition($client)) {
                $container->getDefinition($client)->setArgument('$outcomes', new Reference(SocialCredentialOutcomeRecorder::class));
            }
        }
    }

    /**
     * Sets the private manager / registry arguments on a definition of one of the classes and on its inline
     * definitions (the dormant erasers build their store inline).
     *
     * @param array<class-string, array<string, Reference>> $arguments
     */
    private function usePrivateEntityManager(Definition $definition, array $arguments, ?string $id = null): void
    {
        // Definitions loaded from a resource have no class yet: their id is the class.
        $class = $definition->getClass() ?? $id;
        if (is_string($class) && isset($arguments[$class])) {
            foreach ($arguments[$class] as $name => $reference) {
                $definition->setArgument($name, $reference);
            }
        }
        foreach ($definition->getArguments() as $argument) {
            if ($argument instanceof Definition) {
                $this->usePrivateEntityManager($argument, $arguments);
            }
        }
    }

    /**
     * Post-login target guard and expired-session answer (1.44, Beacon re-audit item 5). Both are opt-in; the policy
     * service is always registered so host code can reuse it.
     *
     * @param array<string, mixed> $config
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerLoginTarget(ContainerBuilder $container, array $config, array $profiles): void
    {
        $profileFirewalls = [];
        $fallbackRoutes   = [];
        foreach ($profiles as $profile) {
            $firewall = (string) $profile['firewall'];
            if (!isset($fallbackRoutes[$firewall])) {
                $profileFirewalls[]        = $firewall;
                $fallbackRoutes[$firewall] = is_string($profile['login_success_route']) && $profile['login_success_route'] !== '' ? $profile['login_success_route'] : null;
            }
        }
        $target  = $config['login_target'];
        $expired = $config['session_expired'];

        $guardFirewalls = $target['firewalls'] !== [] ? array_values(array_unique($target['firewalls'])) : $profileFirewalls;
        $container->setParameter('nowo_auth_kit.login_target.enabled', $target['enabled']);
        $container->setParameter('nowo_auth_kit.login_target.firewalls', $guardFirewalls);
        $container->setParameter('nowo_auth_kit.session_expired.enabled', $expired['enabled']);

        $container->register(LoginTargetPolicy::class, LoginTargetPolicy::class)
            ->setArguments([
                '$router'                  => new Reference('router'),
                '$voters'                  => new TaggedIteratorArgument(LoginTargetVoterInterface::TAG),
                '$deniedPathPrefixes'      => array_values($target['denied_path_prefixes']),
                '$deniedPathPatterns'      => array_values($target['denied_path_patterns']),
                '$deniedRoutes'            => array_values($target['denied_routes']),
                '$deniedRoutePatterns'     => array_values($target['denied_route_patterns']),
                '$routeOption'             => is_string($target['route_option']) && $target['route_option'] !== '' ? $target['route_option'] : null,
                '$requireRoute'            => $target['require_route'],
                '$checkControllerResponse' => $target['check_controller_response'],
                // Audit LT-L2: the route rules come from the table built at cache warm-up (outside debug, where routes
                // change without a cache build and the policy reads the route collection instead).
                '$routeTableFile' => $target['enabled'] === true && $container->hasParameter('kernel.debug') && $container->getParameter('kernel.debug') === false
                    ? ($container->hasParameter('kernel.build_dir') ? '%kernel.build_dir%' : '%kernel.cache_dir%') . '/' . LoginTargetCacheWarmer::FILE
                    : null,
            ]);
        $container->registerForAutoconfiguration(LoginTargetVoterInterface::class)->addTag(LoginTargetVoterInterface::TAG);

        if ($target['enabled'] === true) {
            $routes = [];
            foreach ($guardFirewalls as $firewall) {
                $routes[$firewall] = is_string($target['fallback_route']) && $target['fallback_route'] !== '' ? $target['fallback_route'] : ($fallbackRoutes[$firewall] ?? null);
            }
            $container->register(LoginTargetCacheWarmer::class, LoginTargetCacheWarmer::class)
                ->setArguments([
                    '$policy'         => new Reference(LoginTargetPolicy::class),
                    '$router'         => new Reference('router'),
                    '$fallbackRoutes' => array_values(array_unique(array_filter($routes, is_string(...)))),
                ])
                ->addTag('kernel.cache_warmer');
            $provider = is_string($target['fallback_provider']) && $target['fallback_provider'] !== '' ? new Reference($target['fallback_provider']) : null;
            $container->register(LoginTargetGuard::class, LoginTargetGuard::class)
                ->setArguments([
                    '$policy'           => new Reference(LoginTargetPolicy::class),
                    '$urls'             => new Reference('router'),
                    '$firewalls'        => $guardFirewalls,
                    '$fallbackRoutes'   => $routes,
                    '$fallbackProvider' => $provider,
                ])
                // Global listener: SecurityBundle copies it to every firewall dispatcher; the guard filters by name.
                ->addTag('kernel.event_listener', ['event' => LoginSuccessEvent::class, 'method' => 'onLoginSuccess', 'priority' => -40]);

            if ($target['preserve_on_background_requests'] === true) {
                $container->register(BackgroundTargetPathPreserver::class, BackgroundTargetPathPreserver::class)
                    ->setArguments(['$security' => new Reference('security.helper'), '$firewalls' => $guardFirewalls])
                    ->addTag('kernel.event_listener', ['event' => KernelEvents::EXCEPTION, 'method' => 'onKernelException', 'priority' => 3])
                    ->addTag('kernel.event_listener', ['event' => KernelEvents::RESPONSE, 'method' => 'onKernelResponse']);
            }
        }

        if ($expired['enabled'] === true) {
            $container->register(SessionExpiredResponder::class, SessionExpiredResponder::class)
                ->setArguments([
                    '$security'      => new Reference('security.helper'),
                    '$tokenStorage'  => new Reference('security.token_storage'),
                    '$trustResolver' => new Reference('security.authentication.trust_resolver'),
                    '$firewalls'     => $expired['firewalls'] !== [] ? array_values(array_unique($expired['firewalls'])) : $profileFirewalls,
                    '$headerName'    => $expired['header_name'],
                    '$headerValue'   => $expired['header_value'],
                    '$problemType'   => $expired['problem_type'],
                    '$problemTitle'  => $expired['problem_title'],
                    '$code'          => $expired['code'],
                ])
                // Audit LT-I5: after MFA containment (4, a pending second step answers `mfa_required`), before the
                // firewall's exception listener (1).
                ->addTag('kernel.event_listener', ['event' => KernelEvents::EXCEPTION, 'method' => 'onKernelException', 'priority' => SessionExpiredResponder::PRIORITY]);
        }
    }

    /**
     * Per-profile consent hooks of the last sign-in method cookie (2.13.0, `login.last_method.consent`): a locator keyed
     * by profile name. A profile without a hook never gets the cookie (fail closed).
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerLastLoginMethodConsents(ContainerBuilder $container, array $profiles): void
    {
        $consents = [];
        foreach ($profiles as $name => $profile) {
            $settings = is_array($profile['login']['last_method'] ?? null) ? $profile['login']['last_method'] : [];
            $id       = $settings['consent'] ?? null;
            if (($settings['enabled'] ?? false) === true && is_string($id)) {
                $consents[$name] = new Reference($id);
            }
        }
        // Always a locator (empty without hooks): the cookie service asks it on write and on the sign-in page.
        $container->getDefinition(LastLoginMethodCookie::class)->setArgument('$consents', ServiceLocatorTagPass::register($container, $consents));
    }

    /**
     * Per-profile availability checkers (1.37): a locator keyed `<feature>.<profile>`, none when nothing is configured.
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerAvailabilityCheckers(ContainerBuilder $container, array $profiles): void
    {
        $checkers = [];
        foreach ($profiles as $name => $profile) {
            foreach ([FeatureAvailability::MAGIC_LOGIN, FeatureAvailability::PASSWORD_RESET] as $feature) {
                $settings = $profile[$feature] ?? null;
                $id       = is_array($settings) ? ($settings['availability_checker'] ?? null) : null;
                if (is_string($id)) {
                    $checkers[$feature . '.' . $name] = new Reference($id);
                }
            }
        }
        if ($checkers === []) {
            return;
        }
        $container->getDefinition(FeatureAvailability::class)->setArgument('$checkers', ServiceLocatorTagPass::register($container, $checkers));
        $container->setParameter(AvailabilityCheckersPass::PARAMETER, array_values(array_map(strval(...), $checkers)));
    }

    /**
     * GDPR ports (1.45, Beacon re-audit extraction 4): plain-PHP erasure / export ports of the invitations and the social
     * links, always registered (they need no UserKit and find nothing while the entities are not mapped).
     *
     * @param array{enabled: bool, subject_resolver: string|null} $personalData
     */
    private function registerPersonalDataPorts(ContainerBuilder $container, array $personalData): void
    {
        $container->register(DoctrineInvitationPersonalData::class)
            ->setAutowired(true)
            ->setArgument('$eventDispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $container->setAlias(InvitationPersonalDataEraserInterface::class, DoctrineInvitationPersonalData::class);
        $container->setAlias(InvitationPersonalDataExporterInterface::class, DoctrineInvitationPersonalData::class);
        $container->register(DoctrineSocialAccountPersonalDataExporter::class)->setAutowired(true);
        $container->setAlias(SocialAccountPersonalDataExporterInterface::class, DoctrineSocialAccountPersonalDataExporter::class);
        $container->register(DefaultInvitationPersonalDataSubjectResolver::class)->setAutowired(true);
        $resolver = $personalData['subject_resolver'];
        $container->setAlias(InvitationPersonalDataSubjectResolverInterface::class, is_string($resolver) && $resolver !== '' ? $resolver : DefaultInvitationPersonalDataSubjectResolver::class);
    }

    /**
     * GY-L5 (1.37): erasure must not depend on a feature being on today. While the entities are mapped and UserKit is
     * installed, a feature that is off gets its dormant eraser, and social links always get theirs. 1.45 adds the
     * invitations eraser and the `invitations` / `social_accounts` export sections the same way (`personal_data.enabled`).
     */
    private function registerPersonalDataErasers(ContainerBuilder $container, bool $registerMapping, bool $personalData): void
    {
        if (!$registerMapping || !interface_exists(PersonalDataEraserInterface::class)) {
            return; // @codeCoverageIgnore
        }
        // Inline: the MFA and switcher services stay absent for hosts without those features.
        $support = static fn (string $class): Definition => (new Definition($class))->setAutowired(true);
        $erasers = [SocialAccountPersonalDataEraser::class => ['$owners' => $support(MfaOwnerResolver::class)]];
        if (!$container->hasDefinition(MfaPersonalDataEraser::class)) {
            $erasers[DormantMfaPersonalDataEraser::class] = ['$store' => $support(MfaStore::class), '$owners' => $support(MfaOwnerResolver::class)];
        }
        if (!$container->hasDefinition(AccountSwitcherPersonalDataEraser::class)) {
            $erasers[DormantAccountSwitcherPersonalDataEraser::class] = ['$store' => $support(AccountVaultStore::class)];
        }
        // 2.4.0: passkeys are erased whether or not a profile enables them today (a missing table is nothing to erase).
        $erasers[WebauthnPersonalDataEraser::class] = [
            '$store'      => $support(WebauthnStore::class),
            '$owners'     => $support(MfaOwnerResolver::class),
            '$dispatcher' => new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ];
        foreach ($erasers as $eraser => $arguments) {
            $container->register($eraser)
                ->setAutowired(true)
                ->setArguments($arguments)
                ->addTag('nowo_user_kit.personal_data.eraser', ['priority' => SocialAccountPersonalDataEraser::PRIORITY]);
        }
        if (interface_exists(PersonalDataExportProviderInterface::class)) {
            $container->register(WebauthnPersonalDataExportProvider::class)
                ->setArguments(['$store' => $support(WebauthnStore::class), '$owners' => $support(MfaOwnerResolver::class)])
                ->addTag('nowo_user_kit.personal_data.export_provider', ['priority' => WebauthnPersonalDataExportProvider::PRIORITY]);
        }
        // 1.45: the invitations eraser and export sections, unless the host erases / exports these tables itself.
        if (!$personalData) {
            return;
        }
        $container->register(InvitationUserKitEraser::class)
            ->setAutowired(true)
            ->addTag('nowo_user_kit.personal_data.eraser', ['priority' => InvitationUserKitEraser::PRIORITY]);
        if (!interface_exists(PersonalDataExportProviderInterface::class)) {
            return; // @codeCoverageIgnore
        }
        $container->register(InvitationUserKitExportProvider::class)
            ->setAutowired(true)
            ->addTag('nowo_user_kit.personal_data.export_provider', ['priority' => InvitationUserKitExportProvider::PRIORITY]);
        $container->register(SocialAccountUserKitExportProvider::class)
            ->setAutowired(true)
            ->setArgument('$owners', $support(MfaOwnerResolver::class))
            ->addTag('nowo_user_kit.personal_data.export_provider', ['priority' => SocialAccountUserKitExportProvider::PRIORITY]);
    }

    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }

    /**
     * 2.11 (REQ-RUNTIME-004): the settings port. {@see ConfiguredAuthKitConfigProvider} reads the processed profiles
     * and the HTTP deadlines (env placeholders resolve at run time, as in 2.10; every consumer asks the port per use);
     * with `runtime_settings.source: instance_settings` the Instance Settings provider and its `auth_kit` section are
     * registered on top of it. The alias is set here, so a host alias in its own services wins (rule 4).
     *
     * @param array<string, mixed>|null $bundles kernel.bundles
     *
     * @throws InvalidConfigurationException When instance_settings is selected without NowoInstanceSettingsBundle
     */
    private function registerConfigProvider(ContainerBuilder $container, string $source, string $defaultProfile, ?array $bundles): void
    {
        $container->setParameter('nowo_auth_kit.runtime_settings.source', $source);
        $container->setDefinition(ConfiguredAuthKitConfigProvider::class, new Definition(ConfiguredAuthKitConfigProvider::class, [
            new Reference(ProfileRegistry::class),
            '%nowo_auth_kit.http_client.timeout%',
            '%nowo_auth_kit.http_client.max_duration%',
        ]));

        $default = ConfiguredAuthKitConfigProvider::class;
        if ($source === 'instance_settings') {
            if (!isset($bundles['NowoInstanceSettingsBundle']) && !$container->hasExtension('nowo_instance_settings')) {
                throw new InvalidConfigurationException('nowo_auth_kit.runtime_settings.source is "instance_settings", but NowoInstanceSettingsBundle is not registered. Install nowo-tech/instance-settings-bundle and enable it, or use source "config".');
            }
            $container->setDefinition(InstanceSettingsAuthKitConfigProvider::class, new Definition(InstanceSettingsAuthKitConfigProvider::class, [
                new Reference('Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface'),
                new Reference(ConfiguredAuthKitConfigProvider::class),
                $defaultProfile,
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]));
            $container->setDefinition(AuthKitSettingsSection::class, (new Definition(AuthKitSettingsSection::class))
                ->addTag('nowo_instance_settings.section'));
            $default = InstanceSettingsAuthKitConfigProvider::class;
        }
        $container->setAlias(AuthKitConfigProviderInterface::class, $default)->setPublic(true);
    }

    public function prepend(ContainerBuilder $container): void
    {
        $this->prependFormKitDefaults($container);
        $this->prependDoctrineMappingOptOut($container);
        $this->prependRenameDialogDirectGet($container);
        if (!$container->hasExtension('framework')) {
            return;
        }

        $container->prependExtensionConfig('framework', [
            'assets' => [
                'packages' => [
                    Configuration::ALIAS => [
                        'base_path' => '/bundles/nowoauthkit',
                    ],
                ],
            ],
        ]);
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     * @param array<string, string>|null $bundles kernel.bundles
     */
    private function normalizeProfiles(array &$profiles, ?array $bundles = null): void
    {
        foreach ($profiles as $name => &$profile) {
            $profile = Configuration::withFormThemes($profile, $bundles);

            if ('' === ($profile['user_class'] ?? '')) {
                throw new InvalidArgumentException(sprintf('The "nowo_auth_kit.profiles.%s.user_class" configuration value is required.', $name));
            }

            $loginFields = RememberMeConfigResolver::ensureLoginField(
                $profile['login_fields'],
                (bool) $profile['remember_me']['enabled'],
            );

            $profile['login_fields'] = FieldConfigNormalizer::normalizeLoginFields(
                $loginFields,
                $profile['user_identifier_field'],
            );
            $profile['registration_fields'] = FieldConfigNormalizer::normalizeRegistrationFields(
                $profile['registration_fields'],
            );
        }
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     */
    private function assertUniqueUserClasses(array $profiles): void
    {
        $seen = [];

        foreach ($profiles as $name => $profile) {
            $userClass = $profile['user_class'] ?? '';
            if ($userClass === '') {
                continue;
            }

            if (isset($seen[$userClass])) {
                throw new InvalidArgumentException(sprintf('Duplicate user_class "%s" in profiles "%s" and "%s".', $userClass, $seen[$userClass], $name));
            }

            $seen[$userClass] = $name;
        }
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     */
    private function assertUniqueRouteNames(array $profiles): void
    {
        $seen = [];

        foreach ($profiles as $profileName => $profile) {
            /** @var array<string, array{path: string, name: string, methods?: list<string>}> $routes */
            $routes = $profile['routes'];
            if (($profile['invitations']['mode'] ?? InvitationsConfiguration::MODE_DISABLED) === InvitationsConfiguration::MODE_ENABLED) {
                foreach ($profile['invitations']['routes'] as $routeKey => $route) {
                    if (($profile['invitations']['admin_routes'] ?? true) === false && in_array($routeKey, InvitationsConfiguration::ADMIN_ROUTE_KEYS, true)) {
                        continue;
                    }
                    // 1.42: the social start route exists only with invitations.social.accept_page.
                    if ($routeKey === 'social' && ($profile['invitations']['social']['accept_page'] ?? false) !== true) {
                        continue;
                    }
                    $routes['invitations.' . $routeKey] = $route;
                }
            }
            if (($profile['multi_account']['enabled'] ?? false) === true) {
                foreach ($profile['multi_account']['routes'] as $routeKey => $route) {
                    $routes['multi_account.' . $routeKey] = $route;
                }
            }
            if (($profile['mfa']['enabled'] ?? false) === true) {
                foreach ($profile['mfa']['routes'] as $routeKey => $route) {
                    if ($routeKey === 'admin_reset' && ($profile['mfa']['admin']['routes'] ?? false) !== true) {
                        continue;
                    }
                    $routes['mfa.' . $routeKey] = $route;
                }
            }
            if (($profile['webauthn']['mode'] ?? WebauthnConfiguration::MODE_DISABLED) === WebauthnConfiguration::MODE_ENABLED) {
                foreach ($profile['webauthn']['routes'] as $routeKey => $route) {
                    $routes['webauthn.' . $routeKey] = $route;
                }
            }
            if (($profile['saml']['mode'] ?? SamlConfiguration::MODE_DISABLED) === SamlConfiguration::MODE_ENABLED) {
                foreach ($profile['saml']['routes'] as $routeKey => $route) {
                    $routes['saml.' . $routeKey] = $route;
                }
            }
            if (($profile['phone_verification']['enabled'] ?? false) === true) {
                foreach ($profile['phone_verification']['routes'] as $routeKey => $route) {
                    $routes['phone_verification.' . $routeKey] = $route;
                }
            }
            if (($profile['login']['last_method']['enabled'] ?? false) === true) {
                foreach ($profile['login']['last_method']['routes'] as $routeKey => $route) {
                    $routes['login.last_method.' . $routeKey] = $route;
                }
            }

            foreach ($routes as $routeKey => $route) {
                $routeName = $route['name'];

                if (isset($seen[$routeName])) {
                    throw new InvalidArgumentException(sprintf('Duplicate route name "%s" in profiles "%s" and "%s" (route key "%s").', $routeName, $seen[$routeName]['profile'], $profileName, $routeKey));
                }

                $seen[$routeName] = ['profile' => $profileName, 'key' => $routeKey];
            }
        }
    }

    /**
     * When FormKit is installed, register the {@code auth_kit} profile. Forms select it via {@code #[FormKitConfig]}.
     */
    /**
     * 2.14.0: `webauthn.rename_dialog.direct_get: true` marks the rename route of each enabled profile as dialog content
     * of its account page in `nowo_ui_kit.remote_dialog.direct_get` (`{page: <account route>, dialog: <dialog_id>}`), so
     * the rename URL opened from the address bar lands on the account page with the dialog open. Read from the raw
     * blocks (the configuration is not processed yet; a later block wins, invalid values are reported when it is). The
     * host's own entry for the route replaces this one, `false` unmarks it.
     *
     * 2.14.1 (audit ZNH-I3): `%parameter%` placeholders in those keys are resolved first. `%env()%` values are only
     * known at run time, so `mode`, `rename_dialog.direct_get`, `rename_dialog.dialog_id` and the two route names must
     * be literals or parameters for the entry to be added (documented in WEBAUTHN.md). 2.14.2: only those keys are
     * read, and never through the container's parameter bag ({@see self::buildTimeValue()}).
     */
    private function prependRenameDialogDirectGet(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('nowo_ui_kit')) {
            return;
        }
        $routes = [];
        foreach (self::rawWebauthnProfiles($container->getExtensionConfig(Configuration::ALIAS)) as $webauthn) {
            $mode    = self::buildTimeValue($container, $webauthn['mode'] ?? null);
            $direct  = self::buildTimeValue($container, $webauthn['rename_dialog']['direct_get'] ?? false);
            $dialog  = self::buildTimeValue($container, $webauthn['rename_dialog']['dialog_id'] ?? WebauthnConfiguration::RENAME_DIALOG_ID);
            $rename  = self::buildTimeValue($container, $webauthn['routes']['rename']['name'] ?? WebauthnConfiguration::ROUTES['rename'][1]);
            $account = self::buildTimeValue($container, $webauthn['routes']['account']['name'] ?? WebauthnConfiguration::ROUTES['account'][1]);
            if ($mode !== WebauthnConfiguration::MODE_ENABLED || $direct !== true || !is_string($dialog) || !is_string($rename) || !is_string($account)) {
                continue;
            }
            $routes[$rename] = ['page' => $account, 'dialog' => $dialog];
        }
        if ($routes !== []) {
            $container->prependExtensionConfig('nowo_ui_kit', ['remote_dialog' => ['direct_get' => ['routes' => $routes]]]);
        }
    }

    /**
     * One raw value as the build knows it: `%parameter%` placeholders resolved (2.14.1, audit ZNH-I3), `null` when it
     * is only known at run time (2.14.2).
     *
     * Resolved against a plain copy of the container parameters without the `env()` ones, never through the
     * container's own bag: resolving `%env()%` there registers an env placeholder at prepend time, which the
     * processed configuration then does not recognise (2.14.1 regression: an env `webauthn.rp_id` failed the build
     * with "Invalid webauthn.rp_id" or "Incompatible use of dynamic environment variables"). So a value that is,
     * contains or resolves to an `%env()%` value, or names an unknown parameter (the processed configuration reports
     * it), is `null` and adds no mark. Only the keys the mark reads go through here; the rest of the block is never
     * resolved.
     */
    private static function buildTimeValue(ContainerBuilder $container, mixed $value): mixed
    {
        if (!is_string($value) || !str_contains($value, '%')) {
            return $value;
        }
        $parameters = array_filter($container->getParameterBag()->all(), static fn (string $name): bool => !str_starts_with($name, 'env('), ARRAY_FILTER_USE_KEY);
        try {
            $resolved = (new ParameterBag($parameters))->resolveValue($value);
        } catch (ParameterNotFoundException|ParameterCircularReferenceException) {
            return null;
        }

        return is_string($resolved) && $container->resolveEnvPlaceholders($resolved) !== $resolved ? null : $resolved;
    }

    /**
     * The raw `webauthn` keys of every profile, the blocks merged in order (a block without `profiles` is the `default`
     * profile, as {@see Configuration} reads it).
     *
     * @param array<array-key, array<array-key, mixed>> $configs
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function rawWebauthnProfiles(array $configs): array
    {
        $profiles = [];
        foreach ($configs as $config) {
            $blocks = is_array($config['profiles'] ?? null) ? $config['profiles'] : ['default' => $config];
            foreach ($blocks as $name => $profile) {
                if (is_array($profile) && is_array($profile['webauthn'] ?? null)) {
                    $profiles[$name] = array_replace_recursive($profiles[$name] ?? [], $profile['webauthn']);
                }
            }
        }

        return $profiles;
    }

    private function prependFormKitDefaults(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('nowo_form_kit')) {
            return;
        }

        $hostHasCssFramework = false;
        $hostHasProfile      = false;
        foreach ($container->getExtensionConfig('nowo_form_kit') as $cfg) {
            /** @var array<string, mixed> $cfg */
            if (array_key_exists('css_framework', $cfg)) {
                $hostHasCssFramework = true;
            }
            $profiles = $cfg['profiles'] ?? null;
            if (is_array($profiles) && array_key_exists('auth_kit', $profiles)) {
                $hostHasProfile = true;
            }
        }

        $seed = [];

        if (!$hostHasCssFramework) {
            $seed['css_framework'] = 'bootstrap';
        }

        if (!$hostHasProfile) {
            // REQ-UI-003: no framework classes here — the UiKit form theme (web_ui.form_themes) paints inputs and
            // checkboxes through the input / check / check_input theme slots for the host's css_framework.
            $seed['profiles'] = [
                'auth_kit' => [
                    'alias'              => 'auth_kit',
                    'translation_domain' => 'NowoAuthKitBundle',
                    'auto_placeholder'   => false,
                    'auto_help'          => false,
                ],
            ];
        }

        if ($seed !== []) {
            $container->prependExtensionConfig('nowo_form_kit', $seed);
        }
    }

    /**
     * password_reset.storage (1.46.0): with at least one `table` profile, the reset credential store becomes the
     * per-profile {@see ProfilePasswordResetTokenManager} and the table invalidation listener is tagged. Without one,
     * nothing changes (the interface stays aliased to the user-entity manager).
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerPasswordResetStorage(ContainerBuilder $container, array $profiles): void
    {
        if (!$this->profilesUseResetTable($profiles)) {
            return;
        }

        $container->setAlias(PasswordResetTokenManagerInterface::class, ProfilePasswordResetTokenManager::class);
        $container->getDefinition(PasswordResetTableInvalidationListener::class)
            ->addTag('doctrine.event_listener', ['event' => 'onFlush']);
        // Audit NV-M1 / house rule LQ: binary collation of the identity and hash columns on MySQL / MariaDB.
        $container->getDefinition(PasswordResetCollationListener::class)
            ->addTag('doctrine.event_listener', ['event' => 'postGenerateSchema']);
    }

    /**
     * @param array<array-key, mixed> $profiles
     */
    private function profilesUseResetTable(array $profiles): bool
    {
        foreach ($profiles as $profile) {
            $settings = is_array($profile) ? ($profile['password_reset'] ?? null) : null;
            if (is_array($settings) && ($settings['storage'] ?? null) === Configuration::PASSWORD_RESET_STORAGE_TABLE) {
                return true;
            }
        }

        return false;
    }

    /**
     * doctrine.register_mapping: true / false / "auto" (mapped only when a profile enables social login, QR login,
     * invitations, MFA, multi-account, passkeys or the reset table).
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function resolveRegisterMapping(bool|string $registerMapping, array $profiles): bool
    {
        $needed = $this->profilesNeedEntities($profiles);

        if ($registerMapping === Configuration::REGISTER_MAPPING_AUTO) {
            return $needed;
        }

        if ($registerMapping === false && $needed) {
            throw new InvalidArgumentException('"nowo_auth_kit.doctrine.register_mapping: false" requires social_login.mode, qr_login.mode, invitations.mode, webauthn.mode and saml.mode to be "disabled", mfa.enabled / multi_account.enabled false and password_reset.storage "user_entity" in every profile (their entities would not be mapped).');
        }

        return (bool) $registerMapping;
    }

    /**
     * @param array<array-key, mixed> $profiles
     */
    private function profilesNeedEntities(array $profiles): bool
    {
        if ($this->profilesUseResetTable($profiles)) {
            return true;
        }
        foreach ($profiles as $profile) {
            if (!is_array($profile)) {
                continue;
            }
            foreach (['social_login', 'qr_login', 'invitations'] as $feature) {
                $settings = $profile[$feature] ?? null;
                if (is_array($settings) && ($settings['mode'] ?? null) === 'enabled') {
                    return true;
                }
            }
            foreach (['mfa', 'multi_account'] as $feature) {
                $settings = $profile[$feature] ?? null;
                if (is_array($settings) && ($settings['enabled'] ?? false) === true) {
                    return true;
                }
            }
            if (is_array($profile['webauthn'] ?? null) && ($profile['webauthn']['mode'] ?? null) === WebauthnConfiguration::MODE_ENABLED) {
                return true;
            }
            if (is_array($profile['saml'] ?? null) && ($profile['saml']['mode'] ?? null) === SamlConfiguration::MODE_ENABLED) {
                return true;
            }
        }

        return false;
    }

    /**
     * Doctrine auto_mapping would map src/Entity of every bundle: when doctrine.register_mapping resolves to false,
     * prepend `mappings.NowoAuthKitBundle.mapping: false` on the auto-mapped entity manager (unless the host already
     * configures a NowoAuthKitBundle mapping).
     */
    private function prependDoctrineMappingOptOut(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('doctrine')) {
            return;
        }

        $registerMapping = true;
        $profiles        = [];
        foreach ($container->getExtensionConfig($this->getAlias()) as $config) {
            /** @var array<string, mixed> $config */
            $doctrine = $config['doctrine'] ?? null;
            if (is_array($doctrine) && array_key_exists('register_mapping', $doctrine)) {
                $registerMapping = $doctrine['register_mapping'];
            }
            $profiles[] = $config;
            foreach (is_array($config['profiles'] ?? null) ? $config['profiles'] : [] as $profile) {
                $profiles[] = $profile;
            }
        }

        $mapped = $registerMapping === Configuration::REGISTER_MAPPING_AUTO
            ? $this->profilesNeedEntities($profiles)
            : $registerMapping !== false;
        if ($mapped) {
            return;
        }

        $manager = null;
        $hasOrm  = false;
        foreach ($container->getExtensionConfig('doctrine') as $config) {
            /** @var array<string, mixed> $config */
            if (!is_array($config['orm'] ?? null)) {
                continue;
            }
            $hasOrm = true;
            $orm    = $config['orm'];
            if (is_array($orm['mappings'] ?? null) && array_key_exists(self::BUNDLE_NAME, $orm['mappings'])) {
                return;
            }
            if (is_string($orm['default_entity_manager'] ?? null)) {
                $manager ??= $orm['default_entity_manager'];
            }
            foreach (is_array($orm['entity_managers'] ?? null) ? $orm['entity_managers'] : [] as $name => $entityManager) {
                if (!is_array($entityManager)) {
                    continue;
                }
                if (is_array($entityManager['mappings'] ?? null) && array_key_exists(self::BUNDLE_NAME, $entityManager['mappings'])) {
                    return;
                }
                if (($entityManager['auto_mapping'] ?? false) === true) {
                    $manager = (string) $name;
                }
            }
        }

        if (!$hasOrm) {
            return;
        }

        $container->prependExtensionConfig('doctrine', [
            'orm' => ['entity_managers' => [$manager ?? 'default' => ['mappings' => [self::BUNDLE_NAME => ['mapping' => false]]]]],
        ]);
    }

    /**
     * @param array<string, mixed> $profile
     */
    private function isPlainRegistrationField(array $profile, string $field): bool
    {
        foreach (ProfileSettings::fromConfig('_', $profile)->registrationFields as $definition) {
            if ((string) $definition['name'] === $field) {
                return ($definition['type'] ?? 'text') !== 'password' && ($definition['hash'] ?? false) !== true && ($definition['mapped'] ?? true) !== false;
            }
        }

        return false;
    }

    /**
     * Invitations (1.32): `registration_mode: invite_only` needs `invitations.mode: enabled`; an enabled profile needs
     * `absolute_url.base_uri` (the mailed link is never built from the request Host), a registration field for the
     * e-mail, and `security.allow_unauthenticated` as a literal boolean that is true only with kernel.debug.
     *
     * @param array<string, array<string, mixed>> $profiles
     * @param array<string, mixed> $config
     */
    private function assertInvitations(array $profiles, array $config, ContainerBuilder $container): void
    {
        foreach ($profiles as $name => $profile) {
            $invitations = $profile['invitations'];
            $enabled     = $invitations['mode'] === InvitationsConfiguration::MODE_ENABLED;
            if ($profile['registration_mode'] === RegistrationMode::InviteOnly->value && !$enabled) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.registration_mode: invite_only" requires "invitations.mode: enabled" (nobody could register otherwise).', $name));
            }
            if (!$enabled) {
                continue;
            }
            $baseUri = $config['absolute_url']['base_uri'] ?? null;
            if (!is_string($baseUri) || trim($baseUri) === '') {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations" requires "nowo_auth_kit.absolute_url.base_uri": invitation links are never built from the request Host header.', $name));
            }
            if (ProfileSettings::fromConfig($name, $profile)->invitationEmailField() === null) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations" needs a registration field for the invited e-mail (set invitations.email_field to a mapped, non-password registration field).', $name));
            }
            $allow = $invitations['security']['allow_unauthenticated'];
            if (!is_bool($allow)) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations.security.allow_unauthenticated" must be a literal boolean (no env placeholder).', $name));
            }
            if ($allow && (!$container->hasParameter('kernel.debug') || $container->getParameter('kernel.debug') !== true)) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations.security.allow_unauthenticated: true" is a DEV/DEMO setting and is refused when kernel.debug is false.', $name));
            }
            // 1.42: the providers of the accept page start through the profile's social login routes.
            if ($invitations['social']['accept_page'] === true && ($profile['social_login']['mode'] ?? 'disabled') !== 'enabled') {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations.social.accept_page: true" requires "social_login.mode: enabled".', $name));
            }
            // KL-L3: the accept page links the provider to the account it just created; deny would leave it unreachable.
            if ($invitations['social']['accept_page'] === true && ($profile['social_login']['link_existing_account'] ?? 'reset_password') === 'deny') {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations.social.accept_page: true" cannot be used with "social_login.link_existing_account: deny" (the accepted account could not be reached with its provider).', $name));
            }
            $nameField = $invitations['social']['name_field'];
            if ($nameField !== null && !$this->isPlainRegistrationField($profile, (string) $nameField)) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.invitations.social.name_field" must name a mapped, non-password registration field ("%s" is not one).', $name, (string) $nameField));
            }
        }
    }

    /**
     * Several accounts at once (1.34): with at least one `multi_account.enabled` profile, loads `multi_account.yaml`,
     * the sign-in / sign-out listeners on each multi-account firewall's dispatcher, the gate and presenter locators,
     * and records admin-issued magic links (they never enrol, D8). libsodium (D6) and UserKit are required; the
     * firewall data comes from {@see MultiAccountPass}. Nothing is registered otherwise.
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerMultiAccount(ContainerBuilder $container, array $profiles, YamlFileLoader $loader): void
    {
        $firewalls  = [];
        $gates      = [];
        $presenters = [];
        foreach ($profiles as $name => $profile) {
            $settings = $profile['multi_account'];
            if ($settings['enabled'] !== true) {
                continue;
            }
            if (!function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.multi_account" needs the PHP sodium extension (sealed vault entries).', $name)); // @codeCoverageIgnore
            }
            if ($settings['cookie']['secure'] === false && (!$container->hasParameter('kernel.debug') || $container->getParameter('kernel.debug') !== true)) {
                // DE-I10: without Secure / __Host- the vault cookie travels over HTTP and can be planted from a sibling host.
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.multi_account.cookie.secure: false" is a local HTTP setting and is refused when kernel.debug is false.', $name));
            }
            $firewalls[$profile['firewall']] = true;
            if (is_string($settings['enrolment_gate']) && $settings['enrolment_gate'] !== '') {
                $gates[$name] = new Reference($settings['enrolment_gate']);
                $this->addPortService($container, 'enrolment_gate', $settings['enrolment_gate'], sprintf('nowo_auth_kit.profiles.%s.multi_account.enrolment_gate', $name));
            }
            if (is_string($settings['presenter']) && $settings['presenter'] !== '') {
                $presenters[$name] = new Reference($settings['presenter']);
                $this->addPortService($container, 'account_presenter', $settings['presenter'], sprintf('nowo_auth_kit.profiles.%s.multi_account.presenter', $name));
            }
        }
        if ($firewalls === []) {
            return;
        }
        $loader->load('multi_account.yaml');
        if (!interface_exists(PersonalDataEraserInterface::class)) {
            $container->removeDefinition(AccountSwitcherPersonalDataEraser::class); // @codeCoverageIgnore
        }
        $container->setParameter(MultiAccountPass::FIREWALLS_PARAMETER, array_keys($firewalls));
        $vault = $container->getDefinition(AccountVault::class);
        $vault->setArgument('$gates', ServiceLocatorTagPass::register($container, $gates));
        $vault->setArgument('$presenters', ServiceLocatorTagPass::register($container, $presenters));
        $subscriber = $container->getDefinition(MultiAccountSubscriber::class);
        foreach (array_keys($firewalls) as $firewall) {
            $dispatcher = 'security.event_dispatcher.' . $firewall;
            $subscriber
                ->addTag('kernel.event_listener', ['event' => LoginSuccessEvent::class, 'method' => 'onLoginSuccess', 'dispatcher' => $dispatcher, 'priority' => -512])
                ->addTag('kernel.event_listener', ['event' => LogoutEvent::class, 'method' => 'onLogout', 'dispatcher' => $dispatcher, 'priority' => 32]);
        }
        $container->getDefinition(AdminMagicLinkIssuer::class)->setArgument('$issuedLinks', new Reference('cache.app'));
    }

    /**
     * Native MFA (1.34): with at least one `mfa.enabled` profile, loads `mfa.yaml`, one
     * {@see MfaAuthenticationSubscriber} per MFA firewall (on that firewall's event dispatcher) and the `mfa.policy`
     * locator. A profile needs an `issuer`, and nowo-tech/doctrine-encrypt-bundle unless `require_encryption: false`.
     * Nothing is registered otherwise (defaults unchanged).
     *
     * @param array<string, array<string, mixed>> $profiles
     * @param array<string, string>|null $bundles
     */
    private function registerMfa(ContainerBuilder $container, array $profiles, YamlFileLoader $loader, ?array $bundles): void
    {
        $firewalls = [];
        $policies  = [];
        foreach ($profiles as $name => $profile) {
            $mfa = $profile['mfa'];
            if ($mfa['enabled'] !== true) {
                continue;
            }
            if (!is_string($mfa['issuer']) || trim($mfa['issuer']) === '') {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.mfa.issuer" is required: it is the name authenticator apps show.', $name));
            }
            if ($mfa['require_encryption'] === true && $bundles !== null && !isset($bundles['NowoDoctrineEncryptBundle'])) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.mfa" stores the TOTP secret with #[Encrypted]: register nowo-tech/doctrine-encrypt-bundle (or set mfa.require_encryption: false for tests and demos only).', $name));
            }
            $firewalls[$profile['firewall']] = true;
            if (is_string($mfa['policy']) && $mfa['policy'] !== '') {
                $policies[$name] = new Reference($mfa['policy']);
                $this->addPortService($container, 'mfa_policy', $mfa['policy'], sprintf('nowo_auth_kit.profiles.%s.mfa.policy', $name));
            }
        }
        if ($firewalls === []) {
            return;
        }
        $loader->load('mfa.yaml');
        $container->getDefinition(MfaManager::class)->setArgument('$policies', ServiceLocatorTagPass::register($container, $policies));
        foreach (array_keys($firewalls) as $firewall) {
            $dispatcher = 'security.event_dispatcher.' . $firewall;
            $container->register(MfaAuthenticationSubscriber::class . '.' . $firewall, MfaAuthenticationSubscriber::class)
                ->setAutowired(true)
                ->setArgument('$firewall', $firewall)
                ->setArgument('$dispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE))
                ->addTag('kernel.event_listener', ['event' => CheckPassportEvent::class, 'method' => 'onCheckPassport', 'dispatcher' => $dispatcher, 'priority' => -1024])
                ->addTag('kernel.event_listener', ['event' => AuthenticationTokenCreatedEvent::class, 'method' => 'onTokenCreated', 'dispatcher' => $dispatcher, 'priority' => -1024])
                ->addTag('kernel.event_listener', ['event' => LoginSuccessEvent::class, 'method' => 'onLoginSuccess', 'dispatcher' => $dispatcher, 'priority' => -48]);
        }
        // Without UserKit there are no session events to follow (UserKit is a dev dependency: always installed in tests).
        if (!class_exists(UserSessionsRevokedEvent::class)) {
            $container->removeDefinition(MfaSessionsSubscriber::class); // @codeCoverageIgnore
        }
        if (!interface_exists(PersonalDataEraserInterface::class)) {
            $container->removeDefinition(MfaPersonalDataEraser::class); // @codeCoverageIgnore
            $container->removeDefinition(MfaPersonalDataExportProvider::class); // @codeCoverageIgnore
        }
    }

    /**
     * Passkeys (2.4.0): with at least one `webauthn.mode: enabled` profile, loads `webauthn.yaml`, and the second-step
     * controller when a profile also has `mfa.enabled` with `webauthn.mfa`. Otherwise only {@see WebauthnErasure} is
     * registered (2.4.1, always).
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerWebauthn(ContainerBuilder $container, array $profiles, YamlFileLoader $loader): void
    {
        // 2.4.1 (audit ZBX-v-I2): passkey erasure whatever the passkey mode (MfaManager::forgetUser() and hosts that
        // delete users without UserKit); no mapped entity or no table: nothing to erase.
        $container->register(WebauthnErasure::class)
            ->setPublic(true)
            ->setArguments([
                '$store'      => (new Definition(WebauthnStore::class))->setAutowired(true),
                '$owners'     => (new Definition(MfaOwnerResolver::class))->setAutowired(true),
                '$dispatcher' => new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);
        $enabled = false;
        $mfa     = false;
        foreach ($profiles as $profile) {
            if (($profile['webauthn']['mode'] ?? WebauthnConfiguration::MODE_DISABLED) !== WebauthnConfiguration::MODE_ENABLED) {
                continue;
            }
            $enabled = true;
            $mfa     = $mfa || (($profile['webauthn']['mfa'] ?? true) === true && ($profile['mfa']['enabled'] ?? false) === true);
        }
        if (!$enabled) {
            return;
        }
        $loader->load('webauthn.yaml');
        if ($mfa) {
            $container->register(WebauthnMfaController::class)
                ->setAutowired(true)
                ->setPublic(true)
                ->addTag('controller.service_arguments');
        }
    }

    /**
     * Phone verification and the QR SMS step-up (2.12.0): with at least one `phone_verification.enabled` profile, loads
     * `phone_verification.yaml`, points the code store at the profiles' `cache_pool` (one pool for every profile) and
     * hands the host's named limiters (`phone_verification.limiters`) to the throttle. The recent sign-in time is
     * recorded by {@see WebauthnSignedInSubscriber} (registered here when passkeys did not).
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerPhoneVerification(ContainerBuilder $container, array $profiles, YamlFileLoader $loader): void
    {
        $pool     = null;
        $limiters = [];
        foreach ($profiles as $name => $profile) {
            /** @var array{enabled?: bool, cache_pool?: string, limiters?: array<string, string|null>} $verification */
            $verification = is_array($profile['phone_verification'] ?? null) ? $profile['phone_verification'] : [];
            if (($verification['enabled'] ?? false) !== true) {
                continue;
            }
            $profilePool = $verification['cache_pool'] ?? 'cache.app';
            if ($pool !== null && $pool !== $profilePool) {
                throw new InvalidArgumentException(sprintf('"nowo_auth_kit.profiles.%s.phone_verification.cache_pool" must be the same pool in every profile ("%s" and "%s").', $name, $pool, $profilePool));
            }
            $pool = $profilePool;
            foreach ($verification['limiters'] ?? [] as $limiter) {
                if (is_string($limiter) && $limiter !== '') {
                    $limiters[$limiter] = new Reference('limiter.' . $limiter);
                }
            }
        }
        if ($pool === null) {
            return;
        }
        $loader->load('phone_verification.yaml');
        $container->getDefinition(PhoneVerificationCodes::class)->setArgument('$cache', new Reference($pool));
        if ($limiters !== []) {
            $container->getDefinition(PhoneVerificationThrottle::class)->setArgument('$limiters', ServiceLocatorTagPass::register($container, $limiters));
        }
        $this->recordSignInTimes($container);
    }

    /**
     * 2.15.0: the runtime SMS mode providers of the QR approval (`qr_login.sms_step_up.mode_provider`, a locator keyed by
     * profile name), and the sign-in times `qr_login.approve_recent_sign_in` needs.
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerQrLoginApproval(ContainerBuilder $container, array $profiles): void
    {
        $providers = [];
        foreach ($profiles as $name => $profile) {
            /** @var array{approve_recent_sign_in?: int, sms_step_up?: array{mode_provider?: string|null}} $qrLogin */
            $qrLogin = is_array($profile['qr_login'] ?? null) ? $profile['qr_login'] : [];
            $id      = $qrLogin['sms_step_up']['mode_provider'] ?? null;
            if (is_string($id)) {
                $providers[$name] = new Reference($id);
            }
            if (($qrLogin['approve_recent_sign_in'] ?? 0) !== 0) {
                $this->recordSignInTimes($container);
            }
        }
        if ($providers !== []) {
            $container->getDefinition(QrLoginSmsStepUp::class)->setArgument('$providers', ServiceLocatorTagPass::register($container, $providers));
        }
    }

    /**
     * Registers {@see WebauthnSignedInSubscriber} (the time of each full sign-in) when passkeys did not.
     */
    private function recordSignInTimes(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(WebauthnSignedInSubscriber::class)) {
            $container->register(WebauthnSignedInSubscriber::class)
                ->setAutowired(true)
                ->addTag('kernel.event_subscriber');
        }
    }

    /**
     * SAML 2.0 SP sign-in (2.10.0): with at least one `saml.mode: enabled` profile, loads `saml.yaml`. The library is
     * optional for the bundle and required by the feature: the build fails with the command to run without it.
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerSaml(array $profiles, YamlFileLoader $loader): void
    {
        foreach ($profiles as $name => $profile) {
            if (($profile['saml']['mode'] ?? SamlConfiguration::MODE_DISABLED) !== SamlConfiguration::MODE_ENABLED) {
                continue;
            }
            if (!class_exists(Auth::class)) {
                throw new LogicException(sprintf('NowoAuthKitBundle: profiles.%s.saml requires onelogin/php-saml. Run "composer require onelogin/php-saml:^4.6", or disable SAML.', $name)); // @codeCoverageIgnore
            }
            $loader->load('saml.yaml');

            return;
        }
    }

    /**
     * Records a per-profile port service for {@see AuthKitPortsPass} (build failure when its class does not implement
     * the port).
     */
    private function addPortService(ContainerBuilder $container, string $port, string $id, string $path): void
    {
        /** @var list<array{0: string, 1: string, 2: string}> $services */
        $services   = $container->getParameter(AuthKitPortsPass::SERVICES_PARAMETER);
        $services[] = [$port, $id, $path];
        $container->setParameter(AuthKitPortsPass::SERVICES_PARAMETER, $services);
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     *
     * @return array<string, bool> profile => invitations.security.allow_unauthenticated (enabled profiles only)
     */
    private function allowUnauthenticated(array $profiles): array
    {
        $allow = [];
        foreach ($profiles as $name => $profile) {
            if ($profile['invitations']['mode'] === InvitationsConfiguration::MODE_ENABLED) {
                $allow[$name] = $profile['invitations']['security']['allow_unauthenticated'] === true;
            }
        }

        return $allow;
    }

    /**
     * The per-profile access checkers of the invitation administration (a locator keyed by profile: the configured
     * `access_checker` service, else a {@see RoleInvitationsAccessChecker} on `access_roles`). Without any enabled
     * profile the purge command is not registered.
     *
     * @param array<string, array<string, mixed>> $profiles
     */
    private function registerInvitations(ContainerBuilder $container, array $profiles): void
    {
        $checkers = [];
        foreach ($profiles as $name => $profile) {
            $invitations = $profile['invitations'];
            if ($invitations['mode'] !== InvitationsConfiguration::MODE_ENABLED) {
                continue;
            }
            $custom = $invitations['security']['access_checker'];
            if (is_string($custom) && $custom !== '') {
                $checkers[$name] = new Reference($custom);
                $this->addPortService($container, 'invitations_access_checker', $custom, sprintf('nowo_auth_kit.profiles.%s.invitations.security.access_checker', $name));
                continue;
            }
            $id = 'nowo_auth_kit.invitations.access_checker.' . $name;
            $container->register($id, RoleInvitationsAccessChecker::class)
                ->setArguments([new Reference('security.authorization_checker', ContainerInterface::NULL_ON_INVALID_REFERENCE), array_values($invitations['security']['access_roles'])]);
            $checkers[$name] = new Reference($id);
        }

        $container->getDefinition(InvitationsAccessGuard::class)->setArgument('$checkers', ServiceLocatorTagPass::register($container, $checkers));
        // 1.46.0: the framework-free ports (2.0: the only ones; asked through their gates, see Port\Ports).
        $container->registerForAutoconfiguration(InvitationGrantHandlerInterface::class)->addTag(InvitationGrantHandlerInterface::TAG);
        $container->registerForAutoconfiguration(InvitationActionPolicyInterface::class)->addTag(InvitationActionPolicyInterface::AUTHORIZER_TAG);

        if ($checkers === []) {
            $container->removeDefinition(PurgeInvitationsCommand::class);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     */
    private function anySlideToConfirmEnabled(array $profiles): bool
    {
        foreach ($profiles as $profile) {
            if (($profile['slide_to_confirm']['enabled'] ?? false) === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     */
    private function anyDeviceIntelligenceAssets(array $profiles): bool
    {
        foreach ($profiles as $profile) {
            $config = $profile['device_intelligence'] ?? [];
            if (($config['enabled'] ?? false) === true && ($config['collect_on_auth_pages'] ?? true) === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, array<string, mixed>> $profiles
     */
    private function anyOtpInputAssets(array $profiles): bool
    {
        foreach ($profiles as $profile) {
            $config = $profile['otp_input'] ?? [];
            if (($config['enabled'] ?? false) === true
                && (($config['password_reset_code'] ?? true) === true || ($config['mfa_code'] ?? true) === true
                    || (($config['phone_verification_code'] ?? true) === true && ($profile['phone_verification']['enabled'] ?? false) === true))) {
                return true;
            }
        }

        return false;
    }
}
