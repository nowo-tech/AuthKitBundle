# Security

## Table of contents

- [Threat model](#threat-model)
- [Application responsibilities](#application-responsibilities)
- [Logging](#logging)
- [Bundle responsibilities](#bundle-responsibilities)
- [Social login client secrets](#social-login-client-secrets)
- [Enterprise OIDC (2.7.0)](#enterprise-oidc-270)
- [Password-reset poisoning (Host header)](#password-reset-poisoning-host-header)
- [Runtime settings and env-only controls](#runtime-settings-and-env-only-controls)
- [Content Security Policy (CSP)](#content-security-policy-csp)
- [1.40.0 (markup only)](#1400-markup-only)
- [AI security audit](#ai-security-audit)
- [Release security checklist (12.4.1)](#release-security-checklist-1241)
- [Reporting](#reporting)

## Threat model

Auth Kit Bundle provides login/register **UI and persistence helpers**. Symfony Security remains responsible for authentication, session management, and authorization after login.

| Area | Risk | Mitigation |
| --- | --- | --- |
| Login form | CSRF, credential stuffing | Symfony `form_login` with CSRF; **require** `nowo-tech/login-throttle-bundle` + `nowo:login-throttle:configure-security` in production |
| Registration | Mass signup, privilege escalation, session fixation, pre-registration of someone else's address | `registration_mode`; `registration_rate_*`; race check for `first_user_only`; configurable `registration_role`; auto-login through `Security::login()` (user checker, `LoginSuccessEvent`, session strategy) since 1.31; a later social link resets the local password (`social_login.link_existing_account`) |
| Personal-data erasure (1.37) | A look-alike identifier on an accent-insensitive collation reaching another person's rows | Erasers and vault deletes compare the fetched value in PHP (NFC, lower case), as anonymous lookups do (GY-I8) |
| Identifier lookup | Accent/case-insensitive database collations (`utf8mb4_0900_ai_ci`, `*_unicode_ci`) resolve a look-alike address (`victim@exámple.com`, an IDN the attacker owns) to the victim | Since 1.31 every anonymous lookup (reset, magic login, social e-mail match, QR completion) accepts only an account whose **stored** identifier equals the input after NFC normalisation and lower-casing (`UserIdentifierMatcher`); e-mail identifiers must be plain ASCII addresses on the request forms |
| Notifiers | A notifier mailing the typed address sends the victim's link to the attacker | Since 1.31 `identifier` in `MagicLoginNotificationContext` / `PasswordResetNotificationContext` is the identifier **stored** on the account, and `user` carries the account. **Send only to it** (or to a channel read from `user`), never to request input |
| Password storage | Weak hashing, weak passwords | `UserPasswordHasherInterface`; `password_policy.min_length` (12 by default since 1.31) and optional `password_policy.not_compromised` |
| Password reset / magic login | Token leakage, enumeration, OTP brute-force | Tokens stored hashed; uniform UX messages; request rate limits; OTP `max_code_attempts` per **account** (spelling variants share it, 1.31) plus `code_rate_limit` per client IP; a pending credential is cleared when the identifier or password changes outside the reset flow; prefer `link` delivery |
| Magic link lifetime / replay | Used admin links replayed after the firewall forgets them; links valid after a password change | `configure-security` writes `login_link.lifetime = max(magic_login.lifetime, magic_login.admin_link.lifetime)` and `signature_properties: [<identifier>, password]` (1.31); links are signed and consumed by the login link handler of the **profile's firewall** |
| Mailed / QR links | Password-reset poisoning: forged `Host` header puts an attacker origin in the victim's reset / magic link | `absolute_url.base_uri` (1.24+) builds out-of-band links from a fixed origin; otherwise configure `framework.trusted_hosts` |
| Redirects | A request locale from input turning `/{_locale}/login` into `//evil.example/login` | Generated paths only use locales from `locale.enabled` (1.31); the bare-URL redirect only follows same-origin paths |
| Social login | Account takeover via unverified or look-alike e-mail; sign-up while registration is closed; cross-profile identity; SSRF via custom IdP URLs | `require_verified_email` (default true); exact stored-identifier match; `create_user_if_missing` default **false** and gated by `registration_mode` (1.31); links scoped per user class (unique `provider + subject + user_class`, 1.31); HTTPS + public-host checks on custom endpoints |
| OpenID Connect providers (2.3.0) | Forged / replayed / mixed-up ID token; `alg: none` or HS* key confusion; SSRF through issuer, discovery or JWKS URLs (private IPs, DNS rebinding, redirects); oversized answers; secret leak in logs; session loss on Apple's cross-site POST | ID token verified with the issuer's JWKS only, `alg` allow-list (RS*/ES*), `iss` exact, `aud`/`azp`, `exp`/`iat`/`nbf`, nonce with the state; discovery issuer must match; every fetch HTTPS to public addresses, pinned, no redirects, size-capped, timed out; logs carry provider, class and reason only; form_post relayed without a session; a link signs in only under the issuer it was made with (`SocialCredentialIssuerGuard` for admin screens); `oidc.trusted_private_hosts` (2.9.0, lets exactly named hosts resolve to private / loopback addresses for end-to-end tests) refused at compile time unless `kernel.environment` is `test`, known cloud metadata addresses stay refused (`169.254.0.0/16`, `fd00:ec2::254`, `fd20:ce::254`, `fd00:c1::a9fe:a9fe`) as do other reserved ranges, and logs each use at debug; discovery failures negatively cached and starts rate-limited per client IP (only as good as `framework.trusted_proxies`). **Any configured issuer can assert a verified e-mail and, with `link_existing_account` other than `deny`, sign in as that local account (admins included): use `deny` on profiles that offer issuers you do not fully trust.** See [OIDC-PROVIDERS.md](OIDC-PROVIDERS.md#what-is-checked) |
| QR login | CSRF approval by a signed-in phone; completing a challenge through another profile | QR approve always uses form CSRF and the container refuses to compile without it (1.31); the desktop cookie is bound to the creating profile and the approving account must be of the profile's user class |
| Phone verification and QR SMS step-up (2.12.0) | A number the user does not own marked verified (race between a confirm and a number change, a form that rebinds the verified field); code brute force or replay; SMS cost and harassment through cross-site POSTs; a stale session plus a password verifying a new number on an MFA account; SMS pumping | 6-digit CSPRNG codes stored as HMACs, single use, bound to the session, the challenge and the canonical number, attempt cap under a lock; the verification is one conditional `UPDATE … WHERE phone = :loaded` (a number change committed first leaves 0 rows) and a number-changing flush always writes the cleared verified field (two-connection tests on MySQL, MariaDB, PostgreSQL); form CSRF required (the container refuses to compile without it, the page answers 403 for a form without it); an account with a second factor never re-authenticates with its password alone; send limits per account, per canonical number and per IP (a click inside the resend cooldown does not consume them); code items always carry their deadline in the cache pool. Residual: `per_ip` trusts `framework.trusted_proxies`; DQL / DBAL bulk updates of the number must clear the verified field themselves; SMS pumping guards (countries, daily cap) belong to the notifier (nowo-tech/sms-kit-bundle `allowed_countries` / `daily_cap`) |
| Logout | CSRF | `logout.enable_csrf: true` from `configure-security`; embed link includes CSRF token (or POST form) |
| Templates | XSS | Twig auto-escaping; apps must not disable escaping in overrides |
| Slide to confirm (optional) | Crafted POST can still send `confirm=1` | UX only — CSRF, authn, QR step-up, and business rules remain mandatory |
| Device intelligence (optional) | Treating Device ID as a login secret; blocking login on `isNew()`; auto-trust | Device ID is **not** a credential. LoginThrottle/CSRF/remember-me unchanged. AuthKit never auto-`trust()`. QR trusted-device step-up is opt-in |
| OTP input (optional) | Treating the multi-box widget as verification | UX only — `hash_equals` and `max_code_attempts` remain mandatory |
| Invitations — links (1.32) | Token theft from the database or logs, replay, guessing, leaking through Referer / history, Host-header poisoning | Only the SHA-256 of a 32-byte random token is stored and compared with `hash_equals`; single use (conditional claim in one `UPDATE`); `ttl_days` expiry; resend replaces the token; the link moves the hash into the session and redirects to `/invitation` (`Referrer-Policy: no-referrer`, `no-store`, `noindex`); links built on `absolute_url.base_uri` (required at compile time, and nothing is sent when it resolves empty at runtime — audit CD L1). Residual: the first `GET /invitation/<token>` reaches web-server and mail-scanner logs, and an async mailer keeps the e-mail (link included) in its transport / `failed` queue — keep `ttl_days` short (scanners do not consume links: only the POST claims) |
| Invitations — accept page | Probing tokens / e-mails, brute force, CSRF, taking over another address, case-variant duplicate accounts | One neutral page for unknown, used, revoked and replaced links, no invitee data on any notice; `accept_rate_limit` per client IP; registration form CSRF bound to the invitation (fails closed); invited e-mail locked server-side (`lock_email`); an existing account in any letter case refuses the acceptance (`not_accepted`, audit CD L2); signed-in visitors refused (no merge); the account and the grants commit in one transaction. Residuals: opening a link stores it in the session (one invitation per browser, the last one opened wins), so a third-party page can make a visitor's browser show **the attacker's** invitation, with the attacker's address locked — the page always shows the invited address; with `lock_email: false` the link holder learns whether a typed address has an account (`not_accepted`, bounded by `accept_rate_limit`); a user checker refusing the sign-in after the commit keeps the new account and consumes the invitation (as with registration) |
| Invitations — administration | Anonymous / unprivileged access, privilege escalation through roles (resending / re-inviting a higher-role invitation to obtain its link), CSRF on resend / revoke, mass mailing, account enumeration | `invitations.security.access_roles` (empty list refused) or `access_checker`, SecurityBundle required unless `allow_unauthenticated` (literal boolean, refused unless `kernel.debug`); an actor hands out only roles of `invitations.roles` it holds (role hierarchy) and may resend, re-invite (merge) or revoke only an invitation whose **every** role it holds — Resend / Revoke are hidden otherwise, and the "shown once" link is never returned to an actor lacking a role (1.32, audit CD M1); on acceptance the roles are re-checked against `invitations.roles` (the configuration), **not** against the inviter — revoke a demoted inviter's open invitations with `InvitationManager::revokeOpenBy()`; FormKit CSRF-only forms with `<action>/<profile>/<id>` token ids (fail closed); `invite_rate_limit` per inviter, `resend_rate_limit` per invitation and per actor and address (invite → revoke → invite counts; one administrator cannot block an address for the others); an existing account is invited exactly like a new address; nothing is sent while `registration_mode: disabled` or with an empty runtime `base_uri`; bounded lists; path-only redirects |
| Invitations — host API (1.33) | Role escalation through the invitation base role, merge key or returned link; refusal reasons as an injection / oracle channel; social acceptance of someone else's invitation; dead-link events leaking secrets | `invitations.registration_role` is configuration only (`ROLE_*`, granted like `registration_role`, never chosen by an inviter); `returnLink` and the shown-once link (`show_link_when_undelivered`, CP N1 in 1.33.1) return the link only to a non-null actor holding every role and granted `return_link` by the host authorizers, never logged, events say `delivery: host`; `InvitationActionAuthorizerInterface` (deny only) is asked on invite, re-invite, resend, revoke and returned links — **required** when invitations carry no roles (the role rule is then always true), and `last_sent_by` records who issued the current link (audit CP L1); `resend()` TTL limited to `ttl_choices`; with `merge_key` the re-invite still requires holding every role of the matched invitation, and another key value is a separate invitation carrying only the new roles; key values are strings or integers (booleans / floats refused, the stored value kept on merge, CP N3) compared as strings, and every open invitation of the e-mail is scanned, more than 500 unexpired refuse (`TOO_MANY_OPEN`, CP I1; expired ones do not count, CP N2); `payload_merge: deep` never touches roles (grants re-check payload privileges); `InvitationAcceptingEvent` can only refuse (deny by default kept; a throwing listener refuses, CP I3), reasons are translation keys rendered escaped; `acceptPendingForSocial()` needs the session entry set by the accept page, the registration gate, a pending current token and a **verified** provider e-mail equal to the invited one (ASCII case-insensitive, otherwise NFC byte-equal: no compatibility folding, CP I2), drops password fields and removes the session entry; `InvitationLinkRejectedEvent` carries a snapshot and reason only, at most once per invitation and hour (CP L2); `admin_routes: false` removes routes, never adds any. Residuals: the host owns the returned link (mail, logs) and the OAuth state / code checks before `acceptPendingForSocial()` |
| Two-factor authentication (1.34, opt-in) | Half-authenticated access, remember-me bypass, secret leakage, code brute force / replay, session fixation, CSRF, impersonation, trusted-device cookie theft | A role-less `MfaPendingToken` after every first factor (QR login exempt by default) with request containment (redirect / JSON 401) and `access_control` refusals; remember-me cookie only issued after the second step, epoch bump on disable / reset; TOTP secret only in the session until confirmed, stored `#[Encrypted]`, QR rendered server-side, otpauth URI never logged; ±1 step window, used steps refused (conditional `UPDATE`), single-use HMAC recovery codes; attempts per pending sign-in (server-side), account lockout and per-IP limits, each consumed atomically before the code is verified (audit DD-M1), constant-time compares; forced enrolment bound to its pending sign-in; full sign-in for the account page; admin reset limited to roles the administrator holds; session id migrated on completion; CSRF on every POST (compile-time check); no MFA management or admin reset under `SwitchUserToken`; trusted-device tokens HMAC-stored, rotated on use, `__Host-` httpOnly cookie, never skip forced enrolment, forgotten on sign-out everywhere / password change / reset. Residuals: new-device notifications fire at the first factor (alert); without UserKit a password change does not forget trusted devices |
| Several accounts at once (1.34, opt-in) | Session fixation, cross-account CSRF, vault cookie theft, database leak, shared computers, revocation, impersonation, privacy, brute force | Per-account sessions re-opened (never a new authentication), session id regenerated on switch and UserKit row moved; one opaque 256-bit token per account in an httpOnly SameSite `__Host-` cookie, HMAC at rest, rotated on every use, the previous token accepted only within `rotation_grace` and from the rotating browser, and its later reuse removing the account and signing it out everywhere (UserKit `revokeAll`, epoch); parked session id and remember-me cookie sealed (XChaCha20-Poly1305, key derived from the token, bound to the profile, entry and user); a failed switch rolls back to the previous session and token; CSRF POST per action and account; user checker re-run on every switch; UserKit revocation checked on every switch / list (≥ 1.11.1: a purged revoked row stays revoked; revoked accounts never revive through remember-me) and sign-outs everywhere remove the user from every browser; no user-id parameter, add / switch refused while impersonating, only complete sign-ins (MFA passed) join, admin-issued magic links never join; `logout_scope: all`, browser-session cookie and masked identifiers by default; switch / add rate limits per IP, unknown tokens only logged. Residuals: a copied cookie jar holds the parked sessions until they expire or are revoked; stateless CSRF hosts lose per-account form binding |
| Invitations — host follow-ups (1.42, opt-in) | An existing account claiming someone else's invitation, double claims, role escalation through an existing account; a bulk call turned into a mailing bypass; a pre-check turned into a token / seat oracle; a social acceptance on another address or without OAuth verification | `acceptExisting()` runs the accept-page gate, the profile's `user_class` (KL-L4), a pending invitation, the e-mail rule of the social acceptance (ASCII case-insensitive, otherwise NFC byte-equal) against the e-mail the host passes, `InvitationAcceptingEvent` (deny by default, a throwing listener refuses) and the single-use conditional claim of the **current** link inside the grants' transaction (a resend, revoke or concurrent claim fails it); it never changes roles (an invitation still carrying a grantable role is refused) and creates nothing. `inviteBatch()` is a PHP API only (no route or request parameter), refused unless `batch.max_size` > 0 (at most 500), validates every request before sending, and replaces only the per-inviter slot by one per batch (`batch.rate_limit`); roles held, authorizers, the registration gate and the per-address / per-invitation limits still apply. `InvitationOpeningEvent` is dispatched only for the current link of a pending invitation (unknown, used, revoked, replaced: the one neutral page, nothing dispatched; expired: `expired`), only refuses, and consumes nothing. `social.accept_page`: CSRF forms bound to the invitation, the accept rate limit, signed-in visitors refused, the pre-check before the OAuth round trip, the start issues the OAuth state itself and the callback is handled only after AuthKit verified state, PKCE and code, only for that state (KL-L2) and only while the same invitation is open in the session (KL-L1, otherwise the neutral page and nothing consumed), `link_existing_account: deny` refused with it at compile time (KL-L3), then `acceptPendingForSocial()` (verified provider e-mail equal to the invited one), the linker's rules, the sign-in last (GY-L9 `canSignIn()` checked before anything is consumed). Residuals: the host owns the e-mail it passes to `acceptExisting()` (pass the account's verified address, never request data); `attempt_limiter.cache_pool` must be shared by every web node (a per-process pool weakens every limit); a batch raises an inviter's mail bound to `invite_rate_limit + batch.rate_limit × max_size` per window; `keep_pending_on_mismatch` keeps the invitation in the session until it is accepted, replaced or expires (as an opened link does on the form) |
| Invitations — secrets in output | Token or hash reaching templates, events or logs | Events, mailer context and list rows use `InvitationSnapshot` / `InvitationRow` (no hash); logs carry the public id and the exception class only; the link reaches a page only with the opt-in `show_link_when_undelivered` (shown once, `no-store`, not clickable) |
| Magic login turned off (1.37) | `magic_login.mode: disabled` left issued links working (reproduced on 1.36.1, GY-L4) | The check route (firewall `CheckPassportEvent` listener on AuthKit routes), the confirm page and `AdminMagicLinkIssuer` (`feature_disabled`) now honour the mode. Residual: a host's own `login_link` route is not AuthKit's and stays open; a checker answering false is not a kill switch |
| Availability checkers (1.37, opt-in) | Reading an operational gate as a kill switch; a broken checker locking everyone out of the sign-in page; a misconfigured service silently switching a feature off | `isAvailable()` receives only the profile, so the answer cannot depend on or reveal an account; a throwing checker counts as unavailable (logged, exception class only) and the password sign-in stays up; missing services, and wrong-type services whose class is known at compile time, refuse to compile (others count as unavailable at runtime). Residual, documented: magic login gates only the request route, so issued links stay valid until they expire (use the link lifetime and `signature_properties`, not the checker, to limit them), and host code calling the request handlers or `AdminMagicLinkIssuer` is not gated |
| SAML 2.0 sign-in (2.10.0, opt-in) | Forged, unsigned, wrapped, replayed or redirected assertions; IdP-initiated login CSRF; assertions for another SP; clock games; key leakage; account takeover by e-mail; parser attacks | SP-initiated only: `InResponseTo` bound to a single-use pending request of the visitor's session (removed, then claimed once under the attempt limiter's lock; RelayState compared in constant time, a mismatch leaves it alone); a signature on the Response or the Assertion always required and verified with the row's certificates only; one assertion per document, signatures referencing their parent's ID, data read from the signed assertion; SHA-1 refused; Destination and Recipient equal to the ACS URL, Audience equal to the SP entity id in every restriction, Issuer equal to the row's entity id, times with `clock_skew` (onelogin strict mode first, then AuthKit's exact checks); RSA 1.5 key transport refused; SP private keys `#[Encrypted]` and refused unencrypted at flush; no DTD / external entities, 512 KiB cap, no PHP warnings from parsing; logs carry the provider key and a reason code only; linking per `require_verified_email` (the row's `email_verified`) and `link_existing_account`, transient NameIDs never a subject. 2.10.0 review: SHA-1 refused in signatures only (OAEP SHA-1 mask digests accepted), CBC-encrypted assertions only inside a signed Response (refused before decryption), RSA ≥ 2048 certificates only, identity attributes with several values refused, the NameID format bound to the row's `name_id_format` (and to persistent with `require_persistent_subject`), the IdP entity id locked while links exist, the claim pool shared (build fails on an in-memory pool) and fail closed. Residuals: a Response-only signature is accepted unless `want_assertions_signed`; the GET start can be triggered by another site (login CSRF at the start, as OAuth); the ACS URL follows the request Host unless `absolute_url.base_uri` is set; the host owns which tenant may configure which row and which e-mail domains a row may assert ([SAML.md](SAML.md#security-checks)) |
| Social callback handlers (1.37, opt-in) | A host handler skipping the OAuth state or PKCE (login CSRF); bypassing the linker's identity rules; bypassing MFA; a pending step hijacking an ordinary sign-in | Handlers run after the gate, the single-use session-bound state, PKCE and the code exchange, and receive only the verified result; `supports()` runs first and is documented to read server-side state only; the first factor is marked `social` before `handle()`, so MFA policy applies; anything thrown undoes a sign-in the handler made and is logged by class (GY-L1, GY-I1): an earlier session is restored with its attributes, a new session id, a fresh UserKit row and the other switcher accounts, and the failed account keeps no token, row, marker, switcher entry or remember-me cookie (GY-L6); a request that does not prove the state neither burns it nor reaches `handleFailure()`, so a crafted link cannot drop a pending step or downgrade the callback to the default flow (GY-L2); `SocialCallbackContext::verifiedEmail()` (GY-L3). Residuals: `handle()` replaces `SocialAccountLinker`, so without calling it `require_verified_email`, the identifier match, `link_existing_account`, the per-user-class lookup and the registration gate are the handler's job, and a handler skipping them can sign in on an unverified e-mail; side effects before an exception and `LoginSuccessEvent` listeners' work outside the session are not undone, so sign in last; since 1.39 a rollback registers the earlier session at once (`UserSessionManager::adopt()`, UserKit 1.13), so a sign-out everywhere or idle expiry right after it reaches the session and one row remains (GY-L7, HP-I2), and a session revoked before the sign-in deleted its row comes back revoked. `linkAndSignIn()` holds the row, so a revocation waits on the lock and lands; with the `cache` store it may land on the old session hash, and is then caught at `touch_interval`. Residual (Low, HU-L4): without a transaction holding that row (QR, registration, invitation, a host handler), a revocation landing between the delete and `adopt()` finds no row. The registry touch does not catch it, because the row is live: it ends at the next sign-out everywhere or the idle lifetime; an abandoned pending entry is the host's to expire; the handler holds the provider access token. No `iss` check (RFC 9207, GY-I5), and the state is not bound to the profile (GY-I4), both pre-existing |
| MFA account templates (1.37, opt-in) | Host templates receive the TOTP secret during enrolment and the recovery codes | Paths come from configuration only, never from the request; the controller keeps `no-store`, the frame refusal and the CSRF forms whatever the template; variables are the same as the bundled pages. The host owns what its template prints |
| Passkey rename (2.5.0) | Renaming another account's passkey, CSRF, oversized or control-character labels, an audit trail with the wrong old label | Per-passkey CSRF token id, recent sign-in, no impersonation; the passkey is looked up among the owner's only (another account's answers "unknown"); labels are trimmed, stripped of control / format characters, line / paragraph separators, private-use, unassigned and invisible filler code points (ZCH-L1) and capped at 100 characters (form `NotBlank` + `Length`, then `WebauthnManager::label()`); per-owner lock plus `UPDATE … WHERE label = :old`, a locking re-read in a transaction and at most 3 attempts (409, ZCH-M1); `WebauthnCredentialRenamedEvent` carries the public id and the labels only, never key material |
| Configuration | Wrong entity/field mapping | Validation in `Configuration`; documented `security.yaml` setup |

### Link lifetimes

| Link | Default lifetime | Setting |
| --- | --- | --- |
| Password reset link / code | 3600 s | `password_reset.token_ttl` |
| Magic login (sign-in page) | 600 s | `magic_login.lifetime` |
| Administrator-issued magic link | 3600 s | `magic_login.admin_link.lifetime` (firewall `login_link.lifetime` must be at least this) |
| QR challenge | 90 s | `qr_login.challenge_ttl` |
| Invitation link | 7 days | `invitations.ttl_days` (1–90; per invitation from `ttl_choices`) |

## Application responsibilities

- Configure `security.yaml` (firewall, provider, `access_control`); re-run `configure-security` after enabling social login or magic login
- **Require** `nowo-tech/login-throttle-bundle` and run `nowo:login-throttle:configure-security` so login forms are throttled in production
- **Personal data after a feature is turned off (1.37):** erasers stay registered while UserKit is installed and the entities are mapped. With `doctrine.register_mapping: auto`, turning off every entity-backed feature unmaps them: set it to `true`, or delete the rows yourself, or drop the tables. The export sections still need the feature on
- **Notifiers:** deliver links and codes only to `$context->identifier` (the stored identifier) or to a channel read from `$context->user`; never to a value taken from the request
- Keep `framework.csrf_protection` and `framework.form.csrf_protection` enabled (QR login and the magic-login confirm interstitial refuse to run without them)
- Social login: keep `create_user_if_missing: false` unless public sign-up is intended; keep `link_existing_account: reset_password` (or `deny`) unless the application verifies e-mail ownership at registration; run the 1.31 schema change (see UPGRADING) when several profiles use social login
- Deliver mails asynchronously (Symfony Messenger) so the request step does not reveal through its timing whether an account exists; do not show the `throttled` flag of `PasswordResetCheckEmail` in a way that differs from the normal answer
- Protect admin routes with appropriate roles; with invitations enabled add `access_control` for `^/admin/invitations` (the bundle checker is the second layer) and never set `invitations.security.allow_unauthenticated: true` outside a demo
- Invitations: implement `InvitationGrantInterface` to re-check what an inviter may still grant; call `InvitationManager::revokeOpenBy($inviterIdentifier)` when an inviter is demoted, disabled or deleted (acceptance re-checks roles against `invitations.roles`, not against the inviter); schedule `nowo:auth-kit:invitations:purge` (personal data); keep `show_link_when_undelivered` off unless the inviters may see links
- Provide a working Symfony `cache.app` pool (used by Auth Kit attempt limiter and Login Throttle when storage is `cache`)
- Set `nowo_auth_kit.absolute_url.base_uri` (e.g. `%env(DEFAULT_URI)%`) or `framework.trusted_hosts` in production so mailed links cannot be poisoned through the `Host` header
- Prefer password-reset `delivery: link` (or stronger OTP charset) in production
- Do not alias `LoggingPasswordResetNotifier` / `LoggingMagicLoginNotifier` in production (even redacted, they are sample/dev helpers)
- Run `composer audit` in the application
- Do not commit `.env` or secrets
- **Passkeys with a runtime relying party (2.6.0):** a host `WebAuthnRelyingPartyProviderInterface` reads the current value on every call (no memo across requests in worker mode); only administrators may change the stored RP id and origins; keep secrets out of the provider's exception messages; validate them with `WebAuthnRelyingPartyValidator` before saving and warn with `WebauthnManager::countCredentialsOutsideRpId()`; list only origins you control (every listed sub-domain can run ceremonies for the RP id); backfill `auth_kit_webauthn_credential.rp_id` (UPGRADING "To 2.6.0")
- **At rest:** OAuth `client_secret` (`SocialLoginCredential`) and linked account access / refresh tokens (`SocialLoginAccount`) are encrypted with `#[Encrypted]` (nowo-tech/doctrine-encrypt-bundle; configure its key). The provider `raw_profile`, e-mail and display name of a linked account are stored in cleartext

## Logging

Sample logging notifiers record **metadata only**: masked identifier, delivery mode, expiry. They **never** log reset/magic URLs, link tokens, or OTP codes (REQ-OBS-001). Prefer `Null*Notifier` (default) or your own mailer/SMS notifier in production.

## Bundle responsibilities

- Hash passwords on registration and password reset completion
- Use Symfony form CSRF defaults on login forms; logout CSRF when configured via CLI / demo; refuse to compile (`CsrfProtectionPass`) and refuse to act (`FormCsrf`) when QR approval, the magic-login confirm interstitial or the invitations would run without form CSRF
- Sign the new account in through `Security::login()` after registration (session migrated by the firewall strategy)
- Resolve anonymous identifiers by exact stored value (`UserIdentifierMatcher`) and hand notifiers the stored identifier and the account
- Clear a pending reset credential when the identifier or password changes outside the reset flow (`PasswordResetTokenInvalidationListener`)
- Compare reset OTP hashes with `hash_equals`; clear reset credentials after too many failed OTP attempts
- Rate-limit password-reset / magic-login / registration requests via `AuthKitAttemptLimiter` (`cache.app`; serialized per key with `symfony/lock` when `lock.factory` exists, best-effort otherwise)
- Social login: one-time OAuth `state` plus PKCE (`S256`) by default for built-in providers (`social_login.pkce`)
- Require verified IdP email before social auto-link/create (configurable)
- Validate custom OAuth endpoint URLs (HTTPS, no private/loopback hosts)
- Bound outbound OAuth2 token / userinfo calls with configurable deadlines (`http_client.timeout` 10 s, `http_client.max_duration` 20 s) so a slow or hostile identity provider cannot pin PHP threads (resource-exhaustion mitigation, REQ-RUNTIME-001)
- QR deny is a POST form (`QrLoginDenyType`) authorised by the per-challenge approve token in the action URL plus the authenticated phone session
- No automatic modification of `security.yaml` without explicit CLI command
- Optional slide-to-confirm is confirmation UX only; QR approve always uses Form CSRF (`QrLoginApproveType` / `qr_login_approve`)
- Optional device intelligence never authenticates by Device ID; `new_device_notify` is a notice only; QR `approve_require_trusted` requires explicit trust, not auto-trust on login
- Passkeys (2.6.0): the WebAuthn relying party (RP id, allowed origins) is validated on every ceremony, whoever provides it (`WebAuthnRelyingPartyProviderInterface`): registrable host RP id (no scheme, port or IP literal), https origins on the RP id or its sub-domains (`http://localhost` only with `kernel.debug` or `webauthn.allow_http_localhost`). An invalid value or a failing provider disables passkeys for that request (no options, no verification, logged at error level; the password still works): fail closed, never a ceremony against a half-valid relying party. A passkey, or a challenge, of another RP id than the current one is refused with its own reason (`rp_id_mismatch`). Origins follow the resolved RP id, never the request `Host`; an origin that cannot serve the RP id is ignored with a warning. A provider exception is logged as class, code and message digest only. The public-suffix check is left to the browser (no Public Suffix List in the bundle)
- AuthKit writes inside the application's transaction run in a savepoint; a lost savepoint (MySQL / MariaDB deadlock) rolls back the entry level or closes the connection and rethrows the original exception (REQ-RUNTIME-003, 2.6.0)
- Last sign-in method (2.13.0, `login.last_method`, off by default): a preference cookie with the method key only (no identifier, no user id), `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS and then named `__Host-<cookie_name>` (only that name trusted there, so a sibling sub-domain cannot plant it; behind a proxy configure `framework.trusted_proxies`), written and read only while the host consent hook allows it (no hook: never; a refusal expires it, and the host deletes it when consent is withdrawn) and only once the sign-in stands on the response; read back as untrusted input, accepted only in the exact key shape and only for a method this page offers now, escaped by Twig. It never redirects, never pre-fills the identifier and never says whether an account exists. *Use another method* is a CSRF-protected POST
- Optional OTP input is entry UX only; reset codes are still hashed and compared with `hash_equals`, and `max_code_attempts` still clears the credential

## Social login client secrets

`SocialLoginCredential::$clientSecret` carries `#[Encrypted]`: it is encrypted at rest **only when
nowo-tech/doctrine-encrypt-bundle is installed and configured** (with its key).

- **Enterprise credentials fail closed (2.8.0).** A credential with `enterprise_sso` true and a client secret is never
  inserted or updated unless DoctrineEncrypt's listener is registered on the entity manager being flushed and has an
  encryptor: `Doctrine\EnterpriseSecretNotEncryptedException` is thrown from `onFlush`, before the flush opens its
  transaction, so nothing is written (the message names the provider, never the secret). Only
  `doctrine.require_enterprise_secret_encryption: false` turns this off (tests and demos).
- **ORM writes only.** The guard sees the Doctrine unit of work: DBAL statements, DQL `UPDATE` and DoctrineEncrypt's
  own `doctrine:decrypt:database` (DBAL) can still store an enterprise secret in clear. Do not run
  `doctrine:decrypt:database` in production. Rows stored before 2.8.0 stay as they are until
  `doctrine:encrypt:database`; an ORM update of such a row without encryption is refused.
- **Consumer credentials** (`enterprise_sso` false) keep the 2.7.0 behaviour: without DoctrineEncrypt their secret is
  stored in clear text and AuthKit does not refuse to run. Configure DoctrineEncrypt for every production deployment.

AuthKit never logs a client secret, a token or a code (log contexts are scalar and
carry the provider key and a reason only); keep the secret write-only in your forms and out of exports.

## Enterprise OIDC (2.7.0)

- **Set `deny` on every credential whose IdP you do not control.** NULL inherits `social_login.link_existing_account` (default `reset_password`); an IdP run by a tenant can assert any verified e-mail, so with anything but `deny` it can take over any local account with that address (administrators included). With `deny` an existing local account is never linked by e-mail alone (the host runs its own linking
  challenge). Only an unknown stored policy is read as `deny`; NULL is not.
- **`login_hint`** is forwarded only as a plain dot-atom e-mail address (no quoted local part, IP literal or markup).
- **MFA exemption only from signed claims.** `mfa_first_factor: exempt_when_amr` reads `amr` from the validated ID token
  (signature, `iss`, `aud`, `exp` / `iat`, `nonce`); the userinfo answer is never read for it, an OAuth2 credential is
  never exempted by it, and an unknown stored policy is read as `required`.
- **`login_hint`** is validated (dot-atom e-mail accepted by `FILTER_VALIDATE_EMAIL`, at most 254 bytes, no white space
  or control characters) and dropped otherwise; it is advisory and never compared with the asserted e-mail.
- **Test sign-in** cannot be triggered by a URL: the marker is stored server-side with the OAuth state by
  `SocialLoginTestStart::start()`, which the host calls from an administrator-only action (POST with a CSRF token). The
  callback of a test state reaches the host's `SocialLoginTestHandlerInterface` only, never signs in, links or creates
  an account, refuses a sign-in answer, and burns the marker with the state. Without a registered handler no test
  starts, and a pending test state is burned and refused.
- **Unlisted credentials** are hidden, not protected: anyone who knows the provider key can start them (and so learn
  the IdP's authorize URL and client id). Use non-guessable provider keys when an organization's IdP or tenant is
  confidential. Authorization belongs in the host's callback handler (organization membership, verified domain).
- **RP-initiated logout (2.8.0)** is opt-in per credential and deny by default. The ID token kept for `id_token_hint`
  is sealed in the session (XChaCha20-Poly1305, key derived from `kernel.secret`, at most 8 KiB, never logged), bound
  to the user it signed in and removed at the first sign-out. The sign-out redirect goes only to the provider's
  `end_session_endpoint` from its discovery document, checked at discovery and again at sign-out by
  `EndSessionEndpointRule` (HTTPS; no credentials, fragment, control characters, white space or `"<>\^`{|}`; a host
  name with at least two labels, or a canonical public IP literal: no `127.1`, `0x7f.0.0.1`, `[::1]` or `intranet`); `post_logout_redirect_uri` comes from the host's allow-list only. Any doubt (another user,
  credential disabled / opted out / client id changed, endpoint unsafe, an error) keeps the plain local sign-out, which
  always completes first: the provider being down never keeps a user signed in to the application. The ID token
  travels in the browser's URL to the provider that issued it (GET, as RP-Initiated Logout allows); an expired token is
  still accepted there as a hint. The `end_session_endpoint` is as trusted as the issuer: whoever controls an issuer's
  discovery document (a tenant's IdP) chooses where its users land after signing out, as it already chooses where they
  sign in. Opt a credential in only when you trust its issuer that far: let only platform administrators, or
  organization administrators of IdPs you trust, set `rp_initiated_logout`. A user the host signs in after its own
  linking challenge (a later request) gets a local-only sign-out in 2.8.0 (no hint was kept), and so do sessions
  restored by remember-me, impersonated sessions and the other accounts of a multi-account `logout_scope: all`. Turn
  on `logout.enable_csrf` (a forged sign-out would also end the IdP session), and set `framework.trusted_hosts` when
  the allow-list holds relative paths. Keeping the hint never fails a completed sign-in (any error: no hint).
- **Who may set `exempt` / `exempt_when_amr`** is the host's decision (platform administrators rather than organization
  administrators, unless the organization's IdP is trusted to enforce MFA): an exemption trusts that IdP's own MFA.
- **`amr` has no age.** It describes how the IdP session authenticated, not when: under `exempt_when_amr` AuthKit's second
  step is skipped for as long as the IdP session lives (no `auth_time` / `max_age` check). Some IdPs leave `amr` out of
  their ID tokens (then the second step is always required).

## Password-reset poisoning (Host header)

Reset links, magic links, the QR approve URL and the OAuth `redirect_uri` are absolute URLs. Without configuration Symfony builds them from the request context, i.e. from the incoming `Host` header (and `X-Forwarded-*` from trusted proxies). If the edge forwards any `Host` to the app and `framework.trusted_hosts` is empty, an attacker can submit the reset form for a victim with `Host: evil.example`; the victim then receives a genuine token inside a link to `evil.example`, and one click leaks it.

Mitigations (use at least one, ideally both):

1. `nowo_auth_kit.absolute_url.base_uri: '%env(DEFAULT_URI)%'` (1.24+) — AuthKit builds every out-of-band link against that origin, whatever the request `Host` is. See [CONFIGURATION.md](CONFIGURATION.md#absolute-url-base-mailed--qr-links).
2. `framework.trusted_hosts: ['^app\\.example\\.com$']` — Symfony rejects requests for other hosts (protects every absolute URL the app builds, not only AuthKit's).

Custom notifiers that build their own URLs (e.g. asset URLs in email templates) should use the same base.

## Runtime settings and env-only controls

Since 2.11 (REQ-RUNTIME-004) a host may serve ten operational values from the database
(`runtime_settings.source: instance_settings`, or its own `AuthKitConfigProviderInterface`): the OAuth / OIDC
deadlines, the password-reset credential lifetime, the QR challenge lifetime and polling hint, the invitation validity,
purge age and sender, and the MFA issuer label and low recovery-code warning. See
[CONFIGURATION.md](CONFIGURATION.md#runtime-settings-runtime_settings) for the full table.

Everything else that can weaken sign-in stays **env-only**: it is read from the bundle configuration when the
container is built and never from the database, so an administrator who can edit settings cannot turn it off.

| Env-only group | Why |
|---|---|
| Rate limits and windows (registration, reset request and code, magic login, social start, QR create / approve, invitations, MFA, passkeys, several accounts, SAML), `max_code_attempts`, `mfa.max_attempts` | Brute-force and abuse controls |
| `password_reset.token_bytes`, `code_length`, `code_charset`, `delivery`, `token_in_session` | Credential strength and exposure |
| `magic_login.lifetime`, `max_uses`, `admin_link.lifetime`, `confirm_interstitial` | Written to the firewall `login_link` of `security.yaml`, which also bounds how long used links are remembered |
| `remember_me.*`, `mfa.*` timings and policies, `webauthn.*`, `saml.*`, `oidc.*`, `multi_account.*` | Session, second factor, assertion and token checks |
| `absolute_url.base_uri` | Origin of the reset / magic / QR / OAuth links: a database value could send tokens to another host |
| `mfa.hash_secret`, `multi_account.hash_secret`, `webauthn.hash_secret` (and `kernel.secret`) | Signing keys of the system itself |
| `*.mode`, `*.enabled`, mappings, entity managers, cache pools, routes | Compile-time wiring |
| `conflict_response.*` | Used when the database fails, so it cannot depend on it |

Rules the bundle enforces on any provider: every value is validated and clamped (`AuthKitConfig`); the purge age fails
closed; the Instance Settings provider reads only the runtime keys (an env-only key stored in the section is never
looked at), refuses out-of-range values and logs the key, never the value. The code-attempt window of a password reset
covers the stored credential's remaining lifetime and never gets shorter than the configured `token_ttl`, so lowering
the lifetime from the database cannot refill the `max_code_attempts` budget while a code issued with a longer lifetime
is still valid. A sender or MFA issuer must be valid UTF-8 without control, format (bidi override, zero-width), line-
or paragraph-separator characters (header and display spoofing). AuthKit owns no external-service credential served from the database (OAuth client secrets and SAML keys
live in their encrypted entities), and no outbound URL comes from the runtime settings.

## Content Security Policy (CSP)

Every inline `<script>` / `<style>` rendered by the bundle templates carries `nonce="…"` taken from the request attribute **`csp_nonce`** when it is present (nothing is emitted otherwise). Your CSP listener should set it before rendering, e.g. `$request->attributes->set('csp_nonce', $nonce)`, and send the same value in `script-src 'nonce-…'` / `style-src 'nonce-…'`. External scripts (`src=…`) and JSON islands need no nonce, and templates use no inline event handlers (`onclick`, `onsubmit`, …). `tests/Unit/Templates/InlineBlocksDeclareNonceTest.php` enforces this.

## 1.40.0 (markup only)

The recovery codes blocks (`nowo_auth_kit_mfa_codes_actions`, `nowo_auth_kit_mfa_continue_button`,
`nowo_auth_kit_mfa_codes_done`) change markup only. Nothing security-relevant changed: no controller, route, form,
CSRF, session, MFA state or response header was touched; the codes are still shown once with the same `no-store`
response; the Continue form and its CSRF field are still rendered by the bundle (the block holds only the button); a
host block sees the same variables the page already had. Default output is byte-identical to 1.39. Audit: Appendix IL, Pass (IL-I8: emptying the Continue-button block removes the submit button — functional only).

## AI security audit

| Field | Value |
| --- | --- |
| Date | **2026-11-01** — Appendix CD (invitations, PR #22): first pass on `b9888b0` **Pass (conditional) / Medium**; M1, L1, L2, L3 and I5 / I7 / I8 / I10 / I11 fixed, **re-verified on `eda0883` → Pass (good) / Low** for **1.32.0** (Info N1–N3 addressed afterwards). Previous: **2026-10-27** — first pass of `main` `78c5977` **Fail / High**; fix verification of PR #18 (`993d53d`) → **Pass (good)** for **1.31.0** |
| 1.37 additions | **2026-11-06**, Appendix GY (PR #39): `9f320e3` and `d561240` **Pass (good) / Low**; `5e661ac` Pass (conditional) / Medium (M1, an erasure reaching another user's social link); M1, L8 and the later items fixed and verified on `7f40257`: **Pass (good) / Low**. Open: L7 (Low), see the social callback handlers row |
| 1.37.1 | **2026-11-07**, Appendix GY (PR #40, `c124852`): **Pass (good) / Low**. Social and QR sign-in pick `form_login`, else `login_link`, on a firewall with several authenticators, and leave Symfony's error when neither is there. The MFA first factor stays `social` or `qr`; session strategy and remember-me do not depend on the choice, the token class does and nothing checks it. Open (Low, older): a failed attempt may already have replaced the local password (L9); a listener throwing during the default social sign-in leaves the session signed in (L10) |
| 1.39 | **2026-11-07**, Appendix HU (PR #42, `c93cac1`, with UserKit `2f9db59`): **Pass (good) / Low**, on MySQL 8.4, MariaDB 11.4, Postgres 17 and SQLite, with two real processes. `adopt()` after a rollback (GY-L7, HP-I2), revocation effects held until the outermost commit (HP-L2), the account just added kept on a first link (HU-L1). Open (Low): a revocation in the window with no row when no transaction holds it (HU-L4); a revoker straddling a rekey (HU-L5); HU-L1 when the event fires at terminate; the firewall's own authenticators have no guard |
| 1.38 | **2026-11-07**, Appendix HP (PR #41, `98d988a`): **Pass (good) / Low**, on MySQL 8.4, Postgres 17 and SQLite. GY-L9, GY-L10, HP-L1 and HP-L3 fixed. Open then, closed in 1.39 with UserKit 1.13: HP-L2, GY-L7. Still open (Low): the firewall's own authenticators have no guard |
| Method | Claude Code security review (static, full `src/` + Twig/JS + config defaults + `configure-security` + docs + demo), then diff review of PR #18 with bypass analysis (NFC vs NFKC / fullwidth, Turkish İ, ß, zero-width, trailing dot / PAD SPACE, IDN vs punycode, Kelvin sign, `findBy` candidate limit, multi-profile social / QR / magic link, pre-registration, OTP variants, locale redirect, CSRF disabled) |
| Grade | 1.31.0: **Pass (good)** — overall **Low**. 1.32.0 (invitations): **Pass (good) / Low** (Appendix CD, re-verified on `eda0883`; first pass on `b9888b0` was Pass (conditional) / Medium) |
| Fixed in 1.33.1 | Appendix CP re-verification (`9bd97cf`): **Low** N1 shown-once link (`show_link_when_undelivered`) handed to a `null` actor without the `return_link` authorizer; N2 expired open invitations counted toward the 500 `TOO_MANY_OPEN` scan (stale rows blocked new invitations of the e-mail); **Info** N3 `true` / `1.0` / `false` merge values collided with `1` / `0` and overwrote the stored key. Regression tests `InvitationCpReverifyRegressionTest` |
| Fixed in 1.32.0 (before release) | **Medium** M1 a manager could resend / re-invite an invitation carrying roles they do not hold and, with `show_link_when_undelivered`, obtain its link (`InvitationsAccessGuard::holdsAll()` on invite, merge, resend, revoke and the link); **Low** L1 empty runtime `base_uri` fell back to the request Host (nothing is sent); L2 case-variant duplicate account on case-sensitive databases; L3 acceptance re-check documented + `revokeOpenBy()`; Info: per-address send limit, no link with `registration_mode: disabled` |
| Fixed in 1.31.0 | **High** H1 look-alike identifier → reset / magic link for the victim mailed to an attacker-owned IDN address (`UserIdentifierMatcher`, stored identifier + `user` in notification contexts, ASCII e-mail on request forms); **High** H2 cross-profile social sign-in (links scoped to `user_class`, new unique index, `instanceof` check); **Medium** M1 social sign-up ignored `registration_mode`, M2 pre-account takeover (`link_existing_account: reset_password`), M3 reset-code lockout bypass (per-account key + `code_rate_limit`); **Low** L1 link replay window / signature without password, L2 firewall-bound login link handler + profile-bound QR cookie, L3 locale whitelist + same-origin redirect, L5 12-character minimum + optional `NotCompromisedPassword`, L6 `Security::login()` on registration + reset credential invalidation; CSRF fails closed (`CsrfProtectionPass`, `FormCsrf`) |
| Open residuals (1.32) | Invitation link in the session (last opened wins, third-party page can show the attacker's invitation); `lock_email: false` account oracle for the link holder; link in access / scanner logs and async mailer queues; user checker refusal after commit keeps the account; `InvitationAcceptor::accept()` clears the default entity manager on failure; `InvitationManager` trusts the roles of the actor object it is given — pass the signed-in user (N1); on case-sensitive databases with `registration_mode: always`, an open registration of a case variant racing an acceptance between the any-case check and the insert can still create two accounts (N3) |
| Open residuals | Request-step timing (deliver mails asynchronously); notifiers must use `identifier` / `user` only; `password_policy` read from the default profile; host-side credentials (TOTP, API tokens) survive the `reset_password` link; LoginThrottle buckets per typed username; run the 1.31 social schema change with several profiles; `raw_profile` JSON not encrypted |
| Advisories | H1 — affected `>= 1.1.0, < 1.31.0`; H2 — affected `>= 1.9.0, < 1.31.0`; patched `1.31.0` |

See also the monorepo record in [`BUNDLES_SECURITY_ANALYSIS.md`](https://github.com/nowo-tech/bundles/blob/master/BUNDLES_SECURITY_ANALYSIS.md) (AuthKitBundle entry).

## Release security checklist (12.4.1)

Last recorded run: **v1.21.0** (2026-09-24). Re-run it before the next tag (1.31 hardening and the 1.32 invitations add behaviour and an HTTP / admin surface: see the threat model above and UPGRADING).

Before each release, confirm:

| Item | Status |
| --- | --- |
| `docs/SECURITY.md` and `.github/SECURITY.md` up to date | ☑ |
| `.env` listed in `.gitignore`; no secrets in repo | ☑ |
| Flex recipe / default config contain no secrets | ☑ |
| User input validated (forms + Symfony validator on registration) | ☑ |
| Output escaped (Twig templates) | ☑ |
| `composer audit` run on bundle and demo | ☑ |
| Logs do not dump credentials | ☑ |
| Password hashing via Symfony hasher (no custom crypto) | ☑ |
| Registration gate prevents unwanted signups per config | ☑ |
| Require Login Throttle bundle + `configure-security` in INSTALLATION/recipe | ☑ |
| AI security audit Pass (good/conditional) recorded (REQ-SEC-004) | ☑ 1.31.0: Pass (good) 2026-10-27 (first pass Fail; H1/H2/M1–M3 fixed). 1.32.0: **Pass (good) / Low** 2026-11-01 (Appendix CD, re-verified on `eda0883`; M1/L1/L2/L3 fixed) |

## Reporting

See [.github/SECURITY.md](../.github/SECURITY.md) for private disclosure.
