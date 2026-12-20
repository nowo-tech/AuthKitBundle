<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Profile;

use Nowo\AuthKitBundle\DependencyInjection\Configuration;
use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;

use function array_filter;
use function array_key_exists;
use function array_values;
use function is_array;
use function is_string;

final readonly class ProfileSettings
{
    private const LEGACY_LAYOUT = Configuration::LEGACY_LAYOUT;

    /**
     * @param class-string $userClass
     * @param list<array<string, mixed>> $loginFields
     * @param array<string, mixed> $rememberMe
     * @param array<string, mixed> $passwordStrength
     * @param array{enabled: bool, registration_consent: false|string, qr_login_approve: false|string} $slideToConfirm
     * @param array{enabled: bool, collect_on_auth_pages: bool, collect_endpoint: string, new_device_notify: bool, device_rate_limit: bool, qr_login: array{approve_require_trusted: bool}} $deviceIntelligence
     * @param array{enabled: bool, password_reset_code: bool, mfa_code: bool, mfa_code_autosubmit: bool, phone_verification_code?: bool} $otpInput
     * @param list<array<string, mixed>> $registrationFields
     * @param array<string, mixed> $templates
     * @param array{button_class: string, secondary_button_class: string} $css
     * @param array<string, mixed> $embed
     * @param array<string, mixed> $passwordReset
     * @param array<string, mixed> $magicLogin
     * @param array<string, mixed> $socialLogin
     * @param array<string, mixed> $qrLogin
     * @param array<string, array{path: string, name: string, methods?: list<string>}> $routes
     * @param array{layout_template?: ?string, templates?: array<string, string>, form_themes?: list<string>, brand?: ?string, qr_login?: array{stimulus_controller?: ?string}} $webUi page contract settings (REQ-UI-003)
     * @param array<string, mixed> $invitations `invitations` node (1.32; empty = disabled)
     * @param array<string, mixed> $mfa `mfa` node (1.34; empty = disabled)
     * @param array<string, mixed> $multiAccount `multi_account` node (1.34; empty = disabled)
     * @param array<string, mixed> $webauthn `webauthn` node (2.4.0; empty = disabled)
     * @param array<string, mixed> $saml `saml` node (2.10.0; empty = disabled)
     * @param array<string, mixed> $phoneVerification `phone_verification` node (2.12.0; empty = disabled)
     * @param array<string, mixed> $login `login` node (2.13.0; empty = alternatives inline, no last-method hint)
     */
    public function __construct(
        public string $name,
        public string $userClass,
        public string $userIdentifierField,
        public string $registrationRole,
        public string $registrationMode,
        public array $loginFields,
        public array $rememberMe,
        public array $passwordStrength,
        public array $slideToConfirm,
        public array $deviceIntelligence,
        public array $otpInput,
        public array $registrationFields,
        public array $templates,
        public array $css,
        public array $embed,
        public array $passwordReset,
        public array $magicLogin,
        public array $socialLogin,
        public array $qrLogin,
        public array $routes,
        public string $firewall,
        public ?string $loginSuccessRoute,
        public int $registrationRateLimit = 5,
        public int $registrationRateWindow = 900,
        public array $webUi = [],
        public array $invitations = [],
        public array $mfa = [],
        public array $multiAccount = [],
        public array $webauthn = [],
        public array $saml = [],
        public array $phoneVerification = [],
        public array $login = [],
    ) {
    }

    /**
     * Whether `login.alternatives` is `collapsed` (2.13.0): the other sign-in methods go inside one disclosure.
     */
    public function loginAlternativesCollapsed(): bool
    {
        return ($this->login['alternatives'] ?? LoginConfiguration::ALTERNATIVES_INLINE) === LoginConfiguration::ALTERNATIVES_COLLAPSED;
    }

    /**
     * Whether `login.last_method.enabled` is true (2.13.0).
     */
    public function lastLoginMethodEnabled(): bool
    {
        return ($this->login['last_method']['enabled'] ?? false) === true;
    }

    /**
     * Whether `saml.mode` is `enabled` (2.10.0).
     */
    public function samlEnabled(): bool
    {
        return ($this->saml['mode'] ?? 'disabled') === 'enabled';
    }

    /**
     * Whether `phone_verification.enabled` is true (2.12.0).
     */
    public function phoneVerificationEnabled(): bool
    {
        return ($this->phoneVerification['enabled'] ?? false) === true;
    }

    /**
     * Whether `webauthn.mode` is `enabled` (2.4.0).
     */
    public function webauthnEnabled(): bool
    {
        return ($this->webauthn['mode'] ?? 'disabled') === 'enabled';
    }

    /**
     * Whether a passkey signs in on its own (`webauthn.passwordless`, 2.4.0).
     */
    public function webauthnPasswordless(): bool
    {
        return $this->webauthnEnabled() && ($this->webauthn['passwordless'] ?? true) === true;
    }

    /**
     * Whether a passkey is a second factor (`webauthn.mfa` with `mfa.enabled`, 2.4.0).
     */
    public function webauthnMfa(): bool
    {
        return $this->webauthnEnabled() && $this->mfaEnabled() && ($this->webauthn['mfa'] ?? true) === true;
    }

    /**
     * Whether `mfa.enabled` is true (1.34).
     */
    public function mfaEnabled(): bool
    {
        return ($this->mfa['enabled'] ?? false) === true;
    }

    /**
     * Whether `multi_account.enabled` is true (1.34) and the vault has a key.
     *
     * 2.14.3 (audit ZNL-I4): an empty `multi_account.hash_secret` (an env value that resolved to "") turns the account
     * switcher off: with an empty HMAC key anyone could compute the stored token hashes and open the sealed sessions.
     * The account vault logs it.
     */
    public function multiAccountEnabled(): bool
    {
        return ($this->multiAccount['enabled'] ?? false) === true && $this->multiAccountKeyed();
    }

    /**
     * Whether `multi_account.enabled` is true, with or without a vault key (2.14.3, audit ZNP-L1): the clean-up of the
     * vault (sign-out of every account, revoked or deleted sessions, erasure, a failed sign-in) keeps running while an
     * empty key turns the switcher off ({@see self::multiAccountEnabled()}).
     */
    public function multiAccountConfigured(): bool
    {
        return ($this->multiAccount['enabled'] ?? false) === true;
    }

    /**
     * Whether `multi_account.hash_secret` is a non-empty string (2.14.3).
     */
    public function multiAccountKeyed(): bool
    {
        $secret = $this->multiAccount['hash_secret'] ?? null;

        return is_string($secret) && $secret !== '';
    }

    /**
     * Whether `invitations.mode` is `enabled` (1.32).
     */
    public function invitationsEnabled(): bool
    {
        return ($this->invitations['mode'] ?? 'disabled') === 'enabled';
    }

    /**
     * Registration field that receives the invited e-mail: `invitations.email_field`, else the mapped field whose
     * property is user_identifier_field, else the field named "email" (null: none — refused by the extension when
     * invitations are enabled).
     */
    public function invitationEmailField(): ?string
    {
        $configured = $this->invitations['email_field'] ?? null;
        $byProperty = null;
        $byName     = null;
        foreach ($this->registrationFields as $field) {
            $name = (string) ($field['name'] ?? '');
            if (($field['type'] ?? 'text') === 'password' || ($field['mapped'] ?? true) === false) {
                continue;
            }
            if (is_string($configured) && $configured !== '') {
                if ($name === $configured) {
                    return $name;
                }
                continue;
            }
            if (($field['property'] ?? $name) === $this->userIdentifierField) {
                $byProperty ??= $name;
            }
            if ($name === 'email') {
                $byName = $name;
            }
        }

        return $byProperty ?? $byName;
    }

    /**
     * Template of an auth page: web_ui.templates.<page>, else the templates.<page> mirror (read-only since 2.0), else the
     * bundle default.
     */
    public function template(string $page): string
    {
        $template = $this->webUi['templates'][$page] ?? $this->templates[$page] ?? null;

        return is_string($template) && $template !== '' ? $template : '@NowoAuthKitBundle/security/' . $page . '.html.twig';
    }

    /**
     * Layout override of the auth pages (AuthPage::layout): null = nowo_ui_kit.layouts.guest.
     */
    public function layoutTemplate(): ?string
    {
        if (array_key_exists('layout_template', $this->webUi)) {
            return $this->webUi['layout_template'];
        }
        $legacy = $this->templates['layout'] ?? null;

        return is_string($legacy) && $legacy !== '' && $legacy !== self::LEGACY_LAYOUT ? $legacy : null;
    }

    /**
     * Layout handed to 1.x page templates as `layout_template` ({% extends layout_template %}): the override, else
     * the 1.x bundle layout name (2.0: that template is removed, so a 1.x host page template extending it fails at
     * render; extend {@see self::layoutTemplate()} or the UiKit guest layout instead).
     */
    public function legacyLayoutTemplate(): string
    {
        return $this->layoutTemplate() ?? self::LEGACY_LAYOUT;
    }

    /**
     * @return list<string>
     */
    public function formThemes(): array
    {
        $themes = $this->webUi['form_themes'] ?? $this->templates['form_theme'] ?? null;

        return is_array($themes) ? array_values(array_filter($themes, is_string(...))) : Configuration::defaultFormThemes();
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromConfig(string $name, array $config): self
    {
        /** @var class-string $userClass */
        $userClass = $config['user_class'];

        return new self(
            name: $name,
            userClass: $userClass,
            userIdentifierField: $config['user_identifier_field'],
            registrationRole: $config['registration_role'],
            registrationMode: $config['registration_mode'],
            loginFields: $config['login_fields'],
            rememberMe: $config['remember_me'],
            passwordStrength: $config['password_strength'],
            slideToConfirm: $config['slide_to_confirm'] ?? [
                'enabled'              => false,
                'registration_consent' => 'gate',
                'qr_login_approve'     => false,
            ],
            deviceIntelligence: $config['device_intelligence'] ?? [
                'enabled'               => false,
                'collect_on_auth_pages' => true,
                'collect_endpoint'      => '/_device/collect',
                'new_device_notify'     => false,
                'device_rate_limit'     => false,
                'qr_login'              => ['approve_require_trusted' => false],
            ],
            otpInput: $config['otp_input'] ?? [
                'enabled'             => false,
                'password_reset_code' => true,
                'mfa_code'            => true,
                'mfa_code_autosubmit' => false,
            ],
            registrationFields: $config['registration_fields'],
            templates: $config['templates'],
            css: $config['css'],
            embed: $config['embed'],
            passwordReset: $config['password_reset'],
            magicLogin: $config['magic_login'],
            socialLogin: $config['social_login'] ?? [
                'mode'                   => 'disabled',
                'create_user_if_missing' => true,
                'require_verified_email' => true,
                'pkce'                   => [],
            ],
            qrLogin: $config['qr_login'] ?? [
                'mode' => 'disabled',
            ],
            routes: $config['routes'],
            firewall: $config['firewall'],
            loginSuccessRoute: $config['login_success_route'],
            registrationRateLimit: (int) ($config['registration_rate_limit'] ?? 5),
            registrationRateWindow: (int) ($config['registration_rate_window'] ?? 900),
            webUi: $config['web_ui'] ?? [],
            invitations: $config['invitations'] ?? [],
            mfa: $config['mfa'] ?? [],
            multiAccount: $config['multi_account'] ?? [],
            webauthn: $config['webauthn'] ?? [],
            saml: $config['saml'] ?? [],
            phoneVerification: $config['phone_verification'] ?? [],
            login: $config['login'] ?? [],
        );
    }
}
