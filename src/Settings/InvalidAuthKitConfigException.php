<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Settings;

use RuntimeException;

/**
 * 2.11 (REQ-RUNTIME-004 rule 9): a setting that deletes data has no valid value (out of range, or the settings store
 * could not be read). The caller fails closed: it deletes nothing. The message names the setting, never the value.
 */
final class InvalidAuthKitConfigException extends RuntimeException
{
}
