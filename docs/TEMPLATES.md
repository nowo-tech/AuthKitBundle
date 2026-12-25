# Templates

The auth pages of the bundle follow the UiKit 2.x **page contract** (UiKit ^2.2, REQ-UI-003): each page extends the
UiKit **auth scaffold** (`@NowoUiKit/page/auth.html.twig`) through `security/_auth_page.html.twig`, renders on the
**guest layout** (`nowo_ui_kit.layouts.guest`), and the controller passes a UiKit view model (`page`, a
`Nowo\UiKitBundle\View\AuthPage`) built by `Nowo\AuthKitBundle\View\AuthPageFactory`. Panel, brand, heading, intro,
error, form frame, submit button, footer links and flashes come from UiKit and its theme (`nowo_ui_kit.theme`), so a
host themes them **once** for every bundle. References: UiKit `docs/PAGE_CONTRACT.md` (Auth), `docs/THEME_SLOTS.md`.

The embedded sign-in / registration widget (`auth_kit_dropdown()`, `embed/*.html.twig`) is a **widget** rendered inside
the host's own pages, not a page: it uses theme slots only (see [Widgets](#widgets)).

## Table of contents

- [Pages](#pages)
- [Context and data blocks](#context-and-data-blocks)
- [QR challenge page](#qr-challenge-page)
- [QR approve page](#qr-approve-page)
- [Widgets](#widgets)
- [Unique pages](#unique-pages)
- [Per-page overrides](#per-page-overrides)
- [Layout](#layout)
- [Form themes](#form-themes)
- [Assets and CSP](#assets-and-csp)
- [Theme exception (`theme.bundles.NowoAuthKitBundle`)](#theme-exception-themebundlesnowoauthkitbundle)
- [Allowed exceptions](#allowed-exceptions)

## Pages

| Page | Template (`web_ui.templates.<page>`) | Scaffold | View model | Data blocks filled |
| --- | --- | --- | --- | --- |
| Sign in (`login`) | `security/login.html.twig` | `page/auth` | `AuthPage` (title `login.heading`, security error of the last attempt as `error`, form = form_login form, submit `login.submit`, links: magic link, QR, forgot password, register — each only when enabled; 2.15.2: *Forgot your password?* stays in `page.links` but renders next to the password field, see [`nowo_auth_kit_forgot_password`](#context-and-data-blocks)) | `nowo_ui_auth_fields` (2.15.2, overridden by the login page: form errors, then the UiKit child loop with `nowo_auth_kit_forgot_password` right after the password field (the `_password` child, or the first child of a `password` or `toggle_password` type); without a password field, or with placement `footer`, the `_auth_page` default: form errors + UiKit loop), `nowo_ui_auth_footer` (social / SSO providers before the links: `nowo_auth_kit_providers`, one button `nowo_auth_kit_provider_link`; 2.15.2: the links through `nowo_auth_kit_footer_links`, without *Forgot your password?* only when the inline block printed it) |
| Register (`register`) | `security/register.html.twig` | `page/auth` | `AuthPage` (`register.*`, link back to sign in) | `nowo_ui_auth_fields`, `nowo_ui_auth_actions` (`_registration_submit.html.twig`: disabled until the SlideToConfirm consent in `gate` mode) |
| Reset request (`reset_request`) | `security/reset_request.html.twig` | `page/auth` | `AuthPage` (`reset.request.*`, intro = help; links: "I already have a code" when `password_reset.delivery` is `code` or `both`, back to sign in) | `nowo_ui_auth_fields` |
| New password (`reset_password`) | `security/reset_password.html.twig` | `page/auth` | `AuthPage` (`reset.password.*`) | `nowo_ui_auth_fields` — password **and confirmation** (and CSRF) render before the submit button |
| Reset with code (`reset_password_code`) | `security/reset_password_code.html.twig` | `page/auth` | `AuthPage` (`reset.code.*`, links: request a new code, sign in) | `nowo_ui_auth_fields` (identifier, code / OtpType, password + confirmation) |
| Magic link request (`magic_login_request`) | `security/magic_login_request.html.twig` | `page/auth` | `AuthPage` (`magic_login.request.*`) | `nowo_ui_auth_fields` |
| Magic link confirm (`magic_login_confirm`) | `security/magic_login_confirm.html.twig` | `page/auth` | `AuthPage` (`magic_login.confirm.*`, root `data-turbo="false"`) | `nowo_ui_auth_fields` (signed hidden fields + CSRF) |
| QR challenge (`qr_login_show`) | `security/qr_login_show.html.twig` | `page/auth` | `AuthPage` (`qr_login.show.*`; form = field-less GET form to the start route = no-JS retry) | `nowo_ui_auth_fields` (challenge), `nowo_ui_auth_actions` (Continue + Generate a new code) — see [QR challenge page](#qr-challenge-page) |
| QR approve (`qr_login_approve`) | `security/qr_login_approve.html.twig` | `page/auth` | `AuthPage` (`qr_login.approve.*`, intro = warning) | `nowo_ui_auth_fields` (details through the UiKit `detail_list` partial, token / CSRF / slide), `nowo_ui_auth_actions` (Approve), `nowo_ui_auth_footer` (Deny form) |
| Accept an invitation (`invitation_accept`, 1.32) | `security/invitation_accept.html.twig` (extends `register.html.twig`) | `page/auth` | `AuthPage` (`invitation.accept.*`, form = registration form with the invited e-mail, link back to sign in); extra variables `invitation_message`, 1.42: `invitation` (`InvitationSnapshot`, no token; print only what the invitee may see, never `|raw`) and `invitation_social_providers` (`invitations.social.accept_page`) | `nowo_ui_auth_fields` (inviter message, then the registration fields), `nowo_ui_auth_actions` (registration submit), 1.42: `nowo_auth_kit_invitation_providers` (in the footer) |
| Invitation notices (`invitation_invalid`, 1.32) | `security/invitation_invalid.html.twig` | `page/auth` | `AuthPage` without form (`invitation.page.<kind>_title` / `_body`; `invitation_kind` = `invalid`, `expired`, `rate_limited`, `signed_in`, `not_accepted`, 1.42: `unavailable`, `social_mismatch`, `social_failed`, `accepted`; root `data-nowo-auth-kit-invitation="<kind>"`) | none |
| MFA challenge (`mfa_challenge`, 1.34) | `mfa/challenge.html.twig` | `page/auth` | `AuthPage` (`mfa.challenge.*`, form = `MfaCodeFormType`: code, recovery code, trust device); extra variable `mfa_logout_route` | `nowo_ui_auth_fields` (code, `<details>` recovery code, trust device), `nowo_auth_kit_footer_before` (sign out) |
| MFA forced enrolment (`mfa_setup`, 1.34) | `mfa/setup.html.twig` | `page/auth` | `AuthPage` (`mfa.setup.*`, form = code); extra variables `mfa_enrolment` (`qr`, `secret`, `issuer`, `label`), `mfa_logout_route` | `nowo_ui_auth_fields` (`mfa/_enrolment.html.twig`, then the code) |
| Account chooser (`accounts_chooser`, 1.34) | `security/accounts_chooser.html.twig` | `page/auth` | `AuthPage` without form (`accounts.chooser.*`, link Continue); extra variable `accounts_switcher` | `nowo_auth_kit_footer_before` (`accounts/_switcher.html.twig`, variant `list`) |
| MFA recovery codes (`mfa_recovery_codes`, 1.34) | `mfa/recovery_codes.html.twig` | `page/auth` | `AuthPage` without form (`mfa.recovery.*`); extra variables `mfa_codes`, `mfa_continue_form` | `nowo_auth_kit_footer_before` (`mfa/_codes.html.twig` + Continue form); inside it (1.40) `nowo_auth_kit_mfa_codes_actions` (replaces the download paragraph; `mfa/_codes_actions_kinds.html.twig` draws it as a UiKit `export` kind) and `nowo_auth_kit_mfa_continue_button` (the submit button; the form and CSRF field stay the bundle's) |

Invitation administration pages (1.32, `invitations.admin.templates.*`, layout `invitations.admin.layout_template`
or `nowo_ui_kit.layouts.admin`): `invitations/index.html.twig` (`page/list`, `ListPage`; fills `nowo_ui_list_row`
with `invitations/_cells.html.twig`), `invitations/new.html.twig` (`page/form`, `FormPage`), `invitations/link.html.twig`
(`page/show`, `ShowPage`; `nowo_ui_show_after` = warning). E-mails: `email/invitation.html.twig` and
`email/invitation.txt.twig` (`invitations.mail.*_template`). See [INVITATIONS.md](INVITATIONS.md).

MFA account pages (1.37, `web_ui.templates.mfa_account`, `web_ui.templates.mfa_account_codes`; admin layout, no
`AuthPage`, same variables with a host template, responses stay `no-store`). `mfa/account_codes_grid.html.twig` is a
bundled opt-in layout for the second one (warning panel, numbered grid, actions row, block
`nowo_auth_kit_mfa_codes_before` for the host's navigation, `nowo_auth_kit_mfa_codes_actions`, and the variable
`nowo_auth_kit_mfa_codes_heading`, `h1` to `h3`; default `h1`, or `h2` with a `before` block). `mfa/account.html.twig` has the
block `nowo_auth_kit_mfa_account_before` (1.38).

Passkey account page (2.4.0, `web_ui.templates.webauthn_account`; admin layout, no `AuthPage`, responses
`no-store`): `webauthn/account.html.twig`, block `nowo_auth_kit_webauthn_account_before`. The passkey forms of the
login page (block `nowo_auth_kit_webauthn_login`), the challenge page (block `nowo_auth_kit_webauthn_mfa`) and the
account page share `webauthn/_ceremony.html.twig`. 2.14.0: Rename loaded on demand, the page
`web_ui.templates.webauthn_rename` (`webauthn/rename.html.twig`, block `nowo_auth_kit_webauthn_rename_before`) and the
dialog fragment `web_ui.templates.webauthn_rename_dialog` (`webauthn/_rename_dialog.html.twig`; context `form`,
`passkey`, `dialog`), see [WEBAUTHN.md](WEBAUTHN.md#rename-dialog-2140). See
[WEBAUTHN.md](WEBAUTHN.md#templates-and-the-script).

MFA pages on the admin layout (1.34, `nowo_ui_kit.layouts.admin`; override with the Twig path): `mfa/account.html.twig`
(enrolment, disable, new codes, trusted devices; `mfa/_code_form.html.twig`), `mfa/account_codes.html.twig`,
`mfa/admin_reset.html.twig` (`account_codes` has the blocks `nowo_auth_kit_mfa_codes_actions` and `nowo_auth_kit_mfa_codes_done`, 1.40); account card partial `mfa/_account.html.twig`. See [MFA.md](MFA.md). Account switcher
partial for the user menu: `accounts/_switcher.html.twig` (variants `menu` / `list`; [MULTI-ACCOUNT.md](MULTI-ACCOUNT.md));
the sign-in page lists the browser's accounts (`accounts_switcher`) above the providers.

Root attributes for tests: `data-testid="auth-kit-<page>"` and `data-nowo-auth-kit-page="<page>"` on the scaffold
root (`[data-nowo-ui-page="auth"]`); the form is `[data-nowo-ui-region="form"]`.

`security/_auth_page.html.twig` is the shared base (extends `@NowoUiKit/page/auth.html.twig`); it is not a page.

## Context and data blocks

Every page receives:

| Variable | Content |
| --- | --- |
| `page` | `View\AuthPage`: `title`, `intro`, `brand` (`web_ui.brand`), `error`, `form`, `submitLabel`, `links` (`View\Link`), `bundle` = `NowoAuthKitBundle`, `layout` = `web_ui.layout_template`, `attributes` |
| `document_title` | `Label` of `<page>.title` (the `<title>`; the panel heading is `page.title`) |
| `form_themes` | `web_ui.form_themes`, applied to `page.form` with `form_theme` before the scaffold renders it |
| `auth_kit_page` | the page key (`login`, `register`, …) |
| 1.x variables | `layout_template` (the override; without it, the name of the 1.x bridge `@NowoAuthKitBundle/layout.html.twig`, removed in 2.0, so a 1.x page that extends it fails at render), `login_form` / `registration_form` / `reset_*_form` / `magic_login_*_form` / `approve_form`, routes (`login_route`, `register_route`, …), flags (`registration_allowed`, `password_reset_enabled`, …) — kept for host templates written against 1.x |

Login also gets `social_links` / `sso_links` (`list<View\ProviderLink>`, 1.48: `provider`, `label`, `href`, `mark`;
`mark` is a `View\ProviderMark` with `path`, `package`, `onWhite`, `onWhiteAuto` and, 2.13.0, `darkPath`, rendered by
`security/_provider_mark.html.twig`), 2.13.0 `login_alternatives` (`inline` | `collapsed`), `alternative_links`
(`list<View\Link>`, the magic link / QR links when collapsed, else empty: they stay in `page.links`),
`alternatives_open` (bool) and `last_method` (null or `{key, kind, link, forget_form}`), QR show `status_url`, `complete_url`, `start_url`,
`expires_at`, `expires_in`, `poll_interval_ms`, `public_code`, `qr_data_uri`, `qr_payload`,
`qr_stimulus_controller`, QR approve `approve_details` (`list<View\DetailItem>`), `deny_url` and the variables of [QR approve page](#qr-approve-page).

Blocks of `_auth_page.html.twig` (besides the UiKit data blocks):

| Block | Where | Default |
| --- | --- | --- |
| `nowo_ui_auth_fields` | inside the form | `form_errors(form)` (CSRF / root errors), then the UiKit child loop (every remaining field before the actions) |
| `nowo_auth_kit_footer_before` | footer, before `page.links` | empty (login: providers; QR approve: Deny form) |
| `auth_footer_extra` | footer, after `page.links` | empty (1.x block, kept) |
| `nowo_auth_kit_providers` | login footer | social + SSO provider buttons (`btn_secondary` slot) |
| `nowo_auth_kit_last_method` (2.13.0) | login, after the form (`nowo_ui_auth_after_form`) | the remembered method (`last_method`: `key`, `kind`, `link`, `forget_form`) as a `btn_secondary` button (as wide as the submit, never the main action) with the *Last used* hint (`aria-describedby`; 2.15.2: UiKit section-label style, `nowo-auth-kit-section-label`), and the *Not you? Use another method* POST form (`btn_link`; 2.15.2: a quiet text link right under the button); empty when `last_method` is null |
| `nowo_auth_kit_forgot_password` (2.15.2) | login, inside the form, right after the password field (before *Remember me*) | the *Forgot your password?* link of `page.links` (`<p class="nowo-auth-kit-forgot-password">`). It records in the per-render marker `nowo_auth_kit_rendered` that it printed the link (once at most), and only then does `nowo_auth_kit_footer_links` leave the link out. Empty without the link or with `nowo_auth_kit_forgot_password_placement` = `footer` |
| `nowo_auth_kit_footer_links` (2.15.2) | login footer, between `nowo_auth_kit_footer_before` and `auth_footer_extra` | `page.links` as the UiKit `auth_links` list, without *Forgot your password?* when `nowo_auth_kit_forgot_password` printed it. A host footer override calls `{{ block('nowo_auth_kit_footer_links') }}` instead of looping `page.links` |

Variable `nowo_auth_kit_forgot_password_placement` (2.15.2, login): `inline` (default) or `footer`. Set it in a template
that extends the login page (`{% set nowo_auth_kit_forgot_password_placement = 'footer' %}` before `{% extends %}` or
at its top level) or pass it to `render()`, to keep the link in the footer list only. Provider buttons (2.15.2) also
carry `title` = their visible label, so a truncated label shows in full on hover; the accessible name stays the text.
| `nowo_auth_kit_alternatives` (2.13.0) | login, after the form, with `login_alternatives` = `collapsed` | one `<details class="nowo-auth-kit-alternatives">` (`open` when `alternatives_open`): passkey, `nowo_auth_kit_providers`, `alternative_links` (magic link, QR) |
| `nowo_auth_kit_webauthn_login` (2.4.0) | login, after the form (inline) or inside the disclosure (collapsed) | the passkey ceremony button |
| `nowo_auth_kit_provider_link` (1.48) | inside `nowo_auth_kit_providers`, once per provider | one provider button: the brand mark (`<img>`, decorative) and the label. `_link` (`View\ProviderLink`: `provider`, `label`, `href`, `mark`) is in scope, so a host decorates a single provider without copying the providers loop; `{{ parent() }}` keeps the compliant default markup |

Sign-in button anatomy (2.15.2): every social / SSO / passkey / e-mail-link / last-method button carries the class
`nowo-auth-kit-providers__button` and holds, in this order, one leading icon (`.nowo-auth-kit-providers__mark`: the
brand mark of `_provider_mark.html.twig`, or the generic decorative icon of `_provider_icon.html.twig` — `passkey`,
`email`, `sso` for an SSO provider without a mark) and the label (`<span class="nowo-auth-kit-providers__label">`). The
stylesheet lays it out as a three-column grid: a fixed 1.5rem icon slot, the label centred on the whole button on one
line (ellipsis as the last resort), and an empty trailing slot of the same width; 44px tall. A host template that
keeps those two classes gets the same layout. The passkey partial `webauthn/_ceremony.html.twig` takes an optional
`icon` variable for it (the login page passes `passkey`).

1.x blocks that no longer exist on the default pages: `auth_panel_heading` (use `page.title` or override the UiKit
auth scaffold), `auth_brand` (`web_ui.brand` / `AuthPage::brand`), `title` (`nowo_ui_document_title`), `auth_panel`
(rendered only by 1.x layouts, see [Layout](#layout)).

## QR challenge page

The challenge root `[data-nowo-auth-kit-qr]` carries everything a script needs, so hosts no longer fork the page for
Stimulus:

| Attribute / part | Content |
| --- | --- |
| `data-nowo-auth-kit-qr-state` | `pending` → `approved` / `denied` / `expired` / `error` (CSS hooks) |
| `data-status-url`, `data-complete-url`, `data-start-url`, `data-poll-interval`, `data-expires-at` | URLs and timing (1.x names kept) |
| `data-label-<state>` | translated status texts (`qr_login.show.state.*`) |
| `[data-nowo-auth-kit-qr-region="image|link|code|status|countdown|continue|retry"]` | the parts (countdown server-rendered as `m:ss`; `link` = the approve link next to the QR image — without an image the link is the `image` region) |
| `web_ui.qr_login.stimulus_controller: <id>` | adds `data-controller="<id>"` and `data-<id>-{status-url,complete-url,start-url,poll-interval,expires-at}-value` on the **auth panel** (`section[data-testid="auth-kit-qr_login_show"]`, the common ancestor of the challenge and of the Continue / retry actions) and `data-<id>-target="<region>"` on every part, and drops the bundled script |

Without a Stimulus controller the bundled `js/nowo-auth-kit-qr-login.js` (asset package `nowo_auth_kit`, CSP nonce,
no inline code) polls the status URL, updates the status text and the countdown, navigates to the complete URL on
approval and dispatches a bubbling `nowo-auth-kit:qr-state` event (`detail: {state, status}`). Without JavaScript the
page still works: **Continue** (complete URL) after approving on the phone, **Generate a new code** (GET form).

Blocks: `nowo_auth_kit_qr_attributes` (extra root attributes), `nowo_auth_kit_qr_code`, `nowo_auth_kit_qr_status`,
`nowo_auth_kit_qr_countdown`, `nowo_auth_kit_qr_continue`, `nowo_auth_kit_qr_retry`.

## QR approve page

Variables added in 2.15.0. `approve_details` already holds the code, the time, the account and the place as its lines, so a template
that prints it needs no change.

| Variable | Contents |
| --- | --- |
| `public_code` | the code the computer shows (`K7M-P4X`), to compare by eye; ask `qr_login.approve.compare` next to it |
| `requested_at` / `requested_seconds_ago` | when the computer asked (`DateTimeImmutable`), and the seconds since then |
| `desktop_place` | approximate place of the computer, or `null` |
| `sms_step_up_condition` | `always`, `untrusted_device` or `never`; `null` when the profile approves without SMS codes |
| `sms_step_up_required` | whether this approval asks for a code |

## Widgets

`auth_kit_dropdown()` renders `embed/dropdown.html.twig` (+ `_login_panel`, `_register_panel`, `_authenticated`):
a native `<details>` disclosure (no framework JavaScript) whose toggle is the `btn_secondary` slot; with both panels,
the tab bar uses the `tabs` / `tab` / `tab_active` slots and the UiKit tabs runtime (`data-nowo-ui-tabs`, loaded by
the UiKit `scripts` partial). Errors use `flash_error`, forms `form`, submits `btn_primary`, links `muted`; layout in
`nowo-auth-kit.css` (`nowo-auth-kit-embed*`). Form themes: the widget's `form_theme` option, else
`nowo_auth_kit_form_themes`. Embed templates stay configurable through `embed.template`, `embed.login_panel`,
`embed.register_panel`, `embed.authenticated`.

## Unique pages

- (none) — every auth page extends the UiKit auth scaffold.

## Per-page overrides

`nowo_auth_kit.profiles.<profile>.web_ui.templates.<page>` with `<page>` = `login`, `register`, `reset_request`,
`reset_password`, `reset_password_code`, `magic_login_request`, `magic_login_confirm`, `qr_login_show`,
`qr_login_approve`, `mfa_account`, `mfa_account_codes` and the other pages in the table above: a host template that extends the shipped one and overrides a data block, e.g. a Stimulus
controller on the QR challenge:

```twig
{# templates/auth/qr_login_show.html.twig #}
{% extends '@!NowoAuthKit/security/qr_login_show.html.twig' %}
{% block nowo_auth_kit_qr_attributes %} data-action="nowo-auth-kit:qr-state->analytics#track"{% endblock %}
```

```yaml
nowo_auth_kit:
    profiles:
        default:
            web_ui:
                templates:
                    qr_login_show: 'auth/qr_login_show.html.twig'
```

Prefer theming UiKit (`nowo_ui_kit.theme`, or `templates/bundles/NowoUiKitBundle/page/auth.html.twig` for every auth
page of every bundle) over per-page overrides.

## Layout

`web_ui.layout_template` (per profile, default `null`) is the layout override; null uses `nowo_ui_kit.layouts.guest`
(default `@NowoUiKit/layout/guest.html.twig`). A host layout renders the UiKit canonical blocks
(`nowo_ui_document_title`, `nowo_ui_head`, `nowo_ui_styles`, `nowo_ui_page_header`, `nowo_ui_flashes`,
`nowo_ui_content`, `nowo_ui_modals`, `nowo_ui_scripts`); the demo's `templates/layouts/guest.html.twig` is a one-file
bridge over its `base.html.twig`.

The bundle ships no layout loading a CSS framework. The 1.x bridge `@NowoAuthKitBundle/layout.html.twig` (deprecated
since 1.27) was **removed in 2.0**, with its blocks `auth_panel_heading`, `auth_brand` and `title`: extend
`nowo_ui_kit.layouts.guest` or set `web_ui.layout_template`. A 1.x host layout set as
`web_ui.layout_template` (rendering `auth_panel` instead of the UiKit blocks) still shows the panel: every page defines
`auth_panel` as `{{ block('nowo_ui_content') }}`.

## Form themes

`web_ui.form_themes` (per profile; default: `@NowoUiKit/form/nowo_ui_layout.html.twig`, plus
`@NowoAuthKitBundle/form/password_toggle_widget.html.twig` when NowoPasswordToggleBundle is registered) are applied
to `page.form`. The UiKit form theme paints text inputs with the `input` slot and checkboxes (remember me, terms) as
`<label class="check">` with the `check` / `check_input` slots; the AuthKit PasswordToggle theme adds the `input` slot
to the toggle widget. The seeded FormKit profile `auth_kit` carries no framework classes. Validation messages are
translated in the bundle's `NowoAuthKitBundle` catalogues (7 locales).

## Assets and CSP

`_auth_page.html.twig` stacks `nowo-auth-kit.css` (UiKit tokens; layout of the bundle's own markup), the
PasswordToggle stylesheet (bundle registered) and SlideToConfirm CSS on `nowo_ui_styles`; SlideToConfirm,
Device Intelligence, OTP input and (2.4.0) passkey scripts on `nowo_ui_scripts` — every `<script>` (external and
inline) carries the request `csp_nonce`. Only local asset packages, never a CDN.

## Theme exception (`theme.bundles.NowoAuthKitBundle`)

Per-bundle classes / attributes go in `nowo_ui_kit.theme.bundles.NowoAuthKitBundle` (and `.pages.auth`). 2.0 removed
`css.button_class` / `css.secondary_button_class` and their bridge: set `classes.btn_primary` / `classes.btn_secondary`
there yourself.

## Allowed exceptions

- (none) — `Tests\Integration\Contract\PageContractTest` runs with an empty `allowedClasses()` for the `none`,
  `bootstrap5` and `tailwind` frameworks.
- Translation probe (2.13.0 fixtures): `ignoredMissingTranslations()` skips `NowoAuthKitBundle:webauthn.login.state.*`.
  Those keys are the passkey button's status messages, written into `data-*` attributes of the ceremony for the
  script; they are translated (every locale has them), but the contract's raw-key probe also matches the key prefix it
  builds from them, so the passkey fixtures of the login page need the exclusion. No other key is ignored.
