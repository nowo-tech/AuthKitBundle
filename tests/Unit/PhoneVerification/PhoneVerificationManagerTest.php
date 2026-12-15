<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\PhoneVerification;

use DateTimeImmutable;
use LogicException;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationSendOutcome;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationThrottle;
use Nowo\AuthKitBundle\Port\Internal\UserWriterInterface;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Tests\Integration\PhoneVerification\CapturingPhoneVerificationNotifier;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Edge cases of {@see PhoneVerificationManager} (2.12.0) the kernel tests do not reach: no session, no number, the
 * send limits, a profile without a key.
 */
final class PhoneVerificationManagerTest extends TestCase
{
    private CapturingPhoneVerificationNotifier $notifier;

    private ProfileRegistry $profiles;

    protected function setUp(): void
    {
        $this->notifier = new CapturingPhoneVerificationNotifier();
        $this->profiles = ProfileRegistryFactory::single(TestUser::class, [
            'qr_login'           => ['phone_field' => 'phone', 'phone_verified_field' => 'phoneVerifiedAt'],
            'phone_verification' => [
                'enabled'     => true,
                'hash_secret' => 'unit-secret',
                'rate_limit'  => ['per_user' => ['limit' => 1, 'window' => 3600]],
                'limiters'    => [],
            ],
        ]);
    }

    public function testNoSessionMeansNoCodeAndNoRecentSignIn(): void
    {
        $user    = $this->user('+34600111222');
        $request = new Request();

        self::assertSame(PhoneVerificationSendOutcome::UNAVAILABLE, $this->manager()->send($request, $user, $this->profile(), PhoneVerificationPurpose::Verification)->status);
        self::assertSame(PhoneVerificationCheck::Missing, $this->manager()->confirm($request, $user, $this->profile(), PhoneVerificationPurpose::Verification, '123456'));
        self::assertFalse($this->manager()->hasPendingCode($request, $user, $this->profile(), PhoneVerificationPurpose::Verification));
        self::assertFalse($this->manager()->isRecent($request, $user, $this->profile()));
        self::assertSame([], $this->notifier->sent);
    }

    public function testAnAccountWithoutAnE164NumberGetsNoCode(): void
    {
        self::assertSame(PhoneVerificationSendOutcome::NO_NUMBER, $this->manager()->send($this->request(), $this->user('600 111 222'), $this->profile(), PhoneVerificationPurpose::Verification)->status);
        self::assertSame(PhoneVerificationSendOutcome::NO_NUMBER, $this->manager()->send($this->request(), $this->user(null), $this->profile(), PhoneVerificationPurpose::Verification)->status);
    }

    public function testTheSendLimitRefusesTheNextSend(): void
    {
        $manager = $this->manager();
        $user    = $this->user('+34600111222');
        self::assertTrue($manager->send($this->request(), $user, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        self::assertSame(PhoneVerificationSendOutcome::THROTTLED, $manager->send($this->request(), $user, $this->profile(), PhoneVerificationPurpose::StepUp, 'challenge')->status);
        self::assertCount(1, $this->notifier->sent);
    }

    public function testAProfileWithoutAKeyIsAConfigurationError(): void
    {
        $profiles = ProfileRegistryFactory::single(TestUser::class, ['phone_verification' => ['enabled' => false]]);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('has no phone_verification.hash_secret');
        $this->manager()->secret($profiles->getDefault());
    }

    private function manager(): PhoneVerificationManager
    {
        $clock = new MockClock('2026-12-15 10:00:00');
        $locks = new LockFactory(new InMemoryStore());

        return new PhoneVerificationManager(
            $this->notifier,
            new PhoneVerificationCodes(new ArrayAdapter(), $locks, $clock),
            new PhoneVerificationThrottle(new AuthKitAttemptLimiter(new ArrayAdapter(), $locks)),
            $this->profiles,
            PropertyAccess::createPropertyAccessor(),
            new class implements UserWriterInterface {
                public function add(ProfileSettings $profile, UserInterface $user): void
                {
                }

                public function remove(ProfileSettings $profile, UserInterface $user): void
                {
                }

                public function changePassword(ProfileSettings $profile, PasswordAuthenticatedUserInterface $user, string $hashedPassword): void
                {
                }

                public function save(ProfileSettings $profile, PasswordAuthenticatedUserInterface|UserInterface $user): void
                {
                }
            },
            $clock,
        );
    }

    private function profile(): ProfileSettings
    {
        return $this->profiles->getDefault();
    }

    private function request(): Request
    {
        $request = new Request();
        // Not started yet: the manager starts it to bind the code.
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private function user(?string $phone): TestUser
    {
        $user = new TestUser('member@example.com');
        $user->setPhone($phone);
        $user->setPhoneVerifiedAt($phone === null ? null : new DateTimeImmutable('2026-12-01'));

        return $user;
    }
}
