<?php

declare(strict_types=1);

namespace App\Security;

use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;

/**
 * AuthKit 2.13.0 consent hook of the "last used" sign-in method cookie: the demo has no consent banner, so it reads a
 * stand-in "preferences" consent cookie (`demo_consent=preferences`, set by the e2e). A real host answers from its own
 * cookie-consent tool. Without this hook the bundle never writes the cookie.
 */
final class DemoLastMethodConsent implements LastLoginMethodConsentInterface
{
    public const COOKIE = 'demo_consent';

    public function maySet(AuthRequestContext $context): bool
    {
        return $context->cookie(self::COOKIE) === 'preferences';
    }
}
