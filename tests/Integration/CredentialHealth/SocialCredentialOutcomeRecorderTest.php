<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\CredentialHealth;

use DateTimeImmutable;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcome;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\EventSubscriber\StorageFailureSubscriber;
use Nowo\AuthKitBundle\Tests\Support\SingleManagerRegistry;
use Nowo\AuthKitBundle\Tests\Support\SqliteManagerRegistry;
use Nowo\CredentialHealthContract\CredentialKind;
use Nowo\CredentialHealthContract\CredentialRevokedEvent;
use Nowo\CredentialHealthContract\FailureCategory;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

use function array_pop;
use function bin2hex;
use function json_encode;
use function random_bytes;
use function sys_get_temp_dir;
use function unlink;

/**
 * 2.16.0: outcome writes (changes at once, same outcome at most once a minute, read first, write only when due) and
 * CredentialRevokedEvent once per transition, after the write.
 */
final class SocialCredentialOutcomeRecorderTest extends TestCase
{
    private CredentialHealthHarness $db;

    private MockClock $clock;

    private SocialCredentialOutcomeRecorder $recorder;

    protected function setUp(): void
    {
        $this->db       = new CredentialHealthHarness();
        $this->clock    = new MockClock(CredentialHealthHarness::at('10:00:00'));
        $this->recorder = new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, $this->db->dispatcher());
    }

    public function testASuccessIsWrittenThenThrottledForAMinute(): void
    {
        $credential = $this->db->credential('google');

        $this->record($credential, '10:00:00.700', SocialCredentialOutcome::success());
        self::assertSame('2026-12-27 10:00:00', $this->db->row($credential)['last_success_at'], 'second precision');

        $this->db->queries = [];
        $this->record($credential, '10:00:59', SocialCredentialOutcome::success());
        $queries = $this->db->queries;
        self::assertCount(1, $queries, 'a throttled outcome costs one plain read');
        self::assertStringStartsWith('SELECT ', $queries[0]);
        self::assertStringNotContainsString('FOR UPDATE', $queries[0]);
        self::assertSame('2026-12-27 10:00:00', $this->db->row($credential)['last_success_at'], 'same outcome within a minute: not written');

        $this->record($credential, '10:01:00', SocialCredentialOutcome::success());
        self::assertSame('2026-12-27 10:01:00', $this->db->row($credential)['last_success_at']);
    }

    public function testOutcomeChangesAreWrittenAtOnce(): void
    {
        $credential = $this->db->credential('microsoft');
        $auth       = TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000215]]);

        $this->record($credential, '10:00:00', SocialCredentialOutcome::success());
        $this->record($credential, '10:00:01', $auth);
        $row = $this->db->row($credential);
        self::assertSame('2026-12-27 10:00:01', $row['last_failure_at'], 'failure after a success: at once');
        self::assertSame('auth', $row['last_failure_category']);
        self::assertSame('4xx', $row['last_failure_status_class']);
        self::assertSame('AADSTS7000215', $row['last_failure_code']);

        $this->record($credential, '10:00:20', $auth);
        self::assertSame('2026-12-27 10:00:01', $this->db->row($credential)['last_failure_at'], 'same failure: throttled');

        $this->record($credential, '10:00:25', TokenEndpointOutcomes::transport());
        $row = $this->db->row($credential);
        self::assertSame('2026-12-27 10:00:25', $row['last_failure_at'], 'another category: at once');
        self::assertSame('transport', $row['last_failure_category']);
        self::assertSame('none', $row['last_failure_status_class']);
        self::assertNull($row['last_failure_code']);

        $this->record($credential, '10:00:30', TokenEndpointOutcomes::failure(503, []));
        self::assertSame('2026-12-27 10:00:30', $this->db->row($credential)['last_failure_at'], 'another status class: at once');

        $this->record($credential, '10:00:40', TokenEndpointOutcomes::failure(503, ['error' => 'server_error']));
        self::assertSame('server_error', $this->db->row($credential)['last_failure_code'], 'another code: at once');

        $this->record($credential, '10:01:40', TokenEndpointOutcomes::failure(503, ['error' => 'server_error']));
        self::assertSame('2026-12-27 10:01:40', $this->db->row($credential)['last_failure_at'], 'same failure after a minute');

        $this->record($credential, '10:01:41', SocialCredentialOutcome::success());
        self::assertSame('2026-12-27 10:01:41', $this->db->row($credential)['last_success_at'], 'recovery: at once although the last success is recent');
        self::assertSame([], $this->db->events, 'no clear signal, no event');
    }

    public function testAnExpiredSecretDispatchesOncePerTransition(): void
    {
        $credential = $this->db->credential('microsoft');
        $expired    = TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]);

        $this->record($credential, '10:00:00', $expired);
        self::assertCount(1, $this->db->events);
        $event = $this->db->events[0];
        self::assertInstanceOf(CredentialRevokedEvent::class, $event);
        self::assertSame('auth-kit', $event->kit);
        self::assertSame('social.microsoft.' . $credential->getId(), $event->key);
        self::assertSame('microsoft', $event->provider);
        self::assertSame(CredentialKind::ClientSecret, $event->kind);
        self::assertNull($event->tenantKey);
        self::assertSame(FailureCategory::Expired, $event->category);
        self::assertSame('AADSTS7000222', $event->code);
        self::assertSame('2026-12-27T10:00:00+00:00', $event->revokedAt->format('c'));
        $row = $this->db->row($credential);
        self::assertSame('expired', $row['last_failure_category']);
        self::assertNull($row['revoked_at'], 'an expired secret is not a revocation');

        $this->record($credential, '10:00:10', $expired);
        $this->record($credential, '10:02:00', $expired);
        self::assertCount(1, $this->db->events, 'the same state again: no event');
        self::assertSame('2026-12-27 10:02:00', $this->db->row($credential)['last_failure_at'], 'but the failure is refreshed once a minute');

        $this->db->queries = [];
        $this->record($credential, '10:03:00', TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client']));
        $this->record($credential, '10:03:30', TokenEndpointOutcomes::transport());
        $queries = $this->db->queries;
        $row     = $this->db->row($credential);
        self::assertSame('expired', $row['last_failure_category'], 'another failure never hides the expired state');
        self::assertSame('AADSTS7000222', $row['last_failure_code']);
        self::assertSame('2026-12-27 10:02:00', $row['last_failure_at']);
        self::assertCount(2, $queries, 'one read each, no write');
        $this->record($credential, '10:03:31', $expired);
        self::assertCount(1, $this->db->events, 'still the same state');

        $this->record($credential, '10:04:00', SocialCredentialOutcome::success());
        $this->record($credential, '10:04:00', $expired);
        self::assertCount(2, $this->db->events, 'a success re-arms it');
    }

    public function testADisabledApplicationIsARevocationOnce(): void
    {
        $credential = $this->db->credential('acme', issuer: 'https://login.microsoftonline.com/tenant/v2.0');
        $disabled   = TokenEndpointOutcomes::failure(400, ['error' => 'unauthorized_client', 'error_codes' => [7000112]]);

        $this->record($credential, '10:00:00', $disabled);
        $this->record($credential, '10:00:05', $disabled);
        $this->record($credential, '10:05:00', $disabled);

        self::assertCount(1, $this->db->events);
        $event = $this->db->events[0];
        self::assertInstanceOf(CredentialRevokedEvent::class, $event);
        self::assertSame(FailureCategory::Revoked, $event->category);
        self::assertSame('microsoft', $event->provider);
        self::assertSame('social.acme.' . $credential->getId(), $event->key);
        $sso = $this->db->credential('contoso');
        $sso->setEnterpriseSso(true);
        $this->db->em->flush();
        $this->record($sso, '10:00:01', $disabled);
        $ssoEvent = $this->db->events[1] ?? null;
        self::assertInstanceOf(CredentialRevokedEvent::class, $ssoEvent);
        self::assertSame('social.sso.' . $sso->getId(), $ssoEvent->key);
        array_pop($this->db->events);
        self::assertSame('2026-12-27 10:00:00', $this->db->row($credential)['revoked_at']);

        $this->record($credential, '10:06:00', SocialCredentialOutcome::success());
        self::assertNull($this->db->row($credential)['revoked_at'], 'a success clears the revocation');
        $this->record($credential, '10:07:00', $disabled);
        self::assertCount(2, $this->db->events);
    }

    public function testANewSecretRearmsTheRevocation(): void
    {
        $credential = $this->db->credential('microsoft');
        $credential->setSecretExpiresAt(new DateTimeImmutable('2027-03-01 00:00:00'));
        $this->db->em->flush();
        $disabled = TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]);
        $this->record($credential, '10:00:00', SocialCredentialOutcome::success());
        $this->record($credential, '10:00:01', $disabled);

        // The entity the host edits was loaded before the outcomes were written through DBAL (it holds nulls for
        // them): the new secret still clears them on the row, in the flush's transaction.
        $credential->setClientSecret('a-new-value');
        $this->db->em->flush();
        $row = $this->db->row($credential);
        foreach (['revoked_at', 'last_success_at', 'last_failure_at', 'last_failure_category', 'last_failure_status_class', 'last_failure_code'] as $column) {
            self::assertNull($row[$column], $column);
        }
        self::assertSame('2027-03-01 00:00:00', $row['secret_expires_at'], 'the typed expiry is kept');

        // Another flush without a new secret leaves what is recorded after it.
        $this->record($credential, '10:00:20', SocialCredentialOutcome::success());
        $credential->setLabel('Renamed');
        $this->db->em->flush();
        self::assertSame('2026-12-27 10:00:20', $this->db->row($credential)['last_success_at']);

        $this->record($credential, '10:00:30', $disabled);
        self::assertCount(2, $this->db->events);
    }

    public function testAFlushOfTheCallersEntityNeverOverwritesTheRecordedOutcome(): void
    {
        $credential = $this->db->credential('google');
        $this->record($credential, '10:00:00', SocialCredentialOutcome::success());

        $credential->setLabel('Renamed');
        $this->db->em->flush();

        self::assertSame('2026-12-27 10:00:00', $this->db->row($credential)['last_success_at']);
        self::assertNull($credential->getLastSuccessAt(), 'the caller\'s instance is not changed');
    }

    public function testNothingIsRecordedForANewCredentialOrAnUnmappedOne(): void
    {
        $this->recorder->record(new SocialLoginCredential(), SocialCredentialOutcome::success());

        $credential = $this->db->credential('google');
        $unmapped   = new SocialCredentialOutcomeRecorder(new SqliteManagerRegistry(['default' => []]), $this->clock);
        $unmapped->record($credential, SocialCredentialOutcome::success());

        self::assertNull($this->db->row($credential)['last_success_at']);
        self::assertSame([], $this->db->events);
    }

    public function testWithoutADispatcherTheTransitionIsStillRecorded(): void
    {
        $credential = $this->db->credential('microsoft');
        (new SocialCredentialOutcomeRecorder($this->db->registry))->record($credential, TokenEndpointOutcomes::failure(401, ['error_codes' => [7000222]]));

        self::assertSame('expired', $this->db->row($credential)['last_failure_category']);
    }

    public function testAFailureToRecordIsLoggedWithoutDetailAndNeverThrown(): void
    {
        $credential = $this->db->credential('google');
        $logger     = new class extends AbstractLogger {
            /** @var list<array{string, string, array<mixed>}> */
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [(string) $level, (string) $message, $context];
            }
        };
        $throwing = new class implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                throw new RuntimeException('a listener failed with the secret not-a-real-secret');
            }
        };

        (new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, $throwing, $logger))->record($credential, TokenEndpointOutcomes::failure(401, ['error_codes' => [7000222]]));
        self::assertSame('expired', $this->db->row($credential)['last_failure_category'], 'the write stands when a listener fails');
        $this->db->em->getConnection()->executeStatement('DROP TABLE auth_kit_social_credential');
        (new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, null, $logger))->record($credential, SocialCredentialOutcome::success());

        self::assertCount(2, $logger->records);
        self::assertSame(['warning', 'AuthKit could not dispatch CredentialRevokedEvent.', ['provider' => 'google', 'exception_class' => RuntimeException::class]], $logger->records[0]);
        self::assertSame('warning', $logger->records[1][0]);
        self::assertSame('AuthKit could not record the outcome of a social token exchange.', $logger->records[1][1]);
        self::assertStringNotContainsString('not-a-real-secret', (string) json_encode($logger->records));
    }

    public function testTheOutcomeWriteIsNotARequestCommit(): void
    {
        $credential = $this->db->credential('google');
        $main       = new Request();
        $sub        = new Request();
        $main->attributes->set(StorageFailureSubscriber::COMMITS_ATTRIBUTE, 7);
        $sub->attributes->set(StorageFailureSubscriber::COMMITS_ATTRIBUTE, 7);
        $requests = new RequestStack();
        $requests->push($main);
        $requests->push($sub);
        $recorder = new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, null, null, $this->db->ledger, $requests);

        $before = $this->db->ledger->count();
        $recorder->record($credential, SocialCredentialOutcome::success());
        $delta = $this->db->ledger->count() - $before;

        self::assertGreaterThan(0, $delta, 'the auto-committed UPDATE is a durable write for the ledger');
        self::assertSame(7 + $delta, $main->attributes->get(StorageFailureSubscriber::COMMITS_ATTRIBUTE));
        self::assertSame(7 + $delta, $sub->attributes->get(StorageFailureSubscriber::COMMITS_ATTRIBUTE));

        // A request without a watermark, or only a main request, is handled; nothing else is touched.
        $alone = new RequestStack();
        $plain = new Request();
        $alone->push($plain);
        (new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, null, null, $this->db->ledger, $alone))->record($credential, TokenEndpointOutcomes::transport());
        self::assertFalse($plain->attributes->has(StorageFailureSubscriber::COMMITS_ATTRIBUTE));
        (new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, null, null, $this->db->ledger))->record($credential, TokenEndpointOutcomes::transport());
    }

    public function testAThrottledOutcomeLeavesTheWatermark(): void
    {
        $credential = $this->db->credential('google');
        $this->recorder->record($credential, SocialCredentialOutcome::success());
        $request = new Request();
        $request->attributes->set(StorageFailureSubscriber::COMMITS_ATTRIBUTE, 3);
        $requests = new RequestStack();
        $requests->push($request);

        (new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, null, null, $this->db->ledger, $requests))->record($credential, SocialCredentialOutcome::success());

        self::assertSame(3, $request->attributes->get(StorageFailureSubscriber::COMMITS_ATTRIBUTE), 'nothing written, nothing to take out');
    }

    public function testInsideTheHostsTransactionTheOutcomeGoesThroughAConnectionOfItsOwn(): void
    {
        $file = sys_get_temp_dir() . '/nowo-credential-health-' . bin2hex(random_bytes(6)) . '.sqlite';
        try {
            $db         = new CredentialHealthHarness($file);
            $credential = $db->credential('microsoft');
            $host       = $db->em->getConnection();
            $host->beginTransaction();
            (new SocialCredentialOutcomeRecorder($db->registry, $this->clock, $db->dispatcher()))->record($credential, TokenEndpointOutcomes::failure(401, ['error_codes' => [7000222]]));
            self::assertSame(1, $host->getTransactionNestingLevel(), 'the host transaction is left as it was');
            $host->rollBack();

            self::assertSame('expired', $db->row($credential)['last_failure_category'], 'committed on its own: the host rollback does not undo it');
            self::assertCount(1, $db->events);
        } finally {
            @unlink($file);
        }
    }

    /**
     * 2.16.1 (audit ZRF-M1): a host connection with auto-commit off is always inside a transaction; the outcome goes
     * through the isolated connection, committed at once, never into the host's open transaction.
     */
    public function testAHostWithAutoCommitOffNeverHoldsTheOutcome(): void
    {
        $file = sys_get_temp_dir() . '/nowo-credential-health-' . bin2hex(random_bytes(6)) . '.sqlite';
        try {
            $db         = new CredentialHealthHarness($file);
            $credential = $db->credential('microsoft');
            $host       = $db->em->getConnection();
            $host->close();
            $host->setAutoCommit(false);
            (new SocialCredentialOutcomeRecorder($db->registry, $this->clock, $db->dispatcher()))->record($credential, TokenEndpointOutcomes::failure(401, ['error_codes' => [7000222]]));

            $reader = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file]);
            self::assertSame('expired', $reader->fetchOne('SELECT last_failure_category FROM auth_kit_social_credential WHERE id = ?', [$credential->getId()]), 'committed: another connection sees it');
            $reader->close();
            self::assertCount(1, $db->events);
            $host->close();
        } finally {
            @unlink($file);
        }
    }

    /**
     * 2.16.2: a primary / replica connection, outside a transaction of the host: the row is read on the primary, never
     * on a replica, which may lag (the one here has no table, so a read there fails).
     */
    public function testThePrimaryIsReadWithAPrimaryReplicaConnection(): void
    {
        $file    = sys_get_temp_dir() . '/nowo-credential-health-' . bin2hex(random_bytes(6)) . '.sqlite';
        $replica = $file . '-replica';
        try {
            $db         = new CredentialHealthHarness($file);
            $credential = $db->credential('microsoft');
            $config     = $db->em->getConfiguration();
            $host       = DriverManager::getConnection([
                'wrapperClass' => PrimaryReadReplicaConnection::class,
                'driver'       => 'pdo_sqlite',
                'primary'      => ['path' => $file],
                'replica'      => [['path' => $replica]],
            ], $config);
            $recorder = new SocialCredentialOutcomeRecorder(new SingleManagerRegistry(new EntityManager($host, $config)), $this->clock, $db->dispatcher());
            $recorder->record($credential, TokenEndpointOutcomes::failure(401, ['error_codes' => [7000222]]));

            self::assertSame('expired', $db->row($credential)['last_failure_category']);
            self::assertCount(1, $db->events);
            $host->close();
        } finally {
            @unlink($file);
            @unlink($replica);
        }
    }

    public function testInsideATransactionOnAnInMemoryDatabaseNothingIsRecorded(): void
    {
        $credential = $this->db->credential('google');
        $this->db->em->getConnection()->beginTransaction();
        $this->db->queries = [];
        $this->recorder->record($credential, SocialCredentialOutcome::success());
        $logger = $this->createMock(LoggerInterface::class);
        $levels = [];
        $logger->expects(self::exactly(3))->method('log')->with(self::anything(), self::stringContains('did not record'), ['provider' => 'google'])
            ->willReturnCallback(static function (mixed $level) use (&$levels): void {
                $levels[] = $level;
            });
        $recorder = new SocialCredentialOutcomeRecorder($this->db->registry, $this->clock, null, $logger);
        for ($i = 0; $i < 3; ++$i) {
            $recorder->record($credential, SocialCredentialOutcome::success());
        }
        self::assertSame(['notice', 'debug', 'debug'], $levels, 'once per process, then quiet');
        $queries = $this->db->queries;
        $this->db->em->getConnection()->rollBack();

        self::assertSame([], $queries, 'no second connection can reach it, and the host transaction is never joined');
    }

    public function testASuccessClearsOnlyARevocationRecordedBeforeTheExchangeStarted(): void
    {
        $credential = $this->db->credential('microsoft');
        $disabled   = TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]);
        $this->clock->modify(CredentialHealthHarness::at('10:00:00')->format('Y-m-d H:i:s.u'));
        $started = $this->recorder->startedAt();
        $this->record($credential, '10:00:05', $disabled);

        $this->clock->modify(CredentialHealthHarness::at('10:00:09')->format('Y-m-d H:i:s.u'));
        $this->recorder->record($credential, SocialCredentialOutcome::success(), $started);
        $row = $this->db->row($credential);
        self::assertSame('2026-12-27 10:00:09', $row['last_success_at'], 'the success is recorded');
        self::assertSame('2026-12-27 10:00:05', $row['revoked_at'], 'an exchange in flight never undoes a newer revocation');

        $this->clock->modify(CredentialHealthHarness::at('10:00:10')->format('Y-m-d H:i:s.u'));
        $this->recorder->record($credential, SocialCredentialOutcome::success(), $this->recorder->startedAt());
        self::assertNull($this->db->row($credential)['revoked_at'], 'one that started after it does');
    }

    public function testARevocationRecordedAfterTheReadIsKept(): void
    {
        $credential = $this->db->credential('microsoft');
        $this->record($credential, '10:00:00', TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]));
        $this->record($credential, '10:00:01', SocialCredentialOutcome::success());
        // Another request records a revocation between this request's read and write: the guarded UPDATE keeps it.
        $this->db->em->getConnection()->executeStatement("UPDATE auth_kit_social_credential SET revoked_at = '2026-12-27 10:02:00'");
        $this->clock->modify(CredentialHealthHarness::at('10:02:30')->format('Y-m-d H:i:s.u'));
        $this->recorder->record($credential, SocialCredentialOutcome::success(), CredentialHealthHarness::at('10:01:59'));

        self::assertSame('2026-12-27 10:02:00', $this->db->row($credential)['revoked_at']);
    }

    public function testADeletedRowIsNotWritten(): void
    {
        $credential = $this->db->credential('google');
        $this->db->em->getConnection()->executeStatement('DELETE FROM auth_kit_social_credential');
        $this->db->queries = [];
        $this->recorder->record($credential, TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]));

        self::assertCount(1, $this->db->queries, 'the read only');
        self::assertSame([], $this->db->events);
    }

    private function record(SocialLoginCredential $credential, string $time, ?SocialCredentialOutcome $outcome): void
    {
        $this->clock->modify(CredentialHealthHarness::at($time)->format('Y-m-d H:i:s.u'));
        $this->recorder->record($credential, $outcome);
    }
}
