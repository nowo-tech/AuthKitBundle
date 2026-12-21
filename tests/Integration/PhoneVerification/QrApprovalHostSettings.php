<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\QrLogin\ChallengePlaceResolverInterface;
use Nowo\AuthKitBundle\QrLogin\QrLoginSmsStepUpModeProviderInterface;
use RuntimeException;

/**
 * A host's settings page and GeoIP database (test double).
 */
final class QrApprovalHostSettings implements QrLoginSmsStepUpModeProviderInterface, ChallengePlaceResolverInterface
{
    public ?string $mode = null;

    public bool $fails = false;

    public function mode(ProfileSettings $profile): ?string
    {
        if ($this->fails) {
            throw new RuntimeException('The settings store is down.');
        }

        return $this->mode;
    }

    public function place(string $ip): ?string
    {
        return $ip === '10.0.0.1' ? 'Madrid, Spain' : null;
    }
}
