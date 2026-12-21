<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\QrLogin;

use Nowo\AuthKitBundle\Enum\QrLoginSmsStepUpCondition;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\QrLogin\QrLoginSmsStepUp;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;

/**
 * 2.15.0: the condition of the SMS code without a mode provider (the modes: QrApprovalOptionsKernelTest).
 */
final class QrLoginSmsStepUpTest extends TestCase
{
    public function testTheConfiguredConditionAppliesWithoutAProvider(): void
    {
        $stepUp = new QrLoginSmsStepUp();
        self::assertNull($stepUp->condition($this->profile('session', 'always')));
        self::assertFalse($stepUp->required(null, new Request()));
        self::assertSame(QrLoginSmsStepUpCondition::Always, $stepUp->condition($this->profile('sms_code', 'always')));
        self::assertSame(QrLoginSmsStepUpCondition::UntrustedDevice, $stepUp->condition($this->profile('sms_code', 'untrusted_device')));
        // Only a provider may answer "never".
        self::assertSame(QrLoginSmsStepUpCondition::Always, $stepUp->condition($this->profile('sms_code', 'never')));
    }

    public function testAServiceOfAnotherTypeAsksForACode(): void
    {
        $stepUp = new QrLoginSmsStepUp(providers: new ServiceLocator(['default' => static fn (): stdClass => new stdClass()]));
        self::assertSame(QrLoginSmsStepUpCondition::Always, $stepUp->condition($this->profile('sms_code', 'untrusted_device')));
    }

    private function profile(string $requires, string $condition): ProfileSettings
    {
        return ProfileRegistryFactory::single(TestUser::class, ['qr_login' => ['approve_requires' => $requires, 'sms_step_up' => ['condition' => $condition]]])->getDefault();
    }
}
