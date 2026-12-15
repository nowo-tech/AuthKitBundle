<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification\Form;

use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\FormKitBundle\Attribute\FormKitConfig;
use Nowo\FormKitBundle\Form\FormOptionsTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

use function is_string;

/**
 * Password confirmation of the phone verification page (2.12.0): asked when the session did not sign in within
 * `phone_verification.recent_sign_in`. CSRF-protected through FormKit. Stateless (worker safe).
 */
#[FormKitConfig('auth_kit')]
final class PhoneVerificationPasswordFormType extends AbstractType
{
    use FormOptionsTrait;

    /** Longest password accepted (the hashers refuse longer ones too). */
    public const MAX_LENGTH = 4096;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addPassword($builder, 'password', [
            'label'       => 'phone_verification.field.password',
            'help'        => false,
            'placeholder' => false,
            'required'    => true,
            'attr'        => ['autocomplete' => 'current-password', 'maxlength' => self::MAX_LENGTH],
            'constraints' => [new NotBlank(), new Length(max: self::MAX_LENGTH)],
        ]);
    }

    /**
     * The typed password ('' when none).
     *
     * @param FormInterface<mixed> $form
     */
    public static function submittedPassword(FormInterface $form): string
    {
        $password = $form->get('password')->getData();

        return is_string($password) ? $password : '';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'csrf_token_id'      => 'nowo_auth_kit_phone_verification_reauth',
        ]);
    }
}
