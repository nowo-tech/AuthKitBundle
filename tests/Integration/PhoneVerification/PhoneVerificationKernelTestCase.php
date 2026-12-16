<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nowo\AuthKitBundle\PhoneVerification\PhoneVerificationManager;
use Nowo\AuthKitBundle\Tests\Integration\Kernel\Entity\KernelUser;
use Nowo\AuthKitBundle\Tests\Support\KernelListeners;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Real-kernel phone verification tests (2.12.0): fresh SQLite schema, a member with an E.164 number, one without a
 * number and a support user (switch_user); the delivered codes are captured.
 */
abstract class PhoneVerificationKernelTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    /** @var list<object> */
    protected array $events = [];

    protected static function getKernelClass(): string
    {
        return PhoneVerificationTestKernel::class;
    }

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $cache = self::getContainer()->get('cache.app');
        self::assertInstanceOf(CacheItemPoolInterface::class, $cache);
        $cache->clear();

        $em       = $this->em();
        $schema   = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);
        $em->persist((new KernelUser())->setEmail('member@example.com')->setPassword('member-password-123')->setPhone('+34 600 111 222'));
        $em->persist((new KernelUser())->setEmail('nophone@example.com')->setPassword('nophone-password-123'));
        $em->persist((new KernelUser())->setEmail('support@example.com')->setPassword('support-password-123')->setRoles(['ROLE_SUPPORT'])->setPhone('+34600999888'));
        $em->flush();
        $em->clear();

        $dispatcher = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        foreach (['PhoneVerificationCodeSentEvent', 'PhoneVerifiedEvent', 'PhoneVerificationFailedEvent', 'PhoneVerificationClearedEvent'] as $event) {
            KernelListeners::add($dispatcher, 'Nowo\\AuthKitBundle\\PhoneVerification\\Event\\' . $event, function (object $e): void {
                $this->events[] = $e;
            });
        }
    }

    protected function em(): EntityManagerInterface
    {
        $em = self::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $em);

        return $em;
    }

    protected function clock(): MockClock
    {
        $clock = self::getContainer()->get(MockClock::class);
        self::assertInstanceOf(MockClock::class, $clock);

        return $clock;
    }

    protected function notifier(): CapturingPhoneVerificationNotifier
    {
        $notifier = self::getContainer()->get(CapturingPhoneVerificationNotifier::class);
        self::assertInstanceOf(CapturingPhoneVerificationNotifier::class, $notifier);

        return $notifier;
    }

    protected function manager(): PhoneVerificationManager
    {
        $manager = self::getContainer()->get(PhoneVerificationManager::class);
        self::assertInstanceOf(PhoneVerificationManager::class, $manager);

        return $manager;
    }

    protected function user(string $email): KernelUser
    {
        $this->em()->clear();
        $user = $this->em()->find(KernelUser::class, $email);
        self::assertInstanceOf(KernelUser::class, $user);

        return $user;
    }

    /**
     * Posts the AuthKit login form (follows nothing).
     */
    protected function signIn(string $email, string $password, bool $remember = false): Crawler
    {
        $crawler = $this->client->request('GET', '/login');
        $form    = $crawler->filter('form')->form(['login_form[_username]' => $email, 'login_form[_password]' => $password]);
        if ($remember) {
            $box = $form['login_form[_remember_me]'];
            self::assertInstanceOf(ChoiceFormField::class, $box);
            $box->tick();
        }

        return $this->client->submit($form);
    }

    /**
     * Submits a form of the current page found by its data-testid, then follows the redirect.
     *
     * @param array<string, string> $values
     */
    protected function submitTestForm(Crawler $page, string $testId, array $values = []): Crawler
    {
        $form = $page->filter('form[data-testid="' . $testId . '"]')->form($values);
        $this->client->submit($form);

        return $this->client->followRedirect();
    }
}
