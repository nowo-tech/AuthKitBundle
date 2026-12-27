# Auth Kit Bundle

[![CI](https://github.com/nowo-tech/AuthKitBundle/actions/workflows/ci.yml/badge.svg)](https://github.com/nowo-tech/AuthKitBundle/actions/workflows/ci.yml) [![Packagist Version](https://img.shields.io/packagist/v/nowo-tech/auth-kit-bundle.svg?style=flat)](https://packagist.org/packages/nowo-tech/auth-kit-bundle) [![Packagist Downloads](https://img.shields.io/packagist/dt/nowo-tech/auth-kit-bundle.svg)](https://packagist.org/packages/nowo-tech/auth-kit-bundle) [![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE) [![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php)](https://php.net) [![Symfony](https://img.shields.io/badge/Symfony-7.4%20%7C%208.0%20%7C%208.1%2B-000000?logo=symfony)](https://symfony.com) [![GitHub stars](https://img.shields.io/github/stars/nowo-tech/AuthKitBundle.svg?style=social&label=Star)](https://github.com/nowo-tech/AuthKitBundle) [![Coverage](https://img.shields.io/badge/Coverage-100%25-brightgreen)](#tests-and-coverage)

> ⭐ **Found this useful?** Install from [Packagist](https://packagist.org/packages/nowo-tech/auth-kit-bundle) and give the repo a star on GitHub.

Symfony bundle for **configurable login, registration, and password reset**: overridable Twig templates, registration modes (`disabled`, `first_user_only`, `always`), optional embeddable auth dropdown, locale-prefixed routes, assignable registration role, configurable user entity and form fields, built-in routes, and translations (`de`, `en`, `es`, `fr`, `it`, `nl`, `pt`).
Works alongside Symfony Security — `security.yaml` remains required and is documented in [INSTALLATION.md](docs/INSTALLATION.md) with optional CLI helper `nowo:auth-kit:configure-security`.

![FrankenPHP Friendly Worker Mode](docs/images/frankenphp-friendly.png)

This bundle is **FrankenPHP worker mode friendly** (including when the kernel is **not** reset between requests — see [FRANKENPHP-WORKER-AUDIT.md](docs/FRANKENPHP-WORKER-AUDIT.md)).

<table>
  <tr>
    <td align="center" width="33%">
      <img src="docs/images/demo/login.webp" alt="AuthKit sign-in page in the demo: UiKit auth panel on the host guest layout (demo masthead with locale switcher), email and password with visibility toggle, Sign in button, footer links to magic link, QR phone sign-in and password reset, Symfony profiler toolbar" />
      <br /><sub>Sign in — UiKit auth scaffold on the host's guest layout</sub>
    </td>
    <td align="center" width="33%">
      <img src="docs/images/demo/invitations-list.webp" alt="AuthKit invitation administration in the demo: Invitations list page on the host admin layout with Invite button, e-mail search and status filter, rows with e-mail, Pending badge, inviter, sent and expiry dates, Resend and Revoke actions, Symfony profiler toolbar" />
      <br /><sub>Invitations — administration list (opt-in, 1.32)</sub>
    </td>
    <td align="center" width="33%">
      <img src="docs/images/demo/invitation-accept.webp" alt="AuthKit accept-invitation page: registration form with the inviter's message, the invited e-mail pre-filled and read-only, password and confirmation, Register button, Symfony profiler toolbar" />
      <br /><sub>Accept an invitation — registration form, e-mail locked</sub>
    </td>
  </tr>
</table>

## Features

- Login page compatible with Symfony `form_login`
- Registration with Doctrine persistence and password hashing
- **Password reset** (link, code, or both) with pluggable notifier
- **Magic login** (passwordless email link via Symfony `login_link`; optional CSRF confirm interstitial)
- **Social login** (OAuth; see [SOCIAL-LOGIN.md](docs/SOCIAL-LOGIN.md)) with the provider's official brand mark on every button out of the box (1.48; see [BRAND-MARKS.md](docs/BRAND-MARKS.md))
- **OpenID Connect providers** (2.3): any issuer with discovery (Okta, Keycloak, Auth0, Entra tenant), GitLab (incl. self-hosted), Sign in with Apple, LinkedIn and Slack, with full ID token verification and an SSRF-guarded fetcher (see [OIDC-PROVIDERS.md](docs/OIDC-PROVIDERS.md))
- **Enterprise SSO (OIDC)** via social credentials + `enterpriseSso` flag (see [SSO.md](docs/SSO.md))
- **Credential health** (2.16.0, [nowo-tech/credential-health-contract](https://github.com/nowo-tech/credential-health-contract)): social / SSO client secret expiry dates, last token exchange success / failure per credential and `CredentialRevokedEvent` when Microsoft Entra ID says a secret expired; one tagged reporter for the host (see [USAGE.md](docs/USAGE.md#credential-health-2160))
- **SAML 2.0 Service Provider sign-in** (opt-in, 2.10.0): SP-initiated, signed AuthnRequests, strict signature / InResponseTo / audience / time checks, provider rows per tenant with IdP certificate rollover and encrypted SP key rotation, the same linking, JIT and MFA rules as enterprise OIDC (see [SAML.md](docs/SAML.md))
- **QR phone login** (opt-in; see [QR-LOGIN.md](docs/QR-LOGIN.md))
- **Phone verification by SMS code** and an **SMS step-up** for QR approvals (2.12, opt-in; see [QR-LOGIN.md](docs/QR-LOGIN.md#phone-verification-and-sms-step-up-2120))
- **Invitations** (opt-in, 1.32): invite by e-mail instead of open registration (`registration_mode: invite_only`), hashed single-use expiring links, administration pages (list, invite, resend, revoke) on the UiKit scaffolds, acceptance on the registration form, Symfony Mailer delivery, audit events, grant SPI and purge command (see [INVITATIONS.md](docs/INVITATIONS.md))
- **Two-factor authentication** (opt-in, 1.34): TOTP authenticator apps with a server-rendered QR code, single-use recovery codes, a firewall-level two-step token after every first factor, remember-me only after the second step, trusted devices, required roles with a grace period, admin reset, UserKit session integration (see [MFA.md](docs/MFA.md))
- **Passkeys / WebAuthn** (opt-in, 2.4.0): passwordless sign-in with conditional UI (the browser offers the site's passkeys, or a phone through its QR code), a passkey as the second factor next to TOTP, an account page to add, rename and remove them (since 2.14.0 Rename can be a dialog loaded on demand), single-use session-bound challenges, user verification required; since 2.6.0 the RP id and origins can come from the host at runtime (`WebAuthnRelyingPartyProviderInterface`, validated, fail closed) (see [WEBAUTHN.md](docs/WEBAUTHN.md))
- **Several accounts at once** (opt-in, 1.34): Google-style account switcher, each account in its own session through its own sign-in and MFA, switch without a password, sign out one or all, UserKit revocation and personal-data erasure; schedule `nowo:auth-kit:accounts:purge` (nightly) to drop expired entries (see [MULTI-ACCOUNT.md](docs/MULTI-ACCOUNT.md))
- **Post-login target guard and expired-session 401** (opt-in, 1.44): a sign-in never lands on an API, JSON, asset or foreign URL saved by a background call, and background calls of an expired session get a JSON 401 instead of a login redirect (see [LOGIN-TARGET.md](docs/LOGIN-TARGET.md))
- **WebAuthn / passkeys** — design locked for a later release (see [WEBAUTHN.md](docs/WEBAUTHN.md), [ROADMAP.md](docs/ROADMAP.md))
- **Embedded auth dropdown** (`auth_kit_dropdown()`) for navbars and layouts
- **Locale in URL paths** (`/en/login`, `/es/register`, …)
- **Remember me** (optional persistent login cookie)
- **Password strength** (optional integration with `nowo-tech/password-strength-bundle`)
- **Slide to confirm** (optional integration with `nowo-tech/slide-to-confirm-bundle` for registration consent and QR approve)
- **Device intelligence** (optional integration with `nowo-tech/device-intelligence-bundle`, PHP 8.3+: collect on auth pages, new-device notify, device-keyed rate limits, QR trusted-device step-up; Device ID is not a credential)
- **OTP input** (optional integration with `nowo-tech/otp-input-bundle` for a multi-box password-reset code field; UX only)
- Registration modes: disabled, first user only, always open
- **Admin CLI** — `nowo:auth-kit:create-admin` (hidden password prompt, min length + password-strength policy, `AdminUserCreatedEvent` hook)
- **Recipient-locale notifications** — reset / magic-login / new-device links and notifier translator in the account's preferred locale (`PreferredLocaleAwareInterface`)
- **Translated flash messages** — AuthKit flashes are stored as text (any host flash template works) plus a `flash_trans` Twig filter with a configurable domain chain
- **Named profiles** — separate auth config per user entity (`User`, `Admin`, …) with O(1) class resolution
- Configurable `user_class`, identifier field, login/register fields, role, routes, templates
- **Legacy-host opt-ins** (1.30+): bare route name suffix (`.default`), POST + CSRF logout, reset check-email page and token in session, throttled reset signal from a custom token manager, unmapped `auth_kit_*` entities and no routes for disabled features ([CONFIGURATION.md](docs/CONFIGURATION.md), [PASSWORD-RESET.md](docs/PASSWORD-RESET.md))
- **UiKit page contract** (REQ-UI-003): every auth page is the UiKit auth scaffold on your guest layout — theme it once in `nowo_ui_kit`, no page overrides ([TEMPLATES.md](docs/TEMPLATES.md))
- Per-page template overrides via `web_ui.templates.<page>` (thin `{% extends '@!NowoAuthKit/…' %}` + data block)
- Translation domain `NowoAuthKitBundle` with app overrides (`de`, `en`, `es`, `fr`, `it`, `nl`, `pt`)

## Installation

```bash
composer require nowo-tech/auth-kit-bundle
```

```yaml
# config/packages/nowo_auth_kit.yaml
nowo_auth_kit:
    default_profile: default
    profiles:
        default:
            user_class: App\Entity\User
            user_identifier_field: email
            registration_mode: first_user_only
            registration_role: ROLE_USER
```

The legacy flat layout (`user_class` at root) remains supported. See [Configuration](docs/CONFIGURATION.md).

```bash
php bin/console nowo:auth-kit:configure-security
```

## Demo

```bash
make -C demo up-symfony8   # Symfony 8.1 — http://localhost:8010
```

Register the first user, then try password login, **password reset**, **magic login**, **QR phone sign-in** and **dual locale URLs** (`/en/login` and bare `/login` → redirect). The demo host renders the auth pages through its UiKit guest layout (`templates/layouts/guest.html.twig`, UiKit default theme), with the masthead `auth_kit_dropdown()`, a session **delivery inbox** (no mailer) and FrankenPHP (Docker); it has no AuthKit template overrides. Screenshots: see the top of this README (`make -C demo/symfony8 demo-screenshots`).

See [demo/README.md](demo/README.md) for template override paths and [docs/DEMO-FRANKENPHP.md](docs/DEMO-FRANKENPHP.md) for FrankenPHP setup (including **worker mode** for production).

## Development

```bash
make up
make test
make release-check
make test-with-db   # database suites on real PostgreSQL / MySQL / MariaDB (REQ-TEST-005)
```

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Usage](docs/USAGE.md)
- [Contributing](docs/CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Changelog](docs/CHANGELOG.md)
- [Upgrading](docs/UPGRADING.md)
- [Release](docs/RELEASE.md)
- [Security](docs/SECURITY.md)
- [Engram](docs/ENGRAM.md)
- [Spec-driven development](docs/SPEC-DRIVEN-DEVELOPMENT.md)
- [GitHub Spec Kit](docs/SPEC-KIT.md)
- [Roadmap](docs/ROADMAP.md)

### Additional documentation

- [Concurrency (REQ-RUNTIME-003)](docs/CONCURRENCY.md)
- [Runtime settings from .env or the database (REQ-RUNTIME-004)](docs/CONFIGURATION.md#runtime-settings-runtime_settings)
- [PSR evaluation (REQ-CS-007)](docs/PSR.md)
- [Templates (UiKit page contract)](docs/TEMPLATES.md)
- [GitHub Actions CI requirements](docs/GITHUB_CI.md)
- [Password reset](docs/PASSWORD-RESET.md)
- [Magic login](docs/MAGIC-LOGIN.md)
- [Social login](docs/SOCIAL-LOGIN.md)
- [OpenID Connect providers](docs/OIDC-PROVIDERS.md)
- [QR phone login](docs/QR-LOGIN.md) — opt-in (`mode: disabled` by default; shipped since v1.12)
- [Invitations](docs/INVITATIONS.md) — opt-in (`invitations.mode: disabled` by default; since v1.32)
- [Two-factor authentication](docs/MFA.md) — opt-in (`mfa.enabled: false` by default; since v1.34)
- [SAML 2.0 sign-in](docs/SAML.md) — opt-in (`saml.mode: disabled` by default; since v2.10)
- [Passkeys / WebAuthn](docs/WEBAUTHN.md) — opt-in (`webauthn.mode: disabled` by default; since v2.4)
- [Several accounts at once](docs/MULTI-ACCOUNT.md) — opt-in (`multi_account.enabled: false` by default; since v1.34)
- [Post-login target guard and expired-session 401](docs/LOGIN-TARGET.md) — opt-in (`login_target.enabled` / `session_expired.enabled: false` by default; since v1.44)
- [Standard Symfony and DDD / hexagonal hosts](docs/USAGE.md#using-it-from-a-ddd--hexagonal-application) — framework-free ports, private entity manager, XML mapping, reset table (opt-in; since v1.46)
- [Demo with FrankenPHP](docs/DEMO-FRANKENPHP.md)
- [FrankenPHP worker audit (no kernel reset)](docs/FRANKENPHP-WORKER-AUDIT.md)

## Tests and coverage

- Tests: PHPUnit (unit + integration)
- PHP: 100%
- TS/JS: N/A
- Python: N/A

## License

MIT — see [LICENSE](LICENSE).

