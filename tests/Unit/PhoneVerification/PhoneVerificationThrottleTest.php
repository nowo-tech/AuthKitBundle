<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\PhoneVerification;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationThrottle;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

/**
 * 2.15.0: the send limits are asked in the order person, address, number and stop at the first refusal; the QR step-up
 * has its own counters.
 */
final class PhoneVerificationThrottleTest extends TestCase
{
    private const NUMBER = '+34600111222';

    private const IP = '10.0.0.1';

    public function testARefusedPersonSpendsNothingOfTheAddressAndTheNumber(): void
    {
        $throttle = $this->throttle();
        $profile  = $this->profile(['per_user' => 1, 'per_ip' => 2, 'per_number' => 2]);
        self::assertTrue($this->send($throttle, $profile, 'ana'));
        for ($i = 0; $i < 5; ++$i) {
            self::assertFalse($this->send($throttle, $profile, 'ana'));
        }
        self::assertTrue($this->send($throttle, $profile, 'ben'), 'The address and the number still had one send left.');
        self::assertFalse($this->send($throttle, $profile, 'eva'));
    }

    public function testARefusedAddressSpendsNothingOfTheNumber(): void
    {
        $throttle = $this->throttle();
        $profile  = $this->profile(['per_user' => 9, 'per_ip' => 1, 'per_number' => 2]);
        self::assertTrue($this->send($throttle, $profile, 'ana'));
        self::assertFalse($this->send($throttle, $profile, 'ana'));
        self::assertTrue($this->send($throttle, $profile, 'ana', ip: '10.0.0.2'));
        self::assertFalse($this->send($throttle, $profile, 'ana', ip: '10.0.0.3'), 'The number is the last limit.');
    }

    public function testTheStepUpHasItsOwnCountersAndLimits(): void
    {
        $throttle = $this->throttle();
        $profile  = $this->profile(['per_user' => 1, 'per_ip' => 9, 'per_number' => 9]);
        self::assertTrue($this->send($throttle, $profile, 'ana'));
        self::assertFalse($this->send($throttle, $profile, 'ana'));
        self::assertTrue($this->send($throttle, $profile, 'ana', PhoneVerificationPurpose::StepUp), 'Unset: the same limit, another counter.');
        self::assertFalse($this->send($throttle, $profile, 'ana', PhoneVerificationPurpose::StepUp));

        $profile = $this->profile(['per_user' => 1, 'per_ip' => 9, 'per_number' => 9, 'step_up_per_user' => 3]);
        self::assertTrue($this->send($throttle, $profile, 'ana', PhoneVerificationPurpose::StepUp));
        self::assertTrue($this->send($throttle, $profile, 'ana', PhoneVerificationPurpose::StepUp));
        self::assertFalse($this->send($throttle, $profile, 'ana', PhoneVerificationPurpose::StepUp));
    }

    public function testNamedLimitersKeepThePurposesApartAndStopAtTheFirstRefusal(): void
    {
        $person   = new RateLimiterFactory(['id' => 'person', 'policy' => 'fixed_window', 'limit' => 1, 'interval' => '1 hour'], new InMemoryStorage());
        $number   = new RateLimiterFactory(['id' => 'number', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '1 hour'], new InMemoryStorage());
        $locator  = new ServiceLocator(['person' => static fn (): RateLimiterFactory => $person, 'number' => static fn (): RateLimiterFactory => $number]);
        $throttle = $this->throttle($locator);
        $profile  = $this->profile(['per_user' => 9, 'per_ip' => 9, 'per_number' => 9], ['per_user' => 'person', 'per_number' => 'number', 'per_ip' => null]);
        self::assertTrue($this->send($throttle, $profile, 'ana'));
        self::assertFalse($this->send($throttle, $profile, 'ana'));
        self::assertTrue($this->send($throttle, $profile, 'ana', PhoneVerificationPurpose::StepUp));
        self::assertTrue($this->send($throttle, $profile, 'ben'), 'The refusal of the person left the number as it was.');
        self::assertFalse($this->send($throttle, $profile, 'eva'));
    }

    private function send(PhoneVerificationThrottle $throttle, ProfileSettings $profile, string $subject, PhoneVerificationPurpose $purpose = PhoneVerificationPurpose::Verification, string $ip = self::IP): bool
    {
        return $throttle->allowSend($profile, 'unit-secret', $subject, self::NUMBER, $ip, $purpose);
    }

    /**
     * @param ServiceLocator<RateLimiterFactory>|null $limiters
     */
    private function throttle(?ServiceLocator $limiters = null): PhoneVerificationThrottle
    {
        return new PhoneVerificationThrottle(new AuthKitAttemptLimiter(new ArrayAdapter()), $limiters);
    }

    /**
     * @param array<string, int> $limits
     * @param array<string, string|null> $limiters
     */
    private function profile(array $limits, array $limiters = []): ProfileSettings
    {
        $windows = [];
        foreach ($limits as $name => $limit) {
            $windows[$name] = ['limit' => $limit, 'window' => 3600];
        }

        return ProfileRegistryFactory::single(TestUser::class, ['phone_verification' => ['rate_limit' => $windows, 'limiters' => $limiters]])->getDefault();
    }
}
