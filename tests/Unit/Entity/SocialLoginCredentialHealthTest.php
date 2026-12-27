<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Entity;

use DateTimeImmutable;
use InvalidArgumentException;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\CredentialHealthContract\ExpirySource;
use Nowo\CredentialHealthContract\FailureCategory;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * 2.16.0: the secret expiry and the recorded outcome columns of a social credential.
 */
final class SocialLoginCredentialHealthTest extends TestCase
{
    public function testExpiryDateAndSource(): void
    {
        $credential = new SocialLoginCredential();
        self::assertNull($credential->getSecretExpiresAt());
        self::assertNull($credential->getSecretExpirySource());

        $date = new DateTimeImmutable('+1 year');
        $credential->setSecretExpiresAt($date);
        self::assertSame($date, $credential->getSecretExpiresAt());
        self::assertSame(ExpirySource::Typed, $credential->getSecretExpirySource());

        $credential->setSecretExpiresAt($date, ExpirySource::Provider);
        self::assertSame(ExpirySource::Provider, $credential->getSecretExpirySource());

        $credential->setSecretExpiresAt(null, ExpirySource::Provider);
        self::assertNull($credential->getSecretExpiresAt());
        self::assertNull($credential->getSecretExpirySource());
    }

    public function testOutOfRangeDatesAreRefusedWithAFixedMessage(): void
    {
        foreach (['1999-12-31 23:59:59', '+10 years +1 day'] as $date) {
            try {
                (new SocialLoginCredential())->setSecretExpiresAt(new DateTimeImmutable($date));
                self::fail($date);
            } catch (InvalidArgumentException $e) {
                self::assertSame('The secret expiry date must be between 2000-01-01 and 10 years from now.', $e->getMessage());
            }
        }
        self::assertTrue(SocialLoginCredential::secretExpiryInRange(new DateTimeImmutable('2000-01-01'), new DateTimeImmutable()));
    }

    public function testAnUnknownStoredSourceOrCategoryIsReadSafely(): void
    {
        $credential = new SocialLoginCredential();
        $this->set($credential, 'secretExpiresAt', new DateTimeImmutable('+1 month'));
        $this->set($credential, 'secretExpirySource', 'guessed');
        self::assertNull($credential->getSecretExpirySource());

        self::assertNull($credential->getLastFailureCategory());
        $this->set($credential, 'lastFailureCategory', 'auth');
        self::assertNull($credential->getLastFailureCategory(), 'no category without a failure date');
        $this->set($credential, 'lastFailureAt', new DateTimeImmutable());
        self::assertSame(FailureCategory::Auth, $credential->getLastFailureCategory());
        $this->set($credential, 'lastFailureCategory', 'cosmic_rays');
        self::assertSame(FailureCategory::Other, $credential->getLastFailureCategory());
    }

    public function testANewSecretClearsTheRecordedOutcomeButKeepsTheExpiry(): void
    {
        $credential = (new SocialLoginCredential())->setClientSecret('first');
        $expiry     = new DateTimeImmutable('+3 months');
        $credential->setSecretExpiresAt($expiry);
        $now = new DateTimeImmutable();
        foreach (['lastSuccessAt' => $now, 'lastFailureAt' => $now, 'lastFailureCategory' => 'expired', 'lastFailureStatusClass' => '4xx', 'lastFailureCode' => 'AADSTS7000222', 'revokedAt' => $now] as $property => $value) {
            $this->set($credential, $property, $value);
        }
        self::assertSame($now, $credential->getLastSuccessAt());
        self::assertSame('4xx', $credential->getLastFailureStatusClass());
        self::assertSame('AADSTS7000222', $credential->getLastFailureCode());
        self::assertSame($now, $credential->getRevokedAt());

        $credential->setClientSecret('first');
        self::assertSame($now, $credential->getLastFailureAt(), 'the same value changes nothing');

        $credential->setClientSecret('second');
        self::assertNull($credential->getLastSuccessAt());
        self::assertNull($credential->getLastFailureAt());
        self::assertNull($credential->getLastFailureCategory());
        self::assertNull($credential->getLastFailureStatusClass());
        self::assertNull($credential->getLastFailureCode());
        self::assertNull($credential->getRevokedAt());
        self::assertSame($expiry, $credential->getSecretExpiresAt());
    }

    private function set(SocialLoginCredential $credential, string $property, mixed $value): void
    {
        (new ReflectionProperty(SocialLoginCredential::class, $property))->setValue($credential, $value);
    }
}
