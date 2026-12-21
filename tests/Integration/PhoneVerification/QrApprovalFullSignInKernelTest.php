<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;
use PHPUnit\Framework\Attributes\DataProvider;

use function parse_url;
use function preg_quote;

use const PHP_URL_QUERY;

/**
 * 2.15.0: showing the approve page, asking for a code and approving need a full sign-in. A remembered session signs in
 * again and comes back; an impersonated one is refused; denying only needs a signed-in session.
 */
final class QrApprovalFullSignInKernelTest extends QrApprovalKernelTestCase
{
    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function requests(): iterable
    {
        yield 'the page' => ['GET', []];
        yield 'send me a code' => ['POST', ['qr_login_sms_send' => ['_csrf_token' => 'x']]];
        yield 'approve' => ['POST', ['qr_login_approve' => ['sms_code' => '123456', '_csrf_token' => 'x']]];
    }

    /**
     * @param array<string, mixed> $form
     */
    #[DataProvider('requests')]
    public function testARememberedSessionSignsInAgain(string $method, array $form): void
    {
        $this->rememberedMember();
        [$id, $url] = $this->computerAsks();

        $this->client->request($method, $url, $form);
        self::assertResponseRedirects('/login', 303, 'The approve token is not in the sign-in URL.');
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertSame([], $this->notifier()->sent);
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());

        // The sign-in page confirms the identity, and the sign-in returns to the approve page.
        $login = $this->client->followRedirect();
        self::assertStringContainsString("Confirm it's you to continue.", $login->text());
        self::assertStringNotContainsString((string) parse_url($url, PHP_URL_QUERY), (string) $this->client->getResponse()->getContent());
        $this->signInMember();
        self::assertResponseRedirects();
        self::assertMatchesRegularExpression('#' . preg_quote($url, '#') . '$#', (string) $this->client->getResponse()->headers->get('Location'));
        $page = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertCount(1, $page->filter('form[name="qr_login_approve"]'));
    }

    /**
     * @param array<string, mixed> $form
     */
    #[DataProvider('requests')]
    public function testAnImpersonatedSessionIsRefused(string $method, array $form): void
    {
        $this->signIn(self::SUPPORT, 'support-password-123');
        $this->client->request('GET', '/login?_switch_user=' . self::MEMBER);
        [$id, $url] = $this->computerAsks();

        $this->client->request($method, $url, $form);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('A sign-in cannot be approved while impersonating', $this->client->getResponse()->getContent());
        self::assertSame([], $this->notifier()->sent);
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());
    }

    public function testAnImpersonatedOrRememberedSessionMayDeny(): void
    {
        $this->rememberedMember();
        [$id, $url] = $this->computerAsks();
        $this->client->request('POST', '/login/qr/' . $id . '/deny?' . parse_url($url, PHP_URL_QUERY));
        self::assertResponseIsSuccessful();
        self::assertSame(QrLoginChallengeStatus::Denied, $this->challenge($id)->getStatus());

        $this->client->getCookieJar()->clear();
        $this->signIn(self::SUPPORT, 'support-password-123');
        $this->client->request('GET', '/login?_switch_user=' . self::MEMBER);
        [$id, $url] = $this->computerAsks();
        $this->client->request('POST', '/login/qr/' . $id . '/deny?' . parse_url($url, PHP_URL_QUERY));
        self::assertResponseIsSuccessful();
        self::assertSame(QrLoginChallengeStatus::Denied, $this->challenge($id)->getStatus());

        // Without a session: neither.
        $this->client->getCookieJar()->clear();
        [$id, $url] = $this->computerAsks();
        $this->client->request('POST', '/login/qr/' . $id . '/deny?' . parse_url($url, PHP_URL_QUERY));
        self::assertResponseStatusCodeSame(401);
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(401);
    }

    public function testShowingThePageAndAWrongTokenSpendNoAttempt(): void
    {
        [$id, $url] = $this->computerAsks();
        // Without a session, with only the id of the sign-in request.
        for ($i = 0; $i < 8; ++$i) {
            foreach (['GET', 'POST'] as $method) {
                $this->client->request($method, '/login/qr/' . $id . '/approve?t=wrong');
                self::assertResponseStatusCodeSame(403);
            }
        }
        $this->signInMember();
        for ($i = 0; $i < 8; ++$i) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful('approve_rate_limit is 5');
        }
        $page = $this->submitSend($this->client->request('GET', $url));
        $this->submitApproval($page, $this->notifier()->lastCode());
        self::assertSame(QrLoginChallengeStatus::Approved, $this->challenge($id)->getStatus());
    }

    public function testEverySubmissionSpendsAnAttempt(): void
    {
        $this->signInMember();
        [, $url] = $this->computerAsks();
        for ($i = 0; $i < 5; ++$i) {
            $this->client->request('POST', $url);
            self::assertResponseIsSuccessful();
        }
        $this->client->request('POST', $url);
        self::assertResponseStatusCodeSame(429);
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(429, 'The request accepts no more attempts.');
    }

    public function testBothPagesShowTheSameCodeAndTwoRequestsHaveDifferentOnes(): void
    {
        $this->clock()->modify('now ' . date('Y-m-d H:i:s'));
        $server = ['HTTPS' => 'on', 'HTTP_USER_AGENT' => 'Computer Firefox Linux'];
        $codes  = [];
        $urls   = [];
        for ($i = 0; $i < 2; ++$i) {
            $this->client->request('GET', '/login/qr', server: $server);
            $computer = $this->client->followRedirect();
            $codes[]  = $computer->filter('[data-nowo-auth-kit-qr-region="code"]')->text();
            $urls[]   = (string) $computer->filter('[data-nowo-auth-kit-qr-region="image"] a, [data-nowo-auth-kit-qr-region="link"] a')->first()->attr('href');
        }
        self::assertNotSame($codes[0], $codes[1]);
        $this->client->getCookieJar()->clear();
        $this->signInMember();
        foreach ($urls as $i => $url) {
            self::assertStringNotContainsString($codes[$i], $url);
            $phone = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertMatchesRegularExpression('/^[34679ACDEFGHJKMNPQRTVWXY]{3}-[34679ACDEFGHJKMNPQRTVWXY]{3}$/', $codes[$i]);
            self::assertSame($codes[$i], $phone->filter('[data-testid="auth-kit-qr-public-code"]')->text());
            self::assertStringContainsString('Is this the code on your computer?', $phone->filter('[data-testid="auth-kit-qr-compare"]')->text());
            self::assertStringContainsString('s ago)', $phone->text());
            self::assertStringContainsString(self::MEMBER, $phone->text(), 'The account that approves.');
            self::assertStringNotContainsString('Approximate place', $phone->text(), 'No resolver: the line is left out.');
        }
    }
}
