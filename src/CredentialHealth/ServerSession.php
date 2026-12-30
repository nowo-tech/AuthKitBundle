<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use mysqli;
use PDO;
use PDOStatement;
use PgSql\Connection as PgSqlConnection;
use Throwable;

use function is_numeric;
use function method_exists;
use function pg_get_pid;
use function pg_transaction_status;

use const PGSQL_TRANSACTION_IDLE;

/**
 * 2.16.2: what the credential health code asks about a server session, read on the native (driver) connection: DBAL's
 * state and errors stay the application's.
 *
 * Stateless.
 *
 * @internal
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final class ServerSession
{
    /**
     * The server session id of a connection; null for other databases or when it cannot be read (the caller then has
     * nothing to compare). mysqli, pgsql and PDO PostgreSQL know it on the client side (nothing is sent); PDO MySQL
     * runs one `SELECT CONNECTION_ID()` on the native connection, read to its end. Opens the connection when it is
     * not open: never call it on a host connection that is not connected.
     */
    public static function id(Connection $connection): ?string
    {
        try {
            $native = $connection->getNativeConnection();
            $id     = $native instanceof PDO ? self::pdoId($native) : self::extensionId($native);
        } catch (Throwable) {
            return null;
        }

        return is_numeric($id) && (int) $id > 0 ? (string) (int) $id : null;
    }

    /**
     * Whether a transaction is open in the server session, also one DBAL does not know of (begun by an SQL statement, by
     * a driver layer that shares the session, or implied by `autocommit=0`); null when the driver cannot tell (mysqli on
     * MySQL, SQLite's own extension). Only for a connection the health code owns or was told to use: on mysqli with MariaDB
     * it is a statement.
     */
    public static function transactionOpen(Connection $connection): ?bool
    {
        $native = $connection->getNativeConnection();

        return $native instanceof PDO ? $native->inTransaction() : self::extensionTransactionOpen($connection, $native);
    }

    private static function pdoId(PDO $pdo): mixed
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $statement = @$pdo->query('SELECT CONNECTION_ID()');
            if (!$statement instanceof PDOStatement) {
                return null;
            }
            $id = $statement->fetchColumn();
            $statement->closeCursor();

            return $id;
        }
        if ($driver !== 'pgsql') {
            return null;
        }

        // Pdo\Pgsql::getPid() since PHP 8.4; the method of a plain PDO is deprecated since 8.5.
        return method_exists($pdo, 'getPid') ? $pdo->getPid() : @$pdo->pgsqlGetPid();
    }

    /**
     * mysqli and pgsql: covered by tests/Database/CredentialOutcomeHostSessionTest on real servers.
     *
     * @codeCoverageIgnore
     */
    private static function extensionId(mixed $native): mixed
    {
        return match (true) {
            $native instanceof mysqli          => $native->thread_id,
            $native instanceof PgSqlConnection => pg_get_pid($native),
            default                            => null,
        };
    }

    /**
     * @codeCoverageIgnore
     */
    private static function extensionTransactionOpen(Connection $connection, mixed $native): ?bool
    {
        return match (true) {
            $native instanceof PgSqlConnection                                                         => pg_transaction_status($native) !== PGSQL_TRANSACTION_IDLE,
            $native instanceof mysqli && $connection->getDatabasePlatform() instanceof MariaDBPlatform => (int) $connection->fetchOne('SELECT @@in_transaction') === 1,
            default                                                                                    => null,
        };
    }
}
