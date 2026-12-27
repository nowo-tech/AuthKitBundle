<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\CredentialHealth;

use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Logging\Middleware;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialSecretChangeListener;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Support\SingleManagerRegistry;
use Nowo\TransactionDoctrine\WriteUnit\CommitLedger;
use Nowo\TransactionDoctrine\WriteUnit\Dbal\CommitTrackingMiddleware;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\AbstractLogger;
use Stringable;

use function assert;
use function is_array;
use function is_string;
use function sys_get_temp_dir;

use const PHP_VERSION_ID;

/**
 * 2.16.0: a SQLite entity manager (in memory, or on a file) with the social credential table, a query log and a collecting PSR-14
 * dispatcher, for the credential health tests.
 */
final class CredentialHealthHarness
{
    public readonly EntityManagerInterface $em;

    public readonly SingleManagerRegistry $registry;

    public readonly CommitLedger $ledger;

    /** @var list<string> */
    public array $queries = [];

    /** @var list<object> */
    public array $events = [];

    /**
     * @param string|null $path a SQLite file (a second connection can reach it), in memory by default
     */
    public function __construct(?string $path = null)
    {
        $this->ledger = new CommitLedger();
        $config       = ORMSetup::createAttributeMetadataConfig([], true);
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        } else {
            $config->setProxyDir(sys_get_temp_dir() . '/nowo-credential-health-tests/proxies');
            $config->setProxyNamespace('NowoCredentialHealthTestProxies');
        }
        $config->setMetadataDriverImpl(new AttributeDriver([__DIR__ . '/../../../src/Entity']));
        $queries = &$this->queries;
        $config->setMiddlewares([new CommitTrackingMiddleware($this->ledger), new Middleware(new class($queries) extends AbstractLogger {
            /** @param list<string> $queries */
            public function __construct(private array &$queries)
            {
            }

            public function log($level, string|Stringable $message, array $context = []): void
            {
                if (isset($context['sql']) && is_string($context['sql'])) {
                    $this->queries[] = $context['sql'];
                }
            }
        })]);
        $this->em = new EntityManager(DriverManager::getConnection($path === null ? ['driver' => 'pdo_sqlite', 'memory' => true] : ['driver' => 'pdo_sqlite', 'path' => $path], $config), $config);
        $this->em->getEventManager()->addEventListener([Events::postPersist, Events::postUpdate], new SocialCredentialSecretChangeListener());
        $this->registry = new SingleManagerRegistry($this->em);
        (new SchemaTool($this->em))->createSchema([$this->em->getClassMetadata(SocialLoginCredential::class)]);
    }

    public function dispatcher(): EventDispatcherInterface
    {
        $events = &$this->events;

        return new class($events) implements EventDispatcherInterface {
            /** @param list<object> $events */
            public function __construct(private array &$events)
            {
            }

            public function dispatch(object $event): object
            {
                $this->events[] = $event;

                return $event;
            }
        };
    }

    public function credential(string $provider, string $secret = 'not-a-real-secret', bool $enabled = true, ?string $issuer = null, string $clientId = '00000000-0000-0000-0000-0000cafe1a2b'): SocialLoginCredential
    {
        $credential = (new SocialLoginCredential())
            ->setProvider($provider)
            ->setLabel('Host label with admin@example.com and https://example.com')
            ->setClientId($clientId)
            ->setClientSecret($secret)
            ->setEnabled($enabled)
            ->setIssuer($issuer);
        $this->em->persist($credential);
        $this->em->flush();

        return $credential;
    }

    /**
     * @return array<string, mixed>
     */
    public function row(SocialLoginCredential $credential): array
    {
        $row = $this->em->getConnection()->fetchAssociative('SELECT * FROM auth_kit_social_credential WHERE id = ?', [$credential->getId()]);
        assert(is_array($row));

        return $row;
    }

    public static function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-27 ' . $time);
    }
}
