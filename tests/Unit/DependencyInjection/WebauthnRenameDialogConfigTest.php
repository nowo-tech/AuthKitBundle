<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\DependencyInjection;

use Nowo\AuthKitBundle\DependencyInjection\NowoAuthKitExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

/**
 * `webauthn.rename_dialog` (2.14.0): the defaults keep the 2.13 account page, the dialog id and the actions order are
 * validated, and `direct_get: true` prepends the UiKit direct GET mark of each enabled profile's rename route.
 */
final class WebauthnRenameDialogConfigTest extends TestCase
{
    private const USER = 'App\\Entity\\User';

    public function testDefaultsKeepTheInlineForms(): void
    {
        self::assertSame(
            ['inline_forms' => true, 'dialog_id' => 'auth-kit-webauthn-rename-dialog', 'direct_get' => false, 'actions_order' => null],
            $this->webauthn([])['rename_dialog'],
        );
    }

    public function testTheOptionsAreRead(): void
    {
        $dialog = ['inline_forms' => false, 'dialog_id' => 'passkey_rename-1', 'direct_get' => true, 'actions_order' => 'primary_first'];
        self::assertSame($dialog, $this->webauthn(['rename_dialog' => $dialog])['rename_dialog']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'dialog id with a space' => [['dialog_id' => 'a b'], 'Invalid webauthn.rename_dialog.dialog_id'];
        yield 'dialog id starting with a digit' => [['dialog_id' => '1abc'], 'Invalid webauthn.rename_dialog.dialog_id'];
        yield 'dialog id too long' => [['dialog_id' => 'a' . str_repeat('b', 64)], 'Invalid webauthn.rename_dialog.dialog_id'];
        yield 'dialog id not a string' => [['dialog_id' => ['x']], 'rename_dialog.dialog_id'];
        yield 'unknown order' => [['actions_order' => 'random'], 'actions_order'];
    }

    /**
     * @param array<string, mixed> $dialog
     */
    #[DataProvider('invalidOptions')]
    public function testInvalidOptionsAreRefused(array $dialog, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);
        $this->webauthn(['rename_dialog' => $dialog]);
    }

    public function testNothingIsPrependedWithoutUiKit(): void
    {
        $container = new ContainerBuilder();
        $container->prependExtensionConfig('nowo_auth_kit', ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['direct_get' => true]]]);
        (new NowoAuthKitExtension())->prepend($container);
        self::assertSame([], $container->getExtensionConfig('nowo_ui_kit'));
    }

    public function testNothingIsPrependedByDefault(): void
    {
        self::assertSame([], $this->prepended([
            ['webauthn' => ['mode' => 'enabled']],
            ['profiles' => ['off' => ['webauthn' => ['rename_dialog' => ['direct_get' => true]]]]], // mode disabled
            ['profiles' => ['admin' => ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['direct_get' => 'yes']]]]],
            ['profiles' => ['other' => ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['direct_get' => true, 'dialog_id' => 42]]]]],
            ['profiles' => ['bare' => ['user_class' => self::USER], 'list' => 'not an array']],
        ]));
    }

    public function testTheRenameRouteOfEachEnabledProfileIsMarked(): void
    {
        self::assertSame([['remote_dialog' => ['direct_get' => ['routes' => [
            'nowo_auth_kit_webauthn_rename' => ['page' => 'nowo_auth_kit_webauthn_account', 'dialog' => 'auth-kit-webauthn-rename-dialog'],
            'admin_passkey_rename'          => ['page' => 'admin_passkeys', 'dialog' => 'admin-rename'],
        ]]]]], $this->prepended([
            // The root shorthand is the default profile.
            ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['direct_get' => true]]],
            ['profiles' => ['admin' => ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['dialog_id' => 'admin-rename']]]]],
            // A later block completes the earlier one.
            ['profiles' => ['admin' => ['webauthn' => [
                'rename_dialog' => ['direct_get' => true],
                'routes'        => ['rename' => ['name' => 'admin_passkey_rename'], 'account' => ['name' => 'admin_passkeys']],
            ]]]],
        ]));
    }

    public function testParametersAreResolvedBeforeTheMark(): void
    {
        // 2.14.1 (audit ZNH-I3): `%parameter%` placeholders count as their values.
        self::assertSame([['remote_dialog' => ['direct_get' => ['routes' => [
            'app_passkey_rename' => ['page' => 'app_passkeys', 'dialog' => 'app-rename'],
        ]]]]], $this->prepended([
            ['webauthn' => [
                'mode'          => '%app.passkeys%',
                'rename_dialog' => ['direct_get' => '%app.rename_direct%', 'dialog_id' => '%app.rename_dialog%'],
                'routes'        => ['rename' => ['name' => '%app.rename_route%'], 'account' => ['name' => 'app_passkeys']],
            ]],
        ], [
            'app.passkeys'      => 'enabled',
            'app.rename_direct' => true,
            'app.rename_dialog' => 'app-rename',
            'app.rename_route'  => 'app_passkey_rename',
        ]));
    }

    public function testEnvAndUnknownPlaceholdersAddNoMark(): void
    {
        // `%env()%` is only known at run time; an unknown parameter is left for the processed configuration to report.
        self::assertSame([], $this->prepended([
            ['profiles' => ['env' => ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['direct_get' => '%env(bool:RENAME_DIRECT)%']]]]],
            ['profiles' => ['unknown' => ['webauthn' => ['mode' => 'enabled', 'rename_dialog' => ['direct_get' => '%app.missing%']]]]],
        ]));
    }

    /**
     * @param list<array<string, mixed>> $blocks raw nowo_auth_kit blocks, in order
     * @param array<string, mixed> $parameters container parameters
     *
     * @return list<array<string, mixed>> the nowo_ui_kit blocks prepended
     */
    private function prepended(array $blocks, array $parameters = []): array
    {
        $container = new ContainerBuilder();
        foreach ($parameters as $name => $value) {
            $container->setParameter($name, $value);
        }
        $container->registerExtension(new class extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'nowo_ui_kit';
            }
        });
        $extension = new NowoAuthKitExtension();
        $container->registerExtension($extension);
        foreach ($blocks as $block) {
            $container->loadFromExtension('nowo_auth_kit', $block);
        }
        $extension->prepend($container);

        /** @var list<array<string, mixed>> $configs */
        $configs = $container->getExtensionConfig('nowo_ui_kit');

        return $configs;
    }

    /**
     * @param array<string, mixed> $webauthn
     *
     * @return array<string, mixed>
     */
    private function webauthn(array $webauthn): array
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        (new NowoAuthKitExtension())->load([['user_class' => self::USER, 'webauthn' => $webauthn]], $container);
        /** @var array<string, array<string, mixed>> $profiles */
        $profiles = $container->getParameter('nowo_auth_kit.profiles');
        /** @var array<string, mixed> $config */
        $config = $profiles['default']['webauthn'];

        return $config;
    }
}
