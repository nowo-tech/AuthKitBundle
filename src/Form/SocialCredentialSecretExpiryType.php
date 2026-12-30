<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Form;

use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\NowoAuthKitBundle;
use Nowo\FormKitBundle\Attribute\FormKitConfig;
use Nowo\FormKitBundle\Form\FormOptionsTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * 2.16.0 (credential health): the optional "client secret expires on" field of a social / SSO credential, for the
 * host's credential edit form (AuthKit ships no credential admin page; add it next to the client secret field):
 *
 * ```php
 * $builder->add('secretExpiresAt', SocialCredentialSecretExpiryType::class);
 * // on submit: $credential->setSecretExpiresAt($form->get('secretExpiresAt')->getData()); (typed by a person)
 * ```
 *
 * A date (`input: datetime_immutable`, one HTML date input), never required, between 2000-01-01 and 10 years from
 * now (the same rule as {@see SocialLoginCredential::setSecretExpiresAt()}). It adds no access rule: the page that
 * holds it keeps its own authorization and CSRF protection. Mapped to an entity it reads and writes
 * `secretExpiresAt` (expiry source typed).
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
#[FormKitConfig('auth_kit')]
final class SocialCredentialSecretExpiryType extends AbstractType
{
    use FormOptionsTrait;

    /** Domain where an application may already define the message key (it then wins). */
    private const VALIDATORS_DOMAIN = 'validators';

    public function __construct(
        private readonly ?TranslatorInterface $translator = null,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'widget'             => 'single_text',
            'input'              => 'datetime_immutable',
            'required'           => false,
            'label'              => 'social_credential.secret_expires_at.label',
            'help'               => 'social_credential.secret_expires_at.help',
            'translation_domain' => NowoAuthKitBundle::TRANSLATION_DOMAIN,
            'constraints'        => [
                new Callback($this->validateRange(...)),
            ],
        ]);
    }

    /**
     * 2.16.2: the range, with its message in the bundle domain. This field lives in a form of the host, which
     * {@see Extension\ConstraintMessageTranslationExtension} does not extend, so the domain goes on the violation.
     */
    private function validateRange(mixed $value, ExecutionContextInterface $context): void
    {
        $range = new Range(
            notInRangeMessage: 'social_credential.secret_expires_at.out_of_range',
            min: SocialLoginCredential::SECRET_EXPIRES_MIN,
            max: SocialLoginCredential::SECRET_EXPIRES_MAX,
        );

        foreach ($context->getValidator()->validate($value, $range) as $violation) {
            $key     = $violation->getMessageTemplate();
            $builder = $context->buildViolation($key, $violation->getParameters())
                ->setInvalidValue($value)
                ->setCode($violation->getCode());
            if (!$this->translator instanceof TranslatorBagInterface || !$this->translator->getCatalogue()->has($key, self::VALIDATORS_DOMAIN)) {
                $builder->setTranslationDomain(NowoAuthKitBundle::TRANSLATION_DOMAIN);
            }
            $builder->addViolation();
        }
    }

    public function getParent(): string
    {
        return DateType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'nowo_auth_kit_social_credential_secret_expiry';
    }
}
