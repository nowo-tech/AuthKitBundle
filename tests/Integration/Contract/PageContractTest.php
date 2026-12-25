<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Contract;

use Nowo\AuthKitBundle\Mailer\AlwaysOutboundMailReadyChecker;
use Nowo\AuthKitBundle\Tests\Support\AuthPageFixtures;
use Nowo\AuthKitBundle\Twig\AuthKitUiExtension;
use Nowo\UiKitBundle\Test\PageContractTestCase;
use Nowo\UiKitBundle\Test\PageFixture;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;
use Twig\TwigFunction;

use function dirname;
use function strtolower;
use function trim;

/**
 * REQ-UI-003 page contract: every auth page extends the UiKit auth scaffold (guest layout), fills the canonical
 * blocks of the stub host layout, emits no CDN / inline handler / confirm(), paints framework classes only through
 * theme slots, reflects the stub theme and prints no raw translation keys.
 */
final class PageContractTest extends PageContractTestCase
{
    private const VIEWS = '@NowoAuthKitBundle/security/';

    private const ADMIN_VIEWS = '@NowoAuthKitBundle/invitations/';

    public static function pageFixtures(): iterable
    {
        yield 'login' => new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::login());
        yield 'login (bad credentials, providers)' => new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::login(true, true));
        // 2.13.0: login.alternatives and login.last_method.
        yield 'login (alternatives collapsed)' => new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods());
        yield 'login (alternatives collapsed, open, last social)' => new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'social:github', true));
        yield 'login (alternatives inline, last passkey)' => new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('inline', 'passkey'));
        yield 'login (alternatives collapsed, last magic link)' => new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'magic_link'));
        yield 'register' => new PageFixture(self::VIEWS . 'register.html.twig', AuthPageFixtures::register());
        yield 'register (slide gate)' => new PageFixture(self::VIEWS . 'register.html.twig', AuthPageFixtures::register('gate'));
        yield 'reset request' => new PageFixture(self::VIEWS . 'reset_request.html.twig', AuthPageFixtures::resetRequest());
        yield 'reset request (code delivery)' => new PageFixture(self::VIEWS . 'reset_request.html.twig', AuthPageFixtures::resetRequest('both'));
        yield 'reset password' => new PageFixture(self::VIEWS . 'reset_password.html.twig', AuthPageFixtures::resetPassword());
        yield 'reset password (mismatch)' => new PageFixture(self::VIEWS . 'reset_password.html.twig', AuthPageFixtures::resetPassword(true));
        yield 'reset password code' => new PageFixture(self::VIEWS . 'reset_password_code.html.twig', AuthPageFixtures::resetPasswordCode());
        yield 'reset password code (invalid code)' => new PageFixture(self::VIEWS . 'reset_password_code.html.twig', AuthPageFixtures::resetPasswordCode(true));
        yield 'magic login request' => new PageFixture(self::VIEWS . 'magic_login_request.html.twig', AuthPageFixtures::magicLoginRequest());
        yield 'magic login confirm' => new PageFixture(self::VIEWS . 'magic_login_confirm.html.twig', AuthPageFixtures::magicLoginConfirm());
        yield 'qr login show' => new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow());
        yield 'qr login show (stimulus, no image)' => new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow('qr-login', false));
        yield 'qr login show (stimulus, image)' => new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow('qr-login'));
        yield 'qr login approve' => new PageFixture(self::VIEWS . 'qr_login_approve.html.twig', AuthPageFixtures::qrLoginApprove());
        // Invitations (1.32): accept page and notices on the auth scaffold, administration on the list / form / show
        // scaffolds (invitations.admin.* settings of the profile).
        yield 'invitation accept' => new PageFixture(self::VIEWS . 'invitation_accept.html.twig', AuthPageFixtures::invitationAccept());
        foreach (['invalid', 'expired', 'rate_limited', 'signed_in', 'not_accepted'] as $kind) {
            yield 'invitation notice (' . $kind . ')' => new PageFixture(self::VIEWS . 'invitation_invalid.html.twig', AuthPageFixtures::invitationNotice($kind));
        }
        yield 'invitations index' => new PageFixture(self::ADMIN_VIEWS . 'index.html.twig', AuthPageFixtures::invitationsIndex());
        yield 'invitations index (empty)' => new PageFixture(self::ADMIN_VIEWS . 'index.html.twig', AuthPageFixtures::invitationsIndex(true));
        yield 'invitations new' => new PageFixture(self::ADMIN_VIEWS . 'new.html.twig', AuthPageFixtures::invitationsNew());
        yield 'invitation link' => new PageFixture(self::ADMIN_VIEWS . 'link.html.twig', AuthPageFixtures::invitationLink());
    }

    /**
     * Stimulus resolves targets only inside the controller element: the continue/retry actions (outside the
     * challenge root, in the form actions) must be descendants of the element carrying data-controller.
     */
    public function testQrStimulusControllerWrapsEveryTarget(): void
    {
        foreach ([true, false] as $withImage) {
            $crawler    = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow('qr-login', $withImage)))->html);
            $controller = $crawler->filter('[data-controller="qr-login"]');

            self::assertCount(1, $controller);
            self::assertSame('auth-kit-qr_login_show', $controller->attr('data-testid'));
            self::assertSame('/login/qr/0b1c2d3e-4f50-4a61-8b72-93a4b5c6d7e8/status', $controller->attr('data-qr-login-status-url-value'));
            self::assertSame('/login/qr/0b1c2d3e-4f50-4a61-8b72-93a4b5c6d7e8/complete', $controller->attr('data-qr-login-complete-url-value'));
            self::assertSame('/login/qr/start', $controller->attr('data-qr-login-start-url-value'));
            self::assertSame('1500', $controller->attr('data-qr-login-poll-interval-value'));
            self::assertSame('1760000090', $controller->attr('data-qr-login-expires-at-value'));

            $all    = $crawler->filter('[data-qr-login-target]')->each(static fn (Crawler $node): string => (string) $node->attr('data-qr-login-target'));
            $inside = $controller->filter('[data-qr-login-target]')->each(static fn (Crawler $node): string => (string) $node->attr('data-qr-login-target'));
            self::assertSame($all, $inside);
            foreach (['image', 'code', 'status', 'countdown', 'continue', 'retry'] as $target) {
                self::assertContains($target, $inside);
            }
            self::assertCount(0, $crawler->filter('[data-nowo-auth-kit-qr][data-controller]'));
        }

        $plain = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow()))->html);
        self::assertCount(0, $plain->filter('[data-controller]'));
        self::assertCount(0, $plain->filter('[data-qr-login-target]'));
    }

    /**
     * The approve link is offered with and without a QR image (same-device flow, screen readers).
     */
    public function testQrApproveLinkIsAlwaysRendered(): void
    {
        $payload = 'https://app.example.com/login/qr/0b1c2d3e-4f50-4a61-8b72-93a4b5c6d7e8/approve?t=token';

        $withImage = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow()))->html);
        self::assertSame('img', $withImage->filter('[data-nowo-auth-kit-qr-region="image"]')->nodeName());
        self::assertSame($payload, $withImage->filter('[data-nowo-auth-kit-qr-region="link"] a')->attr('href'));
        self::assertSame('Open approve link on your phone', trim($withImage->filter('[data-nowo-auth-kit-qr-region="link"] a')->text()));

        $withoutImage = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'qr_login_show.html.twig', AuthPageFixtures::qrLoginShow(null, false)))->html);
        self::assertSame($payload, $withoutImage->filter('[data-nowo-auth-kit-qr-region="image"] a')->attr('href'));
        self::assertCount(0, $withoutImage->filter('[data-nowo-auth-kit-qr-region="link"]'));
        self::assertCount(1, $withoutImage->filter('a[href="' . $payload . '"]'));
    }

    /**
     * 1.48: the built-in providers render the brand mark the bundle ships, as a decorative image whose accessible
     * name stays the button text; a provider without a mark renders the plain button. A host gets a brand-compliant
     * Google button without overriding the template.
     */
    public function testProviderButtonsCarryTheBrandMark(): void
    {
        $crawler = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::login(false, true)))->html);

        $google = $crawler->filter('[data-nowo-auth-kit-provider="google"]');
        self::assertCount(1, $google);
        self::assertSame('Continue with Google', trim($google->text()), 'The mark is decorative: the label stays the accessible name.');

        $mark = $google->filter('img');
        self::assertCount(1, $mark);
        self::assertSame('/assets/img/social/google.svg', $mark->attr('src'));
        self::assertSame('', $mark->attr('alt'));
        self::assertSame('true', $mark->attr('aria-hidden'));
        self::assertSame('18', $mark->attr('width'));
        self::assertSame('18', $mark->attr('height'));
        self::assertStringContainsString('nowo-auth-kit-providers__mark--on-white', (string) $mark->attr('class'));
        // 2.4.0: Google's backdrop follows the theme (on_white: auto, dark theme drops it in CSS).
        self::assertStringContainsString('nowo-auth-kit-providers__mark--on-white-auto', (string) $mark->attr('class'));

        $custom = $crawler->filter('[data-nowo-auth-kit-provider="my_idp"]');
        self::assertCount(1, $custom);
        self::assertCount(0, $custom->filter('img'));
        self::assertSame('Continue with My IdP', trim($custom->text()));

        $sso = $crawler->filter('[data-nowo-auth-kit-region="sso"] [data-nowo-auth-kit-provider="okta"]');
        self::assertCount(1, $sso);
        self::assertCount(0, $sso->filter('img'));
    }

    /**
     * 2.13.0: every built-in mark (gitlab, linkedin, slack added); GitHub and LinkedIn ship a dark-theme variant, so
     * both images render and CSS shows one; none of the built-in marks carries a backdrop in the dark theme.
     */
    public function testBuiltInMarksRenderInBothThemes(): void
    {
        $crawler = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('inline')))->html);

        foreach (['google' => 'google.svg', 'microsoft' => 'microsoft.svg', 'gitlab' => 'gitlab.svg', 'slack' => 'slack.png'] as $provider => $file) {
            $marks = $crawler->filter('[data-nowo-auth-kit-provider="' . $provider . '"] img');
            self::assertCount(1, $marks, $provider);
            self::assertSame('/assets/img/social/' . $file, $marks->attr('src'));
            self::assertStringNotContainsString('--light', (string) $marks->attr('class'));
        }
        foreach (['github' => ['github.svg', 'github-white.svg'], 'linkedin' => ['linkedin.png', 'linkedin-white.png']] as $provider => [$light, $dark]) {
            $marks = $crawler->filter('[data-nowo-auth-kit-provider="' . $provider . '"] img');
            self::assertCount(2, $marks, $provider);
            self::assertSame('/assets/img/social/' . $light, $marks->eq(0)->attr('src'));
            self::assertStringContainsString('nowo-auth-kit-providers__mark--light', (string) $marks->eq(0)->attr('class'));
            self::assertSame('/assets/img/social/' . $dark, $marks->eq(1)->attr('src'));
            self::assertStringContainsString('nowo-auth-kit-providers__mark--dark', (string) $marks->eq(1)->attr('class'));
            self::assertStringNotContainsString('--on-white', (string) $marks->eq(0)->attr('class'), 'GitHub / LinkedIn: no tile in either theme.');
            foreach ([0, 1] as $i) {
                self::assertSame('', $marks->eq($i)->attr('alt'));
                self::assertSame('true', $marks->eq($i)->attr('aria-hidden'));
            }
        }
        // Google and Microsoft keep the backdrop only in the light theme (on_white: auto).
        foreach (['google', 'microsoft'] as $provider) {
            self::assertStringContainsString('--on-white-auto', (string) $crawler->filter('[data-nowo-auth-kit-provider="' . $provider . '"] img')->attr('class'));
        }
    }

    /**
     * 2.15.2 (layout patch): every sign-in button has one anatomy (leading icon slot + one-line label), the passkey
     * and an SSO provider without a mark get a generic decorative icon, and "Forgot your password?" renders right
     * after the password field, before "Remember me".
     */
    public function testSignInButtonsShareOneAnatomyAndForgotPasswordFollowsThePassword(): void
    {
        $crawler = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('inline')))->html);

        foreach (['google', 'github', 'gitlab', 'linkedin', 'slack', 'microsoft', 'my_idp', 'okta'] as $provider) {
            $button = $crawler->filter('a[data-nowo-auth-kit-provider="' . $provider . '"]');
            self::assertCount(1, $button, $provider);
            self::assertStringContainsString('nowo-auth-kit-providers__button', (string) $button->attr('class'));
            self::assertCount(1, $button->filter('.nowo-auth-kit-providers__label'), $provider);
        }
        $passkey = $crawler->filter('[data-nowo-auth-kit-webauthn-start]');
        self::assertStringContainsString('nowo-auth-kit-providers__button', (string) $passkey->attr('class'));
        self::assertSame('Use a passkey', trim($passkey->text()));
        self::assertCount(1, $passkey->filter('svg.nowo-auth-kit-providers__icon[aria-hidden="true"]'));
        self::assertCount(1, $crawler->filter('[data-nowo-auth-kit-provider="okta"] svg.nowo-auth-kit-providers__icon[aria-hidden="true"]'));
        self::assertCount(0, $crawler->filter('[data-nowo-auth-kit-provider="my_idp"] svg, [data-nowo-auth-kit-provider="my_idp"] img'));

        $order = $crawler->filter('[data-nowo-ui-region="form"] input[name$="[_password]"], [data-nowo-ui-region="form"] [data-testid="auth-kit-forgot-password"] a, [data-nowo-ui-region="form"] input[type="checkbox"]')
            ->each(static fn (Crawler $n): string => $n->nodeName() === 'a' ? 'forgot' : (string) $n->attr('type'));
        self::assertSame(['password', 'forgot', 'checkbox'], $order);
        self::assertSame('Forgot your password?', trim($crawler->filter('[data-testid="auth-kit-forgot-password"] a')->text()));

        $magic = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'magic_link')))->html);
        self::assertCount(1, $magic->filter('[data-testid="auth-kit-last-method"] a svg.nowo-auth-kit-providers__icon'));
        self::assertStringContainsString('nowo-auth-kit-section-label', (string) $magic->filter('#nowo-auth-kit-last-method-hint')->attr('class'));
    }

    /**
     * 2.13.0 (login.alternatives: inline, the default): every method on the page as before, no disclosure.
     */
    public function testInlineAlternativesRenderAsBefore(): void
    {
        $crawler = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('inline')))->html);

        self::assertCount(0, $crawler->filter('details'));
        self::assertCount(1, $crawler->filter('[data-testid="auth-kit-webauthn-login"]'));
        self::assertCount(1, $crawler->filter('footer [data-nowo-auth-kit-region="social"]'));
        self::assertCount(1, $crawler->filter('footer [data-nowo-auth-kit-region="sso"]'));
        // 2.15.2: "Forgot your password?" sits under the password field, not in the footer.
        self::assertSame(['/magic-login', '/login/qr/start', '/register'], $crawler->filter('footer > ul > li > a')->each(static fn (Crawler $a): string => (string) $a->attr('href')));
        self::assertCount(0, $crawler->filter('[data-testid="auth-kit-last-method"]'));
    }

    /**
     * 2.13.0 (login.alternatives: collapsed): the form and "Forgot password" stay visible; passkey, social / SSO
     * buttons, magic link and QR go inside one native <details>, closed unless an alternative just failed.
     */
    public function testCollapsedAlternativesGoInsideOneDisclosure(): void
    {
        $crawler = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods()))->html);

        $details = $crawler->filter('details[data-testid="auth-kit-login-alternatives"]');
        self::assertCount(1, $details);
        self::assertNull($details->attr('open'));
        self::assertSame('More ways to sign in', trim($details->filter('summary')->text()));
        self::assertCount(1, $details->filter('[data-testid="auth-kit-webauthn-login"]'));
        self::assertCount(1, $details->filter('[data-nowo-auth-kit-region="social"]'));
        self::assertCount(1, $details->filter('[data-nowo-auth-kit-region="sso"]'));
        self::assertSame(['/magic-login', '/login/qr/start'], $details->filter('.nowo-auth-kit-alternatives__links a')->each(static fn (Crawler $a): string => (string) $a->attr('href')));
        // Outside the disclosure: the form fields and submit, forgot password (2.15.2: under the password field) and register.
        self::assertCount(0, $details->filter('input[name$="[_password]"], input[name="_password"]'));
        self::assertCount(1, $crawler->filter('[data-nowo-ui-region="form"] button[type="submit"]'));
        self::assertSame('/reset-password', $crawler->filter('[data-nowo-ui-region="form"] [data-testid="auth-kit-forgot-password"] a')->attr('href'));
        self::assertSame(['/register'], $crawler->filter('footer > ul > li > a')->each(static fn (Crawler $a): string => (string) $a->attr('href')));
        self::assertCount(0, $crawler->filter('footer [data-nowo-auth-kit-region="social"]'));

        $open = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', null, true)))->html);
        self::assertNotNull($open->filter('details[data-testid="auth-kit-login-alternatives"]')->attr('open'), 'An error of one of the alternatives opens the disclosure.');
    }

    /**
     * 2.13.0 (login.last_method): the method of the last sign-in is a secondary button above the disclosure, with the
     * "Last used" hint and "Use another method" (POST form with its CSRF token); it leaves its group.
     */
    public function testLastMethodIsOfferedFirst(): void
    {
        $crawler = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'social:github')))->html);

        $last = $crawler->filter('[data-testid="auth-kit-last-method"]');
        self::assertCount(1, $last);
        self::assertSame('social:github', $last->attr('data-nowo-auth-kit-last-method'));
        self::assertSame('Last used', trim($last->filter('#nowo-auth-kit-last-method-hint')->text()));
        $button = $last->filter('a[data-nowo-auth-kit-provider="github"]');
        self::assertSame('/login/social/github', $button->attr('href'));
        self::assertSame('nowo-auth-kit-last-method-hint', $button->attr('aria-describedby'));
        self::assertStringContainsString('nowo-auth-kit-last-method__button', (string) $button->attr('class'));
        self::assertSame('Continue with GitHub', trim($button->text()));
        // Audit ZMW-I4: a secondary button (the submit stays the main action); the mark follows the theme like the
        // other provider buttons (GitHub: the light and the dark image).
        $submit = $crawler->filter('form button[type="submit"]')->first();
        self::assertNotSame($submit->attr('class'), $button->attr('class'));
        self::assertStringNotContainsString((string) $submit->attr('class'), (string) $button->attr('class'));
        self::assertCount(2, $button->filter('img'));
        $forget = $last->filter('form');
        self::assertSame('post', strtolower((string) $forget->attr('method')));
        self::assertSame('/login/last-method/forget', $forget->attr('action'));
        self::assertCount(1, $forget->filter('input[type="hidden"][name$="[_token]"]'));
        // 2.15.2: a quiet text link under the remembered button, same POST form and CSRF token.
        self::assertSame('Not you? Use another method', trim($forget->filter('button[type="submit"]')->text()));
        self::assertCount(1, $last->filter('a[data-nowo-auth-kit-provider="github"] + form'));
        // The last method left its group, and comes before the disclosure.
        self::assertCount(0, $crawler->filter('details [data-nowo-auth-kit-provider="github"]'));
        self::assertCount(1, $crawler->filter('[data-testid="auth-kit-last-method"] ~ details'));

        $passkey = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'passkey')))->html);
        self::assertCount(1, $passkey->filter('[data-testid="auth-kit-webauthn-login"]'), 'The passkey ceremony renders once, in the last method block.');
        self::assertCount(1, $passkey->filter('[data-testid="auth-kit-last-method"] [data-testid="auth-kit-webauthn-login"]'));
        self::assertSame('nowo-auth-kit-last-method-hint', $passkey->filter('[data-nowo-auth-kit-webauthn-start]')->attr('aria-describedby'));

        $inline = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('inline', 'passkey')))->html);
        self::assertCount(1, $inline->filter('[data-testid="auth-kit-webauthn-login"]'));

        $magic = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'magic_link')))->html);
        self::assertSame('/magic-login', $magic->filter('[data-testid="auth-kit-last-method"] a')->attr('href'));
        self::assertCount(0, $magic->filter('details a[href="/magic-login"]'));

        $sso = new Crawler($this->renderPage(new PageFixture(self::VIEWS . 'login.html.twig', AuthPageFixtures::loginMethods('collapsed', 'sso:okta')))->html);
        self::assertSame('/login/social/okta', $sso->filter('[data-testid="auth-kit-last-method"] a')->attr('href'));
        self::assertCount(0, $sso->filter('[data-nowo-auth-kit-region="sso"]'));
    }

    /**
     * The passkey ceremony looks up `webauthn.<mode>.state.<state>` first (2.8.0: a host may override one mode) and
     * falls back to `webauthn.state.<state>`; the bundle ships only the fallbacks (docs/TEMPLATES.md).
     */
    protected static function ignoredMissingTranslations(): array
    {
        return ['/^NowoAuthKitBundle:webauthn\.login\.state\./'];
    }

    protected static function templatePaths(): array
    {
        return ['NowoAuthKitBundle' => dirname(__DIR__, 3) . '/src/Resources/views'];
    }

    protected static function translationDirs(): array
    {
        return [dirname(__DIR__, 3) . '/src/Resources/translations'];
    }

    protected static function templatesDocument(): string
    {
        return dirname(__DIR__, 3) . '/docs/TEMPLATES.md';
    }

    protected function configureTwig(Environment $twig): void
    {
        $twig->addExtension(new AuthKitUiExtension(['form_theme' => AuthPageFixtures::FORM_THEMES], [], new AlwaysOutboundMailReadyChecker()));
        // SlideToConfirm asset helpers (registered by that bundle in an application).
        $twig->addFunction(new TwigFunction('nowo_slide_to_confirm_asset_path', static fn (string $path): string => 'bundles/nowoslidetoconfirm/' . $path));
        $twig->addFunction(new TwigFunction('nowo_slide_to_confirm_asset_package', static fn (): ?string => null));
    }
}
