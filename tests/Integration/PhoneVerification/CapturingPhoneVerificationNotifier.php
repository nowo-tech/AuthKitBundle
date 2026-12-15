<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationDeliveryException;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationMessage;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationNotifierInterface;

use function end;

/**
 * Test notifier (2.12.0): keeps the delivered codes; availability and refusal are switchable.
 */
final class CapturingPhoneVerificationNotifier implements PhoneVerificationNotifierInterface
{
    public bool $available = true;

    public bool $refuse = false;

    /** @var list<array{purpose: string, number: string, code: string, masked: string, domain: string|null}> */
    public array $sent = [];

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function send(PhoneVerificationMessage $message): void
    {
        if ($this->refuse) {
            throw new PhoneVerificationDeliveryException('refused');
        }
        $this->sent[] = ['purpose' => $message->purpose->value, 'number' => $message->number(), 'code' => $message->code(), 'masked' => $message->maskedNumber, 'domain' => $message->domain];
    }

    public function lastCode(): string
    {
        $last = end($this->sent);

        return $last === false ? '' : $last['code'];
    }
}
