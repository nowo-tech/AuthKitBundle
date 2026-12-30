<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\CredentialHealth;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Nowo\AuthKitBundle\CredentialHealth\ServerSession;
use Nowo\AuthKitBundle\Tests\Database\CredentialOutcomeHostSessionTest;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\TestCase;

/**
 * 2.16.2: the native reads that need no server (the real drivers: {@see CredentialOutcomeHostSessionTest}).
 */
final class ServerSessionTest extends TestCase
{
    public function testMySqlReadsTheIdToTheEndOnTheNativeConnection(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->method('fetchColumn')->willReturn('42');
        $statement->expects(self::once())->method('closeCursor')->willReturn(true);

        self::assertSame('42', ServerSession::id($this->connection($this->pdo('mysql', $statement))));
    }

    public function testAnIdThatCannotBeReadIsNull(): void
    {
        self::assertNull(ServerSession::id($this->connection($this->pdo('mysql', false))));
        self::assertNull(ServerSession::id(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true])));

        $lost = $this->createStub(PDO::class);
        $lost->method('getAttribute')->willReturn('mysql');
        $lost->method('query')->willThrowException(new PDOException('gone'));
        self::assertNull(ServerSession::id($this->connection($lost)));
    }

    public function testPostgreSqlAsksTheClientLibrary(): void
    {
        $pdo = new class('sqlite::memory:') extends PDO {
            public int $pid = 4711;

            public function getAttribute(int $attribute): mixed
            {
                return $attribute === PDO::ATTR_DRIVER_NAME ? 'pgsql' : parent::getAttribute($attribute);
            }

            public function getPid(): int
            {
                return $this->pid;
            }
        };

        self::assertSame('4711', ServerSession::id($this->connection($pdo)));
        $pdo->pid = 0;
        self::assertNull(ServerSession::id($this->connection($pdo)), 'no backend: a lost connection');
    }

    public function testATransactionOfTheSessionIsSeen(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        self::assertFalse(ServerSession::transactionOpen($connection));
        $connection->beginTransaction();
        self::assertTrue(ServerSession::transactionOpen($connection));
        $connection->rollBack();
    }

    public function testOneNativeConnectionIsOneSession(): void
    {
        $native = $this->pdo('mysql', false);
        self::assertTrue(ServerSession::same($this->connection($native), $this->connection($native)));
        self::assertFalse(ServerSession::same($this->connection($native), $this->connection($this->pdo('mysql', false))));

        $lost = $this->createStub(Connection::class);
        $lost->method('getNativeConnection')->willThrowException(new PDOException('gone'));
        self::assertFalse(ServerSession::same($lost, $this->connection($native)));
    }

    private function pdo(string $driver, PDOStatement|false $statement): PDO
    {
        $pdo = $this->createStub(PDO::class);
        $pdo->method('getAttribute')->willReturn($driver);
        $pdo->method('query')->willReturn($statement);

        return $pdo;
    }

    private function connection(PDO $native): Connection
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('getNativeConnection')->willReturn($native);

        return $connection;
    }
}
