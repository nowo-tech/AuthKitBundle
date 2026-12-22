<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\QrLogin;

/**
 * Host port (2.15.0): the approximate place of the computer that asked for a QR sign-in, shown on the approve page of the
 * phone so the person can recognise their own request.
 *
 * Alias this interface to your resolver (e.g. a local GeoIP database). Asked once, when the challenge is created, with
 * the client IP of the computer: keep it fast (no remote call). Answer a short text ("Madrid, Spain"), or null when the
 * place is unknown: the line is then left out. An exception counts as null. The bundle keeps the text until the
 * challenge ends, never the address, and drops an answer that contains an IP address. The default
 * ({@see NullChallengePlaceResolver}) knows no place. Keep implementations stateless (FrankenPHP worker mode).
 */
interface ChallengePlaceResolverInterface
{
    public function place(string $ip): ?string;
}
