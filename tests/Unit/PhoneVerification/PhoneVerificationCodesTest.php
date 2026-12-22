<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\PhoneVerification;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;

use function array_values;
use function count;
use function is_array;
use function microtime;

use const PHP_INT_MAX;

/**
 * Audit ZKN-L-2 (2.12.0): every save of a code item carries a deadline (the pool forgets an item's expiry when it is
 * saved again), so the keyed per-account data never outlives the code and its resend cooldown.
 */
final class PhoneVerificationCodesTest extends TestCase
{
    private const SECRET = 'unit-secret';

    private const SUBJECT = 'subject';

    private const NUMBER = '+34600111222';

    private const BINDING = 'session:abc';

    private ArrayAdapter $pool;

    private MockClock $clock;

    private PhoneVerificationCodes $codes;

    protected function setUp(): void
    {
        // The pool's default lifetime is 0 (never), as cache.app.
        $this->pool  = new ArrayAdapter();
        $this->clock = new MockClock('2026-12-15 10:00:00');
        $this->codes = new PhoneVerificationCodes($this->pool, new LockFactory(new InMemoryStore()), $this->clock);
    }

    public function testEverySaveKeepsTheDeadline(): void
    {
        $code = $this->issue(ttl: 600, cooldown: 60);
        self::assertLessThanOrEqual(600, $this->secondsLeft());

        // A wrong code re-saves the item: still the code's deadline.
        self::assertSame(PhoneVerificationCheck::Invalid, $this->check($code === '000000' ? '111111' : '000000'));
        self::assertLessThanOrEqual(600, $this->secondsLeft());

        // A dead code keeps its send time until the cooldown ends only.
        self::assertSame(PhoneVerificationCheck::Verified, $this->check($code));
        self::assertLessThanOrEqual(60, $this->secondsLeft());
        self::assertSame(60, $this->codes->cooldownRemaining(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, 60));
    }

    public function testTheCooldownIsEnforcedUnderTheLock(): void
    {
        $this->issue(ttl: 600, cooldown: 60);
        $this->clock->modify('+10 seconds');
        $second = $this->codes->issue(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, self::NUMBER, self::BINDING, 600, 5, 60);
        self::assertNull($second->code());
        self::assertSame(50, $second->retryAfter);
    }

    public function testAnItemPastItsDeadlinesIsDeleted(): void
    {
        $this->issue(ttl: 600, cooldown: 60);
        $this->clock->modify('+2 minutes');
        // The cooldown is over: the killed code leaves nothing behind.
        $this->codes->invalidate(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification);
        self::assertSame(0, $this->items());
        self::assertSame(0, $this->codes->cooldownRemaining(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, 60));
    }

    public function testAnItemOfTheOldShapeStillGetsADeadline(): void
    {
        $this->issue(ttl: 600, cooldown: 0);
        $this->clock->modify('+30 seconds');
        $this->codes->invalidate(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification);
        // No cooldown left: gone at once.
        self::assertSame(0, $this->items());
    }

    public function testTheWrongCodesOfAChallengeCountOverEveryCodeAndAccount(): void
    {
        $details = [];
        self::assertSame(PhoneVerificationCheck::Missing, $this->checkFor('one', '000000', $details), 'No code sent: nothing is counted.');
        $this->issue(ttl: 600, cooldown: 0);
        self::assertSame(PhoneVerificationCheck::Invalid, $this->checkFor('one', 'wrong', $details));
        self::assertSame(['remaining' => 2], $details);

        // A new code, another challenge: that one starts at its own maximum, the first one keeps its count.
        $code = $this->issue(ttl: 600, cooldown: 0);
        self::assertSame(PhoneVerificationCheck::Invalid, $this->checkFor('two', 'wrong', $details));
        self::assertSame(['remaining' => 2], $details);
        self::assertSame(PhoneVerificationCheck::Invalid, $this->checkFor('one', 'wrong', $details));
        self::assertSame(['remaining' => 1], $details);
        $details = [];
        self::assertSame(PhoneVerificationCheck::Exhausted, $this->checkFor('one', 'wrong', $details));
        self::assertSame([], $details);
        self::assertSame(PhoneVerificationCheck::Exhausted, $this->checkFor('one', $code, $details), 'The right code comes too late.');
        self::assertSame(PhoneVerificationCheck::Verified, $this->checkFor('two', $code, $details));
    }

    public function testACodeThatDiesFirstEndsTheTry(): void
    {
        $this->codes->issue(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, self::NUMBER, self::BINDING, 600, 1, 0);
        $details = [];
        self::assertSame(PhoneVerificationCheck::Exhausted, $this->checkFor('one', 'wrong', $details));
    }

    /**
     * @param array{remaining?: int} $details
     */
    private function checkFor(string $challenge, string $code, array &$details): PhoneVerificationCheck
    {
        return $this->codes->checkForChallenge(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, self::NUMBER, self::BINDING, $code, $challenge, 3, $details);
    }

    private function issue(int $ttl, int $cooldown): string
    {
        $issue = $this->codes->issue(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, self::NUMBER, self::BINDING, $ttl, 5, $cooldown);
        $code  = $issue->code();
        self::assertIsString($code);

        return $code;
    }

    private function check(string $code): PhoneVerificationCheck
    {
        return $this->codes->check(self::SECRET, self::SUBJECT, PhoneVerificationPurpose::Verification, self::NUMBER, self::BINDING, $code);
    }

    /**
     * Seconds until the pool drops the only item (never PHP_INT_MAX: that is "no expiry").
     */
    private function secondsLeft(): float
    {
        $expiries = (new ReflectionProperty(ArrayAdapter::class, 'expiries'))->getValue($this->pool);
        self::assertTrue(is_array($expiries));
        self::assertCount(1, $expiries);
        $expiry = array_values($expiries)[0];
        self::assertNotSame(PHP_INT_MAX, $expiry, 'the item has a deadline');

        return (float) $expiry - microtime(true);
    }

    private function items(): int
    {
        $expiries = (new ReflectionProperty(ArrayAdapter::class, 'expiries'))->getValue($this->pool);

        return is_array($expiries) ? count($expiries) : 0;
    }
}
