<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Webauthn\WebauthnCeremonies;
use Nowo\UiKitBundle\Dialog\RemoteDialogContentMap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;

use function dirname;

/**
 * 2.14.2: the build-time rename-dialog mark (2.14.1, audit ZNH-I3) resolved the whole raw `webauthn` block through
 * the container's parameter bag, which registered its `%env()%` placeholders there: a host with
 * `rp_id: '%env(WEBAUTHN_RP_ID)%'` got "Invalid webauthn.rp_id" (debug) or "Incompatible use of dynamic environment
 * variables" (non-debug) from the container build. The container now builds in both modes, the env values resolve at
 * run time, and an env value on a rename-dialog key adds no mark.
 */
final class WebauthnEnvPlaceholdersKernelTest extends TestCase
{
    private const ENV = [
        WebauthnEnvRpIdTestKernel::RP_ID_ENV              => 'login.example.com',
        WebauthnEnvRenameDialogTestKernel::DIRECT_GET_ENV => 'true',
        WebauthnEnvRenameDialogTestKernel::DIALOG_ENV     => 'env-rename',
    ];

    protected function setUp(): void
    {
        foreach (self::ENV as $name => $value) {
            $_SERVER[$name] = $value;
        }
    }

    protected function tearDown(): void
    {
        foreach (self::ENV as $name => $value) {
            unset($_SERVER[$name]);
        }
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function modes(): iterable
    {
        yield 'debug' => [true];
        yield 'non-debug' => [false];
    }

    #[DataProvider('modes')]
    public function testAnEnvRpIdBuildsAndResolvesAtRunTime(bool $debug): void
    {
        $kernel = $this->booted(new WebauthnEnvRpIdTestKernel('test', $debug));
        try {
            $container = $kernel->getContainer()->get('test.service_container');
            self::assertInstanceOf(ContainerInterface::class, $container);
            $profile = $container->get(ProfileRegistry::class);
            self::assertInstanceOf(ProfileRegistry::class, $profile);
            $default = $profile->getByName('default');
            self::assertSame('login.example.com', $default->webauthn['rp_id']);
            self::assertSame('login.example.com', $default->webauthn['hash_secret']);
            $ceremonies = $container->get(WebauthnCeremonies::class);
            self::assertInstanceOf(WebauthnCeremonies::class, $ceremonies);
            self::assertSame(['https://login.example.com'], $ceremonies->allowedOrigins($default, Request::create('https://login.example.com/login')));
            // The literal `direct_get: true` next to the env RP id still marks the rename route.
            self::assertNotNull($this->contentMap($container)->get('nowo_auth_kit_webauthn_rename'));
        } finally {
            $kernel->shutdown();
        }
    }

    #[DataProvider('modes')]
    public function testAnEnvValueOnARenameDialogKeyAddsNoMark(bool $debug): void
    {
        $kernel = $this->booted(new WebauthnEnvRenameDialogTestKernel('test', $debug));
        try {
            $container = $kernel->getContainer()->get('test.service_container');
            self::assertInstanceOf(ContainerInterface::class, $container);
            $profile = $container->get(ProfileRegistry::class);
            self::assertInstanceOf(ProfileRegistry::class, $profile);
            $default = $profile->getByName('default');
            self::assertSame('login.example.com', $default->webauthn['rp_id']);
            self::assertTrue($default->webauthn['rename_dialog']['direct_get']);
            self::assertSame('env-rename', $default->webauthn['rename_dialog']['dialog_id']);
            // No UiKit direct GET mark for the rename route.
            self::assertNull($this->contentMap($container)->get('nowo_auth_kit_webauthn_rename'));
        } finally {
            $kernel->shutdown();
        }
    }

    public function testAnInvalidParameterRpIdIsStillRefusedAtBuildTime(): void
    {
        $kernel = new WebauthnParameterRpIdTestKernel('test', true);
        try {
            $this->booted($kernel);
            self::fail('The container was built.');
        } catch (InvalidConfigurationException $e) {
            self::assertSame('Invalid configuration for path "nowo_auth_kit.profiles.default.webauthn.rp_id": Invalid webauthn.rp_id "https:\\/\\/Login.Example.com": use a lowercase host name without scheme or port.', $e->getMessage());
        } finally {
            $kernel->shutdown();
        }
    }

    private function booted(KernelInterface $kernel): KernelInterface
    {
        (new Filesystem())->remove(dirname($kernel->getCacheDir()));
        $kernel->boot();

        return $kernel;
    }

    private function contentMap(ContainerInterface $container): RemoteDialogContentMap
    {
        $map = $container->get('nowo_ui_kit.remote_dialog_content_map');
        self::assertInstanceOf(RemoteDialogContentMap::class, $map);

        return $map;
    }
}
