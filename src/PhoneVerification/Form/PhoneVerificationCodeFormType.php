<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Form;

use Nowo\AuthKitBundle\Form\OtpInputTypeResolver;
use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\FormKitBundle\Attribute\FormKitConfig;
use Nowo\FormKitBundle\Form\FormOptionsTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

use function is_array;
use function is_string;
use function trim;

/**
 * The SMS code field (2.12.0) of the phone verification page and of the QR sign-in SMS step-up. CSRF-protected through
 * FormKit (the token id names the profile and the purpose).
 *
 * With `otp_input.enabled` and `otp_input.phone_verification_code` (default true) and nowo-tech/otp-input-bundle
 * installed, the code renders with OtpType (numeric, one box per digit; a plain text input without JavaScript). The
 * submitted value is the raw string either way (OtpType's normaliser is removed): the code store compares it in
 * constant time. Stateless (worker safe).
 *
 * @phpstan-import-type OtpInputConfig from OtpInputTypeResolver
 */
#[FormKitConfig('auth_kit')]
final class PhoneVerificationCodeFormType extends AbstractType
{
    use FormOptionsTrait;

    /** Class of the OtpInput host element of the code (styling hook of nowo-auth-kit.css). */
    public const OTP_CONTAINER_CLASS = 'nowo-auth-kit-phone-otp';

    public function __construct(
        private readonly OtpInputTypeResolver $otpInputTypeResolver = new OtpInputTypeResolver(),
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $digits = PhoneVerificationCodes::DIGITS;
        $code   = [
            'label'       => 'phone_verification.field.code',
            'help'        => 'phone_verification.field.code_help',
            'placeholder' => false,
            'required'    => true,
            'attr'        => [
                'autocomplete' => 'one-time-code',
                'inputmode'    => 'numeric',
                'pattern'      => '[0-9]*',
                'maxlength'    => $digits,
            ],
            'constraints' => [new NotBlank(message: 'phone_verification.error.code_format'), new Length(max: $digits, maxMessage: 'phone_verification.error.code_format')],
        ];
        /** @var OtpInputConfig|null $otpInput */
        $otpInput = $options['otp_input'];
        $otpType  = $this->otpInputTypeResolver->resolveMfaCodeType(is_array($otpInput) && $this->otpInputTypeResolver->wantsPhoneVerificationCode($otpInput));
        if ($otpType === null) {
            $this->addText($builder, 'code', $code);

            return;
        }
        $this->addWithDefaults($builder, 'code', $otpType, [
            ...$code,
            'attr'               => ['maxlength' => $digits],
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'container_class'    => 'nowo-otp-input__container ' . self::OTP_CONTAINER_CLASS,
            'length'             => $digits,
            'numeric_only'       => true,
            'uppercase'          => false,
            'autofocus'          => false,
        ]);
        // Same submitted value as the text field (no digit filter, no truncation).
        $builder->get('code')->resetModelTransformers();
    }

    /**
     * The typed code, trimmed ('' when none).
     *
     * @param FormInterface<mixed> $form
     */
    public static function submittedCode(FormInterface $form): string
    {
        $code = $form->get('code')->getData();

        return is_string($code) ? trim($code) : '';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'csrf_token_id'      => 'nowo_auth_kit_phone_verification',
            'otp_input'          => null,
        ]);
        $resolver->setAllowedTypes('otp_input', ['null', 'array']);
    }
}
