# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[2.16.3] - 2026-12-31](#2163---2026-12-31)
- [[2.16.2] - 2026-12-30](#2162---2026-12-30)
- [[2.16.1] - 2026-12-28](#2161---2026-12-28)
- [[2.16.0] - 2026-12-28](#2160---2026-12-28)
- [[2.15.2] - 2026-12-25](#2152---2026-12-25)
- [[2.15.1] - 2026-12-22](#2151---2026-12-22)
- [[2.15.0] - 2026-12-22](#2150---2026-12-22)
- [[2.14.3] - 2026-12-20](#2143---2026-12-20)
- [[2.14.2] - 2026-12-20](#2142---2026-12-20)
- [[2.14.1] - 2026-12-19](#2141---2026-12-19)
- [[2.14.0] - 2026-12-19](#2140---2026-12-19)
- [[2.13.0] - 2026-12-18](#2130---2026-12-18)
- [[2.12.2] - 2026-12-18](#2122---2026-12-18)
- [[2.12.1] - 2026-12-18](#2121---2026-12-18)
- [[2.12.0] - 2026-12-16](#2120---2026-12-16)
- [[2.11.0] - 2026-12-14](#2110---2026-12-14)
- [[2.10.1] - 2026-12-14](#2101---2026-12-14)
- [[2.10.0] - 2026-11-29](#2100---2026-11-29)
- [[2.9.0] - 2026-11-27](#290---2026-11-27)
- [[2.8.0] - 2026-11-27](#280---2026-11-27)
- [[2.7.1] - 2026-11-27](#271---2026-11-27)
- [[2.7.0] - 2026-11-27](#270---2026-11-27)
- [[2.6.0] - 2026-11-27](#260---2026-11-27)
- [[2.5.0] - 2026-11-26](#250---2026-11-26)
- [[2.4.1] - 2026-11-26](#241---2026-11-26)
- [[2.4.0] - 2026-11-25](#240---2026-11-25)
- [[2.3.0] - 2026-11-25](#230---2026-11-25)
- [[2.2.1] - 2026-11-24](#221---2026-11-24)
- [[2.2.0] - 2026-11-23](#220---2026-11-23)
- [[2.1.0] - 2026-11-23](#210---2026-11-23)
- [[2.0.0] - 2026-11-22](#200---2026-11-22)
- [[1.56.0] - 2026-11-22](#1560---2026-11-22)
- [[1.55.1] - 2026-11-22](#1551---2026-11-22)
- [[1.55.0] - 2026-11-21](#1550---2026-11-21)
- [[1.54.1] - 2026-11-21](#1541---2026-11-21)
- [[1.54.0] - 2026-11-20](#1540---2026-11-20)
- [[1.53.0] - 2026-11-18](#1530---2026-11-18)
- [[1.52.0] - 2026-11-16](#1520---2026-11-16)
- [[1.51.1] - 2026-11-16](#1511---2026-11-16)
- [[1.51.0] - 2026-11-15](#1510---2026-11-15)
- [[1.50.0] - 2026-11-15](#1500---2026-11-15)
- [[1.49.0] - 2026-11-14](#1490---2026-11-14)
- [[1.48.0] - 2026-11-13](#1480---2026-11-13)
- [[1.47.0] - 2026-11-13](#1470---2026-11-13)
- [[1.46.0] - 2026-11-12](#1460---2026-11-12)
- [[1.45.2] - 2026-11-11](#1452---2026-11-11)
- [[1.45.1] - 2026-11-11](#1451---2026-11-11)
- [[1.45.0] - 2026-11-11](#1450---2026-11-11)
- [[1.44.0] - 2026-11-11](#1440---2026-11-11)
- [[1.43.0] - 2026-11-11](#1430---2026-11-11)
- [[1.42.0] - 2026-11-10](#1420---2026-11-10)
- [[1.41.0] - 2026-11-09](#1410---2026-11-09)
- [[1.40.0] - 2026-11-08](#1400---2026-11-08)
- [[1.39.0] - 2026-11-07](#1390---2026-11-07)
- [[1.38.0] - 2026-11-07](#1380---2026-11-07)
- [[1.37.1] - 2026-11-07](#1371---2026-11-07)
- [[1.37.0] - 2026-11-06](#1370---2026-11-06)
- [[1.36.1] - 2026-11-05](#1361---2026-11-05)
- [[1.36.0] - 2026-11-05](#1360---2026-11-05)
- [[1.35.0] - 2026-11-04](#1350---2026-11-04)
- [[1.34.0] - 2026-11-03](#1340---2026-11-03)
- [[1.33.1] - 2026-11-02](#1331---2026-11-02)
- [[1.33.0] - 2026-11-02](#1330---2026-11-02)
- [[1.32.2] - 2026-11-02](#1322---2026-11-02)
- [[1.32.1] - 2026-11-01](#1321---2026-11-01)
- [[1.32.0] - 2026-11-01](#1320---2026-11-01)
- [[1.31.2] - 2026-10-30](#1312---2026-10-30)
- [[1.31.1] - 2026-10-28](#1311---2026-10-28)
- [[1.31.0] - 2026-10-27](#1310---2026-10-27)
- [[1.30.0] - 2026-10-23](#1300---2026-10-23)
- [[1.29.0] - 2026-10-23](#1290---2026-10-23)
- [[1.28.0] - 2026-10-20](#1280---2026-10-20)
- [[1.27.3] - 2026-10-19](#1273---2026-10-19)
- [[1.27.2] - 2026-10-18](#1272---2026-10-18)
- [[1.27.1] - 2026-10-18](#1271---2026-10-18)
- [[1.27.0] - 2026-10-18](#1270---2026-10-18)
- [[1.26.0] - 2026-10-15](#1260---2026-10-15)
- [[1.25.0] - 2026-10-13](#1250---2026-10-13)
- [[1.24.1] - 2026-10-13](#1241---2026-10-13)
- [[1.24.0] - 2026-10-13](#1240---2026-10-13)
- [[1.23.1] - 2026-10-12](#1231---2026-10-12)
- [[1.23.0] - 2026-10-12](#1230---2026-10-12)
- [[1.22.4] - 2026-10-09](#1224---2026-10-09)
- [[1.22.3] - 2026-10-09](#1223---2026-10-09)
- [[1.22.2] - 2026-10-09](#1222---2026-10-09)
- [[1.22.1] - 2026-10-01](#1221---2026-10-01)
- [[1.22.0] - 2026-09-28](#1220---2026-09-28)
- [[1.21.1] - 2026-09-27](#1211---2026-09-27)
- [[1.21.0] - 2026-09-24](#1210---2026-09-24)
- [[1.20.1] - 2026-09-07](#1201---2026-09-07)
- [[1.20.0] - 2026-08-24](#1200---2026-08-24)
- [[1.19.0] - 2026-08-24](#1190---2026-08-24)
- [[1.18.0] - 2026-08-24](#1180---2026-08-24)
- [[1.17.5] - 2026-08-24](#1175---2026-08-24)
- [[1.17.4] - 2026-08-20](#1174---2026-08-20)
- [[1.17.3] - 2026-08-19](#1173---2026-08-19)
- [[1.17.2] - 2026-08-18](#1172---2026-08-18)
- [[1.17.1] - 2026-08-18](#1171---2026-08-18)
- [[1.17.0] - 2026-08-12](#1170---2026-08-12)
- [[1.16.0] - 2026-08-10](#1160---2026-08-10)
- [[1.15.0] - 2026-08-05](#1150---2026-08-05)
- [[1.14.0] - 2026-08-05](#1140---2026-08-05)
- [[1.13.1] - 2026-08-04](#1131---2026-08-04)
- [[1.13.0] - 2026-08-04](#1130---2026-08-04)
- [[1.12.2] - 2026-08-01](#1122---2026-08-01)
- [[1.12.1] - 2026-07-31](#1121---2026-07-31)
- [[1.12.0] - 2026-07-31](#1120---2026-07-31)
- [[1.11.4] - 2026-07-30](#1114---2026-07-30)
- [[1.11.3] - 2026-07-30](#1113---2026-07-30)
- [[1.11.2] - 2026-07-30](#1112---2026-07-30)
- [[1.11.1] - 2026-07-30](#1111---2026-07-30)
- [[1.11.0] - 2026-07-30](#1110---2026-07-30)
- [[1.10.1] - 2026-07-30](#1101---2026-07-30)
- [[1.10.0] - 2026-07-30](#1100---2026-07-30)
- [[1.9.1] - 2026-07-30](#191---2026-07-30)
- [[1.9.0] - 2026-07-30](#190---2026-07-30)
- [[1.8.2] - 2026-07-29](#182---2026-07-29)
- [[1.8.1] - 2026-07-29](#181---2026-07-29)
- [[1.8.0] - 2026-07-28](#180---2026-07-28)
- [[1.7.6] - 2026-07-27](#176---2026-07-27)
- [[1.7.5] - 2026-07-23](#175---2026-07-23)
- [[1.7.4] - 2026-07-22](#174---2026-07-22)
- [[1.7.3] - 2026-07-22](#173---2026-07-22)
- [[1.7.2] - 2026-07-22](#172---2026-07-22)
- [[1.7.1] - 2026-07-21](#171---2026-07-21)
- [[1.7.0] - 2026-07-21](#170---2026-07-21)
- [[1.6.1] - 2026-07-21](#161---2026-07-21)
- [[1.6.0] - 2026-07-21](#160---2026-07-21)
- [[1.5.1] - 2026-07-16](#151---2026-07-16)
- [[1.5.0] - 2026-07-14](#150---2026-07-14)
- [[1.4.4] - 2026-07-14](#144---2026-07-14)
- [[1.4.3] - 2026-07-06](#143---2026-07-06)
- [[1.4.2] - 2026-07-05](#142---2026-07-05)
- [[1.4.1] - 2026-07-05](#141---2026-07-05)
- [[1.4.0] - 2026-07-05](#140---2026-07-05)
- [[1.3.0] - 2026-07-03](#130---2026-07-03)
- [[1.2.0] - 2026-07-03](#120---2026-07-03)
- [[1.1.1] - 2026-06-18](#111---2026-06-18)
- [[1.1.0] - 2026-06-18](#110---2026-06-18)
- [[1.0.0] - 2026-06-18](#100---2026-06-18)

## [Unreleased]

### Added

- `ApplePrivateKey` (Sign in with Apple): public helper with `normalise()` (the clean PEM of a pasted `.p8` key),
  `load()` (the P-256 key) and `error()` (why a value is refused, or null), for hosts that validate and store the key.

### Fixed

- Sign in with Apple: a `.p8` key whose line breaks were lost on the way in (pasted into a one-line field, spaces,
  `\r\n` or literal `\n` instead of line feeds) failed to sign the client secret. The key is now rebuilt as a clean
  PEM before it is used, and a bare base64 body without the BEGIN / END lines is accepted too. New
  `ApplePrivateKey::error()` returns a clear message (never the key) for hosts to show as a form error when the key
  still cannot be used, and `ApplePrivateKey::normalise()` gives the clean PEM to store. A value that is not a PEM
  key (for example a `file://` path) is now refused: paste the key itself.

## [2.16.3] - 2026-12-31

### Fixed

- SAML: checking a very large response could take very long. The time now follows the size of the response.

## [2.16.2] - 2026-12-30

### Fixed

- The container compiles when credential health is on in several bundles. The extension registered
  `CredentialHealthReporterInterface` (of nowo-tech/credential-health-contract) for autoconfiguration, and Symfony
  accepts that from one extension only (`merge() does not support merging autoconfiguration for the same
  class/interface`). A compiler pass now does it, and adds the tag only when it is missing. Autoconfigured reporters
  get the tag as before.
- Credential health: on MySQL / MariaDB the outcomes are committed also when an init command of the application
  (`SET autocommit=0`) turns the server session's autocommit off.
- Credential health: with a primary / replica connection the recorder reads and writes the outcomes on the primary,
  through a plain connection to it, so its decision never comes from a replica that lags. The report still reads through
  the application's connection and follows its rules.
- Credential health: the recorder runs nothing through the application's connection to a database server, whose state and
  errors stay the application's. The native connections are compared, then the session ids read on them (one that cannot
  be read counts as not checked), and on PostgreSQL the outcomes use a connection of their own outside a transaction too.
- Credential health on PostgreSQL: when several schemas have the credential table, an outcome is stored in the schema that
  the application's session uses (`SET search_path`, `SET ROLE`), also inside a transaction. When it cannot be told, the
  outcome is not written.
- Credential health: a session that is not checked and has a transaction open is left alone; the outcome is not written.
  An outcome that is not written for one of these reasons is logged at `notice` once per process, then at `debug`.
- `SocialCredentialSecretExpiryType`: the "out of range" message is shown translated in the 7 languages instead of its
  key, also inside a form of the application. The same for the messages of the invitation, two-factor code, phone code and
  QR sign-in approval forms. A key that the application defines in its own `validators` catalogue still wins.

## [2.16.1] - 2026-12-28

### Fixed

- The isolated credential-health connection always commits its writes, whatever the host's auto_commit setting.

## [2.16.0] - 2026-12-28

### Added

- **Credential health (nowo-tech/credential-health-contract ^0.1).** AuthKit reports the health of its social / SSO
  credentials to the host and tells it at once when a provider says a secret expired. See
  [USAGE.md](USAGE.md#credential-health-2160) and [UPGRADING.md](UPGRADING.md#to-2160).
  - `SocialLoginCredential` gains an optional client secret expiry date (`setSecretExpiresAt()`, source typed or
    provider) and the last token exchange outcome (last success, last failure with category, status class and an
    allow-listed provider code, revocation date). Eight nullable columns on `auth_kit_social_credential`.
  - `Form\SocialCredentialSecretExpiryType`: the optional "Client secret expires on" date field for the host's
    credential edit form (between 2000-01-01 and 10 years ahead; labels in the 7 locales). It adds no access rule.
  - Both token-exchange call sites (`OAuth2Client::exchangeCode()`, `OidcClient`) record their outcome through
    `CredentialHealth\SocialCredentialOutcomeRecorder`: an outcome change is written at once, the same outcome at most
    once a minute (one plain read first; a write only when due). The writes never join the host's transaction: a
    connection of their own inside one and always on MySQL / MariaDB, never persistent and never the host's session.
    They wait at most 2 seconds for a row lock. An expired or revoked state stays until a success or a new secret; a
    success clears a revocation only when the exchange started after it. Only client-related
    failures are recorded (`invalid_client`, `unauthorized_client`, the Entra application codes, 401, 429, 5xx and no
    answer); anything else, such as `invalid_grant` or a provider's bad-code error, concerns the caller's request and
    is not recorded. Recording never makes a
    sign-in fail. These writes are left out of the commit count of AuthKit's own conflict answer (other conflict
    responders still count them).
  - A replaced client secret clears the recorded outcome on the row in the same flush
    (`CredentialHealth\SocialCredentialSecretChangeListener`).
  - Microsoft Entra ID `AADSTS7000222` (secret expired) and `AADSTS7000112` (application disabled) dispatch
    `CredentialRevokedEvent` once per transition, after the write, when an event dispatcher is available.
  - `CredentialHealth\SocialCredentialHealthReporter` (kit `auth-kit`, keys `social.<provider>.<id>`, `social.sso.<id>`
    for an enterprise SSO credential, instance level,
    tagged `nowo.credential_health_reporter`): one query per call, no outbound call, never a secret or the host-typed
    label.
  - Configuration `health.enabled` (default `true`), `health.manage_route` and `health.manage_route_parameter`.

### Development

- The SAML tests use the nowo-tech fork of `onelogin/php-saml` with `robrichards/xmlseclibs` 5.0.3 (require-dev only,
  temporary until onelogin ships xmlseclibs-5 support; PHP 8.2 skips them). See [CONTRIBUTING.md](CONTRIBUTING.md).

### Security

- SAML responses carrying an oversized inline RSA key value are refused before signature processing.

## [2.15.2] - 2026-12-25

### Fixed

- **Sign-in page layout (owner report from a phone in dark mode).** Templates, CSS and translations only; no sign-in
  logic changes.
  - One anatomy for every sign-in button (Google, GitHub, GitLab, LinkedIn, Microsoft, Slack, other OAuth / SSO
    providers, passkey, e-mail link, last method): the icon sits in a fixed-width leading slot, the label is centred
    on the whole button and stays on one line (ellipsis only as the last resort), every icon has the same 1.125rem box
    and the same gap, and every button is 44px tall. The passkey button, the e-mail-link button and an SSO provider
    without a brand mark get a generic decorative icon (`security/_provider_icon.html.twig`, `currentColor`).
  - Shorter passkey label in the 7 locales: "Use a passkey" (en), "Usar una llave de acceso" (es), "Passkey verwenden"
    (de), "Utiliser une clé d’accès" (fr), "Usa una passkey" (it), "Een passkey gebruiken" (nl), "Usar uma chave de
    acesso" (pt) (`webauthn.login.button`). Checked at 390px in en, es, de and fr: no label wraps or truncates.
  - "Use another method" is a quiet text link right under the remembered button: "Not you? Use another method" /
    "¿No eres tú? Usar otro método" in the 7 locales (`login.last_method.forget`). Same POST form, action and CSRF
    token.
  - "Forgot your password?" renders right after the password field, before "Remember me" (new block
    `nowo_auth_kit_forgot_password`), instead of after the provider list in the footer. The footer list (new block
    `nowo_auth_kit_footer_links`) leaves it out only when that block actually printed it (per-render marker from the new
    Twig function `nowo_auth_kit_render_marker()`), so a host override of the fields or the footer never loses it;
    `nowo_auth_kit_forgot_password_placement: footer` keeps the old placement.
  - Provider buttons carry `title` = their visible label, so a label cut by the ellipsis shows in full on hover.
  - Provider names keep the owner's casing (GitHub, GitLab, LinkedIn, Microsoft, Google) when the credential label is
    empty or only a re-cased provider key ("Github", "linkedin"): `View\ProviderBrandName`. Any other label is the
    host's own and is shown as written.
  - Dark theme: the reversed LinkedIn "in" bug is drawn at 0.875rem, so the filled white square carries the same visual
    weight as the reversed GitHub Invertocat instead of reading as a heavy tile. Both stay the owners' unmodified white
    artwork; Google, Microsoft, GitLab and Slack keep their full-colour marks.
  - The "Last used" hint uses the UiKit section-label style (0.75rem, semibold, uppercase, 0.04em tracking, muted).

## [2.15.1] - 2026-12-22

### Fixed

- **Symfony 8.2: `MfaTrustResolver` implements `isAuthenticatedRecently()` and `isAuthenticatedVeryRecently()`.** The
  two methods Symfony 8.2 adds to `AuthenticationTrustResolverInterface` (as `@method`) were missing, so a host on 8.2
  got two deprecations ("not implementing ... is deprecated") and `IS_AUTHENTICATED_RECENTLY` /
  `IS_AUTHENTICATED_VERY_RECENTLY` were denied with a third. A sign-in that waits for its second step is never recent;
  any other token is answered by the decorated resolver. A decorated resolver without the methods answers `false`, with
  the same deprecation Symfony triggers for it.

## [2.15.0] - 2026-12-22

### Added

- **The QR approve page shows the code of the computer, the time of its request, the account that approves and, when
  the host knows it, the place.** Both pages show the same short code (`K7M-P4X`, no look-alike characters) and the
  phone asks "Is this the code on your computer?". New template variables `public_code`, `requested_at`,
  `requested_seconds_ago` and `desktop_place`; the place comes from the new port
  `QrLogin\ChallengePlaceResolverInterface` (default: none, the line is left out). Translated in the seven shipped
  locales.
- `qr_login.approve_recent_sign_in` (seconds, default `0` = off): the maximum age of the sign-in that approves.
- `qr_login.sms_step_up.mode_provider` (service id, default none): the port
  `QrLogin\QrLoginSmsStepUpModeProviderInterface` answers when an approval asks for the SMS code (`always`,
  `untrusted_device`, `never`) from a setting of the running instance; it is read again when the approval is submitted.
  New template variables `sms_step_up_condition` and `sms_step_up_required`.
- `phone_verification.rate_limit.step_up_per_user`, `step_up_per_number` and `step_up_per_ip`: limits of the QR sign-in
  codes, the same as the verification's when unset.

### Changed

- **The QR approve page needs `IS_AUTHENTICATED_FULLY`**, for the page, the SMS code and the approval. The sign-in page
  returns to it. Denying needs a signed-in session.
- **`IS_AUTHENTICATED_FULLY` and `IS_AUTHENTICATED_REMEMBERED` mean a sign-in with its second step done**, on
  `mfa.allowed_routes` too ([MFA.md](MFA.md#security-checks-while-the-second-step-is-pending)).
- **A recent sign-in is one with a password, passkey, link, provider or second step.** A QR sign-in asks for one of them
  before the pages with a `recent_sign_in` limit let it change something.
- The approve address of a QR sign-in works only in the profile that created it.
- **SMS send limits stop at the first refusal**, in the order account, address, number, and the QR sign-in codes have
  their own counters, apart from the phone verification.
- **`qr_login.sms_step_up.max_attempts` counts the wrong codes of the whole sign-in request**, over every code sent for
  it.
- `qr_login.approve_rate_limit` counts submissions of the approve page, not page views.
- The public code of a QR challenge is `XXX-XXX` instead of eight hexadecimal digits (same column, no schema change), and
  the computer page asks to compare it instead of to enter it.

### Fixed

- "Sign in again" on the phone page opens the sign-in form for a session that is already signed in, and the password
  reset is reachable from there.
- `docs/QR-LOGIN.md` named the wrong default of `qr_login.approve_requires`: it is `session`.

## [2.14.3] - 2026-12-20

### Changed

- Rector findings on `QrLoginApproveController`, `PhoneVerificationController` and `PhoneVerificationClearedEvent`
  (explicit `instanceof` checks, a redundant docblock and a default argument); no behaviour change.

### Fixed

- **Env values without a default no longer fail the container build on more keys.** As for `webauthn` in 2.14.2, the
  format checks of `mfa.required_roles` entries, `phone_verification.hash_secret`, `invitations.roles` entries and
  `invitations.registration_role`, `password_reset.token_field` / `token_expires_field` / `password_field`, the
  `http_client` deadlines (max_duration not below timeout) and `oidc.allowed_algorithms` moved from the configuration
  tree to the extension and skip a value that is or contains an env placeholder: the tree checked the empty fixture
  Symfony validates env values with (or the `env()` default only). Literal and `%parameter%` values are checked as
  before, with the same messages and paths. An env `http_client.timeout` / `max_duration` is no longer cast to `0.0`
  at build time. At run time the deadlines stay clamped, the OIDC allow-list is still refused unless it is a non-empty
  subset of the supported algorithms, and a `password_reset.token_field` that is not a property name is refused
  before it reaches DQL.

### Security

- **An empty `mfa.hash_secret` or `multi_account.hash_secret` is refused** (audit ZNL-I4). A literal empty value fails
  the build (as for `webauthn` and `phone_verification`); an env value is accepted at build time and, when it
  resolves to an empty string, refused at run time with an error log: MFA enrolment and new recovery codes are
  refused ("mfa.flash.unavailable"), recovery codes are not accepted and no browser is trusted (the authenticator code
  keeps working, so the second step stays required); the account switcher is off for the profile. An empty HMAC key
  would make the stored recovery-code, device and vault token hashes computable. A literal value that is not a string
  (a YAML integer) also fails the build.
- **The vault clean-up keeps running while an empty `multi_account.hash_secret` turns the switcher off** (audit
  ZNP-L1). A sign-out ends every account of the browser (whatever `logout_scope`), revoked or deleted sessions remove
  the user from every switcher, the personal-data eraser erases the vault rows and a failed social sign-in leaves the
  browser's switcher; only the switcher and parking are off. New `ProfileSettings::multiAccountConfigured()` (the raw
  `enabled` flag).
- **An env `mfa.required_roles` entry that is not a role name is logged** (audit ZNP-L2). An entry that resolves to
  `""` or to a name that is not `ROLE_*` is skipped with an error log naming the profile and the value; the other
  entries and the `mfa.policy` service still apply. It is not turned into "MFA for everyone", which would force every
  user to enrol and lock them out after the grace period because of one wrong variable.

## [2.14.2] - 2026-12-20

### Fixed

- **2.14.1 regression: env placeholders in webauthn config broke container build.** The build-time rename-dialog mark
  (2.14.1, audit ZNH-I3) resolved the whole raw `webauthn` block through the container's parameter bag, which
  registered its `%env()%` placeholders at prepend time; the processed configuration then did not recognise them. A
  host with `webauthn.rp_id: '%env(WEBAUTHN_RP_ID)%'` got `Invalid webauthn.rp_id "%env(WEBAUTHN_RP_ID)%"` (debug) or
  "Incompatible use of dynamic environment variables" (non-debug). Only `mode`, `rename_dialog.direct_get`,
  `rename_dialog.dialog_id` and the `rename` / `account` route names are now resolved, on a copy of the parameters
  without the `env()` ones; a value that is, contains or resolves to an `%env()%` value adds no mark and is kept as
  written. The rest of the block is never touched.
- **Env values of `webauthn.rp_id`, `allowed_origins`, `hash_secret` and `rename_dialog.dialog_id` are no longer
  checked at build time.** Their format checks moved from the configuration tree to the extension and skip a value
  that is or contains an env placeholder: Symfony validates env values with an empty fixture (or the `env()` default),
  so an env value without a default failed the build. Literal and `%parameter%` values are checked as before, with
  the same messages. At run time the relying party resolver still refuses an invalid RP id and ignores an invalid
  origin.
- **An env `webauthn.hash_secret` that resolves to an empty string refuses passkey registration** (audit ZNL-L1). An
  empty HMAC key would make the user handles of new passkeys predictable. The registration options and the finish
  step answer like the other configuration refusals ("Passkeys are not available right now", reason
  `relying_party`), and an error is logged. Signing in with a registered passkey keeps working.
- **An env `webauthn.rp_id` that resolves to an empty string disables passkeys** (audit ZNL-L2). It no longer falls
  back to the request host: every ceremony is refused (`relying_party`) and an error is logged, like an invalid RP id.
  `null` (unset) still means the request host.

## [2.14.1] - 2026-12-19

### Fixed

- **Passkey rename answers are never stored** (audit ZNH-I1). The `303` back to the account page and the `403` / `404`
  refusals of `nowo_auth_kit_webauthn_rename` are now `no-store, private`, like its form and dialog answers. So are
  the impersonation `403` and the "passkeys not enabled" `404` of every passkey account route (audit ZNK-I1).
- **`webauthn.rename_dialog.direct_get` resolves parameters** (audit ZNH-I3). `%parameter%` placeholders in `mode`,
  `rename_dialog.direct_get`, `rename_dialog.dialog_id` and the `rename` / `account` route names are resolved before the
  UiKit `direct_get` mark is added; before, a parameter silently added no mark. `%env()%` values still add none (they
  are only known at run time; documented).
- **A plain-name last sign-in method cookie is expired on HTTPS** (audit ZMW-v-I1). With `host_prefix` on, the sign-in
  page and the sign-in response now expire a plain `<cookie_name>` cookie (never read on HTTPS) also while consent is
  given, so it does not stay in the browser.

### Documentation

- Last sign-in method: serve the sign-in page over HTTPS only (HSTS), and keep `cookie_name` without `__Host-` while
  `host_prefix` handles it (audit ZMW-v-I2). The consent hook is asked on every sign-in page that carries the cookie,
  so it must stay cheap and side-effect free; the `LastLoginMethodConsentInterface` docblock now says so (audit
  ZMW-v-I3).
- Passkeys: what the rename route answers to a remember-me session (sent to sign in), and that `direct_get` needs
  literal or parameter values.

### Tests

- The rename route refuses a remember-me session (redirect to sign in, name unchanged; audit ZNH-I2) and refuses one
  passkey's form token for another passkey (audit ZNH-I4).
- The plain-cookie expiry skips a `__Host-` base name and carries `Path=/`, no Domain, `Secure`, `HttpOnly` and
  `SameSite=Lax` (audit ZNK-I3). A plain cookie planted with a narrower `Path` is not cleared, and is never read on
  HTTPS (documented, audit ZNK-I2).

## [2.14.0] - 2026-12-19

### Added

- **Passkey Rename as a dialog loaded on demand** (AK-PASSKEY-RENAME). `nowo_auth_kit_webauthn_rename` (path and name
  unchanged) also answers `GET`: the rename form alone for a UiKit remote dialog request (`X-Nowo-Dialog: 1`; template
  `web_ui.templates.webauthn_rename_dialog`, context `form`, `passkey`, `dialog`), else a small page with the same form
  (`web_ui.templates.webauthn_rename`, block `nowo_auth_kit_webauthn_rename_before`), `private, no-store` with
  `Vary: X-Nowo-Dialog`. A dialog POST answers `204` + `X-Nowo-Redirect` to the account page (flash kept) and `422` with
  the form and its errors for an invalid name; the actions row (UiKit `form_actions`) is moved into the dialog footer,
  *Cancel* first and *Save* as the one primary (`webauthn.rename_dialog.actions_order` forces an order).
- `webauthn.rename_dialog.inline_forms` (default `true`, the 2.13 page): `false` stops building one rename form per
  passkey on the account page; the bundled page then links each Rename to the dialog route, opened in one
  `remote_form_dialog` (`webauthn.rename_dialog.dialog_id`). The account page also gets `webauthn_rename_urls` and
  `webauthn_rename_dialog_id`.
- `webauthn.rename_dialog.direct_get` (default `false`): marks each enabled profile's rename route in
  `nowo_ui_kit.remote_dialog.direct_get` with the account page as its owning page, so the rename URL opened directly
  lands on the account page with the dialog open.
- Translations `webauthn.rename.{title,intro,submit,cancel}` in every locale.

### Changed

- The rename route checks that the passkey is one of the user's own before anything else, for `GET` and `POST`: an
  unknown id or another account's id answers `404` (it was `403` for a forged token and a warning flash for a stale
  form). Removing a passkey is unchanged.
- An invalid name on the rename `POST` (empty, too long) answers `422` with the form and its errors instead of `403`;
  a forged or missing CSRF token is still `403`.
- Requires `nowo-tech/ui-kit-bundle` `^2.73` (was `^2.26`): remote dialog responder, `form_actions` partial and
  `remote_dialog.direct_get`.

## [2.13.0] - 2026-12-18

### Added

- **Brand marks for GitLab, LinkedIn and Slack, and dark-theme marks** (AK-LOGIN-METHODS). The OpenID Connect presets
  `gitlab`, `linkedin` and `slack` now carry their official mark, unmodified from the owners' own sources
  ([BRAND-MARKS.md](BRAND-MARKS.md)); Apple stays host-supplied. `social_login.provider_marks.<provider>.path_dark`
  gives a mark a second file for the dark theme; GitHub (white Invertocat) and LinkedIn (reversed bug) ship one, so every
  built-in mark renders without a white tile in both themes. `on_white` keeps working.
- **Collapsible sign-in alternatives** (`login.alternatives: inline | collapsed`, default `inline`). `collapsed` keeps
  the identifier, password, remember me, submit and *Forgot password?* in view and puts passkey, organization / SSO,
  social, magic link and QR into one native `<details>` (*More ways to sign in*, all locales), without JavaScript,
  keyboard-operable, open when one of those methods just failed; its height animation honours reduced motion.
- **Last sign-in method** (`login.last_method`, off by default): a preference cookie holding only the method key
  (`password`, `passkey`, `magic_link`, `social:<provider>`, `sso:<key>`), `HttpOnly`, `SameSite=Lax`, `Secure` on
  HTTPS, 180 days by default, written after form login, passkey, magic link, social and enterprise OIDC sign-ins, and
  with two-step verification only once it completes (an abandoned second step keeps nothing). SAML sign-ins and
  invitations, also those accepted with a social provider, write nothing (audit ZMW-I1, I3). On HTTPS it is named
  `__Host-nowo_auth_kit_last_method` and only that name is trusted, so a sibling sub-domain cannot plant it
  (`login.last_method.host_prefix`, default on; audit ZMW-L1). Written and read only while the host's
  `Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface` (`login.last_method.consent`) allows it; without
  one, never; when it says no, the sign-in page and the sign-in response expire it (audit ZMW-L2). The sign-in page
  validates it against the methods it offers and shows that method after the form as a secondary button with a *Last
  used* hint, never above the submit (audit ZMW-I4); *Use another method* (CSRF POST) removes it; sign-out keeps it.
- `AuthRequestContext::cookie()`.

### Changed

- Dark theme: the built-in GitHub mark is the white Invertocat directly on the button (no white tile), and the
  Microsoft symbol drops its tile in the dark theme (`on_white: auto`). The light theme is unchanged. To keep the
  previous tile, see [UPGRADING.md](UPGRADING.md#to-2130).
- Microsoft: a consumer-tenant (`9188040d-6c67-4c5b-b112-36a304b66dad`) ID token is verified only with a key whose
  `issuer` is `https://login.microsoftonline.com/9188040d-6c67-4c5b-b112-36a304b66dad/v2.0` written out (audit ZMV-v,
  I1). A work key's `{tenantid}` issuer, which the consumer `tid` would fill in, and a key without `issuer` no longer
  sign one; the address then stays unverified. `IdTokenValidator::validate()` takes an optional `$requiredKeyIssuer`.
- Clarified from 2.12.2 (audit ZMV-v, I3): the JWK `issuer` scoping applies to every OpenID Connect provider, not only
  Microsoft, so a provider whose keys name an `issuer` that is not byte-identical to its discovered issuer (another
  host spelling, a trailing slash) now fails the sign-in with `signature`.

## [2.12.2] - 2026-12-18

### Fixed

- **ID token signing keys are bound to their own issuer** (audit ZMV-L1). A JWK that names an `issuer` now verifies
  only tokens of that issuer (a `{tenantid}` placeholder is replaced by the token's `tid`), so the consumer-only keys
  of Microsoft's multi-tenant key set never sign a work account's token. Keys without `issuer` (Google and most
  providers) are unchanged.
- **Microsoft B2B guests are never verified by `xms_edov`** (audit ZMV-L2). A guest token (optional claim `acct` 1, or
  an `idp` other than `iss`) leaves the address not verified, so a guest cannot link an existing account by e-mail:
  the resource tenant's administrator can edit a guest's address. Guests only appear with a tenant-specific authorize
  URL; the default `common` endpoints are unaffected. The consumer tenant has no guests and is decided by `tid` alone.
- A Microsoft ID token that does not validate is now logged as a warning with its reason only (never the token or its
  claims); the address stays unverified as before. The userinfo subject is looked up in the same order as the profile
  id (`id`, `sub`, `oid`).

### Documentation

- Microsoft sign-in: `xms_edov` proves the tenant verified the address's domain, so that tenant can link any local
  `*@domain` account (`link_existing_account: deny` prevents it); adding `xms_edov` through the application manifest
  (`optionalClaims.idToken: [{"name": "xms_edov"}]`) or Microsoft Graph; personal-account addresses are "verified by
  Microsoft".

## [2.12.1] - 2026-12-18

### Fixed

- **Microsoft sign-in can link an existing account again, safely** (AK-MS-VERIFIED). Microsoft's userinfo never sends
  `email_verified`, so with `require_verified_email: true` (the default) every Microsoft sign-in was refused when it had
  to link an existing account by e-mail. The built-in `microsoft` provider now sends a `nonce` and validates the ID token
  of the token response (signature with Microsoft's key set, `iss` of the token's own `tid`, `aud`, `exp` / `iat`,
  nonce); the address is the token's `email` claim and is verified only with `xms_edov: true` (JSON boolean) or from
  the consumer tenant `9188040d-6c67-4c5b-b112-36a304b66dad`. Work and school accounts without `xms_edov` stay
  refused (their `email` is administrator-editable); userinfo's `email_verified` and a user principal name are never
  trusted; a token about another subject, or with another address than userinfo, fails the sign-in; no ID token or one
  that does not validate leaves the address unverified. Existing links and `create_user_if_missing` are unchanged. Add
  the `xms_edov` optional ID token claim in the Entra application registration to link work accounts: see
  [SOCIAL-LOGIN.md](SOCIAL-LOGIN.md#microsoft-verified-e-mail-through-the-id-token).

## [2.12.0] - 2026-12-16

### Added

- **Phone verification by SMS code** (2.12.0, `profiles.<name>.phone_verification`, off by default): the signed-in
  user verifies the number read through `qr_login.phone_field` on `/account/phone` (send and confirm routes, POST +
  CSRF); success sets `qr_login.phone_verified_field`, which QR sign-in requires. 6-digit codes from `random_int()`,
  stored as HMAC-SHA256 (`hash_secret`, `%kernel.secret%` by default), TTL 600 s, 5 attempts, one live code per
  account, bound to the session and to the exact number; resend cooldown; recent sign-in (or password confirmation,
  or the host's `reauth_route`) required; send limits per account, per number and per IP plus optional named Symfony
  limiters; OtpInput boxes (`otp_input.phone_verification_code`); works without JavaScript.
- `PhoneVerification\PhoneVerificationNotifierInterface` port (nowo-tech/sms-kit-bundle ^2.1 implements it); the
  default `NullPhoneVerificationNotifier` keeps the feature unavailable (routes answer 404).
- **QR approve SMS step-up**: `qr_login.approve_requires: sms_code` with `sms_step_up.condition` (`always` |
  `untrusted_device`) and `sms_step_up.max_attempts` (3): the approve page sends a code to the verified number;
  wrong codes beyond the limit deny the challenge; the code never outlives the challenge; without a notifier the
  approval is refused, never skipped.
- A flush that changes the number clears `phone_verified_field` in the same UPDATE, whatever else it sets
  (`PhoneNumberChangeListener`); `PhoneVerificationManager::clear()` for an admin *Clear verification*.
- A verification is written with a conditional UPDATE on the number the code was sent to: a confirm racing a number
  change never leaves the new number verified (tested with two connections on MySQL, MariaDB and PostgreSQL).
- `PhoneVerification\PhoneNumberCanonicalizerInterface` port: codes are sent to, limited on and bound to the
  canonical E.164 number (default: whitespace stripped; nowo-tech/sms-kit-bundle ^2.1 provides libphonenumber).
- An account with a second factor (MFA) never confirms its password alone on the page: it signs in again.
- Clicks inside the resend cooldown do not use up the hourly send windows; the stored code items always carry their
  deadline (the code's end or the cooldown's end).
- Events `PhoneVerificationCodeSentEvent`, `PhoneVerifiedEvent`, `PhoneVerificationFailedEvent`,
  `PhoneVerificationClearedEvent`; masked numbers (`+34 ••• •• 12`) in every log and event payload; the code is never
  logged.
- Translations of the page, the flashes and the step-up in en, es, fr, de, it, pt and nl.

### Changed

- symfony/lock and form CSRF protection are also required by profiles with `phone_verification.enabled` (the build
  fails without a `lock.factory` or without `framework.form.csrf_protection`). `symfony/rate-limiter` is suggested for `phone_verification.limiters`.

## [2.11.0] - 2026-12-14

### Added

- Runtime settings through a provider port (REQ-RUNTIME-004): `Settings\AuthKitConfigProviderInterface` serves ten
  operational values (`http_client.timeout` / `max_duration`, `password_reset.token_ttl`, `qr_login.challenge_ttl` /
  `poll_interval_ms`, `invitations.ttl_days` / `purge_after_days` / `mail.from`, `mfa.issuer`,
  `mfa.recovery_codes.low_warning`) and every consumer asks it on each use, so a value changed in the database applies
  to the next request with no container rebuild (worker-safe). Default `ConfiguredAuthKitConfigProvider` keeps the 2.10
  behaviour; `runtime_settings.source: instance_settings` serves the `auth_kit` section of
  nowo-tech/instance-settings-bundle (^1.25, optional) over the configuration; a host may alias the port to its own
  provider. `AuthKitConfig` validates and clamps every value, and the invitation purge fails closed (deletes nothing,
  exit code 1) when the purge age is invalid or unreadable.
- `Settings\AuthKitSettings::SETTINGS` / `settings()` / `runtimeKeys()` and the table in docs/CONFIGURATION.md declare
  every env-style setting with its type, default, secret and env-only flags. Security controls (rate limits, attempt
  budgets, token entropy, magic-link lifetimes, MFA / passkey / SAML / OIDC checks, `absolute_url.base_uri`, signing
  keys) are env-only and never read from the database (docs/SECURITY.md).
- `MfaManager::issuer()`; `QrLoginChallengeManager::create()` also returns `ttl`, so the desktop cookie and the
  challenge use the same lifetime.

### Fixed

- Password reset by code: the attempt window now covers the stored credential's remaining lifetime (`expires - now`,
  never below the configured `token_ttl`). Before, lowering the runtime `token_ttl` after a code was issued with a
  longer one shortened the window, so the `max_code_attempts` budget was refilled several times during the code's life
  (both `user_entity` and `table` storage; unreleased, found by the ZJN audit).
- `invitations.mail.from` and `mfa.issuer` refuse invalid UTF-8 and Unicode format, line- and paragraph-separator
  characters (bidi override, zero-width space, U+2028 / U+2029) and C1 controls, not only ASCII controls.

## [2.10.1] - 2026-12-14

### Fixed

- Form login on the bare twin (`POST /login`, route `nowo_auth_kit_login_unlocalized`) with `locale.in_path: both` +
  `unlocalized: serve` and the firewall `check_path` on the canonical `nowo_auth_kit_login`: the request reached the
  login page (200) instead of the authenticator. On Symfony 7.4.26 and 8.2.1, `HttpUtils` only accepts a route name
  that designates the matched route, so a POST to the unlocalized twin is no longer recognised as the check path.
  AuthKit now decorates `security.http_utils` so a firewall path naming an
  AuthKit profile route also matches exactly its bare twin in that mode, on every Symfony version (`/login` and every
  `/{_locale}/login` authenticate).
  CSRF, throttling and remember-me are unchanged (they stay in the authenticators); no host configuration change.

### Changed

- Dependency updates (2026-12). A failed social sign-in now also drops the remember-me cookies that Symfony 7.4.26+ lists in the request, so no live cookie of the rolled-back account leaves.
- Demo: Symfony 8.2.

## [2.10.0] - 2026-11-29

Planned as **2.10.0** (minor: SAML 2.0 Service Provider sign-in, opt-in). One new table, no BC break: nothing changes
until a profile sets `saml.mode: enabled` and a provider row exists. See [SAML.md](SAML.md).

### Added

- **SAML 2.0 SP sign-in, SP-initiated only** (`profiles.<name>.saml`, `mode: disabled` by default; requires
  `onelogin/php-saml` `^4.6`, now in `suggest`, with `conflict <4.6`). Routes `nowo_auth_kit_saml_login_start`
  (`GET /login/saml/{provider}`, optional `login_hint`), `nowo_auth_kit_saml_acs` (`POST /login/saml/{provider}/acs`,
  HTTP-POST binding, relayed same-site before the session is read) and `nowo_auth_kit_saml_metadata`
  (`GET /saml/{provider}/metadata`), never localized. Keys `clock_skew` (0-180 s, default 60), `request_lifetime`
  (60-3600 s, default 600), `start_rate_limit` / `start_rate_window`, `routes.*`.
- **Entity `SamlProvider`** (table `auth_kit_saml_provider`, attribute and XML mapping, SQL scripts for MySQL, MariaDB,
  PostgreSQL and SQLite in `src/Resources/sql/saml/`) and `SamlProviderRepository` (`findOneByProvider()`,
  `findByScope()`): one row per identity provider with a host `scope`, the IdP entity id and HTTP-Redirect SSO URL, two
  accepted IdP signing certificates in plain with their SHA-256 and validity dates, the SP key pair in two encrypted slots
  (current, next) with their certificates' expiry in plain columns, the requested NameID format, the attribute mapping
  (`subject`, `email`, `first_name`, `last_name`, `display_name`, `groups`), `email_verified`, `want_encrypted_assertions`,
  `link_existing_account` and an MFA first-factor policy (`exempt_when_authn_context` with accepted
  `AuthnContextClassRef` values). New rows are disabled.
- **Response checks**: onelogin strict mode plus AuthKit's own exact checks (signature on the Response or the Assertion
  always required, one assertion, no SHA-1, `InResponseTo` bound to the session's single-use pending request,
  Destination, Recipient, Audience, Issuer, times with `clock_skew`); encrypted assertions accepted with the current or
  the next SP key. Refusals carry a reason code, are logged without assertion data and are dispatched as
  `Saml\Event\SamlResponseRejectedEvent`.
- **The social pipeline for SAML identities** (`saml:<provider>`): `SocialAccountLinker` (the row's
  `link_existing_account`; no row: `deny`), host `SocialCallbackStepInterface` steps, `SocialLoginTestHandlerInterface`
  through `Saml\SamlTestStart`, MFA first-factor rule, rollback guard and the 409 conflict answers.
  `SocialUserProfile::$samlAssertion` (new optional last constructor argument) carries the checked assertion to host
  handlers; it is never stored.
- **Helpers**: `Saml\SamlSpKeyGenerator` (RSA 3072 self-signed pairs), `Saml\SamlIdpMetadataImporter` (entity id, SSO URL
  and two signing certificates from IdP metadata XML), `Saml\SamlSpMetadata`; `SamlProvider::setNextSpKeyPair()` /
  `promoteNextSpKeyPair()` for rotation; `SocialLoginTestException::REASON_SAML_DISABLED`.
- **Hardening of the review** (before release): `want_assertions_signed` and `require_persistent_subject` row flags; a
  NameID of another format than the row's `name_id_format` is never the subject; identity attributes with several
  values are refused; SHA-1 is refused in signatures only (OAEP SHA-1 mask digests accepted); CBC-encrypted assertions
  only inside a Response with exactly one signature, which onelogin verifies before it decrypts (audit ZEG-L1: two
  Response signatures no longer pass; ZEG-L2: a CBC `EncryptionMethod` nested under `EncryptedData` is found too, and
  onelogin's own `allowCBCEncryption` policy is off for any other document); IdP certificates RSA ≥ 2048 only; `Saml\SamlIssuerGuard` locks the IdP entity id while
  `saml:<key>` links exist (flush and metadata import); `SamlIdpMetadataImporter::parse()` dry run returning
  `Saml\SamlIdpMetadata` (duplicates merged, more than two certificates refused); `force_authn=1` / `forceAuthn`;
  the refusal code on the request (`_nowo_auth_kit_saml_failure`) before a host `handleFailure()`; a SAML profile
  requires symfony/lock and, outside `test`, a claim pool that is not in process memory.
- `EnterpriseSecretEncryptionGuard` also refuses to write a SAML provider row with an SP private key when
  nowo-tech/doctrine-encrypt-bundle does not encrypt on that manager
  (`EnterpriseSecretNotEncryptedException::forSamlProvider()`).
- PHP 8.6 support: `composer.json` allows `>=8.2 <8.7`; CI runs a PHP 8.6 cell and a Symfony 8.2 cell (stable Symfony 8.2.0).
- Symfony 8.2 authentication proofs on `MfaPendingToken`: `getAuthenticationProofs()` returns none while the sign-in is
  pending (the token never satisfies `IS_AUTHENTICATED_RECENTLY`), `setAuthenticationProofs()` keeps the first
  factor's proof on the wrapped token, and the second step records `otp` (TOTP), `hwk` (passkey) and `mfa` on the
  restored token. Implementing both methods removes the Symfony 8.2 deprecation for tokens without them. On Symfony
  7.4 to 8.1 nothing changes.

### Changed

- `doctrine.register_mapping: auto` also maps the entities for a profile with `saml.mode: enabled`.

## [2.9.0] - 2026-11-27

Planned as **2.9.0** (minor: one test-only option, plus a fix). No BC break, nothing for hosts to do.

### Added

- **`oidc.trusted_private_hosts` (test environment only).** A list of exact host names (default `[]`) whose private or
  loopback addresses the OpenID Connect fetches (discovery, JWKS, token, userinfo) accept, for a simulated identity
  provider container in end-to-end tests. Until now such a host was always refused by the SSRF guard. Safeguards: the
  option is honoured only when `kernel.environment` is `test`, and a non-empty list makes the container fail to compile
  in any other environment; entries are exact host names compared case-insensitively (wildcards, IP addresses and
  ranges, ports are refused); known cloud metadata addresses stay refused (`169.254.0.0/16`, `fd00:ec2::254`,
  `fd20:ce::254`, `fd00:c1::a9fe:a9fe`), as does every other reserved range, even for a listed host; the options service
  re-checks `%kernel.environment%` before applying the list; IP literals are never exempt; HTTPS, pinning and no-redirects are
  unchanged; each use is logged at debug. New `PublicIpChecker::isTrustablePrivate()` / `isMetadata()`;
  `OidcHttpClient` takes an optional logger. See [CONFIGURATION.md](CONFIGURATION.md#openid-connect-providers-oidc).

### Fixed

- **Reading a social credential or a linked social account no longer leaves the unit of work dirty.**
  nowo-tech/doctrine-encrypt-bundle writes an `#[Encrypted]` property through its setter when there is one (its
  default `property_access: auto`): the decrypted value after a load and after a flush, the stored ciphertext before a
  flush. `SocialLoginCredential::setClientSecret()` and `SocialLoginAccount::setAccessToken()` / `setRefreshToken()`
  stamped `updatedAt` on every call, so a row whose secret or token is stored encrypted was scheduled for update right
  after it was read (for example `SocialLoginCredentialRepository::findOneByProvider()` followed only by getters): a
  host transaction runner refusing a dirty unit of work refused the request, and any later flush of that entity
  manager wrote a spurious `UPDATE … SET updated_at` (the column then showed the last read, not the last change).
  Nothing else was written: the stored ciphertext, the secret and the tokens were never changed. These three setters
  now stamp `updatedAt` only on a real value change, never for the encryption layer swapping the stored form in or
  out (new internal `Doctrine\EncryptedFieldWrite`). A value is always written; only a value that itself ends with the
  encryption marker `<ENC>` (written and encrypted as usual) leaves `updated_at` at its previous time. `MfaCredential` (no setter for its secret) was not affected,
  and AuthKit has no secret migration on read. Rows with a plain (unencrypted) secret were never affected. Worker
  safe; the host entity manager is never cleared, reset or closed.

## [2.8.0] - 2026-11-27

Planned as **2.8.0** (minor, Beacon spec 221 items 5 and 6: RP-initiated logout and enterprise client secrets fail
closed; clearer per-mode passkey state texts). One nullable column, no BC break for credentials without `enterprise_sso` or without a client secret.

### Added

- **OpenID Connect RP-Initiated Logout 1.0.** Per credential, opt-in: `SocialLoginCredential::setRpInitiatedLogout(?bool)`
  / `isRpInitiatedLogout()` (column `rp_initiated_logout BOOLEAN NULL`; null or false = local sign-out only, as before).
  After a sign-in with such an OIDC credential, the session keeps a hint (`SocialLogin\Oidc\RpLogoutSession`, sealed
  with XChaCha20-Poly1305 under a key derived from `kernel.secret`, never logged): the provider key and client id, the
  signed-in user, the provider's `end_session_endpoint` and the ID token (at most 8 KiB, else `client_id` only). On
  sign-out `EventSubscriber\RpInitiatedLogoutSubscriber` (firewall `LogoutEvent`, priority 16: after the default target
  and the multi-account sign-out, before the session is invalidated) replaces the redirect with one to the `end_session_endpoint` with `id_token_hint`,
  `client_id` and `post_logout_redirect_uri`. Deny by default: the hint is removed first and any doubt keeps the plain
  local sign-out (no user, another user, credential gone / disabled / opted out / other client id, endpoint no longer
  passing the rule below, a sign-out answered with something else than a redirect, any error, logged by class only). No outbound
  request at sign-out; the local sign-out always completes, so a provider that is down only affects the page the
  browser lands on. A host callback handler that signs the user in gets the same; one that signs nobody in (a linking
  step) keeps no new hint, so a user signed in later after the host's linking challenge gets a local-only sign-out.
  Keeping the hint never breaks a completed sign-in: any failure (an identifier that is not UTF-8, a cache error) keeps
  no hint and logs the exception class (audit ZDC-L2).
- **`social_login.rp_logout.post_logout_redirect_uris`** (per profile, default `[]`): allow-list of same-origin paths or
  absolute http(s) URLs (no credentials, fragment, `//host` or backslash; checked at build time). The sign-out's own
  target when listed, else the first entry, else none. Never taken from the request.
- **`end_session_endpoint` from discovery.** `OidcProviderMetadata::$endSessionEndpoint` (new optional last constructor
  argument) and `OidcClient::endSessionEndpoint(SocialLoginCredential): ?string` (never throws). The endpoint must
  pass `SocialLogin\Oidc\EndSessionEndpointRule` (audit ZDC-L1), at discovery and again at sign-out: HTTPS, at most
  2048 characters, no credentials, fragment, control characters, white space or `"<>\^`{|}`, a host name with at least
  two labels, or an IP literal only in canonical form and public (no `127.1`, `0x7f.0.0.1`, `[::1]`, `intranet`). An
  absent or unsafe one is dropped (null), so the discovery of a provider that worked in 2.7.0 never fails because of it. The
  discovery cache key changes (`nowo_auth_kit.oidc.metadata.v2.`): each issuer is fetched once more after the upgrade.

- **Per-mode passkey state texts.** `webauthn/_ceremony.html.twig` reads `webauthn.<mode>.state.<state>` first and
  falls back to `webauthn.state.<state>` (no BC break; a host can override one mode). New keys in the 7 locales:
  `webauthn.login.state.cancelled` (en: "No passkey was used. If this device has no passkey for this site yet, sign in
  with your password and add one in your account's security settings. A passkey made on another site or server doesn't
  work here.") and `webauthn.mfa.state.cancelled` (use another verification method). Registration keeps
  `webauthn.state.cancelled`. A cancelled prompt and a device without a passkey stay indistinguishable (both
  `NotAllowedError`, by browser design), so one text covers both. No script change.

### Changed

- **Enterprise client secrets fail closed.** New `doctrine.require_enterprise_secret_encryption` (default `true`):
  `Doctrine\EnterpriseSecretEncryptionGuard` (`onFlush`) refuses to insert or update a credential with
  `enterprise_sso` true and a non-empty client secret unless nowo-tech/doctrine-encrypt-bundle's listener is registered
  on the entity manager being flushed and has an encryptor. It throws
  `Doctrine\EnterpriseSecretNotEncryptedException` (a `LogicException` naming the provider, never the secret) before
  the flush opens its transaction: nothing is written, the manager stays open. Consumer credentials and enterprise
  credentials without a secret are not affected. `false` is for tests and demos only.

### Documentation

- [SSO.md](SSO.md#rp-initiated-logout-280), [SECURITY.md](SECURITY.md#social-login-client-secrets),
  [CONFIGURATION.md](CONFIGURATION.md), [WEBAUTHN.md](WEBAUTHN.md#templates-and-the-script), [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md), UPGRADING (schema,
  fail-closed secrets, and audit ZCX-v-I1: after an admin deletes a NULL-issuer link row, the next sign-in links again
  by e-mail under the credential's policy; with `deny` the user needs the host's own re-link flow).

## [2.7.1] - 2026-11-27

### Fixed

- **A remember-me session no longer bounces to the dashboard from a page that needs a full sign-in.** A user signed
  in with "Remember me" whose session had expired is only `IS_AUTHENTICATED_REMEMBERED`. Opening a page guarded by
  `IS_AUTHENTICATED_FULLY` (the passkey and two-factor account pages, or any host page) sent them to the login page,
  which treated them as signed in and redirected them to `login_success_route` with no explanation. Now:
  - The login page (`LoginController`), the magic-link request page (`MagicLoginRequestController`) and the passkey
    sign-in endpoint (`WebauthnLoginController::assert()`) send only a **fully** authenticated user away. A
    remember-me session sees the form with the line "Confirm it's you to continue." (`login.reauthenticate`, 7
    locales; template variable `reauthenticate`), the response is `private, no-store`, and the target path the
    firewall saved is kept: a successful sign-in returns to the page that asked for it. A `_target_path` query
    parameter on the login page is saved as the target only for a remember-me session, only when it is a
    same-origin page the target policy allows (`LoginTargetPolicy::allows()`, also with `login_target` off), and as an
    absolute URL (no doubled base URL on sub-directory deployments). CSRF and rate limits are unchanged.
  - "Forgot your password?" on that form works: the reset pages (`ResetPasswordRequestController`,
    `ResetPasswordCodeController`, `ResetPasswordController`) send away only a fully authenticated user. "Create an
    account" is not offered on it (`registration_allowed` false); `/register` still sends any signed-in user away.
  - The passkey account page (`/account/webauthn`) renders its existing "sign in again" state for a remember-me
    session instead of a redirect (passkey list only, no forms, no Signal API data). Its link now goes to the login
    page with the account page as `_target_path` (`webauthn_sign_in_again_url`) instead of signing out; a stale full
    sign-in keeps the sign-out link. The options endpoint and every POST (add, rename, remove) still refuse the
    session.
  - The two-factor account page (`/account/security/mfa`) keeps refusing a remember-me session (DD-I1); the firewall
    now lands it on the login form, and the sign-in returns to the page.
  - Signing in as another account from that form follows the normal login semantics: the new token replaces the
    remembered one and the session id is migrated. The remembered account's remember-me cookie is cleared (Symfony
    already does it for form login and login links; the new `RememberedIdentitySwitchSubscriber` for `Security::login()`
    sign-ins: passkey, social / SSO, QR, registration, invitations), so the browser never falls back silently to it
    when the new session expires (documented in
    [LOGIN-TARGET.md](LOGIN-TARGET.md#remember-me-sessions-and-full-sign-in-pages)).
- `AuthPageFactory::create()` takes an optional `intro` translation key (trailing argument, default unchanged).

## [2.7.0] - 2026-11-27

Planned as **2.7.0** (minor, Beacon spec 221 blocks 0 + A: enterprise OpenID Connect per organization). Four nullable
columns, no BC break: null keeps the 2.6.0 behaviour.

### Added

- **Unlisted credentials.** `SocialLoginCredential::setListed(?bool)` / `isListed()` (column `listed BOOLEAN NULL`,
  null = listed). An unlisted credential is never among `social_links` / `sso_links` nor on the invitation accept page;
  it starts by name through `nowo_auth_kit_social_login_start`.
- **`login_hint` on the start route.** `GET /login/social/{provider}?login_hint=<e-mail>` forwards the hint to the
  provider's authorization request (OAuth2 and OpenID Connect) when it is a plain dot-atom e-mail address (no quoted
  local part, no IP literal; `FILTER_VALIDATE_EMAIL` too) of at most 254 bytes without white space or control
  characters; anything else is dropped, never echoed (`SocialLogin\LoginHint`, audit ZCX-L1).
  `OAuth2Client::buildAuthorizeUrl()` and `OidcClient::begin()` take an optional trailing `?string $loginHint`.
- **`link_existing_account` per credential.** `setLinkExistingAccount(?string)` / `getLinkExistingAccount()` (column
  `link_existing_account VARCHAR(16) NULL`: `reset_password` | `deny` | `keep`, null = the profile's). **Set `deny` on
  every credential whose IdP you do not control:** NULL inherits `social_login.link_existing_account` (default
  `reset_password`), and an IdP run by a tenant can assert any verified e-mail, so with anything but `deny` it can take
  over any local account with that address (audit ZCX-M1). The linker reads it
  for every caller (new optional constructor argument `?SocialLoginCredentialRepository $credentials`). A stored value
  that is not a policy is read as `deny`. The invitation accept page skips a credential whose effective policy is `deny`
  (run-time counterpart of the KL-L3 build-time check, which stays for the profile value).
- **MFA first-factor policy per credential.** `setMfaFirstFactorPolicy(?string $policy, array $acceptedAmr = [])`,
  `getMfaFirstFactor()`, `getMfaAcceptedAmr()` (columns `mfa_first_factor VARCHAR(16) NULL`, `mfa_accepted_amr JSON
  NULL`): `required`, `exempt`, or `exempt_when_amr` with 1–16 accepted `amr` values; null = `mfa.first_factors.social`.
  `exempt_when_amr` reads the `amr` of the **validated ID token** only: a userinfo `amr` (merged into `raw`) never
  exempts; an OAuth2 credential is always `required` under it; an unknown stored value is read as `required`.
  `MfaFirstFactor::markRule()` / `ruleOf()` carry the rule to `MfaAuthenticationSubscriber` (social factor only).
- **Validated ID token claims.** `SocialUserProfile::$idTokenClaims` (new optional last constructor argument): the
  claims of the validated ID token alone (`nonce` removed), null for OAuth2. Host callback handlers read `sub`, `email`,
  `email_verified`, `amr`, `hd` / `tid` there.
- **Test sign-in.** `SocialLogin\SocialLoginTestStart::start(Request, string $provider, ?string $loginHint = null):
  string` (and `hasHandler()`) mints the authorization URL of a test: a one-shot marker is stored with the OAuth state in
  the session (`SocialLoginStateStore::issue()` optional 4th argument `bool $test`, `isTestPending()`,
  `consumePending()` returns the extra key `test`). The callback of that state runs every check, then only the new port
  `SocialLogin\SocialLoginTestHandlerInterface` (autoconfigured, tag `nowo_auth_kit.social_test_handler`): no callback
  step runs, nothing is linked or provisioned and nobody is signed in (a sign-in answer is refused). No URL parameter
  can start or mark a test. Refusals: `SocialLogin\SocialLoginTestException` (`no_handler`, `social_disabled`,
  `unknown_provider`, `provider`). A disabled credential can be tested. The callback also checks that the burned state
  is of the mode it chose (audit ZCX-I2, defence in depth).

### Fixed

- **Invitation acceptance with an OpenID Connect provider** (since 2.3.0, audit ZCX-I4): the link was stored without
  the provider's issuer, so every later sign-in with that provider was refused by the issuer check (ZBP-L1). The
  acceptance now keeps the issuer (and the ID token claims). Links already stored with a NULL issuer for an OIDC
  provider still refuse: unlink them (delete the `auth_kit_social_account` row) so the next sign-in links again.

### Documentation

- [SSO.md](SSO.md#enterprise-oidc-per-organization-270), [SECURITY.md](SECURITY.md), [MFA.md](MFA.md),
  [SOCIAL-LOGIN.md](SOCIAL-LOGIN.md), [CONFIGURATION.md](CONFIGURATION.md), [USAGE.md](USAGE.md): the per-credential
  settings, the test sign-in, and that `client_secret` is encrypted at rest only with DoctrineEncrypt configured
  (unchanged behaviour; a fail-closed option is planned for 2.8.0 with RP-initiated logout).

## [2.6.0] - 2026-11-27

### Added

- **Runtime WebAuthn relying party (Beacon request).** New port `Webauthn\WebAuthnRelyingPartyProviderInterface`
  (`rpId(WebAuthnRelyingPartyContext): string`, `allowedOrigins(WebAuthnRelyingPartyContext): list<string>`), asked on
  every ceremony: registration and sign-in options, their verification and the origin check. Nothing reads
  `webauthn.rp_id` / `webauthn.allowed_origins` directly any more. The default,
  `Webauthn\RelyingParty\ConfiguredWebAuthnRelyingPartyProvider`, answers the configuration exactly as 2.5 did. Alias
  the interface to keep the values elsewhere (an instance setting in a database), or decorate it to fall back to the
  configuration. The context (`ValueObject\WebAuthnRelyingPartyContext`) carries the profile, the request host and
  origin and the configured values; it is built per call (FrankenPHP worker mode with the kernel reset off).
- **Relying party validation, fail closed.** `Webauthn\WebAuthnRelyingPartyValidator` (public, stateless:
  `violations()`, `isValidRpId()`, `isHostOfRpId()`) checks every answer: the RP id is a lower-case host name (no
  scheme, port or IP literal, at least two labels except `localhost`, last label not numeric); each origin is exactly
  `https://host[:port]`, or `http://localhost[:port]` in development; each origin host is the RP id or a sub-domain of
  it. An invalid answer, or an exception of the provider, disables passkeys for that ceremony: options answer 503
  `{"error": "unavailable"}`, a pending verification is refused (reason `relying_party`), the page shows "Passkeys are
  not available right now. Sign in with your password." (new state `unavailable` of the bundled script, new
  translations `webauthn.state.unavailable` and `webauthn.flash.unavailable` in 7 locales) and the failure is logged
  (error, with the violations).
- **`webauthn.allow_http_localhost`** (`null` default = `kernel.debug`): whether `http://localhost` origins are accepted.
- **RP id of each passkey.** New nullable column `auth_kit_webauthn_credential.rp_id` (`VARCHAR(253)`), written on
  registration (`WebauthnCredential::getRpId()`). A passkey of another RP id than the current one, and a ceremony whose
  options were issued for another RP id, are refused with the new reason `WebauthnFailure::RP_ID_MISMATCH`
  (`rp_id_mismatch`, logged as a warning) instead of a generic `invalid`. `null` = created before 2.6.0 for the RP id
  configured then (still accepted; the RP id hash check applies).
- **`WebauthnManager::countCredentialsForRpId(string $rpId, ?string $profile = null): int`** and
  **`countCredentialsOutsideRpId(string $newRpId, ?string $profile = null): int`**: how many passkeys use an RP id, and
  how many stop working if the RP id becomes another one (a null `rp_id` counts as stopping), so a host can warn "N
  passkeys will stop working" before saving.
- **New failure reason `WebauthnFailure::RELYING_PARTY`** (`relying_party`) on `WebauthnAuthenticationFailedEvent`.

- **Origins follow the resolved RP id (audit ZCQ-M1).** `WebAuthnRelyingPartyContext::$resolvedRpId` /
  `withRpId()`: the origins are asked after the RP id, and the default provider derives `https://<rp id>` from the
  resolved one, never from the request `Host`, so a decorator that stores only the RP id cannot turn a forged
  `Host: evil.example.com` into an expected origin.
- `WebAuthnRelyingPartyValidator::originViolation()` and `rpIdViolation()`; messages JSON-encode the values.

### Changed

- **Allowed origins that cannot serve the RP id are ignored, not fatal (audit ZCQ-M2, BC with 2.5).** Another domain, a
  malformed entry or an explicit default port (`https://host:443`, which a browser never sends) is dropped with a
  warning log; passkeys are disabled only when no origin remains. `violations()` stays strict for settings forms.
- **Provider failures are logged without their message (audit ZCQ-L2):** exception class, code and a SHA-256 prefix of
  the message.
- **Stored `rp_id` values are compared lower-cased (audit ZCQ-L1).**
- A failing relying party is refused before the credential lookup of an assertion (audit ZCQ-I1).
- **`http://localhost` origins need development.** They are accepted with `kernel.debug` or
  `webauthn.allow_http_localhost: true`; with debug off and no flag, passkeys fail closed on `http://localhost`. An IP
  RP id (a request host `127.0.0.1` with `rp_id: null`) is refused too; browsers already refused both ceremonies there.
- `WebauthnCeremonies` (internal): `verifyCreation()` returns the record and its RP id; `rpId()` and
  `allowedOrigins()` answer the validated provider values and may throw `WebauthnFailure` (`relying_party`).

### Fixed

- **Lost savepoint (REQ-RUNTIME-003, audit ZCQ-M3; since 1.46.0).** An AuthKit write inside the application's
  transaction runs in a savepoint (`AuthKitSavepoint`). When the write lost a deadlock on MySQL / MariaDB, the server
  had already rolled the whole transaction back, and rolling back to the vanished savepoint threw "SAVEPOINT does not
  exist", which replaced the deadlock (500 instead of 409 `CONFLICT_001`) and left DBAL believing in a transaction the
  server no longer had (later writes could autocommit). Now the entry level is rolled back (the connection is closed
  when that fails too) and the original exception is rethrown. Contention only, with a host transaction around an
  AuthKit write: no advisory.

## [2.5.0] - 2026-11-26

### Added

- **`Webauthn\Event\WebauthnCredentialRenamedEvent`** (Beacon request, for the host's security audit log): dispatched
  after a passkey rename is written, with the base passkey payload (`profile`, `userType`, `userId`, `publicId`) plus
  `oldLabel` (the label the rename replaced) and `newLabel` (the stored, cleaned label). Never key material, the
  credential id or the user handle. Not dispatched when the cleaned label equals the current one. Like its siblings it
  carries no client IP. From AuthKit's account page the actor is the owner (self-service only); a host calling
  `WebauthnManager::rename()` for someone else adds its own actor in its listener (audit ZCH-I2).

### Fixed

- **Passkey rename under concurrency (REQ-RUNTIME-003).** `WebauthnManager::rename()` read the passkey and then wrote
  its label without the per-owner lock that registration and removal use. It now runs under that lock, and
  `WebauthnStore::rename()` only matches the label it read (`UPDATE … WHERE id = :id AND label = :old`): a rename that
  lost a race to a write outside the lock reads the row again and decides on it, so the event never reports a label
  that was not there. `WebauthnStore::rename()` now returns false for a record whose label is stale (marked
  `@internal`: use `WebauthnManager::rename()`).
- **Bounded rename retry (audit ZCH-M1).** Inside a host transaction under REPEATABLE READ (MySQL, MariaDB without
  snapshot isolation) the re-read answered from the transaction's snapshot while the UPDATE saw the latest row, so the
  retry could loop forever under the owner lock; a legacy utf8mb3 column could do the same without concurrency. The
  re-read is now a locking read (`SELECT … FOR UPDATE`) inside an open transaction, and after
  `WebauthnManager::RENAME_ATTEMPTS` (3) attempts the rename throws `TransientStorageFailure` (409 `CONFLICT_001`).
- **Passkey labels (audit ZCH-L1).** `WebauthnManager::label()` also replaces line / paragraph separators (U+2028,
  U+2029, which a line-oriented audit log would show as a forged extra line), private-use and unassigned code points
  and invisible fillers (U+115F, U+1160, U+2800, U+3164, U+FFA0) by a space, on register and rename.

## [2.4.1] - 2026-11-26

Follow-ups of the ZBX verification audit (Info findings, no GHSA).

### Added

- `Nowo\AuthKitBundle\Webauthn\WebauthnErasure` (public service, always registered): `forgetUser($user): int`
  deletes a user's passkeys in every profile whatever the passkey mode is (audit ZBX-v-I2);
  `WebauthnStore::isMapped()`.

### Fixed

- **Passkey erasure with passkeys switched off (audit ZBX-v-I2).** `MfaManager::forgetUser()` deleted passkeys only
  while a profile enabled them (`WebauthnManager` exists only then). A host that had passkeys on, turned them off in
  every profile and deletes users without UserKit kept the rows, and re-enabling passkeys would bring the ZBX-L3
  scenario back. It now goes through `WebauthnErasure`, wired whatever the mode; `WebauthnManager::forgetUser()`
  delegates to it (no mapped entity or no table: nothing to erase).
- **Upper-case `allowed_origins` (audit ZBX-v-I3).** An entry such as `https://Login.example.com` never equals the
  lower-case origin a browser sends, so it failed closed. Entries are now lower-cased at runtime, after env resolution
  (`WebauthnCeremonies::allowedOrigins()`), so `%env()%` placeholders keep resolving (audit ZCC-L1: a build-time
  lower-casing would have lower-cased the env names inside them).

### Documentation

- WEBAUTHN.md (audit ZBX-v-I1): "never the `Host` header" is now exact. With `rp_id: null` the RP id, and so the
  expected origin, is the request host (safe: the authenticator's `rpIdHash` binds to the same host); a login page on a
  non-default port must be listed in `allowed_origins`, even when `rp_id` is its host.

## [2.4.0] - 2026-11-25

### Added

- **Passkeys / WebAuthn** (Beacon request 2026-11-25, spec 221 block D): the runtime of [WEBAUTHN.md](WEBAUTHN.md),
  opt-in per profile (`webauthn.mode: enabled`). Ceremonies through `web-auth/webauthn-lib` ^5.3 (CBOR, COSE,
  attestation, signature, origin and RP id checks); AuthKit adds session-bound single-use challenges (claimed once
  under `symfony/lock`, valid `timeout_ms` + 30 s), user verification always required, exact origins
  (`allowed_origins`, else the request origin), sign counter recorded by a conditional `UPDATE` (replay, parallel use
  and cloned authenticators refused).
- Passwordless first factor `webauthn`: **Sign in with a passkey** on the login page and conditional UI
  (`autocomplete="username webauthn"` on the identifier field), so the browser offers the site's passkeys or a phone
  through the hybrid transport's QR code. `mfa.first_factors.webauthn` defaults to `exempt`.
- A passkey as a **second factor** next to TOTP (`webauthn.mfa`, with `mfa.enabled`): `MfaManager::hasSecondFactor()`,
  a required user with a passkey is challenged instead of forced into TOTP enrolment, **Use a passkey** on the
  challenge page (the code form only with TOTP on), one attempt of the pending sign-in per assertion, and a last-factor
  guard on removal.
- Account page `/account/webauthn` (`web_ui.templates.webauthn_account`): add (named), rename and remove passkeys,
  `max_credentials` (default 10), changes only within `recent_sign_in` of a full sign-in, never while impersonating.
- Table `auth_kit_webauthn_credential` (exact-key columns with the binary NO PAD collation, declared to
  `nowo:migrations:check-key-collations`), up / down SQL scripts for MySQL, MariaDB, PostgreSQL and SQLite under
  `src/Resources/sql/webauthn/`, and the demo migration.
- Events `WebauthnCredentialAddedEvent`, `WebauthnCredentialUsedEvent`, `WebauthnCredentialRemovedEvent`,
  `WebauthnAuthenticationFailedEvent` (framework-free, after the write).
- Rate limits `webauthn.rate_limit.{options,assert,register}` on the ceremony routes.
- UserKit eraser `auth_kit_webauthn` and export section `passkeys` (registered with the entities mapped, also while
  no profile enables passkeys).
- `public/js/nowo-auth-kit-webauthn.js` (hand-written, CSP nonce, no inline code) and the `webauthn.*` translations in
  the seven locales.

### Changed

- `symfony/lock` is also required (build failure otherwise) while a profile enables passkeys, as for MFA.
- New runtime dependencies: `web-auth/webauthn-lib` ^5.3, `symfony/serializer`, `symfony/uid`.
- `MfaAuthenticationSubscriber` challenges a user with any second factor (`hasSecondFactor()`); `MfaManager::isEnabled()`
  still means TOTP.
- `SocialCredentialIssuerGuard` compares the effective issuers (audit ZBP-v-I2): a `gitlab`, `apple`, `linkedin` or
  `slack` credential without an issuer and without custom endpoints uses its preset issuer, so writing it explicitly is
  no longer reported as an issuer change (admin UX only; the sign-in was and stays authoritative).

- Provider marks: `on_white` accepts `auto` (Beacon): the white backdrop in the light theme only; in the dark theme
  (`data-theme="dark"`, or `prefers-color-scheme: dark` without an explicit light choice; CSS only) the full-colour
  mark sits directly on the button, never recoloured. The built-in `google` mark defaults to `auto` (Google's dark
  button draws the "G" straight on `#131314`); `true` / `false` unchanged. New `ProviderMark::$onWhiteAuto` and class
  `nowo-auth-kit-providers__mark--on-white-auto`.

### Security

- Passkeys, pre-tag audit ZBX (code new in 2.4.0, never released): the expected origin is never taken from the
  `Host` header; empty `allowed_origins` means exactly `https://<rp_id>` (M1). The `webauthn` first factor is exempt
  from the second step only with `webauthn.mfa: true` (L1). The second step checks the user handle stored with the
  passkey, so a rotated `hash_secret` locks nobody out (L2). `WebauthnManager::forgetUser()`, called by
  `MfaManager::forgetUser()`, deletes a user's passkeys for hosts without UserKit (L3). `allowed_origins` accepts
  `http://` only for localhost, an explicit empty `hash_secret` is refused, web-auth/webauthn-lib floor ^5.3.17.

### Fixed

- 2.3.0 audit follow-ups ZBP-v-I1..I7 (Infos, no behaviour change at sign-in): SOCIAL-LOGIN.md and UPGRADING tell host
  social handlers with their own links to store and compare the issuer (I1); OIDC-PROVIDERS, SECURITY and UPGRADING
  say that per-IP limits are only as good as `framework.trusted_proxies` (I3) and that the negative discovery cache
  starts after the first failure (I4); CONCURRENCY lists the negative discovery entry and the start counter (I5); the
  OIDC log test asserts that AuthKit log contexts are scalar-only (I6); unit tests pin the legacy-link / OIDC-profile
  and OIDC-link / OAuth2-profile refusals, OIDC-PROVIDERS documents the missing re-stamp path, and ROADMAP lists
  per-credential `link_by_email` / allowed e-mail domains (I7).

## [2.3.0] - 2026-11-25

### Added

- **OpenID Connect providers** (Beacon D-20261124-08): a generic provider from an issuer with discovery
  (`SocialLoginCredential::setIssuer()`; Okta, Keycloak, Auth0, a customer's Entra tenant, …) and four presets:
  `gitlab` (gitlab.com or a self-hosted base URL), `apple` (Sign in with Apple), `linkedin` (OpenID Connect) and
  `slack` (Sign in with Slack). Same buttons, routes, state and account-linking rules as the OAuth2 providers.
  See [OIDC-PROVIDERS.md](OIDC-PROVIDERS.md).
- ID token verification (`IdTokenValidator`): JWS signature with the issuer's JWKS only, `alg` allow-list
  (`oidc.allowed_algorithms`, RS*/ES*; `none` and HS* never accepted), `iss` exact, `aud` / `azp`, `exp` / `iat` /
  `nbf` with `oidc.clock_skew`, `oidc.max_id_token_age`, `nonce` (stored with the state, compared in constant time),
  userinfo `sub` must match. PKCE S256 when the provider advertises it (or `social_login.pkce` says so).
- SSRF guard for every OIDC request (`OidcHttpClient`): HTTPS only, every resolved address public (private, loopback,
  CGNAT, link-local / metadata, multicast, reserved and IPv4-in-IPv6 encodings refused), connection pinned to the
  checked address, no redirects, `http_client` deadlines, `oidc.max_response_bytes` enforced while downloading.
- Discovery documents and key sets cached in `oidc.cache_pool` (default `cache.app`) for `oidc.metadata_cache_ttl` /
  `oidc.jwks_cache_ttl`; an unknown key id refetches the set at most every `oidc.jwks_refresh_interval` seconds.
  No service state (FrankenPHP worker mode, REQ-RUNTIME-002).
- Sign in with Apple: ES256 client secret generated per token request from the `.p8` key stored (encrypted) as the
  client secret, `team_id` / `key_id` in the new `provider_settings`; `response_mode=form_post` callbacks relayed to a
  same-site POST without touching the session (`SocialFormPostRelay`, `js/nowo-auth-kit-form-post.js`), so SameSite
  session cookies keep working; the first-authorization name is used for the display name only.
- `auth_kit_social_credential.issuer` and `.provider_settings` (nullable), validated on write and on read.
- Audit ZBP-L1: `auth_kit_social_account.issuer` (nullable): a link records the issuer it was made under and signs in
  only while the credential keeps that issuer (a provider key moved to another IdP never hands its links to that IdP's
  subjects). `SocialCredentialIssuerGuard::issuerChangeError()` for admin screens: the issuer is locked while accounts
  are linked.
- Audit ZBP-L3: failed discoveries are negatively cached per issuer (`oidc.discovery_failure_ttl`, 30 s) and sign-in
  starts are rate-limited per client IP (`social_login.start_rate_limit` 20 / `start_rate_window` 60 s; flash
  `social.error.rate_limited`, 7 locales).
- Audit ZBP-L2: OIDC-PROVIDERS / SECURITY / UPGRADING warn that any configured issuer can assert a verified e-mail and,
  with `link_existing_account` other than `deny`, take over that local account; outbound-proxy and worker DNS-pin notes.
- Audit ZBP-I1: the IPv4-translated block `::ffff:0:0:0/96` is refused too.
- Configuration `nowo_auth_kit.oidc` (validated). Translations `social.form_post.*` (7 locales).

### Changed

- `/login/social/{provider}/check` accepts POST (form_post providers only; any other POST goes to the sign-in page).
- `SocialLoginStateStore` keeps an optional nonce with the state.

## [2.2.1] - 2026-11-24

### Fixed

- REQ-RUNTIME-003 regrade:
  - **Social callback handlers.** A lock conflict thrown by a host social callback handler (`SocialCallbackStepInterface::handle()`) answered the generic "failed" refusal, unlike the built-in flow. It now answers 409 with `X-Conflict-Code` and the conflict code, and the sign-in it made is still undone (rules 6 and 8). Contention only: no data loss, no access granted.
  - **Request-level commit detection.** An AuthKit controller rendered as a sub-request (a fragment of a page) measured commits from its own start, so a commit made earlier in the page answered `CONFLICT_001` (retry) instead of `CONFLICT_002`. `StorageFailureSubscriber` now takes the main request's count (new optional `RequestStack` constructor argument, wired by the bundle).

- **PostgreSQL with DBAL 3: MFA recovery codes, trusted devices and multi-account vault entries.** These rows are written through a DBAL `insert()`. On PostgreSQL with DBAL 3 their id column is fed by a sequence and has no default, so the insert failed with a not-null violation (a 500 when generating recovery codes, remembering a device or adding an account), and the vault read a last insert id the connection did not have. The id is now taken from the entity's generator first (`AuthKitRows::preInsertId()`, as the 2.2.0 reset table does). MySQL, MariaDB, SQLite and PostgreSQL with DBAL 4 (identity columns) are unchanged. Found by the new race tests on the "Load readiness (PostgreSQL 16, DBAL 3)" job.

### Tests

- `SequenceIdInsertTest` (all servers, DBAL 3 and 4): recovery codes, trusted devices and vault entries are stored with ids.
- Two-session race tests on MySQL 8.4, MariaDB 11.4 and PostgreSQL 16 for the remaining single-use writes:
  - `QrLoginClaimRaceTest`: a QR challenge is consumed once, and an approval and a denial never both apply;
  - `MfaSingleUseRaceTest`: a TOTP step, a recovery code and a trusted-device token are each used once.

### Changed

- Dev: Igor 0.11 (REQ-CS-008) — `MfaLoginCompletedEvent::$request` and `AccountEvent::$request` are per-dispatch events, never shared services; documented `@igor-ignore` (false positives). `igor-php/igor-php` accepts `^0.11.0` (supersedes #83).

## [2.2.0] - 2026-11-23

### Deprecated

- Calling `PasswordResetCompleter::complete()` without the third argument (the link token or code the request
  validated) triggers an `E_USER_DEPRECATED` (`trigger_deprecation()` from `symfony/deprecation-contracts`, which
  Symfony's framework bundle already requires; package `nowo-tech/auth-kit-bundle`, 2.2) when
  the store supports the single-use claim: such a call clears the credential unguarded, as in 2.1. See UPGRADING.

### Fixed

- REQ-RUNTIME-003: two completions of one password reset link (or code) sent at the same moment could both store a
  password; the last one won. The completion now claims the credential first, once, in the same unit as the new
  password, bound to the link token or code this request validated (`PasswordResetCompleter::complete()` takes it as a
  new optional third argument; the bundled pages pass it): on the user entity a conditional
  `UPDATE … WHERE id = :id AND <token_field> = <the value this request read>` when that value is the validated
  credential, in the `auth_kit_password_reset` table the `DELETE` of the user's rows that credential proves (only one
  transaction deletes them). A credential a newer reset request stored is never used up by an older link, and a user
  the application's directory returns without AuthKit's manager holding it is claimed by id the same way. The request that
  loses answers like an invalid link (the link page redirects to the request page with
  `reset.password.flash_invalid_token`; the code page shows `reset.code.flash_invalid` again) and writes nothing.
  Access impact: none was granted (both completions came from the holder of the link), but the person who used the link
  first could see their new password replaced by a second, concurrent completion. New
  `PasswordReset\PasswordResetCredentialClaimInterface` (implemented by the bundled stores) and
  `PasswordResetLinkUsedException`; a host store that does not implement the interface, or a call of `complete()`
  without the credential, keeps the 2.1 behaviour (see UPGRADING). No
  schema change. Tests: `tests/Database/PasswordResetClaimRaceTest` (two sessions, MySQL 8.4 / MariaDB 11.4 /
  PostgreSQL 16, both stores).
- REQ-RUNTIME-003 (audit ZZ): with `password_reset.storage: table`, two concurrent reset requests could leave two rows;
  completing with the newer link removed only its own row, so the older link or code became the newest again and
  worked until it expired. The claim now also removes the user's rows older than the one it used (rows stored after
  it are kept). With the credential on the user entity, a user passed as a classic Doctrine proxy (`__CG__` class) fell
  back to the unguarded 2.1 clear; the store now resolves the proxy to its entity and claims it by id.
- `password_reset.storage: table` on PostgreSQL with DBAL 3 (where the reset row's id comes from a sequence) failed
  every reset request with a NOT NULL violation on `auth_kit_password_reset.id`: the row was inserted without an id.
  An id the mapping generates before the insert is now written explicitly; identity columns are unchanged.

## [2.1.0] - 2026-11-23

### Added

- REQ-SEC-006: the bundle now declares its own identity / access-key columns, so the knowledge of which columns are
  exact keys lives in the bundle that owns the tables instead of in every host.
  `Nowo\AuthKitBundle\Doctrine\AuthKitExactKeyColumns` implements
  `Nowo\MigrationsKitContracts\Collation\ExactKeyColumnsInterface` (new runtime dependency
  `nowo-tech/migrations-kit-contracts` ^1.0: interfaces and value objects only, no dependency beyond PHP) and declares
  twelve columns — `auth_kit_mfa.{user_type,user_id}`,
  `auth_kit_social_account.{provider_user_id,user_id,user_identifier}`, `auth_kit_account_vault.user_identifier`,
  `auth_kit_invitation.{email,invited_by}` and
  `auth_kit_password_reset.{user_id,user_identifier,token_hash,code_hash}`. The bundle already gives them the
  server's binary NO PAD collation when it builds the schema (1.46.0, 1.47.0); the declaration is what makes
  `nowo:migrations:check-key-collations` *assert* it, so a table created before those listeners, restored from a dump
  or imported by hand is reported instead of trusted — in three of these tables the column is part of a **unique**
  key, where a folding collation lets one account's insert collide with a look-alike account's row. MigrationsKit
  discovers the declaration by autoconfiguration, so a host registers **nothing** and can delete the
  `nowo_migrations_kit.collation_check.ignore_columns` entries it kept for those columns (see UPGRADING). Table names
  are resolved from `nowo_auth_kit.doctrine.table_prefix`, never literals; the columns are declared **inactive**
  (reported as skipped with their condition, never as missing tables) when the entities are not mapped
  (`doctrine.register_mapping`), and the reset table's also when no profile uses `password_reset.storage: table`.
  Nothing is memoised (REQ-RUNTIME-002).
  `profile`, `provider` and `user_class` are **not** declared although they belong to the same unique keys: each is a
  name the application chooses in its own configuration, validated against a pattern and never submitted by a
  visitor, so nobody can make two of them look alike. Neither are the state and bookkeeping columns, nor the
  credential digests and public ids the bundle does not collate today (`auth_kit_invitation.token_hash`,
  `auth_kit_account_vault.token_hash`, the trusted-device and recovery-code digests, the QR-login hashes): raising
  those is a schema decision for its own release, and a declaration whose column was never collated would report a
  failure on every host. A declaration is a claim about identity, and an untrue one is worse than none.
- Tests: the bundle's own REQ-SEC-006 gate (`tests/Collation`, extending MigrationsKit's `ExactKeyColumnsTestCase`),
  run on MySQL 8.4 and MariaDB 11.4 in the load matrix. The tables are created by the schema tool with the bundle's
  own prefix and collation listeners under a non-empty table prefix, and the declared columns are read back from
  `information_schema`. It stays out of `tests/Database`, which CI runs with `--fail-on-skipped` on servers where the
  question does not arise.

### Changed

- `SocialLoginAccount::TABLE` and `Invitation::TABLE` now hold those entities' table names (the attribute uses them),
  so the schema and the new declaration cannot drift apart. No behaviour change.

## [2.0.0] - 2026-11-22

2.0 removes what 1.x announced through deprecation notices (REQ-BC-001, REQ-ARCH-001 rules 3 and 6): see UPGRADING.md,
"To 2.0.0". An application that runs 1.56 without deprecation notices from this bundle, and without the uses listed
in UPGRADING "Before you upgrade", item 3 (which no notice can report), upgrades without code changes.

### Changed

- **BREAKING:** the private entity manager is the only mode (REQ-ARCH-001 rule 6). With the AuthKit entities mapped,
  AuthKit always reads and writes its rows through its own entity manager (on the default manager's connection and
  mapping; the tables do not move) and never flushes the application's pending changes. `doctrine.private_entity_manager:
  false` fails the build; `true` is a deprecated no-op until 3.0. The account writes (the application's user entities,
  the reset credential on the user entity, the invitation grants inside the acceptance) still go through the
  application's manager. Hosts without the AuthKit entities mapped are unchanged.
- **BREAKING:** AuthKit's built-in port services implement the 1.46 ports: `DoctrineUserLookup` (`UserDirectoryInterface`),
  `PropertyAccessUserFactory` (`UserCreatorInterface`), `DoctrineUserWriter` (`UserStoreInterface`), `NullQrLoginStepUp`
  and `DeviceIntelligenceQrLoginStepUp` (`QrLoginStepUpPolicyInterface`; the Device Intelligence step-up now decorates
  that port), `DefaultEnrolmentGate` (`EnrolmentPolicyInterface`), `IdentifierAccountPresenter`
  (`AccountPresentationProviderInterface`), `RoleInvitationsAccessChecker` (`InvitationsAccessPolicyInterface`). The
  ports are aliased to them by default. Same behaviour.
- **BREAKING:** the tag and action constants of the removed `InvitationActionAuthorizerInterface` are on
  `InvitationActionPolicyInterface`, and `InvitationGrantInterface::TAG` is `InvitationGrantHandlerInterface::TAG` (same
  values).

### Removed

- **BREAKING:** the 1.45 host port interfaces deprecated in 1.46.0 (notice since 1.54.0): `User\UserLookupInterface`,
  `User\UserFactoryInterface`, `User\UserWriterInterface`, `QrLogin\QrLoginStepUpInterface`, `Mfa\MfaPolicyInterface`,
  `MultiAccount\EnrolmentGateInterface`, `MultiAccount\AccountPresenterInterface`,
  `Invitation\Security\InvitationsAccessCheckerInterface`, `Invitation\Security\InvitationActionAuthorizerInterface`,
  `Invitation\InvitationGrantInterface`, `SocialLogin\SocialCallbackHandlerInterface`. A service, alias or decorator
  under a removed id, or a class that still implements a removed interface, fails the container build with the
  replacement (it is never dropped silently: a dropped host decorator would widen access).
- **BREAKING:** the event and result members deprecated in 1.46.0 are no longer public, and the getters 1.55.0 added for
  them (deprecated from the start) are gone: `AdminUserCreatingEvent::getUser()`, `AdminUserCreatedEvent::getUser()`,
  `AdminMagicLinkIssuedEvent::$issuer` / `$target`, `InvitationEvent::$actor`, `InvitationAcceptedEvent::$user`,
  `InvitationAcceptingEvent::$user`, `MfaEvent::$user`, `MfaResetByAdminEvent::$actor`,
  `MfaLoginCompletedEvent::$token` / `$request`, `AccountEvent::$request`, `AccountAddedEvent::$user`,
  `AccountRemovedEvent::$user`, `AccountSwitchedEvent::$from` / `$to`, `AccountSwitchingEvent::$from` / `$to`, the
  `$challenge` of the four QR login events, `QrLogin{Approved,Completed}Event::$user`, `CredentialsChangedEvent::$user`,
  `AccountState::$user`, `SwitchOutcome::$user`, `InvitationAcceptance::$user`. Constructors unchanged; use the `*Ref()`
  accessors.
- **BREAKING:** the configuration keys deprecated in 1.7 / 1.27 / 1.54: the root `default_locale`, `enabled_locales`,
  `locale_in_path` (use `locale.*`), and per profile `templates.*` (use `web_ui.*`) and `css.*` (use the UiKit
  `btn_primary` / `btn_secondary` slots). Each fails the build with its replacement. The `css.*` bridge into the UiKit
  theme is gone.
- **BREAKING:** the templates and globals deprecated in 1.27 / 1.52: `@NowoAuthKitBundle/layout.html.twig` (and its
  blocks `auth_panel_heading`, `auth_brand`, `title`), the Twig globals `nowo_auth_kit_button_class` /
  `nowo_auth_kit_secondary_button_class`, and the inert `@NowoAuthKitBundle/form/mfa_otp_widget.html.twig` (block
  `nowo_auth_kit_mfa_otp_widget`).
- **BREAKING:** the host-mode code of the 1.54 deprecation layer: the "not set" notice, the host-flush probe
  (`Doctrine\HostFlushReporter`, internal) and `setHostFlushReporter()` of `InvitationRepository` /
  `QrLoginChallengeRepository` (internal). `AuthKitTransactionRunner` and `MfaStore` keep their trailing `$hostFlush`
  constructor argument, ignored and deprecated (removed in 3.0).
- `IdentityCollationListener::postGenerateSchemaTable()` and `PasswordResetCollationListener::postGenerateSchemaTable()`
  (no-ops since 1.54.1).

### Deprecated

- `doctrine.private_entity_manager: true` has no effect (removed in 3.0).

### Fixed

- Conflict answers (REQ-RUNTIME-003 rule 6) now carry `X-Conflict-Code` (`CONFLICT_001` with `Retry-After`,
  `CONFLICT_002` without), on pages and JSON alike, through the conflict policy's `headersFor()` /
  `httpExceptionFor()`. Up to 1.55 the code was only in the JSON body.
- A resend, a re-invite or a revocation that raced with an acceptance could write over the accepted invitation (a new
  token, or `revokedAt` on an accepted row) after reading it open (audit XX-I1). The change is now written by a
  conditional UPDATE guarded on the row still being open, with the rest of the change in the same transaction: when the
  acceptance committed first, nothing is written, no mail or event is sent and the outcome is `NOT_OPEN`. Covered on
  SQLite, MySQL 8.4, MariaDB 11.4 and PostgreSQL 16.
- AuthKit's writes no longer flush the application's pending changes (audit XB): closed by the private entity manager
  being the only mode (see Changed).

### Security

- 1.x receives security fixes for 6 months after 2.0.0 (Moderate and above backported to the last 1.x minor); see
  `.github/SECURITY.md`.

## [1.56.0] - 2026-11-22

### Added

- Migration aid for 2.0: the tag and action constants are readable on the 1.46 ports, with the same values:
  `InvitationActionPolicyInterface::AUTHORIZER_TAG`, `INVITE`, `REINVITE`, `RESEND`, `REVOKE`, `RETURN_LINK` and
  `InvitationGrantHandlerInterface::TAG`. 2.0 removes `InvitationActionAuthorizerInterface` and
  `InvitationGrantInterface` with their constants and keeps these. Both pairs inherit the constants from one internal
  interface each, so a class implementing the deprecated interface and the port together still compiles.

### Changed

- The docblock of `InvitationActionPolicyInterface` no longer sends hosts to the deprecated interface's constants.

## [1.55.1] - 2026-11-22

### Fixed

- Translations: the `register.field.email` label is now "Correo electrónico" in Spanish and "E-mail" in Italian (it was the English "Email"). A new strict `TranslationCatalogueTest` fails on a non-en locale missing a key, on a non-en value identical to English (any length, placeholders included; values without letters are skipped) unless allow-listed per locale (brands, units, protocols, loanwords, true cognates), and on stale allow-list entries.

### Changed

- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60); the demo's own header is gone and the pages use the shell page headers and section cards. Demo only, no bundle change.

- Demo: `demo/symfony8/config/packages/doctrine.yaml` no longer sets the ORM mapping `alias` option, deprecated since DoctrineBundle 3.4 (`doctrine.orm.entity_managers.<em>.mappings.<name>.alias`); the demo does not use the `App:Entity` short syntax. Demo only, no bundle change.

## [1.55.0] - 2026-11-21

### Added

- **Getters for the public properties of the events and results.** Every public property of the AuthKit events
  (invitation, MFA, account switcher, QR login, `AdminMagicLinkIssuedEvent`, `CredentialsChangedEvent`) and of the
  results `InvitationAcceptance`, `AccountState` and `SwitchOutcome` now has a getter of the same name returning the
  same value: `delivery()`, `invitation()`, `reason()`, `remaining()`, `count()`, `occurredAt()`, `profile()`,
  `profileName()`, … (`InvitationAcceptedEvent::isExistingAccount()` for `$existingAccount`). Properties and
  constructors are unchanged.
- `InvitationRepository::adopt()` and `QrLoginChallengeRepository::adopt()`: the instance AuthKit's entity manager holds
  for a row the caller loaded elsewhere (see Fixed).

### Deprecated

- The getters of the framework- and entity-typed properties (`user()`, `actor()`, `issuer()`, `target()`, `from()`,
  `to()`, `request()`, `token()`, `challenge()`) are deprecated from the start, like the properties they read
  (deprecated since 1.46.0): 2.0 removes these members from the public surface (REQ-ARCH-001 rule 3). Use
  `userRef()`, `actorRef()`, `issuerRef()`, `targetRef()`, `fromRef()`, `toRef()`, `requestContext()`, `userRef()`
  with `firewall()`, and `challengeRef()` / `challengeId()` instead.

### Fixed

- **AuthKit rows loaded through the application's entity manager are no longer inserted a second time (Q-W2-1).** With
  `doctrine.private_entity_manager: true`, an invitation or a QR login challenge that the application loaded through
  its own manager (a host repository, a route value resolver, `getReference()`) and handed to
  `InvitationManager::resend()` / `revoke()`, `InvitationAcceptor::attempt()` / `accept()` / `acceptExisting()` or
  `QrLoginChallengeManager::approve()` / `deny()` / `consume()` / `isExpiredOrInvalid()` was persisted as new by the
  private manager: a duplicate INSERT that `uniq_auth_kit_invitation_public_id` (or the challenge's primary key)
  refused, so the call failed. These services now re-load the row by id in AuthKit's manager and read and write that
  instance; the application's instance and manager are never flushed, merged, detached or refreshed, and its pending
  changes stay pending. A row deleted meanwhile fails with `Doctrine\AuthKitEntityNotFoundException` (nothing written).
  `MfaStore::delete()` removes such a credential through AuthKit's instance. The low-level `InvitationRepository::save()`,
  `QrLoginChallengeRepository::save()` and `MfaStore::save()` refuse an existing row AuthKit's manager does not hold with
  `Doctrine\AuthKitEntityNotManagedException` before writing anything (it used to fail on the unique key). Without the
  private manager (one shared entity manager) the same applies to an instance that manager no longer holds (detached,
  or loaded before a `clear()`): resend, revoke and the QR transitions re-load it by id and now succeed where they
  used to fail with a duplicate INSERT, and an acceptance marks the copy the manager holds for that id, so a copy
  your code holds there shows the invitation as accepted. Instances the manager holds behave as before. Covered on
  SQLite, MySQL 8.4, MariaDB 11.4 and PostgreSQL 16.

## [1.54.1] - 2026-11-21

### Fixed

- **Foreign keys kept when collating the identity columns (audit XI, latent).** `IdentityCollationListener` (1.47.0)
  and `PasswordResetCollationListener` (1.46.0) replaced their table on `postGenerateSchemaTable`
  (`setClassTable()`, DBAL 4.5+); ORM 3.7–3.8 then added the table's foreign keys to the object it had replaced, so any
  foreign key starting on a collated table, and its index, would have been missing from the generated schema on MySQL /
  MariaDB. None of these tables has one today, so no schema was affected. Both listeners now run on
  `postGenerateSchema`, once every foreign key exists: on DBAL 4.5+ the table is rebuilt with its editor (foreign keys
  and indexes included) and swapped in with `GenerateSchemaEventArgs::setSchema()`; on older DBAL the column options
  are set in place. The platform is the one of the schema tool's entity manager, and a manager that does not map the
  bundle entities is left alone. Same collations as before (`utf8mb4_nopad_bin`, `utf8mb4_0900_bin`, `utf8mb4_bin`).
  `postGenerateSchemaTable()` stays as a deprecated no-op, and the `ManagerRegistry` constructor argument is unused
  (optional). Tests: foreign keys and indexes of every table with and without the listeners on MariaDB 11.4, MySQL 8.4
  and SQLite platforms, a foreign key and an index kept on a collated table, and the created tables on MySQL 8.4 /
  MariaDB 11.4 / PostgreSQL in the `real-databases` job.

## [1.54.0] - 2026-11-20

Target: 1.54.0 (minor, the last 1.x minor before 2.0: runtime notices for everything 2.0 removes or flips, and the
host-flush probe; no behaviour change, see [UPGRADING](UPGRADING.md#to-1540)).

### Added

- **Host-flush probe (REQ-ARCH-001 rule 6 deprecation layer).** Without `doctrine.private_entity_manager: true`, the
  outermost AuthKit write reports, right before it flushes the application's entity manager, every entity class
  outside `Nowo\AuthKitBundle\Entity` with pending changes there: one `E_USER_DEPRECATED` per class per request,
  message or command, "Your pending changes to App\X were flushed by NowoAuthKitBundle; 2.0 no longer does." It uses
  the probe of nowo-tech/transaction-doctrine 1.9 (the shared `nowo_transaction_doctrine.host_flush_probe` when
  NowoTransactionDoctrineBundle is registered, an own one otherwise) and is read-only: nothing is flushed, cleared,
  closed or reset that was not before. Wired into AuthKit's transaction runner, `QrLoginChallengeRepository`,
  `InvitationRepository` and `MfaStore`; reset at every request, message and command boundary and at `kernel.reset`
  (FrankenPHP worker mode with kernel reset off included).
- Requires `nowo-tech/transaction-doctrine` ^1.9 (the host-flush probe).

### Deprecated

- **`doctrine.private_entity_manager` unset** (with the AuthKit entities mapped): a runtime notice when the container
  is built. In 2.0 the private entity manager is the only mode (as with `true`). `false` keeps its 1.46 notice.
- **Host port services on the deprecated 1.45 interfaces** (`UserLookupInterface`, `UserFactoryInterface`,
  `UserWriterInterface`, `QrLoginStepUpInterface`, `MfaPolicyInterface`, `EnrolmentGateInterface`,
  `AccountPresenterInterface`, `InvitationsAccessCheckerInterface`, `InvitationGrantInterface`,
  `InvitationActionAuthorizerInterface`, `SocialCallbackHandlerInterface`): one notice per service when the container
  is built, in every environment (before 1.54, only Symfony's DebugClassLoader reported them, in debug mode). The
  service is still asked exactly as before.
- **`AdminUserCreatingEvent::getUser()` and `AdminUserCreatedEvent::getUser()`** trigger a notice when called (use
  `userRef()`, and `userRef()->user()` for the object).
- **`default_locale`, `enabled_locales` and `locale_in_path`** used without `locale` trigger a notice (they still map
  onto `locale.default`, `locale.enabled` and `locale.in_path`); combined with `locale` they keep their 1.7 notice.

### Changed

- Demo: aligned with UiKit. The demo CSS (`demo-auth.css`) is gone; the delivery inbox renders in the page's flash region; the locale switcher has a `data-testid`.
- CI: new `deps-floor` job (as in BreadcrumbKit). It checks that the demo lock installs every nowo-tech requirement of the bundle (`.scripts/check-demo-lock.py`), then downgrades nowo-tech/transaction-* to the lowest versions composer.json allows (`composer update 'nowo-tech/transaction-*' --prefer-lowest`) and runs PHPStan and the tests there, so a call to a newer API than the constraint allows fails the pull request.
- Requires `nowo-tech/transaction-doctrine` ^1.8.1 (fixes GHSA-9wh3-m3m5-jffx and GHSA-65w2-9r4h-848g); 1.54.0 raises it to ^1.9 (see Added).

## [1.53.0] - 2026-11-18

Target: 1.53.0 (minor: `nowo-tech/transaction-doctrine` floor raised to ^1.5; the conflict answer changes from 503 to
409, configurable back to 503, see [UPGRADING](UPGRADING.md#to-1530)).

### Added

- **Conflict codes (REQ-RUNTIME-003 rule 6).** A lock conflict on an AuthKit page now carries transaction-doctrine's
  conflict code. The conflicts are a deadlock, a lock wait timeout, a serialization failure, or an AuthKit named lock
  not obtained.
  - `CONFLICT_001` (nothing committed) comes with `Retry-After`.
  - `CONFLICT_002` (part of the request already committed) comes without it: the client reloads instead of repeating.
  - JSON answers gain a `code` key next to the unchanged `ok` and `error` keys.
- `nowo_auth_kit.conflict_response` options: `status` (409 or 503), `retry_after` and `commit_detection`. Unset, the
  status and Retry-After follow NowoTransactionDoctrineBundle's `conflict_response` when the host registers it.
- Commit detection for `CONFLICT_002`. AuthKit reuses NowoTransactionDoctrineBundle's commit ledger when the host has
  it. Otherwise it registers transaction-doctrine's commit tracking DBAL middleware itself
  (`conflict_response.commit_detection`, default true).
- `docs/CONCURRENCY.md`: the write paths with their transaction, concurrency control and conflict answer, the codes,
  the host options, the lock order, the tests and the residual risks.
- Real-database tests through the HTTP kernel (`tests/Database/ConflictAnswerTest.php`). A peer session holds the row:
  - the invitation acceptance answers 409 + `CONFLICT_001` + `Retry-After` as a page and as JSON, writes nothing, and
    the retry accepts once;
  - a request that committed a unit before the lock wait answers `CONFLICT_002` without `Retry-After`.

### Changed

- **Lock conflicts answer 409 instead of 503** on AuthKit's pages (owner decision 2026-11-17). The 503 stays available
  per host with `conflict_response.status: 503`.
- **Unique-key violations and optimistic locks are no longer mapped to 409** `{"error": "conflict"}`. They are not lock
  conflicts. AuthKit catches its expected "only one" races where they happen (account creation, first MFA enrolment,
  QR challenge ids, invitation claims, social links: see docs/CONCURRENCY.md). Any other unique violation is a real
  error.
- `nowo-tech/transaction-doctrine` ^1.5 (was ^1.1).

### CI

- The `Load readiness` job runs on MariaDB 11.4 too (DBAL 4 and DBAL 3), next to MySQL 8.4 and PostgreSQL 16.

### Documentation

- Spec Kit baseline refreshed (REQ-SPECKIT-001/003): `specs/001-baseline/code-inventory.md` lists all 463 production units under `src/` with semantic FR ids, and `spec.md` documents the 1.34-1.49 surfaces (MFA, multi-account, private entity manager, transactions, ports, exact identifiers, login target, GDPR ports).

### CI

- Dependabot `npm` entry for `demo/symfony8/e2e` (REQ-GH-002).

### Demo

- The demo shell is UiKit's admin layout with UiKit's default theme (REQ-DEMO-014): the Bootstrap CDN stylesheet, the
  hand-written navbar/card shell and the `nowo_ui_kit.theme.tokens` override are gone; the demo pages use UiKit's
  `nowo-ui-*` components and the guest/admin layout bridges extend the new base. No bundle runtime change.

### Documentation

- `demo/README.md` describes the UiKit-only demo shell.

## [1.52.0] - 2026-11-16

Target: 1.52.0 (minor: `nowo-tech/otp-input-bundle` floor raised to ^1.9). Hosts on the bundle templates change
nothing; host templates that still apply the 1.51 OTP theme keep working (the theme is deprecated and inert), but
custom overrides of its block, tests and CSS that use the removed hooks, and code that reads
`MfaCodeFormType::OTP_BLOCK_PREFIX` need the steps in [UPGRADING](UPGRADING.md#to-1520).

### Changed

- **The MFA code uses OtpInputBundle's own widget** (`nowo-tech/otp-input-bundle` ^1.9, which now ships the no-JavaScript
  text input and reveals the boxes itself). AuthKit's OTP wrapper (the `[data-testid="auth-kit-mfa-otp"]` group) is
  gone, and so are the `{% form_theme form.code ... %}` lines of `mfa/challenge.html.twig`, `mfa/setup.html.twig` and
  `mfa/_code_form.html.twig`. `MfaCodeFormType` now only adds the class `nowo-auth-kit-mfa-otp` to the OtpInput host
  element (`container_class`), the class `nowo-auth-kit-mfa-otp__text` to the named input, the AuthKit
  `translation_domain` (label and help) and, on the challenge and setup with `otp_input.mfa_code_autosubmit`, the
  attribute `data-nowo-auth-kit-otp-autosubmit="1"` on the named input; it no longer passes `autocomplete` (OtpInput
  sets it); the named input's `maxlength` is the code length (OtpInput's default 2 × length leaves room for
  separators, which AuthKit does not strip: `123 456` would fail the format check without JavaScript).
  `MfaCodeFormType::OTP_BLOCK_PREFIX` is now `nowo_otp_input`; new constants `OTP_CONTAINER_CLASS` and
  `OTP_TEXT_CLASS`.
- `js/nowo-auth-kit-otp.js` only handles autosubmit and the double-submit guard (audit QV-L2); showing the boxes and
  hiding the text input is otp-input.js's job. Nothing in `nowo-auth-kit.css` affects visibility; the invalid box
  style keys on `aria-invalid="true"`.
- `composer.json`: `conflict` with `nowo-tech/otp-input-bundle <1.9`; `require-dev` and `suggest` at ^1.9; demo ^1.9.

### Deprecated

- `@NowoAuthKitBundle/form/mfa_otp_widget.html.twig` (block `nowo_auth_kit_mfa_otp_widget`) is deprecated and inert:
  the field no longer has the `nowo_auth_kit_mfa_otp` block prefix, so the block never renders and a host template that
  still applies the theme (as the 1.51 docs said) renders the OtpInput widget once. It will be removed in 2.0; delete
  the `form_theme` line.

### Removed

- The translation key `mfa.field.code_digit` (the boxes are named by OtpInputBundle's `otp.digit_label`, "Character 1
  of 6").

### Fixed

- **MFA code boxes rendered twice with OtpInputBundle 1.9** (Beacon e2e `account/mfa-code-field`). AuthKit's theme
  wrapped OtpInput's widget, whose 1.9 markup renders the field again through the parent widget: with JavaScript off
  `/login/mfa` had two sets of boxes (two `[data-nowo-otp-digit="0"]`, duplicate id `mfa_code_form_code_digit_0`).
  Now the page has one set of boxes, one named input and unique ids, with JavaScript on, off, or `otp-input.js`
  blocked (kernel tests and Playwright on the demo).

## [1.51.1] - 2026-11-16

Target: 1.51.1.

### Fixed

- **MFA code field invisible on hosts with Tailwind 4** (Beacon v1.158, account page). With `otp_input.mfa_code`,
  1.51.0 relied on `nowo-auth-kit.css` to show the bound OTP boxes over their `hidden` attribute and to hide the text
  input. Tailwind 4's preflight hides `[hidden]` with a *layered* `!important`, which beats any unlayered rule, so once
  `otp-input.js` had run the text input was hidden and the boxes stayed hidden: no code field at all (account page,
  challenge and setup alike). Now `js/nowo-auth-kit-otp.js` does it: when the container gets
  `data-nowo-otp-init="1"` it removes `hidden` from the boxes and turns the text input into a hidden input (it keeps
  the value the boxes write). Visibility no longer depends on any stylesheet: without the scripts (JavaScript off,
  blocked, a host template without `_otp_input_assets`) the text input shows; without `nowo-auth-kit.css` the boxes
  still show once bound.
- Demo: the MFA account page goes through a host template (`web_ui.templates.mfa_account` extending
  `@!NowoAuthKit/mfa/account.html.twig`); Playwright covers it with the scripts loaded, a layered `[hidden]` rule, no
  AuthKit stylesheet, only `otp-input.js`, no scripts at all, and JavaScript disabled.

## [1.51.0] - 2026-11-15

Target: 1.51.0.

### Added

- **The two-step verification code can use nowo-tech/otp-input-bundle** (Beacon request 2026-11-15). New profile keys
  `otp_input.mfa_code` (default `true`, used only when `otp_input.enabled` is `true`) and
  `otp_input.mfa_code_autosubmit` (default `false`). With both the package installed and `otp_input.enabled: true`,
  the authenticator-app code of the sign-in challenge (`mfa/challenge.html.twig`), the forced setup
  (`mfa/setup.html.twig`) and the account page forms (`mfa/_code_form.html.twig`) renders with `OtpType`: one box per
  digit (`mfa.totp.digits`), numeric keyboard, `autocomplete="one-time-code"` on the first box, and pasting the whole
  code fills every box.
  - The recovery code stays a text field (different format). The challenge's "Use a recovery code instead" switch is
    still a native `<details>`, so it works with and without JavaScript.
  - Accessibility: the boxes are one group named by the field's visible label (`aria-labelledby`) and described by its
    help and error texts (`aria-describedby`); the generic OtpInput label is dropped so the field has a single name,
    and each box is named by its position (`mfa.field.code_digit`, "Digit 1 of 6", 7 locales; axe-clean in the demo).
    Errors still show on the field row.
  - **Works without JavaScript** (audit QV-M1): the field's own named input renders as a visible text input (numeric,
    `one-time-code`, `maxlength`) and the boxes stay `hidden` until `otp-input.js` has bound them
    (`data-nowo-otp-init="1"`); then the CSS shows the boxes and hides the text input. JavaScript off, assets not
    installed, a CSP block or a script error leave the single text field, so nobody is locked out of the challenge, the
    forced setup or the account page.
  - `otp_input.mfa_code_autosubmit: true` submits the form once every box is filled (`js/nowo-auth-kit-otp.js`,
    loaded with `otp-input.js`; CSP nonce on both tags) — only on the sign-in challenge and the forced setup, never on
    the account page's disable / regenerate forms; not while the recovery code field holds text; a second submit of
    the same form (Enter, the button) is blocked (audit QV-L2). New `MfaCodeFormType` options `otp_autosubmit`
    (default `false`) and `code_autofocus` (default `true`; the account page forms pass `false`, so the page no longer
    has several `autofocus`, audit QV-L3).
  - `mfa.field.code_help` takes `%digits%` (`mfa.totp.digits`) instead of a fixed 6 in the 7 locales.
  - `MfaCodeFormType` option `otp_input` (the profile's `otp_input` array, default `null` = text field), Twig form theme
    `@NowoAuthKitBundle/form/mfa_otp_widget.html.twig` (block `nowo_auth_kit_mfa_otp_widget`, applied to the code
    field only), `OtpInputTypeResolver::wantsMfaCode()` / `wantsMfaCodeAutosubmit()` / `resolveMfaCodeType()`.
  - The MFA account page now loads `otp-input.js` and the AuthKit stylesheet when the OTP assets are on.
  - Demo: `otp_input` is enabled in demo/symfony8 (Playwright: typing and pasting into the boxes).

### Unchanged

- Server-side checks: the OTP field submits the same raw string as the text field (OtpType's normaliser is not
  applied), so the length validation, the attempt limiter, CSRF and the constant-time comparison are exactly as before.
- Without the package, or with `otp_input.enabled: false` (the default), the code stays today's text field.
- Worker mode (FrankenPHP, kernel reset off): `MfaCodeFormType` keeps no state; the choice comes from each form's
  options.

### Changed

- The `otp-input.js` asset flag also requires `NowoOtpInputBundle` in `kernel.bundles` (audit QV-L1): with the package
  installed but the bundle not registered, the auth pages no longer fail with a missing `nowo_otp_input` asset package
  (also affected the password-reset code since 1.4.x).
- Rector 2.8: `NewUser::identifierFormField()` is an instance method and `IdentityCollationListener` checks the
  platform with `instanceof` (no behaviour change).

## [1.50.0] - 2026-11-15

Target: 1.50.0 (high load readiness, Beacon spec 239; new dependencies, no configuration change). See
[UPGRADING](UPGRADING.md#to-1500) and [USAGE](USAGE.md#high-load).

### Added

- **AuthKit's own transaction runner** `Transaction\AuthKitTransactionRunner` (service `nowo_auth_kit.transaction_runner`,
  nowo-tech/transaction-contract `TransactionRunnerInterface`, built on nowo-tech/transaction-doctrine 1.1). Every AuthKit
  write is one unit of work on it: one transaction, the manager's pending work flushed first on its own, the unit's
  changes flushed inside the transaction. AuthKit never runs its writes on a runner the application binds to the
  interface (that one drives the application's manager).
- **Account locks** (`Transaction\AccountLock`, `Transaction\AuthKitNamedLock`): every unit that creates an account
  (registration, invitation acceptance, social sign-up, administrator creation) runs under a database named lock of its
  identifier, folded like the identifier matcher (NFC, lower case) in the user class (`GET_LOCK()` on MySQL / MariaDB,
  an advisory lock on PostgreSQL); with `first_user_only` the registration page, and a social sign-up about to create
  the first account, lock the whole user class (audit QG-M1); a social sign-in also locks the provider identity first. The identifier checks (normaliser, the 1.49 case-variant guard, the invitation case-variant
  guard) run under the lock, plus a new re-check that the identifier is not taken, so two concurrent creations of one
  identifier never store two accounts and the second one is refused before its insert. A lock not obtained within 5 s
  is a `TransientStorageFailure`. A lock release that fails closes the connection, so a worker never keeps the lock into
  its next request (audit QG-M2). The locks are session locks: PgBouncer transaction pooling is not supported for
  AuthKit's connection, and on Galera / Percona XtraDB Cluster AuthKit's writes must go to one writer node.
- **503 / 409 on AuthKit's pages** (`EventSubscriber\StorageFailureSubscriber`, `kernel.exception` priority -64): a
  transient storage failure (deadlock, lock wait timeout, serialization failure) on an AuthKit route or controller
  answers `503 Service Unavailable` with `Retry-After`, a unique key taken meanwhile `409 Conflict`
  (`{ok: false, error: "unavailable" | "conflict"}` for JSON clients); never a 500, never SQL in the answer. The
  registration page, the invitation acceptance, the social login callback and the QR login completion let a transient
  failure through instead of turning it into a refusal (audit QG-L4). Linking the provider of an accepted invitation
  stays best effort: the invitation is already used, so the account signs in and may link the provider later.
- `Doctrine\AuthKitRows`: a new MFA credential and a new QR login challenge are written through DBAL in a savepoint; a
  unique key another request took first rolls back the savepoint only (the credential is then read again with a lock; a
  taken QR public code is drawn again, up to 5 times).
- `MfaStore::locked()`: every change of a second factor (enrolment, disabling, administrator reset, regenerated recovery
  codes, the `required_since` mark, a remembered trusted device) runs in one unit of work with the credential row locked
  first and read again (one lock order: credential, recovery codes, trusted devices).
- The real-database CI job **Load readiness** (MySQL 8.4 and PostgreSQL 16, DBAL 4 and DBAL 3): two-session deadlock,
  lock wait and named-lock tests and a two-process stress test (`tests/Database`, `AUTH_KIT_LOAD_DATABASE_URL`).

### Changed

- **Invitation acceptance** (`InvitationAcceptor`): the hand-written transaction (a nested flush, and a catch that
  rolled back again after a failed savepoint rollback, leaving the connection nested for the worker's next requests) is
  a unit of work of the runner. After a failure only the rows it touched (the invitation, the new account, what the
  grants changed) are detached; the whole application manager is no longer cleared. A transient failure is rethrown
  (503) instead of answering `not_accepted`; the invitation stays usable.
- **Social sign-in** (`SocialAccountLinker::linkAndSignIn()` / `linkOrCreate()`): one unit of work under the identity's
  and the account's locks; the hand-written transaction and the clearing of both managers are gone.
- **Closed entity managers**: a manager closed by a failed AuthKit write is no longer reset in the middle of the
  request (that detached every entity of the application, whose later changes were then silently lost). It stays closed
  for the rest of the request (the application's next flush fails loudly) and is replaced at the next request, message
  or command boundary. `UnitOfWorkBoundaries` and `PrivateEntityManagerSubscriber` are registered in every mode;
  `EntityManagerRecovery` implements `ResetInterface`.
- Registration, administrator creation, the Doctrine user writer, the password reset credential and its completion, the
  reset table, invitations, QR login challenges (claim and update in one unit), MFA and the invitation personal-data
  eraser write through the runner; no hand-written transaction and no raw flush is left.
- `MfaStore::insertDevice()` returns whether the device was stored (false while the factor is not enabled); a browser
  whose device was not stored gets no cookie and no `MfaTrustedDeviceAddedEvent` (audit QG-L3).
- After a failed unit of work, the caller's own pending changes in a manager AuthKit does not flush first (the
  application's with the private manager, every manager of a host user port unit) stay pending: only the rows the unit
  added, flushed or changed are detached, found by comparing their field values with a copy taken before the unit
  (audit QG-L1). The application's manager is still never flushed by the runner itself. Known limits (audit QGD-L1,
  code fix planned for 1.50.x): a lazy reference of yours that the failed unit only loaded counts as touched and is
  detached, and a row of yours that points (to-one) at a detached row is detached too, with its pending changes. Flush
  before calling AuthKit, or keep no pending changes on rows related to the account.
- Requires `nowo-tech/transaction-contract` ^1.0 and `nowo-tech/transaction-doctrine` ^1.1 (`doctrine/dbal` ^3.8.2 || ^4);
  PhpStanFrankenPhp ^1.4 with the four worker load-readiness rules on.

### Known issues

- Private manager / host user ports (audit QGD-L1, fix planned for 1.50.x): after a failed AuthKit unit, a lazy
  reference of yours that the unit only loaded is detached, and so is (cascade) any row of yours that points at a
  detached row; their pending changes are lost. Flush before calling AuthKit, or keep no pending changes on those rows.
- Inside a transaction the application opened (audit QGD-L2, fix planned for 1.50.x): if releasing the account lock
  fails on a live session (statement timeout, killed query), the connection is closed, which ends your transaction
  (the server rolls it back, the unit's rows included) while the AuthKit call still returns; your later statements run
  in autocommit and your `commit()` fails with "no active transaction". Very rare.

### Removed

- The unused optional `EntityManagerRecovery` argument of `MfaStore`.

### Fixed

- DBAL 4.6 deprecations: the dates of the trusted devices, the account switcher vault and the GDPR exports are converted
  through the connection instead of `Type::getType()`.

## [1.49.0] - 2026-11-14

Target: 1.49.0 (adds public API). See [UPGRADING](UPGRADING.md#to-1490).

### Added

- **Host-overridable identifier normaliser** (Symfony Beacon v1.155, REQ-SEC-004): the framework-free port
  `Identity\UserIdentifierNormalizerInterface::normalize(string $raw): ?string` (null = refused) runs **before every
  lookup by identifier**, so a host can move its identifier column (`user.email`) to a binary collation
  (`utf8mb4_0900_bin`) and still find `bob@example.com` when the person types `Bob@Example.com`. Applied to:
  - password sign-in: the AuthKit login form's `login_form[_username]` is replaced before the firewall
    (`kernel.request` priority 16), so the host's user provider, Symfony `login_throttling` and LoginThrottleBundle all
    see the normalised identifier;
  - every call of the user lookup port (outermost decorator of `UserLookupInterface`, whoever serves it: the built-in
    Doctrine lookup, a host `UserLookupInterface` or a host `UserDirectoryInterface`): magic login, password reset
    request, reset by code, social e-mail match, QR completion, MFA admin reset, admin creation (`exists()`), and the
    reset-table lookup of a row without a user id;
  - the exact re-check (`UserIdentifierMatcher::find()` / `matches()` / `matchesUser()`), which now compares the stored
    identifier with the normalised input;
  - the identifier of accounts AuthKit creates (registration, invitation acceptance, admin creation, social sign-up) is
    stored in normalised form: the factory or the host `UserCreatorInterface` receives it normalised in `NewUser`
    (immutable entities and DDD aggregates included), and `UserIdentifierMatcher::normalizeStored()` remains as a
    fallback for writable identifiers.
- `Identity\ExactIdentifierNormalizer` (default): refuses unusable values (the `ExactIdentifier` rules: empty, invalid
  UTF-8, edge white space, control / format / separator characters, more than 1024 characters) and returns everything
  else unchanged.
- `Identity\LowercaseAsciiEmailIdentifierNormalizer` (opt-in): additionally lower-cases the ASCII letters `A`-`Z` of
  any value with exactly one `@` and text on both sides (every profile, usernames included); no Unicode case folding,
  no accent stripping, no trimming.
- Option `nowo_auth_kit.identifier_normalizer`: `null` / `exact` (default), `lowercase_ascii_email`, or a service id.
  An application alias of the interface wins over the option. The build fails when the service does not implement the
  port.
- `NewUser::identifierValue()` / `normalizedWith()`; `UserIdentifierMatcher::prepareNewUser()` (checks and normalises
  the identifier of an account before the factory runs).
- `UserIdentifierMatcher::normalizeInput()` / `normalizeStored()`; optional constructor argument
  `UserIdentifierNormalizerInterface $normalizer` on `UserIdentifierMatcher`, and `UserIdentifierMatcher
  $identifierMatcher` on `UserRegistrar` and `AdminUserCreator`.

### Changed

- With the default normaliser nothing changes for usable identifiers: the typed value is queried as before (a folding
  column still finds `Bob@x` for `bob@x`) and the re-check still compares NFC + lower case. An identifier that the
  `ExactIdentifier` rules refuse (control or format characters, edge white space, invalid UTF-8) now finds no user in
  the lookup-port flows without a query; the password sign-in form leaves such a value to the user provider as before.
  BC: a stored identifier with such characters no longer gets magic links, reset e-mails, social e-mail matches, QR
  completion or the MFA admin reset (password sign-in still works); UPGRADING step 3 finds those rows.
- Account creation (registration, invitation acceptance, admin creation, social sign-up) refuses an identifier the
  normaliser refuses (`RuntimeException` "… the identifier is not usable", handled like the other registration errors).
  BC: such accounts could be created before. An empty or absent identifier is left to the host as before.
- With a normaliser other than the default, every creation path refuses an identifier whose lower-cased form is
  already stored (`UserLookupInterface::hasCaseVariant()`, raw value; until now only invitation acceptance checked it, on
  the invited e-mail, and it still does with every normaliser): a new `bob@x` can no longer take over the lookups of a legacy `Bob@x` on an exact column. The default normaliser keeps the 1.48.0
  behaviour (case variants stay distinct accounts on an exact column).

### Documentation

- UPGRADING "To 1.49.0": `lowercase_ascii_email` goes live in the same deploy as the row fix, never before, and on an
  exact store (PostgreSQL, SQLite, a binary column) the rows are fixed first; the option covers every profile and every
  value with one `@`; detection of unusable identifiers; migration of `auth_kit_mfa.user_id` (user classes that are not
  Doctrine entities), `auth_kit_account_vault.user_identifier` and `auth_kit_social_account.user_identifier`; quoted
  `"user"` for PostgreSQL; `hasCaseVariant()` receives the raw value; what the tests run.

## [1.48.0] - 2026-11-13

Target: 1.48.0 (adds public API and an asset, changes the type of two login template variables, and changes the
authorization request of the built-in google / microsoft providers). See [UPGRADING](UPGRADING.md#to-1480).

### Behaviour change (action needed only to opt out)

- **The built-in `google` and `microsoft` providers now send `prompt=select_account`**, so the provider asks which
  account to use instead of silently reusing whichever one the browser has open. Someone signed in to a personal and a
  work account at once was bound to whichever account the browser happened to have open, with no chooser on the
  provider's own error page either — an identity-correctness bug. Hosts already on AuthKit will see an account chooser
  where they did not before. To restore the previous behaviour, remove the parameter per provider with a `null` value
  (`authorization_params: { google: { prompt: ~ } }`). Custom providers are unaffected.
  See [UPGRADING](UPGRADING.md#the-account-chooser-on-google-and-microsoft-promptselect_account-148).
- **Write the migration for the new `authorization_params` column by hand** (as for this bundle's other tables, whose
  `doctrine:migrations:diff` output also proposes destructive unrelated changes because they sit outside the host's ORM
  metadata). The single `ALTER TABLE … ADD authorization_params JSON NOT NULL` that `diff` generates is refused by
  PostgreSQL but **succeeds on MySQL and MariaDB**, leaving the existing rows holding the JSON scalar `null` (MySQL) or
  the empty string (MariaDB) — not a JSON object, and not re-validated by the `ALTER`. The add / backfill / tighten
  steps, the pinned document shape (an empty map is `[]`, which is what the bundle itself writes) and an idempotent
  repair `UPDATE` scoped to exactly the states the bad `ALTER` leaves — `NULL`, the MariaDB empty string and the MySQL
  JSON `null` — are in
  [UPGRADING](UPGRADING.md#schema-write-the-migration-by-hand-148--required-on-mysql--mariadb). The entity now reads
  such a row as an empty map instead of raising a `TypeError` while hydrating, so the login and invitation pages stay
  up either way (the social gate is consulted on every render); `scopes` is read with the same tolerance.
- **A parameter embedded in a credential's `authorize_url` is no longer repeated.** That was the only pre-1.48 way to
  send one (`…/auth?prompt=consent`), and appending ours next to it would repeat the parameter, which RFC 6749 §3.1
  forbids and which Google and Entra answer with `invalid_request` — i.e. sign-in would break on upgrade with no
  action by the host. A parameter the bundle sends is now removed from the authorize URL's own query instead, the
  value from `authorization_params` (or the built-in default) winning, and the rest of the query is kept byte for
  byte. Move such a parameter to `authorization_params`, or set it to `~`, to control which value is sent.

### Added

- **Official provider brand marks on the social / SSO buttons** (`social_login.provider_marks`). The built-in
  `google`, `github` and `microsoft` buttons now render the provider's own mark next to the label, with no host
  template or configuration work: Google's branding guidelines *require* the standard colour "G" on the button and a
  verification review can be failed without it. The marks are shipped as bundle assets
  (`src/Resources/public/img/social/*.svg`, package `nowo_auth_kit`), byte for byte as each provider publishes them.
  Per provider a host can replace the mark (`path`, `package`, `on_white`), give an asset path as a bare string, or
  remove it with `false`. Any provider the bundle ships no mark for (including `apple`) renders as text only.
  Provenance, the trademark position of each mark, and why no Apple artwork is shipped: [BRAND-MARKS.md](BRAND-MARKS.md).
- `View\ProviderLink` (provider key, label, href, optional mark) and `View\ProviderMark` (asset path, package,
  white-backdrop flag), plus `SocialLogin\ProviderMarkResolver` (stateless; built-in marks and the host overrides).
  `ProviderLink::link()` hands back a plain UiKit `Link` for partials typed against it.
- Twig block `nowo_auth_kit_provider_link` (inside `nowo_auth_kit_providers`, once per provider, `_link` in scope):
  decorate or replace a single provider button without copying the providers loop.
- **Extra authorization-request parameters per provider** (`social_login.authorization_params` on the profile, and
  `SocialLoginCredential::setAuthorizationParams()` / `getAuthorizationParams()` on the credential, new JSON column
  `authorization_params`). `prompt`, `access_type`, `login_hint`, `hd`, `ui_locales` … reach the authorize endpoint
  without pasting a query string into `authorize_url`: `OAuth2Client` merges and percent-encodes the whole query, so a
  host never has to guess between `?` and `&`. Precedence, lowest first: the defaults of a built-in provider, the
  profile map, the credential's map; a `null` value removes a parameter instead of sending it empty. The column is
  added by a migration / `doctrine:schema:update`; UPGRADING carries the SQL for a hand-written migration.
- `OAuth2Client::authorizationParams()` and `OAuth2Client::RESERVED_AUTHORIZATION_PARAMS`,
  `ProviderEndpointCatalog::defaultAuthorizationParams()`. `OAuth2Client::buildAuthorizeUrl()` takes the profile map as
  a fifth, optional argument.
- `docs/BRAND-MARKS.md`.

### Security

- The protocol parameters of the authorization request stay the bundle's: `state`, `redirect_uri`, `scope`,
  `client_id`, `client_secret`, `response_type`, `code_challenge` and `code_challenge_method` — and `request`,
  `request_uri`, `response_mode`, `nonce`, `claims`, `client_assertion`, `client_assertion_type`, `code` and
  `grant_type`, each of which could carry a request of its own (at a JAR-capable authorization server, RFC 9101, the
  parameters inside a `request` object *replace* the query parameters, `redirect_uri` and `state` included) — cannot
  be set through `authorization_params`. A host that tries fails container compilation; `setAuthorizationParams()` throws an
  `InvalidArgumentException` naming the parameter; and a value written straight into the database row is dropped
  whatever its letter case, with the bundle's own parameters written last. Moving `state` or `redirect_uri` would break
  the CSRF / PKCE binding of the callback and turn the start route into an open redirect that leaks the authorization
  code.

### Fixed

- **A provider key with edge white space no longer loses its per-provider settings.** Such a credential matched the
  start route and its brand mark but not `social_login.pkce` or `authorization_params`, so it silently sent no
  `code_challenge`. `setProvider()` trims the key, and the PKCE, authorization-parameter and endpoint lookups compare
  it trimmed.

### Changed

- `social_links` / `sso_links` of the login template carry `View\ProviderLink` instead of UiKit `View\Link`. A
  template that prints `_link.label` / `_link.href` is unaffected (both keep their names); a host that type-hints
  `Link` calls `_link.link()`. The invitation acceptance page's `invitation_social_providers` rows gain `mark`.
- The provider button markup is now a mark plus a `<span class="nowo-auth-kit-providers__label">`: the mark is an
  `<img>` (host CSS cannot recolour it) in a fixed square box with `object-fit: contain` (never distorted), decorative
  (`alt=""`, `aria-hidden="true"`) so the accessible name stays the translated label, with clear space around it and a
  white backdrop under the marks that require one.

## [1.47.0] - 2026-11-13

Target: 1.47.0 (adds public API). See [UPGRADING](UPGRADING.md#to-1470).

### Added

- `Mfa\MfaUnavailableException` (a `RuntimeException`): `MfaManager::enable()` throws it, before any write, for a user
  without a usable MFA owner id or when a look-alike owner's row blocks the credential.
- `MfaOwner::usable()`, `MfaOwnerResolver::refusedReference()` / `personalDataOwner()`,
  `MfaStore::hasEnabledCredentialFor()`, `MfaCredential::getUserType()`, `SocialLoginAccount::PROVIDER_USER_ID_MAX_LENGTH`.
- Translation key `mfa.flash.unavailable` (all locales).

### Changed

- `MfaManager::enable()` throws `MfaUnavailableException` instead of a `LogicException` for a user without a usable
  owner id.

### Security

- **MFA credentials are matched byte for byte (REQ-SEC-006).** With a string owner id (users that are not Doctrine
  entities, or a string primary key), the second factor of one user was looked up by SQL only: on the default MySQL /
  MariaDB collations (case-, accent- and PAD SPACE-insensitive) an account `josé@` (or `Jose@`) resolved, re-enrolled
  and disabled the MFA credential of `jose@`, replacing its secret and recovery codes. Affected: 1.34.0 to 1.46.0.
  Now:
  - `MfaStore::credential()` / `credentialsOf()` keep only the rows whose profile, owner type and id are equal byte for
    byte (case and Unicode normalisation forms are different ids);
  - when the unique key `uniq_auth_kit_mfa_owner` still folds (table not altered yet), creating the look-alike's
    credential is refused with `MfaUnavailableException` **before** any write and never falls back to the other user's
    row: the entity manager stays open, so a look-alike account cannot break the FrankenPHP workers of a host whose
    kernel reset is off; a concurrent insert that still collides goes through `EntityManagerRecovery`;
  - `MfaOwner` refuses ids with edge white space or NBSP, control or format characters (ZWSP, BOM, bidi marks), invalid
    UTF-8 or more than 191 characters (`MfaOwner::usable()`): such a user cannot have MFA, and a user who must have MFA,
    or who enrolled under such an id before, stays at the enrolment step instead of signing in with the password alone.
    The enrolment pages show `mfa.flash.unavailable` instead of an error page.
- **Required MFA fails closed without a usable owner.** A user of a profile where MFA is required, whose id cannot be an
  MFA owner (composite, empty or over-long; now also refused characters), was let in with the first factor alone; it
  now stays at the enrolment step.
- **Binary NO PAD collation of the identity columns** (`IdentityCollationListener`, applied to the generated schema and
  migrations): MFA `user_type` / `user_id`, social `provider_user_id` / `user_id` / `user_identifier`, account switcher
  `user_identifier`, invitation `email` / `invited_by`; `utf8mb4_0900_bin` on MySQL 8, `utf8mb4_nopad_bin` on MariaDB,
  `utf8mb4_bin` only as the MySQL 5.7 fallback. Existing tables need the ALTERs of UPGRADING.
- **The PAD SPACE fallback is logged.** Both collation listeners log a warning when they fall back to `utf8mb4_bin`
  (MySQL 5.7, or a `server_version` without the patch number such as `8` or `8.0`).
- **Social login:** the exact provider subject is matched before the page limit (candidates are read by batches until
  the exact one is found), so ten or more look-alike subjects can no longer hide a link; a provider subject with edge
  white space, control or format characters, invalid UTF-8 or more than 255 characters is refused.
- **Invitations:** the open invitation of an e-mail (`findOpenByEmail`, the `merge_key` lookup) and the open
  invitations of an inviter (`findOpenByInviter`, used by `InvitationManager::revokeOpenBy()`) are matched byte for byte
  before the limit: re-inviting or revoking never reuses or closes a look-alike address's or inviter's invitation.
- **Personal data reaches legacy rows:** MFA export, erasure and user removal, and the social-link export, use the
  owner stored before this release even when its identifier is now refused (byte for byte).
- **Account switcher and social-link erasure** compare identifiers byte for byte: `AccountVaultStore::deleteForUser()`
  and the social-link personal-data eraser no longer treat a case variant or another normalisation form as the same
  identifier (1.36 to 1.46.0 compared them lower-cased and NFC-normalised).
- **The personal-data erasers match exactly:** the MFA, social-link and switcher erasers delete only rows whose stored
  identifier is byte-identical to the user's (before: lower-cased and NFC-normalised for the switcher and social links).
- Tests: `MfaLookAlikeKernelTest`, `LookAlikeIdentityTest` (look-alikes `Bob`, `bób`, `bob `, `bob\n`, NBSP, ZWSP, BOM, bidi; folding tables and
  the listener's schema; SQLite here, MySQL 8.4 and MariaDB 11.4 in the `real-databases` CI job),
  `IdentityCollationListenerTest`.

## [1.46.0] - 2026-11-12

**REQ-ARCH-001 / REQ-RUNTIME-002 (1.46.0).** Every change below is additive and opt-in: with an unchanged
configuration and unchanged host services AuthKit behaves exactly as 1.45.2 (proven by the equivalence tests against
literal 1.45.2 copies). See [UPGRADING](UPGRADING.md#to-1460).

### Added

- **Framework-free host ports (REQ-ARCH-001 rules 1 and 3).** Each of the eleven host ports typed with Symfony
  `UserInterface`, `TokenInterface`, `Request` / `Response` or the `Invitation` entity has a 1.46 twin that takes and
  returns only bundle value objects, scalars and enums:

  | Deprecated (removed in 2.0) | 1.46 twin |
  |---|---|
  | `User\UserLookupInterface` | `User\UserDirectoryInterface` |
  | `User\UserFactoryInterface` | `User\UserCreatorInterface` |
  | `User\UserWriterInterface` | `User\UserStoreInterface` |
  | `Mfa\MfaPolicyInterface` | `Mfa\MfaRequirementPolicyInterface` |
  | `MultiAccount\AccountPresenterInterface` | `MultiAccount\AccountPresentationProviderInterface` |
  | `MultiAccount\EnrolmentGateInterface` | `MultiAccount\EnrolmentPolicyInterface` (`ValueObject\EnrolmentCandidate`) |
  | `Invitation\Security\InvitationsAccessCheckerInterface` | `Invitation\Security\InvitationsAccessPolicyInterface` |
  | `Invitation\Security\InvitationActionAuthorizerInterface` | `Invitation\Security\InvitationActionPolicyInterface` (`InvitationSnapshot` instead of the entity) |
  | `Invitation\InvitationGrantInterface` | `Invitation\InvitationGrantHandlerInterface` |
  | `QrLogin\QrLoginStepUpInterface` | `QrLogin\QrLoginStepUpPolicyInterface` (`bool`, no `AccessDeniedException`) |
  | `SocialLogin\SocialCallbackHandlerInterface` | `SocialLogin\SocialCallbackStepInterface` (`ValueObject\SocialCallbackResult` instead of a `Response`; AuthKit signs in and redirects) |

  Users travel as `ValueObject\AuthUserRef` (class, id, identifier, roles; the user object hidden from dumps and
  `serialize()`), requests as `ValueObject\AuthRequestContext`. Where AuthKit must sign a user in or hash its password
  (the user ports, a social sign-in), the reference must carry your security user object (`AuthUserRef::of()`).
- **Selection rule.** A service implementing the deprecated interface is asked exactly as in 1.45 (also when it
  implements the twin too); one implementing only the twin is asked through an internal gate (`Port\*Gate`). Aliased
  ports (user lookup / factory / writer, QR step-up): alias the twin interface to your service; AuthKit points the
  deprecated id at a gate over it, so decorators of the deprecated id (AuthKit's Device Intelligence step-up included)
  keep wrapping it. The twins of the tagged ports are autoconfigured with the same tags.
- `DependencyInjection\Compiler\AuthKitPortsPass`: the build fails when a configured or tagged port service
  (`mfa.policy`, `multi_account.enrolment_gate`, `multi_account.presenter`, `invitations.security.access_checker`, the
  `nowo_auth_kit.invitation_grant`, `nowo_auth_kit.invitation_action_authorizer` and
  `nowo_auth_kit.social_callback_handler` tags) implements neither interface (1.45 silently ignored a per-profile one:
  e.g. an MFA policy implementing nothing fell back to "optional"), when the application points the twin and the
  deprecated interface at two different services, or when the service behind the twin does not implement it.
- **Framework-free event accessors (REQ-ARCH-001 rules 3 and 4).** Every AuthKit event that carried a Symfony user,
  request or token, or the `QrLoginChallenge` entity, now also offers bundle value objects, built on call from the same
  payload (no constructor or dispatch change):
  - `AuthUserRef` (`Nowo\AuthKitBundle\ValueObject`): user class (no Doctrine proxy), id (`(string) getId()`, null when
    none), identifier, role names. The user object stays reachable through `user()` but is hidden from dumps,
    `serialize()`, `json_encode()` and clones (internal `WeakMap`).
  - `AuthRequestContext`: method, path, route, client IP, user agent, locale, firewall, profile, plus `header()`,
    `query()`, `post()`, `sessionHas()` / `sessionGet()` / `sessionRemove()`. The request and session are never
    properties.
  - `QrLoginChallengeRef`: id, public code, status, user class / id, desktop label and the timestamps, with no cookie,
    IP, user-agent or approve-token hash.
  - Accessors: `userRef()` (admin user created / creating, invitation accepting / accepted, every MFA event, account
    added / removed, QR approved / completed, `CredentialsChangedEvent`, `AccountState`, `SwitchOutcome`,
    `InvitationAcceptance`); `actorRef()` (`InvitationEvent` and subclasses, `MfaResetByAdminEvent`); `issuerRef()` /
    `targetRef()` (`AdminMagicLinkIssuedEvent`); `fromRef()` / `toRef()` (`AccountSwitchedEvent`,
    `AccountSwitchingEvent`); `requestContext()` (every `AccountEvent`, `MfaLoginCompletedEvent`); `firewall()`
    (`MfaLoginCompletedEvent`); `challengeId()` / `challengeRef()` (the four QR events).
- `tests/Unit/Architecture/FrameworkFreeEventSurfaceTest`: every event and result VO exposes framework types only
  through members marked `@deprecated`.
- **Private entity manager for the AuthKit rows (opt-in, REQ-ARCH-001 rule 6).** `nowo_auth_kit.doctrine.private_entity_manager: true`
  writes and reads the bundle-owned rows (QR login challenges, invitations, MFA credentials / recovery codes / trusted
  devices, social accounts and credentials, account switcher vault) through a private entity manager created on the
  connection, configuration and event manager of the **default** entity manager (where 1.45 wrote them; the tables do
  not move). An AuthKit write then never flushes a change the application left pending in its own manager, and a failed
  AuthKit write closes only the private manager. The private manager is dropped at every outermost unit-of-work boundary
  (main request start / `kernel.terminate`, Messenger message received / handled / failed, outermost console command
  start / terminate; `Doctrine\UnitOfWorkBoundaries`, copied from PageBuilderKit 1.15.1) and at `kernel.reset`; it is
  recreated when closed, when the connection changed, or when a rollback undid rows it wrote (DBAL 4 middleware, Vault
  1.19 audits NJ-2 / NJV-1); the source manager's SQL filters are mirrored on every call. AuthKit DBAL / bulk DQL writes
  inside an open transaction run in a savepoint (`nowo_auth_kit_*`) with the option on; with the default they run
  exactly as before.
- **XML mapping (opt-in, REQ-ARCH-001 rule 2).** `nowo_auth_kit.doctrine.mapping_type: xml` maps the 9 AuthKit entities (the 8 of 1.45 plus the reset table)
  from `src/Resources/config/doctrine-xml/*.orm.xml` (same tables, columns, indexes and constraints; parity test with and
  without `table_prefix`). It also replaces the attribute driver an `auto_mapping` default manager adds for
  `Nowo\AuthKitBundle\Entity`. The files are deliberately **not** in `Resources/config/doctrine/`, so DoctrineBundle's
  auto_mapping detection keeps the attribute mapping by default. `#[Encrypted]` fields stay encrypted in XML mode (the
  encryption reads the property attributes by reflection, whatever the mapping driver).
- **Reset credential off the user (REQ-ARCH-001 rule 2).** `profiles.<name>.password_reset.storage: user_entity|table`
  (default `user_entity`: unchanged). With `table`, the hashed reset credential lives in the bundle-owned
  `auth_kit_password_reset` table (`Entity\PasswordResetRequest`, honours `doctrine.table_prefix`), which references the
  user by class + id (or by identifier when the user has no id), with no Doctrine relation. A reset request never
  writes the user and never flushes an entity manager: the row is written and read with DBAL statements on the
  connection of the manager that maps the AuthKit entities (fresh reads in worker mode). The user of a row is found
  again through `UserLookupInterface::findById()` (`findByIdentifier()` without an id), so non-Doctrine users work.
  `TablePasswordResetTokenManager` applies exactly the rules of the user-entity storage (same token / code generation
  and hashes, constant-time code check, expiry, one pending credential per user, `max_code_attempts` budget,
  enumeration-safe answers): `ResetStorageEquivalenceTest` runs the same scenario against both storages for every
  delivery and both user kinds and requires identical outcomes. A profile is routed by `ProfilePasswordResetTokenManager`
  (registered as `PasswordResetTokenManagerInterface` only when a profile uses `table`).
- `PasswordResetTableInvalidationListener` (onFlush, registered only with a `table` profile): a change of the
  identifier field or of `password_reset.password_field` of a table-profile user in a flush, or its deletion, deletes
  its rows (SEC-004 L6 for the table). `CredentialsChangedEvent` clears the row through the token manager as before.
- `doctrine.register_mapping: auto` also maps the entities when a profile uses `storage: table`; `register_mapping:
  false` with a `table` profile fails the build.

### Security (audit NV, before release)

- **Reset table matched byte for byte (NV-M1).** With `password_reset.storage: table`, the rows of a user (code
  check, delete on a new request / credential change / erasure) are selected by SQL and then kept only when class and
  id (or, for users without an id, the identifier) are equal byte for byte in PHP; deletes go by primary key. A
  case-, accent- or PAD SPACE-insensitive MySQL / MariaDB collation (`jose` = `JOSÉ` = `jose `) could otherwise have
  let one user's reset code reset a look-alike account. On MySQL / MariaDB the identity and hash columns also get a
  binary collation in the generated schema (`PasswordResetCollationListener`; house rule LQ). Test:
  `ResetTableExactMatchTest`.
- **Only the newest credential of a user resolves (NV-L1)**, even when two concurrent requests stored two rows.
- **Expired rows are purged (NV-L2)** at every new reset request.
- **`mfa.policy` fails closed (NV-L4):** a configured policy service that implements neither interface (e.g. a factory
  service the build could not check) now throws a `LogicException` instead of making MFA optional.
- **`SocialCallbackResult` (NV-I1)** refuses a backslash or a control character in the redirect URL.

### Changed

- The reset table entity is `PasswordReset\Entity\PasswordResetRequest` and is mapped only when a profile uses
  `password_reset.storage: table` (NV-I3): the migrations of other hosts never gain `auth_kit_password_reset`.
- `EnrolmentCandidate` also carries `rememberMe`, `tokenClass` and `isFullyAuthenticated()` (NV-L3).
- `PasswordResetTokenManager`: the token / code generation, the stored hash form, the code check and the attempt key
  moved unchanged into `PasswordResetCredentials` (internal), shared by both storages.
- `PasswordResetTokenManagerInterface` is now aliased explicitly in `services.yaml` (to `PasswordResetTokenManager`, as
  the single-implementation autowiring alias did before).
- `MfaManager` asks UserKit >= 1.15 for the session registry hash through `sessionHash(sessionRef())` instead of the
  deprecated `currentHash()` (same hash; UserKit < 1.15 keeps the old call). The dev requirement on UserKit is ^1.15.

### Deprecated

- The eleven port interfaces above (`@deprecated`; Symfony's DebugClassLoader reports an application class
  implementing one in debug mode). They keep working unchanged until 2.0.
- The framework-typed members of the events and result VOs (Symfony `UserInterface`, `Request`, `TokenInterface`, the
  `QrLoginChallenge` entity), replaced by the accessors above; removed in 2.0. No runtime deprecation is triggered
  (they are public readonly properties).
- `nowo_auth_kit.doctrine.private_entity_manager: false` (explicit) is deprecated: the private entity manager becomes
  the only mode in 2.0. The default (`null`, not set) keeps the 1.45 behaviour **without** a deprecation in 1.46 (a
  build deprecation for every host would fail every `failOnDeprecation` suite, AuthKit's own included); set it to
  `true` before 2.0.

### Tests

- `PortEquivalenceTest`: every port decision (MFA requirement, invitation administration access, enrolment gate,
  account presentation, invitation action authorizers, invitation grants, social callback handler selection) through
  the deprecated interface, the twin, a class implementing both and a class implementing neither equals the LITERAL
  v1.45.2 code (`tests/Support/Legacy/Legacy145PortDecisions.php`): same answers, exceptions and fallbacks.
  `scripts/mutation-check-port-equivalence.php` applies 21 mutations of the dispatch and gates; all are killed.
- `PortGatesTest`, `AuthKitPortsPassTest`.
- `DddHostKernelTest`: a non-Doctrine security user served only through the twin user ports, `password_reset.storage:
  table`, `doctrine.mapping_type: xml`, `doctrine.private_entity_manager: true` and a twin QR step-up policy:
  registration, sign-in and the full password reset over HTTP; a pending host Doctrine change is never flushed; the
  Device Intelligence decorator still wraps the step-up gate.
- `TwoIdentitiesWorkerKernelTest` (REQ-RUNTIME-002): one kernel driven through `http_kernel` (no services resetter),
  500 rounds alternating two identities (sign-in page and form login, signed-in identity, reset request from a
  signed-out browser): no cross-identity response or reset credential, memory within 4 MiB after the warm-up.
- `PrivateEntityManagerKernelTest` (QR / invitation / MFA / social writes leave a pending host insert unflushed),
  `LegacyEntityManagerKernelTest` (1.45 default flushes it), `PrivateEntityManagerPartsTest`,
  `PrivateEntityManagerWorkerKernelTest` (one kernel, no services resetter, 600 requests alternating two users, 4 MiB
  margin), `PrivateEm*KernelTest` (the MFA flow / account, invitation flow / services, auth pages + QR, host extensions
  + social callback, multi-account flow and GDPR ports suites re-run with the option on), `XmlMappingParityTest`,
  `XmlMappingMfaFlowKernelTest`, `UnitOfWorkBoundariesTest`, `PrivateEntityManagerSubscriberTest`,
  `PrivateEntityManagerConfigTest`, `LintContainerKernelTest` (default, MFA, private EM, XML + private EM).
- Reset table: `ResetStorageEquivalenceTest` (both storages, identical decisions), `ResetTableKernelTest` (incl. a
  600-iteration two-user worker test), `TablePasswordResetTokenManagerTest`, `ProfilePasswordResetTokenManagerTest`,
  `PasswordResetStorageConfigurationTest`.
- Events: `FrameworkFreeEventAccessorsTest`, `FrameworkFreeEventSurfaceTest`, and the VO tests (`AuthUserRefTest`,
  `AuthRequestContextTest`, `QrLoginChallengeRefTest`, `AuthUserRefsTest`, `AuthRequestContextsTest`).
- `LintContainerKernelTest` also lints the reset-table kernel and the DDD host kernel.

## [1.45.2] - 2026-11-11

### Security

- **MFA: a nested flush could drop a committed password change (1.45.1, audit MD-A-L1).** 1.45.1 keyed the
  password-change memo by entity manager and emptied it at every `onFlush`; a flush of the same manager from a
  lifecycle callback inside the outer commit (Doctrine calls it unsupported) dropped the outer flush's users, so the
  trusted devices survived the password change. The memo is now keyed by unit of work (object id checked through a
  `WeakReference`): a nested flush of the same unit of work keeps the outer users, an entry of a unit of work that is
  gone is never carried over, and `onClear` (also run when a failed commit closes the manager) drops that unit of
  work's users. The request / console / Messenger boundaries and `kernel.reset` stay. Tests:
  `MfaPasswordChangeWorkerKernelTest::testANestedFlushOfTheSameUnitOfWorkKeepsTheOuterUsers`.

## [1.45.1] - 2026-11-11

### Security

- **MFA: a failed flush could make a later flush forget another user's trusted devices in FrankenPHP worker mode
  with the kernel kept alive and not reset (1.34.0 – 1.45.0).** `MfaPasswordChangeListener` kept the users whose
  password changed from `onFlush` until `postFlush`, and only `kernel.reset` emptied it otherwise. A flush that threw
  after `onFlush` left its user in the listener, and the next flush in that worker (any request, any user) forgot that
  user's trusted devices. The memo is now kept per entity manager, emptied at every `onFlush` and at the request /
  console / Messenger boundaries (main `kernel.request`, `kernel.terminate`, `console.terminate`,
  `WorkerMessageReceived/Handled/FailedEvent`); `kernel.reset` still empties it (REQ-RUNTIME-002). Tests:
  `MfaPasswordChangeWorkerKernelTest` (one kernel, no reset, two users alternating, 500 requests, memory margin) and
  `MfaPasswordChangeListenerTest`. Worker audit: W-05 in `docs/FRANKENPHP-WORKER-AUDIT.md`.

## [1.45.0] - 2026-11-11

### Added

- **GDPR erasure and export ports** (Beacon re-audit extraction 4): `InvitationPersonalDataEraserInterface` /
  `InvitationPersonalDataExporterInterface` (default `DoctrineInvitationPersonalData`) with the
  `InvitationPersonalDataSubject` value object (`fromEmail()`, `fromUserIdentifier()`), `InvitationErasureResult` and
  `InvitationPersonalDataErasedEvent` (after the port's own commit only); `SocialAccountPersonalDataExporterInterface`
  (default `DoctrineSocialAccountPersonalDataExporter`) with `SocialAccountPersonalDataSubject`. Erasing an e-mail
  deletes the invitations sent to it; erasing an identifier revokes the actor's open invitations and clears it from
  `invited_by`, `last_sent_by`, `revoked_by` and `accepted_by`. Exact `===` re-check after the SQL pre-filter, DBAL
  statements in batches, joins the caller's transaction, no flush, no per-call state. See
  [USAGE](USAGE.md#gdpr-erasure-and-export).
- **UserKit bridge**: with UserKit installed and the entities mapped, the eraser `auth_kit_invitations` (priority 200)
  and the export sections `invitations` and `social_accounts` (priority -50) register automatically, whatever the
  features' modes. New config `nowo_auth_kit.personal_data.enabled` (default `true`) and `personal_data.subject_resolver`
  (SPI `InvitationPersonalDataSubjectResolverInterface`).
- **Behaviour change:** with UserKit installed (and the AuthKit entities mapped), a UserKit account erasure now also
  revokes the open invitations the erased user sent, deletes the invitations sent to their address and sets their
  identifier to `null` in `invited_by`, `last_sent_by`, `revoked_by` and `accepted_by`. If you must keep these records
  (retention obligations, Art. 17(3) GDPR), set `nowo_auth_kit.personal_data.enabled: false`. See
  [UPGRADING](UPGRADING.md#unreleased).

## [1.44.0] - 2026-11-11

Opt-in post-login target guard (same-origin HTML pages only, deny-lists, host voters) and an opt-in JSON 401 for background requests of expired sessions. See [UPGRADING](https://github.com/nowo-tech/AuthKitBundle/blob/v1.44.0/docs/UPGRADING.md#to-1440).

### Added

- **Post-login target guard** (opt-in, `nowo_auth_kit.login_target.enabled`): after any sign-in of a guarded firewall
  (form login, login link, magic link, social, QR, registration), a redirect target that is not a same-origin HTML page
  reachable with GET (API, JSON, feed, export, asset, Mercure, health, ingest, logout, another origin, `//evil`,
  `/\evil`, `javascript:`, raw CR/LF…) is replaced by a fallback page (`fallback_provider`, `fallback_route`, the
  profile's `login_success_route`, then `/`), and a refused saved target is removed from the session. Configurable
  denied path prefixes / patterns, route names / patterns, `html: false` route option, `_format`, JSON / streamed /
  file controllers and unknown routes. Host port `LoginTargetVoterInterface` (autoconfigured, plain value object
  `LoginTarget`) and `LoginTargetFallbackProviderInterface`. With `preserve_on_background_requests` (default), a
  background call of a signed-out session no longer replaces the page saved as the target. `LoginTargetPolicy` is
  always registered for host code. Path rules see the path raw and percent-decoded once (like the router), prefixes
  compare case-insensitively, and a deny pattern failing at run time denies (audit LT-L1, LT-I4). See
  [LOGIN-TARGET.md](LOGIN-TARGET.md). (Beacon re-audit 2026-11-11, item 5.)
- **Expired-session 401** (opt-in, `nowo_auth_kit.session_expired.enabled`): a fetch / XHR / JSON request of a guarded
  stateful firewall that needs authentication gets a `401 application/problem+json` (`code: session_expired`) with a
  configurable marker header (`X-Auth-Kit: session-expired` by default) instead of a `302` to the login page, and is
  not saved as the post-login target. Page navigations, fully authenticated denials (403) and stateless firewalls are
  unchanged.
- `LoginTargetCacheWarmer` (when `login_target` is enabled): builds the non-page route table at cache warm-up, so
  sign-ins never load the route collection outside debug, and checks that every fallback route exists and needs no
  parameters (audit LT-L2, LT-I4).

### Changed

- `MfaContainmentSubscriber` handles `kernel.exception` at priority 4 (was 2), so a pending second step always answers
  first, before the expired-session responder (2) and the firewall (1) (audit LT-I5). No change for hosts without
  `session_expired`.

## [1.43.0] - 2026-11-11

Closed-manager recovery resets only AuthKit's own entity manager, never a host one; new validated doctrine.entity_manager option. See [UPGRADING](https://github.com/nowo-tech/AuthKitBundle/blob/v1.43.0/docs/UPGRADING.md#to-1430).

### Fixed

- A failed bundle write no longer resets closed entity managers of the host: `Doctrine\EntityManagerRecovery` used to
  call `ManagerRegistry::resetManager()` on **every** closed manager of the registry. It now resets only the bundle's
  own managers: the one the failed write went through and the manager of the AuthKit entities
  (`getManagerForClass()`, always included). Rule 6 of the bundle architecture bar. Standard hosts (one default
  manager) see no change.

### Added

- `nowo_auth_kit.doctrine.entity_manager` (default `null`): an additional entity manager that maps the AuthKit entities
  (the host maps them there itself), reset by the bundle too. It only adds to the managers above (audit LD-AK-M1). The
  build fails when the manager does not exist or does not map `Nowo\AuthKitBundle\Entity`. The bundle mapping and
  writes stay on the default manager; a dedicated manager is not supported yet.
- `EntityManagerRecovery::run()` takes an optional second argument, the manager the write goes through.

## [1.42.0] - 2026-11-10

Target 1.42.0. Invitation follow-ups from Symfony Beacon's adoption (spec 191). Additive; every default keeps the 1.41
behaviour.

### Added

- `InvitationAcceptor::acceptExisting(UserInterface $user, Invitation $invitation, string $email)`: an existing account
  accepts an invitation addressed to its e-mail (e.g. "Account → Organizations"), so a host no longer calls
  `InvitationRepository::claim()` itself. Same checks as the accept page: invitations enabled and a registration mode
  other than `disabled`, a pending invitation (`expired` reported, accepted / revoked: `no_invitation`), the account's
  e-mail equal to the invited one (`sameEmail()`: ASCII case-insensitive, otherwise NFC byte-equal; `email_mismatch`),
  `InvitationAcceptingEvent` (now with `user` / `isExistingAccount()`), then one transaction with the single-use
  conditional claim of the current link (a resend, revoke or concurrent acceptance in between: `not_accepted`) and the
  `InvitationGrantInterface` services; `InvitationAcceptedEvent` after the commit with `existingAccount: true`. No
  account is created and no `UserRegisteredEvent` is dispatched. An invitation that still carries a grantable role is
  refused (`not_accepted`): AuthKit never changes an existing account's roles.
- `InvitationAcceptedEvent`: scalar `userClass`, `userId`, `userIdentifier`, `existingAccount`, plus `invitationId()` and
  `profile()` (like the 1.41 user events).
- `InvitationManager::inviteBatch(?UserInterface $actor, string $profile, list<InvitationRequest>)`: a bounded host batch
  (e.g. "import project members") counted as one send of the inviter (`invitations.batch.rate_limit` batches per
  `batch.rate_window`) instead of one per invitation against `invite_rate_limit`. Opt-in and capped:
  `invitations.batch.max_size` (default `0`: refused with a `LogicException`; at most 500). Every request is validated
  before anything is sent; the role, authorizer and registration checks and the per-address / per-invitation limits
  still apply to each invitation. A PHP API only: no route or request parameter reaches it.
- `attempt_limiter.cache_pool` (default `cache.app`): the PSR-6 pool of `AuthKitAttemptLimiter` (every rate limit and
  lockout), e.g. a shared Redis pool, or a filesystem pool so HTTP-level limit tests survive kernel resets.
- `invitations.social.keep_pending_on_mismatch` (default `false`): after an `email_mismatch` the invitation stays
  pending in the session, so the invitee can retry with another provider account or the form without reopening the
  link. The invitation itself was never consumed by a mismatch.
- `invitations.social.accept_page` (default `false`, needs `social_login.mode: enabled`): the accept page lists the
  enabled social providers (enterprise SSO excluded), each a CSRF form bound to the invitation posting to
  `invitations.routes.social` (`/invitation/social/{provider}`, `nowo_auth_kit_invitation_social`, POST, rate limited
  like the accept page). `InvitationAcceptController` then owns the OAuth callback (it implements
  `SocialCallbackHandlerInterface`, tagged only when a profile opts in): `acceptPendingForSocial()`, the provider
  identity linked through `SocialAccountLinker::linkOrCreate()`, the sign-in last. `invitations.social.name_field`
  puts the provider's display name into a registration field. New notices `social_mismatch` and `social_failed`.
- The accept page template receives `invitation` (`InvitationSnapshot`: read-only, never the token nor its hash) and
  `invitation_social_providers`; block `nowo_auth_kit_invitation_providers`. `InvitationAcceptor::snapshot()`.
- `Invitation\Event\InvitationOpeningEvent` and `InvitationAcceptor::precheck()`: when the accept page is about to show
  the form (GET) and before a social acceptance starts, a host may refuse with a translatable reason (e.g. no seat
  left). The new `unavailable` notice shows it; nothing is consumed and the session entry stays, so the same link works
  once the host allows it. Only reached with the current token of a pending invitation: unknown, used, revoked and
  replaced links keep the one neutral `invalid` page and dispatch nothing; a throwing listener refuses.
- Audit KL (before the tag): the social start issues the OAuth state itself and the session marker keeps that state
  and the invitation, so only that callback is taken over (KL-L2) and only for that invitation — another link opened in
  between answers the neutral page and nothing is accepted (KL-L1); `accept_page` with
  `social_login.link_existing_account: deny` is refused at compile time (KL-L3); `acceptExisting()` requires an
  account of the profile's `user_class` (KL-L4); `InvitationAcceptedEvent::$userClass` without the Doctrine proxy class
  (`UserIds::className()`, KL-I7); a sign-in failure after a committed social acceptance shows the new `accepted` notice
  (KL-I8); the provider display name loses control / bidi characters and is capped at 180 characters (KL-I10); docs on
  the pool, batch bounds, host transactions, the pre-check cost and the snapshot (KL-I2 – I6).
- Translations (all locales): `invitation.page.accepted_*`, `unavailable_*`, `social_mismatch_*`, `social_failed_*`,
  `back_to_invitation`, `social_heading`, `social_continue`, `social_hint`.

### Changed

- `InvitationAcceptingEvent` takes an optional third constructor argument `?UserInterface $user` (null for a new
  account, as before).
- `InvitationAcceptedEvent` takes an optional fourth constructor argument `bool $existingAccount = false`.
- `InvitationAcceptController` takes new trailing optional constructor arguments (social gate, credentials, CSRF-only
  form factory, linker, clock, logger).

## [1.41.0] - 2026-11-09

Target 1.41.0. User ports for DDD / hexagonal hosts (additive; the defaults keep the earlier Doctrine behaviour).

### Added

- `User\Event\UserRegisteredEvent` (profile, user class, scalar `userId`, identifier, `UserCreationSource` `form|invitation|social|admin`, roles): dispatched once the account is stored — after the flush of the registration page and of admin creation, after the commit of an invitation acceptance and of `SocialAccountLinker::linkAndSignIn()`. Not dispatched for a rolled-back account (`first_user_only` race, failed acceptance or sign-in).
- `PasswordReset\PasswordResetCompletedEvent` (profile, user class, scalar `userId`, identifier): dispatched by `PasswordResetCompleter` after the new hash is stored.
- `User\UserFactoryInterface` (builds the user from a `User\NewUser` DTO), `User\UserWriterInterface` (`add`, `remove`, `changePassword`, `save`; `User\DuplicateUserException`) and `User\UserLookupInterface` (`findByIdentifier`, `findById`, `countUsers`, `hasCaseVariant`), aliased to `PropertyAccessUserFactory`, `Doctrine\DoctrineUserWriter` and `Doctrine\DoctrineUserLookup`. `UserRegistrar`, `AdminUserCreator`, `SocialAccountLinker`, `PasswordResetCompleter`, `PasswordResetUserResolver`, `MagicLoginUserResolver`, `RegistrationGate`, `QrLoginCompleteController` and `MfaAdminController` go through them, so the security user no longer has to be a Doctrine entity with a no-argument constructor and writable properties.
- `password_reset.password_field` (per profile, default `password`): the password property whose change in a Doctrine flush clears a pending reset credential (was hard-coded `password`).
- `User\Event\CredentialsChangedEvent`: dispatched by the host after it changes a password or identifier outside Doctrine; AuthKit forgets the MFA trusted devices (`password_changed`) and clears the pending reset credential.
- Hardening of the host-port paths (audit JW):
  - JW-A1: social `link_existing_account: reset_password` saves the replaced password through `UserWriterInterface::save()` inside the link transaction, so a writer that defers to `save()` cannot keep a pre-registered password. Default path: one extra persist/flush of the user, in the same transaction for `linkAndSignIn()`.
  - JW-A2: with a non-Doctrine writer, a failed invitation acceptance (refused by a grant, failing flush) or social sign-in removes the account it created (`UserWriterInterface::remove()`), because the host store is not rolled back with the bundle's transaction. A failing removal does not hide the original error.
  - JW-A3: social e-mail linking and QR completion re-check the identifier stored on the user returned by `UserLookupInterface` (NFC + lower-case, `UserIdentifierMatcher::matchesUser()`), so a host lookup looser than the contract cannot link or sign in another account. The contract now says to return null when several users match.
  - JW-A4: with a non-Doctrine writer, AuthKit dispatches `CredentialsChangedEvent` itself after password reset completion and the social password replacement, so MFA trusted devices are forgotten. The Doctrine default does not dispatch it (its `onFlush` listeners already run).
  - JW-A7: `NewUser::$formData` is a `#[SensitiveParameter]`, and `NewUser::__debugInfo()` masks the submitted values and the password.

### Changed

- `nowo:auth-kit:create-admin`'s "already exists" check and the MFA admin page look the user up through `UserLookupInterface::findByIdentifier()`, i.e. with the exact stored-identifier rule of the other flows (SEC-004 H1) instead of a plain `findOneBy()`: on an accent-insensitive collation a look-alike identifier no longer matches there.
- Social `link_existing_account: reset_password` writes the random password through `UserWriterInterface::changePassword()`: the default writes the property of the `registration_fields[]` entry of type `password` (default `password`; it was always `password`).
- `PasswordResetUserResolver::findByIdentifier()` and `MagicLoginUserResolver::findByIdentifier()` return `?UserInterface` (was `?object`; a non-user row is now `null`).
- The constructors of the services above take the ports as new trailing optional arguments (without them the Doctrine defaults are built); `MfaAdminController` takes `UserLookupInterface` as a new last argument and no longer uses `ManagerRegistry`.

### Documentation

- USAGE: new section "Using it from a DDD / hexagonal application" (where the bundle sits in a hexagonal host, the user ports, events and DTOs to build an anti-corruption layer on, and the known limitations).

## [1.40.0] - 2026-11-08

Twig blocks for the recovery codes page actions (Beacon AK-1 gap). Audit: Appendix IL, Pass.

Markup only: Twig blocks for the actions of the recovery codes pages. Nothing security-relevant changed (see
[SECURITY](SECURITY.md#1400-markup-only)).

### Added

- `mfa/recovery_codes.html.twig` (sign-in, after the forced enrolment): block `nowo_auth_kit_mfa_codes_actions` replaces
  the download paragraph inside the codes panel, block `nowo_auth_kit_mfa_continue_button` holds the submit button of
  the Continue form (the form and its CSRF field stay the bundle's). Hosts can give the actions their icons
  (`mfa/_codes_actions_kinds.html.twig`, UiKit `export` kind) without copying the page.
- `mfa/account_codes.html.twig`: the same `nowo_auth_kit_mfa_codes_actions` block, and `nowo_auth_kit_mfa_codes_done`
  around the Done link.
- `mfa/_codes.html.twig`: optional variable `codes_actions` (rendered markup that replaces the download paragraph).

### Changed

- `mfa/_codes_actions_kinds.html.twig` draws the `save` (Done) kind only when `mfa_account_url` is defined, so it also
  fits the sign-in page. Default output of every page is byte-identical to 1.39 (tests against the 1.39 copies).

## [1.39.0] - 2026-11-07

**1.39.0** (minor), with UserKit 1.13. See [UPGRADING](UPGRADING.md#to-1390). REQ-SEC-004: Pass (good) / Low, Appendix HU (`c93cac1`).

### Security

- A rollback registers the earlier session at once through `UserSessionManager::adopt()`: a revocation waiting on the
  row, a sign-out everywhere or idle expiry right after it reach the session, and one row remains (GY-L7, HP-I2).
- With UserKit 1.13, a rolled-back password change no longer fires `password_changed` or ends other sessions (HP-L2).

### Fixed

- A first social link in add mode keeps the account just added to the switcher when `password_changed` fires after the
  sign-in. Its entries in other browsers still go (HU-L1). If a transaction is open across the response, the event fires
  at terminate and the account has to be added again.

### Changed

- **Requires UserKit 1.13 when installed** (`conflict: <1.13`): `restore()` calls `adopt()`.
- A `password_changed` listener failure no longer undoes a first link: it runs after the commit (HU-I2).

## [1.38.0] - 2026-11-07

Planned **1.38.0** (minor). See [UPGRADING](UPGRADING.md#to-1380).
REQ-SEC-004: Appendix HP, Pass (good) / Low, verified on `98d988a`.

### Added

- `mfa/account.html.twig`: block `nowo_auth_kit_mfa_account_before`.
- `mfa/account_codes_grid.html.twig`: block `nowo_auth_kit_mfa_codes_actions`, and variable
  `nowo_auth_kit_mfa_codes_heading` (`h1` to `h3`). Without it the heading is an `h1`, or an `h2` when the `before` block
  has content.
- `mfa/_codes_actions_kinds.html.twig`: the codes page actions as UiKit kinds (`export`, `save`). Opt-in.
- The grid declares `list-style: decimal` on its list.
- `SocialAccountLinker::linkAndSignIn()`: link and sign-in as one transaction, for callback handlers too.

### Security

- A failed social sign-in no longer replaces the local password, creates an account or leaves a link: the link and the sign-in run in one transaction, and a firewall that cannot sign in is refused before linking (GY-L9). On PostgreSQL an aborted transaction counts as a failed sign-in, not as a success (HP-L1). Events dispatched inside it have already fired, and a revocation in UserKit's cache store stays (HP-L2).
- A listener throwing during a social, QR, registration, invitation or magic link confirm sign-in no longer leaves the session signed in, and an earlier session of another user is restored (GY-L10, HP-L3). The QR challenge stays consumed, and the account or accepted invitation stays. The firewall's own authenticators are not covered.

### Fixed

- Registration and invitations work on a firewall without `form_login`, through `form_login` else the firewall's only
  authenticator or `login_link`. On a firewall that cannot sign in they refuse before creating the account or consuming
  the invitation, instead of a 500 after it. QR likewise keeps the challenge unconsumed.

## [1.37.1] - 2026-11-07

Planned **1.37.1** (patch). See [UPGRADING](UPGRADING.md#to-1371). REQ-SEC-004: Appendix GY, Pass (good) / Low, verified on `c124852`.

### Fixed

- Social sign-in and QR completion answered 500 ("Too many authenticators") on a firewall with two or more
  authenticators, such as `form_login` + `login_link`. They now pick `form_login`, else `login_link`. Firewalls with one
  authenticator behave as before. Affected: social from 1.9.0, QR from 1.12.0, both through 1.37.0.

## [1.37.0] - 2026-11-06

Planned **1.37.0** (minor). Everything is opt-in; hosts that change nothing get the same output. See
[UPGRADING](UPGRADING.md#to-1370), which lists the two exceptions for hosts with `magic_login.mode: disabled`.
REQ-SEC-004: Appendix GY, Pass (good) / Low, verified on `7f40257`.

### Added

- `web_ui.templates.mfa_account` and `web_ui.templates.mfa_account_codes`: the account and new-recovery-codes pages
  render the configured template with the same variables (`MfaAccountController` used fixed paths). The defaults are
  the current files.
- `mfa/account_codes_grid.html.twig`: bundled alternative for the recovery codes page (warning panel, numbered grid,
  one row of actions, block `nowo_auth_kit_mfa_codes_before`). Select it with `web_ui.templates.mfa_account_codes`.
- `magic_login.availability_checker` and `password_reset.availability_checker` (service id of a
  `FeatureAvailabilityCheckerInterface`, per profile, default null). False removes the link from the sign-in page and
  the embed, sets `magic_login_enabled` / `password_reset_enabled` to false and answers 404 on the request route (magic
  login) or the request, link and code routes (password reset). A checker that throws counts as false. When set, it
  replaces `outbound_mail_ready_checker` for that link.
- `SocialCallbackHandlerInterface` (tag `nowo_auth_kit.social_callback_handler`, autoconfigured): a host handler takes
  over the last step of the OAuth callback, after AuthKit verified the state, PKCE and the code exchange, in place of
  the default link-and-sign-in. `handleFailure()` can answer a callback that proved its state and then failed.

- `SocialCallbackContext::verifiedEmail()`: the provider's e-mail only when it is verified.
- `auth_kit_social_account` UserKit eraser (social links), with UserKit installed and the entities mapped.

### Security

- A handler that throws after signing in no longer leaves the session signed in, and every handler failure is logged by
  class. HTTP exceptions keep their status; anything else takes the failure path (GY-L1, GY-I1).
- A callback that does not prove its OAuth state no longer burns the pending state or reaches `handleFailure()`. This
  also stops a crafted `?code=x&state=junk` link burning the state in the default flow (GY-L2, partly in 1.36.1).
- **Behaviour change:** `magic_login.mode: disabled` now stops issued links on AuthKit's check route and confirm page,
  and `AdminMagicLinkIssuer` refuses with `feature_disabled` (GY-L4, also in 1.36.1).
- Erasure no longer depends on the feature being on: dormant `auth_kit_mfa` and `auth_kit_account_switcher` erasers run
  while no profile enables the feature, and missing tables are tolerated (GY-L5, also in 1.36.1).

- A handler failing after signing in over an existing session restores that session and removes only the failed
  account from this browser's switcher; the failed sign-in's remember-me cookie is never sent. A handler that signed out
  by itself and then throws gets the failure path instead of a 500 (GY-L6, GY-I10). The rollback clears the failed account first, so an error during it cannot leave that account signed
  in, and a session UserKit already reports revoked or expired is not restored (GY-L8, GY-L7 in part).
- Erasers and vault deletes compare the fetched identifier in PHP, so a look-alike on an accent-insensitive collation
  is not deleted (GY-I8, also in 1.36.1).

### Fixed

- `SocialAccountLinker` stores an object id (a `Uid`) as its string, not the user identifier; the social eraser also
  removes rows stored the old way, only where both `user_id` and `user_identifier` hold the identifier.
- `check-no-raw-html-form.sh` works with BusyBox grep and fails closed when grep or find cannot run, or finds no Twig
  file (GY-I12, GY-I15).
- `accounts/_switcher.html.twig` renders `_target_path` through a form widget (REQ-TWIG-005). The input gains an `id`
  and `check-no-raw-html-form` now runs in CI (GY-I6).
- `AvailabilityCheckersPass` follows parent definitions (GY-I2).

### Changed

- `SocialLoginCheckController::check()` returns `Response` instead of `RedirectResponse` (the default flow still
  redirects). The controller is final; only code calling it directly and relying on the narrower type notices.
- `Configuration::PAGE_TEMPLATES` and `AuthPageFactory::pages()` gain `mfa_account` and `mfa_account_codes`, so the
  deprecated `templates.<page>` aliases and the resolved `templates` array of a profile have two more keys.

## [1.36.1] - 2026-11-05

Patch release. See [UPGRADING](UPGRADING.md#to-1361).

Planned **1.36.1** (patch): follow-ups of the REQ-SEC-004 audit of 1.36.0 (appendix FH).

### Fixed

- **MFA erasure of natural-key users after an identity eraser (FH-I6):** `MfaPersonalDataEraser::supports()` returns
  true for every `UserInterface`. UserKit calls `supports()` with the user only, after the higher-priority erasers ran,
  so the previous stored-rows check could not use the original identifier and skipped a natural-key user of a
  profile with MFA off (rows left from an earlier profile) whose identifier a host eraser above priority 200 had
  already anonymised. `erase()` still deletes nothing for a user without rows; `supports()` no longer queries.

### Documentation

- `MfaManager::eraseUser()` / `hasStoredCredentials()` and MFA.md "Personal data": `$originalIdentifier` is trusted
  input, pass only the identifier captured from this user (FH-I8); the identifier fallback assumes the owner id is the
  identifier when they are equal, and the natural-key cases where that can match another user (FH-I7); rows survive
  when no profile has `mfa.enabled` (the eraser is not registered).

## [1.36.0] - 2026-11-05

Minor release. See [UPGRADING](UPGRADING.md#to-1360).

### Added

- **MFA personal data (DATA-AUTHKIT-MFA-ERASE-EXPORT).** With UserKit personal data enabled: the eraser
  `auth_kit_mfa` (`Mfa\PersonalData\MfaPersonalDataEraser`, priority 200) deletes the TOTP secret, recovery codes and
  trusted devices of the erased user (`MfaManager::eraseUser()`, `MfaStore::deleteWithoutFlush()`: DBAL deletes inside
  UserKit's transaction, no flush); the export section `mfa` (`Mfa\PersonalData\MfaPersonalDataExportProvider`,
  priority -50, `MfaManager::exportUser()`): enrolment date, method, unused recovery code count and trusted devices
  (label, created, last used, expiry), never the secret or the codes. The eraser deletes the user's MFA rows in every
  profile, and for owners keyed by the user identifier (e-mail natural key, non-Doctrine users) also under the
  identifier captured when the erasure started, so a host identity eraser above priority 200 no longer leaves the TOTP
  secret behind (`MfaManager::eraseUser($user, $originalIdentifier)`, `MfaManager::hasStoredCredentials()`,
  `MfaStore::credentialsOf()`). The export covers the current profile only. **Full coverage needs UserKit ≥ 1.12**
  (`ErasureRequest::identifier()`); with UserKit 1.11 it holds while host identity erasers stay below priority 200. The dev requirement is now `nowo-tech/user-kit-bundle: ^1.12`, so CI runs those tests.
- **Account switcher on erasure (DATA-AUTHKIT-VAULT-ERASE).** The eraser `auth_kit_account_switcher`
  (`MultiAccount\PersonalData\AccountSwitcherPersonalDataEraser`, priority 200) removes the erased person from every
  browser's switcher before a host eraser anonymises the identifier, by `ErasureRequest::identifier()` (UserKit ≥ 1.12)
  and the current identifier.

### Fixed

- **Erased people stayed in the account switcher** when a host eraser rewrote the e-mail before UserKit's `sessions`
  eraser: `MultiAccountSubscriber::onSessionsRevoked()` now also forgets `context['original_identifier']` of the
  revocation (UserKit ≥ 1.12, `MultiAccountSubscriber::CONTEXT_ORIGINAL_IDENTIFIER`).
- Docs: `nowo:auth-kit:accounts:purge` must be scheduled.

## [1.35.0] - 2026-11-04

Avatars in the account switcher (avatar contract v1.1, §10.5). Requires UiKit **^2.26**.

### Added

- `multi_account.chooser.other_account_avatars` (default `false`): while the browser is signed in, also show the
  avatar of its other accounts. By default only the active account shows its picture; the others show their initials
  (their picture would be fetched with the active session's cookie, which the host may refuse). Anonymous pages (the
  sign-in page, the chooser after sign-out) never show a picture, whatever the option (audit EC-L1).
- `AccountPresentation::initialsFor($display)`: with a masked or hidden identifier as the name, the initials are its
  first letter only, not the domain's (audit EC-I1).
- The sign-in page that lists the browser's accounts is sent `Cache-Control: private, no-store`, like `/accounts`
  (audit EC-I2).
- `AccountPresentation::avatarUrlFor(bool $active, bool $otherAccounts = false)`: the URL the switcher may show.

### Changed

- **The account switcher renders avatars through UiKit's `partials/_avatar.html.twig`** (decorative, size 32,
  `data-testid="auth-kit-account-avatar"`): the presenter's `avatarUrl` goes over the initials instead of replacing
  them, and passes UiKit's `AvatarUrlPolicy` first (`https://` without userinfo, or a same-origin `/path`; `http:`,
  `data:`, `javascript:`, `//host`, relative paths, IPv6-literal hosts, backslashes, quotes, `<`, `>`, backtick and
  control characters show the initials). A broken picture falls
  back to the initials through UiKit's `js/nowo-ui-avatar.js`. `<img alt="" loading="lazy" decoding="async"
  referrerpolicy="same-origin">`, no inline style or handler. The `nowo-auth-kit-accounts__avatar` wrapper stays.
- `nowo-tech/ui-kit-bundle` requirement raised from `^2.2` to `^2.26` (the avatar partial and policy).
- Demo: a presenter with avatars (carol: a picture, ada: a broken URL, dave: an `http:` URL) and a Playwright + axe
  spec (`e2e/tests/avatars.spec.ts`).

## [1.34.0] - 2026-11-03

Two-factor authentication and an account switcher

### Added

- **Two-factor authentication** (opt-in per profile, `mfa.enabled: false` by default; symfony-beacon D-20261103-07,
  spec 005): TOTP authenticator apps (RFC 6238, ±1 step, replay-proof conditional `UPDATE`) enrolled with a
  server-rendered QR code and confirmed by a code; ten single-use recovery codes (HMAC, shown once, downloadable,
  regenerable with a current code); a firewall-level two-step token (`Mfa\Security\MfaPendingToken`, no roles)
  after any first factor (`mfa.first_factors`: QR login exempt, the rest required), containment of every other
  request (redirect or `401 mfa_required`), remember-me only after the second step (`mfa.remember_me: trusted |
  challenge`); "trust this device" (`mfa.trusted_devices`, 30 days, max 5 or UserKit's `maxTrustedDevices`, rotated
  token cookie); required roles / `MfaPolicyInterface` with a grace period then forced enrolment; attempts per
  sign-in, account lockout and per-IP limits; account page and UiKit card partial (`auth_kit_mfa_status()`,
  `auth_kit_mfa_notice()`), administrator reset (`MfaManager::reset()`, optional page with `mfa.admin.routes`);
  audit events (`Mfa\Event\*`); UserKit 1.11 integration (pending sign-ins registered once complete, `revokeOthers`
  / `revokeAll` with the remember-me epoch, trusted devices forgotten on sign-out everywhere, `revokeDevice()`);
  translations in 7 locales. New tables `auth_kit_mfa`, `auth_kit_mfa_recovery_code`, `auth_kit_mfa_trusted_device`.
  See [MFA.md](MFA.md). Audit DD hardening: attempts consumed atomically before verification and a server-side
  counter per pending sign-in, forced enrolment bound to its pending sign-in, full sign-in for the account page,
  admin reset limited to accounts whose roles the administrator holds, trusted devices forgotten on password change
  without UserKit, enrolment secret kept 300 s; follow-up: `symfony/lock` required with MFA (compile-time check),
  `mfa.recent_sign_in` (900 s) before setting up the second factor, `mfa.trusted_devices.password_field`, only wrong
  codes count per IP.
- **Several accounts at once** (opt-in per profile, `multi_account.enabled: false` by default; symfony-beacon
  D-20261103-05, spec 006): up to `max_accounts` (5) accounts per browser, each in its own session (parked sessions
  sealed in a vault keyed by an opaque, rotated, HMAC-stored cookie token per account), added through a complete
  sign-in (MFA included), switched without a password with the user checker re-run, the session id regenerated and
  UserKit's row moved; sign out one account or all (`logout_scope: all` by default); revoked accounts leave the
  switcher; remember-me cookies follow their account; host events (`MultiAccount\Event\*`), gate and presenter;
  switcher partial and `auth_kit_accounts()`, chooser page, accounts on the sign-in page with masked identifiers,
  optional cross-tab notice, rate limits, purge command `nowo:auth-kit:accounts:purge`; 7 locales. Requires UserKit ≥ 1.11
  sessions (1.11.1 recommended). New table `auth_kit_account_vault`. Audit DE hardening: revoked accounts never revive
  (UserKit ≥ 1.11.1 also after the revoked row is purged), a reused vault token signs the account out everywhere,
  unknown tokens never disable a vault, a failing switch rolls back, identifiers masked for anonymous browsers,
  `_target_path` without control characters, previous token accepted within `rotation_grace` from the browser that rotated it only (no re-rotation; another browser's
  token is kept as theft evidence), replaced parked
  sessions ended, admin-issued links never enrol through MFA completion, `cookie.secure`, per-firewall user provider,
  `configure-security` adds the switcher's public rules. See [MULTI-ACCOUNT.md](MULTI-ACCOUNT.md).
- `docs/ROADMAP.md` (WebAuthn and e-mail codes as later second factors).

### Changed

- AuthKit's own `Security::login()` calls (social, QR, sign-up, invitation, magic-link confirm) name their first
  factor on the request (`_nowo_auth_kit_first_factor`); no effect without MFA.
- `web_ui.templates` gains `mfa_challenge`, `mfa_setup`, `mfa_recovery_codes` and `accounts_chooser`.
- With `multi_account` on, magic links issued by an administrator are recorded (cache) so they never add an account
  to a browser's switcher; the sign-in page can list the browser's accounts (`LoginController` takes an optional
  `MultiAccountExtension`).

## [1.33.1] - 2026-11-02

Invitations hardening: the link shown after an undelivered mail needs a non-null actor and every action authorizer granting return_link; expired invitations no longer count toward the 500-open cap; merge_key values must be string, int or null. See [UPGRADING](https://github.com/nowo-tech/AuthKitBundle/blob/v1.33.1/docs/UPGRADING.md#to-1331).

### Security

- Invitations (audit CP re-verification on 1.33.0):
  - N1 (Low): the link shown once after a failed mail (`show_link_when_undelivered`) now follows the returned-link rule: a non-null actor holding every role and every `InvitationActionAuthorizerInterface` granting `return_link` (asked before the token is rotated). A `null` actor or a refused `return_link` gets `not_delivered`.
  - N2 (Low): expired open invitations no longer count toward the 500-per-e-mail `TOO_MANY_OPEN` limit of the `merge_key` scan, so stale rows cannot block new invitations; the newest 500 expired ones are still matched (resent, not forked).
  - N3 (Info): `merge_key` values must be strings, integers or null (`true` / `false` / floats throw `InvalidArgumentException`, they collided with `1` / `0`); a merge keeps the matched invitation's stored key value instead of overwriting it.

## [1.33.0] - 2026-11-02

Invitations host API: invitations.registration_role, InvitationLinkRejectedEvent, refuse-only InvitationAcceptingEvent, resend TTL + returned link, invitations.merge_key + payload_merge, social acceptance (acceptPendingForSocial), invitations.admin_routes, configurable accept path, InvitationActionAuthorizerInterface (hosts with roleless invitations must implement it), lastSentBy column (migration). See [UPGRADING](https://github.com/nowo-tech/AuthKitBundle/blob/v1.33.0/docs/UPGRADING.md#to-1330).

### Added

- Invitations, host API for hosts with their own invitation UI (Symfony Beacon spec 191; spec 004), all opt-in:
  - `invitations.registration_role` (nullable): base role of invited accounts instead of `registration_role`.
  - `InvitationLinkRejectedEvent` when an expired or revoked link is opened (snapshot, reason; no token).
  - `InvitationAcceptingEvent` pre-accept hook and `InvitationRefusal` (translatable reason shown to the invitee);
    `InvitationRefusedException::because()` for grants; `InvitationAcceptor::attempt()` returns an
    `InvitationAcceptance`.
  - `InvitationManager::resend()` optional `$ttlDays` and `$returnLink`; `InvitationRequest::$returnLink`; delivery
    `host` on the created / resent events.
  - `invitations.merge_key` (one open invitation per e-mail and payload key) and `invitations.payload_merge`
    (`replace` default, `deep`); `InvitationRepository::findOpenByEmailAndPayloadKey()`.
  - Social acceptance: `InvitationAcceptor::pending()` and `acceptPendingForSocial()`; `InvitationAcceptor::SESSION_KEY`.
  - `invitations.admin_routes: false` leaves the administration routes unregistered.
  - `InvitationActionAuthorizerInterface` (tag `nowo_auth_kit.invitation_action_authorizer`): host authorisation of
    invite, re-invite, resend, revoke and returned links (deny only). `Invitation::getLastSentBy()` /
    `InvitationSnapshot::$lastSentBy` (new nullable column `last_sent_by`). `InvitationOutcome::TOO_MANY_OPEN`.

### Changed

- `invitations.routes.accept.path` must end with `/{token}` (validated at compile time; the default is unchanged).

### Security

- SEC-004 Appendix CP: returned links need an actor and the host authorizers (L1); `InvitationLinkRejectedEvent`
  once per invitation and hour (L2); `merge_key` values compared as strings, full scan or `TOO_MANY_OPEN` (I1); social
  e-mail match without Unicode compatibility folding (I2); a failing pre-accept listener refuses instead of 500 (I3).

## [1.32.2] - 2026-11-02

Logout behind locale prefixes: configure-security writes the logout route the firewall can intercept for each locale.in_path / unlocalized mode (and warns on a wrong one), opt-in locale.localized_logout_redirect sends /{_locale}/logout to /logout keeping the CSRF query, clearer LogoutController error. See [UPGRADING](https://github.com/nowo-tech/AuthKitBundle/blob/v1.32.2/docs/UPGRADING.md#to-1322).

Logout with `locale.in_path: both` + `unlocalized: serve`. See [UPGRADING](UPGRADING.md#logout-with-localein_path-1312).

### Fixed

- **`nowo:auth-kit:configure-security`:** writes the firewall `logout.path` the firewall can intercept for the locale mode: the bare twin (`nowo_auth_kit_logout_unlocalized`, i.e. `<name><unlocalized_route_suffix>`) with `locale.in_path: both` + `unlocalized: serve` (since 1.31.2 the canonical name is only `/{_locale}/logout`, so `/logout` reached `LogoutController` and answered 500); unchanged for `never`, `always` and `both` + `redirect`. Without `--force` it warns when the existing `logout.path` differs, and with `both` + `serve` it points at `locale.localized_logout_redirect`.
- **`LogoutController`:** the exception names the route and path that reached it and points at the firewall `logout.path` (still a `LogicException`).

### Added

- **`locale.localized_logout_redirect`** (opt-in, default `false`): with `in_path: both` + `unlocalized: serve`, `LocalizedLogoutRedirectSubscriber` (priority `9`, before the firewall) redirects each profile's `/{_locale}/logout` to its bare URL keeping the query string (CSRF token): 302, or 307 for a POST logout. The target is generated by the router from the route name (path-only, same origin); other routes are untouched.

## [1.32.1] - 2026-11-01

Page contract covers the invitation pages; README screenshots trimmed to 3 See [UPGRADING](UPGRADING.md#to-1321).

### Changed

- **Page contract (REQ-UI-003):** `PageContractTest` now renders the invitation pages — accept page, the five notice kinds (`invalid`, `expired`, `rate_limited`, `signed_in`, `not_accepted`), and the administration list (with rows and empty), invite form and link page on the UiKit list / form / show scaffolds with the profile `invitations.admin.*` settings — through the stub host layouts and themes. No template change was needed.
- **README screenshots (REQ-DEMO-013):** three demo screenshots (sign-in, invitation list, invitation accept); the password-reset and QR captures were removed from the README, `docs/images/demo` and `screenshots.spec.ts` (the e2e still covers those pages).

## [1.32.0] - 2026-11-01

Invitations (opt-in): invite-only registration, admin invite/resend/revoke, single-use hashed links, role-bounded inviters See [UPGRADING](UPGRADING.md#to-1320).

### Added

- **Invitations instead of open registration (opt-in, `profiles.<name>.invitations`, `mode: disabled` by default).** A bundle-owned `Invitation` entity (`auth_kit_invitation`, `doctrine.table_prefix` aware; inviter, e-mail, roles, host payload, message, locale, `expires_at`, `accepted_at` / `revoked_at`) storing only the SHA-256 of a 32-byte link token, compared with `hash_equals`. Administration pages on the UiKit list / form / show scaffolds (list with search, status filter and bounded pagination; invite; resend with a new link; revoke) behind `invitations.security` (`access_roles`, `access_checker`, debug-only literal `allow_unauthenticated`), with FormKit forms and per-action, per-row CSRF-only tokens. The accept page (`/invitation/{token}`, token moved to the session) is the registration form with the invited e-mail pre-filled and locked (`lock_email`), single use (conditional claim), expiring, one neutral page for invalid links, rate limited per IP. Symfony Mailer delivery (`MailerInvitationMailer`, overridable `InvitationMailerInterface`, subject and bodies from translations / `invitations.mail`), optional "link shown once" (`show_link_when_undelivered`). `InvitationGrantInterface` SPI (host grants inside the acceptance transaction), audit events (`InvitationCreatedEvent`, `InvitationResentEvent`, `InvitationRevokedEvent`, `InvitationAcceptedEvent`, `InvitationsPurgedEvent`), `nowo:auth-kit:invitations:purge`, translations in the 7 locales. See [INVITATIONS.md](INVITATIONS.md).
- **`registration_mode: invite_only`:** the open registration page is closed (like `disabled`) and accounts are created only by accepting an invitation (requires `invitations.mode: enabled`). `UserRegistrar::registerInvited()` creates the account of an accepted invitation.
- **`RegistrationFormType` options** `invitation_lock_email` and `invitation_csrf_token_id` (defaults keep the open registration form unchanged); `AuthPageFactory::notice()`; auth pages `invitation_accept` and `invitation_invalid` (`web_ui.templates.*`).

### Security

Independent REQ-SEC-004 audit of the unreleased invitations (Appendix CD, 2026-11-01, `b9888b0`: Pass (conditional) / Medium), fixed before release:

- **M1:** an administrator could resend or re-invite (merge) an invitation carrying roles they do not hold and, with `show_link_when_undelivered` or without a mailer, obtain its link and create that account. Invite, merge, resend, revoke and the shown-once link now require the actor to hold every role involved (`InvitationsAccessGuard::holdsAll()`, role hierarchy); Resend / Revoke are hidden on other rows; outcome `NOT_ALLOWED`.
- **L1:** an `absolute_url.base_uri` env var resolving empty at runtime made the mailed link follow the request Host; nothing is sent then (`NOT_CONFIGURED`).
- **L2:** on case-sensitive databases an invitation could create `mixed@example.com` next to `Mixed@Example.com`; `UserRegistrar::registerInvited()` refuses any-case duplicates (`not_accepted`).
- **L3:** acceptance re-checks roles against `invitations.roles`, not the inviter (documented); `InvitationManager::revokeOpenBy()` revokes a demoted inviter's open invitations.
- Info: sends per actor and address (invite → revoke → invite included) limited to `resend_rate_limit + 1` — keyed per actor so one administrator cannot block an address for the others (re-verification N2), with `retryAfter` on the refusal and in the flash; no link is sent with `registration_mode: disabled` (`CLOSED`); demo restricted to administrators and bound to 127.0.0.1; residuals documented in SECURITY.md and INVITATIONS.md (incl. N1: pass the signed-in user as the API actor; N3: case-variant race with open registration on case-sensitive databases). Re-verification on `eda0883`: **Pass (good) / Low**.
- Packaging: `.gitattributes` keeps `/demo`, `/tests` and other development-only paths out of the dist archive (Packagist zipball).

### Changed

- `nowo-tech/form-kit-bundle` constraint raised to `^2.14` (fail-closed `CsrfOnlyType`, used by the invitation actions). `symfony/mailer` is suggested (invitation e-mails).
- `composer test` runs PHPUnit with `memory_limit=512M`: the suite (1014 tests) exceeded PHP's default 128M in the Docker pre-commit hook.

## [1.31.2] - 2026-10-30

Controllers no longer autoconfigured (REQ-SF-004 rule 7, no route change); QR/logout form types are FormKit types (no markup change). See [UPGRADING](UPGRADING.md#to-1312).

### Changed

- **All page form types are FormKit Types (REQ-TWIG-005 rule 11):** `QrLoginDenyType`, `QrLoginRetryType` and `LogoutFormType` now carry `#[FormKitConfig('auth_kit')]` + `FormOptionsTrait` like the other auth forms. Form names, block prefixes, field names, methods and CSRF settings (`csrf_protection: false`; logout field `_csrf_token`, token id `logout`) are unchanged, and so is the rendered markup. A unit test asserts every `src/Form/*Type.php` is bound to the `auth_kit` profile.

### Fixed

- **Bundle routes stay opt-in (REQ-SF-004 rule 7):** the controller services (all carrying `#[Route]`) are registered with `autoconfigure: false` and an explicit `controller.service_arguments` tag, so Symfony >= 7.3 never tags them `routing.controller` and a host's `controllers: { resource: routing.controllers }` cannot register the AuthKit routes; they only come from `@NowoAuthKitBundle/Resources/config/routing.yaml` (profile route loader). This replaces `ControllerRouteAttributesPass`, which removed the tag after autoconfiguration. Route names and paths are unchanged. Regression test with a kernel whose routing is only `routing.controllers`.

## [1.31.1] - 2026-10-28

Security: password_reset.token_field / token_expires_field must be property names (they are used in DQL). See [UPGRADING](UPGRADING.md#to-1311).

### Security

- **`password_reset.token_field` / `token_expires_field` must be property names.** `token_field` is concatenated into
  the DQL that looks up a reset token (`PasswordResetTokenManager::findUserByStoredToken()`). The values come from
  application config (trusted), but nothing checked them: a value with spaces or operators changed the query. Both
  options now only accept property names or embeddable paths (`resetToken`, `security.resetToken`); anything else is
  a configuration error.

## [1.31.0] - 2026-10-27

Security release: look-alike identifier account takeover (H1), cross-profile social sign-in (H2), social sign-up/linking, reset-code lockout, link lifetimes, CSRF fail-closed; attribute routes, NowoAuthKitBundle validator domain, real deprecation gate See [UPGRADING](UPGRADING.md#to-1310).

Security hardening (SEC-004 2026-10-27), single translation domain and attribute-declared routes. Several defaults and behaviours change: read [UPGRADING](UPGRADING.md#unreleased) before updating.

### Security

- **High — look-alike identifiers (CWE-178/640), affects password reset >= 1.1.0, magic login >= 1.6.0, social login e-mail linking >= 1.9.0, up to 1.30.0.** With an accent/case-insensitive database collation (MySQL `utf8mb4_0900_ai_ci`, MariaDB `*_unicode_ci`) `victim@exámple.com` resolved to `victim@example.com`, and the typed address was handed to the notifier: the victim's reset / magic link went to an IDN look-alike the attacker owns. Lookups now accept only an account whose stored identifier equals the input after NFC + lower-casing (`Security\UserIdentifierMatcher`); notification contexts carry the **stored** identifier and the `user`; e-mail identifiers must be plain ASCII addresses on the request forms.
- **High — cross-profile social sign-in (CWE-639), affects 1.9.0 to 1.30.0 with several profiles.** A social link was found by provider subject only and loaded with the current profile's user class: a member's identity signed in to the admin profile as the admin with the same id. Links are now scoped to the user class (unique `provider + provider_user_id + user_class`, schema change) and the loaded row must be of that class.
- **Medium:** social login created accounts regardless of `registration_mode` (`create_user_if_missing` now defaults to `false` and honours `RegistrationGate`); a social identity was linked to a pre-registered local account and kept its password (`social_login.link_existing_account`, default `reset_password`); the reset-code attempt counter was keyed by the typed identifier, so spelling variants bypassed `max_code_attempts` (now keyed by the account, plus a per-IP `code_rate_limit`).
- **Low:** `configure-security` wrote a `login_link.lifetime` shorter than administrator links and no password in `signature_properties`; magic links were signed / consumed by the `main` firewall handler and QR challenges were not bound to a profile; a request locale from input could reach generated paths (`//host` redirect); new passwords needed only 6 characters; registration auto-login built the token by hand; a pending reset credential survived an identifier or password change.
- **CSRF fails closed:** QR approval and the magic-login confirm interstitial refuse to compile (`CsrfProtectionPass`) and to act (`Form\FormCsrf`) without the form CSRF extension; `symfony/security-csrf` is now required.

### Added

- Config `password_policy.min_length` (default 12) and `password_policy.not_compromised` (default false); `password_reset.code_rate_limit` (10) / `code_rate_window` (900); `social_login.link_existing_account` (`reset_password` | `deny` | `keep`).
- `MagicLoginNotificationContext::$user` and `PasswordResetNotificationContext::$user`.
- `Security\LoginLinkHandlerLocator` (+ `LoginLinkHandlerLocatorPass`): the login link handler of each firewall.
- `Doctrine\PasswordResetTokenInvalidationListener` (Doctrine `onFlush`).
- Translations `validation.identifier_email` and `validation.password_compromised` (7 locales).
- Every controller action declares its `#[Route]` (default path and name, HTTP methods, requirements); `AuthKitRouteLoader` copies the attribute once per profile with the configured `routes.<key>.path` / `.name` and locale variants, so the generated routes are identical to 1.30.0 (REQ-SF-004).
- `DependencyInjection\Compiler\ControllerRouteAttributesPass` removes the autoconfigured `routing.controller` tag from the AuthKit controllers, so an application importing `resource: routing.controllers` does not register un-profiled copies.
- `Form\Extension\ConstraintMessageTranslationExtension`: AuthKit constraint messages are translated in the form translation domain (`NowoAuthKitBundle`) after validation; a key the application defines in its `validators` catalogue keeps its translation (REQ-I18N-003).

### Changed

- `social_login.create_user_if_missing` defaults to `false` (was `true`).
- `MagicLoginNotificationContext::$identifier` / `PasswordResetNotificationContext::$identifier` hold the identifier stored on the account (was the typed input) and `maskedIdentifier` is derived from it.
- New-password minimum length 12 (was 6) unless `password_policy.min_length` says otherwise.
- `nowo:auth-kit:configure-security` writes `login_link.signature_properties: [<identifier>, password]` and `lifetime: max(magic_login.lifetime, magic_login.admin_link.lifetime)`.
- `SocialLoginAccount` unique constraint `uniq_auth_kit_social_account_provider_subject_class` on `provider, provider_user_id, user_class` (was `uniq_auth_kit_social_account_provider_subject` on `provider, provider_user_id`); `SocialLoginAccountRepository::findOneByProviderSubject()` takes an optional user class.
- The registration page signs the new account in with `Security::login($user, 'form_login', <firewall>)`.
- `QrLoginChallengeManager::verifyDesktopCookie()` takes the profile name; challenges created before the update stop completing (their 90 s lifetime makes this invisible in practice).
- Requires `symfony/security-csrf`, `symfony/polyfill-intl-normalizer` and `symfony/polyfill-mbstring`.
- The AuthKit form constraint messages live only in the `NowoAuthKitBundle` catalogues; `make validate-translations` fails on any catalogue outside the bundle domain (REQ-I18N-003).
- PHPUnit fails on any deprecation (`failOnDeprecation`, `ignoreSuppressionOfDeprecations`, `restrictDeprecations="false"`): `SYMFONY_DEPRECATIONS_HELPER` is ignored by PHPUnit >= 10. Tests that exercise deprecated configuration on purpose are marked `#[IgnoreDeprecations]`; `phpunit-baseline.xml` lists the two indirect Twig deprecations raised by the UiKit `PageContractTestCase` (REQ-SF-005).
- CI pins the transitive Symfony components (event-dispatcher, error-handler, …) to the cell minor too, so the 7.4 cells no longer run 8.x components; the test kernels set `framework.property_info.with_constructor_extractor` on Symfony 7.3/7.4.
- Spec Kit baseline (`specs/001-baseline`) covers the 1.29/1.30 units: 186/186 production files mapped (REQ-SPECKIT-003).
- The test bootstrap clears the integration kernels' cache directory, so repeated local runs do not hit the previous run's rate limits.

### Removed

- `src/Resources/translations/validators.<locale>.yaml` (7 locales): same keys and texts as the `NowoAuthKitBundle` catalogues.

## [1.30.0] - 2026-10-23

Opt-in options for legacy hosts: unlocalized route suffix, POST logout, reset check-email page and session token, throttled reset signal, optional entity mapping, no routes for disabled features. See [UPGRADING](UPGRADING.md#to-1300).

### Added

- `locale.unlocalized_route_suffix` (default `_unlocalized`): name suffix of the bare route twins when `locale.in_path: both`, e.g. `.default` for applications whose bare routes are already named `<route>.default`. `UnlocalizedDefaultLocaleSubscriber` follows it.
- `routes.logout.methods` (default `[GET]`): `[POST]` makes the sign-out a CSRF-protected POST with the firewall `logout.enable_csrf`; the embed widget then renders `Form\LogoutFormType` (hidden `_csrf_token`) instead of the GET link.
- `password_reset.after_request_route` (default null): redirect after a valid reset request to a host "check your email" page; `PasswordReset\PasswordResetCheckEmail` (session payload: profile, `tokenTtl`, `throttled`, `availableAt`) is stored for it.
- `password_reset.token_in_session` (default false): the link token moves into the session and the form is served on the token-less URL (`/reset-password/reset`).
- `PasswordReset\PasswordResetThrottledException`: a custom `PasswordResetTokenManagerInterface::createForUser()` throws it when a credential was requested too recently; `PasswordResetRequestHandler::handle()` now returns a `PasswordResetRequestOutcome` (`throttled`, `availableAt`) and sends nothing in that case, without revealing it on the request page.
- `doctrine.register_mapping` (`true` default | `false` | `auto`): leave the `auth_kit_*` entities unmapped when social and QR login are disabled, including under Doctrine `auto_mapping`.
- `routing.skip_disabled_features` (default false): do not register the routes of disabled registration, password reset, magic, social and QR login.

## [1.29.0] - 2026-10-23

Administrator-issued magic links (harvested from Symfony Beacon spec 159). See [UPGRADING](UPGRADING.md#to-1290).

### Added

- `MagicLogin\AdminMagicLinkIssuer`: support sign-in links an administrator issues for another account — `issue()` (show once), `send()` (e-mail through `MagicLoginNotifierInterface` in the recipient's locale), `canIssue()`. Never for the issuer's own account nor for protected roles (`AdminMagicLinkRefusedException`), and `AdminMagicLinkIssuedEvent` for the host's audit trail. Documented in [MAGIC-LOGIN.md](MAGIC-LOGIN.md#administrator-issued-links).
- Config `profiles.*.magic_login.admin_link.lifetime` (default 3600) and `admin_link.protected_roles` (default `ROLE_ADMIN`, `ROLE_SUPER_ADMIN`); parameters `nowo_auth_kit.magic_login.admin_link.*`.

### Changed

- `MagicLogin\MagicLinkFactory` builds the login link (recipient locale, `absolute_url.base_uri`) for both the sign-in page and administrator-issued links; `MagicLoginRequestHandler` behaves as before.

## [1.28.0] - 2026-10-20

Wave-2 REQ compliance: configurable OAuth2 timeouts, Doctrine table prefix, QR deny form type, injectable clock, CI and tooling. See [UPGRADING](UPGRADING.md#to-1280).

### Added

- `http_client.timeout` / `http_client.max_duration` root config (defaults 10 s / 20 s, `max_duration >= timeout` validated) for the OAuth2 token and userinfo calls of social login, documented with the PHP / Caddy / FrankenPHP timeout hierarchy (REQ-RUNTIME-001).
- `doctrine.table_prefix` root config and `Doctrine\TablePrefixListener`: prefixes the AuthKit tables and their named indexes / unique constraints, never host entities (REQ-ORM-002).
- `QrLoginDenyType`: the QR approve page renders the Deny button through `form_start` / `form_end` (`deny_form` template variable) instead of a raw `<form>` (REQ-TWIG-005).
- `QrLoginChallengeManager::expiresIn()`; the manager and `QrLoginChallengeRepository` accept an optional `Psr\Clock\ClockInterface` (autowired when available) for expiry, cookie lifetime and status timestamps (REQ-DI-001).
- `make check-no-raw-html-form` (in `release-check`), `make assets` (no-op) and `.scripts/validate-translations.php` (key parity across locales for `NowoAuthKitBundle` and `validators`, run by `make validate-translations` and CI) (REQ-MAKE-001/002/004).

### Changed

- Dependencies refreshed (Composer and pnpm/npm lock files of the bundle and its demos, campaign 2026-10-19).
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` (REQ-CS-001).
- The password-toggle stylesheet is loaded through the `nowo_password_toggle` asset package; `conflict` with `nowo-tech/password-toggle-bundle` < 2.0.3 (the first release registering that package) (REQ-ASSETS-004).
- CI: every `symfony/*` package is pinned to the matrix minor (`7.4.*`, `8.1.*`) so a 7.4 cell no longer resolves Symfony 8; the Symfony 8.0 cell is dropped (end of maintenance, every 8.0.x release has security advisories; `composer.json` still allows `^8.0`). The quality job (cs-check, PHPStan, Igor, translation parity) now also runs on pushes (REQ-SF-002, REQ-CS-005/006/008).
- Makefile `help` follows the canonical block order and lists `igor`; `release-check` runs in REQ-MAKE-002 order (REQ-MAKE-001/002).
- Demo: Caddyfiles and `php-dev.ini` set PHP `max_execution_time` 30 s, Caddy write timeout 40 s and FrankenPHP `max_wait_time` 30 s (REQ-RUNTIME-001); `.env.test` `DATABASE_URL` points at the Compose `mysql` service (REQ-DEMO-011).
- Tests use `#[DataProvider]` attributes instead of `@dataProvider` docblocks (REQ-TEST-010).
- `.scripts/check-no-cursor-coauthor.sh` accepts git worktrees (`.git` file) (REQ-GIT-001).

### Documentation

- Documentation: wave-1 REQ compliance — README documentation list order (PSR/Templates moved to Additional documentation), CONTRIBUTING Cursor Agent queue settings (REQ-IDE-006), TOCs on long docs, SDD scope (social login / SSO in scope) and ENGRAM link, demo `.env.test` comment, Spec Kit inventory refresh (181/181).

[1.28.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.28.0

## [1.27.3] - 2026-10-19

flash_trans translates TranslatableMessage / TranslatableInterface flashes instead of returning the object (500 in host toast templates); optional locale argument. See [UPGRADING](UPGRADING.md#to-1273).

### Fixed

- **`flash_trans` with `TranslatableInterface` flashes**: a `TranslatableMessage` (or any `TranslatableInterface`) flash
  was returned unchanged, so `{{ message|flash_trans }}` failed with "Object of class ... could not be converted to
  string" (HTTP 500). The filter now calls `->trans($translator, $locale)`, with the message's own domain and
  parameters. It also takes an optional locale (`message|flash_trans({}, 'es')`), used for string keys too.
  `AuthKitFlashExtensionTest` covers both shapes.

[1.27.3]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.27.3

## [1.27.2] - 2026-10-18

QR login Stimulus targets resolved, approve link always shown, reset request links the code page, override namespace fixed in the docs. See [UPGRADING](UPGRADING.md#to-1272).

### Fixed

- **Override namespace in the docs**: `docs/TEMPLATES.md`, `USAGE.md`, `CONFIGURATION.md`, `UPGRADING.md`, the README
  and the `web_ui.templates` config info documented `{% extends '@!NowoAuthKitBundle/...' %}`, which fails with "There
  are no registered paths for namespace "!NowoAuthKitBundle"". The bundle-original namespace is `@!NowoAuthKit/...`
  (Symfony's "!" namespace of the bundle); every snippet now uses it. `AuthPagesKernelTest` asserts the documented
  namespace resolves and that no doc mentions the wrong one.
- **QR challenge with a Stimulus controller**: with `web_ui.qr_login.stimulus_controller` set, `data-controller` and
  the `data-<id>-*-value` attributes were on the challenge root while the `continue` and `retry` targets render in the
  form actions, outside it, so Stimulus never found them. The controller attributes now sit on the auth panel
  (`AuthPage::attributes`, built by the new `AuthPageFactory::stimulusAttributes()`), the common ancestor of the
  challenge and of the actions. `PageContractTest` asserts every `data-<id>-target` is a descendant of the controller
  element.
- **Password reset request links the code page**: with `password_reset.delivery: code` or `both` the reset request
  page now links the code-entry page ("I already have a code", `reset.request.enter_code`, all 7 locales) before "Back
  to sign in". `delivery: link` is unchanged.
- **QR approve link always offered**: "Open approve link on your phone" was rendered only without a QR image. It is
  now also rendered next to the image (`[data-nowo-auth-kit-qr-region="link"]`, Stimulus target `link`) for the
  same-device flow and screen readers; without an image it stays the `image` region as before.

[1.27.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.27.2

## [1.27.1] - 2026-10-18

Root form errors shown once with UiKit 2.3 (and 2.2). See [UPGRADING](UPGRADING.md#to-1271).

### Fixed

- **Root form errors shown once with UiKit 2.3**: the UiKit 2.3 `page/auth` scaffold prints the root form errors
  (`form_errors(form)`) itself, and AuthKit already prints them in `nowo_ui_auth_fields`, so the invalid-CSRF and other
  form-level errors appeared twice. `security/_auth_page.html.twig` now sets `nowo_ui_auth_root_errors = false` (the
  UiKit 2.3 opt-out; ignored by 2.2) and keeps its own `form_errors(form)` call, so the errors are shown exactly once on
  UiKit 2.2 and 2.3. Covered by `AuthPagesKernelTest` (error text counted once in the response).

[1.27.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.27.1

## [1.27.0] - 2026-10-18

Auth pages on the UiKit 2.2 page contract (REQ-UI-003): every security page on the auth scaffold and guest layout, reset-password field order fixed, override-friendly QR login page, translated validation messages; deprecated `templates.*` / `css.*` keys mapped to `web_ui.*` / UiKit theme. See [UPGRADING](UPGRADING.md#to-1270).

UiKit 2.2 page contract (REQ-UI-003, phase 2): every auth page is the UiKit auth scaffold on the host's guest layout.
See [UPGRADING — Template contract](UPGRADING.md#template-contract-127) and [TEMPLATES.md](TEMPLATES.md).

### Added

- **Page contract**: requires `nowo-tech/ui-kit-bundle` ^2.2. Login, register, reset request / password / code, magic
  link request / confirm, QR challenge and QR approve extend `@NowoUiKit/page/auth.html.twig` (through
  `security/_auth_page.html.twig`) on `nowo_ui_kit.layouts.guest`; controllers build a UiKit `AuthPage`
  (`View\AuthPageFactory`: heading, intro, brand, security error, form, submit label, footer links).
- Per-profile **`web_ui`** node: `layout_template` (null = UiKit guest layout), `templates.<page>` (now also
  `qr_login_show` / `qr_login_approve`), `form_themes`, `brand`, `qr_login.stimulus_controller`.
- **QR challenge page**: state / URL / timing data attributes, translated state texts, regions and blocks (status,
  countdown, continue, retry), optional Stimulus values and targets, bundled CSP-safe poller
  `js/nowo-auth-kit-qr-login.js` (countdown, status, redirect on approval, `nowo-auth-kit:qr-state` event); no-JS
  Continue and "Generate a new code".
- `validators` catalogues (7 locales) for the form constraint messages; translations for the QR states.
- AuthKit PasswordToggle form theme on the UiKit `input` slot (`@NowoAuthKitBundle/form/password_toggle_widget.html.twig`).
- Page contract test (`Tests\Integration\Contract\PageContractTest`) and real-kernel tests of the login (CSRF and
  credential errors), password reset by link / code and QR pages.

### Changed

- Default form themes: UiKit form theme (`input`, `check`, `check_input` slots) + the AuthKit PasswordToggle theme
  when NowoPasswordToggleBundle is registered (it was the PasswordToggle theme only, also when the bundle was not
  registered). The seeded FormKit `auth_kit` profile no longer adds Bootstrap classes.
- Embedded widget (`auth_kit_dropdown()`): native `<details>` disclosure and UiKit theme slots / tabs runtime instead
  of Bootstrap dropdown / tab markup and JavaScript.
- Widget scripts (SlideToConfirm, Device Intelligence, OTP input) carry the CSP nonce and load on `nowo_ui_scripts`;
  stylesheets on `nowo_ui_styles`. The PasswordToggle stylesheet loads only when that bundle is registered.

### Fixed

- New-password pages rendered the confirmation field (and CSRF token) **after** the submit button; every field now
  renders before the actions.
- Validation messages (`reset.password.mismatch`, `*.required`, …) were printed as raw keys (no `validators`
  catalogue); the invalid reset code error is translated; form-level errors (invalid CSRF token) are shown.
- SlideToConfirm assets no longer break the pages when the package is installed but not enabled.

### Deprecated

- `profiles.<p>.templates.layout` → `web_ui.layout_template`; `templates.<page>` → `web_ui.templates.<page>`;
  `templates.form_theme` → `web_ui.form_themes` (mapped; `templates.*` stays readable as a resolved mirror).
- `css.button_class` / `css.secondary_button_class` → `nowo_ui_kit.theme.bundles.NowoAuthKitBundle.classes.btn_primary`
  / `btn_secondary` (bridged automatically); Twig globals `nowo_auth_kit_button_class` /
  `nowo_auth_kit_secondary_button_class`.
- `@NowoAuthKitBundle/layout.html.twig` (now a bridge to the UiKit guest layout for 1.x page templates); blocks
  `auth_panel_heading`, `auth_brand`.

[1.27.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.27.0

## [1.26.0] - 2026-10-15

### Added

- **`PublicUrlGenerator` (`nowo_auth_kit.public_url_generator`).** A `UrlGeneratorInterface` for host code that builds links leaving the request (notification mails, chat / webhook payloads, share links, exports): absolute URLs and network paths go through `AbsoluteUrlGenerator` on `absolute_url.base_uri` (e.g. `%env(DEFAULT_URI)%`), relative paths through the router. Inject it instead of the router in notifiers so a forged `Host` never reaches a mail generated during a request (Nowo REQ-AUTH-011 item 3); apps can drop their host copies.

[1.26.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.26.0

## [1.25.0] - 2026-10-13

### Security

- Social login: PKCE (RFC 7636, `S256`) on the OAuth authorization-code flow. The `code_verifier` is stored in the session next to the `state`, `code_challenge` / `code_challenge_method` go on the authorize redirect, and `code_verifier` is sent in the token exchange. Per-provider toggle `social_login.pkce` (provider → bool); providers not listed default to enabled for built-in `google`, `github` and `microsoft` and disabled for custom IdPs.
- `AuthKitAttemptLimiter`: `hit()` / `consume()` run the counter read-modify-write under a per-key lock when `symfony/lock` is installed (`lock.factory` service), so concurrent requests can no longer overshoot rate limits / OTP lockout. Without a lock factory the behaviour is unchanged (best-effort, now documented). `symfony/lock` is suggested, not required.

[1.25.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.25.0

## [1.24.1] - 2026-10-13

### Security

- QR login: `/qr-login/{id}/complete` now rejects an approved challenge whose lifetime has expired instead of logging the desktop user in.

### Fixed

- Social login callback: after a successful login without `login_success_route`, the redirect falls back to the profile login route (like the other controllers) instead of the hard-coded `homepage` route, which broke apps without such a route.
- Social login callback: a provider denial (`?error=access_denied&state=…`, no `code`) now shows `social.error.provider_denied` (and burns the pending state) instead of `social.error.invalid_state`.
- `locale.unlocalized: redirect`: the redirect from a bare auth URL to its localized route keeps the query string (e.g. `?token=…`, `_target_path`).

[1.24.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.24.1

## [1.24.0] - 2026-10-13

### Security

- **Password-reset poisoning hardening** — new `absolute_url.base_uri` (nullable, default `null`; e.g. `'%env(DEFAULT_URI)%'`). When set, every absolute URL that leaves the request is built against that fixed origin (scheme, host, port, path prefix) instead of the incoming `Host` header: password-reset link and reset-code page link, magic-login link (Symfony `LoginLinkHandler`, `{_locale}` kept), QR login approve URL, and the social-login OAuth `redirect_uri` (start and code exchange). A forged `Host` on the reset / magic request no longer reaches the victim's email. `null` keeps the previous behaviour exactly; then configure `framework.trusted_hosts` (see `docs/SECURITY.md`).

### Added

- `Nowo\AuthKitBundle\Routing\AbsoluteUrlGenerator` — wraps the router, applies a `RequestContext` built from `base_uri` for one generation (`generate()` / `withBaseContext()`) and restores the original context in `finally` (FrankenPHP worker-safe). `AuthKitUrlGenerator` routes `ABSOLUTE_URL` / `NETWORK_PATH` through it; relative paths are unchanged.
- `base_uri` is validated (absolute http(s) URL, no user info / query / fragment) at compile time for literals and at service construction for `%env()%` values (empty env = disabled).

[1.24.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.24.0

## [1.23.1] - 2026-10-12

### Fixed

- A partial `nowo_auth_kit` block loaded after the main config (e.g. `config/packages/prod/*.yaml` with only `profiles.default.registration_mode`) no longer resets `locale` to the legacy defaults (`in_path: never`, `default: en`, `unlocalized: redirect`) nor `default_profile` to its first profile. Each block now maps only the keys it sets; `default_profile` (first profile when unset) and the deprecated `default_locale` / `enabled_locales` / `locale_in_path` mirrors are derived after the merge. Hosts on `in_path: both` lost `/{_locale}/login` and every `*_unlocalized` route (`RouteNotFoundException` on `/login`).

[1.23.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.23.1

## [1.23.0] - 2026-10-12

### Added

- **Admin provisioning CLI** — `nowo:auth-kit:create-admin <identifier> [--auth-profile=NAME]` (not `--profile`, which Symfony reserves for the console profiler) creates a user for an AuthKit profile with the roles from `create_admin.roles` (default `[ROLE_ADMIN]`). The password is always read twice from a hidden prompt (no option/argument, no visible fallback, refuses non-interactive runs), must reach `create_admin.min_password_length` (default `12`) and, when the profile enables `password_strength` and `nowo-tech/password-strength-bundle` is installed, pass the same strength policy as the registration form. Duplicate identifiers are rejected. Bypasses `registration_mode` on purpose. Backed by the `AdminUserCreator` service; dispatches `Nowo\AuthKitBundle\Admin\AdminUserCreatingEvent` (before persist — fill host-specific fields) and `AdminUserCreatedEvent` (after flush — e.g. mark an install wizard as completed).
- **Recipient-locale notifications** — password-reset, magic-login and new-device notifications are prepared in the recipient account's preferred locale: the user entity implements `Nowo\AuthKitBundle\Locale\PreferredLocaleAwareInterface` (or `recipient_locale.resolver` names a `RecipientLocaleResolverInterface` service); when the locale is listed in `locale.enabled`, AuthKit generates the reset / magic link with that `{_locale}`, exposes it as `recipientLocale` on `PasswordResetNotificationContext`, `MagicLoginNotificationContext` and `NewDeviceLoginNotificationContext`, and calls the notifier (and dispatches `PasswordResetRequestedEvent` / `MagicLoginRequestedEvent`) inside Symfony's `LocaleSwitcher::runWithLocale()` so `$translator->trans()` without an explicit locale uses it; the request locale is restored afterwards (worker-safe). `recipient_locale.enabled` defaults to `true` and is a no-op for users without a preference.
- **`flash_trans` Twig filter** (`flash.twig_filter`, default on) — translates a flash key with the first domain of `flash.twig_filter_domains` (default `[messages, NowoAuthKitBundle]`) whose catalogue has it; unknown text and structured flashes pass through.
- `AuthKitUrlGenerator::generate()` / `AuthKitRouteLocaleParameters::merge()` accept an optional explicit `$locale`.

### Changed

- **Flash messages are stored translated** (`flash.translate`, default `true`): AuthKit controllers translate their flash keys (`magic_login.request.flash_sent`, `reset.*.flash_*`, `register.flash_rate_limited`, `social.error.*`, …) from the `NowoAuthKitBundle` domain in the request locale before adding them, so host templates that print `{{ message }}` or `{{ message|trans }}` (and UiKitBundle's toast partial) show text instead of raw keys. Set `flash.translate: false` to keep raw keys.

[1.23.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.23.0

## [1.22.4] - 2026-10-09

### Fixed

- `AuthKitRouteLoader` no longer throws `AuthKit routes already loaded.` when the router loads the `nowo_auth_kit` resource a second time in the same process (cold route cache rebuilt after a host invalidates routes, console commands that warm the router twice, long-running workers). The loader is stateless and returns the same collection on every load.

[1.22.4]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.22.4

## [1.22.3] - 2026-10-09

### Changed

- CSP: the inline `<script>` blocks in `_device_intelligence_assets.html.twig` and `_registration_submit.html.twig` now carry `nonce="…"` from the request attribute `csp_nonce` when it is set, so they run under a nonce-based `script-src` without template overrides. Added a template scan test (inline blocks must declare the nonce; no inline event handlers).

## [1.22.2] - 2026-10-09

### Fixed

- Demo (Symfony 8): require `doctrine/orm` `^3.7` instead of the stale `3.6.7` pin, which made `composer update` unresolvable since the bundle requires ORM 3.7 (`SortDirection`).
- Tests: avoid PHP 8.4-only `new Foo()->method()` chaining in `UnlocalizedDefaultLocaleSubscriberTest` so PHP 8.2/8.3 CI jobs parse the suite.

### Dependencies

- Dev: `igor-php/igor-php` `^0.10.0` (was `^0.9.7`).
- Demo lock refreshed: Symfony 8.1.8, `doctrine/orm` 3.7.4, `doctrine/dbal` 4.5.0, `nowo-tech/form-kit-bundle` 2.6.0, `nowo-tech/doctrine-encrypt-bundle` 2.4.2, Twig 3.30; regenerated `config/reference.php`.

[1.22.3]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.22.3
[1.22.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.22.2

## [1.22.1] - 2026-10-01

### Fixed

- **`locale.unlocalized: serve`:** `UnlocalizedDefaultLocaleSubscriber` forces `locale.default` at request time on AuthKit `*_unlocalized` routes (after Symfony `LocaleListener`), so bare `/login` (etc.) stays correct when the compiled route `_locale` default was warmed with a different value (Docker image build vs runtime env).

[1.22.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.22.1

## [1.22.0] - 2026-09-28

### Security

- QR login approve always uses Form CSRF via `QrLoginApproveType` (slide-to-confirm remains optional UX only).

### Changed

- **Doctrine ORM SortDirection:** replace string `'ASC'`/`'DESC'` in `#[ORM\OrderBy]` and QueryBuilder `orderBy`/`addOrderBy` with `SortDirection::Ascending`/`Descending` (doctrine/orm deprecation, https://github.com/doctrine/orm/issues/11313); require `doctrine/orm` `^3.7` where applicable.

## [1.21.1] - 2026-09-27

### Added

- **REQ-CS-008:** `igor-php/igor-php` (require-dev only), root `igor.json`, Composer/`Makefile` `igor` target, and `release-check` wiring for FrankenPHP worker-state audit.

### Changed

- **Worker safety (Igor):** justified `// @igor-ignore` annotations and/or `ResetInterface` / request-scoped fixes so `make igor` passes on package `src/`.

[1.22.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.22.0
[1.21.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.21.1

## [1.21.0] - 2026-09-24

### Fixed

- **FrankenPHP worker mode without kernel reset** (see [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md)):
  - QR login: `QrLoginChallengeManager::find()` now reads the challenge with `Query::HINT_REFRESH` (`QrLoginChallengeRepository::findFresh()`), so a worker never decides on a stale identity-map copy. `approve()`, `deny()`, `consume()` and the expiry check move the status with an atomic conditional `UPDATE … WHERE status = :expected`; a lost race throws the new `QrLoginChallengeConflictException` (approve/deny answer `409`, complete redirects to login without logging in). A challenge can only be consumed once across workers.
  - Password reset: the code flow refreshes the user before comparing the stored hash/expiry, and the link-token lookup uses `Query::HINT_REFRESH`. `PasswordResetUserResolver` / `MagicLoginUserResolver` also `refresh()` managed users after lookup.
  - Social login: credential and account lookups use `Query::HINT_REFRESH`; `SocialAccountLinker` refreshes linked/matched users before login. OAuth token and userinfo calls set explicit `timeout` (10 s) and `max_duration` (20 s); override the `$timeout` / `$maxDuration` arguments of `OAuth2Client` to change them.
  - Failed flushes no longer leave a closed EntityManager for the rest of the worker's life: the new `EntityManagerRecovery` service resets closed managers through `ManagerRegistry` before rethrowing (registration, password reset, social login, QR login).
  - Registration: a unique constraint violation on flush is converted to a `RuntimeException`, so `RegisterController` redirects instead of returning a 500.
  - `auth_kit_dropdown` / `AuthEmbedContextFactory` only trusts the security token when the main request is behind a firewall with security enabled, so a token left over from a previous request is never rendered on public pages.

### Added

- [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md) — audit under scenario B (kernel not reset between requests).
- `Doctrine\EntityManagerRecovery`, `QrLoginChallengeConflictException`, `QrLoginChallengeRepository::findFresh()` / `transitionStatus()`.

[1.21.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.21.0

## [1.20.1] - 2026-09-07

### Fixed

- When `nowo-tech/slide-to-confirm-bundle` is not installed, register no-op Twig stubs for `nowo_slide_to_confirm_asset_path` and `nowo_slide_to_confirm_asset_package` so AuthKit templates that reference those helpers still compile.

### Notes

- **No configuration changes.** Optional SlideToConfirm integration behaviour is unchanged when the package is installed.

[1.20.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.20.1

## [1.20.0] - 2026-08-24

### Added

- Optional **OTP input** integration with `nowo-tech/otp-input-bundle` (`suggest` + `require-dev` only — no hard Composer dependency):
  - Profile keys `otp_input.enabled` (default `false`) and `otp_input.password_reset_code` (default `true`).
  - Password-reset code field uses `OtpType` (length/charset from `password_reset`) when enabled **and** the package is installed; otherwise the existing `TextType` remains.
  - Layout partial `_otp_input_assets.html.twig` loads `otp-input.js` (`nowo_otp_input` asset package) only when enabled **and** the package is present.
  - Global/function `nowo_auth_kit_otp_input_assets`. The widget is UX only; server OTP checks (`hash_equals`, `max_code_attempts`) stay mandatory.

### Changed

- Spec Kit baseline inventory **151/151** (`123` PHP + `28` Resources), including OTP-input units.

### Security

- REQ-SEC-004 re-audit of the 1.20.0 OTP-input delta: overall **Pass (conditional)** / **Medium**; this delta **Low** (no new Critical/High/Medium). The widget is UX only. `hash_equals` and `max_code_attempts` are unchanged. Login forms are unchanged.

### Notes

- No application change unless you install the optional package and set `otp_input.enabled: true`. Login forms are unchanged.

[1.20.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.20.0

## [1.19.0] - 2026-08-24

### Added

- Optional **device intelligence** integration with `nowo-tech/device-intelligence-bundle` (`suggest` only — **not** `require` / `require-dev`; that package needs PHP 8.3+ while AuthKit CI stays on 8.2):
  - Profile keys `device_intelligence.enabled` (default `false`), `collect_on_auth_pages` (default `true`), `collect_endpoint` (default `/_device/collect`), `new_device_notify` (default `false`), `device_rate_limit` (default `false`), `qr_login.approve_require_trusted` (default `false`).
  - Layout partial `_device_intelligence_assets.html.twig` calls `collect()` when enabled **and** Device Intelligence is installed.
  - After `LoginSuccess`, optional session flag `nowo_auth_kit.new_device` + `NewDeviceLoginNotifierInterface` (default no-op) when the observed cluster is new. Does **not** auto-`trust()`.
  - Extra `AuthKitAttemptLimiter` consume keyed by device ULID on register / password-reset request / magic-login request when `device_rate_limit` is true. Missing observation is a no-op.
  - QR approve: `DeviceIntelligenceQrLoginStepUp` decorates `QrLoginStepUpInterface`; when `approve_require_trusted` is true and the bundle is present, requires `_device` + `isTrusted()`. Default `NullQrLoginStepUp` is skipped so it does not throw; a custom inner still runs. Device ID is **not** a credential.

### Changed

- Spec Kit baseline inventory **149/149** (`122` PHP + `27` Resources), including device-intelligence units.

### Security

- REQ-SEC-004 re-audit of the 1.19.0 HTTP surface: overall **Pass (conditional)** / **Medium**; this delta **Low** (no new Critical/High). Device ID is not a credential. Login forms, CSRF, LoginThrottle, and remember-me are unchanged. AuthKit never auto-`trust()`s after login.

### Notes

- No application change unless you install the optional package (PHP 8.3+) and set `device_intelligence.enabled: true`. Login forms and remember-me are unchanged.

[1.19.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.19.0

## [1.18.0] - 2026-08-24

### Added

- Optional **slide-to-confirm** integration with `nowo-tech/slide-to-confirm-bundle` (`suggest` + `require-dev` only — no hard Composer dependency):
  - Profile keys `slide_to_confirm.enabled` (default `false`), `registration_consent` (default `gate`), `qr_login_approve` (default `false`).
  - Registration fields: `slide_to_confirm` (`true` or a profile name) and `mapped` (defaults to `false` when a slide is requested). `UserRegistrar` does not persist unmapped fields.
  - QR approve: `QrLoginApproveType` with Form CSRF + `SwipeToSubmitType` when enabled and the package is installed.
  - Twig partials `_slide_to_confirm_assets.html.twig` and `_registration_submit.html.twig`; global/function `nowo_auth_kit_slide_to_confirm_assets`.
  - Translations: `register.field.terms`, `register.slide.*`, `qr_login.approve.slide` / `confirmed` / `slide_hint`.

### Changed

- Spec Kit baseline inventory **142/142** (`116` PHP + `26` Resources), including `LoginThrottleRequiredPass` (shipped in 1.17.4) and slide-to-confirm units.

### Security

- REQ-SEC-004 re-audit of the 1.18.0 HTTP surface: overall **Pass (conditional)** / **Medium**; this delta **Low** (no new Critical/High). QR approve with slide uses Form CSRF. The swipe is confirmation UX, not authorization. Login forms are unchanged.

### Notes

- No application change unless you install the optional package and set `slide_to_confirm.enabled: true`.

[1.18.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.18.0

## [1.17.5] - 2026-08-24

### Changed

- **Demos:** MySQL env policy in FrankenPHP stack (REQ-DEMO-011).
- **Docs:** PHP-FIG PSR evaluation (REQ-CS-007).

### Notes

- **No API or configuration changes** for integrators unless noted above.

[1.17.5]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.17.5

## [1.17.4] - 2026-08-20

### Security

- **`login_throttle_required`:** when `true`, container compilation fails if `nowo-tech/login-throttle-bundle` is not registered. Flex recipe `when@prod` enables the flag. Default remains `false` so existing apps that skip the recipe do not break.

[1.17.4]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.17.4

## [1.17.3] - 2026-08-19

### Changed

- **Flex recipe:** requires `nowo-tech/login-throttle-bundle` ^3.1, enables `NowoLoginThrottleBundle`, copies `nowo_login_throttle.yaml`.
- **INSTALLATION.md / SECURITY.md:** login throttling is **required in production** (was optional); post-install runs `nowo:login-throttle:configure-security`.

[1.17.3]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.17.3

## [1.17.2] - 2026-08-18

### Documentation

- **Specs:** baseline inventory **137/137** (`src/` PHP + Resources) and user stories for magic login, QR login, social/enterprise SSO, and the outbound-mail gate (product already shipped in 1.17.x).

[1.17.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.17.2

## [1.17.1] - 2026-08-18

### Changed

- **Demos:** pin `nowo-tech/hot-reload-bundle` to `^1.4` with FrankenPHP Mercure/`hot_reload` (`dev`/`test` only).

[1.17.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.17.1

## [1.17.0] - 2026-08-12

### Changed
- **Magic login confirm interstitial** (closes [#9](https://github.com/nowo-tech/AuthKitBundle/issues/9)): `MagicLoginConfirmType` with Form CSRF; GET `magic_login_check` only; POST `magic_login_confirm` validates CSRF, consumes the login link, then `Security::login(..., 'login_link')`. Stock confirm Twig uses `form_start` / `form_end` (REQ-TWIG-005; no plain `<form`).
- `nowo:auth-kit:configure-security` adds public `access_control` for `magic_login_confirm` when `confirm_interstitial` is enabled.

### Documentation
- MAGIC-LOGIN / CONFIGURATION / UPGRADING: confirm Form CSRF flow.

[1.17.0]: https://github.com/nowo-tech/AuthKitBundle/compare/v1.16.0...v1.17.0

## [1.16.0] - 2026-08-10

### Added
- **`magic_login.confirm_interstitial`**: when `true`, `magic_login_check` accepts GET+POST; GET renders a confirm interstitial (`MagicLoginConfirmController` + `templates.magic_login_confirm`) for firewalls with `login_link.check_post_only`. POST remains handled by Symfony `login_link`.
- Template `@NowoAuthKitBundle/security/magic_login_confirm.html.twig` and translation keys `magic_login.confirm.*`.
- `nowo:auth-kit:configure-security` sets `check_post_only: true` when `confirm_interstitial` is enabled.

### Documentation
- MAGIC-LOGIN / CONFIGURATION / UPGRADING: confirm interstitial + `check_post_only` pairing.

## [1.15.0] - 2026-08-05

### Security

- Encrypt OAuth secrets at rest with [`nowo-tech/doctrine-encrypt-bundle`](https://github.com/nowo-tech/DoctrineEncryptBundle): `SocialLoginCredential::$clientSecret` and `SocialLoginAccount::$accessToken` / `$refreshToken` use `#[Encrypted]`. Hosts must configure Halite (same as other encrypted fields). Existing plaintext rows decrypt as-is until the next flush or `doctrine:encrypt:database`.

### Changed

- Composer: require `nowo-tech/doctrine-encrypt-bundle` **`^2.3`**.

[1.16.0]: https://github.com/nowo-tech/AuthKitBundle/compare/v1.15.0...v1.16.0
[1.15.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.15.0

## [1.14.0] - 2026-08-05

### Changed

- Login, registration, magic-login, and password-reset FormKit fields pass `help: false` and `placeholder: false` so missing convention keys are not rendered as raw help/placeholder text.
- Default FormKit profile seed (`auth_kit`) sets `auto_help: false` and `auto_placeholder: false` when the host has not defined the profile. Hosts that already define `auth_kit` should set those flags (or keep the per-field `false` overrides).
- Composer: require `nowo-tech/form-kit-bundle` **`^2.2`**.

[1.14.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.14.0

## [1.13.1] - 2026-08-04

### Fixed

- Form service discovery: keep `PasswordFieldTypeResolver` / `PasswordRepeatedFieldBuilder` / `PasswordFieldConstraintResolver` as explicit services (not double-tagged via `Form\` resource) and exclude `Form/DataTransformer/` from the `form.type` resource pattern.

[1.13.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.13.1

## [1.13.0] - 2026-08-04

### Changed

- **FormKitBundle:** depend on [`nowo-tech/form-kit-bundle`](https://github.com/nowo-tech/FormKitBundle) ^2.0. Auth form types use `FormOptionsTrait` + profile `auth_kit` (`#[FormKitConfig]`). Extension prepends that profile (and default `css_framework: bootstrap`) when the host has not defined them; form types are tagged `form.type` so `FormOptionsMerger` is injected.

### Added

- Unit coverage for `NowoAuthKitExtension::prependFormKitDefaults` (auth_kit profile seed + host override guards).
- **REQ-TWIG-004:** require `twig/extra-bundle` + `twig/string-extra`; `make check-twig-extra` in `release-check`; demos register `TwigExtraBundle`.
- **Twig-CS-Fixer:** `vincentlanglet/twig-cs-fixer`, `.twig-cs-fixer.php`, `composer twig:lint` / `twig:fix`.

[1.13.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.13.0

## [1.12.2] - 2026-08-01

### Changed

- Restore CHANGELOG TOC entry for 1.12.1; enable `ext-gd` in the PHP Docker image so Endroid QR PNG path is covered in CI; add `QrCodeGeneratorPass` unit test.

[1.12.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.12.2

## [1.12.1] - 2026-07-31

### Added

- Optional **Endroid** QR image generator (`EndroidQrCodeGenerator`) when `endroid/qr-code` is installed (PNG with `ext-gd`, otherwise SVG); compiler pass aliases `QrCodeGeneratorInterface` over Null.

## [1.12.0] - 2026-07-31

### Added

- **QR phone login (P0):** opt-in `qr_login` profile config, `auth_kit_qr_login_challenge` entity, start/show/status/approve/deny/complete flow, desktop binding cookie, rate limits, login-page link, events, and tests. See [QR-LOGIN.md](QR-LOGIN.md).
- **Enterprise SSO (OIDC):** `SocialLoginCredential::enterpriseSso` flag splits organization IdP buttons from consumer social login on the login page. See [SSO.md](SSO.md).
- **WebAuthn design:** [WEBAUTHN.md](WEBAUTHN.md) locks the planned passkey surface (runtime not shipped in 1.12.0).

### Changed

- Login template exposes `qr_login_*` and `sso_login_*` variables alongside existing social login affordances.

## [1.11.4] - 2026-07-30

### Fixed

- `AuthKitUiExtension`: use `AbstractExtension::getFunctions()` instead of `#[AsTwigFunction]` (Symfony forbids combining both).

## [1.11.3] - 2026-07-30

### Fixed

- Register `AuthKitUiExtension` as a Twig extension (`AbstractExtension` + `twig.extension`) so `nowo_auth_kit_button_class` / form theme globals apply. (Corrects empty `v1.11.2` tag.)

## [1.11.2] - 2026-07-30

### Fixed

- Register `AuthKitUiExtension` as a Twig extension (`AbstractExtension` + `twig.extension`) so `nowo_auth_kit_button_class` / form theme globals apply.

## [1.11.1] - 2026-07-30

### Fixed

- Security Twig: `{% form_theme … with nowo_auth_kit_form_themes %}` so list themes apply correctly.

## [1.11.0] - 2026-07-30

### Added

- `nowo_auth_kit_outbound_mail_ready()` Twig function plus `OutboundMailReadyCheckerInterface` and the default `AlwaysOutboundMailReadyChecker`.
- Profile-level UI config for `templates.form_theme`, `css.button_class`, and `css.secondary_button_class`.
- Minimal CSS tokens asset at `@NowoAuthKitBundle` package path `css/nowo-auth-kit.css`.

### Changed

- Default layout now exposes `auth_brand` and `auth_panel` blocks so hosts can brand the shared shell without overriding every security page.
- Full-page security templates now render headings in `auth_panel_heading`, append `auth_footer_extra`, honor configurable button classes/form themes, and hide password-reset or magic-login links when outbound mail is not ready.
- Bundle DI now prepends the `nowo_auth_kit` framework asset package (`/bundles/nowoauthkit`) for the default stylesheet.

[1.11.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.11.0

## [1.10.1] - 2026-07-30

### Fixed

- Restore `eraseCredentials()` on social-login test user stubs (Symfony 7.4 `UserInterface`) and skip Rector `RemoveEmptyClassMethodRector` for those files so SF 7.4 CI does not fatal.

[1.10.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.10.1

## [1.10.0] - 2026-07-30

### Security

- Require IdP `email_verified` (or GitHub `verified`) before auto-linking or creating local users from social login (`social_login.require_verified_email`, default `true`).
- Built-in rate limits (PSR-6 `cache.app`): password-reset request, magic-login request, registration POST; OTP reset lockout via `password_reset.max_code_attempts`.
- Reject non-HTTPS / private / loopback custom OAuth endpoint URLs (SSRF hardening).
- `configure-security` adds `PUBLIC_ACCESS` for social login routes when mode is enabled; access_control patterns expand `{provider}` / `{id}`.
- `first_user_only` registration re-checks user count after flush and rolls back on race.
- Magic login no longer 500s when firewall `login_link` is missing (silent skip + warning log; anti-enumeration).

### Added

- `AuthKitAttemptLimiter`, `OAuthEndpointUrlValidator`, profile knobs `registration_rate_*`, `password_reset` / `magic_login` `request_rate_*`, `max_code_attempts`, `require_verified_email`.
- Translation key `register.flash_rate_limited` (all locales).

### Changed

- [QR-LOGIN.md](QR-LOGIN.md) design: hard gate on verified phone (`phone` + `phoneVerifiedAt`) clarified (still **in development** / not shipped).

[1.10.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.10.0

## [1.9.1] - 2026-07-30

### Added

- Design doc [QR-LOGIN.md](QR-LOGIN.md) for future **QR phone login** (status: **in development** — not shipped; no runtime API). Linked from README and INSTALLATION.

[1.9.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.9.1

## [1.9.0] - 2026-07-30

### Added

- **Social login (OAuth):** profile `social_login` (`mode`, `create_user_if_missing`), Doctrine entities `SocialLoginCredential` / `SocialLoginAccount` (DB-stored app credentials + linked user tokens), routes `/login/social/{provider}` + `/check`, login Twig buttons when mode is enabled **and** enabled credentials exist. See [SOCIAL-LOGIN.md](SOCIAL-LOGIN.md).
- Runtime dependency: `symfony/http-client` (^7.4 || ^8.0).

### Changed

- README documentation list: Social login under Additional; base Documentation order restored.

### Fixed

- `ProfileRegistry` initializes `byExactClass` before the constructor body (avoids uninitialized typed property access).

[1.9.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.9.0

## [1.8.2] - 2026-07-29

### Fixed

- Demo FrankenPHP entrypoint waits for `vendor/autoload_runtime.php` before starting workers so `make demo-smoke` works on a clean CI checkout (REQ-TEST-011).

[1.8.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.8.2

## [1.8.1] - 2026-07-29

### Fixed

- Root / demo Makefiles use `-include` for optional monorepo `update-deps` helpers so standalone GitHub Actions checkouts do not fail (REQ-MAKE-009).
- Compose binary detection falls back to `docker-compose` when the Compose V2 plugin is unavailable (REQ-MAKE-010).

[1.8.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.8.1

## [1.8.0] - 2026-07-28

### Added

- **`AuthEmbedOptions`** DTO for typed embed options; `create()` / `auth_kit_dropdown` accept `AuthEmbedOptions|array` (REQ-PHP-001).
- **`Psr\Clock\ClockInterface`** on `PasswordResetTokenManager` (REQ-DI-001); runtime dep `psr/clock`.
- **`make demo-smoke`** + `.github/workflows/demo-smoke.yml` (REQ-TEST-011).

### Changed

- Demo FrankenPHP image: `dunglas/frankenphp:1-php8.5-bookworm` (REQ-DEMO-010).
- `LoggingPasswordResetNotifier` / `LoggingMagicLoginNotifier` no longer log URLs, tokens, or OTP codes (REQ-OBS-001).
- README `## Documentation` base order restored; `GITHUB_CI` under Additional (REQ-DOCS-002).
- TOC on CHANGELOG, UPGRADING, GITHUB_CI, MAGIC-LOGIN, PASSWORD-RESET (REQ-DOCS-005).
- Spec Kit inventory: MagicLogin / Profile / locale units; last audited **2026-07-28** (REQ-SPECKIT-001 / REQ-SPECKIT-003).

[1.8.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.8.0

## [1.7.6] - 2026-07-27

### Added

- `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` in `phpunit.xml.dist` (REQ-SF-005).
- `make check-open-prs` / `.scripts/check-open-prs.sh` wired into `release-check` (REQ-REL-003).
- AI security audit record (Pass conditional) in [`SECURITY.md`](SECURITY.md) (REQ-SEC-004).

### Changed

- Registration auto-login migrates the session ID (session fixation hardening).
- Password-reset OTP verification uses `hash_equals` for stored hashes.
- `configure-security` and demo firewall enable logout CSRF; embed logout link passes `_csrf_token`.
- GitHub About Description / Website / Topics filled (REQ-DOCS-018).
- `require-dev` / suggest: `nowo-tech/password-strength-bundle` ^2.0.

[1.7.6]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.6

## [1.7.5] - 2026-07-23

### Added

- PHPStan FrankenPHP rules (`nowo-tech/phpstan-frankenphp` in require-dev; classic + worker rulesets) — REQ-CS-005.
- FrankenPHP Friendly Worker Mode banner in README — REQ-DOCS-017.
- Root Makefile `down-dev` target — REQ-MAKE-007.
- Demo Makefile targets (`restart`, `ensure-up`, `logs`, `test-coverage`, `release-check`, `update-deps`) and aggregator aliases — REQ-MAKE-003 / REQ-MAKE-008.

### Changed

- Demo `.gitignore` ignores `/.pnpm-store` (REQ-GITIGNORE-003).

[1.7.5]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.5

## [1.7.4] - 2026-07-22

### Fixed

- `sync-releases` workflow: stop running on tag push (avoids duplicate GitHub Releases racing with `release.yml`), dedupe existing releases by `tag_name`, paginate the Releases API, and tolerate `422` on create/update.

[1.7.4]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.4

## [1.7.3] - 2026-07-22

### Changed

- Demo FrankenPHP selects **worker** vs **classic** via `FRANKENPHP_MODE` (`.env` / Compose), not `APP_ENV`. Default: `worker`. Docs: [`DEMO-FRANKENPHP.md`](DEMO-FRANKENPHP.md).

[1.7.3]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.3

## [1.7.2] - 2026-07-22

### Changed

- Emitting a deprecation when legacy `default_locale` / `enabled_locales` / `locale_in_path` are set together with the nested `locale` node (nested values win).

### Added

- Unit coverage for `configure-security` dual `access_control` when `locale.in_path: both`.

[1.7.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.2

## [1.7.1] - 2026-07-21

### Changed

- Demo Symfony 8 uses `locale.in_path: both` + `unlocalized: redirect`, with welcome use-case cards and bare-path `access_control` for `/login`, `/register`, `/reset-password`, `/magic-login`.

[1.7.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.1

## [1.7.0] - 2026-07-21

### Added

- Nested **`locale`** config: `in_path` (`never` \| `always` \| `both`), `default`, `enabled`, `unlocalized` (`serve` \| `redirect`).
- Dual auth routes when `locale.in_path: both`: canonical `/{_locale}/…` plus bare `*_unlocalized` routes.
- `UnlocalizedLocaleRedirectController` for `unlocalized: redirect`.
- `accessControlPatterns()` + `configure-security` dual `access_control` entries for `both`.

### Changed

- Docs: [`CONFIGURATION.md`](CONFIGURATION.md) / [`USAGE.md`](USAGE.md) describe the locale node; legacy flat keys remain supported.

[1.7.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.7.0

## [1.6.1] - 2026-07-21

### Fixed

- `nowo:auth-kit:configure-security` writes required Symfony `login_link.signature_properties` (from `user_identifier_field`). Without this, enabling magic login fails container compilation on Symfony 8.

### Changed

- Login template flags for password reset / magic login go through `PasswordResetGate` / `MagicLoginGate` (same pattern as registration).
- Demo Symfony 8: use-case cards (password / reset / magic / register), session **delivery inbox** for reset and magic login without a mailer, and `signature_properties` on the demo firewall.
- Demo Makefile resolves `docker` via absolute path so a local `docker/` directory does not break `make` targets.
- Docs: [`MAGIC-LOGIN.md`](MAGIC-LOGIN.md) / [`UPGRADING.md`](UPGRADING.md) document `signature_properties`.

[1.6.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.6.1

## [1.6.0] - 2026-07-21

### Added

- **Passwordless magic login**: enter identifier → receive one-time signed URL → click to authenticate (Symfony `login_link`).
- Config `magic_login` (`mode`, `lifetime`, `max_uses`) per profile; routes `magic_login_request` / `magic_login_check`.
- `MagicLoginRequestHandler`, `MagicLoginGate`, `MagicLoginNotifierInterface` (+ null/logging samples), `MagicLoginRequestedEvent`.
- `nowo:auth-kit:configure-security` syncs firewall `login_link` and public `access_control` paths.
- Docs: [`MAGIC-LOGIN.md`](MAGIC-LOGIN.md); login template link when enabled.
- Demo Symfony 8 enables magic login with `DemoMagicLoginNotifier`.

[1.6.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.6.0

## [1.5.1] - 2026-07-16

### Added

- [`CODE_OF_CONDUCT.md`](../CODE_OF_CONDUCT.md) (Contributor Covenant) and link from [`CONTRIBUTING.md`](CONTRIBUTING.md) / [`README.md`](../README.md).
- [`docs/GITHUB_CI.md`](GITHUB_CI.md) — CI requirements for **REQ-GIT-001** (no Cursor co-author trailers).
- Git hygiene tooling: `.scripts/check-no-cursor-coauthor.sh`, `.scripts/strip-cursor-coauthor-from-history.sh`, `.githooks/commit-msg`, `.cursor/rules/01-git-commits.mdc`.
- CI job `git-hygiene` and Makefile targets `check-no-cursor-coauthor` / `strip-cursor-coauthor-from-history` (wired into `release-check`).

### Removed

- FrankenPHP demo for Symfony 7.4 (`demo/symfony7`, port `:8009`). Use `demo/symfony8` (`make -C demo up-symfony8`).

### Changed

- Demo docs (`README.md`, `demo/README.md`, `docs/DEMO-FRANKENPHP.md`, `docs/USAGE.md`, `docs/SPEC-DRIVEN-DEVELOPMENT.md`) reference only the Symfony 8 demo.

[1.5.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.5.1

## [1.5.0] - 2026-07-14

### Added

- **Named configuration profiles** under `nowo_auth_kit.profiles` for applications with multiple user entities (e.g. `App\Entity\User` and `App\Entity\Admin`).
- **`ProfileRegistry`** with O(1) class lookup and per-class resolution cache (inheritance supported).
- **`RequestProfileResolver`** — resolves the active profile from the `_auth_kit_profile` route default (set automatically per profile route).
- Each profile carries its own routes, templates, registration, password reset, embed, and firewall settings.

### Changed

- `RegistrationGate`, `UserRegistrar`, password-reset services, controllers, and form types resolve settings from the matching profile (by route context or entity class).
- Configuration YAML and Flex recipe migrated to the `profiles` layout (flat config still accepted and normalized to `profiles.default`).
- `AuthKitRouteLoader` registers routes for every configured profile with unique route names per profile.
- Legacy container parameters (`nowo_auth_kit.user_class`, routes, templates, etc.) reflect the **default profile** for backward compatibility.
- `docs/CONFIGURATION.md` and `docs/UPGRADING.md` document profiles and runtime resolution.

### Fixed

- Symfony DI: form types, `AuthKitRouteLocaleParameters`, and `PasswordResetNotifierInterface` remain correctly wired after the profiles refactor.

[1.5.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.5.0

## [1.4.4] - 2026-07-14

### Added

- **GitHub Spec Kit** baseline: `specs/001-baseline/` (`spec.md`, `code-inventory.md` covering 100% of `src/`), operator manual [`SPEC-KIT.md`](SPEC-KIT.md), Cursor Agent skills (`.cursor/skills/speckit-*`), and `.specify/` scaffolding.
- Maintainer workflow and checklist in [`SPEC-DRIVEN-DEVELOPMENT.md`](SPEC-DRIVEN-DEVELOPMENT.md); link from root [`README.md`](../README.md).

### Changed

- Dev dependency: `nowo-tech/password-toggle-bundle` ^2.0.0 (`require-dev`).

[1.4.4]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.4.4

## [1.4.3] - 2026-07-06

### Fixed

- Password field labels inherit the parent form `translation_domain` (`NowoAuthKitBundle`) instead of defaulting to `PasswordStrengthBundle` when password strength is enabled.

[1.4.3]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.4.3

## [1.4.2] - 2026-07-05

### Added

- `PasswordRepeatedFieldBuilder` centralizes password + confirmation fields for registration and password-reset forms.

### Fixed

- When `password_strength.enabled` is true, the confirmation field no longer uses `PasswordStrengthType` (match validation only via toggle/Symfony `PasswordType`).

[1.4.2]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.4.2

## [1.4.1] - 2026-07-05

### Fixed

- Restore **100%** PHPUnit coverage (`PasswordFieldTypeResolver` `class_exists` path) required by CI.

### Changed

- CI: validate coverage with `scripts/check-coverage.php` (statements and elements); bump `actions/checkout` to v7.

[1.4.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.4.1

## [1.4.0] - 2026-07-05

### Added

- Translation catalogues **de**, **fr**, **it**, **nl**, and **pt** for domain `NowoAuthKitBundle`.
- Login template variable `registration_allowed` (from `RegistrationGate`) to show or hide the register link consistently with `registration_mode`.

### Changed

- Default login template and demo overrides hide the register link when registration is not allowed (`disabled`, or `first_user_only` after the first user).
- Login footer omits the whole block when neither password reset nor registration links apply.
- [USAGE.md](USAGE.md): documents `registration_allowed`, `reset_password_route`, and `password_reset_enabled` template variables.

[1.4.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.4.0

## [1.3.0] - 2026-07-03

### Added

- Optional **`password_strength`** configuration for integration with `nowo-tech/password-strength-bundle` on registration and password-reset fields (`enabled`, `level`, `policy_mode`).
- `PasswordFieldConstraintResolver`: applies `PasswordStrength` validator when strength is enabled, otherwise `Length(min: 6)`.
- `PasswordFieldTypeResolver::resolveForNewPassword()` — login fields unchanged; new-password flows prefer `PasswordStrengthType` when configured and installed.

### Changed

- Documentation: password strength section in [CONFIGURATION.md](CONFIGURATION.md); upgrade notes in [UPGRADING.md](UPGRADING.md); Flex recipe comment in `nowo_auth_kit.yaml`.
- `composer.json`: suggest and require-dev entry for `nowo-tech/password-strength-bundle`.

[1.3.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.3.0

## [1.2.0] - 2026-07-03

### Added

- **`remember_me` configuration** (`enabled`, `lifetime`, `path`): optional persistent login cookie aligned with the login checkbox and Symfony firewall.
- `AuthKitFormLoginParameters`: central mapping of nested `form_login` / `remember_me` parameter names.
- `RememberMeConfigResolver`: resolves remember-me enablement from bundle config and login fields.
- Integration smoke test for bundle extension loading.
- Unit tests for remember-me config resolution and security command behaviour.

### Changed

- `nowo:auth-kit:configure-security` writes nested `form_login` parameters (`login_form[_username]`, etc.) and `invalidate_session: true` on logout.
- `remember_me` firewall block is **synced on every** `configure-security` run (independent of the `--force` guard on `form_login`).
- Demo `security.yaml` files updated with nested login parameters.
- Documentation: remember-me section in [CONFIGURATION.md](CONFIGURATION.md); installation snippet in [INSTALLATION.md](INSTALLATION.md); upgrade guide in [UPGRADING.md](UPGRADING.md).

### Fixed

- Disabling remember-me in bundle config now removes a stale `remember_me` block from `security.yaml` without requiring `--force`.

[1.2.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.2.0

## [1.1.1] - 2026-06-18

### Added

- Demo screenshots in the main [README](../README.md) (`docs/assets/`: welcome, login, embed dropdown).

### Changed

- CI: bump `actions/checkout` to v6 and `actions/github-script` to v9.

### Fixed

- `composer.json` `homepage` and `support` URLs now point to the GitHub repository `nowo-tech/AuthKitBundle`.

[1.1.1]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.1.1

## [1.1.0] - 2026-06-18

### Added

- **Password reset** flow: request, link/code/both delivery, completion routes, and Twig templates.
- `PasswordResetNotifierInterface` for app-specific delivery (email, SMS, logging, etc.).
- `PasswordResetRequestedEvent` for audit, rate limiting, or webhooks without a full notifier.
- Configurable `password_reset.*` (mode, delivery, TTL, token/code settings, entity field names).
- **Embedded auth UI** via `auth_kit_dropdown()` Twig function (`embed.mode: dropdown`).
- Configurable embed templates for login, register, and authenticated states.
- **`locale_in_path`**: prefix login, register, logout, and password-reset routes with `/{_locale}`.
- Twig helper `auth_kit_route_params()` for locale-aware Auth Kit links.
- `AuthKitUrlGenerator` and `AuthKitRouteLocaleParameters` for internal URL generation.
- Password-reset and embed translation keys in `NowoAuthKitBundle` (`en`, `es`).
- Documentation: [PASSWORD-RESET.md](PASSWORD-RESET.md); [USAGE.md](USAGE.md) sections for embed and locale paths.
- Demo welcome page, embed dropdown in navbar, password reset wiring, and locale-prefixed URLs (`/en/login`, etc.).

### Changed

- `nowo:auth-kit:configure-security` adds `access_control` for password-reset routes when enabled and locale-aware patterns when `locale_in_path` is true.
- Form types use explicit `#[Autowire]` for configuration parameters (fixes autowiring in consuming apps).
- Demos: FrankenPHP images include the `intl` PHP extension; MySQL 8.0 with explicit `serverVersion`; Symfony 8.1 profiler option cleanup.

### Fixed

- Demo redirect loop at `/` when `locale_in_path` is enabled (default locale must not collapse `app_welcome` to `/`).
- Demo `.env` PostgreSQL DSN leftover conflicting with MySQL configuration.

[1.1.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.1.0

## [1.0.0] - 2026-06-18

### Added

- Configurable **login** and **registration** flows integrated with Symfony `form_login`.
- Registration modes: `disabled`, `first_user_only`, `always`.
- Configurable `user_class`, `user_identifier_field`, `login_fields`, `registration_fields`, `registration_role`, routes, and Twig templates.
- Translation domain `NowoAuthKitBundle` with English and Spanish catalogues.
- Twig overrides via `templates/bundles/NowoAuthKitBundle/` or `nowo_auth_kit.templates.*`.
- CLI helper `nowo:auth-kit:configure-security` to merge `security.yaml` snippets.
- Symfony Flex recipe (`nowo-tech/auth-kit-bundle`) with `nowo_auth_kit.yaml`, routes, `nowo_password_toggle.yaml`, `ux_icons.yaml`, and locked Tabler icon assets.
- **`PasswordFieldTypeResolver`**: uses `Nowo\PasswordToggleBundle\Form\Type\PasswordType` when installed, otherwise Symfony core `PasswordType`.
- **Suggested** dependencies: `nowo-tech/password-toggle-bundle`, `symfony/ux-icons`, `symfony/http-client` (installed by default through the Flex recipe).
- FrankenPHP demos for **Symfony 7.4** (`:8009`) and **Symfony 8.1** (`:8010`) with Docker Compose.
- Demo **Bootstrap 5** template overrides, combined form theme (`bootstrap_5_layout` + password toggle widget), and **en/es** locale switcher.
- PHPUnit suite with **100%** line coverage requirement.

### Changed

- N/A (initial public release).

### Fixed

- N/A (initial public release).

### Removed

- N/A (initial public release).

[1.0.0]: https://github.com/nowo-tech/AuthKitBundle/releases/tag/v1.0.0
