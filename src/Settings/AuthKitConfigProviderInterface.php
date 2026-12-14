<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

/**
 * Source of the env-style runtime settings of the bundle (2.11, REQ-RUNTIME-004): the outbound OAuth2 / OIDC
 * deadlines, the password-reset credential lifetime, the QR login challenge lifetime and polling hint, the invitation
 * validity, purge age and sender, and the MFA issuer label and low recovery-code warning. The full list, env-only
 * settings included, is {@see AuthKitSettings::SETTINGS}.
 *
 * The bundle asks the port on every use (each reset request, QR challenge, invitation, purge run, token / userinfo
 * call, MFA status and enrolment), never once when the container is built, so a value changed in the database applies
 * to the next use without a cache clear or a worker restart. The returned {@see AuthKitConfig} validates and clamps
 * every value itself: an implementation is never trusted.
 *
 * Security controls (rate limits, attempt budgets, token entropy, magic-link lifetimes and uses, MFA / passkey / SAML
 * / OIDC timings, signing secrets, the absolute URL origin) are env-only: they are not on this port and never come
 * from the database.
 *
 * Default implementations: {@see ConfiguredAuthKitConfigProvider} (bundle configuration and env, the 2.10 behaviour)
 * and, when the host sets `runtime_settings.source: instance_settings`, {@see InstanceSettingsAuthKitConfigProvider}
 * (the `auth_kit` Instance Settings section over the bundle configuration). A host serves the settings from its own
 * store by aliasing this interface to its service. An implementation must be worker-safe: do not memoize across
 * requests, or reset the memo with `kernel.reset`.
 */
interface AuthKitConfigProviderInterface
{
    /**
     * Effective settings for a use happening now.
     *
     * @param string|null $profile AuthKit profile name; null for the default profile (the global settings, such as the
     *                             HTTP deadlines, are the same for every profile)
     */
    public function current(?string $profile = null): AuthKitConfig;
}
