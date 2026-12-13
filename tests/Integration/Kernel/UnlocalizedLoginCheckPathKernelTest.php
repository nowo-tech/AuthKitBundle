<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Kernel;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * locale.in_path "both" + unlocalized "serve" with the firewall check_path on the localized route
 * ("nowo_auth_kit_login"): the form login must authenticate on the bare twin "/login" and on every "/{_locale}/login".
 */
final class UnlocalizedLoginCheckPathKernelTest extends WebTestCase
{
    private KernelBrowser $client;

    protected static function getKernelClass(): string
    {
        return LocalizedLogoutTestKernel::class;
    }

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();

        /** @var EntityManagerInterface $em */
        $em       = self::getContainer()->get('doctrine.orm.entity_manager');
        $schema   = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);

        $em->persist((new KernelUser())->setEmail('ada@example.com')->setPassword('old-password-123'));
        $em->flush();
        $em->clear();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function loginPaths(): iterable
    {
        yield 'bare twin' => ['/login'];
        yield 'default locale' => ['/en/login'];
        yield 'other locale' => ['/es/login'];
    }

    #[DataProvider('loginPaths')]
    public function testTheFormLoginAuthenticatesOn(string $path): void
    {
        $this->postLogin($path, 'old-password-123');

        self::assertSame($path, $this->client->getRequest()->getPathInfo());
        self::assertResponseRedirects('/home');
        self::assertTrue($this->isSignedIn());
    }

    #[DataProvider('loginPaths')]
    public function testAWrongPasswordIsRejectedOn(string $path): void
    {
        $this->postLogin($path, 'not-the-password');

        self::assertResponseRedirects();
        self::assertStringEndsWith('/login', (string) $this->client->getResponse()->headers->get('Location'));
        self::assertFalse($this->isSignedIn());
    }

    public function testAGetWithCredentialsOnTheBareTwinDoesNotAuthenticate(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $values  = $crawler->filter('[data-nowo-ui-region="form"]')->form([
            'login_form[_username]' => 'ada@example.com',
            'login_form[_password]' => 'old-password-123',
        ])->getPhpValues();

        $this->client->request('GET', '/login', $values);

        self::assertResponseIsSuccessful();
        self::assertFalse($this->isSignedIn());
    }

    public function testTheSessionIdMigratesOnLoginViaTheBareTwin(): void
    {
        $this->client->request('GET', '/login');
        $before = $this->client->getRequest()->getSession()->getId();
        self::assertNotSame('', $before);

        $this->postLogin('/login', 'old-password-123');
        self::assertResponseRedirects('/home');

        self::assertTrue($this->isSignedIn());
        self::assertNotSame($before, $this->client->getRequest()->getSession()->getId());
    }

    #[DataProvider('loginPaths')]
    public function testAForgedCsrfTokenIsRejectedOn(string $path): void
    {
        $this->client->request('GET', $path);
        $this->client->request('POST', $path, ['login_form' => [
            '_username'   => 'ada@example.com',
            '_password'   => 'old-password-123',
            '_csrf_token' => 'forged',
        ]]);

        self::assertResponseRedirects();
        self::assertFalse($this->isSignedIn());
    }

    /**
     * Posts the rendered login form (its CSRF token included) to the given path, not to the form's own action.
     */
    private function postLogin(string $path, string $password): void
    {
        $crawler = $this->client->request('GET', $path);
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('[data-nowo-ui-region="form"]')->form([
            'login_form[_username]' => 'ada@example.com',
            'login_form[_password]' => $password,
        ]);

        $this->client->request('POST', $path, $form->getPhpValues());
    }

    private function isSignedIn(): bool
    {
        $this->client->request('GET', '/logout-link');

        return $this->client->getRequest()->getSession()->has('_security_main');
    }
}
