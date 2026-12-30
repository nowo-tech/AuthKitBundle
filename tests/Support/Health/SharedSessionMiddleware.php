<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Health;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;

/**
 * DBAL middleware that hands one driver connection to every DBAL connection of its configuration, as a static driver of a
 * test suite does: two DBAL connections, one server session.
 */
final class SharedSessionMiddleware implements Middleware
{
    public ?DriverConnection $session = null;

    public function wrap(Driver $driver): Driver
    {
        return new class($driver, $this) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly SharedSessionMiddleware $shared)
            {
                parent::__construct($driver);
            }

            public function connect(array $params): DriverConnection
            {
                return $this->shared->session ??= parent::connect($params);
            }
        };
    }
}
