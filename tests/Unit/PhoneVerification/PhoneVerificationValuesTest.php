<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\PhoneVerification;

use DateTimeImmutable;
use InvalidArgumentException;
use Nowo\AuthKitBundle\PhoneVerification\NullPhoneVerificationNotifier;
use Nowo\AuthKitBundle\PhoneVerification\PhoneNumberMask;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationDeliveryException;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationMessage;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationPurpose;
use PHPUnit\Framework\TestCase;

use function json_encode;
use function print_r;
use function serialize;
use function unserialize;

/**
 * The phone verification value objects and the Null notifier (2.12.0).
 */
final class PhoneVerificationValuesTest extends TestCase
{
    public function testMasking(): void
    {
        self::assertSame('+34 ••• •• 12', PhoneNumberMask::mask('+34 600 000 012'));
        self::assertSame('•••', PhoneNumberMask::mask(null));
        self::assertSame('•••', PhoneNumberMask::mask('600 000 012'));
        self::assertNull(PhoneNumberMask::normalize(null));
        self::assertSame('+34600000012', PhoneNumberMask::normalize(" +34\t600 000 012 "));
    }

    public function testTheMessageHidesTheCodeAndTheNumber(): void
    {
        $message = new PhoneVerificationMessage(PhoneVerificationPurpose::StepUp, '+34600000012', '482913', '+34 ••• •• 12', new DateTimeImmutable('2026-12-15 10:10:00'), 'es', 'example.com');
        self::assertSame('482913', $message->code());
        self::assertSame('+34600000012', $message->number());
        $dump = print_r($message, true) . json_encode($message) . serialize($message);
        self::assertStringNotContainsString('482913', $dump);
        self::assertStringNotContainsString('+34600000012', $dump);
        $copy = unserialize(serialize($message));
        self::assertInstanceOf(PhoneVerificationMessage::class, $copy);
        self::assertSame('', $copy->code());
        self::assertSame('', (clone $message)->number());
    }

    public function testTheMessageRefusesABadCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PhoneVerificationMessage(PhoneVerificationPurpose::Verification, '+34600000012', '12ab', '+34 ••• •• 12', new DateTimeImmutable());
    }

    public function testTheMessageRefusesANonE164Number(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PhoneVerificationMessage(PhoneVerificationPurpose::Verification, '600000012', '123456', '•••', new DateTimeImmutable());
    }

    public function testTheNullNotifierIsNeverAvailable(): void
    {
        $notifier = new NullPhoneVerificationNotifier();
        self::assertFalse($notifier->isAvailable());
        $this->expectException(PhoneVerificationDeliveryException::class);
        $notifier->send(new PhoneVerificationMessage(PhoneVerificationPurpose::Verification, '+34600000012', '123456', '+34 ••• •• 12', new DateTimeImmutable()));
    }
}
