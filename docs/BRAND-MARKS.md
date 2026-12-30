# Provider brand marks

The social / SSO buttons of the login page carry the **official brand mark** of the provider (1.48). Google, Microsoft
and GitHub all require their own mark on a sign-in button, with rules about its colour, its proportions and the space
around it, and a Google OAuth verification review can be failed over a text-only button. Since 2.13.0 the OpenID
Connect presets `gitlab`, `linkedin` and `slack` carry their official mark too, and every built-in mark renders without
a white tile in both themes (a dark variant where the owner publishes one).

## Table of contents

- [What the bundle renders](#what-the-bundle-renders)
- [Marks shipped by the bundle](#marks-shipped-by-the-bundle)
  - [Light and dark theme (2.13.0)](#light-and-dark-theme-2130)
  - [Why Google's current asset pack is not the file shipped](#why-googles-current-asset-pack-is-not-the-file-shipped)
- [Trademark position of each mark](#trademark-position-of-each-mark)
- [Apple (and any other provider)](#apple-and-any-other-provider)
- [Replacing or removing a mark](#replacing-or-removing-a-mark)
- [How the markup respects the guidelines](#how-the-markup-respects-the-guidelines)

## What the bundle renders

A host configures nothing. With an enabled `google` credential the default login template renders:

```html
<a class="btn-secondary nowo-auth-kit-providers__button" href="/login/social/google" data-nowo-auth-kit-provider="google">
    <img class="nowo-auth-kit-providers__mark nowo-auth-kit-providers__mark--on-white"
         src="/bundles/nowoauthkit/img/social/google.svg" width="18" height="18" alt="" aria-hidden="true">
    <span class="nowo-auth-kit-providers__label">Continue with Google</span>
</a>
```

The marks are shipped as ordinary bundle assets, so `php bin/console assets:install` (Flex runs it on `composer
install`) is all that is needed — the same step the bundle's CSS already requires. The bundle registers its own asset
package (`nowo_auth_kit` → `/bundles/nowoauthkit`), so no `framework.assets` entry is needed either.

## Marks shipped by the bundle

| Provider | File | Source fetched from | Form |
|----------|------|---------------------|------|
| `google` | `src/Resources/public/img/social/google.svg` | `https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg` (Google-hosted, `logo_googleg_48dp`, carries Google's copyright notice) | the standard four-colour Google "G", unmodified |
| `microsoft` | `src/Resources/public/img/social/microsoft.svg` | `https://learn.microsoft.com/en-us/entra/identity-platform/media/howto-add-branding-in-apps/ms-symbollockup_mssymbol_19.svg` (the asset Microsoft's own "Add branding" page offers for apps) | the four-square Microsoft symbol in its fixed colours, unmodified |
| `github` | `src/Resources/public/img/social/github.svg` | `https://raw.githubusercontent.com/primer/octicons/main/icons/mark-github-16.svg` | GitHub's Invertocat mark in black, unmodified |
| `github` (dark theme, 2.13.0) | `src/Resources/public/img/social/github-white.svg` | `GitHub Logos/SVG/GitHub_Invertocat_White.svg` inside `https://brand.github.com/GitHub_Logos.zip` (GitHub's brand toolkit) | the Invertocat in white, unmodified |
| `gitlab` (2.13.0) | `src/Resources/public/img/social/gitlab.svg` | `https://gitlab.com/gitlab-org/gitlab-svgs/-/raw/main/illustrations/gitlab_logo.svg` (GitLab's own `gitlab-svgs` package, MIT, GitLab Inc.) | the full-colour tanuki, tightly cropped, unmodified; the same artwork as the press kit's `gitlab-logo-500-rgb.svg`, which carries a wide clear-space margin that would shrink the mark inside an 18 px box |
| `linkedin` (2.13.0) | `src/Resources/public/img/social/linkedin.png` | `LI-In-Bug.png` inside `https://content.linkedin.com/content/dam/me/business/en-us/amp/xbu/linkedin-revised-brand-guidelines/logos/in-logo.zip` (LinkedIn's brand guidelines download) | the blue "in" bug, unmodified |
| `linkedin` (dark theme, 2.13.0) | `src/Resources/public/img/social/linkedin-white.png` | `InBug-White.png` inside the same `in-logo.zip` | the reversed (white) "in" bug, unmodified |
| `slack` (2.13.0) | `src/Resources/public/img/social/slack.png` | `https://a.slack-edge.com/80588/marketing/img/icons/icon_slack_hash_colored.png` (Slack-hosted, 400×400) | the four-colour Slack hash, unmodified; it reads on light and dark backgrounds alike |

Every file is byte-for-byte what the source serves. They are **not** re-drawn, re-coloured or re-exported. SHA-256 of
the shipped files (a pipeline that rewrites assets should keep them identical):

| File | SHA-256 |
|------|---------|
| `github-white.svg` | `ccd84c89b1056345608fc3489357f8acc7397e49a3cdc2d418b6c8016911d47b` |
| `gitlab.svg` | `f4c5c477c2f974565b4afd3036c0651a364d1d5f99bd065119e846d7d0701722` |
| `linkedin.png` | `3c0149f26168b5fe0f43e68664abe40341a6443b3cd435d18a73e12f64f8b600` |
| `linkedin-white.png` | `ed22a5ab46c171e3449708ff34923de7298da00ac204c7f85444db05bf888791` |
| `slack.png` | `cfd9f050bf26ea547af438722c5a93be002c721f0f32a3c996595eab7af1b36d` |

### Light and dark theme (2.13.0)

| Provider | Light theme | Dark theme | White backdrop (`on_white`) |
|----------|-------------|------------|-----------------------------|
| `google` | four-colour "G" | four-colour "G" | `auto`: light theme only |
| `microsoft` | four-square symbol | four-square symbol | `auto`: light theme only (2.13.0; `true` before) |
| `github` | black Invertocat | white Invertocat (`github-white.svg`) | none (2.13.0; `true` before) |
| `gitlab` | full-colour tanuki | full-colour tanuki | none |
| `linkedin` | blue "in" bug | white "in" bug (`linkedin-white.png`), drawn at 0.875rem (2.15.2) | none |
| `slack` | four-colour hash | four-colour hash | none |

Where a dark variant exists the page carries both `<img>`, and the stylesheet shows one per theme; nothing is
recoloured by CSS.

Dark theme, checked against each owner's guideline (2.15.2): Google draws its full-colour "G" straight on a dark button;
Microsoft keeps its four squares in their fixed colours on a dark button; GitHub and LinkedIn use the reversed (white)
mark they publish for dark backgrounds, never a recoloured one; GitLab's full-colour tanuki and Slack's four-colour hash
are drawn for light and dark backgrounds alike. The reversed LinkedIn bug is a filled square with a small knock-out
while the reversed Invertocat is a circle with a large one, so at the same box the LinkedIn mark reads as a heavy white
tile; the stylesheet draws it at 0.875rem (the 1.5rem icon slot and the label position do not move) so the two
monochrome marks carry the same visual weight. The artwork itself is unchanged. `on_white: true` still forces the white tile in both themes (and then the light file is used in
both, since the mark sits on white).

`google.svg` carries Google's own copyright comment. `assets:install` copies the file byte for byte, so the default
deployment keeps it; if your build pipeline runs an SVG optimiser (SVGO and friends) over `public/bundles/`, exclude
`img/social/` or configure it to keep comments, so the notice is not stripped out of the shipped asset.

### Why Google's current asset pack is not the file shipped

Google's [branding guidelines](https://developers.google.com/identity/branding-guidelines) link a pre-approved asset
pack (`signin-assets.zip`). In its current form that pack contains **whole buttons only** (no standalone "G"), and the
"G" in them is the gradient refresh, drawn as a Figma export: an SVG `mask` plus a `foreignObject` holding a `<div>`
with a CSS `conic-gradient`. That construction cannot be used here:

- referenced from `<img>` (what keeps a mark un-recolourable) browsers do not render `foreignObject`, and the paths
  under it inherit `fill="none"` — the "G" comes out **blank**;
- inlined in the page it depends on inline `style` attributes, which a host with a strict `style-src` CSP (no
  `unsafe-inline`) drops — again a blank "G".

So the bundle ships Google's standard four-colour "G", which is plain `<path fill="#…">` artwork: it renders in `<img>`,
it renders under any CSP, and it cannot be re-coloured by host CSS. If a reviewer asks for the gradient mark, a host can
point `social_login.provider_marks.google` at its own copy of whichever file it prefers (see below).

## Trademark position of each mark

**This is a trademark question, not a copyright licence, and it is not legal advice.** What the sources say, read on
2026-11-13:

- **Google** — the branding guidelines require the mark on the button ("The button must always include the standard
  color for the Google 'G'", "you can't change the size or color of the Google 'G' logo", "Don't use monochrome
  versions"), publish pre-approved assets "for all platforms", and permit localised button text. They grant no explicit
  redistribution licence: "Use of Google brands in ways not expressly covered by this document is not allowed without
  prior written consent from Google." The bundle's position: shipping the unmodified mark so that each installation
  renders a compliant **Sign in with Google** button is the use the document expressly covers, performed by the
  application the document addresses. No attribution text is required by the guidelines; Google's copyright notice is
  kept inside the SVG.
- **Microsoft** — the identity-platform branding page provides the official images and says to use them in your app
  ("To download the official images for use in your app …", "DON'T alter the Microsoft logo"). Microsoft's general
  trademark guidelines are stricter ("our logos … can never be used without an express license"). The bundle's
  position: the identity-platform page is the permission for this specific use. Microsoft asks for a trademark footnote
  where its marks are used: *Microsoft is a trademark of the Microsoft group of companies.*
- **GitHub** — GitHub's brand guidelines list "Show integration: Use a permitted GitHub logo to inform others that your
  project integrates with GitHub" as a permitted use, forbid modification ("Do not modify the permitted GitHub logos,
  including changing the color, dimensions, or combining with other words or design elements"), restrict the colour to
  white, black (and in few cases grey or green), and otherwise require written permission. The `octicons` repository is
  MIT for code and points logo use back at those guidelines. The bundle's position: a **Continue with GitHub** button is
  that permitted "show integration" use, with the mark in black and unmodified. GitHub asks for a notice: *GITHUB®, the
  GITHUB® logo design and the INVERTOCAT logo design are trademarks of GitHub, Inc.*

- **GitLab** (2.13.0) — the [trademark guidelines](https://handbook.gitlab.com/handbook/marketing/brand-experience/trademark-guidelines/)
  allow the marks to refer to GitLab's products as long as the use is accurate, does not suggest sponsorship and the
  logo is not altered. The file comes from GitLab's own `gitlab-svgs` package (MIT, © GitLab Inc.); the MIT licence
  covers the file, the trademark rules cover the use. The bundle's position: a **Continue with GitLab** button that
  starts a GitLab sign-in is an accurate reference, with the full-colour tanuki unmodified.
- **LinkedIn** (2.13.0) — the logo download states: "By downloading our logos, you agree to comply with the terms of the
  LinkedIn Brand and User Agreements." The brand guidelines publish the "in" bug for integrations, in its blue and a
  reversed white form for dark backgrounds, and forbid altering it. The bundle's position: a **Continue with LinkedIn**
  button uses the bug as published, the blue one in the light theme and the reversed one in the dark theme.
- **Slack** (2.13.0) — Slack's Sign in with Slack documentation says the Slack logo must always appear on the button,
  and its [media kit](https://slack.com/media-kit) points to the official asset library. The bundle's position: the
  unmodified four-colour hash on a **Continue with Slack** button is the use the documentation asks for.

None of these marks is covered by the bundle's MIT licence: each stays the property of its owner and is included
only to render that provider's own sign-in button. A host that would rather not redistribute one of them can remove it
in one line (below), and the button then renders as text only.

## Apple (and any other provider)

**No Apple mark is shipped.** Apple's guidelines for third parties are explicit: "You may not use the Apple Logo or any
other Apple-owned graphic symbol, logo, or icon on or in connection with web sites, products, packaging, manuals,
promotional/advertising materials, or for any other purpose except pursuant to an express written trademark license from
Apple". The bundle has no such licence, so it ships no Apple artwork, although `apple` is a built-in OpenID Connect preset
since 2.3.0 ([OIDC-PROVIDERS.md](OIDC-PROVIDERS.md#sign-in-with-apple)). A host that configures an `apple` provider obtains the asset under its own Apple Developer agreement and
points `provider_marks.apple` at it; until then that button renders as text only.

The same holds for every other provider without a built-in mark (a generic OpenID Connect issuer, a custom OAuth2
provider): no entry, no mark. Since 2.13.0 the presets `gitlab`, `linkedin` and `slack` ship their marks (above). Any
other owner's brand guidelines and artwork are downloaded by the host under those terms and wired with
`provider_marks.<provider>` (plus `path_dark` when the owner publishes a dark variant).

## Replacing or removing a mark

```yaml
nowo_auth_kit:
    profiles:
        default:
            social_login:
                provider_marks:
                    github: false                     # no mark: text-only button
                    apple: 'images/apple-black.svg'   # host asset, host default package
                    google:                           # full form
                        path: 'images/google-g.svg'
                        package: ~                    # ~ = the host's default asset package
                        on_white: auto                # 2.4.0: true | false | auto (backdrop in the light theme only)
                    apple:
                        path: 'images/apple-black.svg'
                        path_dark: 'images/apple-white.svg'   # 2.13.0: shown in the dark theme instead
                        on_white: false
```

- Keys are provider keys, matched case-insensitively.
- `false` (or an empty `path`) removes the mark, including a built-in one.
- A bare string is the asset path.
- `on_white` is not required when replacing a built-in mark: it keeps that provider's default (`auto` for `google` and,
  since 2.13.0, `microsoft`; `false` for the others), so swapping only the file keeps a compliant Google button.
- `path_dark` (2.13.0, default `~`): a second asset of the same package for the dark theme. Replacing a built-in mark
  never keeps the built-in dark file (it would not match the new artwork): give `path_dark` again if the new mark has
  one. An empty string is refused; `~` means no dark variant.
- To get the 2.12 look back (GitHub and Microsoft on a white tile in both themes): `github: { path:
  'img/social/github.svg', package: nowo_auth_kit, on_white: true }`, and the same with `microsoft.svg` for
  `microsoft`.
- `on_white: auto` (2.4.0): the white backdrop in the light theme, none in the dark theme, where the full-colour mark
  sits directly on the dark button. This is how Google's own dark button draws it (the full-colour "G" straight on
  `#131314`, stroke `#8E918F`, no white container: `branding_guideline_sample_dk_sq_sl.svg`). CSS only: dark is
  `data-theme="dark"` on `<html>`, or `prefers-color-scheme: dark` when the page has no explicit `data-theme="light"`
  (the UiKit theme mechanism). The mark itself is never recoloured. `true` / `false` keep their 1.48 meaning.

## How the markup respects the guidelines

- **Not re-coloured, not distorted** — the mark is an `<img>`, so no host CSS rule (`fill`, `color`, `filter`) can reach
  inside it. It sits in a fixed square box with `object-fit: contain`, so it keeps its aspect ratio whatever the box.
- **Clear space** — `gap` between mark and label, plus the padding of the white backdrop around the mark.
- **On white** — `--on-white` gives the mark a white, slightly rounded backdrop, so Google's "G" is on white however
  the host themes the button. With `--on-white-auto` (2.4.0, `on_white: auto`) the backdrop goes transparent in the
  dark theme; the padding (clear space) stays.
- **Per theme** (2.13.0) — a mark with a dark variant renders two `<img>` (`…__mark--light` / `…__mark--dark`), both
  decorative; the stylesheet hides the one that does not match the theme, with the same `data-theme` /
  `prefers-color-scheme` rules as `on_white: auto`.
- **Accessible label intact** — the mark is decorative: `alt=""` and `aria-hidden="true"`. The accessible name of the
  button stays the translated label (*Continue with Google* / *Continuar con Google*), so a screen reader announces one
  link, not an image.
