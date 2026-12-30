<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Database;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\AuthKitBundle\CredentialHealth\IsolatedConnection;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialHealthReporter;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcome;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Database\Support\DatabaseTestKernel;
use Nowo\AuthKitBundle\Tests\Database\Support\LoadDatabaseTestCase;
use Nowo\AuthKitBundle\Tests\Support\SingleManagerRegistry;
use Nowo\CredentialHealthContract\CredentialSource;
use Nowo\CredentialHealthContract\CredentialStatus;
use Nowo\CredentialHealthContract\ExpirySource;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\AbstractLogger;
use Stringable;
use Symfony\Component\Clock\MockClock;

use function fclose;
use function iterator_to_array;
use function json_decode;
use function microtime;
use function proc_close;
use function proc_open;
use function stream_get_contents;
use function trim;

use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

/**
 * 2.16.0 (credential health), on MySQL 8.4 / MariaDB 11.4 / PostgreSQL 17: the outcome recorder (read, then
 * conditional UPDATEs when due) and the reporter's one query on the real platforms; a transition another session made
 * first (our UPDATE waits for its row lock, re-reads the committed row, moves nothing and dispatches nothing); and two
 * workers inside host transactions (ZRB-H1 class).
 */
final class CredentialOutcomeRaceTest extends LoadDatabaseTestCase
{
    /** @var list<object> */
    private array $events = [];

