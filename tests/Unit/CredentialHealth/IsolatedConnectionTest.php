<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\CredentialHealth;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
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
        self::assertSame(
            ['driver' => 'pdo_mysql', 'host' => 'db', 'persistent' => false, 'driverOptions' => [PDO::ATTR_TIMEOUT => 3]],
            IsolatedConnection::params(['driver' => 'pdo_mysql', 'host' => 'db', 'persistent' => true, 'driverOptions' => [PDO::ATTR_PERSISTENT => true, PDO::ATTR_TIMEOUT => 3]]),
        );
        self::assertSame(['driver' => 'mysqli', 'host' => 'db'], IsolatedConnection::params(['driver' => 'mysqli', 'host' => 'p:db']));
    }

    /**
     * 2.16.2: the row is read where it is written, never on a replica.
     */
    public function testAPrimaryReplicaConnectionBecomesAPlainConnectionToThePrimary(): void
    {
        self::assertSame(
            ['host' => 'primary', 'persistent' => false, 'driverOptions' => [], 'driver' => 'pdo_mysql', 'serverVersion' => '8.4.0'],
            IsolatedConnection::params([
                'wrapperClass'  => PrimaryReadReplicaConnection::class,
                'driver'        => 'pdo_mysql',
                'serverVersion' => '8.4.0',
                'keepReplica'   => true,
                'primary'       => ['host' => 'p:primary', 'persistent' => '1', 'driverOptions' => [PDO::ATTR_PERSISTENT => true]],
                'replica'       => ['r1' => ['host' => 'replica']],
            ]),
        );
        self::assertSame(['host' => 'primary', 'wrapperClass' => Connection::class], IsolatedConnection::params(['wrapperClass' => Connection::class, 'primary' => ['host' => 'primary'], 'replica' => []]), 'another wrapper class is kept');
        self::assertNull(IsolatedConnection::params(['driver' => 'pdo_sqlite', 'primary' => ['memory' => true], 'replica' => []]));
    }

    public function testASessionOnAReplicaIsNotCompared(): void
    {
        foreach ([[false, true], [true, false]] as [$onPrimary, $separate]) {
            $shared = $this->createMock(PrimaryReadReplicaConnection::class);
            $shared->method('isConnected')->willReturn(true);
            $shared->method('isConnectedToPrimary')->willReturn($onPrimary);
            $shared->method('fetchOne')->willReturn('41');
            self::assertSame($separate, IsolatedConnection::prepare($shared, $this->connection(new PostgreSQL120Platform(), '41')));
        }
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

    /**
     * 2.16.2: also the server session's autocommit, which an init command of the host may have turned off.
     */
    public function testMysqlCommitsEachStatementAndBoundsTheLockWait(): void
    {
        $statements = [];
        $isolated   = $this->connection(new MySQL84Platform(), '42');
        $isolated->method('executeStatement')->willReturnCallback(static function (string $sql) use (&$statements): int {
            $statements[] = $sql;

            return 0;
        });

        self::assertTrue(IsolatedConnection::prepare($this->connection(new MySQL84Platform(), '41'), $isolated));
        self::assertSame(['SET SESSION autocommit = 1', 'SET SESSION innodb_lock_wait_timeout = 2'], $statements);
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
