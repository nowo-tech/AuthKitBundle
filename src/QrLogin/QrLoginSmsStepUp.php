<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\QrLogin;

use Nowo\AuthKitBundle\DeviceIntelligence\DeviceIntelligenceContext;
use Nowo\AuthKitBundle\Enum\QrLoginApproveMode;
use Nowo\AuthKitBundle\Enum\QrLoginSmsStepUpCondition;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Throwable;
use UnexpectedValueException;

use function get_debug_type;
use function sprintf;

/**
 * Whether a QR approval asks for the SMS code (2.15.0): `qr_login.approve_requires: sms_code` with the condition of the
 * host's {@see QrLoginSmsStepUpModeProviderInterface}, else the configured `qr_login.sms_step_up.condition`.
 *
 * Stateless (worker safe): the provider is asked on every call.
 */
final readonly class QrLoginSmsStepUp
{
    /**
     * @param ContainerInterface|null $providers profile name => {@see QrLoginSmsStepUpModeProviderInterface} (`qr_login.sms_step_up.mode_provider`)
     */
    public function __construct(
        private DeviceIntelligenceContext $devices = new DeviceIntelligenceContext(),
        private ?ContainerInterface $providers = null,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * The condition in force now, or null when the profile does not approve with SMS codes.
     */
    public function condition(ProfileSettings $profile): ?QrLoginSmsStepUpCondition
    {
        if (($profile->qrLogin['approve_requires'] ?? null) !== QrLoginApproveMode::SmsCode->value) {
            return null;
        }
        if ($this->providers?->has($profile->name) === true) {
            try {
                $provider = $this->providers->get($profile->name);
                if (!$provider instanceof QrLoginSmsStepUpModeProviderInterface) {
                    throw new UnexpectedValueException(sprintf('%s does not implement %s.', get_debug_type($provider), QrLoginSmsStepUpModeProviderInterface::class));
                }
                $mode = $provider->mode($profile);
                if ($mode !== null) {
                    return QrLoginSmsStepUpCondition::tryFrom($mode) ?? throw new UnexpectedValueException('Unknown mode.');
                }
            } catch (Throwable $e) {
                $this->logger->error('The QR sign-in SMS mode provider failed: a code is asked.', ['profile' => $profile->name, 'exception' => $e]);

                return QrLoginSmsStepUpCondition::Always;
            }
        }
        $configured = $profile->qrLogin['sms_step_up']['condition'] ?? null;

        return $configured === QrLoginSmsStepUpCondition::UntrustedDevice->value ? QrLoginSmsStepUpCondition::UntrustedDevice : QrLoginSmsStepUpCondition::Always;
    }

    /**
     * Whether an approval of this request needs a code under that condition.
     */
    public function required(?QrLoginSmsStepUpCondition $condition, Request $request): bool
    {
        return match ($condition) {
            QrLoginSmsStepUpCondition::Always          => true,
            QrLoginSmsStepUpCondition::UntrustedDevice => !$this->devices->isTrusted($request),
            QrLoginSmsStepUpCondition::Never, null     => false,
        };
    }
}
