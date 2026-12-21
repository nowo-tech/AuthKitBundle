# QR phone login

> **Status: implemented (P0 + P2 PNG)** — Config, entity, services, controllers, Twig templates, desktop cookie binding, rate limiting, and tests shipped. Default mode is `disabled` (opt-in). Optional PNG via `endroid/qr-code`. P1 (`phone_otp` / `either`, SMS instead of a session) was not implemented and is superseded by `sms_code` (2.12.0: session **and** SMS code); P3 (audit table) remains unimplemented.
>
> Aligns with AuthKit patterns (`magic_login` / `social_login`: profile gate, Doctrine tables owned by the bundle, public routes + Twig login affordance).

Passwordless sign-in where the **desktop** shows a QR challenge and the **phone** (number already linked to the user) approves it. The QR never embeds PII; only an opaque challenge id + HMAC.

## Table of contents

- [Goals / non-goals](#goals--non-goals)
- [Actors and prerequisites](#actors-and-prerequisites)
- [Configuration](#configuration)
- [User entity (app-owned phone) — mandatory](#user-entity-app-owned-phone--mandatory)
- [Tables](#tables)
  - [`auth_kit_qr_login_challenge`](#auth_kit_qr_login_challenge)
  - [Optional later: `auth_kit_qr_login_audit`](#optional-later-auth_kit_qr_login_audit)
- [Routes](#routes)
- [Slide to confirm (optional)](#slide-to-confirm-optional)
- [Device intelligence (optional)](#device-intelligence-optional)
- [Sequence](#sequence)
- [Services](#services)
- [Security controls (mandatory)](#security-controls-mandatory)
  - [1. QR photo / shoulder-surf](#1-qr-photo--shoulder-surf)
  - [2. SIM swap / stolen phone](#2-sim-swap--stolen-phone)
  - [3. Privacy (QR payload)](#3-privacy-qr-payload)
  - [4. Rate limiting](#4-rate-limiting)
- [UX](#ux)
  - [Desktop — login page](#desktop--login-page)
  - [Desktop — challenge page (`qr_login_show`)](#desktop--challenge-page-qr_login_show)
  - [Phone — approve page](#phone--approve-page)
  - [Who may approve](#who-may-approve)
  - [Recent sign-in](#recent-sign-in)
  - [Place of the computer](#place-of-the-computer)
  - [Accessibility](#accessibility)
- [Login template variables](#login-template-variables)
- [Events](#events)
- [Phased delivery](#phased-delivery)
- [Open decisions](#open-decisions)
- [Phone verification and SMS step-up (2.12.0)](#phone-verification-and-sms-step-up-2120)
  - [Verifying the number](#verifying-the-number)
  - [SMS step-up on the approve page](#sms-step-up-on-the-approve-page)
  - [Changing the condition at run time](#changing-the-condition-at-run-time)
  - [Events and logs](#events-and-logs)
  - [Notifier port](#notifier-port)

## Goals / non-goals

**Goals**

- Opt-in profile feature (`qr_login.mode`), default `disabled`.
- Desktop polls until approved / expired / denied; then Symfony `Security::login`.
- Phone proves possession via authenticated mobile session **or** one-time approve link delivered to the verified phone (SMS / WhatsApp / push — app-owned notifier).
- Bundle owns challenge persistence, desktop binding cookie, and rate limits; app owns phone field, step-up unlock, and OTP delivery.

**Non-goals (v1)**

- Native mobile SDK / push infrastructure inside the bundle.
- Account recovery / change-phone flows (document as app responsibility).
- Cross-device session sync beyond “approve this login”.
- WebAuthn / passkeys (orthogonal; can coexist later).

## Actors and prerequisites

| Actor | Role |
|-------|------|
| Desktop browser | Starts challenge, shows QR + short code, polls status, receives session |
| Phone browser / app | Opens approve URL from QR (or deep link), confirms after phone auth |
| User entity | **Must** expose a non-empty phone **and** a non-null verification date (`phone` + `phoneVerifiedAt` by default) |

Prerequisites before buttons appear:

1. `qr_login.mode: enabled`
2. Profile `user_class` resolves users that have a non-empty verified phone (gate can be “any user may try”; enumeration-safe UX still applies)
3. App registers `QrLoginNotifierInterface` if using “SMS deep link” path (optional when phone already has an AuthKit/session cookie on a companion app)

## Configuration

```yaml
nowo_auth_kit:
    profiles:
        default:
            qr_login:
                mode: enabled                 # disabled | enabled
                challenge_ttl: 90             # seconds (max recommended 180)
                poll_interval_ms: 1500        # hint for Twig/JS
                # How the phone proves the user (see Security)
                approve_requires: session     # session (default) | session_step_up | sms_code (2.12.0)
                # Desktop must present the same browser cookie + optional IP/UA match on complete
                desktop_binding: strict       # off | soft | strict
                rate_limit:
                    create_per_ip: '5/10 minutes'
                    status_per_ip: '120/1 minute'
                    approve_per_ip: '20/10 minutes'
                    approve_per_challenge: '5/challenge'
                    otp_send_per_phone: '3/10 minutes'
                phone_field: phone
                phone_verified_field: phoneVerifiedAt
                create_user_if_missing: false
            routes:
                qr_login_start:
                    path: /login/qr
                    name: nowo_auth_kit_qr_login_start
                qr_login_status:
                    path: /login/qr/{id}/status
                    name: nowo_auth_kit_qr_login_status
                qr_login_show:
                    path: /login/qr/{id}
                    name: nowo_auth_kit_qr_login_show
                qr_login_approve:
                    path: /login/qr/{id}/approve
                    name: nowo_auth_kit_qr_login_approve
                qr_login_deny:
                    path: /login/qr/{id}/deny
                    name: nowo_auth_kit_qr_login_deny
                qr_login_complete:
                    path: /login/qr/{id}/complete
                    name: nowo_auth_kit_qr_login_complete
```

| Key | Meaning |
|-----|---------|
| `approve_recent_sign_in` | 2.15.0. Maximum age in seconds of the full sign-in of the approving phone; an older one signs in again first. `0` (default) = any full sign-in ([who may approve](#who-may-approve)) |
| `approve_requires` | `session` (default) = logged-in phone only. **`session_step_up` (recommended with a step-up policy):** phone already logged in **and** local unlock via `QrLoginStepUpPolicyInterface` (PIN / biometrics / WebAuthn). `sms_code` (2.12.0) = logged-in phone **and** a code sent by SMS to the verified number ([below](#sms-step-up-on-the-approve-page)) |
| `desktop_binding` | `strict` (default): `complete` / `status` require desktop challenge cookie **and** matching IP+UA hashes. `soft`: cookie required; IP/UA mismatch → allow + `QrLoginBindingMismatchEvent`. `off`: cookie only |
| `challenge_ttl` | Hard expiry for QR + approve secret (default **90s**, clamp 30–180) |
| `rate_limit.*` | Symfony RateLimiter policies (bundle ships defaults; apps may override) |
| `phone_field` / `phone_verified_field` | App-owned; PropertyAccessor only |

## User entity (app-owned phone) — mandatory

QR login only works for users that **already have both**:

| Requirement | Typical field | Rule |
|-------------|---------------|------|
| Mobile number | `phone` (`phone_field`) | Non-empty; E.164 preferred (`+34600111222`) |
| Verification timestamp | `phoneVerifiedAt` (`phone_verified_field`) | Non-null `DateTimeImmutable` — phone was verified at that instant |

The bundle does **not** ship these columns. The app `user_class` must expose them (PropertyAccessor via config). Example:

```php
private ?string $phone = null;                       // E.164 preferred
private ?\DateTimeImmutable $phoneVerifiedAt = null; // null = not verified → QR login forbidden for this user
```

**Hard gate on approve:** `QrLoginUserResolver` must reject users with empty `phone` **or** `phoneVerifiedAt === null`. Unverified numbers never complete a challenge.

Verification / change-phone flows (signup, profile, OTP to prove ownership) are **out of scope** for AuthKit QR login; the app owns them (e.g. `nowo-tech/phone-input-bundle` + SMS notifier). This feature only consumes an already-verified phone.

## Tables

### `auth_kit_qr_login_challenge`

Entity: `QrLoginChallenge`

| Column | Type | Notes |
|--------|------|--------|
| `id` | UUID (string 36) PK | Public opaque id in URLs / QR payload — **never** encode phone/email/user id |
| `public_code` | string(8) unique | Short code shown on both pages, to compare by eye: `XXX-XXX` without look-alike characters (2.15.0; eight hexadecimal digits before). Random, never derived from the id or the approve token, never a credential, never accepted as input |
| `status` | string(16) | `pending` \| `approved` \| `denied` \| `expired` \| `consumed` |
| `user_class` | string(255) nullable | Set **only after** successful approve |
| `user_id` | string(64) nullable | Stringified PK after approve |
| `phone_hint` | string(32) nullable | Masked (`+34 *** ** 12`) written **at approve** for mobile confirmation UI — never in QR |
| `desktop_cookie_hash` | string(64) | Hash of HttpOnly `ak_qr_desk` token set on create (required for status/complete) |
| `desktop_ip_hash` | string(64) | `hash_hmac(sha256, clientIp, kernel.secret)` at create |
| `desktop_ua_hash` | string(64) | Hash of normalized User-Agent at create |
| `desktop_ua_label` | string(128) | Short safe label for phone UI (“Chrome · Windows”) — no raw UA dump |
| `approve_token_hash` | string(64) | Hash of one-time approve secret in QR query `t=` |
| `approve_token_used_at` | datetime_immutable nullable | Set on first successful approve/deny — **single use** |
| `expires_at` | datetime_immutable | `now + challenge_ttl` |
| `approved_at` | datetime_immutable nullable | |
| `consumed_at` | datetime_immutable nullable | Desktop `complete` one-shot |
| `created_at` | datetime_immutable | |
| `updated_at` | datetime_immutable | |

Indexes: `status + expires_at`, unique `public_code`.

**Never stored:** plaintext phone, approve secret, desktop cookie plaintext, full IP, full User-Agent.

### Optional later: `auth_kit_qr_login_audit`

Append-only: challenge id, event (`created`, `scanned`, `otp_sent`, `approved`, `denied`, `consumed`, `expired`), ip hash, created_at. Not required for v1 MVP.

## Routes

All public under `access_control` (and locale-prefixed when `locale.in_path` is `always`/`both`), same pattern as magic / social.

| Method | Path (default) | Name | Actor | Purpose |
|--------|----------------|------|-------|---------|
| `GET` | `/login/qr` | `…_qr_login_start` | Desktop | Create challenge + render QR page (or redirect to show) |
| `GET` | `/login/qr/{id}` | `…_qr_login_show` | Desktop | QR + short code + poller |
| `GET` | `/login/qr/{id}/status` | `…_qr_login_status` | Desktop | JSON `{status, expires_in}` — **no** user PII |
| `GET` | `/login/qr/{id}/complete` | `…_qr_login_complete` | Desktop | If `approved` → `Security::login` + mark `consumed` → redirect |
| `GET` | `/login/qr/{id}/approve` | `…_qr_login_approve` | Phone | Approve form (OTP / session). Query: `?t={approve_secret}` |
| `POST` | `/login/qr/{id}/approve` | `…_qr_login_approve` | Phone | Confirm approval |
| `POST` | `/login/qr/{id}/deny` | `…_qr_login_deny` | Phone | Explicit deny |

**QR payload (privacy — mandatory):** absolute approve URL **only**:

```text
https://app.example/{_locale}/login/qr/{uuid}/approve?t={approve_secret}
```

Allowed query/path params: opaque `uuid` + high-entropy `t`. **Forbidden in QR:** phone, email, user id, public_code, IP, name, profile.

QR image via `QrCodeGeneratorInterface` (optional package / Null → show URL + `public_code` only).

## Slide to confirm (optional)

When `slide_to_confirm.enabled` is true, `slide_to_confirm.qr_login_approve` is a profile name (typically `danger`), and `nowo-tech/slide-to-confirm-bundle` is installed, the approve POST uses a Symfony form (`QrLoginApproveType`) with `SwipeToSubmitType` (CSRF + required slide) instead of a plain submit button. Step-up still runs after a valid form. The swipe is confirmation UX, not a replacement for `approve_requires`. Without the package, or with `qr_login_approve: false`, the Approve button is unchanged.

## Device intelligence (optional)

When `device_intelligence.enabled` is true, `device_intelligence.qr_login.approve_require_trusted` is true, and `nowo-tech/device-intelligence-bundle` is installed (PHP 8.3+), `DeviceIntelligenceQrLoginStepUp` requires an observed `_device` that `isTrusted()` before QR approve. Device ID is **not** a credential and does not replace `approve_requires`. Default `NullQrLoginStepUp` is skipped when the trusted-device check passes (otherwise it would always throw). A custom `QrLoginStepUpInterface` still runs after that check. AuthKit never auto-`trust()`s after login. Without the package, or with the flag off, the decorator delegates to the inner step-up (`NullQrLoginStepUp` by default).

Layout `collect()` on AuthKit pages (when `collect_on_auth_pages` is true) is what populates `_device` for this check. See [CONFIGURATION.md](CONFIGURATION.md#device-intelligence-optional).

## Sequence

```text
Desktop                         Bundle                         Phone
   |-- GET /login/qr ---------->| create challenge (pending)
   |<-- 302 /login/qr/{id} -----|
   |-- GET show (QR) ---------->|
   |                            |                     user scans QR
   |                            |<-- GET approve?t= --|
   |                            |-- (optional OTP) -->|
   |                            |<-- POST approve ----|
   |                            | status=approved
   |-- GET status (poll) ------>|
   |<-- {approved} -------------|
   |-- GET complete ----------->| Security::login + consumed
   |<-- 302 success ------------|
```

Desktop never sends the phone number. Binding user happens on approve (lookup by verified phone after OTP/session), not at QR creation — **anti-enumeration**: creating a challenge does not require an identifier.

Alternative (stricter): desktop first asks “phone or email”, then QR is bound early. Prefer **unbound-until-approve** for v1 (simpler UX, same as “scan to log in” products).

## Services

| Service | Responsibility |
|---------|----------------|
| `QrLoginGate` | Profile mode enabled |
| `QrLoginChallengeManager` | create / expire / approve / deny / consume + desktop cookie/IP/UA checks |
| `QrLoginUserResolver` | find user by `phone_field` + verified |
| `QrLoginRateLimiter` | Enforce `rate_limit.*` (Symfony RateLimiter factory) |
| `QrLoginStepUpPolicyInterface` | App: verify local PIN / biometrics / WebAuthn before approve (`session_step_up`); alias it to your service |
| `DeviceIntelligenceQrLoginStepUp` | Optional decorator: require trusted device when `device_intelligence.qr_login.approve_require_trusted` is true |
| `QrLoginNotifierInterface` | OTP / deep link SMS (Null + Logging samples; never log secrets) |
| `QrCodeGeneratorInterface` | `pngDataUri(string $payload): string` (Null → text fallback) |

Login completion: `Security::login($user, null, $firewall)` (same as social login).

## Security controls (mandatory)

These four controls are **product requirements**, not optional tips.

### 1. QR photo / shoulder-surf

**Problem:** An attacker photographs the desktop QR and opens the approve URL elsewhere, or races the victim’s challenge.

**Solution (all required in v1):**

| Control | Behaviour |
|---------|-----------|
| Short TTL | Default **90s**, hard clamp **30–180**. Expiry marks `expired`; QR and `t=` die together |
| Single-use approve secret | `approve_token_used_at` set on first successful approve **or** deny; further POSTs fail |
| Single-use login | `complete` transitions `approved` → `consumed` once; replay → login page |
| Desktop challenge cookie | On `start`, set HttpOnly `Secure` cookie `ak_qr_desk` (random 32+ bytes). Store only `desktop_cookie_hash`. `status` and `complete` **require** this cookie — a photo of the QR does **not** let another browser finish login |
| Desktop IP/UA binding | Persist `desktop_ip_hash` + `desktop_ua_hash` at create. On `complete`: `strict` → mismatch fails; `soft` → allow + event; `off` → skip IP/UA (cookie still required) |
| One profile (2.15.0) | The approve token is stored hashed together with the profile that created the challenge: another profile's address, with its own `approve_requires`, neither approves nor denies it |
| Full sign-in (2.15.0) | Showing the approve page, asking for a code and approving need `IS_AUTHENTICATED_FULLY` ([who may approve](#who-may-approve)) |
| Phone confirmation UI | Approve page shows the code of the computer page, `desktop_ua_label`, the time of the request and, with a [resolver](#place-of-the-computer), its place, so the user can **Deny** an unexpected device |

**Evil QR** (attacker shows their QR, victim scans): cookie binds login to **attacker** desktop by design of the flow — mitigated by step-up (below) + clear device label + short TTL + Deny.

**What the code does not do.** Comparing the code helps a person who scanned the wrong screen. It does not stop a relayed
QR code: a page that shows somebody else's QR code can show its code next to it, so both match. The SMS code does not stop
it either, because the person types it. What helps then is the line with the place, the browser, the time, and the person's
attention: connect a [place resolver](#place-of-the-computer), and tell people to approve only a sign-in they started
themselves on this site's own page. Passkeys are bound to the site's address and do not have this limit.

### 2. SIM swap / stolen phone

**Problem:** SMS OTP alone is weak against SIM swap; an unlocked stolen phone can approve sessions.

**Solution:**

| Mode | When to use |
|------|-------------|
| `session_step_up` (recommended; needs your policy) | Phone has an existing AuthKit/app session **and** `QrLoginStepUpPolicyInterface::isUnlocked($request, $user)` returns true (app PIN, biometric prompt, or WebAuthn). SMS is **not** enough |
| `session` (**default**) | Fully signed-in phone without step-up (lower assurance) |
| `sms_code` (2.12.0) | Logged-in phone **and** a code sent by SMS to its verified number (SIM swap alone is not enough: the session is still needed) |

The earlier plan of `phone_otp` / `either` (an SMS code instead of a session) was never implemented; those values are
refused by the configuration.

Bundle contract:

```php
interface QrLoginStepUpPolicyInterface
{
    /** True only when the approving user unlocked the step-up; false answers 403. */
    public function isUnlocked(AuthRequestContext $request, ?AuthUserRef $user): bool;
}
```

Default implementation: `NullQrLoginStepUp` refuses (forces apps to wire a real unlock). 2.0: the 1.x
`QrLoginStepUpInterface` (`assertUnlocked(Request)`) is removed. Demo may ship a “type your PIN” stub.

Stolen-phone residual with step-up: attacker needs biometrics/PIN knowledge — accepted and documented; pair with remote logout / phone re-verify in the app.

### 3. Privacy (QR payload)

**Problem:** Embedding the phone number (or user id) in the QR leaks PII to cameras, logs, and referrer headers.

**Solution:**

- QR / approve URL contains **only** opaque UUID + `t` secret.
- With `absolute_url.base_uri` (1.24+) the approve URL is built from that origin, not from the desktop request `Host`.
- `phone_hint` is computed server-side **after** the approving identity is known and rendered only on the approve HTML page.
- `status` JSON: `{ "status", "expires_in" }` exclusively — never user id, phone, hint, or email.
- Logging notifiers: no QR URLs, no `t`, no full phone (REQ-OBS-001).

### 4. Rate limiting

**Problem:** Challenge spam, approve brute-force, OTP flooding.

**Solution — first-class `QrLoginRateLimiter` (v1, not “hook later”):**

| Bucket | Default policy | On exceed |
|--------|----------------|-----------|
| Create challenge per client IP | `5 / 10 minutes` | 429 + Twig error on start |
| Status poll per IP | `120 / 1 minute` | 429 JSON |
| Approve/deny POST per IP | `20 / 10 minutes` | 429 |
| Approval attempts per challenge id (`approve_rate_limit`) | `5 / challenge`: submissions of the approve page. Showing it does not count (2.15.0), nor does a wrong approve token (256 random bits) | 429 until the challenge expires |
| OTP send per phone (HMAC hash) | `3 / 10 minutes` | skip send + generic flash |

Implementation: `symfony/rate-limiter` (add to `require` when feature ships) with storage `cache.rate_limiter` / framework default. Policies configurable under `qr_login.rate_limit`.

Also dispatch rate-limit events so apps can pair **LoginThrottleBundle** (same pattern as magic login docs).

Logging samples must **never** log approve secrets, full phone, or QR URLs (REQ-OBS-001 style).

## UX

### Desktop — login page

When `qr_login_enabled`:

- Secondary link / button: **“Sign in with phone (QR)”** → `qr_login_start`
- Placement: after social buttons / magic login, same footer density as current login Twig

### Desktop — challenge page (`qr_login_show`)

```
┌─────────────────────────────────────┐
│  Sign in with your phone            │
│                                     │
│         ┌───────────┐               │
│         │  QR CODE  │               │
│         └───────────┘               │
│                                     │
│  Check that your phone shows this   │
│  code:        K7M-P4X               │
│                                     │
│  Waiting for approval…  (spinner)   │
│  Expires in 1:42                    │
│                                     │
│  [ Cancel → back to login ]         │
└─────────────────────────────────────┘
```

States (Twig + small progressive-enhancement JS using `poll_interval_ms`):

| State | UI |
|-------|-----|
| `pending` | QR + countdown + “Waiting…” |
| `approved` | Auto-redirect to `complete` (or button “Continue”) |
| `denied` | “Login denied on phone” + retry |
| `expired` | “Code expired” + “Generate new QR” |
| `consumed` | Redirect home / login |

No cards-in-hero marketing; one job: approve this device.

### Phone — approve page

```
┌─────────────────────────────────────┐
│  Approve desktop login?             │
│                                     │
│  Code:   K7M-P4X                    │  ← the code on the computer (2.15.0)
│  Device: Chrome · Windows           │  ← desktop_ua_label (deny if unexpected)
│  Asked:  10:42 UTC (12 s ago)       │  ← 2.15.0
│  Your account: ana@example.com      │  ← the account that approves (2.15.0)
│  Place:  Madrid, Spain              │  ← only with a resolver (2.15.0)
│  Phone:  +34 *** ** 78              │  ← masked hint after identity known
│  Is this the code on your computer? │
│                                     │
│  [ Unlock with biometrics / PIN ]   │  ← only with session_step_up
│  [ Enter SMS code ______ ]          │  ← only with sms_code (2.12.0)
│                                     │
│  [ Approve ]     [ Deny ]           │  ← optional swipe replaces Approve
└─────────────────────────────────────┘
```

After approve: “You can close this window. Continue on your computer.”

Optional: with `slide_to_confirm.qr_login_approve` set to a SlideToConfirm profile (typically `danger`), the Approve button is a swipe-to-submit control. Deny stays a separate POST.

Optional: with `device_intelligence.qr_login.approve_require_trusted`, approve also requires an observed trusted device (Device Intelligence, PHP 8.3+).

Copy must stress: **only approve if you started this login on the device shown**.

### Who may approve

Since 2.15.0 showing the approve page, asking for an SMS code and approving need a full sign-in
(`IS_AUTHENTICATED_FULLY`):

| Session of the phone | Page, code, approve | Deny |
|----------------------|---------------------|------|
| Fully signed in | yes | yes |
| Remember-me only | to the sign-in page, then back to the approve page | yes |
| Full, but older than `approve_recent_sign_in` | to the sign-in page, then back | yes |
| Waiting for its second step (MFA) | 403, also when `mfa.allowed_routes` holds the route | not reached (MFA containment), unless the host allows the route |
| Impersonating a user (`switch_user`) | 403 | yes |
| None | 401 | 401 |

Denying is the safe direction, so it asks for no more than a signed-in session and the approve token.

The approve address is kept in the session (the firewall's saved target path), never in the sign-in address, so the
approve token does not reach its logs or referrers. A sign-in that does not use the saved target (social, see
[LOGIN-TARGET.md](LOGIN-TARGET.md)) lands on the success route: the user scans the code again. The challenge keeps its
lifetime meanwhile.

`qr_login.approve_recent_sign_in: 900` also asks for a sign-in of the last 900 seconds. Only a real sign-in counts, not a
password confirmation on the phone page. Sessions opened before the option was turned on have no recorded sign-in time
and sign in once more.

### Recent sign-in

A sign-in with a QR code is not a recent one (2.15.0): it shows that somebody approved it in a session of any age. The
pages that ask for a recent sign-in (`phone_verification.recent_sign_in`, `mfa.recent_sign_in`,
`webauthn.recent_sign_in`, `approve_recent_sign_in`) then ask for one of these:

- the password, on the phone page itself (accounts without a second factor);
- a new sign-in with a password, passkey, magic link, provider or SAML. "Sign in again" opens the sign-in page;
- a second step, also after a QR sign-in with `mfa.first_factors.qr: required`;
- the password reset, for an account without a password: it is reachable from that sign-in page and sets one.

An account that only signs in with QR codes gets through with the password reset, which needs `password_reset.mode:
enabled`. A host that offers neither that nor another way sets `phone_verification.reauth_route` to its own page for the
phone page, or signs the person in itself (`Security::login()`), which counts as a sign-in.

### Place of the computer

The approve page shows an approximate place when the host provides it (2.15.0). Alias the port:

```php
use Nowo\AuthKitBundle\QrLogin\ChallengePlaceResolverInterface;

final readonly class GeoIpPlaceResolver implements ChallengePlaceResolverInterface
{
    public function place(string $ip): ?string
    {
        // A local lookup: "Madrid, Spain", or null when unknown.
    }
}
```

```yaml
services:
    Nowo\AuthKitBundle\QrLogin\ChallengePlaceResolverInterface: '@App\Security\GeoIpPlaceResolver'
```

It is asked once, when the computer starts the sign-in. The answer (one line, 80 characters at most) stays in `cache.app`
until the challenge ends; the address is never stored, and an answer with an IP address in one of the usual notations is
dropped. Null, an exception or a lost cache entry leave the line out. The address is `Request::getClientIp()`: keep
`framework.trusted_proxies` right.

### Accessibility

- Short code always visible on both pages, as text.
- Countdown as text, not color-only.
- Approve/Deny as real buttons with CSRF forms (works without JS).

## Login template variables

| Variable | Meaning |
|----------|---------|
| `qr_login_enabled` | Gate true |
| `qr_login_start_route` | Start route name |

Approve page vars: see [TEMPLATES.md — QR approve page](TEMPLATES.md#qr-approve-page).

Challenge page vars: `challenge_id`, `public_code`, `qr_data_uri` (nullable), `expires_at`, `expires_in`, `status_route` / `status_url`, `complete_route` / `complete_url`, `start_url`, `poll_interval_ms`, `qr_stimulus_controller`.

Since 1.27 the page is the UiKit auth scaffold with a bundled CSP-safe poller (`js/nowo-auth-kit-qr-login.js`: status, countdown, redirect on approval, `nowo-auth-kit:qr-state` event) and Stimulus-friendly data attributes / blocks (`web_ui.qr_login.stimulus_controller`, `web_ui.templates.qr_login_show`) — see [TEMPLATES.md — QR challenge page](TEMPLATES.md#qr-challenge-page).

## Events

| Event | When |
|-------|------|
| `QrLoginChallengeCreatedEvent` | After persist pending |
| `QrLoginApprovedEvent` | After approve |
| `QrLoginDeniedEvent` | After deny |
| `QrLoginCompletedEvent` | After desktop `Security::login` |

Apps subscribe for audit / throttle (same pattern as `MagicLoginRequestedEvent`).

## Phased delivery

| Phase | Scope |
|-------|--------|
| **P0** | Config + entity (incl. desktop cookie/IP/UA hashes) + rate limiter + start/show/status/complete + approve with `session_step_up` (`QrLoginStepUpPolicyInterface`) + Twig + privacy-safe QR URL + tests |
| **P1** | Not implemented (`phone_otp` / `either`); superseded by `sms_code` + `PhoneVerificationNotifierInterface` in 2.12.0 |
| **P2** | QR PNG generator (`EndroidQrCodeGenerator` + `suggest endroid/qr-code`) — **Done** in 1.12.1; PIN step-up stub / demo polish optional |
| **P3** | Audit table. The place on the approve page is done (2.15.0, a host port); entering `public_code` without a camera is dropped: the code is only compared |

## Open decisions

1. **Unbound QR (recommended)** vs ask phone/email first on desktop — security section assumes unbound + step-up + device label.
2. Hard dependency on a QR library vs interface + optional package.
3. Whether `configure-security` should auto-add `access_control` for `/login/qr`.
4. Multi-profile: one challenge table shared (filter by `user_class` on approve) — yes for v1.
5. Cookie `SameSite`: `Lax` (default) vs `Strict` (breaks some mobile in-app browsers for unrelated flows; QR approve is a different device so Strict on `ak_qr_desk` is fine).
)

## Phone verification and SMS step-up (2.12.0)

QR sign-in requires `qr_login.phone_verified_field` on the approving account. 2.12.0 adds the way to set it, and an
SMS step-up for approvals.

### Verifying the number

With `phone_verification.enabled` ([CONFIGURATION.md](CONFIGURATION.md#phone-verification-phone_verification)) and a
notifier, the signed-in user opens `nowo_auth_kit_phone_verification` (`/account/phone`):

1. The page shows the number stored on the account, masked (`+34 ••• •• 12`). The number is never request input:
   the user changes it in the host's profile form.
2. *Send code* (POST, CSRF) sends a 6-digit code from `random_int()`. The pool keeps an HMAC-SHA256 of it (and of the
   number and the session), never the code. One live code per account: a new send replaces it, after `resend_cooldown`.
3. *Verify* (POST, CSRF) checks it in constant time: a match sets `phone_verified_field`; `max_attempts` wrong codes
   kill it. A code works only in the session that asked for it and only for the exact number it was sent to (a number
   changed meanwhile kills it).
4. Sending and verifying need a sign-in within `recent_sign_in`; otherwise the page asks for the password (or links
   to `reauth_route`). Impersonation (`switch_user`) is refused.

A flush that changes `phone_field` clears `phone_verified_field` in the same UPDATE, whatever code changed it and
whatever else the flush sets on it (a form that binds the verified field cannot carry it over to the new number). A
seed that needs a verified number sets the number first and the verified field in a later flush. DQL / DBAL bulk
updates and imports of the number are not seen: they call `PhoneVerificationManager::clear()` or reset the column
themselves.

A verification is written with one conditional statement on the number the code was sent to
(`UPDATE … SET phone_verified_field = :now WHERE id = :id AND phone_field = :loaded`): a number change committed by
another request in the meantime makes it match no row, and the page answers *number changed*. Together with the
clearing above, a confirm racing a number change never leaves the new number verified. This needs a Doctrine ORM user
entity with both fields mapped and a single-column id; a host user store over another persistence gets a plain save
and must make the number change and the verification exclusive itself.

Numbers are compared, limited and sent in canonical E.164 through `PhoneNumberCanonicalizerInterface`: the default
strips whitespace only; nowo-tech/sms-kit-bundle ^2.1 (with its phone verification on) replaces it with libphonenumber,
so trunk-prefix spellings such as `+4407911123456` count as `+447911123456`. Without SmsKit, store canonical E.164
numbers (validate them with libphonenumber when the user saves them). `PhoneVerificationManager::clear($user, $profile)` is the admin
*Clear verification* action. Send limits: per account, per number and per IP (built-in windows and optional named
Symfony limiters).

### SMS step-up on the approve page

`qr_login.approve_requires: sms_code` (needs `phone_verification.enabled` in the same profile) makes the approve page
ask for a code sent to the verified number:

- `sms_step_up.condition: always` (default) or `untrusted_device` (only when Device Intelligence does not report the
  phone as a trusted device; without Device Intelligence, always);
- *Send me a code* (its own CSRF form, posted to the approve page) sends the code; it lives at most until the
  challenge expires;
- the code goes in the approve form; `sms_step_up.max_attempts` (default 3) wrong codes deny the sign-in (the
  desktop sees *denied*). Since 2.15.0 they are counted for the challenge over every code sent for it: a new code gives
  no new attempts;
- the sends have their own limits (`phone_verification.rate_limit.step_up_*`), apart from the phone verification;
- without an available notifier the approval is refused (403), never skipped.

`untrusted_device` only reduces friction: Device Intelligence trust follows the device cookie, so a stolen cookie jar
(session and device cookie) counts as trusted and skips the code. `always` is the setting that protects against a
stolen phone session.

### Changing the condition at run time

`sms_step_up.condition` is compiled. A host that offers it as a setting of the running instance names a service
(2.15.0):

```yaml
nowo_auth_kit:
    qr_login:
        approve_requires: sms_code
        sms_step_up:
            mode_provider: App\Security\QrSmsMode
```

```php
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\QrLogin\QrLoginSmsStepUpModeProviderInterface;

final readonly class QrSmsMode implements QrLoginSmsStepUpModeProviderInterface
{
    public function __construct(private Settings $settings) {}

    public function mode(ProfileSettings $profile): ?string
    {
        return $this->settings->get('qr_sms_mode');
    }
}
```

| Answer | An approval asks for a code |
|--------|-----------------------------|
| `always` | always |
| `untrusted_device` | unless Device Intelligence reports the phone as trusted |
| `never` | no; the full sign-in, the verified phone and the form with its CSRF token are still needed |
| `null` | as `sms_step_up.condition` says |
| anything else, or an exception | always (an exception and an unknown answer are logged) |

The service is asked on every request of the approve page. The answer that counts is the one of the moment the approval
is submitted, so a stricter setting also applies to pages already open. It is used only with `approve_requires:
sms_code`, and `phone_verification` and a notifier are still needed.

### Events and logs

`Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationCodeSentEvent`, `PhoneVerifiedEvent`,
`PhoneVerificationFailedEvent` (`reason`: `attempts_exhausted`, `number_changed`, `delivery_refused`) and
`PhoneVerificationClearedEvent` (`reason`: `cleared`, `number_changed`) carry the profile, the account
(`AuthUserRef`), the masked number and the purpose (`verification` or `step_up`). Logs carry the masked number only;
the code is never logged.

### Notifier port

```php
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationMessage;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;

final class MySmsNotifier implements PhoneVerificationNotifierInterface
{
    public function isAvailable(): bool { /* a transport is configured */ }

    public function send(PhoneVerificationMessage $message): void
    {
        // $message->number(), $message->code(), $message->purpose, $message->expiresAt, $message->locale,
        // $message->domain (WebOTP line "@domain #code"). Throw PhoneVerificationDeliveryException to refuse.
    }
}
```

```yaml
services:
    Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface: '@App\Sms\MySmsNotifier'
```

`PhoneVerificationMessage` keeps the code and the full number out of dumps, logs and serialization.

