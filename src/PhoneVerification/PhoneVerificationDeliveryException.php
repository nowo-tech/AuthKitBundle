<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use RuntimeException;

/**
 * Thrown by a {@see PhoneVerificationNotifierInterface} that refuses or cannot deliver a code (2.12.0): a number its
 * policy refuses (premium rate, a country not allowed), an exhausted send budget, no transport. AuthKit answers it with
 * a generic "the code could not be sent" message (the reason is never shown) and sends nothing else.
 *
 * The message must not contain the code nor the full number (it may be logged).
 */
class PhoneVerificationDeliveryException extends RuntimeException
{
}
