<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Form\InvitationFormType;
use Nowo\AuthKitBundle\Form\QrLoginApproveType;
use Nowo\AuthKitBundle\Form\SocialCredentialSecretExpiryType;
use Nowo\AuthKitBundle\Mfa\Form\MfaCodeFormType;
use Nowo\AuthKitBundle\PhoneVerification\Form\PhoneVerificationCodeFormType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

use function html_entity_decode;
use function str_repeat;

use const ENT_QUOTES;

/**
 * 2.16.2: the constraint messages as the person reads them, with the catalogues of the bundle only.
 */
final class ConstraintMessagesRenderedKernelTest extends KernelTestCase
{
    private const EXPIRY_KEY = 'social_credential.secret_expires_at.out_of_range';

    protected static function getKernelClass(): string
    {
        return PhoneVerificationMfaTestKernel::class;
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function expiryMessages(): iterable
    {
        yield 'en' => ['en', 'Enter a date between 1 January 2000 and 10 years from now.'];
        yield 'es' => ['es', 'Introduce una fecha entre el 1 de enero de 2000 y dentro de 10 años.'];
        yield 'fr' => ['fr', 'Saisissez une date entre le 1er janvier 2000 et dans 10 ans.'];
        yield 'it' => ['it', 'Inserisci una data tra il 1° gennaio 2000 e tra 10 anni.'];
        yield 'pt' => ['pt', 'Introduza uma data entre 1 de janeiro de 2000 e daqui a 10 anos.'];
        yield 'de' => ['de', 'Gib ein Datum zwischen dem 1. Januar 2000 und in 10 Jahren ein.'];
        yield 'nl' => ['nl', 'Vul een datum in tussen 1 januari 2000 en over 10 jaar.'];
    }

    #[DataProvider('expiryMessages')]
    public function testTheExpiryFieldOfAHostForm(string $locale, string $message): void
    {
        $this->locale($locale);
        $html = $this->render($this->expiry());

        self::assertStringContainsString($message, $html);
        self::assertStringNotContainsString(self::EXPIRY_KEY, $html);
    }

    public function testAKeyInTheValidatorsCatalogueOfTheHostStillWins(): void
    {
        $this->locale('es');
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(TranslatorBagInterface::class, $translator);
        $translator->getCatalogue('es')->set(self::EXPIRY_KEY, 'Texto de la aplicación.', 'validators');
        $html = $this->render($this->expiry());

        self::assertStringContainsString('Texto de la aplicación.', $html);
        self::assertStringNotContainsString('Introduce una fecha', $html);
    }

    /**
     * @return iterable<string, array{string, class-string, array<string, mixed>, array<string, mixed>, string}>
     */
    public static function bundleForms(): iterable
    {
        $long = ['code' => str_repeat('1', 20)];
        foreach (['en' => ['Please enter an email address.', 'Please enter a valid email address.', 'Enter the 6-digit code.'], 'es' => ['Introduce una dirección de correo electrónico.', 'Introduce una dirección de correo electrónico válida.', 'Introduce el código de 6 dígitos.']] as $locale => $texts) {
            yield $locale . ' invitation, no address' => [$locale, InvitationFormType::class, [], ['email' => ''], $texts[0]];
            yield $locale . ' invitation, bad address' => [$locale, InvitationFormType::class, [], ['email' => 'nobody'], $texts[1]];
            yield $locale . ' phone code' => [$locale, PhoneVerificationCodeFormType::class, [], $long, $texts[2]];
            yield $locale . ' QR approval' => [$locale, QrLoginApproveType::class, ['sms_code' => true, 'slide_profile' => null], ['t' => 'x', 'sms_code' => ''], $texts[2]];
            yield $locale . ' two-factor code' => [$locale, MfaCodeFormType::class, [], $long, $locale === 'en' ? 'The code has the wrong format.' : 'El código no tiene el formato correcto.'];
        }
    }

    /**
     * @param class-string $type
     * @param array<string, mixed> $options
     * @param array<string, mixed> $data
     */
    #[DataProvider('bundleForms')]
    public function testTheFormsOfTheBundle(string $locale, string $type, array $options, array $data, string $message): void
    {
        $this->locale($locale);
        $form = $this->factory()->create($type, null, $options + ['csrf_protection' => false]);
        $form->submit($data);
        $html = $this->render($form);

        self::assertStringContainsString($message, $html);
        self::assertStringNotContainsString('.error.', $html);
        self::assertStringNotContainsString('invitation.form.', $html);
    }

    private function expiry(): FormInterface
    {
        $form = $this->factory()->createBuilder(FormType::class, null, ['csrf_protection' => false])
            ->add('credential', FormType::class)
            ->getForm();
        $form->get('credential')->add('secret_expires_at', SocialCredentialSecretExpiryType::class);
        $form->submit(['credential' => ['secret_expires_at' => '1999-12-31']]);
        self::assertFalse($form->isValid());

        return $form;
    }

    private function render(FormInterface $form): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return html_entity_decode($twig->createTemplate('{{ form(form) }}')->render(['form' => $form->createView()]), ENT_QUOTES);
    }

    private function factory(): FormFactoryInterface
    {
        $factory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);

        return $factory;
    }

    private function locale(string $locale): void
    {
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(LocaleAwareInterface::class, $translator);
        $translator->setLocale($locale);
    }
}
