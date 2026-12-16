<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Form;

use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\AuthKitBundle\PhoneVerification\Form\PhoneVerificationCodeFormType;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationCodes;
use Nowo\FormKitBundle\Attribute\FormKitConfig;
use Nowo\FormKitBundle\Form\FormOptionsTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

use function is_string;

/**
 * Phone-side QR login approval. The slide field is the submit when SlideToConfirm is available;
 * otherwise a CSRF-protected submit button is used. 2.12.0: with the `sms_code` option, the SMS step-up code field
 * (`qr_login.approve_requires: sms_code`) comes first.
 */
#[FormKitConfig('auth_kit')]
final class QrLoginApproveType extends AbstractType
{
    use FormOptionsTrait;

    public const CSRF_TOKEN_ID = 'qr_login_approve';

    public function __construct(
        private readonly SlideToConfirmTypeResolver $slideToConfirmTypeResolver = new SlideToConfirmTypeResolver(),
        private readonly OtpInputTypeResolver $otpInputTypeResolver = new OtpInputTypeResolver(),
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addWithDefaults($builder, 't', HiddenType::class, [
            'label'       => false,
            'required'    => true,
            'help'        => false,
            'placeholder' => false,
            'constraints' => [new NotBlank()],
        ]);

        if ($options['sms_code'] === true) {
            $this->addSmsCode($builder, $options['otp_input']);
        }

        $swipeType = $this->slideToConfirmTypeResolver->resolveSwipeType();
        $profile   = $options['slide_profile'];
        if ($swipeType !== null && is_string($profile) && $profile !== '') {
            $this->addWithDefaults($builder, 'confirm', $swipeType, [
                'label'              => false,
                'mapped'             => false,
                'required'           => true,
                'help'               => false,
                'placeholder'        => false,
                'profile'            => $profile,
                'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
                'text'               => 'qr_login.approve.slide',
                'confirmed_text'     => 'qr_login.approve.confirmed',
                'hint'               => 'qr_login.approve.slide_hint',
            ]);

            return;
        }

        $this->addWithDefaults($builder, 'submit', SubmitType::class, [
            'label'              => 'qr_login.approve.submit',
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'attr'               => ['class' => 'nowo-auth-kit__button'],
        ]);
    }

    /**
     * The SMS step-up code field (2.12.0, `qr_login.approve_requires: sms_code`): OtpType boxes when the profile's
     * `otp_input` asks for them and the package is installed, else a text field. The raw string is submitted either way.
     *
     * @param array<string, mixed>|null $otpInput the profile's `otp_input` config
     */
    private function addSmsCode(FormBuilderInterface $builder, ?array $otpInput): void
    {
        $digits = PhoneVerificationCodes::DIGITS;
        $code   = [
            'label'       => 'qr_login.sms.code',
            'help'        => 'qr_login.sms.code_help',
            'placeholder' => false,
            'required'    => true,
            'mapped'      => false,
            'attr'        => ['autocomplete' => 'one-time-code', 'inputmode' => 'numeric', 'pattern' => '[0-9]*', 'maxlength' => $digits],
            'constraints' => [new NotBlank(message: 'phone_verification.error.code_format'), new Length(max: $digits, maxMessage: 'phone_verification.error.code_format')],
        ];
        $otpType = $this->otpInputTypeResolver->resolveMfaCodeType($this->otpInputTypeResolver->wantsPhoneVerificationCode($otpInput));
        if ($otpType === null) {
            $this->addText($builder, 'sms_code', $code);

            return;
        }
        $this->addWithDefaults($builder, 'sms_code', $otpType, [
            ...$code,
            'attr'               => ['maxlength' => $digits],
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'container_class'    => 'nowo-otp-input__container ' . PhoneVerificationCodeFormType::OTP_CONTAINER_CLASS,
            'length'             => $digits,
            'numeric_only'       => true,
            'uppercase'          => false,
            'autofocus'          => false,
        ]);
        $builder->get('sms_code')->resetModelTransformers();
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'csrf_protection'    => true,
            'csrf_field_name'    => '_csrf_token',
            'csrf_token_id'      => self::CSRF_TOKEN_ID,
            'slide_profile'      => 'danger',
            'sms_code'           => false,
            'otp_input'          => null,
        ]);
        $resolver->setAllowedTypes('slide_profile', ['string', 'null']);
        $resolver->setAllowedTypes('sms_code', 'bool');
        $resolver->setAllowedTypes('otp_input', ['null', 'array']);
    }
}
