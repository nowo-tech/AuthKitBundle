<?php

declare(strict_types=1);

/*
 * One PHP worker of PhoneVerificationConcurrencyTest: starts at a common time and tries 10 sends (`send`) or 10 wrong
 * codes (`check`) against the shared pool and locks. Prints how many were let through.
 *
 * Usage: php phone-limit-worker.php <send|check> <directory> <start time>
 */

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationThrottle;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\FlockStore;

require dirname(__DIR__, 4) . '/vendor/autoload.php';

[, $mode, $directory, $start] = $argv;

$pool     = new FilesystemAdapter('phone', 0, $directory . '/pool');
$locks    = new LockFactory(new FlockStore($directory));
$throttle = new PhoneVerificationThrottle(new AuthKitAttemptLimiter($pool, $locks));
$codes    = new PhoneVerificationCodes($pool, $locks, new NativeClock());
$profile  = ProfileRegistryFactory::single(TestUser::class, [
    'phone_verification' => ['rate_limit' => ['per_user' => ['limit' => 5, 'window' => 3600]], 'limiters' => []],
])->getDefault();

usleep(max(0, (int) (((float) $start - microtime(true)) * 1_000_000)));
$passed = 0;
for ($i = 0; $i < 10; ++$i) {
    $passed += (int) ($mode === 'send'
        ? $throttle->allowSend($profile, 'unit-secret', 'subject', '+34600111222', '10.0.0.1', PhoneVerificationPurpose::StepUp)
        : $codes->checkForChallenge('unit-secret', 'subject', PhoneVerificationPurpose::StepUp, '+34600111222', 'binding', 'wrong', 'challenge', 3) === PhoneVerificationCheck::Invalid);
}

echo $passed;
