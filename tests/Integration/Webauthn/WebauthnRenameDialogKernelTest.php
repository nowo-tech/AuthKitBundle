<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Nowo\AuthKitBundle\Entity\WebauthnCredential;
use Nowo\AuthKitBundle\Tests\Support\Webauthn\SoftwareAuthenticator;
use Nowo\AuthKitBundle\Webauthn\Controller\WebauthnAccountController;
use Nowo\AuthKitBundle\Webauthn\Event\WebauthnCredentialRenamedEvent;
use Nowo\AuthKitBundle\Webauthn\WebauthnManager;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function array_map;
use function sort;
use function str_repeat;
use function strrev;
use function trim;

/**
 * Rename as a dialog loaded on demand (2.14.0, AK-PASSKEY-RENAME): the GET of `nowo_auth_kit_webauthn_rename` serves the
 * form alone for a remote dialog request and on a small page otherwise, behind the checks of the POST (signed in, a
 * recent sign-in, the passkey is the user's, else 404); a dialog POST answers 204 + `X-Nowo-Redirect` or 422. The
 * default kernel keeps the inline forms of the account page (`rename_dialog.inline_forms: true`).
 */
final class WebauthnRenameDialogKernelTest extends WebauthnKernelTestCase
{
    private const DIALOG = ['HTTP_X_NOWO_DIALOG' => '1'];

