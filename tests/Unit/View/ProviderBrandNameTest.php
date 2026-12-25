<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\View;

use Nowo\AuthKitBundle\View\ProviderBrandName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 2.15.2: provider buttons carry the owner's brand casing, never ucfirst() of the key; a real host label wins.
 */
final class ProviderBrandNameTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function labels(): iterable
    {
        yield 'github, ucfirst key' => ['github', 'Github', 'GitHub'];
        yield 'gitlab, empty label' => ['gitlab', '', 'GitLab'];
        yield 'linkedin, lower-case key' => ['linkedin', 'linkedin', 'LinkedIn'];
        yield 'linkedin, upper-case key' => ['LinkedIn', 'LINKEDIN', 'LinkedIn'];
        yield 'microsoft, padded' => [' microsoft ', ' Microsoft ', 'Microsoft'];
        yield 'google' => ['google', 'Google', 'Google'];
        yield 'host label wins' => ['github', 'GitHub Enterprise', 'GitHub Enterprise'];
        yield 'host label wins, odd casing kept' => ['google', 'Acme Google Workspace', 'Acme Google Workspace'];
        yield 'unknown provider keeps its label' => ['okta', 'Okta', 'Okta'];
        yield 'unknown provider keeps its label casing' => ['my_idp', 'My IdP', 'My IdP'];
        yield 'unknown provider, empty label' => ['acme', '', 'Acme'];
    }

    #[DataProvider('labels')]
    public function testLabel(string $provider, string $label, string $expected): void
    {
        self::assertSame($expected, ProviderBrandName::label($provider, $label));
    }
}
