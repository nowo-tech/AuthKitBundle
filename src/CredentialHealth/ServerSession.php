<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use mysqli;
use mysqli_result;
use mysqli_sql_exception;
use PDO;
use PDOStatement;
use PgSql\Connection as PgSqlConnection;
use Throwable;

use function is_numeric;
use function is_object;
use function is_resource;
use function is_string;
use function method_exists;
use function pg_connection_busy;
use function pg_fetch_result;
use function pg_get_pid;
use function pg_query;
use function pg_socket;
use function pg_transaction_status;
use function stream_select;

use const PGSQL_TRANSACTION_ACTIVE;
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
    /** ER_CANT_CHANGE_TX_CHARACTERISTICS. */
    private const MYSQL_IN_TRANSACTION = 1568;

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
     * Whether two connections use one and the same native connection, so one session: nothing is sent. Opens a connection
     * that is not open: never call it with a host connection that is not connected.
     */
    public static function same(Connection $first, Connection $second): bool
    {
        try {
            $native = $first->getNativeConnection();

            return is_object($native) && $native === $second->getNativeConnection();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Whether a transaction is open in the server session, also one DBAL does not know of (begun by an SQL statement, by
     * a driver layer that shares the session, or implied by `autocommit=0`); null when the driver cannot tell (SQLite's
     * own extension). On PDO and PostgreSQL nothing is sent. With mysqli it runs a statement: only for a connection the
     * health code owns or was told to use.
     */
    public static function transactionOpen(Connection $connection): ?bool
    {
        $native = $connection->getNativeConnection();

        return $native instanceof PDO ? $native->inTransaction() : self::extensionTransactionOpen($connection, $native);
    }

    /**
     * PostgreSQL: a run-time setting of the session (`SHOW`, which takes no snapshot and works in any transaction that is
     * not aborted), read on the native connection; null when it cannot be read or when a result of the application waits.
     *
     * @codeCoverageIgnore covered by tests/Database/CredentialOutcomeSchemaTest on PostgreSQL
     */
    public static function setting(Connection $connection, string $name): ?string
    {
        try {
            $native = $connection->getNativeConnection();
            if ($native instanceof PDO) {
                $statement = @$native->query('SHOW ' . $name);
                $value     = $statement instanceof PDOStatement ? $statement->fetchColumn() : null;
                if ($statement instanceof PDOStatement) {
                    $statement->closeCursor();
                }
            } elseif ($native instanceof PgSqlConnection && self::pgsqlStatus($native) !== PGSQL_TRANSACTION_ACTIVE) {
                $result = @pg_query($native, 'SHOW ' . $name);
                $value  = $result !== false ? pg_fetch_result($result, 0, 0) : null;
            }
        } catch (Throwable) {
            return null;
        }

        return is_string($value ?? null) ? $value : null;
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
            $native instanceof PgSqlConnection                                                         => self::pgsqlStatus($native) !== PGSQL_TRANSACTION_IDLE,
            $native instanceof mysqli && $connection->getDatabasePlatform() instanceof MariaDBPlatform => (int) $connection->fetchOne('SELECT @@in_transaction') === 1,
            $native instanceof mysqli                                                                  => self::mysqliTransactionOpen($native),
            default                                                                                    => null,
        };
    }

    /**
     * The transaction status after the last statement. DBAL reads one result per statement, so libpq can still wait for
     * the end of the answer and report "active": `pg_connection_busy()` reads that end and never takes a result. Still
     * "active" afterwards means an asynchronous query of the application, whose results stay where they are.
     *
     * @codeCoverageIgnore
     */
    private static function pgsqlStatus(PgSqlConnection $native): int
    {
        $status = pg_transaction_status($native);
        for ($i = 0; $status === PGSQL_TRANSACTION_ACTIVE && $i < 20 && pg_connection_busy($native); ++$i) {
            $read  = [pg_socket($native)];
            $write = $except = null;
            if (!is_resource($read[0]) || stream_select($read, $write, $except, 0, 50_000) === false) {
                break;
            }
        }

        return $status === PGSQL_TRANSACTION_ACTIVE ? pg_transaction_status($native) : $status;
    }

    /**
     * MySQL has no variable for it: `SET TRANSACTION` is refused (1568) while a transaction is open and changes nothing
     * then; otherwise it repeats the session's own access mode for the next statement.
     * `@`: without strict mode a refusal is a PHP warning when the application reports errors (`MYSQLI_REPORT_ERROR`).
     *
     * @codeCoverageIgnore
     */
    private static function mysqliTransactionOpen(mysqli $native): ?bool
    {
        try {
            $result   = @$native->query('SELECT @@SESSION.transaction_read_only');
            $readOnly = $result instanceof mysqli_result && (int) $result->fetch_column() === 1;
            if (@$native->query('SET TRANSACTION READ ' . ($readOnly ? 'ONLY' : 'WRITE')) !== false) {
                return false;
            }
            $code = $native->errno;
        } catch (mysqli_sql_exception $refused) {
            $code = $refused->getCode();
        }

        return $code === self::MYSQL_IN_TRANSACTION ? true : null;
    }
}
