# Auth Kit Bundle — Demo

FrankenPHP demo for **Symfony 8.1** with login, logout, first-user registration, password reset, magic link, **QR phone sign-in**, **invitations**, the UiKit page contract (UiKit default theme, no CSS framework) and **en/es** locale switching.

See [docs/DEMO-FRANKENPHP.md](../docs/DEMO-FRANKENPHP.md) for **`FRANKENPHP_MODE`** (`worker` default / `classic`) and troubleshooting.

## Quick start

```bash
make up-symfony8   # http://localhost:8010
```

Register the first user on `/en/register` or via the **Account** dropdown on `/en`, then try the flows below.

## Use cases (no real mailer)

Password reset and magic login are **enabled**. The sign-in page (AuthKit 2.13.0) collapses the other methods (passkey, social / organization buttons, magic link,
QR) into one *More ways to sign in* disclosure and offers the last method first (`login.last_method`, consent hook
`App\Security\DemoLastMethodConsent`, which reads a stand-in `demo_consent=preferences` cookie). `POST
/_demo/seed-providers` adds placeholder social credentials so every built-in brand mark shows; their client ids are not
real. Locale mode is **`both` + `redirect`**: canonical `/{locale}/…` and bare URLs (e.g. `/login`) that redirect to the default/current locale.

Notifiers only log and store the last payload in the session **demo inbox**.

| Flow | URL | What to do |
|------|-----|------------|
| Password login | `/en/login` | Sign in with email + password |
| Bare login (redirect) | `/login` | Redirects to `/en/login` (or current locale) |
| Locale ES | `/es/login` | Same form in Spanish |
| Password reset | `/en/reset-password` or `/reset-password` | Submit email → inbox link/code |
| Magic login | `/en/magic-login` or `/magic-login` | Submit email → inbox signed link |
| Register | `/en/register` or `/register` | Until the first user exists (`first_user_only`) |
| QR phone sign-in | `/en/login/qr` | QR + short code, live status and countdown (`nowo-auth-kit-qr-login.js`) |
| Invitations | `/en/admin/invitations` (signed in as the first account, the demo administrator) | Invite an e-mail (no mailer: the single-use link is shown once), resend, revoke; open the link signed out to accept on the registration form with the e-mail locked |

To try **serve** instead of redirect, set `locale.unlocalized: serve` in `symfony8/config/packages/nowo_auth_kit.yaml` and clear the cache — bare URLs then render with `locale.default`.

The welcome page (`/en`) lists the same use cases as cards.

## UiKit guest layout (no template overrides)

The auth pages are the UiKit auth scaffold (`@NowoUiKit/page/auth`, REQ-UI-003); the demo themes them **once** and
ships **no** `templates/bundles/NowoAuthKitBundle/` overrides:

| Piece | Location |
|-------|----------|
| Guest layout bridge (`nowo_ui_kit.layouts.guest`) | `symfony8/templates/layouts/guest.html.twig` — extends `base.html.twig` (the UiKit admin layout with the demo masthead and locale switcher) and adds the demo **delivery inbox** |
| Theme | `symfony8/config/packages/nowo_ui_kit.yaml` (`css_framework: custom`; UiKit's default theme, no tokens overridden) |
| Host CSS | `nowo-ui.css` (UiKit's own asset package; no CSS framework, no CDN), `nowo-auth-kit.css`, `public/css/demo-auth.css` |
| Forms | AuthKit default form themes: UiKit form theme + PasswordToggle widget on the UiKit `input` slot |
| Masthead widget | `auth_kit_dropdown()` in `base.html.twig` (`embed.mode: dropdown`; hidden on the auth pages themselves) |

The public welcome page (`/en`, `/es`) and the logged-in home (`/en/home`) use `templates/base.html.twig` with the UiKit masthead, locale switcher, and embedded auth dropdown. `/` redirects to the session locale (default `/en`).

## Locale switching

The demo uses `locale.in_path: both` with `unlocalized: redirect`:

- Canonical auth routes: `/en/login`, `/es/register`, …
- Bare aliases: `/login`, `/register`, … → 302 to `/{locale}/…`

| Piece | Location |
|-------|----------|
| Config | `symfony8/config/packages/nowo_auth_kit.yaml` → `locale` |
| UI | `templates/demo/_locale_switcher.html.twig` (swaps `{_locale}` in the current URL) |
| Fallback route | `GET /locale/{_locale}` → `App\Controller\LocaleController` |
| Persistence | `App\EventSubscriber\LocaleSubscriber` (session `_locale`) |
| Demo labels | `translations/demo.en.yaml`, `translations/demo.es.yaml` |
| Bundle copy | `translations/NowoAuthKitBundle.<locale>.yaml` (optional) |

`framework.enabled_locales` and `nowo_auth_kit.locale.enabled` are both `[en, es]`.

## Commands

| Target | Description |
|--------|-------------|
| `make up-symfony8` | Start Symfony 8.1 demo (port **8010**) |
| `make down-symfony8` | Stop demo |
| `make shell-symfony8` | Shell in PHP container |
| `make test-symfony8` | Run demo tests |
| `make update-bundle-symfony8` | Refresh bundle autoload / cache |
| `make release-check` | Start demo and healthcheck `/en/login` |
| `make -C symfony8 test-e2e` | Playwright e2e (auth scaffold, login error, reset mismatch error, QR status, invitation invite → accept with the e-mail locked → single use) |
| `make -C symfony8 demo-screenshots` | Re-capture `docs/images/demo/*.webp` (README) |

Bundle code is mounted from the repository root (`/var/auth-kit-bundle` in the container).

## Troubleshooting deprecations

After pulling demo changes, rebuild the PHP image so the **`intl`** extension is available:

```bash
cd demo/symfony8
docker compose build --no-cache php
docker compose up -d
```

If Doctrine warns about **MySQL &lt; 8**, the local `mysql-data` volume may come from an older MySQL 5.x install. Reset it (destroys demo DB data):

```bash
docker compose down -v
make up
```

Ensure `.env` uses the MySQL `DATABASE_URL` from `.env.example` (not the leftover PostgreSQL DSN from Symfony Flex).
