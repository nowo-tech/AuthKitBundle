<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception as DbalException;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManager;
use Nowo\AuthKitBundle\CredentialHealth\HostSchema;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Database\Support\LoadDatabaseTestCase;
use Nowo\AuthKitBundle\Tests\Support\SingleManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\MockClock;

use function extension_loaded;

/**
 * 2.16.2 (credential health): an application that chooses the schema of a tenant at run time (PostgreSQL). The other
 * servers have no such setting; there each test only checks that nothing is asked.
 */
final class CredentialOutcomeSchemaTest extends LoadDatabaseTestCase
{
    private const TABLE = 'auth_kit_social_credential';

    private const TENANT = 'nowo_tenant_b';

    private SocialLoginCredential $credential;

    protected function setUp(): void
    {
        parent::setUp();
        $this->credential = (new SocialLoginCredential())
            ->setProvider('microsoft')
            ->setLabel('Microsoft')
            ->setClientId('00000000-0000-0000-0000-0000cafe1a2b')
            ->setClientSecret('not-a-real-secret');
        $this->em->persist($this->credential);
        $this->em->flush();
        if ($this->onPostgreSql()) {
            $this->dropTenant();
            $this->connection()->executeStatement('CREATE ROLE ' . self::TENANT);
            $this->connection()->executeStatement('CREATE SCHEMA ' . self::TENANT . ' AUTHORIZATION ' . self::TENANT);
            $this->connection()->executeStatement('CREATE TABLE ' . self::TENANT . '.' . self::TABLE . ' (LIKE public.' . self::TABLE . ')');
            $this->connection()->executeStatement('INSERT INTO ' . self::TENANT . '.' . self::TABLE . ' SELECT * FROM public.' . self::TABLE);
            $this->connection()->executeStatement('ALTER TABLE ' . self::TENANT . '.' . self::TABLE . ' OWNER TO ' . self::TENANT);
        }
    }

