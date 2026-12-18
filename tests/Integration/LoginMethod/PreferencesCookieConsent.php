<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\LoginMethod;

use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;

/**
 * A host consent hook (2.13.0): the "preferences" category of the host's own consent cookie.
 */
final class PreferencesCookieConsent implements LastLoginMethodConsentInterface
{
    public function maySet(AuthRequestContext $context): bool
    {
        return $context->cookie('consent') === 'preferences';
    }
}
