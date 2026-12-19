<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Webauthn;

use Nowo\AuthKitBundle\Tests\Support\Webauthn\SoftwareAuthenticator;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;

use function parse_str;
use function parse_url;
use function str_repeat;

use const PHP_URL_PATH;
use const PHP_URL_QUERY;

/**
 * `webauthn.rename_dialog.inline_forms: false` (2.14.0): the account page builds no rename form; each Rename is a link
 * to the rename route opened in one UiKit remote form dialog, and with `direct_get: true` the rename URL opened from the
 * address bar lands on the account page with that dialog open.
 */
final class WebauthnRenameOnDemandKernelTest extends WebauthnKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return WebauthnRenameDialogTestKernel::class;
    }

    #[Test]
    public function theAccountPageRendersNoRenameForm(): void
    {
        $this->signedIn('member@example.com', 'member-password-123');
        $page = $this->client->request('GET', '/account/webauthn');
        self::assertCount(0, $page->filter('[data-testid="auth-kit-webauthn-rename-shell"]'), 'No passkey, no dialog.');

        $this->registerPasskey(new SoftwareAuthenticator(), 'Laptop');
        $page = $this->registerPasskey(new SoftwareAuthenticator(), 'Phone');
        self::assertCount(0, $page->filter('form[data-testid="auth-kit-webauthn-rename"]'));
        self::assertCount(0, $page->filter('input[name$="[label]"][name^="webauthn_rename_"]'));
        $links = $page->filter('a[data-testid="auth-kit-webauthn-rename-open"]');
        self::assertCount(2, $links);
        foreach ($page->filter('[data-testid="auth-kit-webauthn-passkey"]')->each(static fn (Crawler $row): string => (string) $row->attr('data-passkey')) as $i => $id) {
            $link = $links->eq($i);
            self::assertSame('/account/webauthn/' . $id . '/rename', $link->attr('href'));
            self::assertSame('/account/webauthn/' . $id . '/rename', $link->attr('data-nowo-ui-dialog-src'));
            self::assertSame('passkey-rename', $link->attr('data-nowo-ui-dialog-open'));
        }
        // One shell for every row; the delete forms stay.
        $shell = $page->filter('dialog#passkey-rename');
        self::assertCount(1, $shell);
        self::assertNotNull($shell->attr('data-nowo-ui-remote-form'));
        self::assertCount(2, $page->filter('form[data-testid="auth-kit-webauthn-delete"]'));
    }

    #[Test]
    public function theConfiguredActionsOrderWins(): void
    {
        $this->signedIn('member@example.com', 'member-password-123');
        $page     = $this->registerPasskey(new SoftwareAuthenticator());
        $id       = (string) $page->filter('[data-testid="auth-kit-webauthn-passkey"]')->attr('data-passkey');
        $fragment = $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], ['HTTP_X_NOWO_DIALOG' => '1']);
        self::assertSame('primary_first', $fragment->filter('[data-nowo-ui-form-actions]')->attr('data-nowo-ui-form-actions'));
    }

    #[Test]
    public function theRenameUrlOpenedDirectlyLandsOnTheAccountPageWithTheDialog(): void
    {
        $this->signedIn('member@example.com', 'member-password-123');
        $page = $this->registerPasskey(new SoftwareAuthenticator());
        $id   = (string) $page->filter('[data-testid="auth-kit-webauthn-passkey"]')->attr('data-passkey');

        $navigate = ['HTTP_SEC_FETCH_MODE' => 'navigate', 'HTTP_SEC_FETCH_DEST' => 'document', 'HTTP_SEC_FETCH_SITE' => 'none'];
        $this->client->request('GET', '/account/webauthn/' . $id . '/rename', [], [], $navigate);
        self::assertResponseStatusCodeSame(302);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertSame('/account/webauthn', parse_url($location, PHP_URL_PATH));
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        self::assertSame('nowo_auth_kit_webauthn_rename', $query['_dialog']['route'] ?? null);

        $page = $this->client->request('GET', $location);
        self::assertResponseIsSuccessful();
        self::assertSame('/account/webauthn/' . $id . '/rename', $page->filter('dialog#passkey-rename')->attr('data-nowo-ui-remote-form-reopen-url'));

        // Another account's id (or none) keeps its 404: a refused answer is never redirected.
        $this->client->request('GET', '/account/webauthn/' . str_repeat('0', 32) . '/rename', [], [], $navigate);
        self::assertResponseStatusCodeSame(404);
    }
}
