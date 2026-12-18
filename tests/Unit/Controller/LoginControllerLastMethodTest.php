<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Nowo\AuthKitBundle\Controller\LoginController;
use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\Entity\SamlProvider;
use Nowo\AuthKitBundle\Form\LoginFormType;
use Nowo\AuthKitBundle\Form\PasswordFieldTypeResolver;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\MagicLogin\MagicLoginGate;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetGate;
use Nowo\AuthKitBundle\QrLogin\QrLoginGate;
use Nowo\AuthKitBundle\Repository\SamlProviderRepository;
use Nowo\AuthKitBundle\Repository\SocialLoginCredentialRepository;
use Nowo\AuthKitBundle\Security\RegistrationGate;
use Nowo\AuthKitBundle\SocialLogin\SocialLoginGate;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\AuthPageFixtures;
use Nowo\AuthKitBundle\Tests\Support\FormKitTestSupport;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Nowo\AuthKitBundle\Tests\Support\Saml\SamlProviders;
use Nowo\AuthKitBundle\Tests\Unit\Support\AuthKitTestUrlGenerator;
use Nowo\AuthKitBundle\View\ProviderLink;
use Nowo\FormKitBundle\Form\FormTypeMap;
use Nowo\FormKitBundle\Form\Type\CsrfOnlyType;
use Nowo\UiKitBundle\View\Link;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Validator\Validation;
use Twig\Environment;

/**
 * 2.13.0: the remembered method of the login page: the magic link, and an `sso:` key that names a SAML provider (offered
 * only when SAML is on and the provider is enabled and completely set up).
 */
final class LoginControllerLastMethodTest extends TestCase
{
    public function testMagicLinkIsOfferedFirstAndLeavesTheAlternatives(): void
    {
        $context = $this->render('magic_link', ['magic_login' => ['mode' => 'enabled']]);

        self::assertSame('magic_link', $context['last_method']['key']);
        self::assertSame('magic_link', $context['last_method']['kind']);
        self::assertInstanceOf(Link::class, $context['last_method']['link']);
        self::assertSame('/generated/nowo_auth_kit_magic_login_request', $context['last_method']['link']->href);
        self::assertSame([], $context['alternative_links']);
    }

    public function testMagicLinkKeyIsIgnoredWhenMagicLoginIsOff(): void
    {
        self::assertNull($this->render('magic_link')['last_method']);
    }

    public function testSsoKeyOfACompleteSamlProvider(): void
    {
        $context = $this->render('sso:acme', ['saml' => ['mode' => 'enabled']], SamlProviders::acme());

        self::assertSame('sso', $context['last_method']['kind']);
        self::assertInstanceOf(ProviderLink::class, $context['last_method']['link']);
        self::assertSame('acme', $context['last_method']['link']->provider);
        self::assertSame('/generated/nowo_auth_kit_saml_login_start', $context['last_method']['link']->href);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: bool, 2: bool}>
     */
    public static function unusableSaml(): iterable
    {
        yield 'saml off' => [[], true, true];
        yield 'provider disabled' => [['saml' => ['mode' => 'enabled']], false, true];
        yield 'provider not set up' => [['saml' => ['mode' => 'enabled']], true, false];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    #[DataProvider('unusableSaml')]
    public function testSsoKeyOfAnUnusableSamlProviderIsIgnored(array $overrides, bool $enabled, bool $complete): void
    {
        $row = $complete ? SamlProviders::acme() : (new SamlProvider())->setProvider('acme')->setLabel('Acme');
        $row->setEnabled($enabled);

        self::assertNull($this->render('sso:acme', $overrides, $row)['last_method']);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function render(string $cookie, array $overrides = [], ?object $samlRow = null): array
    {
        $overrides += ['login' => ['alternatives' => 'collapsed', 'last_method' => ['enabled' => true]]];
        $registry    = ProfileRegistryFactory::single(TestUser::class, $overrides);
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addExtension(new CsrfExtension(AuthPageFixtures::csrfTokenManager()))
            ->addType(FormKitTestSupport::withMerger(new LoginFormType($registry, new PasswordFieldTypeResolver())))
            ->addType(new CsrfOnlyType(FormKitTestSupport::merger(), new FormTypeMap()))
            ->getFormFactory();

        $authenticationUtils = $this->createStub(AuthenticationUtils::class);
        $authenticationUtils->method('getLastUsername')->willReturn('');
        $credentials = $this->createStub(SocialLoginCredentialRepository::class);
        $credentials->method('findEnabledOrdered')->willReturn([]);
        $saml = $this->createStub(SamlProviderRepository::class);
        $saml->method('findOneByProvider')->willReturn($samlRow);

        $captured = [];
        $twig     = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(static function (string $template, array $context) use (&$captured): string {
            $captured = $context;

            return '<html>login</html>';
        });
        $inner = $this->createStub(UrlGeneratorInterface::class);
        $inner->method('generate')->willReturnCallback(static fn (string $name): string => '/generated/' . $name);

        $controller = new LoginController(
            $twig,
            $formFactory,
            $authenticationUtils,
            $this->createStub(TokenStorageInterface::class),
            AuthKitTestUrlGenerator::fromMock($inner),
            new RegistrationGate($this->createStub(EntityManagerInterface::class), $registry),
            new PasswordResetGate($registry),
            new MagicLoginGate($registry),
            new SocialLoginGate($registry, $credentials),
            new QrLoginGate($registry),
            $credentials,
            ProfileRegistryFactory::requestResolver(TestUser::class, $overrides),
            lastMethods: new LastLoginMethodCookie(),
            samlProviders: $saml,
        );
        $controller->login(Request::create('/login', cookies: [LoginConfiguration::DEFAULT_COOKIE_NAME => $cookie]));

        return $captured;
    }
}
