<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\CredentialHealth;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQL84Platform;
use Doctrine\DBAL\Platforms\PostgreSQL120Platform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Nowo\AuthKitBundle\CredentialHealth\IsolatedConnection;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function random_bytes;
use function sys_get_temp_dir;
use function unlink;

/**
 * 2.16.0 (audit ZRC-H1): the outcome writes' connection of its own is never persistent and never the host's session.
 */
final class IsolatedConnectionTest extends TestCase
{
    public function testPersistenceIsRemovedEverywhere(): void
    {
        $params = IsolatedConnection::params([
            'driver'        => 'pdo_mysql',
            'host'          => 'db',
            'persistent'    => true,
            'driverOptions' => [PDO::ATTR_PERSISTENT => true, PDO::ATTR_TIMEOUT => 3],
            'primary'       => ['host' => 'p:primary', 'persistent' => '1', 'driverOptions' => [PDO::ATTR_PERSISTENT => true]],
            'replica'       => ['r1' => ['host' => 'p:replica', 'persistent' => true], 'odd' => 'x'],
        ]);

        self::assertSame([
            'driver'        => 'pdo_mysql',
            'host'          => 'db',
            'persistent'    => false,
            'driverOptions' => [PDO::ATTR_TIMEOUT => 3],
            'primary'       => ['host' => 'primary', 'persistent' => false, 'driverOptions' => []],
            'replica'       => ['r1' => ['host' => 'replica', 'persistent' => false], 'odd' => 'x'],
        ], $params);
        self::assertSame(['driver' => 'mysqli', 'host' => 'db'], IsolatedConnection::params(['driver' => 'mysqli', 'host' => 'p:db']));
    }

    public function testAnInMemoryDatabaseHasNone(): void
    {
        self::assertNull(IsolatedConnection::params(['driver' => 'pdo_sqlite', 'memory' => true]));
        self::assertNull(IsolatedConnection::params(['driver' => 'pdo_sqlite', 'path' => ':memory:']));
        self::assertNull(IsolatedConnection::open(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true])));
    }

    public function testASecondSqliteConnectionIsOpened(): void
    {
        $shared   = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => sys_get_temp_dir() . '/nowo-isolated-connection.sqlite']);
        $isolated = IsolatedConnection::open($shared);

        self::assertInstanceOf(Connection::class, $isolated);
        self::assertNotSame($shared, $isolated);
        $isolated->close();
    }

    /**
     * 2.16.1 (audit ZRF-M1): a host configuration with auto-commit off (DoctrineBundle `auto_commit: false`) never
     * leaves the isolated writes in a transaction that is not committed; the shared configuration is not changed.
     */
    public function testWritesCommitWhateverTheHostsAutoCommit(): void
    {
        $file   = sys_get_temp_dir() . '/nowo-isolated-autocommit-' . bin2hex(random_bytes(6)) . '.sqlite';
        $config = new Configuration();
        $config->setAutoCommit(false);
        try {
            $shared = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file], $config);
            $shared->executeStatement('CREATE TABLE t (id INTEGER PRIMARY KEY)');
            $shared->commit();
            self::assertTrue($shared->isTransactionActive(), 'auto-commit off: the host is always inside a transaction');

            $isolated = IsolatedConnection::open($shared);
            self::assertInstanceOf(Connection::class, $isolated);
            $isolated->executeStatement('INSERT INTO t (id) VALUES (1)');

            self::assertTrue($isolated->isAutoCommit());
            self::assertFalse($isolated->isTransactionActive(), 'no transaction left open on the isolated connection');
            self::assertFalse($config->getAutoCommit(), 'the shared configuration is untouched');
            $reader = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file]);
            self::assertSame(1, (int) $reader->fetchOne('SELECT COUNT(*) FROM t'), 'committed: another connection sees it');
            $reader->close();
            $isolated->close();
            $shared->close();
        } finally {
            @unlink($file);
        }
    }

    public function testTheHostsOwnSessionIsRefused(): void
    {
        self::assertFalse(IsolatedConnection::prepare($this->connection(new MySQL84Platform(), '41'), $this->connection(new MySQL84Platform(), '41')));
        self::assertFalse(IsolatedConnection::prepare($this->connection(new PostgreSQL120Platform(), '7'), $this->connection(new PostgreSQL120Platform(), '7')));
        self::assertTrue(IsolatedConnection::prepare($this->connection(new PostgreSQL120Platform(), '7'), $this->connection(new PostgreSQL120Platform(), '8')));
        self::assertTrue(IsolatedConnection::prepare($this->connection(new MySQL84Platform(), '7', connected: false), $this->connection(new MySQL84Platform(), '7')), 'a host that never connected has no session to share');
        self::assertTrue(IsolatedConnection::prepare($this->connection(new SQLitePlatform(), '1'), $this->connection(new SQLitePlatform(), '1')));
    }

    public function testMysqlBoundsTheLockWait(): void
    {
        $isolated = $this->connection(new MySQL84Platform(), '42');
        $isolated->expects(self::once())->method('executeStatement')->with('SET SESSION innodb_lock_wait_timeout = 2');

        self::assertTrue(IsolatedConnection::prepare($this->connection(new MySQL84Platform(), '41'), $isolated));
    }

    private function connection(AbstractPlatform $platform, string $session, bool $connected = true): Connection&MockObject
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);
        $connection->method('isConnected')->willReturn($connected);
        $connection->method('fetchOne')->willReturn($session);

        return $connection;
    }
}
