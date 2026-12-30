<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\CredentialHealth;

use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialHealthReporter;
use Nowo\AuthKitBundle\Tests\Support\Health\ReporterCollector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

use function dirname;

/**
 * 2.16.2: a compiled application where another bundle registers the credential-health contract's reporter interface too
 * (two extensions that do it do not compile), registered before or after AuthKit.
 */
final class CredentialHealthInSeveralBundlesTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function otherBundles(): iterable
    {
        yield 'in its extension, before' => ['extension_first'];
        yield 'in its extension, after' => ['extension_last'];
        yield 'in a compiler pass, before' => ['pass_first'];
        yield 'in a compiler pass, after' => ['pass_last'];
    }

    #[DataProvider('otherBundles')]
    public function testEachReporterIsCollectedOnce(string $other): void
    {
        self::assertSame([SocialCredentialHealthReporter::class, 'host.autoconfigured', 'host.tagged_too'], $this->collected('on_' . $other));
    }

    #[DataProvider('otherBundles')]
    public function testWithHealthOffTheOtherBundleStillCollects(string $other): void
    {
        self::assertSame(['host.autoconfigured', 'host.tagged_too'], $this->collected('off_' . $other));
    }

    public function testAlone(): void
    {
        self::assertSame([SocialCredentialHealthReporter::class, 'host.autoconfigured', 'host.tagged_too'], $this->collected('on'));
        self::assertSame(['host.tagged_too'], $this->collected('off'), 'health off: AuthKit registers nothing');
    }

    /**
     * @return list<string>
     */
    private function collected(string $environment): array
    {
        $kernel = new SeveralKitsTestKernel($environment, false);
        $files  = new Filesystem();
        $files->remove(dirname($kernel->getCacheDir()));
        try {
            $kernel->boot();
            $collector = $kernel->getContainer()->get('host.collector');
            self::assertInstanceOf(ReporterCollector::class, $collector);

            return $collector->ids();
        } finally {
            $kernel->shutdown();
            $files->remove(dirname($kernel->getCacheDir()));
        }
    }
}
