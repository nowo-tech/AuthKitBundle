<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use PDO;

use function in_array;
use function is_a;
use function is_array;
use function is_numeric;
use function is_string;
use function str_starts_with;
use function substr;

/**
 * 2.16.0 (credential health; audits ZRB-H1 / ZRC-H1): the connection of its own an outcome write goes through, so it
 * never joins the host's transaction nor holds a row lock until the host commits.
 *
 * Opened from the parameters of AuthKit's connection with persistence removed (`persistent`, PDO's
 * `ATTR_PERSISTENT`, a mysqli `p:` host): a persistent connection would hand back the host's own session. For a
 * primary / replica connection it is a plain connection to the primary (2.16.2): the row is read where it is written,
 * never on a replica that lags. Once connected, the session is checked against the host's by the
 * server session ids, read on the native connections, and refused when it is the same (2.16.2: also when it cannot be
 * told from the host's while a transaction is open there). On MySQL / MariaDB the session
 * waits at most {@see self::LOCK_WAIT_SECONDS} for a row lock (`innodb_lock_wait_timeout`). It is always in
 * auto-commit mode, also when the host's configuration turns auto-commit off or an init command turns the MySQL /
 * MariaDB server session's `autocommit` off (2.16.2). An in-memory SQLite database, which no second connection can
 * reach, gets none.
 *
 * Stateless.
 *
 * @internal
 */
final class IsolatedConnection
{
    /** MySQL / MariaDB `innodb_lock_wait_timeout` of the session (PostgreSQL: the recorder's `lock_timeout`). */
    public const LOCK_WAIT_SECONDS = 2;

    /**
     * Runs the outcome's statements on a connection of its own, closed afterwards.
     *
     * @param Closure(Connection): ?bool $work
     *
     * @return bool|null null (nothing run) when there can be no such connection (in-memory SQLite) or when it is, or
     *                   could be, the host's session
     */
    public static function run(Connection $shared, Closure $work): ?bool
    {
        $params = self::params($shared->getParams());
        if ($params === null) {
            return null;
        }
        $isolated = DriverManager::getConnection($params, $shared->getConfiguration());
        // Each write commits on its own, whatever the host's auto_commit (a Configuration with auto-commit off would
        // leave them in a transaction never committed). The connection's own flag: the shared Configuration is untouched.
        // @igor-ignore - Connection created here, before its first use, and closed below after the writes.
        $isolated->setAutoCommit(true);
        try {
            return self::runOn($shared, $isolated, $work);
        } finally {
            $isolated->close();
        }
    }

    /**
     * The parameters of a second connection: the same server (the primary of a primary / replica connection) and
     * credentials, never persistent; null for an in-memory SQLite database.
     *
     * @param array<array-key, mixed> $params
     *
     * @return array<array-key, mixed>|null
     */
    public static function params(array $params): ?array
    {
        if (is_array($params['primary'] ?? null)) {
            // The primary's own parameters over the shared ones, without the replicas and the wrapper class.
            $primary = $params['primary'];
            unset($params['primary'], $params['replica'], $params['keepReplica']);
            if (is_string($params['wrapperClass'] ?? null) && is_a($params['wrapperClass'], PrimaryReadReplicaConnection::class, true)) {
                unset($params['wrapperClass']);
            }
            $params = $primary + $params;
        }
        if (($params['memory'] ?? false) === true || in_array($params['path'] ?? null, [':memory:', ''], true)) {
            return null;
        }

        return self::withoutPersistence($params);
    }

    /**
     * Compares the sessions, then runs the statements: on MySQL / MariaDB with the session's autocommit on (an init
     * command of the host may have turned it off, which DBAL's auto-commit mode cannot see) and its lock waits bounded.
     * A session not confirmed to be another one than the host's is refused when a transaction is open there, or may be
     * while its autocommit is off (turning it on would commit it), and gets both values back.
     *
     * @param Closure(Connection): ?bool $work
     */
    public static function runOn(Connection $shared, Connection $isolated, Closure $work): ?bool
    {
        // Opened here, outside any swallowed read: a failure to connect is the caller's to log.
        $isolated->getNativeConnection();
        $separate = self::separate($shared, $isolated);
        $open     = $separate === null ? ServerSession::transactionOpen($isolated) : false;
        if ($separate === false || $open === true) {
            return null;
        }
        if (!$isolated->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            return $work($isolated);
        }
        if ($separate === true) {
            $isolated->executeStatement('SET SESSION autocommit = 1');
            $isolated->executeStatement('SET SESSION innodb_lock_wait_timeout = ' . self::LOCK_WAIT_SECONDS);

            return $work($isolated);
        }

        $autocommit = $isolated->fetchOne('SELECT @@SESSION.autocommit');
        $off        = is_numeric($autocommit) && (int) $autocommit === 0;
        if ($off && $open === null) {
            return null;
        }
        $wait = $isolated->fetchOne('SELECT @@SESSION.innodb_lock_wait_timeout');
        if ($off) {
            $isolated->executeStatement('SET SESSION autocommit = 1');
        }
        $isolated->executeStatement('SET SESSION innodb_lock_wait_timeout = ' . self::LOCK_WAIT_SECONDS);
        try {
            return $work($isolated);
        } finally {
            // Unless the connection was lost: its session is gone, never reconnect for it.
            if ($isolated->isConnected()) {
                $isolated->executeStatement('SET SESSION innodb_lock_wait_timeout = ' . (is_numeric($wait) ? (string) (int) $wait : 'DEFAULT'));
                if ($off) {
                    $isolated->executeStatement('SET SESSION autocommit = 0');
                }
            }
        }
    }

    /**
     * Whether the isolated connection is another server session than the host's, by the native
     * connections (the same object is the same session, nothing is sent), then by the ids read on them ({@see ServerSession}: never a statement through the host's DBAL connection): false when they match,
     * null when nothing can be compared (the host's connection is not open, is on a replica, whose ids are another
     * server's, or an id cannot be read).
     */
    public static function separate(Connection $shared, Connection $isolated): ?bool
    {
        if (!($shared instanceof PrimaryReadReplicaConnection ? $shared->isConnectedToPrimary() : $shared->isConnected())) {
            return null;
        }
        if (ServerSession::same($shared, $isolated)) {
            return false;
        }
        $host = ServerSession::id($shared);
        $own  = $host !== null ? ServerSession::id($isolated) : null;

        return $host === null || $own === null ? null : $own !== $host;
    }

    /**
     * @param array<array-key, mixed> $params
     *
     * @return array<array-key, mixed>
     */
    private static function withoutPersistence(array $params): array
    {
        if (isset($params['persistent'])) {
            $params['persistent'] = false;
        }
        if (is_array($params['driverOptions'] ?? null)) {
            unset($params['driverOptions'][PDO::ATTR_PERSISTENT]);
        }
        if (is_string($params['host'] ?? null) && str_starts_with($params['host'], 'p:')) {
            $params['host'] = substr($params['host'], 2);
        }

        return $params;
    }
}
