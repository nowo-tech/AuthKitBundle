<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod;

use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;

/**
 * Host port (2.13.0): whether the "last sign-in method" preference cookie may be written for this request, e.g. the
 * visitor accepted the "preferences" category of the host's cookie consent.
 *
 * Wired per profile with `login.last_method.consent: <service id>`. Without one the cookie is never written (fail
 * closed). Asked once per successful sign-in, on the response that completes it; a `false` skips the cookie and
 * leaves an existing one untouched. Framework-free (REQ-ARCH-001 rule 3): the request is the bundle's
 * {@see AuthRequestContext} (read a consent cookie with `$context->cookie('name')`). Keep implementations stateless
 * (FrankenPHP worker mode, kernel reset off).
 */
interface LastLoginMethodConsentInterface
{
    public function maySet(AuthRequestContext $context): bool;
}
