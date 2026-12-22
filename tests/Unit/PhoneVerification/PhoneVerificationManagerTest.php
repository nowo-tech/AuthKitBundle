<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\PhoneVerification;

use DateTimeImmutable;
use LogicException;
use Nowo\AuthKitBundle\PhoneVerification\E164PhoneNumberCanonicalizer;
use Nowo\AuthKitBundle\PhoneVerification\PhoneNumberCanonicalizerInterface;
use Nowo\AuthKitBundle\PhoneVerification\PhoneNumberMask;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationRecorder;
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
        $clock   = new MockClock('2026-12-15 10:00:00');
        $manager = $this->manager($clock);
        $user    = $this->user('+34600111222');
        self::assertTrue($manager->send($this->request(), $user, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        $clock->sleep(61);
        self::assertSame(PhoneVerificationSendOutcome::THROTTLED, $manager->send($this->request(), $user, $this->profile(), PhoneVerificationPurpose::Verification)->status);
        self::assertTrue($manager->send($this->request(), $user, $this->profile(), PhoneVerificationPurpose::StepUp, 'challenge')->sent(), 'The step-up has its own counters (2.15.0).');
        $clock->sleep(61);
        self::assertSame(PhoneVerificationSendOutcome::THROTTLED, $manager->send($this->request(), $user, $this->profile(), PhoneVerificationPurpose::StepUp, 'challenge')->status);
        self::assertCount(2, $this->notifier->sent);
    }

    public function testASendRefusedByTheCooldownKeepsTheSendWindows(): void
    {
        // Audit ZKN-I-3: two sends per hour; clicks inside the cooldown do not use them up.
        $this->profiles = ProfileRegistryFactory::single(TestUser::class, [
            'phone_verification' => ['enabled' => true, 'hash_secret' => 'unit-secret', 'resend_cooldown' => 60, 'rate_limit' => ['per_user' => ['limit' => 2, 'window' => 3600]], 'limiters' => []],
        ]);
        $clock   = new MockClock('2026-12-15 10:00:00');
        $manager = $this->manager($clock);
        $user    = $this->user('+34600111222');
        $request = $this->request();
        self::assertTrue($manager->send($request, $user, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        for ($i = 0; $i < 3; ++$i) {
            $outcome = $manager->send($request, $user, $this->profile(), PhoneVerificationPurpose::Verification);
            self::assertSame(PhoneVerificationSendOutcome::COOLDOWN, $outcome->status);
            self::assertSame(60, $outcome->retryAfter);
        }
        $clock->modify('+61 seconds');
        self::assertTrue($manager->send($request, $user, $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        self::assertCount(2, $this->notifier->sent);
    }

    public function testCodesGoToTheCanonicalNumber(): void
    {
        // Audit ZKN-L-6: a trunk-prefix spelling is sent to (and limited as) the canonical number.
        $canonicalizer = new class implements PhoneNumberCanonicalizerInterface {
            public function canonical(string $number): ?string
            {
                return $number === '+4407911123456' ? '+447911123456' : PhoneNumberMask::normalize($number);
            }
        };
        $manager = $this->manager(canonicalizer: $canonicalizer);
        self::assertSame('+447911123456', $manager->number($this->user('+4407911123456'), $this->profile()));
        self::assertTrue($manager->send($this->request(), $this->user('+4407911123456'), $this->profile(), PhoneVerificationPurpose::Verification)->sent());
        self::assertSame('+447911123456', $this->notifier->sent[0]['number']);
        self::assertSame('+447911123456', (new E164PhoneNumberCanonicalizer())->canonical(' +44 7911 123456 '));
        self::assertNull((new E164PhoneNumberCanonicalizer())->canonical('07911 123456'));
    }

    public function testAStoreWithoutDoctrineGetsThePlainWrite(): void
    {
        $saved    = [];
        $recorder = new PhoneVerificationRecorder(PropertyAccess::createPropertyAccessor(), $this->writer($saved));
        $user     = $this->user('+34600111222');
        $user->setPhoneVerifiedAt(null);
        self::assertTrue($recorder->record($this->profile(), $user, '+34600111222', new DateTimeImmutable('2026-12-15 10:00:00')));
        self::assertEquals(new DateTimeImmutable('2026-12-15 10:00:00'), $user->getPhoneVerifiedAt());
        self::assertSame([$user], $saved);
    }

    public function testAProfileWithoutAKeyIsAConfigurationError(): void
    {
        $profiles = ProfileRegistryFactory::single(TestUser::class, ['phone_verification' => ['enabled' => false]]);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('has no phone_verification.hash_secret');
        $this->manager()->secret($profiles->getDefault());
    }

    private function manager(?MockClock $clock = null, PhoneNumberCanonicalizerInterface $canonicalizer = new E164PhoneNumberCanonicalizer()): PhoneVerificationManager
    {
        $clock ??= new MockClock('2026-12-15 10:00:00');
        $locks = new LockFactory(new InMemoryStore());
        $saved = [];

        return new PhoneVerificationManager(
            $this->notifier,
            new PhoneVerificationCodes(new ArrayAdapter(), $locks, $clock),
            new PhoneVerificationThrottle(new AuthKitAttemptLimiter(new ArrayAdapter(), $locks)),
            $this->profiles,
            PropertyAccess::createPropertyAccessor(),
            $this->writer($saved),
            $clock,
            canonicalizer: $canonicalizer,
        );
    }

    /**
     * @param list<object> $saved receives the saved users
     */
    private function writer(array &$saved): UserWriterInterface
    {
        return new class($saved) implements UserWriterInterface {
            /**
             * @param list<object> $saved
             */
            public function __construct(private array &$saved)
            {
            }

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
                $this->saved[] = $user;
            }
        };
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
