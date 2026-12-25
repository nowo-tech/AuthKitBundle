<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\View;

use function strcasecmp;
use function strtolower;
use function trim;
use function ucfirst;

/**
 * Display name of a social / SSO provider on its button (2.15.2): the owner's own brand casing (GitHub, GitLab,
 * LinkedIn), never `ucfirst()` of the provider key ("Github", "Linkedin").
 *
 * The credential label is the host's override: a label that is more than a re-cased provider key ("Acme SSO",
 * "GitHub Enterprise") is shown as written. A label that is empty, or the provider key in any casing, gets the brand
 * name of a known provider; an unknown provider keeps the label (or `ucfirst()` of the key when the label is empty).
 *
 * Pure function of its arguments, no state: safe under FrankenPHP worker mode with `kernel.reset` off
 * (REQ-RUNTIME-002).
 */
final class ProviderBrandName
{
    /**
     * Brand names of the built-in providers and the OpenID Connect presets, keyed by provider key.
     *
     * @var array<string, string>
     */
    public const BRANDS = [
        'apple'     => 'Apple',
        'github'    => 'GitHub',
        'gitlab'    => 'GitLab',
        'google'    => 'Google',
        'linkedin'  => 'LinkedIn',
        'microsoft' => 'Microsoft',
        'slack'     => 'Slack',
    ];

    public static function label(string $provider, string $label): string
    {
        $key   = strtolower(trim($provider));
        $label = trim($label);
        if ($label !== '' && strcasecmp($label, $key) !== 0) {
            return $label;
        }

        return self::BRANDS[$key] ?? ($label !== '' ? $label : ucfirst($key));
    }
}
