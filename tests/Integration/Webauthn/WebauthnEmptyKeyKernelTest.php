<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Nowo\AuthKitBundle\Entity\WebauthnCredential;
use Nowo\AuthKitBundle\Tests\Support\KernelListeners;
use Nowo\AuthKitBundle\Tests\Support\Webauthn\SoftwareAuthenticator;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnAuthenticationFailedEvent;
use Nowo\AuthKitBundle\Webauthn\WebauthnFailure;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\RebootableInterface;

use function array_map;
use function json_decode;

/**
 * 2.14.2 (audit ZNL-L1): an env `webauthn.hash_secret` that resolves to an empty string would be an empty HMAC key,
 * so the user handles of new passkeys would be predictable. Registration is refused (options and finish step) with
 * the "unavailable" answer of the other configuration refusals; signing in with a registered passkey keeps working.
 */
final class WebauthnEmptyKeyKernelTest extends WebauthnKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return WebauthnEmptyKeyTestKernel::class;
    }

    protected function tearDown(): void
    {
        unset($_SERVER[WebauthnEmptyKeyTestKernel::KEY_ENV]);
        parent::tearDown();
    }

    #[Test]
    public function anEmptyKeyRefusesRegistrationButNotSignIn(): void
    {
        $this->signedIn('member@example.com', 'member-password-123');
        $passkey = new SoftwareAuthenticator();
        $page    = $this->registerPasskey($passkey);
        $options = $this->json('/account/webauthn/register/options');

        // The env value now resolves to "" (the container is rebuilt from the same compiled kernel).
        $_SERVER[WebauthnEmptyKeyTestKernel::KEY_ENV] = '';
        $kernel                                       = $this->client->getKernel();
        self::assertInstanceOf(RebootableInterface::class, $kernel);
        $kernel->reboot(null);
        $this->events = [];
        $dispatcher   = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        KernelListeners::add($dispatcher, WebauthnAuthenticationFailedEvent::class, function (object $e): void {
            $this->events[] = $e;
        });

        self::assertSame(['error' => 'unavailable'], json_decode($this->json('/account/webauthn/register/options', 503), true));
        $this->client->submit($page->filter('form[name="webauthn_register"]')->form(['webauthn_register[credential]' => (new SoftwareAuthenticator())->register($options)]));
        self::assertResponseRedirects('/account/webauthn');
        self::assertStringContainsString('Passkeys are not available right now', $this->client->followRedirect()->text());
        self::assertSame([WebauthnFailure::RELYING_PARTY, WebauthnFailure::RELYING_PARTY], array_map(static fn (WebauthnAuthenticationFailedEvent $e): string => $e->reason, $this->eventsOf(WebauthnAuthenticationFailedEvent::class)));
        self::assertCount(1, $this->em()->getRepository(WebauthnCredential::class)->findAll());

        $this->client->getCookieJar()->clear();
        $this->passkeyLogin($passkey);
        self::assertResponseRedirects();
        self::assertStringStartsWith('member@example.com|', $this->whoAmI());
    }
}
