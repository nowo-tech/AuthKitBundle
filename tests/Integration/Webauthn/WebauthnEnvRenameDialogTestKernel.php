<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

/**
 * 2.14.2: `%env()%` values on the keys the build-time rename-dialog mark reads (`rename_dialog.direct_get`,
 * `rename_dialog.dialog_id`). They are only known at run time: no mark is added
 * and the container builds.
 */
final class WebauthnEnvRenameDialogTestKernel extends WebauthnEnvRpIdTestKernel
{
    public const NAME = 'webauthn-env-rename-dialog';

    public const DIRECT_GET_ENV = 'AUTH_KIT_TEST_WEBAUTHN_RENAME_DIRECT';

    public const DIALOG_ENV = 'AUTH_KIT_TEST_WEBAUTHN_RENAME_DIALOG';

    protected const WEBAUTHN = [
        'rp_id'         => '%env(AUTH_KIT_TEST_WEBAUTHN_RP_ID)%',
        'rename_dialog' => [
            'inline_forms' => false,
            'direct_get'   => '%env(bool:AUTH_KIT_TEST_WEBAUTHN_RENAME_DIRECT)%',
            'dialog_id'    => '%env(AUTH_KIT_TEST_WEBAUTHN_RENAME_DIALOG)%',
        ],
    ];
}
