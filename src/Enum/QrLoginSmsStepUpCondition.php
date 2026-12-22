<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Enum;

use Nowo\AuthKitBundle\QrLogin\QrLoginSmsStepUpModeProviderInterface;

/**
 * When a QR approval of a `qr_login.approve_requires: sms_code` profile asks for the SMS code (2.15.0): the values of
 * `qr_login.sms_step_up.condition`, and `never`, which only a
 * {@see QrLoginSmsStepUpModeProviderInterface} can answer.
 */
enum QrLoginSmsStepUpCondition: string
{
    /** Every approval. */
    case Always = 'always';

    /** Only when Device Intelligence does not report the approving phone as a trusted device. */
    case UntrustedDevice = 'untrusted_device';

    /** No code: a full sign-in, the verified phone and the approve form are still needed. */
    case Never = 'never';
}