    #[Test]
    public function theDialogFragmentIsTheFormAlone(): void
    {
        $id       = $this->memberPasskey();
        $fragment = $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], self::DIALOG);
        self::assertResponseIsSuccessful();
        $this->assertNoStore();
        self::assertStringContainsString('X-Nowo-Dialog', (string) $this->client->getResponse()->headers->get('Vary'));
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('<html', $html, 'A fragment, not a page.');
        self::assertCount(0, $fragment->filter('[data-testid="auth-kit-webauthn-rename-page"]'));
        self::assertSame($id, $fragment->filter('[data-testid="auth-kit-webauthn-rename-dialog"]')->attr('data-passkey'));
        self::assertStringContainsString('"Laptop"', $fragment->filter('.nowo-auth-kit-webauthn-rename__intro')->text());
        $form = $fragment->filter('form[data-testid="auth-kit-webauthn-rename-form"]');
        self::assertSame('auth-kit-webauthn-rename-' . $id, $form->attr('id'));
        self::assertSame('/account/webauthn/' . $id . '/rename', $form->attr('action'));
        self::assertSame('Laptop', $form->filter('input[name="webauthn_rename_' . $id . '[label]"]')->attr('value'));
        self::assertCount(1, $form->filter('input[name="webauthn_rename_' . $id . '[_token]"]'));
        // §16.3: the actions row moves into the dialog footer; Cancel (closes the dialog) first, then the one primary.
        $actions = $form->filter('[data-nowo-ui-dialog-actions] [data-nowo-ui-form-actions]');
        self::assertSame('cancel_first', $actions->attr('data-nowo-ui-form-actions'));
        $buttons = $actions->filter('button');
        self::assertSame(['button', 'submit'], $buttons->each(static fn (Crawler $b): string => (string) $b->attr('type')));
        self::assertSame(['Cancel', 'Save'], $buttons->each(static fn (Crawler $b): string => $b->text()));
        self::assertNotNull($buttons->first()->attr('data-nowo-ui-dialog-close'));
    }

    #[Test]
    public function withoutTheDialogHeaderItIsASmallPage(): void
    {
        $id   = $this->memberPasskey();
        $page = $this->client->request('GET', '/account/webauthn/' . $id . '/rename');
        self::assertResponseIsSuccessful();
        $this->assertNoStore();
        self::assertStringContainsString('X-Nowo-Dialog', (string) $this->client->getResponse()->headers->get('Vary'));
        self::assertCount(1, $page->filter('[data-testid="auth-kit-webauthn-rename-page"] [data-testid="auth-kit-webauthn-rename-form"]'));
        self::assertSame('Rename passkey', $page->filter('h1')->text());
        // The page row follows theme.form_actions_order (UiKit default primary_first); Cancel is a link to the account page.
        self::assertSame('primary_first', $page->filter('[data-nowo-ui-form-actions]')->attr('data-nowo-ui-form-actions'));
        self::assertSame('/account/webauthn', $page->filter('a[data-testid="auth-kit-webauthn-rename-cancel"]')->attr('href'));

        $this->client->submit($page->filter('form[data-testid="auth-kit-webauthn-rename-form"]')->form(['webauthn_rename_' . $id . '[label]' => 'Phone']));
        self::assertResponseRedirects('/account/webauthn', 303);
        $this->assertNoStore(); // 2.14.1, audit ZNH-I1
        self::assertStringContainsString('The passkey was renamed.', $this->client->followRedirect()->html());
        self::assertSame('Phone', $this->label());
    }

    #[Test]
    public function aDialogPostAnswers204WithTheRedirectHeader(): void
    {
        $id = $this->memberPasskey();
        $this->postInDialog($id, ['label' => 'Phone']);
        self::assertResponseStatusCodeSame(204);
        self::assertResponseHeaderSame('X-Nowo-Redirect', '/account/webauthn');
        $this->assertNoStore();
        self::assertSame('Phone', $this->label());
        self::assertCount(1, $this->eventsOf(WebauthnCredentialRenamedEvent::class));
        // The flash waits for the account page the dialog goes to.
        self::assertStringContainsString('The passkey was renamed.', $this->client->request('GET', '/account/webauthn')->html());
    }

    #[Test]
    public function anInvalidNameAnswers422WithTheErrorsInPlace(): void
    {
        $id = $this->memberPasskey();
        foreach (['', '   ', str_repeat('x', WebauthnManager::LABEL_MAX_LENGTH + 1)] as $label) {
            $fragment = $this->postInDialog($id, ['label' => $label]);
            self::assertResponseStatusCodeSame(422);
            $this->assertNoStore();
            self::assertStringNotContainsString('<html', (string) $this->client->getResponse()->getContent());
            self::assertCount(1, $fragment->filter('form[data-testid="auth-kit-webauthn-rename-form"]'));
            self::assertNotSame('', trim($fragment->filter('form[data-testid="auth-kit-webauthn-rename-form"]')->text()));
            self::assertGreaterThan(0, $fragment->filter('[aria-invalid="true"], .invalid-feedback, .form-error-message, ul li')->count(), 'The field error is shown.');
        }
        // Without the header: the page with the error, 422 too.
        $page = $this->client->request('GET', '/account/webauthn/' . $id . '/rename');
        $this->client->submit($page->filter('form[data-testid="auth-kit-webauthn-rename-form"]')->form(['webauthn_rename_' . $id . '[label]' => '']));
        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $this->client->getCrawler()->filter('[data-testid="auth-kit-webauthn-rename-page"]'));
        self::assertSame('Laptop', $this->label());
        self::assertSame([], $this->eventsOf(WebauthnCredentialRenamedEvent::class));
    }

    #[Test]
    public function theTokenIsStillChecked(): void
    {
        $id = $this->memberPasskey();
        foreach ([['label' => 'Phone', '_token' => 'forged'], ['label' => 'Phone']] as $fields) {
            foreach ([self::DIALOG, []] as $server) {
                $this->client->request('POST', '/account/webauthn/' . $id . '/rename', ['webauthn_rename_' . $id => $fields], [], $server);
                self::assertResponseStatusCodeSame(403);
                $this->assertNoStore();
            }
        }
        // A body without the form (another form's name): refused the same way.
        $this->client->request('POST', '/account/webauthn/' . $id . '/rename', ['label' => 'Phone'], [], self::DIALOG);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('Laptop', $this->label());
    }

    #[Test]
    public function anotherAccountsPasskeyIs404AndItsNameNeverShows(): void
    {
        $this->signedIn('admin@example.com', 'admin-password-123');
        // Built at run time: the debug error page quotes the test source around the failing line.
        $secret = strrev('yek terces nimdA');
        $page   = $this->registerPasskey(new SoftwareAuthenticator(), $secret);
        $id     = (string) $page->filter('[data-testid="auth-kit-webauthn-passkey"]')->attr('data-passkey');
        $this->client->getCookieJar()->clear();

        $this->memberPasskey();
        foreach ([self::DIALOG, []] as $server) {
            $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], $server);
            self::assertResponseStatusCodeSame(404);
            $this->assertNoStore();
            self::assertStringNotContainsString($secret, (string) $this->client->getResponse()->getContent());
            $this->client->request('POST', '/account/webauthn/' . $id . '/rename', ['webauthn_rename_' . $id => ['label' => 'Mine']], [], $server);
            self::assertResponseStatusCodeSame(404);
        }
        // An id nobody has: the same answer.
        $this->client->request('GET', '/account/webauthn/' . str_repeat('0', 32) . '/rename', [], [], self::DIALOG);
        self::assertResponseStatusCodeSame(404);
        $labels = array_map(static fn (WebauthnCredential $c): string => $c->getLabel(), $this->em()->getRepository(WebauthnCredential::class)->findAll());
        sort($labels);
        self::assertSame([$secret, 'Laptop'], $labels);
    }

    #[Test]
    public function tokenOfOnePasskeyIsRefusedForAnother(): void
    {
        // 2.14.1 (audit ZNH-I4): the token is bound to the passkey id, the form name too.
        $this->memberPasskey();
        $page = $this->registerPasskey(new SoftwareAuthenticator(), 'Phone');
        $ids  = $page->filter('[data-testid="auth-kit-webauthn-passkey"]')->each(static fn (Crawler $p): string => (string) $p->attr('data-passkey'));
        self::assertCount(2, $ids);
        [$a, $b]  = $ids;
        $fragment = $this->client->request('GET', '/account/webauthn/' . $a . '/rename', [], [], self::DIALOG);
        $values   = $fragment->filter('form[data-testid="auth-kit-webauthn-rename-form"]')->form()->getPhpValues();
        /** @var array{_token: string} $own */
        $own = $values['webauthn_rename_' . $a];

        // A's token under B's form name, and A's whole form posted to B's URL.
        foreach ([['webauthn_rename_' . $b => ['label' => 'Stolen', '_token' => $own['_token']]], ['webauthn_rename_' . $a => ['label' => 'Stolen'] + $own]] as $body) {
            foreach ([self::DIALOG, []] as $server) {
                $this->client->request('POST', '/account/webauthn/' . $b . '/rename', $body, [], $server);
                self::assertResponseStatusCodeSame(403);
            }
        }
        $labels = array_map(static fn (WebauthnCredential $c): string => $c->getLabel(), $this->em()->getRepository(WebauthnCredential::class)->findAll());
        sort($labels);
        self::assertSame(['Laptop', 'Phone'], $labels);
    }

    #[Test]
    public function aRememberMeSessionIsSentToTheLoginPage(): void
    {
        // 2.14.1 (audit ZNH-I2): refused before the passkey lookup, like every other passkey endpoint.
        $this->signIn('member@example.com', 'member-password-123', true);
        $this->client->followRedirect();
        $page     = $this->registerPasskey(new SoftwareAuthenticator());
        $id       = (string) $page->filter('[data-testid="auth-kit-webauthn-passkey"]')->attr('data-passkey');
        $remember = $this->client->getCookieJar()->get('REMEMBERME');
        self::assertNotNull($remember);
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($remember);

        foreach ([self::DIALOG, []] as $server) {
            $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], $server);
            self::assertResponseRedirects();
            self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
            $this->client->request('POST', '/account/webauthn/' . $id . '/rename', ['webauthn_rename_' . $id => ['label' => 'Phone']], [], $server);
            self::assertResponseRedirects();
            self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
        }
        self::assertSame('Laptop', $this->label());
    }

    #[Test]
    public function aGuestIsSentToTheLoginPage(): void
    {
        foreach ([self::DIALOG, []] as $server) {
            $this->client->request('GET', '/account/webauthn/' . str_repeat('a', 32) . '/rename', [], [], $server);
            self::assertResponseRedirects('/login');
            $this->client->request('POST', '/account/webauthn/' . str_repeat('a', 32) . '/rename', [], [], $server);
            self::assertResponseRedirects('/login');
        }
    }

    #[Test]
    public function withoutARecentSignInTheDialogGoesBackToTheAccountPage(): void
    {
        $id = $this->memberPasskey();
        $this->clock()->modify('+16 minutes');
        $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], self::DIALOG);
        self::assertResponseStatusCodeSame(204);
        self::assertResponseHeaderSame('X-Nowo-Redirect', '/account/webauthn');
        $this->client->request('GET', '/account/webauthn/' . $id . '/rename');
        self::assertResponseRedirects('/account/webauthn', 303);
        $this->assertNoStore();
        $this->client->request('POST', '/account/webauthn/' . $id . '/rename', ['webauthn_rename_' . $id => ['label' => 'Phone']], [], self::DIALOG);
        self::assertResponseStatusCodeSame(204);
        self::assertSame('Laptop', $this->label());
    }

    #[Test]
    public function notWhileImpersonating(): void
    {
        $this->signedIn('support@example.com', 'support-password-123');
        $this->client->request('GET', '/mfa-home?_switch_user=member@example.com');
        $this->client->request('GET', '/account/webauthn/' . str_repeat('a', 32) . '/rename', [], [], self::DIALOG);
        self::assertResponseStatusCodeSame(403);
        $this->assertNoStore(); // 2.14.1, audit ZNK-I1
    }

    #[Test]
    public function anAccountTypeWithoutPasskeysIs404AndNotStored(): void
    {
        // 2.14.1 (audit ZNK-I1): the shared "passkeys not enabled" refusal is never stored either.
        $this->tokenStorage()->setToken(new UsernamePasswordToken(new InMemoryUser('other@example.com', null), 'main', ['ROLE_USER']));
        $controller = self::getContainer()->get(WebauthnAccountController::class);
        self::assertInstanceOf(WebauthnAccountController::class, $controller);
        try {
            $controller->rename(Request::create('/account/webauthn/' . str_repeat('a', 32) . '/rename'), str_repeat('a', 32));
            self::fail('A user of no passkey profile is refused.');
        } catch (NotFoundHttpException $refused) {
            self::assertSame(['Cache-Control' => 'no-store, private'], $refused->getHeaders());
        }
    }

    #[Test]
    public function theAccountPageKeepsItsInlineFormsByDefault(): void
    {
        $id   = $this->memberPasskey();
        $page = $this->client->request('GET', '/account/webauthn');
        self::assertCount(1, $page->filter('form[data-testid="auth-kit-webauthn-rename"]'));
        self::assertCount(0, $page->filter('[data-testid="auth-kit-webauthn-rename-open"]'));
        self::assertCount(0, $page->filter('[data-testid="auth-kit-webauthn-rename-shell"]'));
        self::assertSame('/account/webauthn/' . $id . '/rename', $page->filter('form[data-testid="auth-kit-webauthn-rename"]')->attr('action'));
    }

    /** Signs the member in with one passkey ("Laptop"); returns its public id. */
    private function memberPasskey(): string
    {
        $this->signedIn('member@example.com', 'member-password-123');
        $page = $this->registerPasskey(new SoftwareAuthenticator());

        return (string) $page->filter('[data-testid="auth-kit-webauthn-passkey"]')->attr('data-passkey');
    }

    /**
     * Posts the rename form loaded in the dialog, with its token and the given fields.
     *
     * @param array<string, string> $fields
     */
    private function postInDialog(string $id, array $fields): Crawler
    {
        $fragment = $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], self::DIALOG);
        $form     = $fragment->filter('form[data-testid="auth-kit-webauthn-rename-form"]')->form();
        $values   = $form->getPhpValues();
        /** @var array<string, string> $current */
        $current                          = $values['webauthn_rename_' . $id];
        $values['webauthn_rename_' . $id] = $fields + $current;

        return $this->client->request('POST', $form->getUri(), $values, [], self::DIALOG);
    }

    private function tokenStorage(): TokenStorageInterface
    {
        $tokens = self::getContainer()->get('security.token_storage');
        self::assertInstanceOf(TokenStorageInterface::class, $tokens);

        return $tokens;
    }

    private function label(): string
    {
        return $this->passkeys()->passkeys($this->user('member@example.com'))[0]->label;
    }

    private function assertNoStore(): void
    {
        $cache = (string) $this->client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('no-store', $cache);
        self::assertStringContainsString('private', $cache);
    }
}
