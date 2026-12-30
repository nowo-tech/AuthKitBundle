<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Database;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception as DbalException;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\ORM\EntityManager;
use mysqli;
use Nowo\AuthKitBundle\CredentialHealth\IsolatedConnection;
use Nowo\AuthKitBundle\CredentialHealth\ServerSession;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcome;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Database\Support\LoadDatabaseTestCase;
use Nowo\AuthKitBundle\Tests\Support\Health\QueryLogMiddleware;
use Nowo\AuthKitBundle\Tests\Support\Health\SharedSessionMiddleware;
use Nowo\AuthKitBundle\Tests\Support\Health\StatementOnConnectMiddleware;
use Nowo\AuthKitBundle\Tests\Support\SingleManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\MockClock;
use Throwable;

use function error_reporting;
use function extension_loaded;
use function mysqli_report;
use function restore_error_handler;
use function set_error_handler;

use const MYSQLI_INIT_COMMAND;
use const MYSQLI_REPORT_ERROR;
use const MYSQLI_REPORT_STRICT;

/**
 * 2.16.2 (credential health): what a recorded outcome leaves of the application's own database session, on real MySQL,
 * MariaDB and PostgreSQL, with PDO and with mysqli / pgsql.
 */
final class CredentialOutcomeHostSessionTest extends LoadDatabaseTestCase
{
    private const HOST_TABLE = 'load_ballast';

    private Connection $observer;

    private SocialLoginCredential $credential;

    protected function setUp(): void
    {
        parent::setUp();
        $this->observer   = $this->connection();
        $this->credential = (new SocialLoginCredential())
            ->setProvider('microsoft')
            ->setLabel('Microsoft')
            ->setClientId('00000000-0000-0000-0000-0000cafe1a2b')
            ->setClientSecret('not-a-real-secret');
        $this->em->persist($this->credential);
        $this->em->flush();
    }

    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function hosts(): iterable
    {
        yield 'PDO' => [false, false];
        yield 'PDO, nested transaction' => [false, true];
        yield 'mysqli / pgsql' => [true, false];
        yield 'mysqli / pgsql, nested transaction' => [true, true];
    }

    /**
     * The application is inside a transaction and its connection ends. It gets the same error from its next statement with
     * and without a recorded outcome, and nothing it does afterwards is stored.
     */
    #[DataProvider('hosts')]
    public function testAnApplicationThatLostItsConnectionGetsItsOwnError(bool $extension, bool $nested): void
    {
        $expected = $this->lostTransaction($extension, $nested, false);
        self::assertInstanceOf(DbalException::class, $expected);
        $actual = $this->lostTransaction($extension, $nested, true);

        self::assertSame(0, $this->hostRows(), 'no row of the application is stored');
        self::assertSame([$expected::class, $expected->getMessage()], [$actual instanceof Throwable ? $actual::class : null, $actual?->getMessage()], 'the error of the next statement');
        self::assertTrue($this->recorded(), 'the outcome is recorded');
    }

    /**
     * A driver that shares one session between two connections: no write, and the open transaction is not committed.
     */
    #[DataProvider('sessions')]
    public function testATransactionOpenInASharedSessionIsLeftAlone(bool $extension, bool $autocommit): void
    {
        $configuration = new Configuration();
        $configuration->setMiddlewares([new SharedSessionMiddleware()]);
        $params = $this->hostParams($extension, $autocommit);
        $owner  = DriverManager::getConnection($params, $configuration);
        $owner->beginTransaction();
        $owner->executeStatement('INSERT INTO ' . self::HOST_TABLE . ' (id) VALUES (1)');

        $this->record(DriverManager::getConnection($params, $configuration));

        self::assertSame(0, $this->hostRows(), 'not committed');
        if ($this->onMySql()) {
            self::assertSame($autocommit ? 1 : 0, (int) $owner->fetchOne('SELECT @@SESSION.autocommit'), 'the setting is untouched');
        }
        $owner->rollBack();
        self::assertSame(0, $this->hostRows(), 'the application rolled back');
        self::assertFalse($this->recorded());
        $owner->close();
    }

    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function sessions(): iterable
    {
        yield 'PDO' => [false, true];
        yield 'PDO, autocommit off' => [false, false];
        yield 'mysqli / pgsql' => [true, true];
        yield 'mysqli / pgsql, autocommit off' => [true, false];
    }

