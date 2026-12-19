<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod;

use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;

/**
 * Host port (2.13.0): whether the "last sign-in method" preference cookie may be written for this request, e.g. the
 * visitor accepted the "preferences" category of the host's cookie consent.
 *
 * Wired per profile with `login.last_method.consent: <service id>`. Without one the cookie is never written (fail
 * closed). Asked on the response that completes a successful sign-in, and on every sign-in page whose request carries
 * the cookie (2.13.0, audit ZMW-L2: the hint is shown only while it says yes). A `false` skips the cookie and expires
 * an existing one. As it runs on page views, keep it cheap and free of side effects (audit ZMW-v-I3). Framework-free (REQ-ARCH-001 rule 3): the request is the bundle's
 * {@see AuthRequestContext} (read a consent cookie with `$context->cookie('name')`). Keep implementations stateless
 * (FrankenPHP worker mode, kernel reset off).
 */
interface LastLoginMethodConsentInterface
{
    public function maySet(AuthRequestContext $context): bool;
}
