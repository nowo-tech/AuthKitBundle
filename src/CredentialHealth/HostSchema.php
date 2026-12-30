<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use PgSql\Connection as PgSqlConnection;

use function in_array;
use function is_string;

/**
 * 2.16.2: on PostgreSQL, the connection of its own reads and writes the table the application's session means. An
 * application can choose a tenant's schema at run time (`SET search_path`, `SET ROLE`), which a new connection does not
 * know, and the same credential id can exist in each schema.
 *
 * With one table of that name in the database, found by a new connection, or with the schema in the mapping, nothing is
 * asked. Else `search_path` and the role are read (`SHOW`) on the application's native connection, once its session was
 * seen idle from the other one, so the application still gets the error of a connection that ended. When they cannot be
 * read the outcome is not written: never on another schema's row.
 *
 * Stateless.
 *
 * @internal
 */
final class HostSchema
{
    /** `pg_stat_activity.state` of a session that can answer ("disabled": `track_activities` is off). */
    private const READY = ['idle', 'idle in transaction', 'disabled'];

    /**
     * Whether the isolated connection now resolves the table as the application's session does.
     *
     * @param string $table table name as in a statement (quoted when needed)
     */
    public static function follow(Connection $shared, Connection $isolated, string $table): bool
    {
        return !$isolated->getDatabasePlatform() instanceof PostgreSQLPlatform || self::resolve($shared, $isolated, $table);
    }

    /**
     * PostgreSQL only: covered by tests/Database/CredentialOutcomeSchemaTest on a real server.
     *
     * @codeCoverageIgnore
     */
    private static function resolve(Connection $shared, Connection $isolated, string $table): bool
    {
        $certain = $isolated->fetchOne(
            'SELECT CASE WHEN cardinality(parse_ident(CAST(:name AS text))) > 1 OR (to_regclass(CAST(:name AS text)) IS NOT NULL'
            . " AND (SELECT COUNT(*) FROM pg_catalog.pg_class WHERE relkind IN ('r', 'p', 'v', 'm', 'f')"
            . ' AND relname = CAST((parse_ident(CAST(:name AS text)))[1] AS name)) = 1) THEN 1 ELSE 0 END',
            ['name' => $table],
        );
        if ((int) $certain === 1 || !$shared->isConnected()) {
            // Not connected: the application chose nothing yet; its session will start as this one did.
            return true;
        }
        if (($shared instanceof PrimaryReadReplicaConnection && !$shared->isConnectedToPrimary()) || !self::answers($shared, $isolated)) {
            return false;
        }
        $role = ServerSession::setting($shared, 'role');
        $path = $role !== null ? ServerSession::setting($shared, 'search_path') : null;
        if ($role === null || $path === null) {
            return false;
        }
        // Session settings of the connection opened for this outcome, closed after it.
        $isolated->fetchOne("SELECT set_config('role', :role, false)", ['role' => $role]);
        $isolated->fetchOne("SELECT set_config('search_path', :path, false)", ['path' => $path]);

        return is_string($isolated->fetchOne('SELECT CAST(to_regclass(CAST(:name AS text)) AS text)', ['name' => $table]));
    }

    /**
     * Whether the application's session is there and waits for a statement, as the server says to the other connection.
     * Behind a pooler, whose ids are not the server's, only with ext-pgsql and outside a transaction: after a statement of
     * ours on a connection that ended, PDO never gives the application the error DBAL reconnects on.
     *
     * @codeCoverageIgnore
     */
    private static function answers(Connection $shared, Connection $isolated): bool
    {
        $host = ServerSession::id($shared);
        $own  = ServerSession::id($isolated);
        if ($host === null || $own === null) {
            return false;
        }
        if ((string) $isolated->fetchOne('SELECT pg_backend_pid()') !== $own) {
            return $shared->getNativeConnection() instanceof PgSqlConnection && ServerSession::transactionOpen($shared) === false;
        }

        return in_array($isolated->fetchOne('SELECT state FROM pg_catalog.pg_stat_activity WHERE pid = CAST(:pid AS int)', ['pid' => $host]), self::READY, true);
    }
}
