<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Twig;

use Nowo\AuthKitBundle\Mailer\AlwaysOutboundMailReadyChecker;
use Nowo\AuthKitBundle\Mailer\OutboundMailReadyCheckerInterface;
use Nowo\AuthKitBundle\Twig\AuthKitUiExtension;
use PHPUnit\Framework\TestCase;

use function class_exists;

final class AuthKitUiExtensionTest extends TestCase
{
    /** 2.0: the button-class globals of the removed css.* keys are gone (the argument is ignored). */
    public function testExposesDefaultGlobals(): void
    {
        $extension = new AuthKitUiExtension(
            [
                'form_theme' => ['form/auth_kit_theme.html.twig'],
            ],
            [
                'button_class' => 'btn btn-primary',
            ],
            new AlwaysOutboundMailReadyChecker(),
        );

        self::assertSame(
            [
                'nowo_auth_kit_form_themes'                          => ['form/auth_kit_theme.html.twig'],
                'nowo_auth_kit_slide_to_confirm_assets'              => false,
                'nowo_auth_kit_device_intelligence_assets'           => false,
                'nowo_auth_kit_device_intelligence_collect_endpoint' => '/_device/collect',
                'nowo_auth_kit_otp_input_assets'                     => false,
                'nowo_auth_kit_password_toggle_assets'               => true,
            ],
            $extension->getGlobals(),
        );
    }

    public function testReportsOutboundMailAsReadyByDefault(): void
    {
        $extension = new AuthKitUiExtension([], [], new AlwaysOutboundMailReadyChecker());

        self::assertTrue($extension->isOutboundMailReady());
    }

    public function testFallsBackToDefaultFormThemeAndReportsCustomCheckerState(): void
    {
        $extension = new AuthKitUiExtension([], [], new class implements OutboundMailReadyCheckerInterface {
            public function isReady(): bool
            {
                return false;
            }
        });

        self::assertSame(
            ['@NowoUiKit/form/nowo_ui_layout.html.twig', '@NowoAuthKitBundle/form/password_toggle_widget.html.twig'],
            $extension->getGlobals()['nowo_auth_kit_form_themes'],
        );
        self::assertFalse($extension->isOutboundMailReady());
    }

    public function testRegistersSlideToConfirmStubTwigFunctionsWhenBundleAbsent(): void
    {
        if (class_exists('Nowo\\SlideToConfirmBundle\\Twig\\NowoSlideToConfirmTwigExtension')) {
            self::markTestSkipped('SlideToConfirm bundle is installed in this environment.');
        }

        $extension = new AuthKitUiExtension([], [], new AlwaysOutboundMailReadyChecker());
        $byName    = [];
        foreach ($extension->getFunctions() as $function) {
            $byName[$function->getName()] = $function->getCallable();
        }

        self::assertArrayHasKey('nowo_slide_to_confirm_asset_path', $byName);
        self::assertArrayHasKey('nowo_slide_to_confirm_asset_package', $byName);

        /** @var callable(): string $pathCallable */
        $pathCallable = $byName['nowo_slide_to_confirm_asset_path'];
        /** @var callable(): string $packageCallable */
        $packageCallable = $byName['nowo_slide_to_confirm_asset_package'];
        self::assertSame('', $pathCallable());
        self::assertSame('', $packageCallable());
    }

    public function testRegistersOutboundMailReadyTwigFunction(): void
    {
        $extension = new AuthKitUiExtension([], [], new AlwaysOutboundMailReadyChecker());
        $functions = $extension->getFunctions();

        self::assertCount(class_exists('Nowo\\SlideToConfirmBundle\\Twig\\NowoSlideToConfirmTwigExtension') ? 5 : 7, $functions);
        self::assertSame('nowo_auth_kit_outbound_mail_ready', $functions[0]->getName());
        self::assertSame('nowo_auth_kit_slide_to_confirm_assets', $functions[1]->getName());
        self::assertSame('nowo_auth_kit_device_intelligence_assets', $functions[2]->getName());
        self::assertSame('nowo_auth_kit_otp_input_assets', $functions[3]->getName());
        self::assertSame('nowo_auth_kit_render_marker', $functions[4]->getName());
        $callable = $functions[0]->getCallable();
        self::assertIsCallable($callable);
        self::assertTrue($callable());
        $assetsCallable = $functions[1]->getCallable();
        self::assertIsCallable($assetsCallable);
        self::assertFalse($assetsCallable());
        $deviceCallable = $functions[2]->getCallable();
        self::assertIsCallable($deviceCallable);
        self::assertFalse($deviceCallable());
        $otpCallable = $functions[3]->getCallable();
        self::assertIsCallable($otpCallable);
        self::assertFalse($otpCallable());
    }

    public function testSlideToConfirmAssetsRequiresConfigAndBundle(): void
    {
        $extension = new AuthKitUiExtension([], [], new AlwaysOutboundMailReadyChecker(), true);
        $expected  = class_exists('Nowo\\SlideToConfirmBundle\\Twig\\NowoSlideToConfirmTwigExtension');

        self::assertSame($expected, $extension->shouldLoadSlideToConfirmAssets());
        self::assertSame($expected, $extension->getGlobals()['nowo_auth_kit_slide_to_confirm_assets']);
    }

    public function testDeviceIntelligenceAssetsRequiresConfigAndBundle(): void
    {
        $extension = new AuthKitUiExtension([], [], new AlwaysOutboundMailReadyChecker(), false, true);
        $expected  = class_exists('Nowo\\DeviceIntelligenceBundle\\Request\\DeviceContext');

        self::assertSame($expected, $extension->shouldLoadDeviceIntelligenceAssets());
        self::assertSame($expected, $extension->getGlobals()['nowo_auth_kit_device_intelligence_assets']);
        self::assertSame('/_device/collect', $extension->getGlobals()['nowo_auth_kit_device_intelligence_collect_endpoint']);
    }

    public function testOtpInputAssetsRequiresConfigAndBundle(): void
    {
        $extension = new AuthKitUiExtension(
            [],
            [],
            new AlwaysOutboundMailReadyChecker(),
            false,
            false,
            '/_device/collect',
            true,
        );
        $expected = class_exists('Nowo\\OtpInputBundle\\Form\\OtpType');

        self::assertSame($expected, $extension->shouldLoadOtpInputAssets());
        self::assertSame($expected, $extension->getGlobals()['nowo_auth_kit_otp_input_assets']);
    }

    /**
     * 2.15.2: one fresh, empty marker per call, so two renders never share what a block recorded.
     */
    public function testRenderMarkerIsFreshPerCall(): void
    {
        $extension = new AuthKitUiExtension([], [], new AlwaysOutboundMailReadyChecker());
        $first     = $extension->renderMarker();
        $first->offsetSet('forgot_password', true);

        $second = $extension->renderMarker();
        self::assertCount(0, $second);
        self::assertNotSame($first, $second);
    }
}
