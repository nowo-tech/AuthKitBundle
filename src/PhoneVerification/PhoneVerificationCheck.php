<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

/**
 * Outcome of a code check by {@see PhoneVerificationCodes::check()} (2.12.0).
 */
enum PhoneVerificationCheck: string
{
    /** The code matched; it is consumed (single use). */
    case Verified = 'verified';

    /** Wrong code; attempts remain. */
    case Invalid = 'invalid';

    /** Wrong code and no attempt left: the code is dead. */
    case Exhausted = 'exhausted';

    /** No live code for this account, session and purpose (never sent, expired, used or replaced). */
    case Missing = 'missing';

    /** The account's number changed since the code was sent: the code is dead. */
    case NumberChanged = 'number_changed';
}
