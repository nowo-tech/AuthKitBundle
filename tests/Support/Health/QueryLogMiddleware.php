<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Support\Health;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;

/**
 * DBAL middleware that keeps every statement a connection sends.
 */
final class QueryLogMiddleware implements Middleware
{
    /** @var list<string> */
    public array $statements = [];

    public function wrap(Driver $driver): Driver
    {
        return new class($driver, $this) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly QueryLogMiddleware $log)
            {
                parent::__construct($driver);
            }

            public function connect(array $params): DriverConnection
            {
                return new class(parent::connect($params), $this->log) extends AbstractConnectionMiddleware {
                    public function __construct(DriverConnection $connection, private readonly QueryLogMiddleware $log)
                    {
                        parent::__construct($connection);
                    }

                    public function prepare(string $sql): Statement
                    {
                        $this->log->statements[] = $sql;

                        return parent::prepare($sql);
                    }

                    public function query(string $sql): Result
                    {
                        $this->log->statements[] = $sql;

                        return parent::query($sql);
                    }

                    public function exec(string $sql): int
                    {
                        $this->log->statements[] = $sql;

                        return (int) parent::exec($sql);
                    }
                };
            }
        };
    }
}
