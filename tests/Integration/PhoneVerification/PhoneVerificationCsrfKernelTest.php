<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Flash\AuthKitFlashMessenger;
use Nowo\AuthKitBundle\PhoneVerification\Controller\PhoneVerificationController;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationThrottle;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\FormKitBundle\Form\CsrfOnlyFormFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Twig\Environment;

/**
 * Audit ZKN-L-3 (2.12.0): the verification page never handles a form without CSRF protection (403), even if the
 * container-level check (CsrfProtectionPass) were bypassed.
 */
final class PhoneVerificationCsrfKernelTest extends PhoneVerificationKernelTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function actions(): iterable
    {
        yield 'send' => ['send'];
        yield 'confirm' => ['confirm'];
        yield 'reauthenticate' => ['reauthenticate'];
    }

    #[DataProvider('actions')]
    public function testAFormWithoutCsrfProtectionIsRefused(string $action): void
    {
        $container = self::getContainer();
        $user      = $this->user('member@example.com');
        $tokens    = $container->get('security.token_storage');
        self::assertInstanceOf(TokenStorageInterface::class, $tokens);
        $tokens->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        $forms = $container->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $forms);
        $unprotected = self::withoutCsrf($forms);

        $controller = new PhoneVerificationController(
            self::service('twig', Environment::class),
            $unprotected,
            new CsrfOnlyFormFactory($unprotected),
            $tokens,
            self::service('security.authorization_checker', AuthorizationCheckerInterface::class),
            $this->manager(),
            self::service(PhoneVerificationThrottle::class, PhoneVerificationThrottle::class),
            self::service(ProfileRegistry::class, ProfileRegistry::class),
            self::service(AuthKitUrlGenerator::class, AuthKitUrlGenerator::class),
            self::service(AuthKitFlashMessenger::class, AuthKitFlashMessenger::class),
            self::service('security.user_password_hasher', UserPasswordHasherInterface::class),
        );

        $this->expectException(AccessDeniedHttpException::class);
        $this->expectExceptionMessage('CSRF protection is required.');
        $controller->{$action}(Request::create('/account/phone/' . $action, 'POST'));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function service(string $id, string $class): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    /**
     * The application's form factory with CSRF protection turned off on every form it builds.
     */
    private static function withoutCsrf(FormFactoryInterface $forms): FormFactoryInterface
    {
        return new class($forms) implements FormFactoryInterface {
            public function __construct(private readonly FormFactoryInterface $forms)
            {
            }

            /** @param array<string, mixed> $options */
            public function create(string $type = FormType::class, mixed $data = null, array $options = []): FormInterface
            {
                return $this->forms->create($type, $data, ['csrf_protection' => false] + $options);
            }

            /** @param array<string, mixed> $options */
            public function createNamed(string $name, string $type = FormType::class, mixed $data = null, array $options = []): FormInterface
            {
                return $this->forms->createNamed($name, $type, $data, ['csrf_protection' => false] + $options);
            }

            /** @param array<string, mixed> $options */
            public function createForProperty(string $class, string $property, mixed $data = null, array $options = []): FormInterface
            {
                return $this->forms->createForProperty($class, $property, $data, ['csrf_protection' => false] + $options);
            }

            /** @param array<string, mixed> $options */
            public function createBuilder(string $type = FormType::class, mixed $data = null, array $options = []): FormBuilderInterface
            {
                return $this->forms->createBuilder($type, $data, ['csrf_protection' => false] + $options);
            }

            /** @param array<string, mixed> $options */
            public function createNamedBuilder(string $name, string $type = FormType::class, mixed $data = null, array $options = []): FormBuilderInterface
            {
                return $this->forms->createNamedBuilder($name, $type, $data, ['csrf_protection' => false] + $options);
            }

            /** @param array<string, mixed> $options */
            public function createBuilderForProperty(string $class, string $property, mixed $data = null, array $options = []): FormBuilderInterface
            {
                return $this->forms->createBuilderForProperty($class, $property, $data, ['csrf_protection' => false] + $options);
            }
        };
    }
}
