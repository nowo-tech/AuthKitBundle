<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\QrLogin;

/**
 * Default of {@see ChallengePlaceResolverInterface} (2.15.0): no place, the approve page leaves the line out.
 */
final class NullChallengePlaceResolver implements ChallengePlaceResolverInterface
{
    public function place(string $ip): ?string
    {
        return null;
    }
}
