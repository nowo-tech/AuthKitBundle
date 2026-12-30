<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Psr\Log\LogLevel;

/**
 * 2.16.2: the level of the log line of an outcome that is not written for want of a database session of its own: once per
 * process at `notice` (a configuration to look at), then at `debug`, never a line per call.
 *
 * Process-level state of a configuration notice, no request data: kept across requests on purpose in a kept-alive worker.
 *
 * @internal
 */
final class RefusalLevel
{
    private bool $reported = false;

    /**
     * The PSR-3 level of the next refusal.
     */
    public function next(): string
    {
        if ($this->reported) {
            return LogLevel::DEBUG;
        }
        // @igor-ignore - Process-level "already reported" flag of a configuration notice; no request data.
        $this->reported = true;

        return LogLevel::NOTICE;
    }
}
