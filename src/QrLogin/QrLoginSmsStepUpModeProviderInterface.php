<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\QrLogin;

use Nowo\AuthKitBundle\Enum\QrLoginSmsStepUpCondition;
use Nowo\AuthKitBundle\Profile\ProfileSettings;

/**
 * Host port (2.15.0): when a QR approval asks for the SMS code, as a setting of the running instance (e.g. a value of the
 * host's settings page) instead of the compiled `qr_login.sms_step_up.condition`.
 *
 * Wired per profile with `qr_login.sms_step_up.mode_provider: <service id>`; used only with `qr_login.approve_requires:
 * sms_code`. Asked on every request of the approve page, so the answer in force is the one of the moment the approval is
 * submitted: a stricter setting also applies to pages already open. An unknown value or an exception counts as
 * `always` (fail closed). Keep implementations stateless (FrankenPHP worker mode, kernel reset off): read the setting,
 * do not keep it in a property.
 */
interface QrLoginSmsStepUpModeProviderInterface
{
    /**
     * @return string|null a value of {@see QrLoginSmsStepUpCondition} (`always`, `untrusted_device`, `never`), or null to
     *                     keep the configured condition
     */
    public function mode(ProfileSettings $profile): ?string;
}
