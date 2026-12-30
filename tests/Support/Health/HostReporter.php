<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Health;

use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;

/**
 * A reporter of the host application, with nothing to report.
 */
final class HostReporter implements CredentialHealthReporterInterface
{
    public function kit(): string
    {
        return 'host';
    }

    public function report(): iterable
    {
        return [];
    }
}
