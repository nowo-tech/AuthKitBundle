<?php

declare(strict_types=1);

/*
 * One of two concurrent workers of tests/Database/CredentialOutcomeRaceTest (2.16.0, credential health; audit ZRB-H1
 * class): inside a host transaction that has already written (a row of load_ballast), it records the same clear signal
 * (Entra AADSTS7000222) on the same credential twice, then keeps the host transaction open for a second before it
 * commits, as a slow request would.
 *
 *   credential-outcome-writer.php <credential id> <ballast id> <start timestamp>
 *
 * Prints one JSON line: {events, recordSeconds, committed, error}.
 */

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Database\Support\DatabaseTestKernel;
use Psr\EventDispatcher\EventDispatcherInterface;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

[, $id, $ballast, $start] = $argv + [null, '0', '0', '0'];
$kernel                   = new DatabaseTestKernel('test', true);
$kernel->boot();
$registry = $kernel->getContainer()->get('doctrine');
assert($registry instanceof ManagerRegistry);
$manager = $registry->getManagerForClass(SocialLoginCredential::class);
assert($manager instanceof EntityManagerInterface);
$credential = $manager->find(SocialLoginCredential::class, (int) $id);
assert($credential instanceof SocialLoginCredential);
$host = $registry->getConnection();
assert($host instanceof Connection);

$dispatcher = new class implements EventDispatcherInterface {
    public int $events = 0;

    public function dispatch(object $event): object
    {
        ++$this->events;

        return $event;
    }
};
$recorder = new SocialCredentialOutcomeRecorder($registry, null, $dispatcher);
$expired  = TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]);

while (microtime(true) < (float) $start) {
    usleep(1000);
}

$result = ['events' => 0, 'recordSeconds' => 0.0, 'committed' => false, 'error' => null];
try {
    $host->beginTransaction();
    $host->executeStatement('INSERT INTO load_ballast (id) VALUES (' . (int) $ballast . ')');
    $started = microtime(true);
    $recorder->record($credential, $expired);
    $recorder->record($credential, $expired);
    $result['recordSeconds'] = microtime(true) - $started;
    usleep(1_000_000);
    $host->commit();
    $result['committed'] = true;
} catch (Throwable $failure) {
    $result['error'] = $failure::class;
}
$result['events'] = $dispatcher->events;

echo json_encode($result, \JSON_THROW_ON_ERROR), "\n";
