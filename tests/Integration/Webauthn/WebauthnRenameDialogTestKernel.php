<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

/**
 * Rename loaded on demand (2.14.0): `webauthn.rename_dialog` with no inline forms, the UiKit direct GET mark, a dialog
 * id of its own and the actions order forced to primary_first.
 */
final class WebauthnRenameDialogTestKernel extends WebauthnTestKernel
{
    public const NAME = 'webauthn-rename-dialog';

    protected const WEBAUTHN = ['rename_dialog' => ['inline_forms' => false, 'direct_get' => true, 'dialog_id' => 'passkey-rename', 'actions_order' => 'primary_first']];
}
