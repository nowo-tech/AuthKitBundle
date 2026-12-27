<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\EventSubscriber\StorageFailureSubscriber;
use Nowo\CredentialHealthContract\CredentialRevokedEvent;
use Nowo\CredentialHealthContract\FailureCategory;
use Nowo\TransactionDoctrine\WriteUnit\CommitLedger;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Throwable;

use function array_map;
use function in_array;
use function is_int;
use function sprintf;

/**
 * 2.16.0 (credential health): records the outcome of a token exchange on the credential's row, for
 * {@see SocialCredentialHealthReporter}.
 *
 * - Read first, decide in PHP, write only when due: one plain SELECT of the row's outcome columns (no lock). An
 *   outcome change (success after a failure, failure after a success, another failure category, status class or
 *   code) is written at once; the same outcome again at most once a minute ({@see self::THROTTLE_SECONDS}), so a
 *   throttled exchange costs that one read.
 * - A provider's clear signal (Entra `AADSTS7000222`: the secret expired; `AADSTS7000112`: the application was
 *   disabled) is a transition: a conditional UPDATE that matches only a row not yet in that state, so of two
 *   concurrent requests only the one whose UPDATE moved the row dispatches {@see CredentialRevokedEvent} (after the
 *   write, when an event dispatcher is available). It re-arms when a success is recorded or the secret is replaced.
 * - A success clears `revoked_at` only when the exchange started after the revocation was recorded (a success that
 *   was already in flight never undoes a newer revocation).
 * - Never inside the host's transaction (audit ZRB-H1 class): outside a transaction the statements run on AuthKit's
 *   connection, each one auto-committed; inside one they go through a dedicated connection opened from the same
 *   parameters for this call and closed after it, so no row or gap lock is held until the host commits and a failed
 *   write never rolls the host's work back. An in-memory SQLite database (no second connection can reach it) is
 *   skipped inside a transaction. On PostgreSQL every write waits at most {@see self::LOCK_TIMEOUT} for a row lock.
 *
 * Never throws: a failure to record or to dispatch is logged with its class only and the sign-in goes on. Writes
 * through DBAL, never through the entity: the instance the caller holds is not changed and a later flush does not
 * touch these columns.
 *
 * Stateless (FrankenPHP worker mode, kernel reset off).
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final readonly class SocialCredentialOutcomeRecorder
{
    /** Same-outcome writes per credential are at most one per this many seconds. */
    public const THROTTLE_SECONDS = 60;

    /** PostgreSQL `lock_timeout` of an outcome write. */
    public const LOCK_TIMEOUT = '2s';

    private const COLUMNS = [
        'id'          => 'id',
        'success'     => 'lastSuccessAt',
        'failure'     => 'lastFailureAt',
        'category'    => 'lastFailureCategory',
        'statusClass' => 'lastFailureStatusClass',
        'code'        => 'lastFailureCode',
        'revoked'     => 'revokedAt',
    ];

    public function __construct(
        private ManagerRegistry $doctrine,
        private ?ClockInterface $clock = null,
        private ?EventDispatcherInterface $dispatcher = null,
        private ?LoggerInterface $logger = null,
        private ?CommitLedger $ledger = null,
        private ?RequestStack $requests = null,
    ) {
    }

    /** When an exchange starts: pass it to {@see self::record()} with its success. */
    public function startedAt(): DateTimeImmutable
    {
        return StoredDate::now($this->clock);
    }

    /**
     * @param DateTimeImmutable|null $startedAt when the exchange started ({@see self::startedAt()}); a success clears a
     *                                          revocation only when it is older than this (default: now)
     */
    public function record(SocialLoginCredential $credential, SocialCredentialOutcome $outcome, ?DateTimeImmutable $startedAt = null): void
    {
        $id = $credential->getId();
        if ($id === null) {
            return;
        }

        $moved = false;
        $now   = StoredDate::now($this->clock);
        try {
            $manager = $this->doctrine->getManagerForClass(SocialLoginCredential::class);
            if (!$manager instanceof EntityManagerInterface) {
                return;
            }
            $shared = $manager->getConnection();
            if (!$shared->isTransactionActive()) {
                $before = $this->ledger?->count();
                $moved  = $this->write($manager, $shared, $id, $outcome, $now, $startedAt ?? $now);
                $this->keepOutOfTheRequestCommits($before);
            } elseif (($isolated = $this->isolated($shared)) instanceof Connection) {
                try {
                    $before = $this->ledger?->count();
                    $moved  = $this->write($manager, $isolated, $id, $outcome, $now, $startedAt ?? $now);
                    $this->keepOutOfTheRequestCommits($before);
                } finally {
                    $isolated->close();
                }
            }
        } catch (Throwable $e) {
            $this->logger?->warning('AuthKit could not record the outcome of a social token exchange.', [
                'provider'        => $credential->getProvider(),
                'exception_class' => $e::class,
            ]);
        }

        if ($moved) {
            $this->dispatch($credential, $outcome, $now);
        }
    }

    /**
     * A connection of its own, from the parameters of AuthKit's connection: null for an in-memory SQLite database.
     */
    private function isolated(Connection $shared): ?Connection
    {
        $params = $shared->getParams();
        if (($params['memory'] ?? false) === true || in_array($params['path'] ?? null, [':memory:', ''], true)) {
            return null;
        }

        return DriverManager::getConnection($params, $shared->getConfiguration());
    }

    /**
     * @return bool whether a terminal outcome moved the row (a transition)
     */
    private function write(EntityManagerInterface $manager, Connection $connection, int $id, SocialCredentialOutcome $outcome, DateTimeImmutable $now, DateTimeImmutable $startedAt): bool
    {
        $platform = $connection->getDatabasePlatform();
        $metadata = $manager->getClassMetadata(SocialLoginCredential::class);
        $quotes   = $manager->getConfiguration()->getQuoteStrategy();
        $c        = array_map(static fn (string $field): string => $quotes->getColumnName($field, $metadata, $platform), self::COLUMNS);
        $table    = $quotes->getTableName($metadata, $platform);

        $row = $connection->fetchAssociative(
            sprintf('SELECT %s AS s, %s AS f, %s AS cat, %s AS cls, %s AS code, %s AS r FROM %s WHERE %s = :id', $c['success'], $c['failure'], $c['category'], $c['statusClass'], $c['code'], $c['revoked'], $table, $c['id']),
            ['id' => $id],
            ['id' => ParameterType::INTEGER],
        );
        if ($row === false) {
            return false;
        }
        $success   = StoredDate::parse($row['s'], $platform);
        $failure   = StoredDate::parse($row['f'], $platform);
        $revoked   = StoredDate::parse($row['r'], $platform);
        $threshold = $now->modify('-' . self::THROTTLE_SECONDS . ' seconds');
        $types     = ['id' => ParameterType::INTEGER, 'now' => Types::DATETIME_IMMUTABLE, 'started' => Types::DATETIME_IMMUTABLE];

        if ($outcome->success) {
            $clearsRevocation = $revoked instanceof DateTimeImmutable && $revoked < $startedAt;
            $due              = !$success instanceof DateTimeImmutable || $success <= $threshold
                || ($failure instanceof DateTimeImmutable && $failure >= $success) || $clearsRevocation;
            if ($due) {
                // The revocation is kept when it was recorded at or after the start of this exchange (also one that a
                // concurrent request recorded after our read).
                $sql = sprintf(
                    'UPDATE %1$s SET %2$s = :now, %3$s = CASE WHEN %3$s IS NOT NULL AND %3$s >= :started THEN %3$s ELSE NULL END WHERE %4$s = :id',
                    $table,
                    $c['success'],
                    $c['revoked'],
                    $c['id'],
                );
                $this->execute($connection, $sql, ['id' => $id, 'now' => $now, 'started' => $startedAt], $types);
            }

            return false;
        }

        $category   = $outcome->category ?? FailureCategory::Other;
        $parameters = ['id' => $id, 'now' => $now, 'category' => $category->value, 'statusClass' => $outcome->statusClass, 'code' => $outcome->code];
        $set        = sprintf('%s = :now, %s = :category, %s = :statusClass, %s = :code', $c['failure'], $c['category'], $c['statusClass'], $c['code']);
        $failing    = $failure instanceof DateTimeImmutable && (!$success instanceof DateTimeImmutable || $failure >= $success);

        if ($outcome->isTerminal()) {
            $inState = $category === FailureCategory::Revoked
                ? $revoked instanceof DateTimeImmutable
                : $failing && $row['cat'] === $category->value;
            if (!$inState) {
                // The transition: the same condition again in the UPDATE, so of two requests that both read the row
                // before either wrote, only one moves it and dispatches.
                $transition = $category === FailureCategory::Revoked
                    ? sprintf('%s IS NULL', $c['revoked'])
                    : sprintf('NOT (COALESCE(%1$s, \'\') = :category AND %2$s IS NOT NULL AND (%3$s IS NULL OR %2$s >= %3$s))', $c['category'], $c['failure'], $c['success']);
                $sql = sprintf(
                    'UPDATE %s SET %s%s WHERE %s = :id AND %s',
                    $table,
                    $set,
                    $category === FailureCategory::Revoked ? sprintf(', %s = :now', $c['revoked']) : '',
                    $c['id'],
                    $transition,
                );
                if ($this->execute($connection, $sql, $parameters, $types) === 1) {
                    return true;
                }
            }
        }

        $due = !$failing || $failure <= $threshold
            || ($row['cat'] ?? '') !== $category->value
            || ($row['cls'] ?? '') !== ($outcome->statusClass ?? '')
            || ($row['code'] ?? '') !== ($outcome->code ?? '');
        if ($due) {
            $this->execute($connection, sprintf('UPDATE %s SET %s WHERE %s = :id', $table, $set, $c['id']), $parameters, $types);
        }

        return false;
    }

    /**
     * One auto-committed statement; on PostgreSQL in a transaction of its own with a short `lock_timeout`, so it never
     * waits long for a row lock.
     *
     * @param array<string, mixed> $parameters
     * @param array<string, ParameterType|string> $types
     */
    private function execute(Connection $connection, string $sql, array $parameters, array $types): int
    {
        $run = static function () use ($connection, $sql, $parameters, $types): int {
            $rows = $connection->executeStatement($sql, $parameters, $types);

            return is_int($rows) ? $rows : (int) $rows;
        };
        if (!$connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return $run();
        }

        // PostgreSQL only: covered by tests/Database/CredentialOutcomeRaceTest on PostgreSQL 17.
        // @codeCoverageIgnoreStart
        return $connection->transactional(static function (Connection $connection) use ($run): int {
            $connection->executeStatement("SET LOCAL lock_timeout = '" . self::LOCK_TIMEOUT . "'");

            return $run();
        });
        // @codeCoverageIgnoreEnd
    }

    /**
     * The outcome write is idempotent bookkeeping, never a part of the request a retry would repeat: the auto-committed
     * statements it ran are taken out of the commit count the conflict answer compares against
     * ({@see StorageFailureSubscriber::COMMITS_ATTRIBUTE}), so a sign-in that then meets a lock conflict still answers
     * CONFLICT_001 (safe to send again). The ledger counts the writes of this process only, one request at a time.
     */
    private function keepOutOfTheRequestCommits(?int $before): void
    {
        if ($before === null || !$this->ledger instanceof CommitLedger || !$this->requests instanceof RequestStack) {
            return;
        }
        $delta = $this->ledger->count() - $before;
        if ($delta <= 0) {
            return;
        }
        $main    = $this->requests->getMainRequest();
        $current = $this->requests->getCurrentRequest();
        foreach ($current === $main ? [$main] : [$main, $current] as $request) {
            $commits = $request?->attributes->get(StorageFailureSubscriber::COMMITS_ATTRIBUTE);
            if (is_int($commits)) {
                $request->attributes->set(StorageFailureSubscriber::COMMITS_ATTRIBUTE, $commits + $delta);
            }
        }
    }

    /**
     * After the write, outside it: a listener that throws is logged with its class only.
     */
    private function dispatch(SocialLoginCredential $credential, SocialCredentialOutcome $outcome, DateTimeImmutable $now): void
    {
        if (!$this->dispatcher instanceof EventDispatcherInterface || !$outcome->category instanceof FailureCategory) {
            return;
        }
        try {
            $vendor = SocialCredentialIdentity::vendor($credential->getProvider(), $credential->getIssuer(), $credential->getTokenUrl());
            $this->dispatcher->dispatch(new CredentialRevokedEvent(
                SocialCredentialIdentity::KIT,
                SocialCredentialIdentity::key((int) $credential->getId(), $credential->getProvider()),
                $vendor,
                SocialCredentialIdentity::kind($vendor),
                null,
                $now,
                $outcome->category,
                $outcome->code,
            ));
        } catch (Throwable $e) {
            $this->logger?->warning('AuthKit could not dispatch CredentialRevokedEvent.', [
                'provider'        => $credential->getProvider(),
                'exception_class' => $e::class,
            ]);
        }
    }
}
