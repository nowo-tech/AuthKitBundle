<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\LoginMethod;

use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\LoginMethod\Controller\LastLoginMethodForgetController;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\AuthPageFixtures;
use Nowo\AuthKitBundle\Tests\Support\FormKitTestSupport;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Nowo\AuthKitBundle\Tests\Unit\Support\AuthKitTestUrlGenerator;
use Nowo\FormKitBundle\Form\CsrfOnlyFormFactory;
use Nowo\FormKitBundle\Form\FormTypeMap;
use Nowo\FormKitBundle\Form\Type\CsrfOnlyType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * 2.13.0: "Use another method" is a CSRF-protected POST that removes the cookie and returns to the sign-in page.
 */
final class LastLoginMethodForgetControllerTest extends TestCase
{
    public function testAValidPostRemovesTheCookie(): void
    {
        $response = $this->controller()->forget($this->post('csrf-nowo_auth_kit_last_method_forget.default'));

        self::assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        self::assertSame('/generated/nowo_auth_kit_login', $response->headers->get('Location'));
        $cookies = $response->headers->getCookies();
        self::assertCount(2, $cookies, 'HTTPS: the __Host- cookie and a plain one (audit ZMW-L1).');
        self::assertSame(['__Host-' . LoginConfiguration::DEFAULT_COOKIE_NAME, LoginConfiguration::DEFAULT_COOKIE_NAME], [$cookies[0]->getName(), $cookies[1]->getName()]);
        self::assertTrue($cookies[0]->isCleared());
        self::assertTrue($cookies[1]->isCleared());
    }

    public function testAForgedPostChangesNothing(): void
    {
        $response = $this->controller()->forget($this->post('forged'));

        self::assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        self::assertSame([], $response->headers->getCookies());
        self::assertSame([], $this->controller()->forget(Request::create('/login/last-method/forget', 'POST'))->headers->getCookies());
    }

    public function testDisabledProfileOnlyRedirects(): void
    {
        $response = $this->controller(false)->forget($this->post('csrf-nowo_auth_kit_last_method_forget.default'));

        self::assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        self::assertSame([], $response->headers->getCookies());
    }

    public function testFormPostsToTheConfiguredRoute(): void
    {
        $profile = ProfileRegistryFactory::single(TestUser::class, ['login' => ['last_method' => ['enabled' => true, 'routes' => ['forget' => ['path' => '/x', 'name' => 'app_forget']]]]])->getDefault();
        $form    = LastLoginMethodForgetController::form($this->forms(), $profile, $this->urls());

        self::assertSame('/generated/app_forget', $form->getConfig()->getAction());
        self::assertSame('POST', $form->getConfig()->getMethod());
    }

    private function controller(bool $enabled = true): LastLoginMethodForgetController
    {
        return new LastLoginMethodForgetController(
            $this->forms(),
            $this->urls(),
            ProfileRegistryFactory::requestResolver(TestUser::class, ['login' => ['last_method' => ['enabled' => $enabled]]]),
        );
    }

    private function post(string $token): Request
    {
        return Request::create('https://app.example.com/login/last-method/forget', 'POST', ['csrf_only' => ['_token' => $token]]);
    }

    private function forms(): CsrfOnlyFormFactory
    {
        return new CsrfOnlyFormFactory(Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new CsrfExtension(AuthPageFixtures::csrfTokenManager()))
            ->addType(new CsrfOnlyType(FormKitTestSupport::merger(), new FormTypeMap()))
            ->getFormFactory());
    }

    private function urls(): AuthKitUrlGenerator
    {
        $inner = $this->createStub(UrlGeneratorInterface::class);
        $inner->method('generate')->willReturnCallback(static fn (string $name): string => '/generated/' . $name);

        return AuthKitTestUrlGenerator::fromMock($inner);
    }
}