    /**
     * One outcome after another: each one is stored.
     */
    #[DataProvider('applications')]
    public function testEveryOutcomeInARowIsStored(bool $extension, bool $open, bool $statement): void
    {
        $configuration = new Configuration();
        $configuration->setMiddlewares($statement ? [new StatementOnConnectMiddleware()] : []);
        $host = DriverManager::getConnection($this->hostParams($extension), $configuration);
        if ($open) {
            $host->fetchOne('SELECT 1');
        }
        $clock    = new MockClock('2026-12-27 10:00:00');
        $recorder = new SocialCredentialOutcomeRecorder(new SingleManagerRegistry(new EntityManager($host, $this->em->getConfiguration())), $clock);
        for ($i = 0; $i < 12; ++$i) {
            $clock->sleep(61);
            $recorder->record($this->credential, $i % 2 === 0 ? SocialCredentialOutcome::success() : TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client']));
            $column = $i % 2 === 0 ? 'last_success_at' : 'last_failure_at';
            self::assertSame(1, $this->rows('SELECT COUNT(*) FROM auth_kit_social_credential WHERE ' . $column . " = '" . $clock->now()->format('Y-m-d H:i:s') . "'"), 'outcome ' . $i);
        }
        self::assertSame($open, $host->isConnected(), 'the connection of the application is as it was');
        $host->close();
    }

    /**
     * @return iterable<string, array{bool, bool, bool}>
     */
    public static function applications(): iterable
    {
        foreach (['PDO' => false, 'mysqli / pgsql' => true] as $driver => $extension) {
            yield $driver . ', connection open' => [$extension, true, false];
            yield $driver . ', connection not open' => [$extension, false, false];
            yield $driver . ', connection not open, a statement on connect' => [$extension, false, true];
        }
    }

    /**
     * One native connection behind two DBAL connections: the same session, told without a statement.
     */
    #[DataProvider('drivers')]
    public function testTwoConnectionsWithOneNativeConnectionAreTheSameSession(bool $extension): void
    {
        $queries       = new QueryLogMiddleware();
        $configuration = new Configuration();
        $configuration->setMiddlewares([new SharedSessionMiddleware(), $queries]);
        $params = $this->hostParams($extension);
        $host   = DriverManager::getConnection($params, $configuration);
        $second = DriverManager::getConnection($params, $configuration);
        $host->getNativeConnection();

        self::assertTrue(ServerSession::same($host, $second));
        self::assertFalse(ServerSession::same($host, $this->observer));
        self::assertFalse(IsolatedConnection::separate($host, $second));
        self::assertSame([], $queries->statements);
        $second->close();
        $host->close();
    }

    /**
     * An application that reports mysqli errors as PHP warnings, without strict mode, gets none from the check.
     */
    public function testTheTransactionCheckGivesNoWarning(): void
    {
        $host = DriverManager::getConnection($this->hostParams(true));
        $host->executeStatement('BEGIN');
        $host->fetchOne('SELECT 1');
        $mysqli   = $host->getNativeConnection() instanceof mysqli;
        $warnings = [];
        $level    = error_reporting();
        // @phpstan-ignore frankenphp.worker.noSetErrorExceptionHandler (test process only, restored below)
        set_error_handler(static function (int $severity, string $message) use (&$warnings, $level): bool {
            // `@` lowers the level while it runs.
            if (error_reporting() === $level) {
                $warnings[] = $message;
            }

            return true;
        });
        if ($mysqli) {
            mysqli_report(MYSQLI_REPORT_ERROR);
        }
        try {
            $open = ServerSession::transactionOpen($host);
        } finally {
            if ($mysqli) {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            }
            restore_error_handler();
        }

        self::assertTrue($open);
        self::assertSame([], $warnings);
        $host->executeStatement('ROLLBACK');
        self::assertFalse(ServerSession::transactionOpen($host));
        $host->close();
    }

    /**
     * No statement goes through the application's connection, and its driver gives an id with nothing sent or left behind.
     */
    #[DataProvider('drivers')]
    public function testTheSessionIdIsReadOnTheNativeConnection(bool $extension): void
    {
        $queries       = new QueryLogMiddleware();
        $configuration = new Configuration();
        $configuration->setMiddlewares([$queries]);
        $host                = DriverManager::getConnection($this->hostParams($extension), $configuration);
        $id                  = (string) $host->fetchOne($this->onMySql() ? 'SELECT CONNECTION_ID()' : 'SELECT pg_backend_pid()');
        $queries->statements = [];

        self::assertSame($id, ServerSession::id($host));
        self::assertSame([], $queries->statements);
        self::assertSame(2, (int) $host->fetchOne('SELECT 1 + 1'));
        $host->beginTransaction();
        self::assertSame($id, ServerSession::id($host));
        $host->executeStatement('INSERT INTO ' . self::HOST_TABLE . ' (id) VALUES (1)');
        $host->commit();
        self::assertSame(1, $this->hostRows());

        $other = DriverManager::getConnection($this->hostParams($extension));
        self::assertNotSame($id, ServerSession::id($other));
        self::assertFalse(ServerSession::transactionOpen($other));
        $other->beginTransaction();
        self::assertTrue(ServerSession::transactionOpen($other));
        $other->rollBack();
        $other->close();
        $host->close();
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function drivers(): iterable
    {
        yield 'PDO' => [false];
        yield 'mysqli / pgsql' => [true];
    }

    /**
     * Begins a transaction, ends the connection from another session, records an outcome or not, and goes on.
     *
     * @return Throwable|null the first error the application gets
     */
    private function lostTransaction(bool $extension, bool $nested, bool $record): ?Throwable
    {
        $host = DriverManager::getConnection($this->hostParams($extension));
        $id   = (int) $host->fetchOne($this->onMySql() ? 'SELECT CONNECTION_ID()' : 'SELECT pg_backend_pid()');
        $host->beginTransaction();
        $host->executeStatement('INSERT INTO ' . self::HOST_TABLE . ' (id) VALUES (1)');
        $this->end($id);
        if ($record) {
            $this->record($host);
        }
        try {
            if ($nested) {
                $host->transactional(static fn (Connection $c): int|string => $c->executeStatement('INSERT INTO ' . self::HOST_TABLE . ' (id) VALUES (2)'));
            } else {
                $host->executeStatement('INSERT INTO ' . self::HOST_TABLE . ' (id) VALUES (2)');
            }
            $host->commit();
        } catch (Throwable $error) {
            return $error;
        } finally {
            $host->close();
        }

        return null;
    }

    private function end(int $id): void
    {
        $this->observer->executeStatement($this->onMySql() ? 'KILL ' . $id : 'SELECT pg_terminate_backend(' . $id . ')');
        $pause = $this->onMySql() ? 'SELECT SLEEP(0.05)' : 'SELECT pg_sleep(0.05)';
        $gone  = 'SELECT COUNT(*) FROM ' . ($this->onMySql() ? 'information_schema.processlist WHERE id = ' : 'pg_stat_activity WHERE pid = ') . $id;
        for ($i = 0; $i < 100 && (int) $this->observer->fetchOne($gone) !== 0; ++$i) {
            $this->observer->fetchOne($pause);
        }
        $this->observer->fetchOne($pause);
    }

    /**
     * @return array<string, mixed>
     */
    private function hostParams(bool $extension, bool $autocommit = true): array
    {
        $params = $this->databaseParams();
        $init   = 'SET autocommit = ' . ($autocommit ? '1' : '0');
        if (!$extension) {
            // 1002: PDO::MYSQL_ATTR_INIT_COMMAND (Pdo\Mysql::ATTR_INIT_COMMAND on PHP 8.4+).
            return $this->onMySql() ? ['driverOptions' => [1002 => $init]] + $params : $params;
        }
        $driver = $this->onMySql() ? 'mysqli' : 'pgsql';
        if (!extension_loaded($driver)) {
            self::markTestSkipped('Needs ext-' . $driver . '.');
        }

        return ['driver' => $driver] + ($this->onMySql() ? ['driverOptions' => [MYSQLI_INIT_COMMAND => $init]] : []) + $params;
    }

    private function onMySql(): bool
    {
        return $this->observer->getDatabasePlatform() instanceof AbstractMySQLPlatform;
    }

    private function hostRows(): int
    {
        return (int) $this->observer->fetchOne('SELECT COUNT(*) FROM ' . self::HOST_TABLE);
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseParams(): array
    {
        return ['persistent' => false] + $this->observer->getParams();
    }

    private function record(Connection $host): void
    {
        $registry = new SingleManagerRegistry(new EntityManager($host, $this->em->getConfiguration()));
        (new SocialCredentialOutcomeRecorder($registry, new MockClock('2026-12-27 10:00:00')))->record($this->credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
    }

    private function recorded(): bool
    {
        return $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'") === 1;
    }
}
