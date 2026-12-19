<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Nowo\AuthKitBundle\Controller\LoginController;
use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\Form\LoginFormType;
use Nowo\AuthKitBundle\Form\PasswordFieldTypeResolver;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\MagicLogin\MagicLoginGate;
use Nowo\AuthKitBundle\PasswordReset\PasswordResetGate;
use Nowo\AuthKitBundle\QrLogin\QrLoginGate;
use Nowo\AuthKitBundle\Repository\SocialLoginCredentialRepository;
use Nowo\AuthKitBundle\Security\RegistrationGate;
use Nowo\AuthKitBundle\SocialLogin\SocialLoginGate;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\AuthPageFixtures;
use Nowo\AuthKitBundle\Tests\Support\FormKitTestSupport;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Nowo\AuthKitBundle\Tests\Unit\Support\AuthKitTestUrlGenerator;
use Nowo\FormKitBundle\Form\FormTypeMap;
use Nowo\FormKitBundle\Form\Type\CsrfOnlyType;
use Nowo\UiKitBundle\View\Link;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Validator\Validation;
use Twig\Environment;

/**
 * 2.13.0: the remembered method of the login page: the magic link; never a SAML provider (audit ZMW-I1); only with the
 * host's consent, else the cookie is expired (audit ZMW-L2).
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

    /**
     * Audit ZMW-I1: SAML providers are never buttons of the page, so an `sso:` key that names one is not offered.
     */
    public function testSsoKeyOfASamlProviderIsNotOffered(): void
    {
        self::assertNull($this->render('sso:acme', ['saml' => ['mode' => 'enabled']])['last_method']);
    }

    /**
     * Audit ZMW-L2: the cookie is used only while the hook allows it; otherwise it is ignored and expired, and the page
     * that read it is never cached.
     */
    public function testWithoutConsentTheCookieIsIgnoredAndExpired(): void
    {
        [$context, $response] = $this->renderWithResponse('magic_link', ['magic_login' => ['mode' => 'enabled']], false);

        self::assertNull($context['last_method']);
        $cookies = $response->headers->getCookies();
        self::assertCount(1, $cookies);
        self::assertSame(LoginConfiguration::DEFAULT_COOKIE_NAME, $cookies[0]->getName());
        self::assertTrue($cookies[0]->isCleared());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function testAReadCookieKeepsThePagePrivateEvenWhenNotOffered(): void
    {
        [$context, $response] = $this->renderWithResponse('password', [], true);

        self::assertNull($context['last_method']);
        self::assertSame([], $response->headers->getCookies());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    /**
     * 2.14.1 (audit ZMW-v-I1): with consent, the trusted `__Host-` cookie is used and a plain one is expired.
     */
    public function testOnHttpsWithConsentAPlainCookieIsExpired(): void
    {
        $request = Request::create('https://app.example.com/login', cookies: [
            '__Host-' . LoginConfiguration::DEFAULT_COOKIE_NAME => 'magic_link',
            LoginConfiguration::DEFAULT_COOKIE_NAME             => 'password',
        ]);
        [$context, $response] = $this->renderWithResponse('', ['magic_login' => ['mode' => 'enabled']], true, $request);

        self::assertIsArray($context['last_method']);
        self::assertSame('magic_link', $context['last_method']['key']);
        $cookies = $response->headers->getCookies();
        self::assertCount(1, $cookies);
        self::assertSame(LoginConfiguration::DEFAULT_COOKIE_NAME, $cookies[0]->getName());
        self::assertTrue($cookies[0]->isCleared());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function render(string $cookie, array $overrides = []): array
    {
        return $this->renderWithResponse($cookie, $overrides, true)[0];
    }

    /**
     * @param array<string, mixed> $overrides
     * @param Request|null $request the sign-in request (default: plain HTTP with the plain-name cookie)
     *
     * @return array{0: array<string, mixed>, 1: Response}
     */
    private function renderWithResponse(string $cookie, array $overrides, bool $consent, ?Request $request = null): array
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
        $hook = $this->createStub(LastLoginMethodConsentInterface::class);
        $hook->method('maySet')->willReturn($consent);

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
            lastMethods: new LastLoginMethodCookie(new ServiceLocator(['default' => static fn (): LastLoginMethodConsentInterface => $hook])),
        );
        $response = $controller->login($request ?? Request::create('/login', cookies: [LoginConfiguration::DEFAULT_COOKIE_NAME => $cookie]));

        return [$captured, $response];
    }
}
