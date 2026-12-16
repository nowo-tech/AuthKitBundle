<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Database;

use DateTimeImmutable;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationRecorder;
use Nowo\AuthKitBundle\Port\Internal\UserWriterInterface;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Tests\Database\Support\DatabaseTestKernel;
use Nowo\AuthKitBundle\Tests\Database\Support\LoadDatabaseTestCase;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

use function microtime;
use function sprintf;

/**
 * 2.12.0 (audit ZKN-M-1, REQ-RUNTIME-003), two sessions on MySQL 8.4 / MariaDB 11.4 / PostgreSQL 16: a phone
 * verification and a number change of the same account never leave the new number verified.
 *
 * - The verification is a conditional UPDATE on the number the request loaded: waiting on a peer that holds the number
 *   change, it follows the peer's outcome (refused when the peer commits, written when it rolls back).
 * - A number change saved from a copy loaded before the verification committed clears the stored verification anyway.
 */
#[Group('database')]
final class PhoneVerificationRaceTest extends LoadDatabaseTestCase
{
    private const EMAIL = 'phone@example.com';

    private const NUMBER = '+34600111222';

    private const NEW_NUMBER = '+34611000333';

    private ?EntityManagerInterface $secondManager = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kernel->shutdown();
        $this->kernel = new DatabaseTestKernel('test_phone', true);
        $this->kernel->boot();
        $this->em = $this->get('doctrine.orm.entity_manager', EntityManagerInterface::class);
        $this->em->persist((new KernelUser())->setEmail(self::EMAIL)->setPassword('unused-password')->setPhone(self::NUMBER));
        $this->em->flush();
        $this->em->clear();
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function outcomes(): iterable
    {
        yield 'the peer commits the new number' => [true];
        yield 'the peer rolls back' => [false];
    }

    #[DataProvider('outcomes')]
    public function testAVerificationWaitingOnANumberChangeFollowsItsOutcome(bool $commit): void
    {
        $user = $this->em->find(KernelUser::class, self::EMAIL);
        self::assertInstanceOf(KernelUser::class, $user);
        $peer = $this->otherSession();
        self::assertSame('OK', $peer->execute('BEGIN'));
        self::assertSame('OK', $peer->execute(sprintf("UPDATE kernel_users SET phone = '%s', %s = NULL WHERE email = '%s'", self::NEW_NUMBER, $this->verifiedColumn(), self::EMAIL)));
        $peer->send($this->sleepStatement(1.0));
        $peer->send($commit ? 'COMMIT' : 'ROLLBACK');

        $started  = microtime(true);
        $recorded = $this->recorder()->record($this->profile(), $user, self::NUMBER, new DateTimeImmutable('2026-12-15 10:00:00'));

        self::assertGreaterThan(0.5, microtime(true) - $started, 'the verification waited for the peer');
        self::assertSame('OK', $peer->await(), 'the sleep');
        self::assertSame('OK', $peer->await(), 'the end of the peer change');
        self::assertSame(!$commit, $recorded);
        $row = $this->connection()->fetchAssociative('SELECT phone, ' . $this->verifiedColumn() . ' AS verified FROM kernel_users WHERE email = ?', [self::EMAIL]);
        self::assertIsArray($row);
        self::assertSame($commit ? self::NEW_NUMBER : self::NUMBER, $row['phone']);
        self::assertSame($commit, $row['verified'] === null, $commit ? 'the new number is not verified' : 'the old number is verified');
        $this->assertHealthy();
    }

    public function testANumberChangeFromACopyLoadedBeforeTheVerificationClearsIt(): void
    {
        $theirs = $this->otherManager()->find(KernelUser::class, self::EMAIL);
        self::assertInstanceOf(KernelUser::class, $theirs);
        $user = $this->em->find(KernelUser::class, self::EMAIL);
        self::assertInstanceOf(KernelUser::class, $user);
        self::assertTrue($this->recorder()->record($this->profile(), $user, self::NUMBER, new DateTimeImmutable('2026-12-15 10:00:00')));
        self::assertNotNull($this->connection()->fetchOne('SELECT ' . $this->verifiedColumn() . ' FROM kernel_users WHERE email = ?', [self::EMAIL]));

        $theirs->setPhone(self::NEW_NUMBER);
        $this->otherManager()->flush();
        $this->otherManager()->getConnection()->close();

        self::assertNull($this->connection()->fetchOne('SELECT ' . $this->verifiedColumn() . ' FROM kernel_users WHERE email = ?', [self::EMAIL]));
        $this->assertHealthy();
    }

    /**
     * Another request's entity manager: its own connection, the same listeners.
     */
    private function otherManager(): EntityManagerInterface
    {
        return $this->secondManager ??= new EntityManager(
            DriverManager::getConnection($this->em->getConnection()->getParams(), $this->em->getConnection()->getConfiguration()),
            $this->em->getConfiguration(),
            self::eventManager($this->em),
        );
    }

    private function recorder(): PhoneVerificationRecorder
    {
        return new PhoneVerificationRecorder(PropertyAccess::createPropertyAccessor(), new class implements UserWriterInterface {
            public function add(ProfileSettings $profile, UserInterface $user): void
            {
                throw new LogicException('Not used.');
            }

            public function remove(ProfileSettings $profile, UserInterface $user): void
            {
                throw new LogicException('Not used.');
            }

            public function changePassword(ProfileSettings $profile, PasswordAuthenticatedUserInterface $user, string $hashedPassword): void
            {
                throw new LogicException('Not used.');
            }

            public function save(ProfileSettings $profile, PasswordAuthenticatedUserInterface|UserInterface $user): void
            {
                throw new LogicException('The verification must be written by the conditional statement.');
            }
        }, doctrine: $this->get('doctrine', ManagerRegistry::class));
    }

    private function verifiedColumn(): string
    {
        // As the ORM writes it (unquoted: PostgreSQL folds it to lower case, the same for both).
        return $this->em->getClassMetadata(KernelUser::class)->getColumnName('phoneVerifiedAt');
    }

    private function profile(): ProfileSettings
    {
        return $this->get('load.profiles', ProfileRegistry::class)->getDefault();
    }

    private static function eventManager(EntityManagerInterface $manager): EventManager
    {
        $events = $manager->getEventManager();
        self::assertInstanceOf(EventManager::class, $events);

        return $events;
    }
}
