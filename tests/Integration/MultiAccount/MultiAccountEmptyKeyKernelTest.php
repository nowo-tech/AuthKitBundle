<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\MultiAccount;

use Doctrine\Persistence\ManagerRegistry;
use Nowo\AuthKitBundle\Entity\AccountVaultEntry;
use Nowo\AuthKitBundle\MultiAccount\AccountVault;
use Nowo\AuthKitBundle\MultiAccount\AccountVaultStore;
use Nowo\AuthKitBundle\MultiAccount\EventSubscriber\MultiAccountSubscriber;
use Nowo\AuthKitBundle\MultiAccount\PersonalData\AccountSwitcherPersonalDataEraser;
use Nowo\AuthKitBundle\MultiAccount\VaultCookie;
use Nowo\AuthKitBundle\MultiAccount\VaultCrypto;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Routing\AuthKitUrlGenerator;
use Nowo\UserKitBundle\PersonalData\ErasureRequest;
use Nowo\UserKitBundle\Sessions\Event\UserSessionsDeletedEvent;
use Nowo\UserKitBundle\Sessions\Event\UserSessionsRevokedEvent;
use Nowo\UserKitBundle\Sessions\Model\RevocationReason;
use Nowo\UserKitBundle\Sessions\Model\SessionUser;
use Nowo\UserKitBundle\Sessions\UserSessionManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Event\LogoutEvent;

use function bin2hex;
use function implode;
use function random_bytes;

/**
 * 2.14.3 (audit ZNP-L1): an empty `multi_account.hash_secret` turns the account switcher off, but not the clean-up of
 * the vault: a sign-out still ends every account of the browser (whatever `logout_scope`), a revoked or deleted session
 * still removes the user from every switcher, and the personal-data eraser still erases the vault rows. The rows below
 * stand for a vault filled before 2.14.3, when an empty key still ran the switcher.
 */
final class MultiAccountEmptyKeyKernelTest extends MultiAccountKernelTestCase
{
    public function testASignOutEndsEveryAccountOfTheBrowser(): void
    {
        $profiles = $this->emptyKeyProfiles();
        $profile  = $profiles->getByName('default');
        self::assertFalse($profile->multiAccountEnabled());
        self::assertTrue($profile->multiAccountConfigured());
        $request = Request::create('/logout');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $request->cookies->set(VaultCookie::name($request, $profile), implode('.', [$this->row('member@example.com'), $this->row('admin@example.com')]));
        // `current` would keep the other accounts and redirect to the chooser; with the switcher off every account ends.
        $request->attributes->set(MultiAccountSubscriber::SCOPE_ATTRIBUTE, 'current');
        $event = new LogoutEvent($request, new UsernamePasswordToken($this->user('admin@example.com'), 'main', ['ROLE_ADMIN']));

        $this->subscriber($profiles)->onLogout($event);

        self::assertNull($event->getResponse());
        self::assertSame(0, $this->vaultRows());
        self::assertSame([], $request->attributes->get(VaultCookie::QUEUE_ATTRIBUTE)['default'] ?? null);
    }

    public function testRevokedAndDeletedSessionsStillLeaveEverySwitcher(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $this->add();
        $this->signIn('admin@example.com', 'admin-password-123');
        self::assertGreaterThan(0, $this->vaultRows('member@example.com'));
        self::assertGreaterThan(0, $this->vaultRows('admin@example.com'));
        $subscriber = $this->subscriber($this->emptyKeyProfiles());

        $member = $this->user('member@example.com');
        $subscriber->onSessionsRevoked(new UserSessionsRevokedEvent($this->owner($member), $member, null, RevocationReason::Everywhere, []));
        self::assertSame(0, $this->vaultRows('member@example.com'));

        $admin = $this->user('admin@example.com');
        $subscriber->onSessionsDeleted(new UserSessionsDeletedEvent($this->owner($admin), $admin, 1));
        self::assertSame(0, $this->vaultRows('admin@example.com'));
    }

    public function testTheEraserStillErasesTheVaultRows(): void
    {
        $this->signIn('member@example.com', 'member-password-123');
        $this->add();
        $this->signIn('admin@example.com', 'admin-password-123');
        self::assertGreaterThan(0, $this->vaultRows('member@example.com'));
        $eraser = new AccountSwitcherPersonalDataEraser($this->vault(), $this->emptyKeyProfiles());
        $member = $this->user('member@example.com');
        self::assertTrue($eraser->supports($member));

        $eraser->erase(new ErasureRequest($member));

        self::assertSame(0, $this->vaultRows('member@example.com'));
        self::assertGreaterThan(0, $this->vaultRows('admin@example.com'));
    }

    /**
     * The kernel's profiles with an empty vault key (an env value that resolved to "").
     */
    private function emptyKeyProfiles(): ProfileRegistry
    {
        /** @var array<string, array<string, mixed>> $profiles */
        $profiles = self::getContainer()->getParameter('nowo_auth_kit.profiles');
        /** @var array<string, mixed> $multiAccount */
        $multiAccount                         = $profiles['default']['multi_account'];
        $multiAccount['hash_secret']          = '';
        $profiles['default']['multi_account'] = $multiAccount;

        return new ProfileRegistry($profiles, 'default');
    }

    private function subscriber(ProfileRegistry $profiles): MultiAccountSubscriber
    {
        $urls = self::getContainer()->get(AuthKitUrlGenerator::class);
        self::assertInstanceOf(AuthKitUrlGenerator::class, $urls);

        return new MultiAccountSubscriber($this->vault(), $profiles, $urls);
    }

    private function vault(): AccountVault
    {
        $vault = self::getContainer()->get(AccountVault::class);
        self::assertInstanceOf(AccountVault::class, $vault);

        return $vault;
    }

    private function owner(object $user): SessionUser
    {
        $sessions = self::getContainer()->get(UserSessionManager::class);
        self::assertInstanceOf(UserSessionManager::class, $sessions);
        $owner = $sessions->owner($user);
        self::assertInstanceOf(SessionUser::class, $owner);

        return $owner;
    }

    /**
     * A vault row hashed with the empty key; returns its token.
     */
    private function row(string $identifier): string
    {
        $doctrine = self::getContainer()->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $doctrine);
        $store = new AccountVaultStore($doctrine);
        $token = VaultCrypto::newToken();
        $now   = $this->clock()->now();
        $store->insert(bin2hex(random_bytes(16)), 'default', $identifier, (new VaultCrypto(''))->hash($token), null, $now, $now->modify('+1 day'));

        return $token;
    }

    private function vaultRows(?string $identifier = null): int
    {
        $connection = $this->em()->getConnection();

        return (int) $connection->fetchOne('SELECT COUNT(*) FROM ' . AccountVaultEntry::TABLE . ($identifier === null ? '' : ' WHERE user_identifier = ' . $connection->quote($identifier)));
    }
}