    public function testOutcomesAndReportsOnThisPlatform(): void
    {
        $credential = $this->credential();
        $clock      = new MockClock('2026-12-27 10:00:00');
        $recorder   = $this->recorder($clock);

        $recorder->record($credential, SocialCredentialOutcome::success());
        $clock->modify('+30 seconds');
        $recorder->record($credential, SocialCredentialOutcome::success());
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_success_at = '2026-12-27 10:00:00'"), 'throttled');

        $clock->modify('+1 second');
        $recorder->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
        $recorder->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
        self::assertCount(1, $this->events, 'once per transition');

        $clock->modify('+1 second');
        $recorder->record($credential, TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]));
        self::assertCount(2, $this->events);
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE revoked_at = '2026-12-27 10:00:32'"));

        $reports = iterator_to_array((new SocialCredentialHealthReporter($this->registry(), $clock, 'admin_social_login_edit'))->report(), false);
        self::assertCount(1, $reports);
        self::assertSame(CredentialSource::Db, $reports[0]->source);
        self::assertSame(CredentialStatus::Revoked, $reports[0]->status);
        self::assertSame(ExpirySource::Typed, $reports[0]->expirySource);
        self::assertSame('2027-03-01', $reports[0]->expiresAt?->format('Y-m-d'));
        self::assertSame('2026-12-27 10:00:00', $reports[0]->lastSuccessAt?->format('Y-m-d H:i:s'));
        self::assertSame('AADSTS7000112', $reports[0]->lastFailureCode);
        self::assertSame(['provider' => 'microsoft'], $reports[0]->manageRouteParameters);
    }

    public function testATransitionAnotherSessionMadeFirstIsNotDispatchedAgain(): void
    {
        $credential = $this->credential();
        $peer       = $this->otherSession();
        self::assertSame('OK', $peer->execute('BEGIN'));
        self::assertSame('OK', $peer->execute("UPDATE auth_kit_social_credential SET last_failure_at = '2026-12-27 10:00:00', last_failure_category = 'expired', last_failure_status_class = '4xx', last_failure_code = 'AADSTS7000222' WHERE id = " . (int) $credential->getId()));
        $peer->send($this->sleepStatement(1.0));
        $peer->send('COMMIT');

        $started = microtime(true);
        $this->recorder(new MockClock('2026-12-27 10:00:00'))->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));

        self::assertGreaterThan(0.5, microtime(true) - $started, 'the UPDATE waited for the other session\'s row lock');
        self::assertSame('OK', $peer->await());
        self::assertSame('OK', $peer->await());
        self::assertSame([], $this->events, 'the other session moved the row: no second event');
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"));
        $this->assertHealthy();
    }

    /**
     * Audit ZRB-H1 class: two workers, each inside a host transaction that has already written, record the same clear
     * signal on the same credential. The outcome never joins the host transaction (a connection of its own, each
     * statement auto-committed): neither waits for the other's row lock until its host commits, no deadlock rolls a
     * host transaction back, both commit, and exactly one event is dispatched.
     */
    public function testTwoWorkersInsideHostTransactionsNeitherBlockNorDeadlock(): void
    {
        $credential = $this->credential();
        $start      = microtime(true) + 3.0;
        $processes  = [];
        foreach ([1, 2] as $ballast) {
            // Test-only helper processes; their output is read to the end below.
            // @phpstan-ignore frankenphp.classic.noUnlimitedIoTimeout
            $process = proc_open([PHP_BINARY, __DIR__ . '/Support/credential-outcome-writer.php', (string) $credential->getId(), (string) $ballast, (string) $start], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($process);
            $processes[] = [$process, $pipes];
        }
        $events = 0;
        foreach ($processes as [$process, $pipes]) {
            $out = (string) stream_get_contents($pipes[1]);
            $err = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $err . $out);
            /** @var array{events: int, recordSeconds: float, committed: bool, error: ?string} $result */
            $result = json_decode(trim($out), true, 512, JSON_THROW_ON_ERROR);
            self::assertNull($result['error'], 'no deadlock, no lock wait timeout');
            self::assertTrue($result['committed'], 'the host transaction committed');
            self::assertLessThan(0.8, $result['recordSeconds'], 'the outcome never waited for the other host transaction');
            $events += $result['events'];
        }

        self::assertSame(1, $events, 'one event for the one transition');
        self::assertSame(2, $this->rows('SELECT COUNT(*) FROM load_ballast'), 'both host writes committed');
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"));
    }

    /**
     * Audits ZRB-H1 / ZRC-H1, also on a persistent connection (AUTH_KIT_LOAD_DATABASE_PERSISTENT=1): inside a host
     * transaction the outcome goes through a session of its own, so the host's rollback does not undo it and its event
     * describes a committed write.
     */
    public function testInsideAHostTransactionTheOutcomeIsItsOwnSession(): void
    {
        $credential = $this->credential();
        $host       = $this->connection();
        $host->beginTransaction();
        $host->executeStatement('INSERT INTO load_ballast (id) VALUES (1)');
        $this->recorder(new MockClock('2026-12-27 10:00:00'))->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
        self::assertTrue($host->isTransactionActive(), 'the host transaction is left as it was');
        $host->rollBack();

        self::assertSame(0, $this->rows('SELECT COUNT(*) FROM load_ballast'), 'the host work is rolled back');
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"), 'the outcome was committed on its own');
        self::assertCount(1, $this->events);
        $this->assertHealthy();
    }

    /**
     * Audit ZRC-M1: a row lock another session holds fails the outcome write after about two seconds (MySQL / MariaDB
     * innodb_lock_wait_timeout, PostgreSQL lock_timeout), not the server default of 50 seconds or forever.
     */
    public function testAHeldRowLockFailsTheWriteInAboutTwoSeconds(): void
    {
        $credential = $this->credential();
        $peer       = $this->otherSession();
        self::assertSame('OK', $peer->execute('BEGIN'));
        self::assertSame('OK', $peer->execute("UPDATE auth_kit_social_credential SET label = 'locked' WHERE id = " . (int) $credential->getId()));
        $logger = new class extends AbstractLogger {
            /** @var list<string> */
            public array $messages = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->messages[] = (string) $message;
            }
        };

        $started = microtime(true);
        (new SocialCredentialOutcomeRecorder($this->registry(), new MockClock('2026-12-27 10:00:00'), null, $logger))->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
        $waited = microtime(true) - $started;
        self::assertSame('OK', $peer->execute('ROLLBACK'));

        self::assertGreaterThan(1.5, $waited, 'it waited for the lock');
        self::assertLessThan(6.0, $waited, 'about two seconds, not the server default');
        self::assertSame(['AuthKit could not record the outcome of a social token exchange.'], $logger->messages);
        self::assertSame(0, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"));
        $this->assertHealthy();
    }

    /**
     * Audit ZRC-L4: outcomes written through DBAL after the host loaded the credential are cleared by a new secret on the
     * row (the entity holds nulls for them, so only the listener's DBAL UPDATE in the flush clears them).
     */
    public function testANewSecretClearsOutcomesWrittenThroughDbal(): void
    {
        $credential = $this->credential();
        $recorder   = $this->recorder(new MockClock('2026-12-27 10:00:00'));
        $recorder->record($credential, SocialCredentialOutcome::success());
        $recorder->record($credential, TokenEndpointOutcomes::failure(400, ['error' => 'unauthorized_client', 'error_codes' => [7000112]]));
        self::assertSame(1, $this->rows('SELECT COUNT(*) FROM auth_kit_social_credential WHERE revoked_at IS NOT NULL AND last_success_at IS NOT NULL'));

        $credential->setClientSecret('another-not-real-secret');
        $this->em->flush();

        self::assertSame(1, $this->rows('SELECT COUNT(*) FROM auth_kit_social_credential WHERE revoked_at IS NULL AND last_success_at IS NULL AND last_failure_at IS NULL AND last_failure_category IS NULL AND last_failure_code IS NULL AND secret_expires_at IS NOT NULL'));
    }

    /**
     * 2.16.1 (audit ZRF-M1): a host configuration with auto-commit off (DoctrineBundle `auto_commit: false`). The outcome
     * goes through the isolated connection in auto-commit mode: another session sees it at once, and the isolated
     * connection keeps no transaction open (no row lock held).
     */
    public function testAHostWithAutoCommitOffStillCommitsTheOutcome(): void
    {
        $credential = $this->credential();
        $base       = $this->connection();
        $config     = clone $base->getConfiguration();
        $config->setAutoCommit(false);
        $host = DriverManager::getConnection($base->getParams(), $config);

        self::assertTrue(IsolatedConnection::run($host, function (Connection $isolated) use ($credential): bool {
            $isolated->executeStatement("UPDATE auth_kit_social_credential SET last_success_at = '2026-12-27 09:00:00' WHERE id = " . (int) $credential->getId());
            self::assertTrue($isolated->isAutoCommit());
            self::assertFalse($isolated->isTransactionActive(), 'no transaction open on the isolated connection');
            self::assertMatchesRegularExpression("/^VAL '?1'?$/", $this->otherSession()->value("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_success_at = '2026-12-27 09:00:00'"), 'committed while the isolated connection is still open');

            return true;
        }));

        $manager  = new EntityManager($host, $this->em->getConfiguration());
        $recorder = $this->recorder(new MockClock('2026-12-27 10:00:00'), new SingleManagerRegistry($manager));
        $recorder->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));

        self::assertMatchesRegularExpression("/^VAL '?1'?$/", $this->otherSession()->value("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"), 'the recorded outcome is committed');
        self::assertCount(1, $this->events);
        self::assertSame('OK', $this->otherSession()->execute("UPDATE auth_kit_social_credential SET label = 'free' WHERE id = " . (int) $credential->getId()), 'no row lock left behind');
        self::assertFalse($config->getAutoCommit(), 'the host configuration is untouched');
        $host->close();
    }

    /**
     * 2.16.2: an init command of the host turns the server session's autocommit off, which DBAL cannot see. The outcome
     * is committed all the same, and its event describes a committed write. PostgreSQL has no such setting.
     */
    public function testAnInitCommandThatTurnsAutocommitOffStillCommitsTheOutcome(): void
    {
        $credential = $this->credential();
        $base       = $this->connection();
        $params     = $base->getParams();
        if ($this->mysql()) {
            // PDO::MYSQL_ATTR_INIT_COMMAND (Pdo\Mysql::ATTR_INIT_COMMAND on PHP 8.4+).
            $params['driverOptions'] = [1002 => 'SET autocommit = 0'];
        }
        $host   = DriverManager::getConnection($params, $base->getConfiguration());
        $before = $this->mysql() ? (int) $host->fetchOne('SELECT @@SESSION.autocommit') : null;
        if ($this->mysql() && !DatabaseTestKernel::persistent()) {
            // PDO pools a persistent session by DSN and user: that leg gets the kernel's, opened without the command.
            self::assertSame(0, $before);
        }
        $recorder = $this->recorder(new MockClock('2026-12-27 10:00:00'), new SingleManagerRegistry(new EntityManager($host, $this->em->getConfiguration())));
        $recorder->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));

        self::assertCount(1, $this->events);
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"), 'committed: another session sees it');
        if ($this->mysql()) {
            self::assertSame($before, (int) $host->fetchOne('SELECT @@SESSION.autocommit'), 'the session of the host is untouched');
        }
        $host->close();
    }

    /**
     * 2.16.2: with a primary / replica connection the outcome is read and written on the primary, inside a transaction
     * of the host and outside one. The replica here is a database that does not exist, so any use of it fails.
     */
    public function testThePrimaryIsReadAndWrittenWithAPrimaryReplicaConnection(): void
    {
        $credential = $this->credential();
        $base       = $this->connection();
        $primary    = $base->getParams();
        $host       = DriverManager::getConnection([
            'wrapperClass'  => PrimaryReadReplicaConnection::class,
            'driver'        => $primary['driver'] ?? 'pdo_mysql',
            'serverVersion' => $primary['serverVersion'] ?? '',
            'primary'       => $primary,
            'replica'       => [['dbname' => 'auth_kit_no_such_replica'] + $primary],
        ], $base->getConfiguration());
        $clock    = new MockClock('2026-12-27 10:00:00');
        $recorder = $this->recorder($clock, new SingleManagerRegistry(new EntityManager($host, $this->em->getConfiguration())));

        $recorder->record($credential, SocialCredentialOutcome::success());
        self::assertSame(1, $this->rows('SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_success_at IS NOT NULL'), 'outside a transaction');

        $host->beginTransaction();
        $clock->modify('+1 second');
        $recorder->record($credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
        $host->rollBack();
        self::assertSame(1, $this->rows("SELECT COUNT(*) FROM auth_kit_social_credential WHERE last_failure_category = 'expired'"), 'inside a transaction of the host');
        self::assertCount(1, $this->events);
        $host->close();
    }

    private function credential(): SocialLoginCredential
    {
        $credential = (new SocialLoginCredential())
            ->setProvider('microsoft')
            ->setLabel('Microsoft')
            ->setClientId('00000000-0000-0000-0000-0000cafe1a2b')
            ->setClientSecret('not-a-real-secret')
            ->setSecretExpiresAt(new DateTimeImmutable('2027-03-01 00:00:00'));
        $this->em->persist($credential);
        $this->em->flush();

        return $credential;
    }

    private function recorder(MockClock $clock, ?ManagerRegistry $registry = null): SocialCredentialOutcomeRecorder
    {
        $events = &$this->events;

        return new SocialCredentialOutcomeRecorder($registry ?? $this->registry(), $clock, new class($events) implements EventDispatcherInterface {
            /** @param list<object> $events */
            public function __construct(private array &$events)
            {
            }

            public function dispatch(object $event): object
            {
                $this->events[] = $event;

                return $event;
            }
        });
    }

    private function registry(): ManagerRegistry
    {
        return $this->get('doctrine', ManagerRegistry::class);
    }
}
