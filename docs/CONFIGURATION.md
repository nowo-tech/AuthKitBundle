# Configuration

## Table of contents

- [Profiles](#profiles)
  - [Resolving profiles at runtime](#resolving-profiles-at-runtime)
- [Legacy flat configuration](#legacy-flat-configuration)
- [Reference (per profile)](#reference-per-profile)
- [Registration modes](#registration-modes)
- [Invitations](#invitations)
- [Two-factor authentication (MFA)](#two-factor-authentication-mfa)
- [Passkeys (webauthn)](#passkeys-webauthn)
- [SAML 2.0 sign-in (saml)](#saml-20-sign-in-saml)
- [Phone verification (phone_verification)](#phone-verification-phone_verification)
- [Several accounts at once](#several-accounts-at-once)
- [Field configuration](#field-configuration)
  - [Login](#login)
  - [Remember me](#remember-me)
  - [Registration](#registration)
  - [Password strength (optional)](#password-strength-optional)
  - [Slide to confirm (optional)](#slide-to-confirm-optional)
  - [Device intelligence (optional)](#device-intelligence-optional)
  - [OTP input (optional)](#otp-input-optional)
- [Password reset](#password-reset)
- [Magic login (passwordless)](#magic-login-passwordless)
- [Social login (OAuth)](#social-login-oauth)
  - [HTTP timeouts (social login)](#http-timeouts-social-login)
- [Sign-in page layout (login, 2.13.0)](#sign-in-page-layout-login-2130)
  - [Last sign-in method cookie](#last-sign-in-method-cookie)
- [OpenID Connect providers (oidc)](#openid-connect-providers-oidc)
- [Doctrine table prefix](#doctrine-table-prefix)
- [Doctrine mapping of the bundle entities](#doctrine-mapping-of-the-bundle-entities)
- [Routes of disabled features](#routes-of-disabled-features)
- [Embedded auth UI](#embedded-auth-ui)
- [Locale in paths](#locale-in-paths)
- [Recipient locale (notifications)](#recipient-locale-notifications)
- [Absolute URL base (mailed / QR links)](#absolute-url-base-mailed--qr-links)
- [Conflict answer (conflict_response)](#conflict-answer-conflict_response)
- [Flash messages](#flash-messages)
- [Rate-limit counters (attempt_limiter)](#rate-limit-counters-attempt_limiter)
- [Personal data (personal_data)](#personal-data-personal_data)
- [Credential health (health)](#credential-health-health)
- [Post-login target and expired-session 401](#post-login-target-and-expired-session-401)
- [Identifier normaliser (identifier_normalizer)](#identifier-normaliser-identifier_normalizer)
- [Admin CLI (create-admin)](#admin-cli-create-admin)
- [Runtime settings (runtime_settings)](#runtime-settings-runtime_settings)
  - [Env values and build-time checks](#env-values-and-build-time-checks)
- [Templates](#templates)
  - [FormKit profile (`auth_kit`)](#formkit-profile-auth_kit)
- [Routes](#routes)
  - [Logout HTTP methods](#logout-http-methods)
- [Security.yaml checklist](#securityyaml-checklist)

All options live under the `nowo_auth_kit` root key in `config/packages/nowo_auth_kit.yaml`.

The config can be split across several blocks (`config/packages/<env>/nowo_auth_kit.yaml`, `when@<env>:`): Symfony merges them in load order and a later block only overrides the keys it sets. `default_profile` (first profile key when unset) and the deprecated `default_locale` / `enabled_locales` / `locale_in_path` mirrors are derived from the merged result.

## Profiles

Each **profile** maps a `user_class` to its own auth settings (registration, login fields, password reset, routes, templates, firewall, embed). Use multiple profiles when the application has more than one authenticated user entity (for example `App\Entity\User` and `App\Entity\Admin`).

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| `default_profile` | string | first profile key | Profile used when no route context or explicit name is available. |
| `profiles` | map | `default` | Named profile definitions (at least one required). |
| `outbound_mail_ready_checker` | string\|null | `null` | Optional service id implementing `OutboundMailReadyCheckerInterface` for UI gating. |
| `locale` | map | see below | Preferred locale / path configuration. |

Each profile supports all keys documented below (`user_class`, `registration_mode`, `routes`, `templates`, etc.). Every profile must use a **unique** `user_class` and **unique route names** across profiles.

Example with two profiles:

```yaml
nowo_auth_kit:
    default_profile: app_user
    profiles:
        app_user:
            user_class: App\Entity\User
            registration_mode: first_user_only
            routes:
                login:
                    path: /login
                    name: nowo_auth_kit_login
        admin:
            user_class: App\Entity\Admin
            registration_mode: disabled
            firewall: admin
            routes:
                login:
                    path: /admin/login
                    name: nowo_auth_kit_admin_login
```

Routes set `_auth_kit_profile` automatically so controllers, forms, and services resolve the correct profile per request.

### Resolving profiles at runtime

- **HTTP requests:** resolved from the matched route (`RequestProfileResolver`).
- **Entity objects:** `ProfileRegistry::resolveForObject($user)` (O(1) lookup, inheritance supported).
- **Explicit name:** pass a profile name to `RegistrationGate::isRegistrationAllowed('admin')`, `UserRegistrar::register($data, 'admin')`, or embed Twig options `auth_kit_dropdown({ profile: 'admin' })`.

## Legacy flat configuration

The previous flat layout remains supported and is normalized internally to `profiles.default`:

```yaml
nowo_auth_kit:
    user_class: App\Entity\User
    registration_mode: first_user_only
```

## Reference (per profile)

```yaml
nowo_auth_kit:
    # Required: FQCN of your user entity
    user_class: App\Entity\User

    # Entity property used as Symfony user identifier (form_login username)
    user_identifier_field: email

    # Role stored on registration (entity should expose setRoles() or writable roles property)
    registration_role: ROLE_USER

    # Registration policy:
    #   disabled        — register route redirects to login
    #   first_user_only — allowed only while user table is empty (bootstrap admin)
    #   always          — open self-service registration
    registration_mode: first_user_only

    # Login form fields (identifier maps to user_identifier_field)
    login_fields:
        - identifier
        - password
        # - remember_me

    # Persistent login cookie (requires matching firewall remember_me — use configure-security)
    remember_me:
        enabled: false
        lifetime: 604800
        path: /

    # Optional: nowo-tech/password-strength-bundle for registration/reset password fields
    password_strength:
        enabled: false
        level: medium
        policy_mode: level

    # New-password rules when password_strength is off (1.31+)
    password_policy:
        min_length: 12              # minimum 8 (was a fixed 6)
        not_compromised: false      # true = Symfony NotCompromisedPassword (Have I Been Pwned range API)

    # Optional: nowo-tech/slide-to-confirm-bundle (registration consent + QR approve)
    slide_to_confirm:
        enabled: false
        registration_consent: gate    # profile when a field sets slide_to_confirm: true
        qr_login_approve: false       # danger | gate | … or false

    # Optional: nowo-tech/device-intelligence-bundle (PHP 8.3+; Device ID is not a credential)
    device_intelligence:
        enabled: false
        collect_on_auth_pages: true
        collect_endpoint: /_device/collect
        new_device_notify: false
        device_rate_limit: false
        qr_login:
            approve_require_trusted: false

    # Optional: nowo-tech/otp-input-bundle (password-reset and MFA code fields; UX only)
    otp_input:
        enabled: false
        password_reset_code: true
        mfa_code: true                # 1.51
        mfa_code_autosubmit: false    # 1.51

    # Registration form fields (string shorthand or expanded config)
    registration_fields:
        - email
        - password
        # name:
        #     type: text
        #     property: fullName

    # Page contract (REQ-UI-003): the auth pages extend @NowoUiKit/page/auth on the UiKit guest layout.
    web_ui:
        layout_template: null       # null = nowo_ui_kit.layouts.guest (layout rendering the UiKit canonical blocks)
        templates:                  # per-page overrides (thin extends of @!NowoAuthKit/security/<page>.html.twig)
            login: '@NowoAuthKitBundle/security/login.html.twig'
            register: '@NowoAuthKitBundle/security/register.html.twig'
            reset_request: '@NowoAuthKitBundle/security/reset_request.html.twig'
            reset_password: '@NowoAuthKitBundle/security/reset_password.html.twig'
            reset_password_code: '@NowoAuthKitBundle/security/reset_password_code.html.twig'
            magic_login_request: '@NowoAuthKitBundle/security/magic_login_request.html.twig'
            magic_login_confirm: '@NowoAuthKitBundle/security/magic_login_confirm.html.twig'
            qr_login_show: '@NowoAuthKitBundle/security/qr_login_show.html.twig'
            qr_login_approve: '@NowoAuthKitBundle/security/qr_login_approve.html.twig'
        form_themes: null           # null = UiKit form theme (+ AuthKit PasswordToggle theme when that bundle is registered)
        brand: null                 # plain-text brand line above the panel heading (AuthPage::brand)
        qr_login:
            stimulus_controller: null   # e.g. qr-login: Stimulus values/targets on the QR challenge, no bundled poller

    # 2.0: templates.* and css.* (deprecated since 1.27) are removed (the build fails): use web_ui.* and the UiKit
    # theme slots (nowo_ui_kit.theme.bundles.NowoAuthKitBundle.classes.btn_primary / btn_secondary)

    embed:
        mode: disabled              # disabled | dropdown
        show_login: true
        show_register: true
        template: '@NowoAuthKitBundle/embed/dropdown.html.twig'
        login_panel: '@NowoAuthKitBundle/embed/_login_panel.html.twig'
        register_panel: '@NowoAuthKitBundle/embed/_register_panel.html.twig'
        authenticated: '@NowoAuthKitBundle/embed/_authenticated.html.twig'

    password_reset:
        mode: disabled              # disabled | enabled
        delivery: link              # link | code | both
        token_ttl: 3600
        max_code_attempts: 5        # 0 = disabled; per account; clears reset credential when exceeded
        code_rate_limit: 10         # 1.31+: code submissions per client IP and window
        code_rate_window: 900
        request_rate_limit: 5       # 0 = disabled
        request_rate_window: 900
        token_field: passwordResetToken
        token_expires_field: passwordResetExpiresAt
        storage: user_entity        # 1.46+: user_entity | table (auth_kit_password_reset; token_field / token_expires_field unused)
        password_field: password    # 1.41: password property watched for reset-credential invalidation
        after_request_route: null   # 1.30+: host "check your email" route (see PASSWORD-RESET.md)
        token_in_session: false     # 1.30+: link token moved from the URL into the session

    magic_login:
        mode: disabled              # disabled | enabled
        lifetime: 600
        max_uses: 1
        request_rate_limit: 5       # 0 = disabled
        request_rate_window: 900
        confirm_interstitial: false # true + login_link.check_post_only → GET confirm form

    social_login:
        mode: disabled              # disabled | enabled
        create_user_if_missing: false     # 1.31+ default false; when true, registration_mode still applies
        require_verified_email: true
        link_existing_account: reset_password  # 1.31+: reset_password | deny | keep
        pkce: {}                    # provider → bool; unset = on for google/github/microsoft, off for custom IdPs
        provider_marks: {}          # 1.48: provider → false | 'asset/path.svg' | {path, path_dark, package, on_white: true|false|auto}
        authorization_params: {}    # 1.48: provider → map of extra authorize-request params (null removes one)
                                    #       google/microsoft send prompt=select_account unless you set prompt: ~
        rp_logout:                  # 2.8.0: OIDC RP-initiated logout (opt-in per credential: rp_initiated_logout)
            post_logout_redirect_uris: []   # allow-list: same-origin paths ('/') or absolute http(s) URLs; [] = none sent

    registration_rate_limit: 5      # 0 = disabled
    registration_rate_window: 900

    login:                          # 2.13.0: sign-in page layout (defaults change nothing)
        alternatives: inline        # inline | collapsed (passkey, social / SSO, magic link, QR in one <details>)
        last_method:
            enabled: false          # remember the method of the last sign-in in a preference cookie
            cookie_name: nowo_auth_kit_last_method
            host_prefix: true       # on HTTPS the cookie is __Host-<cookie_name>
            ttl: 15552000           # seconds (180 days), 3600..63072000
            consent: ~              # service id of a LastLoginMethodConsentInterface; ~ = never written or read
            routes:
                forget:
                    path: /login/last-method/forget
                    name: nowo_auth_kit_last_method_forget

    routes:
        login:
            path: /login
            name: nowo_auth_kit_login
        logout:
            path: /logout
            name: nowo_auth_kit_logout
            methods: [GET]           # 1.30+: [POST] for a CSRF POST sign-out
        register:
            path: /register
            name: nowo_auth_kit_register
        reset_request:
            path: /reset-password
            name: nowo_auth_kit_reset_password_request
        reset_password:
            path: /reset-password/reset/{token}
            name: nowo_auth_kit_reset_password
        reset_password_code:
            path: /reset-password/complete
            name: nowo_auth_kit_reset_password_code
        magic_login_request:
            path: /magic-login
            name: nowo_auth_kit_magic_login_request
        magic_login_check:
            path: /magic-login/check
            name: nowo_auth_kit_magic_login_check
        magic_login_confirm:
            path: /magic-login/confirm
            name: nowo_auth_kit_magic_login_confirm
        social_login_start:
            path: /login/social/{provider}
            name: nowo_auth_kit_social_login_start
        social_login_check:
            path: /login/social/{provider}/check
            name: nowo_auth_kit_social_login_check

    # Documented for security.yaml (see INSTALLATION.md)
    firewall: main
    login_success_route: null   # route name after login/register; null uses firewall default

    outbound_mail_ready_checker: null   # optional service id

    locale:
        in_path: never          # never | always | both
        default: en
        enabled: [en, es]
        unlocalized: redirect   # serve | redirect (only when in_path: both)
        unlocalized_route_suffix: _unlocalized   # 1.30+

    # Root-level, 1.30+
    doctrine:
        register_mapping: true  # true | false | auto
        entity_manager: null    # 1.43.0+: extra manager that also maps the AuthKit entities, reset too (getManagerForClass() is always included)
        private_entity_manager: null  # 2.0: no effect, the private manager is the only mode (AuthKit rows through a private manager on the default one, never flushes yours); false fails the build, true is deprecated (removed in 3.0)
        mapping_type: attribute # 1.46.0+: attribute | xml (src/Resources/config/doctrine-xml)
        require_enterprise_secret_encryption: true  # 2.8.0: refuse to write an enterprise client secret without DoctrineEncrypt; false = tests / demos only
    routing:
        skip_disabled_features: false
```

## Registration modes

| Mode | Behaviour |
|------|-----------|
| `disabled` | `/register` redirects to login; no new users via bundle |
| `first_user_only` | Registration works until the first user exists |
| `always` | Registration always available to guests |
| `invite_only` (1.32) | `/register` redirects to login; accounts only by accepting an invitation (`invitations.mode: enabled` required) |

With `invitations.mode: enabled` an invitation can be accepted in every mode but `disabled`, which refuses both
sending and accepting. `invite_only` is the intended production mode for hosts that create accounts only by
invitation; set `invitations.registration_role` (1.33) when `registration_role` is a privileged first-user role. See
[Invitations](#invitations).

## Invitations

Opt-in per profile (1.32, `invitations.mode: disabled` by default). Copy-paste:

```yaml
nowo_auth_kit:
    registration_mode: invite_only
    absolute_url:
        base_uri: '%env(DEFAULT_URI)%'   # required with invitations
    invitations:
        mode: enabled
        ttl_days: 7
        lock_email: true
        roles: [ROLE_EDITOR]
        show_link_when_undelivered: false
        # 1.33 (host with its own UI): registration_role: ROLE_USER, merge_key: organization,
        # payload_merge: deep (default replace), admin_routes: false (default true)
        # 1.42: batch: { max_size: 0, rate_limit: 3, rate_window: 3600 }   # InvitationManager::inviteBatch(), 0 = off;
        #       mails per inviter and window: invite_rate_limit + rate_limit × max_size
        # social: { accept_page: false, name_field: null, keep_pending_on_mismatch: false }   # accept_page needs social_login
        # routes: { social: { path: /invitation/social/{provider}, name: nowo_auth_kit_invitation_social } }
        security:
            access_roles: [ROLE_ADMIN]
            # access_checker: App\Security\InvitationsAccessChecker
            allow_unauthenticated: false   # DEV/DEMO only, literal boolean, refused unless kernel.debug
        # routes: { index: { path: /admin/invitations, name: nowo_auth_kit_invitations } }
```

Every key, the administration and accept pages, the mailer, the grant SPI, the events and the purge command:
[INVITATIONS.md](INVITATIONS.md). Host firewall layer: `access_control: - { path: ^/admin/invitations, roles: ROLE_ADMIN }`.

## Two-factor authentication (MFA)

Opt-in per profile (1.34, `mfa.enabled: false` by default). Copy-paste:

```yaml
nowo_auth_kit:
    mfa:
        enabled: true
        issuer: 'Acme'                 # required: the name authenticator apps show
        required_roles: [ROLE_ADMIN]   # optional: grace period (7 days), then forced enrolment
        # trusted_devices: { lifetime: 2592000, max: 5 }
        # first_factors: { qr: exempt, social: required }   # defaults
        # remember_me: trusted                               # or challenge
        # admin: { routes: true, access_roles: [ROLE_ADMIN] } # optional reset page
```

Requires DoctrineEncryptBundle (the secret is `#[Encrypted]`; `require_encryption: false` for tests only), form CSRF
protection and, for the QR code, `endroid/qr-code`. Full reference, pages, events and security notes:
[MFA.md](MFA.md). Host firewall layer: `/login/mfa` like the login page (`PUBLIC_ACCESS`), `/account/security/mfa`
for `ROLE_USER`.

## Passkeys (webauthn)

Opt-in per profile (2.4.0, `webauthn.mode: disabled` by default). Needs symfony/lock (the build fails without a
`lock.factory` while a profile enables it) and the AuthKit entities mapped. Copy-paste:

```yaml
nowo_auth_kit:
    webauthn:
        mode: enabled
        rp_id: login.example.com    # the login host; expected origin https://login.example.com (never the Host header)
        max_credentials: 10
```

Every key (`allowed_origins`, `allow_http_localhost`, `timeout_ms`, `attestation`, `recent_sign_in`, `passwordless`,
`mfa`, `hash_secret`, `rate_limit.{options,assert,register}`, `rename_dialog.*` (2.14.0), `routes.*`), the table, the SQL scripts and the security
checks:
[WEBAUTHN.md](WEBAUTHN.md). With `mfa.enabled` a passkey is a second factor (`mfa.first_factors.webauthn`: `exempt` by
default). Host firewall layer: `^/login/webauthn` like the login page (`PUBLIC_ACCESS`), `/account/webauthn` for
signed-in users.

2.6.0: `rp_id` and `allowed_origins` are read through `Nowo\AuthKitBundle\Webauthn\WebAuthnRelyingPartyProviderInterface`
(default: this configuration). Alias or decorate the interface to keep them elsewhere, for example an instance setting
in your database; every answer is validated per ceremony and an invalid one disables passkeys (the password still
works). `allow_http_localhost` (`null` = `kernel.debug`) decides whether `http://localhost` origins are accepted. See
[WEBAUTHN.md](WEBAUTHN.md#relying-party-at-runtime-260).

## SAML 2.0 sign-in (saml)

Opt-in per profile (2.10.0, `saml.mode: disabled` by default). Needs `onelogin/php-saml` `^4.6` (the build fails
without it while a profile enables it), the AuthKit entities mapped (table `auth_kit_saml_provider`) and
nowo-tech/doctrine-encrypt-bundle encrypting the SP private keys. Copy-paste:

```yaml
nowo_auth_kit:
    absolute_url:
        base_uri: 'https://app.example.com'
    saml:
        mode: enabled
        clock_skew: 60           # 0-180 seconds
        request_lifetime: 600    # 60-3600 seconds
        start_rate_limit: 20     # 0 disables
        start_rate_window: 60
```

`routes.start` (`/login/saml/{provider}`), `routes.acs` (`/login/saml/{provider}/acs`) and `routes.metadata`
(`/saml/{provider}/metadata`) take `path` (holding `{provider}`) and `name`; they are never localized. Linking and
creation follow `social_login.create_user_if_missing`, `require_verified_email` and `link_existing_account` (the
provider row's `link_existing_account` wins); `social_login.mode` itself may stay `disabled`. Host firewall layer:
`^/login/saml` and `^/saml/` with `PUBLIC_ACCESS`. Provider rows, metadata, rotation and the security checks:
[SAML.md](SAML.md).

## Phone verification (phone_verification)

Opt-in per profile (2.12.0, `phone_verification.enabled: false` by default). The signed-in user verifies the number
stored on the account (`qr_login.phone_field`, E.164) with a 6-digit code sent by SMS; success sets
`qr_login.phone_verified_field`, which QR sign-in requires on the approving phone. Needs symfony/lock (the build fails
without a `lock.factory`) and a notifier: alias `Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface`
(nowo-tech/sms-kit-bundle ^2.1 ships one, `nowo_sms_kit.auth_kit.phone_verification.enabled`). With the default
`NullPhoneVerificationNotifier` the routes answer 404 and an SMS step-up refuses the approval. Copy-paste:

```yaml
nowo_auth_kit:
    qr_login:
        mode: enabled
        phone_field: phone                 # E.164 string property of the user
        phone_verified_field: phoneVerifiedAt
        approve_requires: sms_code         # optional: QR approvals ask for an SMS code (see below)
        sms_step_up:
            condition: always              # always | untrusted_device (Device Intelligence trust)
            max_attempts: 3                # wrong codes per sign-in request, over every code sent for it
            # mode_provider: App\Security\QrSmsMode   # 2.15.0: the condition as a run-time setting
        # approve_recent_sign_in: 900      # 2.15.0: seconds; an older sign-in signs in again before approving
    phone_verification:
        enabled: true
```

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `false` | Registers the page and routes, the code store and the number-change listener for this profile. |
| `code_ttl` | `600` | Seconds a code is accepted (60..3600). A QR step-up code never outlives its challenge. |
| `max_attempts` | `5` | Wrong codes accepted before the code dies (1..10). |
| `resend_cooldown` | `60` | Seconds between two sends to the same account (0..3600). A new code replaces the live one. |
| `recent_sign_in` | `900` | Seconds after a full sign-in (not a QR one, 2.15.0; or a password confirmation on the page) during which the account may send and confirm codes; later it confirms its password first. A remember-me session signs in again, and so does an account with a second factor (MFA: TOTP or a passkey second factor), which never confirms with its password alone. |
| `reauth_route` | `null` | Host route that re-authenticates the user (called with `_target_path` = the page) instead of the password form. Accounts without a password are sent to sign in again. |
| `hash_secret` | `null` | HMAC key of the stored code, number and session fingerprints (`null` = `%kernel.secret%`). Rotating it voids the live codes only. |
| `cache_pool` | `cache.app` | PSR-6 pool of the live codes, the same in every profile. Use a shared pool (never an array pool) on several hosts. |
| `rate_limit.per_user` / `per_number` / `per_ip` | `5`/`3600`, `5`/`3600`, `20`/`3600` | Built-in send windows (`limit`, `window` seconds). Every send that passes the resend cooldown counts, refused deliveries included; a click inside the cooldown does not. `per_number` is keyed on the canonical number. `per_ip` uses `Request::getClientIp()`: keep `framework.trusted_proxies` to your own proxies, or `X-Forwarded-For` rotates it freely (the per-account and per-number windows do not depend on it). |
| `rate_limit.step_up_per_user` / `step_up_per_number` / `step_up_per_ip` | unset | Send windows of the QR sign-in codes (2.15.0; `limit` and `window`, both required once set). Unset: the limits of `per_user` / `per_number` / `per_ip`, always with separate counters. Both purposes ask the account first, then the address, then the number, and stop at the first refusal. |
| `rate_limit.reauth` | `5`/`900` | Wrong password confirmations per account. |
| `limiters.per_user` / `per_number` / `per_ip` | `null` | Names of Symfony rate limiters (`framework.rate_limiter.<name>`, needs `symfony/rate-limiter`) also consumed on every send, keyed by account, number fingerprint and client IP (other keys for the QR sign-in codes since 2.15.0). |
| `routes.account` / `send` / `confirm` / `reauth` | `/account/phone`, `/account/phone/send`, `/account/phone/confirm`, `/account/phone/reauthenticate` | Paths and names (`nowo_auth_kit_phone_verification`, `…_send`, `…_confirm`, `…_reauth`). |

The form CSRF protection is required (the container refuses to compile without it, and the page answers 403 for a
form without it). The WebOTP line of the SMS (`@<host> #<code>`) uses the request host: set `framework.trusted_hosts`.

`otp_input.phone_verification_code` (default `true`) renders the code fields as OTP boxes when `otp_input.enabled` and
nowo-tech/otp-input-bundle are on; the page works without JavaScript. Host firewall layer: the `/account/phone` routes
are for signed-in users. Flows, events and the QR step-up: [QR-LOGIN.md](QR-LOGIN.md#phone-verification-and-sms-step-up-2120).

## Several accounts at once

Opt-in per profile (1.34, `multi_account.enabled: false` by default; requires UserKit ≥ 1.11 sessions):

```yaml
nowo_auth_kit:
    multi_account:
        enabled: true
        # max_accounts: 5
        # logout_scope: all              # all | current
        # cookie: { lifetime: null }     # browser-session cookie
        # chooser: { identifier_display: masked, cross_tab_notice: false, other_account_avatars: false }
```

Reference, menu partial, events and security: [MULTI-ACCOUNT.md](MULTI-ACCOUNT.md). Host firewall layer: `/accounts`
reachable anonymously (`PUBLIC_ACCESS`).

## Field configuration

### Login

Supported tokens: `identifier`, `password`, `remember_me`.

AuthKit renders login fields through Symfony Form with block prefix `login_form`, so POST keys are nested (`login_form[_username]`, not bare `_username`). Configure `security.yaml` accordingly, or run:

```bash
php bin/console nowo:auth-kit:configure-security --force
```

See `Nowo\AuthKitBundle\Security\AuthKitFormLoginParameters` for the exact parameter names.

### Remember me

Enable the checkbox and persistent cookie in one place:

```yaml
nowo_auth_kit:
    remember_me:
        enabled: true      # adds remember_me to login_fields and firewall remember_me
        lifetime: 604800   # 7 days
        path: /
```

Alternatively, add `remember_me` to `login_fields` only — the configure-security command will still add the firewall block when it detects that field.

`nowo:auth-kit:configure-security` **always** adds or removes the firewall `remember_me` block to match bundle config, even when `form_login` is left unchanged (no `--force`). Use `--force` only to refresh `form_login` and logout settings.

Manual `security.yaml` snippet:

```yaml
form_login:
    username_parameter: login_form[_username]
    password_parameter: login_form[_password]
    csrf_parameter: login_form[_csrf_token]
    csrf_token_id: authenticate
remember_me:
    secret: '%kernel.secret%'
    lifetime: 604800
    path: /
    remember_me_parameter: login_form[_remember_me]
```

### Registration

Each field can be:

- a string (property name equals field name), or
- an array with `name`, `type` (`text`, `email`, `password`, `checkbox`), `property`, `hash` (default `true` for password), `required`, `mapped` (default `true`; `false` when `slide_to_confirm` is set), `slide_to_confirm` (`true` uses `slide_to_confirm.registration_consent`, or a profile name such as `gate` / `legal`).

Password fields use `RepeatedType` with minimum length validation. When `nowo-tech/password-toggle-bundle` is present, the toggle `PasswordType` is used; otherwise Symfony’s default `PasswordType` is used (no hard dependency in the bundle library).

When `password_strength.enabled` is `true` and `nowo-tech/password-strength-bundle` is installed, the primary password field uses `PasswordStrengthType` with the `PasswordStrength` validator. The confirmation field uses the basic toggle/Symfony password type and validates match only (not strength twice). Login fields are unchanged.

### Password strength (optional)

```yaml
nowo_auth_kit:
    password_strength:
        enabled: true
        level: medium        # weak | medium | strong | custom (see PasswordStrengthBundle)
        policy_mode: level   # level | conditions
```

Install the bundle and include its client script in your layout:

```bash
composer require nowo-tech/password-strength-bundle
php bin/console assets:install
```

```twig
<script src="{{ asset('bundles/passwordstrength/password-strength.js') }}" defer></script>
```

Policy details (`levels`, `form_theme`, live feedback) are configured in `nowo_password_strength.yaml` — see [PasswordStrengthBundle](https://github.com/nowo-tech/PasswordStrengthBundle). When both PasswordStrength and PasswordToggle bundles are installed, strength fields automatically use the toggle parent.

### Slide to confirm (optional)

```yaml
nowo_auth_kit:
    slide_to_confirm:
        enabled: true
        registration_consent: gate   # unlocks the Register button
        qr_login_approve: danger     # the slide is the QR approve submit

    registration_fields:
        - email
        - password
        - terms:
            type: checkbox
            required: true
            slide_to_confirm: true   # or legal / gate
```

```bash
composer require nowo-tech/slide-to-confirm-bundle
php bin/console assets:install
```

The bundle is **optional**. If it is not installed, AuthKit keeps a normal checkbox / QR submit button. The default layout loads CSS/JS only when `slide_to_confirm.enabled` is true **and** the package is present.

- **Registration:** `gate` keeps the Register button (disabled until the slide completes). `legal` (and other auto-submit profiles) hide the extra submit — finishing the slide posts the form. Unmapped consent fields are not written to the user entity.
- **QR approve:** `qr_login_approve: danger` replaces the Approve button with `SwipeToSubmitType`. CSRF is enforced on that form. Step-up (`QrLoginStepUpPolicyInterface`) still runs after a valid slide.
- The gesture is **confirmation UX**, not authorization. Keep CSRF, authentication, and server checks.

See [SlideToConfirmBundle](https://github.com/nowo-tech/SlideToConfirmBundle).

### Device intelligence (optional)

```yaml
nowo_auth_kit:
    device_intelligence:
        enabled: true
        collect_on_auth_pages: true
        collect_endpoint: /_device/collect
        new_device_notify: true
        device_rate_limit: true
        qr_login:
            approve_require_trusted: true
```

```bash
composer require nowo-tech/device-intelligence-bundle
php bin/console assets:install
```

The bundle is **optional** (`composer suggest` only). It needs **PHP 8.3+**; AuthKit itself stays on PHP 8.2. If it is not installed, or `enabled` is false, AuthKit behaviour is unchanged. Device ID is **not** a credential: it never authenticates a user, never replaces LoginThrottle / CSRF / remember-me, and AuthKit never auto-`trust()`s a device after login.

| Key | Default | Effect when `enabled` is true **and** Device Intelligence is installed |
| --- | --- | --- |
| `collect_on_auth_pages` | `true` | Layout loads `device-intelligence.min.js` and calls `collect()` so `_device` is present on the next POST |
| `collect_endpoint` | `/_device/collect` | POST path expected by that bundle (Flex recipe registers the route) |
| `new_device_notify` | `false` | After `LoginSuccess`, sets session `nowo_auth_kit.new_device` and calls `NewDeviceLoginNotifierInterface` when `isNew()` |
| `device_rate_limit` | `false` | Extra `AuthKitAttemptLimiter` consume keyed by device ULID on register / reset request / magic-login request. Missing observation is a no-op (first HTML hit is not locked out) |

**Rate-limit atomicity:** `AuthKitAttemptLimiter` (registration / reset / magic-login / QR / device limits, OTP lockout) stores counters in `cache.app`, which has no atomic increment. When `symfony/lock` is installed (FrameworkBundle then registers `lock.factory`), the check-and-increment runs under a per-key lock so concurrent requests cannot overshoot the limit. Without it the counter is best-effort (parallel requests can slip a few attempts past the limit). On several hosts, point `framework.lock` at a shared store (Redis, PDO, …); the default `flock` store only serializes one host.
| `qr_login.approve_require_trusted` | `false` | QR `session_step_up` requires an observed **trusted** device. Default `NullQrLoginStepUp` is skipped so it does not refuse; a custom `QrLoginStepUpPolicyInterface` still runs after the trusted-device check |

Alias `NewDeviceLoginNotifierInterface` to your mailer/SMS service if you enable `new_device_notify` (default: `NullNewDeviceLoginNotifier`).

See [DeviceIntelligenceBundle](https://github.com/nowo-tech/DeviceIntelligenceBundle) and [QR-LOGIN.md](QR-LOGIN.md#device-intelligence-optional).

### OTP input (optional)

```yaml
nowo_auth_kit:
    otp_input:
        enabled: true
        password_reset_code: true
        mfa_code: true
        mfa_code_autosubmit: false
```

```bash
composer require nowo-tech/otp-input-bundle
php bin/console assets:install
```

The bundle is **optional**. If it is not installed, or `enabled` is false, AuthKit keeps a single `TextType` on the password-reset and MFA code fields. The default layouts load `otp-input.js` (and, 1.51, `js/nowo-auth-kit-otp.js`) only when `otp_input.enabled` is true, `password_reset_code` or `mfa_code` is true, **and** `NowoOtpInputBundle` is registered.

| Key | Default | Effect when `enabled` is true **and** OTP Input is installed |
| --- | --- | --- |
| `password_reset_code` | `true` | Replaces the reset OTP `TextType` with `OtpType`. `length` comes from `password_reset.code_length`; `numeric_only` / `uppercase` follow `password_reset.code_charset` |
| `mfa_code` | `true` | 1.51: the authenticator-app code of the MFA challenge, forced setup and account page forms uses `OtpType`: `mfa.totp.digits` numeric boxes, `autocomplete="one-time-code"`, paste fills every box. The recovery code stays a text field |
| `phone_verification_code` | `true` | 2.12.0: the phone verification code and the QR SMS step-up code use `OtpType` (6 numeric boxes; a text input without JavaScript) |
| `mfa_code_autosubmit` | `false` | 1.51: submits the sign-in challenge / setup form once every box is filled (JavaScript; needs `mfa_code`; never the account page forms, never while a recovery code is typed) |

The widget is **UX only**. Server verification (`hash_equals`, `max_code_attempts`; for MFA the same length validation, attempt limiter, CSRF and constant-time check as the text field — the submitted value is not normalised) stays mandatory. The MFA field works without JavaScript: until `otp-input.js` has bound the boxes, a single text input is shown (and stays if the script never runs). Login, register and magic-login confirm are unchanged.

1.52: the MFA code uses OtpInputBundle's own widget (`nowo-tech/otp-input-bundle` ^1.9): a visible text input without JavaScript, the boxes once `otp-input.js` has bound them (named by the field label). AuthKit adds the class `nowo-auth-kit-mfa-otp` on the OtpInput host element (styling hook) and no form theme of its own.

See [OTPInputBundle](https://github.com/nowo-tech/OTPInputBundle) and [PASSWORD-RESET.md](PASSWORD-RESET.md#otp-input-optional).

## Password reset

When `password_reset.mode` is `enabled`, the bundle registers request and completion routes. Implement `PasswordResetNotifierInterface` for delivery. Optional `password_reset.availability_checker` (1.37): see [PASSWORD-RESET.md](PASSWORD-RESET.md#availability-checker).

See [PASSWORD-RESET.md](PASSWORD-RESET.md) for entity fields, notifier wiring, and events.

## Magic login (passwordless)

When `magic_login.mode` is `enabled`, users can request a one-time sign-in link. Requires Symfony firewall `login_link` with **`signature_properties`** (synced by `nowo:auth-kit:configure-security` from `user_identifier_field`). Implement `MagicLoginNotifierInterface` to email the URL. Optional `magic_login.availability_checker` (1.37): see [MAGIC-LOGIN.md](MAGIC-LOGIN.md#availability-checker).

Set `magic_login.confirm_interstitial: true` when the firewall uses `login_link.check_post_only`: GET `magic_login_check` renders `templates.magic_login_confirm` (Form CSRF); POST authenticates via `magic_login_confirm`. `nowo:auth-kit:configure-security` writes `check_post_only: true` and public access for both routes in that case.

See [MAGIC-LOGIN.md](MAGIC-LOGIN.md).

## Social login (OAuth)

When `social_login.mode` is `enabled` **and** at least one enabled `SocialLoginCredential` exists in the database, the login page shows provider buttons. Client secrets and linked-user tokens live in Doctrine tables owned by the bundle (`auth_kit_social_credential`, `auth_kit_social_account`).

`social_login.pkce` toggles PKCE (RFC 7636, `S256` only) per provider key. Built-in `google`, `github` and `microsoft` default to enabled (verifier stored in the session with the OAuth `state`, `code_challenge` on the authorize redirect, `code_verifier` on the token exchange); custom providers default to disabled. Example: `pkce: { github: false, my_idp: true }`.

`social_login.provider_marks` (1.48) sets the brand mark of each provider button. Unset, the built-in `google`, `github`, `microsoft` and (2.13.0) `gitlab`, `linkedin` and `slack` buttons carry the official mark the bundle ships (Google's guidelines require its "G" on the button) and every other provider carries none. Per provider: `false` removes the mark, a string is an asset path, or a map `{path, path_dark, package, on_white}`. `path_dark` (2.13.0, default `~`) is a second asset shown in the dark theme instead of `path` (`github` and `linkedin` ship one); a replaced built-in mark does not keep the built-in dark file. `on_white` is `true` (white backdrop in both themes, light file only), `false` (none) or, since 2.4.0, `auto`: the backdrop in the light theme only, the full-colour mark directly on the button in the dark theme (`data-theme="dark"` or `prefers-color-scheme: dark`, CSS only, never recoloured). Built-in defaults: `google` and (2.13.0, was `true`) `microsoft` `auto`; `github` (2.13.0, was `true`), `gitlab`, `linkedin`, `slack` `false`. Keys are case-insensitive. Provenance and the trademark position of each shipped mark: [BRAND-MARKS.md](BRAND-MARKS.md).

`social_login.require_verified_email` (default `true`) links or creates a local account only when the provider asserts the address. For the built-in `microsoft` provider (2.12.1) that assertion comes from the validated ID token only: `xms_edov: true` (an optional ID token claim to add in the Entra application registration, with the `openid` and `email` scopes) (never for a B2B guest) or the consumer tenant of personal accounts (addresses verified by Microsoft). Work and school accounts without `xms_edov`, and guests, are refused, because their `email` is an administrator-editable attribute. `xms_edov` proves the tenant verified the address's domain, so that tenant can link any local `*@domain` account; `link_existing_account: deny` prevents linking. See [SOCIAL-LOGIN.md](SOCIAL-LOGIN.md#microsoft-verified-e-mail-through-the-id-token).

Since 1.48 the built-in `google` and `microsoft` providers send `prompt=select_account` by default (the provider asks which account to use); set `prompt: ~` for that provider to restore the previous behaviour.

`social_login.authorization_params` (1.48) adds parameters to the authorization request per provider, e.g. `{google: {access_type: offline, login_hint: ada@example.com}}`. A `null` value removes a parameter the bundle would send by default. The credential's own `setAuthorizationParams()` wins over this map, and the protocol parameters the bundle owns (`state`, `redirect_uri`, `scope`, `client_id`, `client_secret`, `response_type`, `code_challenge*`) are refused here and ignored if a raw database row carries them. See [SOCIAL-LOGIN.md](SOCIAL-LOGIN.md#extra-authorization-parameters).

Per credential (2.7.0, database columns, not configuration): `listed` (unlisted credentials start only by name),
`link_existing_account` (over `social_login.link_existing_account`) and the MFA first-factor policy (over
`mfa.first_factors.social`). The start route accepts `?login_hint=<e-mail>`. See
[SSO.md](SSO.md#enterprise-oidc-per-organization-270).

RP-initiated logout (2.8.0): the credential column `rp_initiated_logout` opts an OpenID Connect credential in; the
profile's `social_login.rp_logout.post_logout_redirect_uris` is the allow-list of the `post_logout_redirect_uri` sent
to the provider (the sign-out's own target when listed, else the first entry, else none; never taken from the request).
Register the same URIs at the provider. `doctrine.require_enterprise_secret_encryption` (2.8.0, default `true`)
refuses to write an enterprise credential's client secret unless nowo-tech/doctrine-encrypt-bundle encrypts it. See
[SSO.md](SSO.md#rp-initiated-logout-280).

See [SOCIAL-LOGIN.md](SOCIAL-LOGIN.md).

### HTTP timeouts (social login)

Since 1.28 (REQ-RUNTIME-001). The OAuth2 / OIDC token and userinfo calls made by `OAuth2Client` carry explicit deadlines, so a slow identity provider cannot pin a PHP thread (FrankenPHP worker or PHP-FPM):

```yaml
nowo_auth_kit:
    http_client:
        timeout: 10        # seconds without receiving data (Symfony HttpClient "timeout"), default 10
        max_duration: 20   # total seconds per request (Symfony HttpClient "max_duration"), default 20; must be >= timeout
```

Root-level keys (shared by every profile). On expiry Symfony HttpClient throws a transport exception and the social callback fails with the usual error flash; nothing is retried. Keep the layers ordered so the innermost deadline fires first:

| Layer | Demo value | Rule |
|-------|------------|------|
| `http_client.max_duration` | 20 s | Fires first |
| PHP `max_execution_time` / `max_input_time` | 30 s | Greater than `max_duration` |
| Caddy `servers.timeouts.write` (FrankenPHP) | 40 s | Greater than PHP |
| FrankenPHP `max_wait_time` | 30 s | Caps the wait for a free PHP thread (504 instead of an endless queue) |

When you raise `max_duration`, raise the PHP and HTTP write deadlines in the same change (see [DEMO-FRANKENPHP.md](DEMO-FRANKENPHP.md#timeouts)).

## Sign-in page layout (login, 2.13.0)

Per profile, every key optional; the defaults render the sign-in page exactly as 2.12.

| Key | Default | Meaning |
| --- | --- | --- |
| `login.alternatives` | `inline` | `inline`: passkey, social / SSO buttons and the magic link / QR links on the page, as before. `collapsed`: the identifier, password, remember me and submit stay visible, and so does *Forgot password?* (and *Register*); the passkey button, the social and SSO buttons and the magic link / QR links go inside one native `<details>` (*More ways to sign in*, translated in every bundle locale). It opens on its own when the page shows an error of one of those methods (a refused social / SSO / SAML / passkey sign-in, a social start that failed or was rate-limited), once. No script: keyboard (Tab to the summary, Enter / Space toggles), visible focus ring, and the height animation only for `prefers-reduced-motion: no-preference`. |
| `login.last_method.enabled` | `false` | Remember the method of the last successful sign-in (see below) and offer it first. Also registers the *Use another method* route. Requires `framework.csrf_protection`. |
| `login.last_method.cookie_name` | `nowo_auth_kit_last_method` | Base cookie name: 1-64 of `A-Z a-z 0-9 _ . -`. |
| `login.last_method.host_prefix` | `true` | On an HTTPS request the cookie is named `__Host-<cookie_name>` (the browser then only accepts it with `Secure`, `Path=/` and no `Domain`, so a sibling sub-domain or a plain-HTTP answer cannot plant it), and only that name is trusted there. Plain HTTP keeps the plain name. `false`: always the plain name. |
| `login.last_method.ttl` | `15552000` (180 days) | Cookie lifetime in seconds, 3600..63072000; renewed by each sign-in. |
| `login.last_method.consent` | `~` | Service id of a `Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface`. `~`: the cookie is **never** written nor used (fail closed), whatever `enabled` says. |
| `login.last_method.routes.forget` | `{path: /login/last-method/forget, name: nowo_auth_kit_last_method_forget}` | The POST route of *Use another method*. |

```yaml
nowo_auth_kit:
    profiles:
        default:
            login:
                alternatives: collapsed
                last_method:
                    enabled: true
                    consent: App\Security\PreferencesCookieConsent
```

### Last sign-in method cookie

After a successful sign-in the bundle may set **one preference cookie** that holds **only the key of the method**, never
the e-mail, the user id or anything else about the account:

| Value | Sign-in |
| --- | --- |
| `password` | form login (identifier + password) |
| `passkey` | passkey (webauthn) |
| `magic_link` | magic link (login link) |
| `social:<provider>` | social OAuth2 / OpenID Connect provider, e.g. `social:github` |
| `sso:<key>` | organization sign-in with an enterprise OIDC credential, e.g. `sso:acme` (SAML providers are never buttons of the page, so a SAML sign-in records nothing) |

- Name: `__Host-nowo_auth_kit_last_method` on HTTPS, `nowo_auth_kit_last_method` on plain HTTP (with
  `cookie_name`: `__Host-<cookie_name>` / `<cookie_name>`; `host_prefix: false`: always the plain name). On HTTPS only
  the `__Host-` cookie is trusted: a plain one (planted by a sibling sub-domain or a plain-HTTP answer) is never read,
  and is expired by the sign-in page and by every sign-in response (2.14.1). The bundle expires it without a `Domain`,
  so a plain cookie set for a parent domain may come back; it is still never read on HTTPS. The same holds for a plain
  cookie planted with a narrower `Path` (for example `/login`): the expiry (`Path=/`) does not clear it, and it is
  never read on HTTPS either.
- **Serve the sign-in page over HTTPS only** (an HTTPS redirect plus HSTS, ideally with `includeSubDomains`). A
  request that reaches the application over plain HTTP reads the plain name, which a network attacker or a sibling
  sub-domain can plant (audit ZMW-v-I2). With `host_prefix` on, keep `cookie_name` without the `__Host-` prefix: the
  bundle adds it on HTTPS, and a base name that already starts with `__Host-` is sent without `Secure` on plain HTTP,
  so the browser drops it.
- Attributes: `HttpOnly`, `SameSite=Lax`, `Path=/`, no `Domain`, `Secure` when the request is HTTPS, `Expires` = now +
  `ttl`. HTTPS is `Request::isSecure()`: behind a TLS-terminating proxy or load balancer configure
  `framework.trusted_proxies` and `trusted_headers` (`x-forwarded-proto`), or the application sees plain HTTP and the
  cookie keeps its plain name without `Secure`.
- Written on the response of the sign-in, only after the sign-in really stands (the signed-in identifier is checked at
  response time, so a sign-in a later step undid writes nothing). With two-step verification it is written when the
  second step completes, not before (a second step abandoned and started again keeps nothing). QR approvals,
  registration, invitations (also those accepted with a social provider), SAML and remember-me sessions write nothing.
- Written, and used on the sign-in page, only while the consent hook answers `true` for that request (below). No hook:
  never. When it answers `false` the cookie is ignored and expired in that response (the sign-in page and every sign-in
  response).
- Sign-out keeps it (it is a preference of the browser, like a remembered language). *Use another method* removes it.
- On the sign-in page it is read server-side and **validated**: the exact key shape, then against what this page of
  this profile offers right now (an enabled, listed provider of that kind; passkey sign-in on; magic link on). Anything
  else is ignored. A valid method is shown as a secondary button after the form (the submit stays the main action), with a *Last used* hint, and leaves
  its group; the rest stays where `alternatives` puts it. `password` adds nothing (the form is already first). Nothing
  ever redirects on its own, and the page never says whether an account exists. A sign-in page whose request carries
  the cookie (under either name) is sent `Cache-Control: private, no-store`.
- *Use another method* is a POST form with its own CSRF token (`nowo_auth_kit_last_method_forget.<profile>`), answered
  with a 303 to the sign-in page. A POST rather than a GET link, so no prefetch, crawler or cross-site image can change
  the browser's preference; a forged token only redirects.

Consent hook:

```php
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;

final class PreferencesCookieConsent implements LastLoginMethodConsentInterface
{
    public function maySet(AuthRequestContext $context): bool
    {
        // e.g. the "preferences" category of the host's own consent cookie
        return $context->cookie('app_consent') === 'preferences';
    }
}
```

`AuthRequestContext` (REQ-ARCH-001: no HttpFoundation type in the port) carries the profile, the firewall, the path,
headers, the session reader and, since 2.13.0, `cookie(string $name): ?string`. The service is looked up lazily per
profile; it must keep no per-request state (FrankenPHP worker mode). It is asked on the response of each sign-in and
on every sign-in page whose request carries the cookie, so keep it cheap and free of side effects (no writes, no
remote calls).

**Consent withdrawn.** The bundle expires the cookie the next time the visitor opens the sign-in page or signs in.
When the visitor withdraws the consent elsewhere (the host's cookie banner or preferences page), the host deletes
it in that response: both `__Host-nowo_auth_kit_last_method` (`Secure`, `Path=/`, no `Domain`) and
`nowo_auth_kit_last_method` (`Path=/`), or the names of its `cookie_name`. For example:

```php
$response->headers->clearCookie('__Host-nowo_auth_kit_last_method', '/', null, true, true, 'lax');
$response->headers->clearCookie('nowo_auth_kit_last_method', '/', null, $request->isSecure(), true, 'lax');
```

For the privacy / cookie policy:

| Name | Purpose | Value | Lifetime | Type |
| --- | --- | --- | --- | --- |
| `__Host-nowo_auth_kit_last_method` on HTTPS, `nowo_auth_kit_last_method` on plain HTTP (or `login.last_method.cookie_name`) | Remembers which sign-in method this browser used last, to offer it first on the sign-in page | One of `password`, `passkey`, `magic_link`, `social:<provider>`, `sso:<organization>`; no personal identifier | 180 days (`login.last_method.ttl`), renewed at each sign-in; removed by *Use another method* and when consent is withdrawn | First-party, HttpOnly, preference (set only with the visitor's consent, through the host's hook) |

## OpenID Connect providers (oidc)

Since 2.3.0. Root-level keys (shared by every profile) for the generic OpenID Connect provider and the `gitlab`,
`apple`, `linkedin`, `slack` presets: ID token checks, cache and fetch limits. Setup per provider, redirect URIs and
what is checked: [OIDC-PROVIDERS.md](OIDC-PROVIDERS.md).

```yaml
nowo_auth_kit:
    oidc:
        allowed_algorithms: [RS256, RS384, RS512, ES256, ES384, ES512]  # non-empty subset; none / HS* never accepted
        clock_skew: 60              # 0..300 s
        max_id_token_age: 600       # 60..86400 s
        metadata_cache_ttl: 3600    # 60..604800 s
        jwks_cache_ttl: 3600        # 60..604800 s
        jwks_refresh_interval: 60   # 0..3600 s
        max_response_bytes: 524288  # 4096..5242880
        discovery_failure_ttl: 30   # 0..300 s, negative cache of a failed discovery
        cache_pool: cache.app
        trusted_private_hosts: []   # 2.9.0, TEST ENVIRONMENT ONLY (see below)
```

`trusted_private_hosts` (2.9.0) lists exact host names (no wildcard, no IP address or range, no port; compared
case-insensitively) whose **private or loopback** addresses the OIDC fetches (discovery, JWKS, token, userinfo)
accept: for example a simulated identity provider container in end-to-end tests, which always resolves to an address
on the container network. It relaxes the SSRF guard, so:

- it is honoured only when `kernel.environment` is `test`: in any other environment a non-empty list stops the
  container from compiling. Put it under `when@test` only;
- known cloud metadata addresses stay refused (`169.254.0.0/16`, `fd00:ec2::254`, `fd20:ce::254`,
  `fd00:c1::a9fe:a9fe`), as does every other reserved range (link-local, CGNAT, multicast, NAT64, 6to4…), even for a
  listed host; IP literals in URLs are never exempt, `localhost` is
  still refused by name, HTTPS is still required, redirects are still never followed and the connection is still pinned
  to the checked address;
- each use is logged at `debug` (endpoint label, host, addresses).

```yaml
when@test:
    nowo_auth_kit:
        oidc:
            trusted_private_hosts: [idp.e2e.test]
```

The test identity provider must serve HTTPS with a certificate the PHP container trusts (mount its CA into the image).

The `http_client` deadlines above apply to every OIDC request too. Per profile, `social_login.start_rate_limit`
(default 20, 0 disables) and `social_login.start_rate_window` (60 s) bound the sign-in starts per client IP.

## Doctrine table prefix

Since 1.28 (REQ-ORM-002). Namespace the bundle-owned tables when several applications or bundles share one database:

```yaml
nowo_auth_kit:
    doctrine:
        table_prefix: 'app_'   # default '' (no prefix); letters, digits and underscores only
```

| Entity | Default table | With `table_prefix: 'app_'` |
|--------|---------------|-----------------------------|
| `QrLoginChallenge` | `auth_kit_qr_login_challenge` | `app_auth_kit_qr_login_challenge` |
| `SocialLoginCredential` | `auth_kit_social_credential` | `app_auth_kit_social_credential` |
| `SocialLoginAccount` | `auth_kit_social_account` | `app_auth_kit_social_account` |

`Nowo\AuthKitBundle\Doctrine\TablePrefixListener` (Doctrine `loadClassMetadata`, registered only when the prefix is not empty) rewrites the AuthKit entities only — host and third-party mappings are never touched — and also prefixes their explicitly named indexes / unique constraints (`idx_qr_challenge_status_expires`, `uniq_auth_kit_social_*`), which stay unique on databases with schema-wide index names. Changing the prefix of an existing install renames the tables: generate a migration (`doctrine:migrations:diff`) and rename instead of dropping.

## Doctrine mapping of the bundle entities

Since 1.30. The bundle maps `QrLoginChallenge`, `SocialLoginCredential` and `SocialLoginAccount` (`auth_kit_*` tables)
by default. Hosts that never enable social or QR login can leave them out of their schema:

```yaml
nowo_auth_kit:
    doctrine:
        register_mapping: auto   # true (default) | false | auto
```

| Value | Effect |
|-------|--------|
| `true` | Always mapped (previous behaviour) |
| `false` | Never mapped; container compilation fails when a profile enables `social_login` or `qr_login` |
| `auto` | Mapped only when a profile enables `social_login` or `qr_login` |

When the entities are not mapped the bundle also prepends `doctrine.orm.entity_managers.<auto-mapped manager>.mappings.NowoAuthKitBundle.mapping: false`,
so Doctrine `auto_mapping: true` does not pick up `src/Entity` either (skipped when your own Doctrine config already
declares a `NowoAuthKitBundle` mapping). `doctrine:schema:validate` / `doctrine:migrations:diff` then ignore the
`auth_kit_*` tables.

## Routes of disabled features

Since 1.30. By default every route is registered and the controllers of a disabled feature redirect to the login page (for magic login, signed links too since 1.37, see [MAGIC-LOGIN.md](MAGIC-LOGIN.md#turning-the-feature-off)).
To register only what is enabled:

```yaml
nowo_auth_kit:
    routing:
        skip_disabled_features: true   # default false
```

Then `registration_mode: disabled` drops the register route, and `password_reset.mode`, `magic_login.mode`,
`social_login.mode` or `qr_login.mode` set to `disabled` drop the routes of that flow (their URLs answer 404). Login and
logout are always registered. The bundle pages only link enabled flows; check your own templates for `path()` calls to
the dropped route names.

## Embedded auth UI

When `embed.mode` is `dropdown`, render `{{ auth_kit_dropdown() }}` in Twig. Forms POST to the same routes as full-page login/register.

See [USAGE.md](USAGE.md#embedded-loginregister-dropdown).

## Locale in paths

```yaml
nowo_auth_kit:
    locale:
        in_path: always          # never | always | both
        default: en
        enabled: [en, es]
        unlocalized: redirect    # serve | redirect (when in_path: both)
        unlocalized_route_suffix: _unlocalized   # 1.30+: name suffix of the bare twins (e.g. ".default")
        localized_logout_redirect: false         # 1.32.2+: both + serve: /{_locale}/logout -> /logout (query kept)
```

| `in_path` | Behaviour |
|-----------|-----------|
| `never` | Only `/login`, `/register`, … |
| `always` | Only `/{_locale}/login`, … |
| `both` | Localized routes (canonical names) **and** bare `/login` as `{name}{unlocalized_route_suffix}` (default `{name}_unlocalized`) |

When `in_path: both`:

- `unlocalized: redirect` — bare URL redirects to `/{default}/…` (or current request locale via `auth_kit_route_params()`).
- `unlocalized: serve` — bare URL renders with `_locale = locale.default`. `UnlocalizedDefaultLocaleSubscriber` (priority `14`) re-applies `locale.default` on each request so a stale warmed route cache cannot stick a wrong locale on `/login` (image build vs runtime `DEFAULT_LOCALE`).
  A firewall path given as an AuthKit route name (`form_login.check_path: nowo_auth_kit_login`, `logout.path`, …)
  also matches its bare twin (2.10.1+, `UnlocalizedTwinHttpUtils` decorates `security.http_utils`), so `POST /login`
  and `POST /{_locale}/login` both authenticate on every supported Symfony version.

`unlocalized_route_suffix` (1.30+) names the bare twins: an application whose routes are already called
`web.security.login` (localized) and `web.security.login.default` (bare) sets `.default` and keeps its route names
without aliases. Letters, digits, `_`, `.` and `-`.

`localized_logout_redirect` (1.32.2+, opt-in): the firewall `logout.path` is one route name. With `both` + `serve`
set it to the bare twin (`nowo_auth_kit_logout_unlocalized`) and enable this option: `/{_locale}/logout` is then
redirected (302, 307 for POST, query string kept) to `/logout` and intercepted too. With `both` + `redirect` keep
`nowo_auth_kit_logout`. See [UPGRADING](UPGRADING.md#logout-with-localein_path-1312).

The root keys `default_locale`, `enabled_locales` and `locale_in_path` were removed in 2.0 (the build fails with the
replacement): use `locale.*`.

Update `access_control` (or run `nowo:auth-kit:configure-security`). Use `auth_kit_route_params()` in Twig. See [USAGE.md](USAGE.md#locale-in-url-paths).

## Recipient locale (notifications)

Since 1.23. Password-reset, magic-login and new-device notifications are prepared in the **recipient's** locale instead of the requesting page's.

```yaml
nowo_auth_kit:
    recipient_locale:
        enabled: true        # default; no-op for users without a preference
        resolver: ~          # optional service id implementing RecipientLocaleResolverInterface
```

The default resolver reads `Nowo\AuthKitBundle\Locale\PreferredLocaleAwareInterface::getPreferredLocale(): ?string` on the user entity. The resolved locale is used only when it is listed in `locale.enabled`. Then AuthKit:

1. generates the reset link (`AuthKitUrlGenerator`, explicit `_locale`) and the magic link (Symfony `LoginLinkHandler` with a copy of the request in that locale) for localized routes (`locale.in_path: always|both`); with `in_path: never` the URL is unchanged;
2. sets `recipientLocale` on `PasswordResetNotificationContext`, `MagicLoginNotificationContext` and `NewDeviceLoginNotificationContext` (null = no preference: use the request locale);
3. dispatches `PasswordResetRequestedEvent` / `MagicLoginRequestedEvent` and calls the notifier inside Symfony's `LocaleSwitcher::runWithLocale()` — translator, router context `_locale` and ICU default locale are switched and restored in a `finally` (worker-safe).

Unknown identifiers never reach a notifier (anti-enumeration), so no locale is needed for them. A custom resolver:

```php
use Nowo\AuthKitBundle\Locale\RecipientLocaleResolverInterface;

final class UserPreferredLocaleResolver implements RecipientLocaleResolverInterface
{
    public function resolve(object $user): ?string
    {
        return $user instanceof \App\Entity\User ? $user->getPreferredLocaleRaw() : null;
    }
}
```

## Absolute URL base (mailed / QR links)

Since 1.24. Links that leave the request are absolute URLs. By default the router builds them from the incoming request (scheme, `Host` header, port, base path). Behind a proxy that forwards any `Host` — and without `framework.trusted_hosts` — an attacker can request a password reset for a victim with `Host: evil.example` and the victim receives a reset link to `evil.example` (**password-reset poisoning**). Pin the origin:

```yaml
nowo_auth_kit:
    absolute_url:
        base_uri: '%env(DEFAULT_URI)%'   # e.g. https://app.example.com or https://example.com/portal
```

- Value: absolute `http`/`https` URL, optional port and path prefix (trailing `/` ignored); no user info, query or fragment. Invalid literals fail at container compile; `%env()%` values are checked when the service is built (invalid → `InvalidArgumentException`; empty → disabled).
- Covered URLs (all built by `Nowo\AuthKitBundle\Routing\AbsoluteUrlGenerator`):
  - password-reset link (`reset_password` route with token) and, in code-only delivery, the reset-code page link (`reset_password_code`);
  - magic-login link (Symfony `LoginLinkHandler`, `{_locale}` = recipient locale, else request locale);
  - QR login approve URL (QR payload scanned by the phone);
  - social login OAuth `redirect_uri` (start **and** code exchange) — register `{base_uri}{check path}` as the callback URL at each provider; with `base_uri` set the request host no longer influences it, which is what providers expect;
  - any other `AuthKitUrlGenerator::generate(..., UrlGeneratorInterface::ABSOLUTE_URL|NETWORK_PATH)` call.
- Relative links (`ABSOLUTE_PATH`, redirects, form actions) are unchanged.
- The router context is swapped only during the generation and restored in `finally` (FrankenPHP worker-safe; no state is kept between requests).
- `null` / empty (default): links are built from the request as before 1.24. In production either set `base_uri` or configure `framework.trusted_hosts` (see [SECURITY.md](SECURITY.md#password-reset-poisoning-host-header)).
- **Host code (notifications, share links, exports):** inject `Nowo\AuthKitBundle\Routing\PublicUrlGenerator` (`nowo_auth_kit.public_url_generator`, a `UrlGeneratorInterface`) instead of the router wherever you build a link that leaves the request — `ABSOLUTE_URL` / `NETWORK_PATH` use `base_uri`, relative paths use the router:

  ```php
  public function __construct(
      #[Autowire(service: PublicUrlGenerator::class)] private UrlGeneratorInterface $urlGenerator,
  ) {}
  ```

## Conflict answer (conflict_response)

Since 1.53.0 (REQ-RUNTIME-003). The answer of AuthKit's pages to a lock conflict: a deadlock, a lock wait timeout, a
serialization failure, or an account lock not obtained.

```yaml
nowo_auth_kit:
    conflict_response:
        status: ~             # 409 or 503; ~ = NowoTransactionDoctrineBundle's conflict_response.status, else 409
        retry_after: ~        # seconds (>= 0); ~ = NowoTransactionDoctrineBundle's value, else 1
        commit_detection: true
```

- The answer carries `CONFLICT_001` plus `Retry-After` when nothing was committed, and `CONFLICT_002` without it when
  part of the request was. JSON: `{"ok": false, "error": "unavailable", "code": "CONFLICT_001"}`.
- `status: 503` keeps the answer of 1.50–1.52. Setting `status` or `retry_after` gives AuthKit its own policy; leaving
  both unset follows NowoTransactionDoctrineBundle when the host registers it.
- `commit_detection` counts the commits of the request (transaction-doctrine's commit tracking DBAL middleware, or
  NowoTransactionDoctrineBundle's ledger when present), so a conflict after a commit answers `CONFLICT_002`.

See [CONCURRENCY](CONCURRENCY.md) for the write paths and the residual risks.

## Flash messages

Since 1.23.

```yaml
nowo_auth_kit:
    flash:
        translate: true                                   # store translated text (default)
        twig_filter: true                                 # register the flash_trans Twig filter
        twig_filter_domains: [messages, NowoAuthKitBundle]
```

- `translate: true` — AuthKit controllers translate their flash keys from the `NowoAuthKitBundle` domain in the request locale before adding them, so any flash template (`{{ message }}`, `{{ message|trans }}`, UiKitBundle `partials/_toasts.html.twig`) shows text. `false` keeps the raw keys (pre-1.23).
- `flash_trans` — for hosts whose own controllers flash keys from several domains: `{{ message|flash_trans }}` uses the first domain of `twig_filter_domains` whose catalogue (current locale + fallbacks) has the key; anything else goes through `messages` (already translated text is returned unchanged). `TranslatableInterface` flashes (`TranslatableMessage`) are translated with their own domain and parameters (since 1.27.3); other non-string (structured) flashes pass through. Optional locale: `message|flash_trans({}, 'es')`.

## Rate-limit counters (attempt_limiter)

Since 1.42. Every AuthKit rate limit and lockout (login throttling aside) counts in `AuthKitAttemptLimiter`, a PSR-6
pool:

```yaml
nowo_auth_kit:
    attempt_limiter:
        cache_pool: cache.app   # default; e.g. a Redis pool shared by every web node
```

Use a pool **shared by every web node** (Redis, PDO, the shared `cache.app`): a per-process pool (an array pool, APCu
on several nodes) silently weakens every rate limit and lockout. `cache.app` is an array pool under `framework.test`,
reset between test requests: point it at a filesystem pool in the test environment to assert HTTP-level limits. With
symfony/lock the counters are serialised per key (`lock.factory`).

## Personal data (personal_data)

Since 1.45. The GDPR ports of the invitations and social links (see [USAGE](USAGE.md#gdpr-erasure-and-export)):

```yaml
nowo_auth_kit:
    personal_data:
        enabled: true          # default
        subject_resolver: ~    # optional service id (InvitationPersonalDataSubjectResolverInterface)
```

- `enabled`: with UserKit installed and the entities mapped, registers the UserKit eraser `auth_kit_invitations` and
  the export sections `invitations` and `social_accounts`. Set `false` when the application already erases / exports
  these tables itself. The ports (`InvitationPersonalDataEraserInterface`, `InvitationPersonalDataExporterInterface`,
  `SocialAccountPersonalDataExporterInterface`) and the 1.36/1.37 erasers (`auth_kit_mfa`, `auth_kit_social_account`,
  `auth_kit_account_switcher`) are not affected.
- `subject_resolver`: the service that lists the invitation subjects (identifiers and e-mails) of a user for the
  UserKit eraser and export section. Default: `DefaultInvitationPersonalDataSubjectResolver`.

## Credential health (health)

Since 2.16.0 (nowo-tech/credential-health-contract). AuthKit records the outcome of each social token exchange on the
credential and reports every enabled social / SSO credential to the host (see
[USAGE](USAGE.md#credential-health-2160)):

```yaml
nowo_auth_kit:
    health:
        enabled: true                    # default
        manage_route: ~                  # e.g. admin_social_login_edit (your credential edit page)
        manage_route_parameter: ~        # provider (the slug) | id (the row id); ~: provider, id for enterprise SSO
```

- `enabled`: with the AuthKit entities mapped, registers `SocialCredentialOutcomeRecorder` (wired into `OAuth2Client`
  and `OidcClient`) and `SocialCredentialHealthReporter`, autoconfigured with the tag `nowo.credential_health_reporter`.
  `false`: nothing is recorded, reported or dispatched; the expiry date columns and the form field stay usable.
- `manage_route`: the route **name** of the host page where an administrator edits a credential; reports carry it as
  `manageRoute`. AuthKit has no credential admin page of its own. A path or URL is refused at build time.
- `manage_route_parameter`: the one parameter the reports pass to `manage_route`: the credential's provider slug
  (`provider`) or its integer row id (`id`). Unset (default): `provider`, and `id` for an enterprise SSO credential
  (whose report key is `social.sso.<id>`, without the host's provider slug).

## Post-login target and expired-session 401

Since 1.44, both opt-in. `login_target` replaces a post-login redirect to anything but a same-origin GET HTML page with
a fallback page; `session_expired` answers background calls of an expired session with a `401 application/problem+json`
instead of a login redirect.

```yaml
nowo_auth_kit:
    login_target:
        enabled: true            # default false
        fallback_route: app_home # default: the profile's login_success_route, else "/"
    session_expired:
        enabled: true            # default false
        header_name: X-Auth-Kit  # marker header (value: session-expired)
```

Every option, the default deny lists, host voters and the front-end snippet: [LOGIN-TARGET.md](LOGIN-TARGET.md).

## Identifier normaliser (identifier_normalizer)

Since 1.49.0. Root option: it applies to every profile and every identifier (there is no per-profile setting).

```yaml
nowo_auth_kit:
    identifier_normalizer: ~   # ~ / exact (default) | lowercase_ascii_email | <service id>
```

| Value | Normaliser | Effect |
|-------|------------|--------|
| `~` (default), `exact` | `Identity\ExactIdentifierNormalizer` | Refuses unusable values (empty, invalid UTF-8, edge white space, control / format / separator characters, more than 1024 characters); every other value unchanged. Same lookups as 1.48.0, apart from the refused values. |
| `lowercase_ascii_email` | `Identity\LowercaseAsciiEmailIdentifierNormalizer` | The above, then lower-cases `A`-`Z` of **any** value with exactly one `@` and text on both sides, in every profile (a username `Team@Alpha` too). No Unicode case folding, no accent stripping. Needs lower-case stored identifiers, switched on in the same deploy as the row fix (UPGRADING "To 1.49.0"). |
| a service id | your `Identity\UserIdentifierNormalizerInterface` | `normalize(string $raw): ?string`, null = refused. The build fails when the service does not implement it. |

An application alias of `Nowo\AuthKitBundle\Identity\UserIdentifierNormalizerInterface` wins over the option.

Applied before every lookup by identifier: password sign-in (the AuthKit login form's `login_form[_username]`, replaced
at `kernel.request` priority 16 before the firewall, so the user provider and login throttling see it), magic login,
password reset request and code, social e-mail match, QR completion, MFA admin reset, admin creation. Host lookup
adapters (`UserDirectoryInterface`) receive the normalised identifier in `findByIdentifier()`;
`hasCaseVariant()` receives the raw value.

Accounts AuthKit creates (registration, invitation, admin, social): the factory or your `UserCreatorInterface` receives
the normalised identifier in `NewUser`, so the account stores the normalised form. An identifier the normaliser refuses
is refused at creation. With a normaliser other than the default, an identifier whose lower-cased form is already stored
is refused too (`hasCaseVariant()`), so a new `bob@x` cannot take over the lookups of a legacy `Bob@x`. Use `lowercase_ascii_email` (or your own) to move
the identifier column to a binary collation (`utf8mb4_0900_bin`): recipe in
[UPGRADING](UPGRADING.md#moving-the-identifier-column-to-a-binary-collation).

## Admin CLI (create-admin)

Since 1.23.

```yaml
nowo_auth_kit:
    create_admin:
        min_password_length: 12      # min 8
        roles: [ROLE_ADMIN]
```

```bash
php bin/console nowo:auth-kit:create-admin admin@example.com [--auth-profile=default]
```

- Writes the identifier to the profile `user_identifier_field` (lower-cased and validated when it is `email`), the hashed password to the property of the first hashed registration field (default `password`), and `roles` via `setRoles()` / property access.
- The password is prompted twice with hidden input; it cannot be passed as an option and the command refuses non-interactive runs or terminals that cannot hide input.
- Applies `min_password_length` and, when the profile enables `password_strength` and the bundle is installed, the same strength policy as registration.
- Rejects an existing identifier; ignores `registration_mode` (operator provisioning).
- Events: `Nowo\AuthKitBundle\Admin\AdminUserCreatingEvent` (before persist; fill required host fields such as a display name) and `AdminUserCreatedEvent` (after flush; e.g. mark an installation wizard as completed).

## Runtime settings (runtime_settings)

Since 2.11 (REQ-RUNTIME-004). A few operational values can be served from `.env` **or** from the database at run time,
through the port `Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface`. The bundle asks the port on every use
(each reset request, QR challenge, invitation, purge run, OAuth / OIDC call, MFA page), so a changed value applies to
the next request without a cache clear or a worker restart. Security controls are **env-only**: they are never read
from the database (see [SECURITY.md](SECURITY.md#runtime-settings-and-env-only-controls)).

```yaml
nowo_auth_kit:
    runtime_settings:
        source: config   # default: bundle configuration and env, the 2.10 behaviour
        # source: instance_settings   # the "auth_kit" section of nowo-tech/instance-settings-bundle (^1.25)
```

| `source` | Where the runtime settings come from |
|---|---|
| `config` (default) | `ConfiguredAuthKitConfigProvider`: the bundle configuration (and the env variables you put in it). Nothing changes for a host that does not opt in. |
| `instance_settings` | `InstanceSettingsAuthKitConfigProvider`: the `auth_kit` Instance Settings section; every empty field falls back to the bundle configuration. Needs `NowoInstanceSettingsBundle` registered (the container refuses to compile otherwise). The profile values serve the **default profile**; the HTTP deadlines serve every profile. |
| Your own provider | Alias `AuthKitConfigProviderInterface` to your service (it receives the profile name, so it can serve every profile). Keep it worker-safe: no memo across requests, or reset it on `kernel.reset`. |

Whatever the provider, the bundle validates what it gets (`AuthKitConfig`): numbers are clamped to the configuration
bounds, the total HTTP limit is never below the idle timeout, a sender or MFA issuer that is not plain text (invalid
UTF-8, control, bidi / zero-width format, line- or paragraph-separator characters) is dropped, and the purge age (it
deletes data) fails closed: an out-of-range or unreadable value makes
`nowo:auth-kit:invitations:purge` delete nothing for that profile and exit with a failure. The Instance Settings
provider also refuses stored values outside tighter ranges (reset credential at most one day, poll interval at most
10 s, HTTP timeout at most 60 s and total at most 120 s) and a sender that is not an e-mail address; it logs the key,
never the value.

The same list is available in code: `Nowo\AuthKitBundle\Settings\AuthKitSettings::SETTINGS` (or `settings()`), and
`AuthKitSettings::runtimeKeys()` for the database-capable keys. `env` is always null: you choose the variable names in
your YAML (for example `token_ttl: '%env(int:AUTH_RESET_TOKEN_TTL)%'`). Secret settings of this bundle are signing keys
of the system itself, so they are env-only.

| Key | Type | Default | Secret | Env-only | Notes |
|---|---|---|---|---|---|
| `auth_kit.http_client_timeout` (`http_client.timeout`) | float | `10.0` | no | no | Idle timeout (s) of each OAuth2 / OIDC call. Clamped 0.1..3600; stored value 0.1..60. |
| `auth_kit.http_client_max_duration` (`http_client.max_duration`) | float | `20.0` | no | no | Total limit (s) of each OAuth2 / OIDC call, never below the timeout. Stored value 0.1..120. |
| `auth_kit.password_reset_token_ttl` (`profiles.*.password_reset.token_ttl`) | int | `3600` | no | no | Reset credential lifetime (s). Stored value 60..86400. The code attempt window covers the issued credential's remaining lifetime, never less than the configured value. |
| `auth_kit.qr_login_challenge_ttl` (`profiles.*.qr_login.challenge_ttl`) | int | `90` | no | no | QR challenge lifetime (s), 30..180. |
| `auth_kit.qr_login_poll_interval_ms` (`profiles.*.qr_login.poll_interval_ms`) | int | `1500` | no | no | Desktop polling hint (ms). Stored value 500..10000. |
| `auth_kit.invitations_ttl_days` (`profiles.*.invitations.ttl_days`) | int | `7` | no | no | Default invitation validity (days), 1..90; always offered in the invite form. |
| `auth_kit.invitations_purge_after_days` (`profiles.*.invitations.purge_after_days`) | int | `90` | no | no | Deletes data: an invalid or unreadable value makes the purge fail closed (deletes nothing). 1..3650. |
| `auth_kit.invitations_mail_from` (`profiles.*.invitations.mail.from`) | string | `null` | no | no | Invitation sender (`address` or `Name <address>`). Stored value must be a valid address; control, format and separator characters refused. |
| `auth_kit.mfa_issuer` (`profiles.*.mfa.issuer`) | string | `null` | no | no | Name shown in authenticator apps for new enrolments. Control, format and separator characters refused. |
| `auth_kit.mfa_recovery_codes_low_warning` (`profiles.*.mfa.recovery_codes.low_warning`) | int | `3` | no | no | Warn when this many unused recovery codes or fewer are left, 0..20. |
| `runtime_settings.source` | string | `config` | no | yes | Selects the provider (compile time). |
| `default_profile` | string | `null` | no | yes | Wiring (compile time). |
| `identifier_normalizer` | string | `null` | no | yes | Security control and wiring: how identifiers are matched. |
| `login_throttle_required` | bool | `false` | no | yes | Security control. Production hardening switch. |
| `absolute_url.base_uri` | url | `null` | no | yes | Security control. Origin of the reset / magic / QR / OAuth links (Host header poisoning hardening); a database value could send tokens to another host. |
| `oidc.allowed_algorithms` | list | `["RS256", "RS384", "RS512", "ES256", "ES384", "ES512"]` | no | yes | Security control. |
| `oidc.clock_skew` | int | `60` | no | yes | Security control. ID token time checks. |
| `oidc.max_id_token_age` | int | `600` | no | yes | Security control. |
| `oidc.metadata_cache_ttl` | int | `3600` | no | yes | Security control. How long a discovery document is trusted. |
| `oidc.jwks_cache_ttl` | int | `3600` | no | yes | Security control. How long a signing key set is trusted (key rotation). |
| `oidc.jwks_refresh_interval` | int | `60` | no | yes | Security control. |
| `oidc.discovery_failure_ttl` | int | `30` | no | yes | Security control. |
| `oidc.max_response_bytes` | int | `524288` | no | yes | Security control. Response size cap. |
| `oidc.trusted_private_hosts` | list | `[]` | no | yes | Security control. SSRF switch, test environment only. |
| `oidc.cache_pool` | string | `cache.app` | no | yes | Wiring (compile time). |
| `doctrine.table_prefix` | string | `''` | no | yes | Wiring (compile time). Mapping. |
| `doctrine.entity_manager` | string | `null` | no | yes | Wiring (compile time). DSN / connection. |
| `doctrine.private_entity_manager` | bool | `null` | no | yes | Wiring (compile time). DSN / connection. |
| `doctrine.mapping_type` | string | `attribute` | no | yes | Wiring (compile time). |
| `doctrine.register_mapping` | bool\|string | `true` | no | yes | Wiring (compile time). |
| `doctrine.require_enterprise_secret_encryption` | bool | `true` | no | yes | Security control. |
| `routing.skip_disabled_features` | bool | `false` | no | yes | Wiring (compile time). Routes. |
| `conflict_response.status` | int | `null` | no | yes | Used when the database fails: needed before the database is available. |
| `conflict_response.retry_after` | int | `null` | no | yes | Used when the database fails: needed before the database is available. |
| `conflict_response.commit_detection` | bool | `true` | no | yes | Used when the database fails: needed before the database is available. |
| `attempt_limiter.cache_pool` | string | `cache.app` | no | yes | Wiring (compile time). |
| `personal_data.enabled` | bool | `true` | no | yes | Wiring (compile time). |
| `create_admin.min_password_length` | int | `12` | no | yes | Security control. |
| `create_admin.roles` | list | `["ROLE_ADMIN"]` | no | yes | Security control. |
| `session_expired.enabled` | bool | `false` | no | yes | Wiring (compile time). |
| `login_target.enabled` | bool | `false` | no | yes | Wiring (compile time). |
| `profiles.*.user_class` | string | `null` | no | yes | Wiring (compile time). |
| `profiles.*.user_identifier_field` | string | `email` | no | yes | Wiring (compile time). Mapping. |
| `profiles.*.firewall` | string | `main` | no | yes | Wiring (compile time). |
| `profiles.*.registration_mode` | string | `first_user_only` | no | yes | Security control. Who may register. |
| `profiles.*.registration_role` | string | `ROLE_USER` | no | yes | Security control. |
| `profiles.*.registration_rate_limit` | int | `5` | no | yes | Security control. Abuse limit. |
| `profiles.*.registration_rate_window` | int | `900` | no | yes | Security control. Abuse limit. |
| `profiles.*.remember_me.enabled` | bool | `false` | no | yes | Security control. |
| `profiles.*.remember_me.lifetime` | int | `604800` | no | yes | Security control. Session length (written to security.yaml). |
| `profiles.*.password_strength.enabled` | bool | `false` | no | yes | Security control. |
| `profiles.*.password_strength.level` | string | `medium` | no | yes | Security control. |
| `profiles.*.password_strength.policy_mode` | string | `level` | no | yes | Security control. |
| `profiles.*.password_policy.min_length` | int | `12` | no | yes | Security control. |
| `profiles.*.password_policy.not_compromised` | bool | `false` | no | yes | Security control. |
| `profiles.*.device_intelligence.enabled` | bool | `false` | no | yes | Wiring (compile time). |
| `profiles.*.device_intelligence.collect_on_auth_pages` | bool | `true` | no | yes | Wiring (compile time). |
| `profiles.*.device_intelligence.collect_endpoint` | string | `/_device/collect` | no | yes | Wiring (compile time). Route of the collector. |
| `profiles.*.device_intelligence.new_device_notify` | bool | `false` | no | yes | Security control. New-device sign-in notice. |
| `profiles.*.device_intelligence.device_rate_limit` | bool | `false` | no | yes | Security control. |
| `profiles.*.device_intelligence.qr_login.approve_require_trusted` | bool | `false` | no | yes | Security control. |
| `profiles.*.otp_input.enabled` | bool | `false` | no | yes | Wiring (compile time). Form type (needs the OTP input bundle). |
| `profiles.*.otp_input.password_reset_code` | bool | `true` | no | yes | Wiring (compile time). Form type. |
| `profiles.*.otp_input.mfa_code` | bool | `true` | no | yes | Wiring (compile time). Form type. |
| `profiles.*.otp_input.mfa_code_autosubmit` | bool | `false` | no | yes | Wiring (compile time). Form type. |
| `profiles.*.password_reset.mode` | string | `disabled` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.password_reset.storage` | string | `user_entity` | no | yes | Wiring (compile time). Mapping. |
| `profiles.*.password_reset.delivery` | string | `link` | no | yes | Security control. |
| `profiles.*.password_reset.token_bytes` | int | `32` | no | yes | Security control. Token entropy. |
| `profiles.*.password_reset.code_length` | int | `6` | no | yes | Security control. |
| `profiles.*.password_reset.code_charset` | string | `numeric` | no | yes | Security control. |
| `profiles.*.password_reset.max_code_attempts` | int | `5` | no | yes | Security control. Brute-force budget. |
| `profiles.*.password_reset.code_rate_limit` | int | `10` | no | yes | Security control. Abuse limit. |
| `profiles.*.password_reset.code_rate_window` | int | `900` | no | yes | Security control. Abuse limit. |
| `profiles.*.password_reset.request_rate_limit` | int | `5` | no | yes | Security control. Abuse limit. |
| `profiles.*.password_reset.request_rate_window` | int | `900` | no | yes | Security control. Abuse limit. |
| `profiles.*.password_reset.token_field` | string | `passwordResetToken` | no | yes | Wiring (compile time). Mapping (used in DQL). |
| `profiles.*.password_reset.token_expires_field` | string | `passwordResetExpiresAt` | no | yes | Wiring (compile time). Mapping (used in DQL). |
| `profiles.*.password_reset.password_field` | string | `password` | no | yes | Wiring (compile time). Mapping. |
| `profiles.*.password_reset.token_in_session` | bool | `false` | no | yes | Security control. |
| `profiles.*.magic_login.mode` | string | `disabled` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.magic_login.lifetime` | int | `600` | no | yes | Security control. Bound to the firewall login_link lifetime written to security.yaml, which limits link reuse. |
| `profiles.*.magic_login.max_uses` | int | `1` | no | yes | Security control. Written to security.yaml. |
| `profiles.*.magic_login.request_rate_limit` | int | `5` | no | yes | Security control. Abuse limit. |
| `profiles.*.magic_login.request_rate_window` | int | `900` | no | yes | Security control. Abuse limit. |
| `profiles.*.magic_login.confirm_interstitial` | bool | `false` | no | yes | Security control. |
| `profiles.*.magic_login.admin_link.lifetime` | int | `3600` | no | yes | Security control. Same coupling as magic_login.lifetime. |
| `profiles.*.magic_login.admin_link.protected_roles` | list | `["ROLE_ADMIN", "ROLE_SUPER_ADMIN"]` | no | yes | Security control. |
| `profiles.*.social_login.mode` | string | `disabled` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.social_login.create_user_if_missing` | bool | `false` | no | yes | Security control. |
| `profiles.*.social_login.link_existing_account` | string | `reset_password` | no | yes | Security control. |
| `profiles.*.social_login.require_verified_email` | bool | `true` | no | yes | Security control. |
| `profiles.*.social_login.start_rate_limit` | int | `20` | no | yes | Security control. Abuse limit. |
| `profiles.*.social_login.start_rate_window` | int | `60` | no | yes | Security control. Abuse limit. |
| `profiles.*.qr_login.mode` | string | `disabled` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.qr_login.approve_requires` | string | `session` | no | yes | Security control. |
| `profiles.*.qr_login.desktop_binding` | string | `strict` | no | yes | Security control. |
| `profiles.*.qr_login.create_rate_limit` | int | `5` | no | yes | Security control. Abuse limit. |
| `profiles.*.qr_login.create_rate_window` | int | `600` | no | yes | Security control. Abuse limit. |
| `profiles.*.qr_login.approve_rate_limit` | int | `5` | no | yes | Security control. Abuse limit. |
| `profiles.*.qr_login.approve_recent_sign_in` | int | `0` | no | yes | Security control. |
| `profiles.*.qr_login.sms_step_up.mode_provider` | string | `null` | no | yes | Wiring (compile time). Service id; its answer is read at run time. |
| `profiles.*.qr_login.sms_step_up.condition` | string | `always` | no | yes | Security control. |
| `profiles.*.qr_login.sms_step_up.max_attempts` | int | `3` | no | yes | Security control. Abuse limit. |
| `profiles.*.phone_verification.enabled` | bool | `false` | no | yes | Wiring (compile time). Routes, services. |
| `profiles.*.phone_verification.code_ttl` | int | `600` | no | yes | Security control. |
| `profiles.*.phone_verification.max_attempts` | int | `5` | no | yes | Security control. Abuse limit. |
| `profiles.*.phone_verification.resend_cooldown` | int | `60` | no | yes | Security control. Abuse limit. |
| `profiles.*.phone_verification.recent_sign_in` | int | `900` | no | yes | Security control. |
| `profiles.*.phone_verification.reauth_route` | string | `null` | no | yes | Wiring (compile time). |
| `profiles.*.phone_verification.hash_secret` | string | `%kernel.secret%` | no | yes | Secret. |
| `profiles.*.phone_verification.cache_pool` | string | `cache.app` | no | yes | Wiring (compile time). |
| `profiles.*.phone_verification.rate_limit.*` | int | see above | no | yes | Security control. Abuse limit. |
| `profiles.*.phone_verification.limiters.*` | string | `null` | no | yes | Wiring (compile time). |
| `profiles.*.phone_verification.routes.*` | string | see above | no | yes | Wiring (compile time). Routes. |
| `profiles.*.otp_input.phone_verification_code` | bool | `true` | no | yes | UX. |
| `profiles.*.invitations.mode` | string | `disabled` | no | yes | Wiring (compile time). Entity, routes. |
| `profiles.*.invitations.admin_routes` | bool | `true` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.invitations.ttl_choices` | list | `[1, 3, 7, 14, 30]` | no | yes | Form choices, kept with the configuration. |
| `profiles.*.invitations.lock_email` | bool | `true` | no | yes | Security control. |
| `profiles.*.invitations.roles` | list | `[]` | no | yes | Security control. Grantable roles. |
| `profiles.*.invitations.registration_role` | string | `null` | no | yes | Security control. |
| `profiles.*.invitations.show_link_when_undelivered` | bool | `false` | no | yes | Security control. |
| `profiles.*.invitations.invite_rate_limit` | int | `20` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.invite_rate_window` | int | `3600` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.resend_rate_limit` | int | `3` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.resend_rate_window` | int | `3600` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.accept_rate_limit` | int | `10` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.accept_rate_window` | int | `900` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.batch.max_size` | int | `0` | no | yes | Switch (0 refuses batches) and abuse limit. |
| `profiles.*.invitations.batch.rate_limit` | int | `3` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.batch.rate_window` | int | `3600` | no | yes | Security control. Abuse limit. |
| `profiles.*.invitations.security.access_roles` | list | `["ROLE_ADMIN"]` | no | yes | Security control. |
| `profiles.*.invitations.security.allow_unauthenticated` | bool | `false` | no | yes | Security control. |
| `profiles.*.mfa.enabled` | bool | `false` | no | yes | Wiring (compile time). Services, routes, entity. |
| `profiles.*.mfa.require_encryption` | bool | `true` | no | yes | Security control. |
| `profiles.*.mfa.totp.digits` | int | `6` | no | yes | Security control. |
| `profiles.*.mfa.totp.period` | int | `30` | no | yes | Security control. |
| `profiles.*.mfa.totp.window` | int | `1` | no | yes | Security control. |
| `profiles.*.mfa.recovery_codes.count` | int | `10` | no | yes | Security control. |
| `profiles.*.mfa.required_roles` | list | `[]` | no | yes | Security control. |
| `profiles.*.mfa.grace_period` | int | `604800` | no | yes | Security control. |
| `profiles.*.mfa.pending_lifetime` | int | `300` | no | yes | Security control. |
| `profiles.*.mfa.recent_sign_in` | int | `900` | no | yes | Security control. |
| `profiles.*.mfa.max_attempts` | int | `5` | no | yes | Security control. Brute-force budget. |
| `profiles.*.mfa.rate_limit.*` | map | `null` | no | yes | Security control. Abuse limits (account, ip). |
| `profiles.*.mfa.first_factors.*` | map | `null` | no | yes | Security control. |
| `profiles.*.mfa.remember_me` | string | `trusted` | no | yes | Security control. |
| `profiles.*.mfa.trusted_devices.lifetime` | int | `2592000` | no | yes | Security control. |
| `profiles.*.mfa.trusted_devices.max` | int | `5` | no | yes | Security control. |
| `profiles.*.mfa.hash_secret` | string | `null` | yes | yes | Signing key of the system itself (defaults to kernel.secret). |
| `profiles.*.multi_account.enabled` | bool | `false` | no | yes | Wiring (compile time). |
| `profiles.*.multi_account.max_accounts` | int | `5` | no | yes | Security control. |
| `profiles.*.multi_account.max_lifetime` | int | `2592000` | no | yes | Security control. |
| `profiles.*.multi_account.rotation_grace` | int | `30` | no | yes | Security control. |
| `profiles.*.multi_account.hash_secret` | string | `null` | yes | yes | Signing key of the system itself (defaults to kernel.secret). |
| `profiles.*.multi_account.cookie.lifetime` | int | `null` | no | yes | Security control. |
| `profiles.*.multi_account.cookie.samesite` | string | `lax` | no | yes | Security control. |
| `profiles.*.multi_account.cookie.secure` | string | `auto` | no | yes | Security control. |
| `profiles.*.multi_account.rate_limit.*` | map | `null` | no | yes | Security control. Abuse limits. |
| `profiles.*.webauthn.mode` | string | `disabled` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.webauthn.rp_id` | string | `null` | no | yes | Security control. |
| `profiles.*.webauthn.allowed_origins` | list | `[]` | no | yes | Security control. |
| `profiles.*.webauthn.allow_http_localhost` | bool | `null` | no | yes | Security control. |
| `profiles.*.webauthn.timeout_ms` | int | `60000` | no | yes | Security control. Ceremony lifetime. |
| `profiles.*.webauthn.attestation` | string | `none` | no | yes | Security control. |
| `profiles.*.webauthn.max_credentials` | int | `10` | no | yes | Security control. |
| `profiles.*.webauthn.recent_sign_in` | int | `900` | no | yes | Security control. |
| `profiles.*.webauthn.hash_secret` | string | `null` | yes | yes | Signing key of the system itself (defaults to kernel.secret). |
| `profiles.*.webauthn.rate_limit.*` | map | `null` | no | yes | Security control. Abuse limits. |
| `profiles.*.webauthn.rename_dialog.inline_forms` | bool | `true` | no | yes | Wiring (compile time). Account page markup (2.14.0). |
| `profiles.*.webauthn.rename_dialog.dialog_id` | string | `auth-kit-webauthn-rename-dialog` | no | yes | Wiring (compile time). Dialog id (2.14.0). |
| `profiles.*.webauthn.rename_dialog.direct_get` | bool | `false` | no | yes | Wiring (compile time). UiKit direct GET mark (2.14.0). |
| `profiles.*.webauthn.rename_dialog.actions_order` | string | `null` | no | yes | Presentation. Rename buttons order (2.14.0). |
| `profiles.*.saml.mode` | string | `disabled` | no | yes | Wiring (compile time). Routes. |
| `profiles.*.saml.clock_skew` | int | `60` | no | yes | Security control. Assertion time checks. |
| `profiles.*.saml.request_lifetime` | int | `600` | no | yes | Security control. Replay window. |
| `profiles.*.saml.start_rate_limit` | int | `20` | no | yes | Security control. Abuse limit. |
| `profiles.*.saml.start_rate_window` | int | `60` | no | yes | Security control. Abuse limit. |

Configuration paths starting with `profiles.*.` exist for every profile (with the legacy flat layout, directly under
`nowo_auth_kit`). Route paths and names, templates, CSS classes and other presentation options are not env-style and
are not listed.

### Env values and build-time checks

Since 2.14.3 (2.14.2 for `webauthn`), the format checks of these keys run on the processed configuration and skip an
`%env()%` value, so an env variable without a default builds the container. Literal and `%parameter%` values are
checked when the container is built, with the same messages as before; an env value is checked when it is used:

| Key | Run time with an invalid or empty env value |
|---|---|
| `http_client.timeout`, `http_client.max_duration` | Clamped; the total limit is never below the idle timeout. Use a typed variable (`%env(float:...)%`). |
| `oidc.allowed_algorithms` entries | Refused unless the list is a non-empty subset of the supported algorithms (OIDC sign-in fails). |
| `profiles.*.password_reset.token_field` | Refused before it reaches DQL when it is not a property name (the reset fails). `token_expires_field` and `password_field` are used as resolved. |
| `profiles.*.mfa.hash_secret` | Empty: enrolment and new recovery codes are refused (`mfa.flash.unavailable`), recovery codes are not accepted and no browser is trusted, with an error log. The authenticator code keeps working. |
| `profiles.*.multi_account.hash_secret` | Empty: the account switcher is off for the profile, with an error log. |
| `profiles.*.phone_verification.hash_secret` | Empty: every code is refused. |
| `profiles.*.webauthn.hash_secret`, `rp_id`, `allowed_origins` | See [WEBAUTHN.md](WEBAUTHN.md). |
| `profiles.*.mfa.required_roles`, `invitations.roles` entries, `invitations.registration_role` | Used as resolved (an inviter still grants only roles it holds; an empty `registration_role` means the profile `registration_role`). |

A literal empty `hash_secret` (`mfa`, `multi_account`, `phone_verification`, `webauthn`) is refused at build time;
`null` means `%kernel.secret%`.

Keys marked **Wiring (compile time)** decide which services, routes, mappings and listeners exist, so they need a
literal or `%parameter%` value: the container is built before env values are known. The same goes for array keys
given as one env value (`%env(json:...)%`; give each entry its own env value instead, where the table lists them) and
for enumerated keys without an `env()` default (Symfony checks the empty fixture against the allowed values).

## Templates

The auth pages follow the UiKit page contract (REQ-UI-003): theme them once in `nowo_ui_kit` (layouts.guest, theme
classes / tokens) — see [TEMPLATES.md](TEMPLATES.md) for pages, data blocks, view-model fields and the QR challenge
attributes. Per profile:

| Key | Purpose |
| --- | --- |
| `web_ui.layout_template` | layout override (default null = `nowo_ui_kit.layouts.guest`) |
| `web_ui.templates.<page>` | per-page template (`login`, `register`, `reset_request`, `reset_password`, `reset_password_code`, `magic_login_request`, `magic_login_confirm`, `qr_login_show`, `qr_login_approve`, `mfa_challenge`, `mfa_setup`, `mfa_recovery_codes`, `accounts_chooser`, `invitation_accept`, `invitation_invalid`, `mfa_account`, `mfa_account_codes`, 2.4.0: `webauthn_account`) |
| `web_ui.form_themes` | form themes of the auth forms (default UiKit form theme + AuthKit PasswordToggle theme) |
| `web_ui.brand` | brand line of the panel |
| `web_ui.qr_login.stimulus_controller` | Stimulus identifier for the QR challenge (values + targets; the bundled poller is not loaded) |
| `embed.*` | embedded widget templates (`auth_kit_dropdown()`) |

Removed in 2.0 (deprecated since 1.27; the build fails and names the replacement): `templates.layout` →
`web_ui.layout_template` (the former default `@NowoAuthKitBundle/layout.html.twig` as `web_ui.layout_template` still
means null), `templates.<page>` → `web_ui.templates.<page>`, `templates.form_theme` → `web_ui.form_themes`,
`css.button_class` / `css.secondary_button_class` → `nowo_ui_kit.theme.bundles.NowoAuthKitBundle.classes.btn_primary` /
`btn_secondary` (no longer bridged). `templates.*` stays readable (container parameter `nowo_auth_kit.templates`,
profile settings) as a resolved, read-only mirror; `nowo_auth_kit.css` holds the 1.x default class names.

```yaml
nowo_auth_kit:
    outbound_mail_ready_checker: app.auth_kit.mail_ready_checker
    profiles:
        default:
            web_ui:
                layout_template: 'layouts/auth.html.twig'
                form_themes:
                    - '@NowoUiKit/form/nowo_ui_layout.html.twig'
                    - '@NowoAuthKitBundle/form/password_toggle_widget.html.twig'
                brand: 'Acme Cloud'

nowo_ui_kit:
    css_framework: bootstrap5
    layouts:
        guest: 'layouts/guest.html.twig'
    theme:
        bundles:
            NowoAuthKitBundle:
                classes: { btn_primary: 'w-100' }
```

Twig globals: `nowo_auth_kit_form_themes` (default profile `web_ui.form_themes`), `nowo_auth_kit_outbound_mail_ready()`.
2.0 removed `nowo_auth_kit_button_class` / `nowo_auth_kit_secondary_button_class` (deprecated with `css.*`): use
`nowo_ui_class('btn_primary' / 'btn_secondary', 'NowoAuthKitBundle')`.

The bundle prepends an asset package named `nowo_auth_kit` with base path `/bundles/nowoauthkit` (`css/nowo-auth-kit.css`,
`js/nowo-auth-kit-qr-login.js`).

### FormKit profile (`auth_kit`)

Every auth form type (login, register, password reset, magic login, QR approve / deny / retry, embed logout) is a
FormKit Type: `#[FormKitConfig('auth_kit')]` + `FormOptionsTrait` (REQ-TWIG-005 rule 11). The bundle prepends the
profile `nowo_form_kit.profiles.auth_kit` (translation domain `NowoAuthKitBundle`, `auto_placeholder` / `auto_help`
off, no framework classes) and `nowo_form_kit.css_framework: bootstrap` when the host has not set them. A host
overrides the profile by defining the same key; host values are never overwritten:

```yaml
nowo_form_kit:
    profiles:
        auth_kit:
            alias: auth_kit
            translation_domain: NowoAuthKitBundle
            defaults:
                row_attr: { class: 'mb-3' }
```

The form markup itself is painted by `web_ui.form_themes` (UiKit form theme by default, REQ-UI-003).

## Routes

Route **names** must stay in sync with `security.yaml` (`login_path`, `check_path`, `logout.path`). Paths are customizable for URL structure and `access_control` regexes.

When `locale.in_path` is `always` or `both`, localized paths are `/{_locale}/login`, etc.; canonical route **names** stay the same. Bare aliases use the `locale.unlocalized_route_suffix` suffix (default `_unlocalized`) when `both`.

Every controller action declares its `#[Route]` attribute (REQ-SF-004): default path and name (the `routes.<key>` defaults below), HTTP methods and requirements. Import the routes through the `nowo_auth_kit` route loader only (`@NowoAuthKitBundle/Resources/config/routing.yaml`, `type: nowo_auth_kit`; the file declares no route itself): it copies each attribute once per profile with the configured `profiles.*.routes.<key>.path` / `.name`, the profile default and the `locale.in_path` variants, so one controller serves several profiles under different paths. `routes.logout.methods` overrides the attribute methods of the logout route.

Do not import `vendor/nowo-tech/auth-kit-bundle/src/Controller/` as `type: attribute`: those copies would have no profile. The Symfony 7.3+ recipe import `resource: routing.controllers` is safe — the bundle controller services are not autoconfigured (REQ-SF-004 rule 7), so they never carry the `routing.controller` tag.

### Logout HTTP methods

Since 1.30. The logout route accepts `GET` by default. For a CSRF-protected POST sign-out:

```yaml
nowo_auth_kit:
    routes:
        logout:
            methods: [POST]   # default [GET]; GET and/or POST
```

```yaml
# security.yaml
firewalls:
    main:
        logout:
            path: nowo_auth_kit_logout
            enable_csrf: true          # token id "logout", parameter "_csrf_token"
```

A GET then answers 405. The embed widget (`auth_kit_dropdown()`) renders the sign-out as a POST form
(`Form\LogoutFormType`, hidden `_csrf_token` from the `logout` token id) instead of a link; in your own layout:

```twig
{{ form_start(logout_form) }}<button type="submit">{{ 'Sign out'|trans }}</button>{{ form_end(logout_form) }}
```

where `logout_form` is `formFactory.createNamed('', LogoutFormType::class, null, {action: path('nowo_auth_kit_logout'), logout_csrf_token: csrf_token('logout')})`.
With `locale.in_path: both` the firewall `logout.path` (a route name) only matches that one route: `nowo_auth_kit_logout`
(`/{_locale}/logout`) with `unlocalized: redirect`, or the bare `nowo_auth_kit_logout_unlocalized` with
`unlocalized: serve` plus `locale.localized_logout_redirect: true` (see [Locale in paths](#locale-in-paths)).

## Security.yaml checklist

1. Entity provider with `user_class` and `user_identifier_field`
2. `form_login.login_path` and `check_path` = login route name
3. `logout.path` = logout route name (its bare twin with `locale.in_path: both` + `unlocalized: serve`)
4. `access_control` for login, register, and (if enabled) password-reset / magic-login / social-login paths → `PUBLIC_ACCESS`
5. Protected areas require `ROLE_USER` (or your roles)

Run `php bin/console nowo:auth-kit:configure-security` to apply steps 1–4 automatically.