    protected function tearDown(): void
    {
        // Not set when the test was skipped for want of a database.
        if (isset($this->credential) && $this->onPostgreSql()) {
            $this->dropTenant();
        }
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{bool, list<string>, bool, string}>
     */
    public static function sessions(): iterable
    {
        foreach (['PDO' => false, 'pgsql' => true] as $driver => $extension) {
            foreach (['' => false, ', in a transaction' => true] as $suffix => $transaction) {
                yield $driver . ', default schema' . $suffix => [$extension, [], $transaction, 'public'];
                yield $driver . ', search_path' . $suffix => [$extension, ['SET search_path TO ' . self::TENANT . ', public'], $transaction, self::TENANT];
                yield $driver . ', role' . $suffix => [$extension, ['SET ROLE ' . self::TENANT], $transaction, self::TENANT];
            }
        }
    }

    /**
     * @param list<string> $statements
     */
    #[DataProvider('sessions')]
    public function testTheOutcomeIsStoredInTheSchemaOfTheApplication(bool $extension, array $statements, bool $transaction, string $schema): void
    {
        $host = $this->host($extension);
        if (!$host instanceof Connection) {
            return;
        }
        foreach ($statements as $statement) {
            $host->executeStatement($statement);
        }
        if ($transaction) {
            $host->beginTransaction();
            $host->fetchOne('SELECT 1');
        }
        for ($i = 0; $i < 3; ++$i) {
            $this->record($host);
        }

        self::assertSame($schema === 'public' ? 1 : 0, $this->recorded('public'));
        self::assertSame($schema === self::TENANT ? 1 : 0, $this->recorded(self::TENANT));
        self::assertSame($transaction, $host->isTransactionActive());
        self::assertSame(2, (int) $host->fetchOne('SELECT 1 + 1'));
        $host->close();
    }

    /**
     * The session of the application ended: nothing is stored in either schema, and the application gets its own error.
     */
    #[DataProvider('drivers')]
    public function testAnEndedSessionIsNotAsked(bool $extension): void
    {
        $errors = [];
        foreach ([false, true] as $record) {
            $host = $this->host($extension);
            if (!$host instanceof Connection) {
                return;
            }
            $host->executeStatement('SET search_path TO ' . self::TENANT);
            $this->connection()->fetchOne('SELECT pg_terminate_backend(' . (int) $host->fetchOne('SELECT pg_backend_pid()') . ', 5000)');
            if ($record) {
                $this->record($host);
            }
            try {
                $host->fetchOne('SELECT 1');
                self::fail('The session ended.');
            } catch (DbalException $error) {
                $errors[] = [$error::class, $error->getMessage()];
            }
            $host->close();
        }

        self::assertSame($errors[0], $errors[1]);
        self::assertSame([0, 0], [$this->recorded('public'), $this->recorded(self::TENANT)]);
    }

    /**
     * A schema that cannot be told (the transaction of the application is aborted): not stored in another one.
     */
    #[DataProvider('drivers')]
    public function testAnUnknownSchemaIsNotGuessed(bool $extension): void
    {
        $host = $this->host($extension);
        if (!$host instanceof Connection) {
            return;
        }
        $host->beginTransaction();
        try {
            $host->fetchOne('SELECT 1 / 0');
            self::fail('A division by zero.');
        } catch (DbalException) {
        }
        $this->record($host);
        self::assertSame([0, 0], [$this->recorded('public'), $this->recorded(self::TENANT)]);
        $host->rollBack();
        $host->close();
    }

    /**
     * One table of that name in the database, the usual case: the application's session is not asked for anything.
     */
    #[DataProvider('drivers')]
    public function testWithOneTableNothingDependsOnTheApplicationsSession(bool $extension): void
    {
        $host = $this->host($extension);
        if (!$host instanceof Connection) {
            return;
        }
        $this->dropTenant();
        $host->beginTransaction();
        try {
            $host->fetchOne('SELECT 1 / 0');
        } catch (DbalException) {
        }
        $this->record($host);
        self::assertSame(1, $this->rows('SELECT COUNT(*) FROM public.' . self::TABLE . " WHERE last_failure_category = 'expired'"));
        $host->rollBack();
        $host->close();
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function drivers(): iterable
    {
        yield 'PDO' => [false];
        yield 'pgsql' => [true];
    }

    /**
     * An open connection of the application; null on another server, once it was checked that nothing is asked there.
     */
    private function host(bool $extension): ?Connection
    {
        if (!$this->onPostgreSql()) {
            self::assertTrue(HostSchema::follow($this->connection(), $this->connection(), self::TABLE));

            return null;
        }
        if ($extension && !extension_loaded('pgsql')) {
            self::markTestSkipped('Needs ext-pgsql.');
        }
        $host = DriverManager::getConnection(($extension ? ['driver' => 'pgsql'] : []) + ['persistent' => false] + $this->connection()->getParams());
        $host->fetchOne('SELECT 1');

        return $host;
    }

    private function onPostgreSql(): bool
    {
        return $this->connection()->getDatabasePlatform() instanceof PostgreSQLPlatform;
    }

    private function dropTenant(): void
    {
        $this->connection()->executeStatement('DROP SCHEMA IF EXISTS ' . self::TENANT . ' CASCADE');
        $this->connection()->executeStatement('DROP ROLE IF EXISTS ' . self::TENANT);
    }

    private function record(Connection $host): void
    {
        $registry = new SingleManagerRegistry(new EntityManager($host, $this->em->getConfiguration()));
        (new SocialCredentialOutcomeRecorder($registry, new MockClock('2026-12-27 10:00:00')))->record($this->credential, TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
    }

    private function recorded(string $schema): int
    {
        return $this->rows('SELECT COUNT(*) FROM ' . $schema . '.' . self::TABLE . " WHERE last_failure_category = 'expired'");
    }
}
