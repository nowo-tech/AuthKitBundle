<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\SocialLogin;

use Nowo\AuthKitBundle\View\ProviderMark;

use function is_array;
use function is_bool;
use function is_string;
use function strtolower;
use function trim;

/**
 * Resolves the brand mark of a provider button: the mark the bundle ships for a built-in provider, or the host's
 * `social_login.provider_marks` entry for that provider (which can also remove a mark).
 *
 * Pure resolution from the arguments, no state and no request data: safe under FrankenPHP worker mode with
 * `kernel.reset` off (REQ-RUNTIME-002).
 */
final class ProviderMarkResolver
{
    /** Asset package the bundle registers for its own public assets (`/bundles/nowoauthkit`). */
    public const ASSET_PACKAGE = 'nowo_auth_kit';

    /** `on_white` value meaning "white backdrop in the light theme only" (2.4.0). */
    public const ON_WHITE_AUTO = 'auto';

    /**
     * Marks shipped by the bundle, by provider key: the light-theme file, the dark-theme file (2.13.0, null = the same
     * file in both themes) and the default `on_white`. The official artwork of each provider, byte for byte as the
     * provider publishes it (see docs/BRAND-MARKS.md for the source and the trademark position of each). Apple is
     * deliberately absent: Apple grants no permission to redistribute its logo, so a host that configures an `apple`
     * provider supplies the mark itself.
     *
     * `on_white`: Google's guidelines draw the full-colour "G" straight on the dark button (#131314) in the dark theme
     * and on white in the light one, so `auto` (2.4.0); Microsoft's dark button carries its four squares on #2F2F2F,
     * so `auto` too (2.13.0). GitHub and LinkedIn ship their own reversed (white) mark for dark backgrounds, and the
     * GitLab and Slack marks are drawn for both, so none of them needs a backdrop (2.13.0).
     *
     * @var array<string, array{0: string, 1: string|null, 2: bool|string}>
     */
    private const BUILT_IN = [
        'google'    => ['img/social/google.svg', null, self::ON_WHITE_AUTO],
        'github'    => ['img/social/github.svg', 'img/social/github-white.svg', false],
        'microsoft' => ['img/social/microsoft.svg', null, self::ON_WHITE_AUTO],
        'gitlab'    => ['img/social/gitlab.svg', null, false],
        'linkedin'  => ['img/social/linkedin.png', 'img/social/linkedin-white.png', false],
        'slack'     => ['img/social/slack.png', null, false],
    ];

    /**
     * @param array<string, mixed> $marks `social_login.provider_marks`, keyed by provider (case-insensitive)
     */
    public function resolve(string $provider, array $marks = []): ?ProviderMark
    {
        $key = strtolower(trim($provider));

        foreach ($marks as $candidate => $mark) {
            if (strtolower(trim((string) $candidate)) !== $key) {
                continue;
            }

            return $this->fromOverride(is_array($mark) ? $mark : [], $key);
        }

        $builtIn = self::BUILT_IN[$key] ?? null;

        return $builtIn === null ? null : $this->mark($builtIn[0], self::ASSET_PACKAGE, $builtIn[2], $builtIn[1]);
    }

    /**
     * @param array<string, mixed> $mark
     */
    private function fromOverride(array $mark, string $provider): ?ProviderMark
    {
        $path = $mark['path'] ?? null;
        if (!is_string($path) || trim($path) === '') {
            // `false`, `null` or an empty path: this provider gets no mark, built-in or not.
            return null;
        }

        $package = $mark['package'] ?? null;
        $onWhite = $mark['on_white'] ?? null;
        // 2.13.0: the host's own dark variant, from the same package. A replaced file never inherits the built-in dark
        // file (it would not match the host's artwork).
        $dark = $mark['path_dark'] ?? null;

        return $this->mark(
            $path,
            is_string($package) && trim($package) !== '' ? $package : null,
            is_bool($onWhite) || $onWhite === self::ON_WHITE_AUTO ? $onWhite : (self::BUILT_IN[$provider][2] ?? false),
            is_string($dark) && trim($dark) !== '' ? $dark : null,
        );
    }

    private function mark(string $path, ?string $package, bool|string $onWhite, ?string $darkPath): ProviderMark
    {
        $auto = $onWhite === self::ON_WHITE_AUTO;

        return new ProviderMark($path, $package, $auto || $onWhite === true, $auto, $darkPath);
    }
}
