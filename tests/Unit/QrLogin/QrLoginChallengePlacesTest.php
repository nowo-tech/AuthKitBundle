<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\QrLogin;

use Nowo\AuthKitBundle\QrLogin\ChallengePlaceResolverInterface;
use Nowo\AuthKitBundle\QrLogin\QrLoginChallengePlaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

use function json_encode;
use function str_repeat;

/**
 * 2.15.0: the place of the computer is a short text without an address, and never stops a sign-in.
 */
final class QrLoginChallengePlacesTest extends TestCase
{
    /**
     * @return iterable<string, array{string|null, string|null}>
     */
    public static function answers(): iterable
    {
        yield 'a place' => ['Madrid, Spain', 'Madrid, Spain'];
        yield 'one line, no control or direction characters' => [" Madrid,\n\u{202E}Spain\t", 'Madrid, Spain'];
        yield 'cut' => [str_repeat('é', 90), str_repeat('é', 80)];
        yield 'unknown' => [null, null];
        yield 'empty' => ['  ', null];
        yield 'the address' => ['near 10.0.0.1', null];
        yield 'another IPv4' => ['203.0.113.7', null];
        yield 'an IPv6' => ['2001:db8::1', null];
        yield 'a short IPv6' => ['near ::1', null];
        yield 'an IPv4 with dashes' => ['host-10-0-0-1.example', null];
        yield 'a place with numbers' => ['Paris 75001-75020, 10 km', 'Paris 75001-75020, 10 km'];
        yield 'not UTF-8' => ["\xB1\x31", null];
    }

    #[DataProvider('answers')]
    public function testTheAnswerIsCleaned(?string $answer, ?string $kept): void
    {
        $places = new QrLoginChallengePlaces(new ArrayAdapter(), $this->resolver($answer));
        $places->remember('one', '10.0.0.1', 90);
        self::assertSame($kept, $places->of('one'));
        self::assertNull($places->of('two'));
    }

    public function testNoAddressOrNoResolverMeansNoPlace(): void
    {
        $places = new QrLoginChallengePlaces(new ArrayAdapter(), $this->resolver('Madrid'));
        $places->remember('one', null, 90);
        self::assertNull($places->of('one'));
        $places = new QrLoginChallengePlaces(new ArrayAdapter());
        $places->remember('one', '10.0.0.1', 90);
        self::assertNull($places->of('one'));
    }

    public function testAFailureIsLoggedWithoutTheAddress(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            /**
             * @param array<mixed> $context
             */
            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->lines[] = $message . json_encode($context);
            }
        };
        $resolver = new class implements ChallengePlaceResolverInterface {
            public function place(string $ip): string
            {
                throw new RuntimeException('No answer for ' . $ip);
            }
        };
        $places = new QrLoginChallengePlaces(new ArrayAdapter(), $resolver, $logger);
        $places->remember('one', '10.0.0.1', 90);
        self::assertNull($places->of('one'));
        self::assertCount(1, $logger->lines);
        self::assertStringContainsString('RuntimeException', $logger->lines[0]);
        self::assertStringNotContainsString('10.0.0.1', $logger->lines[0]);
    }

    private function resolver(?string $answer): ChallengePlaceResolverInterface
    {
        return new class($answer) implements ChallengePlaceResolverInterface {
            public function __construct(private readonly ?string $answer)
            {
            }

            public function place(string $ip): ?string
            {
                return $this->answer;
            }
        };
    }
}
