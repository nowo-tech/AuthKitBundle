<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\View;

use InvalidArgumentException;

use function sprintf;
use function trim;

/**
 * Brand mark of a social / SSO provider, rendered next to the button label (REQ-UI-003 page contract).
 *
 * The mark is an image asset, never an icon-font name or a recoloured glyph: the official Google "G" is a fixed
 * multi-colour mark that may not be recoloured, resized out of ratio or replaced by a monochrome version, and the
 * same holds for the other built-in providers. Rendering it as `<img>` makes a recolour impossible (host CSS cannot
 * reach inside an image), and `object-fit: contain` inside a square box keeps the aspect ratio.
 *
 * Plain data, no services and no request state: the login page resolves it per render (worker safe, REQ-RUNTIME-002).
 */
final readonly class ProviderMark
{
    /**
     * @param string $path asset path of the mark, relative to its package
     * @param string|null $package asset package holding the mark; null = the host's default package
     * @param bool $onWhite render the mark on a white backdrop with clear space around it (Google requires its "G"
     *                      on a white background, whatever the colour of the button)
     * @param bool $onWhiteAuto 2.4.0 (`on_white: auto`): the white backdrop only in the light theme; in the dark theme
     *                          (`data-theme="dark"`, or `prefers-color-scheme: dark` without an explicit light
     *                          choice) the full-colour mark sits directly on the button (CSS only, never recoloured).
     *                          Goes with `$onWhite: true` (the resolver sets both), so a template that only
     *                          knows `onWhite` keeps the backdrop
     * @param string|null $darkPath 2.13.0 (`path_dark`): asset path (same package) of the variant drawn for the dark
     *                              theme, e.g. the white GitHub mark; the template renders both images and CSS shows
     *                              the one of the active theme. null: `$path` in both themes
     */
    public function __construct(
        public string $path,
        public ?string $package = null,
        public bool $onWhite = false,
        public bool $onWhiteAuto = false,
        public ?string $darkPath = null,
    ) {
        if (trim($path) === '') {
            throw new InvalidArgumentException('A ProviderMark needs a non-empty asset path.');
        }
        if ($darkPath !== null && trim($darkPath) === '') {
            throw new InvalidArgumentException(sprintf('The dark variant of the "%s" provider mark cannot be empty; use null for none.', $path));
        }
        if ($package !== null && trim($package) === '') {
            throw new InvalidArgumentException(sprintf('The asset package of the "%s" provider mark cannot be empty; use null for the default package.', $path));
        }
    }
}
