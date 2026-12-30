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
use Nowo\AuthKitBundle\CredentialHealth\IsolatedConnection;
use Nowo\AuthKitBundle\Tests\Support\Health\SharedSessionMiddleware;
use PDO;
use PDOStatement;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;

use function bin2hex;
use function random_bytes;
use function sys_get_temp_dir;
use function unlink;

/**
 * 2.16.0 (audit ZRC-H1): the outcome writes' connection of its own is never persistent and never the host's session.
 */
final class IsolatedConnectionTest extends TestCase
{
    /** @var list<string> */
    private array $statements = [];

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
        $shared = $this->createMock(PrimaryReadReplicaConnection::class);
        $shared->method('isConnected')->willReturn(true);
        $shared->method('isConnectedToPrimary')->willReturnOnConsecutiveCalls(false, true);
        $shared->method('getNativeConnection')->willReturn($this->native('41'));
        $own = $this->connection(new MySQL84Platform(), '41');
        self::assertNull(IsolatedConnection::separate($shared, $own));
        self::assertFalse(IsolatedConnection::separate($shared, $own));
    }

    public function testAnInMemoryDatabaseHasNone(): void
    {
        self::assertNull(IsolatedConnection::params(['driver' => 'pdo_sqlite', 'memory' => true]));
        self::assertNull(IsolatedConnection::params(['driver' => 'pdo_sqlite', 'path' => ':memory:']));
        self::assertNull(IsolatedConnection::run(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), static fn (Connection $c): bool => true));
    }

    public function testASecondSqliteConnectionIsOpened(): void
    {
        $shared = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => sys_get_temp_dir() . '/nowo-isolated-connection.sqlite']);
        $used   = null;

        self::assertTrue(IsolatedConnection::run($shared, static function (Connection $isolated) use (&$used): bool {
            $used = $isolated;

            return $isolated->isConnected();
        }));
        self::assertInstanceOf(Connection::class, $used);
        self::assertNotSame($shared, $used);
        self::assertFalse($used->isConnected(), 'closed afterwards');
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

            IsolatedConnection::run($shared, static function (Connection $isolated) use ($file): bool {
                $isolated->executeStatement('INSERT INTO t (id) VALUES (1)');
                self::assertTrue($isolated->isAutoCommit());
                self::assertFalse($isolated->isTransactionActive(), 'no transaction left open on the isolated connection');
                $reader = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file]);
                self::assertSame(1, (int) $reader->fetchOne('SELECT COUNT(*) FROM t'), 'committed: another connection sees it');
                $reader->close();

                return true;
            });
            self::assertFalse($config->getAutoCommit(), 'the shared configuration is untouched');
            $shared->close();
        } finally {
            @unlink($file);
        }
    }

    public function testTheHostsOwnSessionIsRefused(): void
    {
        $work = static fn (Connection $c): bool => true;
        self::assertNull(IsolatedConnection::runOn($this->connection(new MySQL84Platform(), '41'), $this->connection(new MySQL84Platform(), '41'), $work));
        self::assertTrue(IsolatedConnection::runOn($this->connection(new PostgreSQL120Platform(), '7'), $this->connection(new PostgreSQL120Platform(), '8'), $work));
        self::assertTrue(IsolatedConnection::runOn($this->connection(new MySQL84Platform(), '7', connected: false), $this->connection(new MySQL84Platform(), '7'), $work), 'a host that never connected has no session to share');
        self::assertNull(IsolatedConnection::separate($this->connection(new MySQL84Platform(), '0'), $this->connection(new MySQL84Platform(), '1')), 'an unreadable id is not checked');
        self::assertNull(IsolatedConnection::separate($this->connection(new MySQL84Platform(), '1'), $this->connection(new MySQL84Platform(), '0')));
    }

    /**
     * 2.16.2: a driver layer that shares one session with a connection the host did not open yet: nothing runs while a
     * transaction is open there.
     */
    public function testAnUncheckedSessionWithAnOpenTransactionIsRefused(): void
    {
        $configuration = new Configuration();
        $configuration->setMiddlewares([new SharedSessionMiddleware()]);
        $params = ['driver' => 'pdo_sqlite', 'path' => sys_get_temp_dir() . '/nowo-isolated-connection.sqlite'];
        $owner  = DriverManager::getConnection($params, $configuration);
        $owner->beginTransaction();
        self::assertNull(IsolatedConnection::run(DriverManager::getConnection($params, $configuration), static fn (Connection $c): bool => true));
        $owner->rollBack();
        $owner->close();
    }

    /**
     * 2.16.2: also the server session's autocommit, which an init command of the host may have turned off.
     */
    public function testMysqlCommitsEachStatementAndBoundsTheLockWait(): void
    {
        $isolated = $this->recording('42');
        self::assertTrue(IsolatedConnection::runOn($this->connection(new MySQL84Platform(), '41'), $isolated, static fn (Connection $c): bool => true));
        self::assertSame(['SET SESSION autocommit = 1', 'SET SESSION innodb_lock_wait_timeout = 2'], $this->statements);
    }

    /**
     * 2.16.2: a session that was not compared gets both values back.
     */
    public function testAnUncheckedMysqlSessionIsRestored(): void
    {
        $shared = $this->connection(new MySQL84Platform(), '41', connected: false);
        self::assertTrue(IsolatedConnection::runOn($shared, $this->recording('42', '0'), static fn (Connection $c): bool => true));
        self::assertSame(['SET SESSION autocommit = 1', 'SET SESSION innodb_lock_wait_timeout = 2', 'SET SESSION innodb_lock_wait_timeout = 50', 'SET SESSION autocommit = 0'], $this->statements);

        $this->statements = [];
        self::assertTrue(IsolatedConnection::runOn($shared, $this->recording('42', '1'), static fn (Connection $c): bool => true));
        self::assertSame(['SET SESSION innodb_lock_wait_timeout = 2', 'SET SESSION innodb_lock_wait_timeout = 50'], $this->statements);

        $this->statements = [];
        self::assertTrue(IsolatedConnection::runOn($shared, $this->recording('42', '0', connected: false), static fn (Connection $c): bool => true));
        self::assertSame(['SET SESSION autocommit = 1', 'SET SESSION innodb_lock_wait_timeout = 2'], $this->statements, 'a lost connection is not opened again');

        // A driver that cannot tell whether a transaction is open.
        $unknown = $this->createMock(Connection::class);
        $unknown->method('getDatabasePlatform')->willReturn(new MySQL84Platform());
        $unknown->method('getNativeConnection')->willReturn(new stdClass());
        $unknown->method('fetchOne')->willReturn('0');
        $unknown->expects(self::never())->method('executeStatement');
        self::assertNull(IsolatedConnection::runOn($shared, $unknown, static fn (Connection $c): bool => true));
    }

    private function recording(string $session, string $autocommit = '1', bool $connected = true): Connection&MockObject
    {
        $isolated = $this->connection(new MySQL84Platform(), $session, $connected);
        $isolated->method('fetchOne')->willReturnCallback(static fn (string $sql): string => $sql === 'SELECT @@SESSION.autocommit' ? $autocommit : '50');
        $isolated->method('executeStatement')->willReturnCallback(function (string $sql): int {
            $this->statements[] = $sql;

            return 0;
        });

        return $isolated;
    }

    private function connection(AbstractPlatform $platform, string $session, bool $connected = true): Connection&MockObject
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);
        $connection->method('isConnected')->willReturn($connected);
        $connection->method('getNativeConnection')->willReturn($this->native($session));

        return $connection;
    }

    private function native(string $session): PDO
    {
        $statement = $this->createStub(PDOStatement::class);
        $statement->method('fetchColumn')->willReturn($session);
        $native = $this->createStub(PDO::class);
        $native->method('getAttribute')->willReturn('mysql');
        $native->method('inTransaction')->willReturn(false);
        $native->method('query')->willReturn($statement);

        return $native;
    }

    /**
     * One native connection behind both connections is one session: refused before any id is read.
     */
    public function testOneNativeConnectionIsNotApart(): void
    {
        $configuration = new Configuration();
        $configuration->setMiddlewares([new SharedSessionMiddleware()]);
        $shared = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => sys_get_temp_dir() . '/nowo-isolated-connection.sqlite'], $configuration);
        $second = DriverManager::getConnection($shared->getParams(), $configuration);
        $shared->fetchOne('SELECT 1');

        self::assertFalse(IsolatedConnection::separate($shared, $second));
        $second->close();
        $shared->close();
    }
}
