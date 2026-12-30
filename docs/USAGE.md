# Usage

## Table of contents

- [Twig template overrides (REQ-TWIG-001)](#twig-template-overrides-req-twig-001)
  - [Theme once, do not fork pages](#theme-once-do-not-fork-pages)
  - [Override in the application](#override-in-the-application)
  - [Available variables](#available-variables)
  - [Custom layout](#custom-layout)
  - [Bootstrap 5 and password toggle (demo reference)](#bootstrap-5-and-password-toggle-demo-reference)
  - [Password field type without password-toggle bundle](#password-field-type-without-password-toggle-bundle)
- [Translation overrides (REQ-I18N-001)](#translation-overrides-req-i18n-001)
  - [Override in the application](#override-in-the-application-1)
  - [Constraint messages](#constraint-messages)
- [Registration flow](#registration-flow)
- [Invitation flow](#invitation-flow)
  - [Host with its own invitation UI](#host-with-its-own-invitation-ui)
- [Login flow](#login-flow)
  - [Sign-in methods on the login page (2.13.0)](#sign-in-methods-on-the-login-page-2130)
  - [Organization sign-in (enterprise OIDC, 2.7.0)](#organization-sign-in-enterprise-oidc-270)
  - [Organization sign-in with SAML 2.0 (2.10.0)](#organization-sign-in-with-saml-20-2100)
  - [Phone verification and QR SMS step-up (2.12.0)](#phone-verification-and-qr-sms-step-up-2120)
  - [Two-step verification code on OTP boxes (1.51)](#two-step-verification-code-on-otp-boxes-151)
  - [Identifiers and binary collations (1.49)](#identifiers-and-binary-collations-149)
- [Embedded login/register (dropdown)](#embedded-loginregister-dropdown)
  - [Enable](#enable)
  - [Render in Twig](#render-in-twig)
  - [Authenticated state](#authenticated-state)
  - [Demo reference](#demo-reference)
- [Locale in URL paths](#locale-in-url-paths)
  - [Twig links](#twig-links)
  - [access_control](#access_control)
- [Registration link on login page](#registration-link-on-login-page)
- [Account switcher avatars (1.35)](#account-switcher-avatars-135)
- [GDPR erasure and export](#gdpr-erasure-and-export)
  - [Ports](#ports)
  - [UserKit bridge](#userkit-bridge)
- [Credential health (2.16.0)](#credential-health-2160)
  - [What is recorded](#what-is-recorded)
  - [CredentialRevokedEvent](#credentialrevokedevent)
  - [Expiry date in the host's admin form](#expiry-date-in-the-hosts-admin-form)
- [Using it from a DDD / hexagonal application](#using-it-from-a-ddd--hexagonal-application)
  - [Standard Symfony host](#standard-symfony-host)
  - [DDD / hexagonal host (1.46 opt-ins)](#ddd--hexagonal-host-146-opt-ins)
  - [Keep the domain free of the bundle](#keep-the-domain-free-of-the-bundle)
  - [Example: a user adapter over your domain](#example-a-user-adapter-over-your-domain)
  - [Example: invitation grant as an adapter](#example-invitation-grant-as-an-adapter)
  - [Known limitations](#known-limitations)
- [High load](#high-load)

## Twig template overrides (REQ-TWIG-001)

Bundle templates use the `@NowoAuthKitBundle` namespace. Since 1.27 every auth page is the **UiKit auth scaffold**
(`@NowoUiKit/page/auth.html.twig`, REQ-UI-003) on the host's guest layout — see [TEMPLATES.md](TEMPLATES.md) for the
pages, data blocks and view-model fields.

### Theme once, do not fork pages

1. Point `nowo_ui_kit.layouts.guest` at your guest layout (or a one-file bridge over your base layout that renders the
   UiKit canonical blocks; the demo's `templates/layouts/guest.html.twig`).
2. Theme `nowo_ui_kit.theme` (tokens + class map); per-bundle exceptions in `theme.bundles.NowoAuthKitBundle`.
3. Optionally override `templates/bundles/NowoUiKitBundle/page/auth.html.twig` once for every auth page of every bundle.

Every auth form is a Symfony Form Type that is also a FormKit Type (profile `auth_kit`, see
[CONFIGURATION.md](CONFIGURATION.md#formkit-profile-auth_kit)), rendered with `form_start` + the
`{% if not child.rendered %}{{ form_row(child) }}{% endif %}` child loop + `form_end`. Host overrides must not
reintroduce raw `<form>` / `<input>` markup (REQ-TWIG-005).

### Override in the application

For a genuinely AuthKit-specific need, point `web_ui.templates.<page>` at a thin template that extends the shipped
one with `@!` and overrides a data block:

```twig
{# templates/auth/login.html.twig #}
{% extends '@!NowoAuthKit/security/login.html.twig' %}

{% block auth_footer_extra %}
    <p class="{{ nowo_ui_class('muted', page.bundle) }}"><a href="{{ path('app_help') }}">Need help?</a></p>
{% endblock %}
```

```yaml
nowo_auth_kit:
    profiles:
        default:
            web_ui:
                templates:
                    login: 'auth/login.html.twig'
```

Files under `templates/bundles/NowoAuthKitBundle/` still take precedence (REQ-TWIG-001), but full page copies are
discouraged: they stop receiving fixes (e.g. the 1.27 field-order fix of the reset pages).

### Available variables

Every page: `page` (`AuthPage`), `document_title`, `form_themes`, `auth_kit_page`, plus the 1.x variables below
(`layout_template` is `web_ui.layout_template`; without it, the name of the 1.x layout removed in 2.0, so a 1.x page
template that still extends it fails at render).

**Login** (`security/login.html.twig`):

| Variable | Description |
|----------|-------------|
| `login_form` | Login form view (also `page.form`) |
| `error` | Last authentication error (also `page.error`, a `security`-domain label) |
| `register_route` / `registration_allowed` | Registration link route / whether self-registration is allowed |
| `reset_password_route` / `password_reset_enabled` | Password reset request route / flag |
| `magic_login_route` / `magic_login_enabled` | Magic login request route / flag |
| `qr_login_start_route` / `qr_login_enabled` | QR start route / flag |
| `social_login_providers` / `sso_login_providers` | Enabled credentials; rendered from `social_links` / `sso_links` (`View\ProviderLink` since 1.48, with the provider's brand mark) |

**Register** (`security/register.html.twig`): `registration_form`, `login_route`, `slide_to_confirm_mode`
(SlideToConfirm profile when registration consent uses a slider, otherwise null).

**Shared full-page globals**:

| Variable / function | Description |
|---------------------|-------------|
| `nowo_auth_kit_form_themes` | Form themes of the default profile (`web_ui.form_themes`) |
| `nowo_auth_kit_outbound_mail_ready()` | Whether outbound email-dependent UI should be shown |
| `nowo_auth_kit_slide_to_confirm_assets` / `nowo_auth_kit_device_intelligence_assets` / `nowo_auth_kit_otp_input_assets` / `nowo_auth_kit_password_toggle_assets` | Which widget assets the pages load |
| `nowo_auth_kit_device_intelligence_collect_endpoint` | POST path for `collect()` (default `/_device/collect`) |

### Custom layout

Per profile, `web_ui.layout_template` overrides `nowo_ui_kit.layouts.guest` (for example an admin profile with its
own frame). The layout must render the UiKit canonical blocks. The 1.x bridge `@NowoAuthKitBundle/layout.html.twig`
was removed in 2.0 (see [UPGRADING](UPGRADING.md#templates-blocks-and-globals)).

### Bootstrap 5 and password toggle (demo reference)

The demo under `demo/symfony8` themes the pages without template overrides: `nowo_ui_kit.css_framework: bootstrap5`,
`nowo_ui_kit.layouts.guest: layouts/guest.html.twig` (navbar + delivery inbox around the canonical blocks), and the
default AuthKit form themes (UiKit form theme + `@NowoAuthKitBundle/form/password_toggle_widget.html.twig`, the
PasswordToggle widget on the UiKit `input` slot). To keep Symfony's Bootstrap form layout instead:

```yaml
nowo_auth_kit:
    profiles:
        default:
            web_ui:
                form_themes:
                    - 'bootstrap_5_layout.html.twig'
                    - '@NowoAuthKitBundle/form/password_toggle_widget.html.twig'
```

See `demo/README.md` for locale switching and the demo layout.

### Password field type without password-toggle bundle

If `nowo-tech/password-toggle-bundle` is not installed, the bundle falls back to Symfony’s core `PasswordType` automatically (`PasswordFieldTypeResolver`).

## Translation overrides (REQ-I18N-001)

Domain: **`NowoAuthKitBundle`**

Bundle ships `de`, `en`, `es`, `fr`, `it`, `nl`, and `pt` in `src/Resources/translations/`.

### Override in the application

```yaml
# translations/NowoAuthKitBundle.es.yaml
login:
    heading: Acceso al panel
register:
    submit: Crear mi cuenta
```

Symfony uses app translations first; missing keys fall back to the bundle.

### Constraint messages

Form constraint messages raised by AuthKit forms (`register.password.mismatch`, `reset.code.code_length`, …) live in the **`NowoAuthKitBundle`** catalogues like every other AuthKit string (REQ-I18N-003: the bundle ships no other domain). The Symfony validator translates violations in the global `validators` domain, so `Form\Extension\ConstraintMessageTranslationExtension` rebuilds the AuthKit errors in the form translation domain once the form is validated (since 2.16.2 also those of the invitation, two-factor, phone code and QR approval forms). `SocialCredentialSecretExpiryType`, a field for a form of the host, puts the domain on the violation itself. Override them in `translations/NowoAuthKitBundle.<locale>.yaml`.

BC: a key you already override in `translations/validators.<locale>.yaml` (AuthKit <= 1.30) keeps winning; move it to `NowoAuthKitBundle.<locale>.yaml` when convenient.

## Registration flow

1. Guest opens `/register` (or configured path).
2. `RegistrationGate` checks `registration_mode`.
3. On valid submit, `UserRegistrar` creates the entity, hashes password fields, assigns `registration_role`, persists. Fields with `mapped: false` (default for `slide_to_confirm`) are not written to the user entity.
4. Optional slide-to-confirm on a consent checkbox is UX only — see [CONFIGURATION.md](CONFIGURATION.md#slide-to-confirm-optional).
5. Optional device intelligence (`device_rate_limit`) adds an extra limiter key by device ULID after a successful `collect()` — see [CONFIGURATION.md](CONFIGURATION.md#device-intelligence-optional).
6. User is logged in on the configured firewall and redirected to `login_success_route` or login.

## Invitation flow

With `invitations.mode: enabled` (1.32, often with `registration_mode: invite_only`):

1. An administrator invites an e-mail on `/admin/invitations/new` (UiKit form page, FormKit `InvitationFormType`) or
   through `InvitationManager::invite()`; the single-use link is e-mailed (Symfony Mailer) and only its hash stored.
2. The invitee opens `/invitation/{token}`; the token hash moves to the session and the page redirects to
   `/invitation`, the registration form with the invited e-mail pre-filled (locked with `lock_email`).
3. On valid submit the account is created like a registration (fields, hashing, `registration_role` plus the
   invitation roles), the invitation is claimed (single use), the `InvitationGrantHandlerInterface` services run, and the
   user is signed in.
4. Host code calling `InvitationManager` directly passes the **signed-in user** as the actor (never a user object
   rebuilt from request data): the role rule trusts that object's roles.
5. `/admin/invitations` lists invitations with Resend (new link) and Revoke (FormKit CSRF-only forms behind the UiKit
   confirm dialog). Every page is a Symfony Form / FormKit type rendered with `form_start` / child loop /
   `form_end` — never raw `<form>` / `<input>` in overrides.

Details: [INVITATIONS.md](INVITATIONS.md).

### Host with its own invitation UI

Since 1.33 a host can keep AuthKit's storage, accept page and rules while issuing invitations from its own pages:

- `invitations.admin_routes: false` — the `/admin/invitations` pages are not registered (the accept route stays).
- `invitations.registration_role` — invitees get this base role instead of `registration_role` (e.g. `ROLE_ADMIN`
  for the first user). Use `registration_mode: invite_only` in production; `disabled` refuses sending and accepting.
- `InvitationRequest(returnLink: true)` and `InvitationManager::resend($actor, $invitation, ?int $ttlDays, bool
  $returnLink)` — no e-mail; the outcome carries the link for the host's own mail (never logged).
- `invitations.merge_key` / `payload_merge: deep` — one open invitation per e-mail and payload key (e.g. an
  organization), payloads merged deeply on re-invite.
- `InvitationAcceptingEvent::refuse(new InvitationRefusal('key', [], 'domain'))` or
  `InvitationRefusedException::because(…)` in a grant — refuse with a translated reason shown to the invitee.
- `InvitationLinkRejectedEvent` — an expired or revoked link was opened (snapshot and reason, no token).
- `InvitationAcceptor::pending()` / `acceptPendingForSocial()` — social-login acceptance of the invitation pending in
  the session (verified, equal e-mail); never read `_nowo_auth_kit_invitation.<profile>` yourself.

Since 1.42 ([INVITATIONS.md — Host follow-ups](INVITATIONS.md#host-follow-ups-142)):

- `InvitationAcceptor::acceptExisting($user, $invitation, $email)` — an existing account accepts an invitation to its
  e-mail (same checks, single-use claim, grants, `InvitationAcceptedEvent` with `existingAccount`), instead of calling
  `InvitationRepository::claim()`.
- `InvitationManager::inviteBatch($actor, $profile, $requests)` with `invitations.batch.max_size` — a bounded batch
  counted as one send of the inviter.
- `InvitationOpeningEvent::refuse()` — refuse when the link is opened (e.g. no seat left) without consuming it.
- `invitations.social.accept_page` / `keep_pending_on_mismatch` / `name_field` — social acceptance on AuthKit's page.
- `invitation` (`InvitationSnapshot`) in the accept template; `attempt_limiter.cache_pool` for the counters.

Full example: [INVITATIONS.md — Host with its own invitation UI](INVITATIONS.md#host-with-its-own-invitation-ui-133).

## Login flow

1. Guest opens `/login`.
2. Controller renders the form; POST is handled by Symfony `form_login` on the firewall.
3. CSRF token id: `authenticate` (Symfony default).
4. Optional device intelligence: layout `collect()` does not change the login form. After `LoginSuccess`, `new_device_notify` may set session `nowo_auth_kit.new_device` and call `NewDeviceLoginNotifierInterface`. Device ID is not a credential.

### Sign-in methods on the login page (2.13.0)

Two options, both per profile and both off by default, shape the login page without a template override
([CONFIGURATION.md](CONFIGURATION.md#sign-in-page-layout-login-2130)):

- `login.alternatives: collapsed` keeps the form (identifier, password, remember me, submit) and *Forgot password?* in
  view and moves the other ways to sign in (passkey, organization / SSO, social providers, magic link, QR) into one
  native disclosure, *More ways to sign in*. It works without JavaScript, by keyboard (the summary is focusable, Enter
  or Space opens it), shows the theme focus ring, and animates its height only for visitors who did not ask for reduced
  motion. When the page shows an error of one of those methods it renders open.
- `login.last_method` remembers, in a preference cookie that holds only the method key (`password`, `passkey`,
  `magic_link`, `social:<provider>`, `sso:<organization>`), how this browser signed in last, and shows that method as
  a secondary button after the form with a *Last used* hint (the submit stays the main action). *Use another method*
  forgets it. On HTTPS the cookie is `__Host-nowo_auth_kit_last_method`. It is written and used only while the host's
  consent hook (`LastLoginMethodConsentInterface`) allows it; without a hook never; when the hook says no, the bundle
  expires it, and the host deletes it when the visitor withdraws consent elsewhere. The hook is asked on every
  sign-in page that carries the cookie, so keep it cheap and side-effect free. Serve the sign-in page over HTTPS only
  (HSTS): on plain HTTP the cookie keeps its plain name, which a sibling sub-domain can plant. The
  privacy-policy entry and the full cookie specification are in
  [CONFIGURATION.md](CONFIGURATION.md#last-sign-in-method-cookie).

Layout of the collapsed page:

```
[ identifier            ]
[ password              ]
          Forgot your password?     <- 2.15.2: right after the password field
[x] Remember me
[        Sign in        ]
  LAST USED                         <- only with a remembered method (UiKit section label)
[ (mark) Continue with GitLab ]     <- secondary button, as wide as Sign in
   Not you? Use another method      <- quiet text link (POST, CSRF)
> More ways to sign in              <- <details>, closed unless one of its methods failed
    Use a passkey / Organization buttons / Social buttons / Magic link / QR
Register
```

Screenshots (demo, `docs/images/login-methods/`): inline [light](images/login-methods/login-inline-light.png) /
[dark](images/login-methods/login-inline-dark.png); collapsed [light](images/login-methods/login-collapsed-light.png) /
[dark](images/login-methods/login-collapsed-dark.png), open [light](images/login-methods/login-collapsed-open-light.png) /
[dark](images/login-methods/login-collapsed-open-dark.png), with the last method
[light](images/login-methods/login-collapsed-last-used-light.png) /
[dark](images/login-methods/login-collapsed-last-used-dark.png).

### Organization sign-in (enterprise OIDC, 2.7.0)

Home-realm discovery stays in the host: map the e-mail domain to an unlisted provider credential and redirect to
`nowo_auth_kit_social_login_start` with `provider` and `login_hint`. An administrator's *Test sign-in* calls
`SocialLoginTestStart::start()` and gets the validated claims in a `SocialLoginTestHandlerInterface`; nobody is signed
in. Details: [SSO.md](SSO.md#enterprise-oidc-per-organization-270).

### Organization sign-in with SAML 2.0 (2.10.0)

Same host role as for OpenID Connect: pick the provider row from the e-mail domain and redirect to
`nowo_auth_kit_saml_login_start` with `provider` and `login_hint`. Give the identity provider administrator the
metadata URL (`nowo_auth_kit_saml_metadata`); an administrator's *Test sign-in* calls `SamlTestStart::start()` and the
checked assertion reaches the `SocialLoginTestHandlerInterface` (provider `saml:<key>`). Details: [SAML.md](SAML.md).

### Phone verification and QR SMS step-up (2.12.0)

Link the account page to `path('nowo_auth_kit_phone_verification')`; it sends and checks the SMS code and sets
`qr_login.phone_verified_field`. An administrator clears a verification with
`PhoneVerificationManager::clear($user)`. With `qr_login.approve_requires: sms_code` the QR approve page asks for a
code sent to that number. Configuration: [CONFIGURATION.md](CONFIGURATION.md#phone-verification-phone_verification);
flows and events: [QR-LOGIN.md](QR-LOGIN.md#phone-verification-and-sms-step-up-2120).

### Two-step verification code on OTP boxes (1.51)

After the first factor, a user with MFA enters the authenticator code at `/login/mfa`. With
`nowo-tech/otp-input-bundle` installed and `otp_input.enabled: true`, that code (and the code of the forced setup and
the account page) is typed into one box per digit; pasting the whole code works, and
`otp_input.mfa_code_autosubmit: true` submits once the last box is filled. "Use a recovery code instead" opens a text
field (no JavaScript needed). In your own templates, `{{ form_row(form.code) }}` is enough (1.52: the field uses
OtpInputBundle's own widget, `nowo-tech/otp-input-bundle` ^1.9; no AuthKit form theme).

In a kernel test or without JavaScript, post `mfa_code_form[code]` (a plain text input until the boxes are bound); a
browser with JavaScript types into `[data-nowo-otp-digit="0"]`. See [MFA.md](MFA.md#code-on-otp-boxes-151).

### Identifiers and binary collations (1.49)

AuthKit looks users up by the identifier the person types (sign-in, magic link, reset, social e-mail, QR, MFA admin).
On a folding column (`utf8mb4_0900_ai_ci`) `Bob@Example.com` finds `bob@example.com`; on a binary one
(`utf8mb4_0900_bin`, REQ-SEC-004) it does not. To use a binary column, store e-mails lower-cased and set:

```yaml
nowo_auth_kit:
    identifier_normalizer: lowercase_ascii_email
```

The typed value is then lower-cased (ASCII letters of every value with exactly one `@`, in every profile) before every
lookup, and the accounts AuthKit creates are stored that way. Switch it on in the same deploy as the fix of the stored
rows, never before (UPGRADING). Your own write paths (profile e-mail change, imports) must do the same; inject the
port:

```php
use Nowo\AuthKitBundle\Identity\UserIdentifierNormalizerInterface;

final class ChangeEmail
{
    public function __construct(private UserIdentifierNormalizerInterface $identifiers) {}

    public function __invoke(User $user, string $email): void
    {
        $user->setEmail($this->identifiers->normalize($email) ?? throw new \InvalidArgumentException('Unusable e-mail.'));
    }
}
```

Migration of an existing table (detection queries, fix, ALTER): [UPGRADING](UPGRADING.md#moving-the-identifier-column-to-a-binary-collation).
Options: [CONFIGURATION](CONFIGURATION.md#identifier-normaliser-identifier_normalizer).

## Embedded login/register (dropdown)

Embed login and/or registration in any Twig layout (navbar, header, etc.) without duplicating forms.

### Enable

```yaml
# config/packages/nowo_auth_kit.yaml
nowo_auth_kit:
    embed:
        mode: dropdown          # disabled | dropdown
        show_login: true
        show_register: true
        template: '@NowoAuthKitBundle/embed/dropdown.html.twig'
        login_panel: '@NowoAuthKitBundle/embed/_login_panel.html.twig'
        register_panel: '@NowoAuthKitBundle/embed/_register_panel.html.twig'
        authenticated: '@NowoAuthKitBundle/embed/_authenticated.html.twig'
```

When `mode` is `disabled`, `auth_kit_dropdown()` returns an empty string.

### Render in Twig

```twig
{{ auth_kit_dropdown() }}
{# optional: a form theme of your own instead of nowo_auth_kit_form_themes #}
{{ auth_kit_dropdown({form_theme: 'form/auth_kit_theme.html.twig'}) }}
```

The widget is a native `<details>` disclosure painted with UiKit theme slots (`btn_secondary` toggle, `tabs` /
`tab` / `tab_active`, `flash_error`, `btn_primary`) and `nowo-auth-kit.css` (`nowo-auth-kit-embed*`); no Bootstrap
dropdown JavaScript. Load on the host pages that show it: `nowo-ui.css`, `{{ asset('css/nowo-auth-kit.css',
'nowo_auth_kit') }}` (plus the PasswordToggle stylesheet when installed) and the UiKit scripts partial (`{{ include(nowo_ui_partial('scripts')) }}`, tab switching between
login and register).

Forms POST to the same routes as full-page login/register (`form_login` on the firewall). After a failed login, Symfony redirects to the login page by default.

### Authenticated state

When a user is logged in, the bundle renders the `authenticated` template (default: user identifier + logout link). Override `nowo_auth_kit.embed.authenticated` for a custom menu.

### Demo reference

`demo/symfony8` enables `embed.mode: dropdown` and shows the component in `templates/base.html.twig` on the public welcome page (`/{locale}`).

## Locale in URL paths

```yaml
nowo_auth_kit:
    locale:
        in_path: always          # never | always | both
        default: en
        enabled: [en, es]
        unlocalized: redirect    # when in_path: both
```

| Mode | Example URLs |
|------|----------------|
| `always` | `/en/login`, `/es/register` |
| `both` | `/en/login` **and** `/login` (`nowo_auth_kit_login_unlocalized`; suffix configurable with `locale.unlocalized_route_suffix`, 1.30+) |
| `never` | `/login` only |

Symfony `form_login` should keep using the **canonical** route names (`nowo_auth_kit_login`, …). With `both` + `redirect`, bare URLs 302 to the localized path. With `both` + `serve`, bare URLs render using `locale.default`.

### Twig links

Use the helper so links keep the current locale when prefixes are enabled:

```twig
<a href="{{ path('nowo_auth_kit_login', auth_kit_route_params()) }}">Sign in</a>
<a href="{{ path('nowo_auth_kit_register', auth_kit_route_params({foo: 'bar'})) }}">Register</a>
```

When `locale.in_path` is `never`, `auth_kit_route_params()` returns an empty array (backward compatible).

### access_control

Run `php bin/console nowo:auth-kit:configure-security` after changing `locale.in_path`. For `both`, it adds localized **and** bare patterns (e.g. `^/(en|es)/login` and `^/login`).

## Registration link on login page

The login template receives `registration_allowed` from `RegistrationGate` (same logic as the register route and embed UI). Hide the link when it is false:

```twig
{% if registration_allowed|default(false) %}
    <a href="{{ path(register_route, auth_kit_route_params()) }}">{{ 'login.register_link'|trans({}, 'NowoAuthKitBundle') }}</a>
{% endif %}
```

With `registration_mode: first_user_only`, the link appears only while the user table is empty. With `disabled`, it stays hidden. Custom template overrides must include this check if they render their own footer links.

If your application conditionally enables outbound email, also gate password-reset and magic-login links with `nowo_auth_kit_outbound_mail_ready()` to match the default template behavior.

## Account switcher avatars (1.35)

With `multi_account.enabled`, the switcher (`@NowoAuthKitBundle/accounts/_switcher.html.twig`) shows the avatar your
`AccountPresentationProviderInterface` returns, through UiKit's avatar partial:

```php
use Nowo\AuthKitBundle\MultiAccount\AccountPresentation;
use Nowo\AuthKitBundle\MultiAccount\AccountPresentationProviderInterface;
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;

final class AppAccountPresenter implements AccountPresentationProviderInterface
{
    public function presentationFor(AuthUserRef $user): AccountPresentation
    {
        // A stable, access-checked, host-generated URL (same-origin /path or https://), never a user-entered one.
        return new AccountPresentation($this->names->displayNameOf($user->id), $user->identifier, $this->avatars->urlFor($user->id, 32));
    }
}
```

```yaml
nowo_auth_kit:
    multi_account:
        enabled: true
        presenter: App\Security\AppAccountPresenter
        # chooser: { other_account_avatars: false }   # default: only the active account shows its picture
```

The picture goes over the initials after UiKit's `AvatarUrlPolicy`; the other accounts of the browser show their
initials unless `chooser.other_account_avatars: true` (signed-in browsers only: anonymous pages never show a picture); a broken picture falls back to the initials (UiKit's
`js/nowo-ui-avatar.js`). Details: [MULTI-ACCOUNT.md](MULTI-ACCOUNT.md#avatars-135).

## GDPR erasure and export

Since **1.45** AuthKit ships plain-PHP ports for the personal data it keeps in its own tables, so a host does not have
to write SQL against `auth_kit_invitation` or `auth_kit_social_account`. With UserKit installed they also plug into
UserKit's erasure and export (see [UserKit bridge](#userkit-bridge) below). The MFA tables and the account switcher
already have their UserKit erasers and export section since 1.36/1.37 (see [MFA.md](MFA.md#personal-data-userkit) and
[MULTI-ACCOUNT.md](MULTI-ACCOUNT.md#personal-data-userkit)).

### Ports

All in `Nowo\AuthKitBundle\PersonalData`, autowirable by interface (SemVer public API, no Doctrine / Symfony / HTTP
types in the signatures):

| Interface | Default service | What it does |
| --- | --- | --- |
| `InvitationPersonalDataEraserInterface::erase(InvitationPersonalDataSubject): InvitationErasureResult` | `DoctrineInvitationPersonalData` | E-mail subject: deletes the invitations sent **to** the address. User-identifier subject: revokes the actor's open invitations (pending or expired: their links stop working), then sets the identifier to `null` in `invited_by`, `last_sent_by`, `revoked_by` and `accepted_by` of every remaining row. |
| `InvitationPersonalDataExporterInterface::export(InvitationPersonalDataSubject): array` | `DoctrineInvitationPersonalData` | `{received: [...], sent: [...]}`: `profile`, `status`, `roles`, `message`, `locale`, `created_at`, `sent_at`, `expires_at`, `send_count`, `accepted_at`, `revoked_at` (ATOM strings). `sent` entries never name the invitee (another person's address). Never the token hash, the public id or the host payload. |
| `SocialAccountPersonalDataExporterInterface::export(SocialAccountPersonalDataSubject): array` | `DoctrineSocialAccountPersonalDataExporter` | One entry per linked provider account: `provider`, `linked_at`, `provider_email`, `display_name`. Never the provider subject id, tokens or the raw provider profile. |

Subjects are value objects that reject empty values, NUL bytes and values longer than the column:

```php
use Nowo\AuthKitBundle\PersonalData\InvitationPersonalDataSubject;
use Nowo\AuthKitBundle\PersonalData\SocialAccountPersonalDataSubject;

InvitationPersonalDataSubject::fromEmail('Ana@Example.com');        // normalised like the entity: "ana@example.com"
InvitationPersonalDataSubject::fromUserIdentifier('ana@example.com'); // as given (cut to 180 like the column)
SocialAccountPersonalDataSubject::fromUserId(User::class, '42');      // owner id, at most 64 characters
SocialAccountPersonalDataSubject::fromLegacyIdentifier(User::class, 'ana@example.com'); // links stored before 1.37
```

`InvitationErasureResult` has `revoked`, `deleted`, `referencesCleared`, `toArray()` (`revoked`, `deleted`,
`references_cleared`) and `total()`.

Semantics:

- **Exact matching.** The SQL `=` only pre-filters; every row is re-checked with `===` in PHP, so on a case- or
  accent-insensitive MySQL collation `UserA` is not `usera` and `jose@` is not `josé@`. E-mails of invitations are
  stored lower-cased and trimmed (`Invitation::normalizeEmail()`), and the e-mail subject applies the same
  normalisation; identifiers are compared as stored.
- **Idempotent.** A second run returns zero counts.
- **Transactions.** DBAL statements on the connection of the entity manager that maps the entities (table prefix
  included), by primary key in batches of 500, never a flush. Inside the caller's open transaction the port joins it;
  otherwise it opens and commits its own. Managed `Invitation` entities of the current unit of work are not refreshed.
- **Event.** `InvitationPersonalDataErasedEvent` (subject + result, no entity) is dispatched after the port's own commit
  when something changed. Inside your own transaction (UserKit's erasure included) it is **not** dispatched: the
  returned result is the outcome. A revocation by the port does not dispatch `InvitationRevokedEvent`.
- **Separate connection.** When the entity manager that maps the AuthKit entities uses another connection than the
  UserKit user's, the port commits its own transaction: if a later UserKit eraser fails, the invitations stay erased
  while the rest rolls back (a partial erasure). Re-running the erasure is safe (idempotent).
- Without mapped entities or with a missing table the ports do nothing (zero counts, empty export).
- Worker mode: the services hold no per-call state.

### UserKit bridge

With UserKit installed, the entities mapped (`doctrine.register_mapping`) and `nowo_auth_kit.personal_data.enabled`
(default `true`), AuthKit registers — whatever `invitations.mode` and `social_login.mode` say:

| UserKit key | Class | Tag priority | Notes |
| --- | --- | --- | --- |
| eraser `auth_kit_invitations` | `InvitationUserKitEraser` | 200 | before host identity erasers (the host application: 80–100), while the account still has its e-mail |
| export section `invitations` | `InvitationUserKitExportProvider` | -50 | after host sections, before UserKit's built-ins |
| export section `social_accounts` | `SocialAccountUserKitExportProvider` | -50 | the links are erased by `auth_kit_social_account` (1.37) |

The eraser calls the port once per distinct subject of the user, from `InvitationPersonalDataSubjectResolverInterface`
(`nowo_auth_kit.personal_data.subject_resolver`; default `DefaultInvitationPersonalDataSubjectResolver`):

- user identifiers: `ErasureRequest::identifier()` (captured before any eraser ran) and the current one;
- e-mails: the user's value of the profile's invitation e-mail field, the `email` property, and every identifier above
  that is an e-mail address;
- plus `context['previous_email']` (as an e-mail and as an identifier) when the host passes a non-empty string.

The `social_accounts` section reads the links of the profile's user class by owner id (Doctrine id, else the
identifier) plus links stored before 1.37 under the identifier (both columns must equal it).

Export section keys are unique in UserKit: an application that already exports `invitations` or `social_accounts`
itself sets `nowo_auth_kit.personal_data.enabled: false` (the ports stay available) or removes its own provider.

## Credential health (2.16.0)

AuthKit implements `Nowo\CredentialHealthContract\CredentialHealthReporterInterface`
([nowo-tech/credential-health-contract](https://github.com/nowo-tech/credential-health-contract)): a host that collects
the services tagged `nowo.credential_health_reporter` gets one report per **enabled** social / SSO credential. On by
default (`health.enabled`, [CONFIGURATION](CONFIGURATION.md#credential-health-health)).

| Report field | AuthKit value |
|---|---|
| `kit` | `auth-kit` |
| `key` | `social.<provider>.<id>`: the provider slug (lower case; `custom` when it is longer than 23 characters or has other characters than `a-z 0-9 _ -`) and the integer row id; `social.sso.<id>` for an enterprise SSO credential (its slug is often a customer's name). Stable across a rotation of the secret |
| `provider` | `google`, `github`, `microsoft`, `gitlab`, `apple`, `linkedin`, `slack`; for a custom slug the vendor recognised from the issuer / token endpoint host (an enterprise Microsoft Entra ID credential is `microsoft`), else `oidc` or `oauth2` |
| `kind` | `client_secret` (`private_key` for Apple) |
| `tenantKey` | `null`: AuthKit credentials are instance-level (one per provider) |
| `source` | `db`; `none` (status `unknown`, no dates) when the row has no secret |
| `expiresAt` / `expirySource` | `SocialLoginCredential::getSecretExpiresAt()` and its source (`typed` from the form, `provider` when the host read it from the provider) |
| `lastSuccessAt`, `lastFailureAt`, `lastFailureCategory`, `lastFailureStatusClass`, `lastFailureCode` | the last token exchange outcomes recorded by AuthKit |
| `revokedAt` | set when Entra answered `AADSTS7000112` (application disabled); cleared by a success or a new secret |
| `status` | the contract's recommendation: revoked, else expired (date passed or the provider said so), else failing (auth / revoked / expired / quota failure), else warning (expires within 30 days or the last exchange failed for another reason), else ok (a success in the last 7 days), else unknown. Hosts may recompute it from the raw fields |
| `label` | words only, never the label an administrator typed: `Microsoft sign-in · client secret · client id …1a2b`. The last 4 characters of the client id only for consumer credentials (applications the instance registered); none for enterprise SSO credentials |
| `manageRoute` | `health.manage_route` with `{provider}` or `{id}` (`health.manage_route_parameter`; unset: `provider`, and `id` for an enterprise SSO credential) |

The reporter runs **one** query per call, makes no outbound call, keeps nothing between calls and never reads the secret
(only whether it is empty, inside the query).

### What is recorded

Both token-exchange call sites record (`OAuth2Client::exchangeCode()` for the OAuth2 providers and Microsoft,
`OidcClient` for the OpenID Connect providers), so the sign-in, the invitation acceptance and the administrator's test
sign-in all count:

| Answer of the token endpoint | Category | Code kept |
|---|---|---|
| access token issued | success | |
| Entra `AADSTS7000222` (client secret expired) | `expired` + `CredentialRevokedEvent` | `AADSTS7000222` |
| Entra `AADSTS7000112` (application disabled) | `revoked` + `CredentialRevokedEvent`, `revokedAt` | `AADSTS7000112` |
| Entra `AADSTS7000215`, `invalid_client`, `unauthorized_client` | `auth` | the code |
| `invalid_grant`, `invalid_request`, `invalid_scope` (a bad or used code, a wrong redirect URI or PKCE verifier: the caller's request, not the credential), GitHub `bad_verification_code`, Slack `invalid_code`, any other error, a 200 without a token | not recorded | |
| Entra `AADSTS700016` (application not found) | `other` | `AADSTS700016` |
| HTTP 429 | `quota` | |
| HTTP 5xx, `server_error`, `temporarily_unavailable`, no answer (DNS, TLS, timeout) | `transport` (status class `none` without an answer) | |
| Apple private key that cannot sign | `auth` | |
| another HTTP 401 | `other` | an allow-listed RFC 6749 code only |

Only the status code, the RFC 6749 `error` code and Entra's numeric `error_codes` are read; the description text is
never stored or logged. A refused endpoint address (SSRF guard) is configuration, not the credential, and is not
recorded.

Writes: an outcome change (success after a failure, failure after a success, another category, status class or code)
is written at once; the same outcome again at most once a minute per credential. AuthKit reads the row's outcome
columns first (one plain SELECT, no lock), decides, and writes only when due: a throttled exchange costs that one
read. The writes never join the host's transaction: they go through a connection of their own opened from the same
parameters (those of the primary) for that call and closed after it (only on SQLite outside a transaction each statement
auto-commits on AuthKit's connection), which commits each statement also when an init command sets `autocommit=0`. That connection is never persistent
(`persistent`, PDO `ATTR_PERSISTENT` and a mysqli `p:` host are removed) and is refused when it has the native connection or the session id of the
host's own (read on the native connections, never with a statement through the host's DBAL connection), or when the ids
cannot be compared and a transaction is open there (a driver that shares one session, as `dama/doctrine-test-bundle`): the outcome is then not
recorded, with a `notice` once per process and `debug` after it. On PostgreSQL, when several schemas have the table, it
takes the `search_path` and the role of the host's session, read there with `SHOW` on the native connection, and records
nothing when they cannot be read. Row-level security that depends on other session settings is not followed, nor is a
`USE` on MySQL / MariaDB. The report reads through the host's connection, and a connection lost there is the host's error:
do not go on with a transaction after it; an in-memory SQLite database is skipped. No row lock is held until the host commits, and each
write waits at most 2 seconds for a row lock (`lock_timeout` on PostgreSQL, `innodb_lock_wait_timeout` on MySQL /
MariaDB). An expired or revoked state stays until a success or a new secret: a later failure of another kind is not
written over it. A success clears the revocation date only when the exchange started after the revocation was
recorded. A replaced client secret clears the outcome columns on the row in the same flush. These writes are left
out of the commit count of AuthKit's own conflict answer (so a later lock conflict in the same sign-in still answers
`CONFLICT_001`); transaction-doctrine's conflict responder and the host's write units still count them, which can
only make them answer `CONFLICT_002` (no retry). A failure to record is logged (`security` channel,
exception class only) and never breaks the sign-in.

### CredentialRevokedEvent

Dispatched through the PSR-14 dispatcher (when one is available) **once per transition**, after AuthKit's own write:
only the request whose conditional UPDATE moved the row into the expired / revoked state dispatches. It re-arms when a
success is recorded or the client secret is replaced. Kit `auth-kit`, the report's key and provider, tenant key `null`,
category `expired` or `revoked`, the code. Hosts claim on `dedupeKey()`. A listener that throws is logged (exception
class only); the recorded outcome stands.

### Expiry date in the host's admin form

AuthKit ships no credential admin page. Add the field to yours, next to the client secret; it adds no access rule (the
page keeps its own authorization and CSRF token):

```php
use Nowo\AuthKitBundle\Form\SocialCredentialSecretExpiryType;

$builder->add('secret_expires_at', SocialCredentialSecretExpiryType::class, [
    'data' => $credential->getSecretExpiresAt(),
]);
// on a valid submit
$credential->setSecretExpiresAt($form->get('secret_expires_at')->getData()); // typed by a person
```

Mapped to the entity (`data_class: SocialLoginCredential`) the field name `secretExpiresAt` reads and writes the date
directly. A date read from the provider (Graph `passwordCredentials[].endDateTime`) is stored with
`setSecretExpiresAt($date, ExpirySource::Provider)`. Dates before 2000-01-01 or more than 10 years ahead are refused
by the field and by the setter (fixed message, no value echoed).

Nothing in the reports, the events or the logs is a secret, a fragment of one, a URL, an e-mail address or a provider
message.

## Using it from a DDD / hexagonal application

AuthKit is an outer-ring package: Symfony controllers, forms and Twig (presentation) plus adapters for your security
user (infrastructure). It also owns a few auth-only tables (`auth_kit_*`: invitations, MFA, QR login, social accounts,
account vault). Those tables reference your user only by class + id or identifier strings — there are no Doctrine
relations to your entities, no `resolve_target_entities`, no base class or trait to extend. Turn the mapping off or on
per need with `nowo_auth_kit.doctrine.register_mapping` (`true`, `false`, `auto`) and prefix the tables with
`doctrine.table_prefix`.

Both kinds of host are supported (REQ-ARCH-001). The standard path is the zero-config default; every DDD option below is
opt-in.

### Standard Symfony host

Nothing to configure: attribute mapping of the AuthKit tables on your default entity manager, a Doctrine user entity
(`user_class`) written by the Doctrine user adapters, the reset credential on the user. AuthKit writes its own rows
through its private entity manager (2.0: always), so it never flushes your pending changes.

### DDD / hexagonal host (1.46 opt-ins)

```yaml
nowo_auth_kit:
    doctrine:
        mapping_type: xml              # optional: XML mapping of the AuthKit tables
    password_reset:
        storage: table                 # reset credential in auth_kit_password_reset, never on your user
```

and implement the framework-free ports (no Symfony type in their signatures; users are `ValueObject\AuthUserRef`,
requests `ValueObject\AuthRequestContext`, invitations `InvitationSnapshot`):

| Port (implement) | Replaces (1.x, removed in 2.0) | Wiring |
|---|---|---|
| `User\UserDirectoryInterface` | `User\UserLookupInterface` | alias the interface |
| `User\UserCreatorInterface` | `User\UserFactoryInterface` | alias |
| `User\UserStoreInterface` | `User\UserWriterInterface` | alias |
| `QrLogin\QrLoginStepUpPolicyInterface` | `QrLogin\QrLoginStepUpInterface` | alias |
| `Mfa\MfaRequirementPolicyInterface` | `Mfa\MfaPolicyInterface` | `mfa.policy` |
| `MultiAccount\EnrolmentPolicyInterface` | `MultiAccount\EnrolmentGateInterface` | `multi_account.enrolment_gate` |
| `MultiAccount\AccountPresentationProviderInterface` | `MultiAccount\AccountPresenterInterface` | `multi_account.presenter` |
| `Invitation\Security\InvitationsAccessPolicyInterface` | `Invitation\Security\InvitationsAccessCheckerInterface` | `invitations.security.access_checker` |
| `Invitation\Security\InvitationActionPolicyInterface` | `Invitation\Security\InvitationActionAuthorizerInterface` | autoconfigured tag |
| `Invitation\InvitationGrantHandlerInterface` | `Invitation\InvitationGrantInterface` | autoconfigured tag |
| `SocialLogin\SocialCallbackStepInterface` | `SocialLogin\SocialCallbackHandlerInterface` | autoconfigured tag |

AuthKit asks each port through an internal gate; the built-in defaults implement the ports too. The user ports (and `SocialCallbackResult::signIn()`) need the `AuthUserRef` to carry
the security user object your user provider returns (`AuthUserRef::of()`): AuthKit signs that object in and hashes its
password, so your domain aggregate stays behind your adapter. `AuthUserRef::$roles` has no role hierarchy applied. The build fails when a port service implements neither
interface. The suite boots such a host end to end: `tests/Integration/Ddd/DddHostKernelTest.php`.

### Keep the domain free of the bundle

- Point `profiles.<name>.user_class` at your **security user** (the class your user provider returns, implementing
  `UserInterface` and `PasswordAuthenticatedUserInterface`), not at a domain aggregate. Login goes through your
  firewall and user provider.
- **User ports (1.41; 1.46 framework-free).** AuthKit creates, stores and finds users only through three interfaces
  (namespace `Nowo\AuthKitBundle\User`). The defaults reproduce the earlier behaviour (Doctrine entity, no-argument constructor,
  PropertyAccessor writes); alias them to your own adapters when the security user is not a Doctrine entity or your
  domain owns persistence:

  | Port | Used by | Default |
  |---|---|---|
  | `UserCreatorInterface::create(ProfileSettings, NewUser)` | registration, invited registration, social sign-up, `nowo:auth-kit:create-admin` | `PropertyAccessUserFactory` |
  | `UserStoreInterface` (`add`, `remove`, `changePassword`, `save`) | the same flows, password reset completion, social `link_existing_account: reset_password` | `Doctrine\DoctrineUserWriter` |
  | `UserDirectoryInterface` (`findByIdentifier`, `findById`, `countUsers`, `hasCaseVariant`) | password reset, magic login, QR completion, MFA admin, social sign-in, registration gate, `first_user_only`, create-admin | `Doctrine\DoctrineUserLookup` |

  `NewUser` is a plain DTO: the source (`UserCreationSource`: `form`, `invitation`, `social`, `admin`), the roles, the
  submitted registration form (`formData`, keyed by `registration_fields[].name`, values still plain), or the
  identifier / plain password / display name. A writer signals a taken unique value with `DuplicateUserException`.
  `findByIdentifier()` must keep the exact stored-identifier rule (NFC + lower-case, no collation look-alike; see
  `Security\UserIdentifierMatcher`) and return null when several users match. Social linking and QR completion re-check
  it anyway. `changePassword()` may defer storing to `save()`, which AuthKit always calls afterwards. With a writer other
  than the Doctrine default, AuthKit dispatches `CredentialsChangedEvent` itself for the passwords it changes. If an
  invitation acceptance or a social sign-in fails after `add()`, AuthKit calls `remove()` on that writer.
  `NewUser` holds plain passwords: never log or serialise it.

  ```yaml
  # config/services.yaml
  Nowo\AuthKitBundle\User\UserCreatorInterface: '@App\Infrastructure\AuthKit\AuthKitUsers'
  Nowo\AuthKitBundle\User\UserStoreInterface: '@App\Infrastructure\AuthKit\AuthKitUsers'
  Nowo\AuthKitBundle\User\UserDirectoryInterface: '@App\Infrastructure\AuthKit\AuthKitUsers'
  ```

- **1.46:** every event also exposes bundle value objects only: `userRef()` / `actorRef()` / `fromRef()` / `toRef()`
  (`AuthUserRef`), `requestContext()` (`AuthRequestContext`), `challengeId()` / `challengeRef()` on the QR events. The
  Symfony-typed members are no longer public since 2.0; see [UPGRADING](UPGRADING.md#event-and-result-members). Put
  scalars, not the VOs, in a Messenger message.
- React to AuthKit in your application layer through events and translate them into your own domain events:
  - `User\Event\UserRegisteredEvent` (1.41): profile, user class, `userId` (`(string) getId()`), identifier, source,
    roles — scalars only. Dispatched once the account is stored: after the flush of the registration page and of
    admin creation, after the commit of an invitation acceptance or of `SocialAccountLinker::linkAndSignIn()`. Not
    dispatched for a rolled-back account. `UserRegistrar::registerInvited()` called directly does not dispatch it.
  - `PasswordReset\PasswordResetCompletedEvent` (1.41): profile, user class, `userId`, identifier, after the new hash
    is stored.
  - `AdminUserCreatedEvent`, `PasswordResetRequestedEvent`, `MagicLoginRequestedEvent`, `AdminMagicLinkIssuedEvent`,
    `Invitation\Event\*` (payload `InvitationSnapshot`, a DTO), `Mfa\Event\*`, `MultiAccount\Event\*`,
    `QrLogin\Event\*`.
- **Credentials changed outside Doctrine (1.41).** Reset credentials and MFA trusted devices are invalidated by Doctrine
  `onFlush` listeners when the identifier or the password property (`password_reset.password_field` and
  `mfa.trusted_devices.password_field`, default `password`) of a user entity changes. When your domain changes the
  password elsewhere (not through AuthKit's writer calls, which already dispatch it), dispatch
  `User\Event\CredentialsChangedEvent($user)` after your commit: AuthKit forgets the MFA
  trusted devices and clears the pending reset credential through `PasswordResetTokenManagerInterface`.
- Plug your own rules and delivery in through the ports:
  `PasswordResetNotifierInterface`, `MagicLoginNotifierInterface`, `NewDeviceLoginNotifierInterface`,
  `InvitationMailerInterface` (aliases); `InvitationGrantHandlerInterface`, `InvitationActionPolicyInterface`,
  `SocialCallbackStepInterface` (autoconfigured tags); `InvitationsAccessPolicyInterface`,
  `MfaRequirementPolicyInterface`, `AccountPresentationProviderInterface`, `EnrolmentPolicyInterface`,
  `FeatureAvailabilityCheckerInterface`,
  `OutboundMailReadyCheckerInterface`, `RecipientLocaleResolverInterface` (service ids in config).
  `PasswordResetTokenManagerInterface` can be re-aliased to keep reset credentials out of the user entity.

### Example: a user adapter over your domain

```php
namespace App\Infrastructure\AuthKit;

use App\Domain\User\User;                 // your aggregate (named constructor, no setters)
use App\Domain\User\UserRepository;       // your port
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\User\{DuplicateUserException, NewUser, UserCreatorInterface, UserDirectoryInterface, UserStoreInterface};
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class AuthKitUsers implements UserCreatorInterface, UserStoreInterface, UserDirectoryInterface
{
    public function __construct(private UserRepository $users, private UserPasswordHasherInterface $hasher) {}

    public function create(ProfileSettings $profile, NewUser $newUser): AuthUserRef
    {
        $email = $newUser->identifier ?? $newUser->formData['email'];
        $user  = SecurityUser::pending($email, $newUser->roles);             // your security-user adapter
        $user->hash($this->hasher->hashPassword($user, $newUser->plainPassword ?? $newUser->formData['password']));

        // The reference carries your security user object: AuthKit signs it in.
        return AuthUserRef::of($user, SecurityUser::class, null, $email, $newUser->roles);
    }

    public function add(ProfileSettings $profile, AuthUserRef $user): void
    {
        if ($this->users->emailTaken($user->identifier)) {
            throw new DuplicateUserException('E-mail taken.');
        }
        $security = $user->user();                                         // the object create() returned
        $this->users->add(User::register($this->users->nextId(), $user->identifier, $security->getPassword(), $user->roles));
    }

    // remove(), changePassword(), save(), findByIdentifier(), findById(), countUsers(), hasCaseVariant() …
}
```

### Example: invitation grant as an adapter

```php
namespace App\Infrastructure\AuthKit;

use App\Application\Membership\AddMemberToTeam;   // your use case
use Nowo\AuthKitBundle\Invitation\InvitationGrantHandlerInterface;
use Nowo\AuthKitBundle\Invitation\InvitationSnapshot;
use Nowo\AuthKitBundle\ValueObject\AuthUserRef;

final readonly class TeamInvitationGrant implements InvitationGrantHandlerInterface
{
    public function __construct(private AddMemberToTeam $addMember) {}

    public function grantTo(InvitationSnapshot $invitation, AuthUserRef $user): void
    {
        // Translate the bundle DTO into your command; the domain never sees AuthKit types.
        ($this->addMember)($user->identifier, $invitation->payload['team'] ?? null);
    }
}
```

The class is autoconfigured with the `nowo_auth_kit.invitation_grant` tag.

### Known limitations

- By default password-reset credentials are stored on the user (`password_reset.token_field`, `token_expires_field`)
  and found with a DQL query on that column. Since 1.46 `password_reset.storage: table` keeps them in the bundle's
  `auth_kit_password_reset` table instead (no column on your user, no write to it, non-Doctrine users found again
  through the user directory port); see [PASSWORD-RESET](PASSWORD-RESET.md).
- Since 2.0 AuthKit writes its own rows through its private entity manager only: a change of yours that relied on an
  AuthKit write to be flushed is no longer stored (see [UPGRADING](UPGRADING.md#private-manager-only)). The account
  writes (your user entities) still go through your manager, and the Doctrine user store flushes it.
- The invitation acceptance and `SocialAccountLinker::linkAndSignIn()` open their transaction on the bundle's entity
  manager connection. A host writer on another connection is not rolled back with them. AuthKit compensates with
  `remove()`, but between `add()` and that removal the account exists (and stays if `remove()` fails, which is logged).
- `first_user_only` with a host store relies on `countUsers()` seeing the writer's `add()` (read-your-writes);
  otherwise the recount after the insert cannot detect two concurrent first registrations.
- `UserRegisteredEvent` / `PasswordResetCompletedEvent` follow the bundle's flush; if you call `UserRegistrar` or
  `PasswordResetCompleter` inside your own transaction, they fire before your commit.
- The concrete services you may call (`InvitationManager`, `MfaManager`, `AdminMagicLinkIssuer`, `UserRegistrar`,
  `AccountVault`) still take Symfony users / requests: call them from an adapter, or use the ports and events.

## High load

1.50.0 (host application spec 239): AuthKit is built for 1,000 concurrent users / 300 requests per second on long-running workers
(FrankenPHP worker mode with the kernel reset off, RoadRunner, Messenger consumers). The write paths, their
concurrency controls, the conflict codes and the residual risks are in [CONCURRENCY](CONCURRENCY.md) (REQ-RUNTIME-003).

- **One unit of work per write.** Every AuthKit write runs in one transaction on AuthKit's own runner
  (`nowo_auth_kit.transaction_runner`, `Transaction\AuthKitTransactionRunner`): registration, invitation acceptance,
  social sign-in, administrator creation, password reset, QR login, MFA, invitations, the reset table. Events follow
  the commit. After a failure no transaction is left open (the connection is closed only when the rollback fails, as
  after a MySQL deadlock inside a nested flush, where the savepoint is gone), only the rows the failed unit touched are
  detached, and a transient failure surfaces as `Nowo\TransactionContract\TransientStorageFailure`. Your own pending
  changes in a manager AuthKit does not flush (yours, with the private manager or your own user ports) stay pending
  after a failed unit, except: a change an account write of the unit flushed (the Doctrine user writer flushes your
  manager, as in 1.49) is rolled back and its row detached; a lazy reference (proxy) of yours that the failed unit only
  loaded is detached; and a row of yours that points (to-one) at a detached row is detached too (cascade), losing its
  pending changes. Flush before calling AuthKit, or keep no pending changes on entities related to the account. The
  last two cases are known limits, fixed in 1.50.x (audit QGD-L1).
- **Your entity manager is yours.** AuthKit never runs its writes on a runner you bind to `TransactionRunnerInterface`
  (DoctrineDeadlockRetryBundle's adapter, your own). It never resets or clears your manager: a manager a failed AuthKit
  flush closed stays closed for the rest of the request (your next flush fails loudly) and is replaced at the next
  request, message or command boundary. AuthKit's rows never touch your manager (REQ-ARCH-001 rule 6; 2.0: always);
  the Doctrine user writer still stores accounts through it, as before.
- **No retries inside AuthKit.** Since 1.53.0 lock conflicts (deadlock, lock wait, serialization failure, an account
  lock not obtained) answer `409 Conflict` on AuthKit's pages (`conflict_response.status: 503` keeps the 1.50–1.52
  answer), with `CONFLICT_001` and `Retry-After` when nothing was committed, `CONFLICT_002` without it when part of the
  request was (`{ok: false, error: "unavailable", code: "CONFLICT_00x"}` for JSON clients; see
  [CONCURRENCY](CONCURRENCY.md)). This covers the registration page, the invitation acceptance, the social login
  callback, the QR login completion and every other AuthKit route. Unique-key violations are not mapped (AuthKit
  catches its "only one" races where they happen). Linking the provider of an accepted invitation stays best effort (the invitation is
  already used: the account signs in and may link the provider later). Your own controllers that call AuthKit services
  map failures themselves (or enable DoctrineDeadlockRetryBundle's `http_mapping`).
- **One account per identifier.** Every account creation runs under a named lock of its identifier (folded: NFC, lower
  case), taken before any row lock; the identifier checks (normaliser, case-variant guards) and a final "already taken"
  check run under it. Two concurrent registrations, invitation acceptances, social sign-ups or administrator creations of
  one identifier run one after the other, and the second is refused before its insert. An invitation is accepted once:
  its claim is one conditional `UPDATE` inside the acceptance's unit of work. With `registration_mode: first_user_only`
  the registration page and a social sign-up about to create the first account take the lock of the whole user class,
  so only one first account is created.
- **Database topology.** The account locks are session locks (`GET_LOCK()`, `pg_try_advisory_lock()`), taken before the
  unit's transaction and released after it. A release that fails closes the connection, which drops the lock (a worker
  never carries it into its next request). Known limitation (fix in 1.50.x, audit QGD-L2): inside a transaction you
  opened, that close also ends your transaction (rolled back by the server) while the AuthKit call returns normally;
  your `commit()` then fails with "no active transaction". It needs a release statement that fails on a live session,
  so it is very rare. Behind PgBouncer, AuthKit's connection must use session pooling or a direct
  connection: transaction and statement pooling are not supported. ProxySQL disables multiplexing for a session after
  `GET_LOCK()`, which keeps the lock and its release on one backend connection. On Galera / Percona XtraDB Cluster
  `GET_LOCK()` is local to a node (and may be refused under `pxc_strict_mode=ENFORCING`): send AuthKit's writes to a single
  writer node.
- **Races without failures.** A first MFA enrolment that meets the row another request wrote at the same moment inserts
  in a savepoint and reads that row with a lock; a QR login code taken meanwhile is drawn again. The entity manager is
  never closed by a unique key.
- **One lock order.** Account creation: the social identity's lock, then the user class lock (`first_user_only`), then
  the account's lock, then the invitation row, then the account row. Second factor: the credential row first (`FOR UPDATE`), then its recovery codes, then its trusted
  devices; an enrolment and a disabling of one factor never interleave.
- **Bounded reads.** Invitation lists and purges are paged (100 / 500 rows per statement), look-alike candidate scans
  are capped, the open invitations scanned for `merge_key` are capped (500), MFA reads one owner's rows.
- **Workers.** AuthKit replaces its own closed managers and drops its private manager at every boundary. For connections
  and managers left by other code, enable DoctrineDeadlockRetryBundle's `worker_guard` (HTTP and Messenger), or
  DoctrineBundle's `doctrine_ping_connection` / `doctrine_clear_entity_manager` Messenger middlewares.
- **Doctrine DBAL 3**: set `doctrine.dbal.use_savepoints: true` (DBAL 4 always nests with savepoints).
- **DDD hosts** use `TransactionRunnerInterface` in their own application services with the runner of their choice;
  AuthKit's ports stay framework-free and AuthKit keeps its own runner.

