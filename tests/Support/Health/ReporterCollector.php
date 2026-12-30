<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Health;

use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;

use function sort;

/**
 * A collector of the host application: every service with the contract's tag.
 */
final readonly class ReporterCollector
{
    /**
     * @param iterable<string, CredentialHealthReporterInterface> $reporters by service id
     */
    public function __construct(private iterable $reporters)
    {
    }

    /**
     * The collected service ids, in order; a service collected twice is there twice.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        $ids = [];
        foreach ($this->reporters as $id => $reporter) {
            $ids[] = $id;
        }
        sort($ids);

        return $ids;
    }
}
