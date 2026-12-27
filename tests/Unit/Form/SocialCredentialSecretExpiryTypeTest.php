<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Form;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Form\SocialCredentialSecretExpiryType;
use Nowo\CredentialHealthContract\ExpirySource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

/**
 * 2.16.0: the optional secret expiry field of a host's credential form (date, typed, range-checked).
 */
final class SocialCredentialSecretExpiryTypeTest extends TestCase
{
    public function testAnEmptyFieldIsValidAndClearsTheDate(): void
    {
        $credential = (new SocialLoginCredential())->setSecretExpiresAt(new DateTimeImmutable('+1 year'));
        $form       = $this->factory()->createBuilder(FormType::class, $credential, ['data_class' => SocialLoginCredential::class])
            ->add('secretExpiresAt', SocialCredentialSecretExpiryType::class)
            ->getForm();

        $form->submit(['secretExpiresAt' => '']);

        self::assertTrue($form->isValid());
        self::assertNull($credential->getSecretExpiresAt());
        self::assertNull($credential->getSecretExpirySource());
    }

    public function testADateIsWrittenAsTyped(): void
    {
        $credential = new SocialLoginCredential();
        $date       = (new DateTimeImmutable('+6 months'))->format('Y-m-d');
        $form       = $this->factory()->createBuilder(FormType::class, $credential, ['data_class' => SocialLoginCredential::class])
            ->add('secretExpiresAt', SocialCredentialSecretExpiryType::class)
            ->getForm();

        $form->submit(['secretExpiresAt' => $date]);

        self::assertTrue($form->isValid());
        self::assertSame($date, $credential->getSecretExpiresAt()?->format('Y-m-d'));
        self::assertSame(ExpirySource::Typed, $credential->getSecretExpirySource());
    }

    public function testOutOfRangeDatesAreRefused(): void
    {
        foreach (['1999-12-31', (new DateTimeImmutable('+11 years'))->format('Y-m-d')] as $date) {
            $form = $this->factory()->create(SocialCredentialSecretExpiryType::class);
            $form->submit($date);

            self::assertFalse($form->isValid(), $date);
            self::assertSame('social_credential.secret_expires_at.out_of_range', $form->getErrors()[0]->getMessageTemplate());
        }
    }

    public function testDefaults(): void
    {
        $form    = $this->factory()->create(SocialCredentialSecretExpiryType::class);
        $options = $form->getConfig()->getOptions();

        self::assertFalse($options['required']);
        self::assertSame('single_text', $options['widget']);
        self::assertSame('datetime_immutable', $options['input']);
        self::assertSame('NowoAuthKitBundle', $options['translation_domain']);
        self::assertSame('social_credential.secret_expires_at.label', $options['label']);
        self::assertSame('nowo_auth_kit_social_credential_secret_expiry', $form->getConfig()->getType()->getBlockPrefix());
    }

    private function factory(): FormFactoryInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();
    }
}
