<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use DateTimeImmutable;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationClearedEvent;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationFailedEvent;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Tests\Database\PhoneVerificationRaceTest;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

use function array_filter;
use function array_values;

/**
 * Audit ZKN-M-1 / ZKN-L-1 (2.12.0): a confirm and a number change of the same account from two requests (two entity
 * managers, two connections to the same database). Whatever the order, the new number is never left verified:
 *
 * - the confirm request loaded the old number, the other request committed the new one, then the confirm writes: its
 *   conditional UPDATE matches no row (number changed);
 * - the other request loaded the account before the confirm committed and saves the new number after it: the
 *   number-change UPDATE also clears the verified field its stale copy does not show.
 *
 * The real-server version (row locks held across connections) is {@see PhoneVerificationRaceTest}.
 */
final class PhoneVerificationRaceKernelTest extends PhoneVerificationKernelTestCase
{
    private const MEMBER = 'member@example.com';

    private const OTHER_NUMBER = '+34 611 000 333';

    private ?EntityManagerInterface $other = null;

    protected function tearDown(): void
    {
        $this->other?->getConnection()->close();
        $this->other = null;
        parent::tearDown();
    }

    public function testAConfirmAfterANumberChangeCommittedIsRefused(): void
    {
        $request = $this->sessionRequest();
        $mine    = $this->user(self::MEMBER);
        self::assertTrue($this->manager()->send($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        $code = $this->notifier()->lastCode();

        // The other request saves the new number; this request's copy still holds the old one.
        $theirs = $this->otherManager()->find(KernelUser::class, self::MEMBER);
        self::assertInstanceOf(KernelUser::class, $theirs);
        $theirs->setPhone(self::OTHER_NUMBER);
        $this->otherManager()->flush();

        self::assertSame(PhoneVerificationCheck::NumberChanged, $this->manager()->confirm($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification, $code));
        self::assertNull($mine->getPhoneVerifiedAt(), 'nothing written on the stale copy');
        self::assertSame([self::OTHER_NUMBER, null], $this->row());
        $failed = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationFailedEvent));
        self::assertCount(1, $failed);
        self::assertSame(PhoneVerificationFailedEvent::REASON_NUMBER_CHANGED, $failed[0]->reason);
        // The code died with the refusal.
        self::assertSame(PhoneVerificationCheck::Missing, $this->manager()->confirm($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification, $code));
    }

    public function testANumberChangeLoadedBeforeTheConfirmClearsIt(): void
    {
        // The other request loads the unverified account first.
        $theirs = $this->otherManager()->find(KernelUser::class, self::MEMBER);
        self::assertInstanceOf(KernelUser::class, $theirs);

        $request = $this->sessionRequest();
        $mine    = $this->user(self::MEMBER);
        self::assertTrue($this->manager()->send($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        self::assertSame(PhoneVerificationCheck::Verified, $this->manager()->confirm($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification, $this->notifier()->lastCode()));
        self::assertNotNull($mine->getPhoneVerifiedAt());
        self::assertNotNull($this->row()[1], 'the verification is stored');
        // This request's manager already holds the written value: a later flush writes nothing.
        $this->em()->getUnitOfWork()->computeChangeSets();
        self::assertSame([], $this->em()->getUnitOfWork()->getEntityChangeSet($mine));

        // Then it saves the new number from its stale copy (verified field null in memory).
        self::assertNull($theirs->getPhoneVerifiedAt());
        $theirs->setPhone(self::OTHER_NUMBER);
        $this->otherManager()->flush();

        self::assertSame([self::OTHER_NUMBER, null], $this->row());
        // Its copy did not show a verification: no "cleared" event (nothing it knew of was cleared).
        self::assertSame([], array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationClearedEvent)));
    }

    public function testANumberChangedInTheSameFlushAsTheVerifiedFieldIsNotVerified(): void
    {
        $user = $this->user(self::MEMBER);
        $user->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-01'));
        $this->em()->flush();

        // A host form that binds both fields (the date re-submitted as a new instance) and edits the number.
        $user = $this->user(self::MEMBER);
        $user->setPhone(self::OTHER_NUMBER)->setPhoneVerifiedAt(new DateTimeImmutable('2026-12-15 10:00:00'));
        $this->em()->flush();

        self::assertSame([self::OTHER_NUMBER, null], $this->row());
        self::assertNull($user->getPhoneVerifiedAt());
        $cleared = array_values(array_filter($this->events, static fn (object $e): bool => $e instanceof PhoneVerificationClearedEvent));
        self::assertCount(1, $cleared);
    }

    public function testAVerifiedAccountWhoseLoadedNumberIsNoLongerCanonicalIsRefused(): void
    {
        // The stored number was rewritten (outside Doctrine) after this request loaded the account.
        $request = $this->sessionRequest();
        $mine    = $this->user(self::MEMBER);
        self::assertTrue($this->manager()->send($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        $this->em()->getConnection()->executeStatement("UPDATE kernel_users SET phone = '+34600111222' WHERE email = ?", [self::MEMBER]);

        // Same canonical number, other spelling: the conditional statement matches the loaded spelling only (refused).
        self::assertSame(PhoneVerificationCheck::NumberChanged, $this->manager()->confirm($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification, $this->notifier()->lastCode()));
        self::assertSame(['+34600111222', null], $this->row());
    }

    public function testANumberChangedInMemoryButNotStoredIsNotVerified(): void
    {
        // The code was sent to a number this request set but never stored: the row still holds the old one.
        $request = $this->sessionRequest();
        $mine    = $this->user(self::MEMBER);
        $mine->setPhone(self::OTHER_NUMBER);
        self::assertTrue($this->manager()->send($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification)->sent());

        self::assertSame(PhoneVerificationCheck::NumberChanged, $this->manager()->confirm($request, $mine, $this->profile(), PhoneVerificationPurpose::Verification, $this->notifier()->lastCode()));
        self::assertSame(['+34 600 111 222', null], $this->row());
    }

    /**
     * Another request's entity manager: its own connection to the same database, the same listeners.
     */
    private function otherManager(): EntityManagerInterface
    {
        if (!$this->other instanceof EntityManagerInterface) {
            $mine        = $this->em();
            $connection  = DriverManager::getConnection($mine->getConnection()->getParams(), $mine->getConnection()->getConfiguration());
            $this->other = new EntityManager($connection, $mine->getConfiguration(), self::eventManager($mine));
        }

        return $this->other;
    }

    /**
     * The stored number and verified field.
     *
     * @return array{mixed, mixed}
     */
    private function row(): array
    {
        $verified = $this->em()->getClassMetadata(KernelUser::class)->getColumnName('phoneVerifiedAt');
        $row      = $this->em()->getConnection()->fetchAssociative('SELECT phone, ' . $verified . ' AS verified FROM kernel_users WHERE email = ?', [self::MEMBER]);
        self::assertIsArray($row);

        return [$row['phone'], $row['verified']];
    }

    private function profile(): ProfileSettings
    {
        $profiles = self::getContainer()->get(ProfileRegistry::class);
        self::assertInstanceOf(ProfileRegistry::class, $profiles);

        return $profiles->getDefault();
    }

    private function sessionRequest(): Request
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private static function eventManager(EntityManagerInterface $manager): EventManager
    {
        $events = $manager->getEventManager();
        self::assertInstanceOf(EventManager::class, $events);

        return $events;
    }
}
