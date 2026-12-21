<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\PhoneVerification;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCheck;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\FlockStore;

use function array_sum;
use function bin2hex;
use function fclose;
use function microtime;
use function proc_close;
use function proc_open;
use function random_bytes;
use function sprintf;
use function stream_get_contents;
use function sys_get_temp_dir;

use const PHP_BINARY;

/**
 * 2.15.0, REQ-RUNTIME-003: four PHP processes at the same time never pass a send limit, nor get more wrong codes for one
 * QR challenge than its maximum.
 */
final class PhoneVerificationConcurrencyTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/auth-kit-phone-' . bin2hex(random_bytes(6));
        (new Filesystem())->mkdir($this->directory . '/pool');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testParallelSendsNeverPassTheLimit(): void
    {
        self::assertSame(5, array_sum($this->workers('send')), 'per_user is 5');
    }

    public function testParallelWrongCodesNeverPassTheMaximumOfTheChallenge(): void
    {
        $codes = new PhoneVerificationCodes(new FilesystemAdapter('phone', 0, $this->directory . '/pool'), new LockFactory(new FlockStore($this->directory)), new NativeClock());
        // The code itself would accept 100 wrong ones.
        $code = $codes->issue('unit-secret', 'subject', PhoneVerificationPurpose::StepUp, '+34600111222', 'binding', 600, 100, 0)->code();
        self::assertIsString($code);

        self::assertSame(2, array_sum($this->workers('check')), 'max 3: two answers "try again", the third one ends it');
        self::assertSame(PhoneVerificationCheck::Exhausted, $codes->checkForChallenge('unit-secret', 'subject', PhoneVerificationPurpose::StepUp, '+34600111222', 'binding', $code, 'challenge', 3));
    }

    /**
     * @return list<int>
     */
    private function workers(string $mode): array
    {
        $start     = sprintf('%.6F', microtime(true) + 1.0);
        $processes = [];
        for ($i = 0; $i < 4; ++$i) {
            // Test-only helper processes; their output is read to the end below.
            // @phpstan-ignore frankenphp.classic.noUnlimitedIoTimeout
            $process = proc_open([PHP_BINARY, __DIR__ . '/Support/phone-limit-worker.php', $mode, $this->directory, $start], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($process);
            $processes[] = [$process, $pipes];
        }
        $passed = [];
        foreach ($processes as [$process, $pipes]) {
            $out = (string) stream_get_contents($pipes[1]);
            $err = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $err . $out);
            $passed[] = (int) $out;
        }

        return $passed;
    }
}
