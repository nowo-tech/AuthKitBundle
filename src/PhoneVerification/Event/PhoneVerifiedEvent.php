<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Event;

/**
 * A code matched (2.12.0): for a verification, `qr_login.phone_verified_field` was set and saved; for a QR step-up, the
 * approval goes on.
 */
final class PhoneVerifiedEvent extends PhoneVerificationEvent
{
}
