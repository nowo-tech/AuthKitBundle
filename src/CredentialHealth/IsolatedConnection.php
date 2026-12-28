<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use PDO;

use function in_array;
use function is_array;
use function is_string;
use function str_starts_with;
use function substr;

/**
 * 2.16.0 (credential health; audits ZRB-H1 / ZRC-H1): the connection of its own an outcome write goes through, so it
 * never joins the host's transaction nor holds a row lock until the host commits.
 *
 * Opened from the parameters of AuthKit's connection with persistence removed (`persistent`, PDO's
 * `ATTR_PERSISTENT`, a mysqli `p:` host, also in primary / replica parameters): a persistent connection would hand back
 * the host's own session. Once connected, the session is checked against the host's (MySQL / MariaDB
 * `CONNECTION_ID()`, PostgreSQL `pg_backend_pid()`) and refused when it is the same. On MySQL / MariaDB the session
 * waits at most {@see self::LOCK_WAIT_SECONDS} for a row lock (`innodb_lock_wait_timeout`). It is always in
 * auto-commit mode, also when the host's configuration turns auto-commit off. An in-memory SQLite
 * database, which no second connection can reach, gets none.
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
     * A connection of its own, ready for the outcome writes; null when there can be none (in-memory SQLite) or it
     * turned out to be the host's session (closed again).
     */
    public static function open(Connection $shared): ?Connection
    {
        $params = self::params($shared->getParams());
        if ($params === null) {
            return null;
        }
        $isolated = DriverManager::getConnection($params, $shared->getConfiguration());
        // Each write commits on its own, whatever the host's auto_commit (a Configuration with auto-commit off would
        // leave them in a transaction never committed). The connection's own flag: the shared Configuration is untouched.
        // @igor-ignore - Connection created here, before its first use, and closed by the caller after the writes.
        $isolated->setAutoCommit(true);

        if (!self::prepare($shared, $isolated)) {
            // MySQL / PostgreSQL only (the session check; prepare() is unit-tested for the refusal).
            // @codeCoverageIgnoreStart
            $isolated->close();

            return null;
            // @codeCoverageIgnoreEnd
        }

        return $isolated;
    }

    /**
     * The parameters of a second connection: the same server and credentials, never persistent; null for an
     * in-memory SQLite database.
     *
     * @param array<array-key, mixed> $params
     *
     * @return array<array-key, mixed>|null
     */
    public static function params(array $params): ?array
    {
        if (($params['memory'] ?? false) === true || in_array($params['path'] ?? null, [':memory:', ''], true)) {
            return null;
        }
        $params = self::withoutPersistence($params);
        if (is_array($params['primary'] ?? null)) {
            $params['primary'] = self::withoutPersistence($params['primary']);
        }
        if (is_array($params['replica'] ?? null)) {
            foreach ($params['replica'] as $name => $replica) {
                if (is_array($replica)) {
                    $params['replica'][$name] = self::withoutPersistence($replica);
                }
            }
        }

        return $params;
    }

    /**
     * Refuses the host's own session, then bounds the session's lock waits (MySQL / MariaDB).
     *
     * @return bool false when the connection is the host's session
     */
    public static function prepare(Connection $shared, Connection $isolated): bool
    {
        $platform = $isolated->getDatabasePlatform();
        $session  = self::sessionQuery($platform);
        if ($session !== null && $shared->isConnected() && (string) $shared->fetchOne($session) === (string) $isolated->fetchOne($session)) {
            return false;
        }
        if ($platform instanceof AbstractMySQLPlatform) {
            $isolated->executeStatement('SET SESSION innodb_lock_wait_timeout = ' . self::LOCK_WAIT_SECONDS);
        }

        return true;
    }

    private static function sessionQuery(AbstractPlatform $platform): ?string
    {
        return match (true) {
            $platform instanceof AbstractMySQLPlatform => 'SELECT CONNECTION_ID()',
            $platform instanceof PostgreSQLPlatform    => 'SELECT pg_backend_pid()',
            default                                    => null,
        };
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
