<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\LoginMethod;

use Closure;
use Nowo\AuthKitBundle\DependencyInjection\LoginConfiguration;
use Nowo\AuthKitBundle\LoginMethod\EventSubscriber\LastLoginMethodSubscriber;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethod;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\Mfa\Event\MfaLoginCompletedEvent;
use Nowo\AuthKitBundle\Mfa\MfaFirstFactor;
use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\LoginLinkAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

/**
 * 2.13.0 (`login.last_method`): the cookie of a successful sign-in holds the method key only, is written only with a
 * consent hook that allows it, and follows MFA to its completion.
 */
final class LastLoginMethodSubscriberTest extends TestCase
{
    private const USER = 'ada@example.com';

    public function testSubscribedEvents(): void
    {
        self::assertSame([
            LoginSuccessEvent::class      => ['onLoginSuccess', -128],
            MfaLoginCompletedEvent::class => ['onMfaCompleted', 0],
            KernelEvents::RESPONSE        => ['onResponse', 0],
        ], LastLoginMethodSubscriber::getSubscribedEvents());
    }

    /**
     * @return iterable<string, array{0: string|null, 1: string|null, 2: bool, 3: bool, 4: string|null}>
     */
    public static function methods(): iterable
    {
        // marked by an AuthKit controller, MfaFirstFactor mark, login link authenticator, password credentials, expected
        yield 'form login' => [null, null, false, true, 'password'];
        yield 'form login (MFA marked it)' => [null, 'form_login', false, true, 'password'];
        yield 'magic link (Symfony check path)' => [null, 'login_link', true, false, 'magic_link'];
        yield 'passkey' => ['passkey', 'webauthn', false, false, 'passkey'];
        yield 'social' => ['social:github', 'social', false, false, 'social:github'];
        yield 'sso' => ['sso:okta', 'social', false, false, 'sso:okta'];
        yield 'magic link (confirm page)' => ['magic_link', 'login_link', true, false, 'magic_link'];
        yield 'QR approval on the login link authenticator' => [null, 'qr', true, false, null];
        yield 'registration on form login' => [null, 'registration', false, false, null];
        yield 'invitation' => [null, 'invitation', false, false, null];
        yield 'remember me or another authenticator' => [null, null, false, false, null];
    }

    #[DataProvider('methods')]
    public function testMethodOfTheSignIn(?string $marked, ?string $factor, bool $loginLink, bool $password, ?string $expected): void
    {
        $request = Request::create('/login');
        LastLoginMethod::mark($request, $marked);
        if ($factor !== null) {
            MfaFirstFactor::mark($request, $factor);
        }
        $event = $this->event($request, $loginLink ? $this->loginLinkAuthenticator() : $this->createStub(AuthenticatorInterface::class), $password);

        self::assertSame($expected, LastLoginMethodSubscriber::methodOf($event));
    }

    public function testWritesTheCookieWithConsent(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('https://app.example.com/login', 'POST');
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(true, $seen));

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));
        $response = $this->respond($sub, $request);

        $cookies = $response->headers->getCookies();
        self::assertCount(1, $cookies);
        self::assertSame('__Host-' . LoginConfiguration::DEFAULT_COOKIE_NAME, $cookies[0]->getName(), 'HTTPS: the __Host- name (audit ZMW-L1).');
        self::assertSame('password', $cookies[0]->getValue(), 'Only the method key: no e-mail, no user id.');
        self::assertStringNotContainsString(self::USER, (string) $cookies[0]);
        self::assertTrue($cookies[0]->isHttpOnly());
        self::assertTrue($cookies[0]->isSecure());
        self::assertSame('lax', $cookies[0]->getSameSite());
        self::assertCount(1, $seen);
        self::assertSame('default', $seen[0]->profile);
        self::assertSame('/login', $seen[0]->path);
        self::assertFalse($request->attributes->has(LastLoginMethod::QUEUED_ATTRIBUTE), 'Written once.');
    }

    public function testWritingOnHttpsExpiresAnUntrustedPlainCookie(): void
    {
        // 2.14.1 (audit ZMW-v-I1): the plain name is never read on HTTPS; the sign-in response expires it.
        $tokens  = $this->tokens();
        $request = Request::create('https://app.example.com/login', 'POST', cookies: [LoginConfiguration::DEFAULT_COOKIE_NAME => 'sso:evil']);
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(true, $seen));

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));
        $cookies = $this->respond($sub, $request)->headers->getCookies();

        self::assertCount(2, $cookies);
        self::assertSame('__Host-' . LoginConfiguration::DEFAULT_COOKIE_NAME, $cookies[0]->getName());
        self::assertSame('password', $cookies[0]->getValue());
        self::assertSame(LoginConfiguration::DEFAULT_COOKIE_NAME, $cookies[1]->getName());
        self::assertTrue($cookies[1]->isCleared());
    }

    public function testNoHookNeverWrites(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $sub     = $this->subscriber($tokens, null);

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));

        self::assertSame([], $this->respond($sub, $request)->headers->getCookies(), 'Fail closed without a consent hook.');
    }

    public function testDeniedConsentDoesNotWrite(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(false, $seen));

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));

        self::assertSame([], $this->respond($sub, $request)->headers->getCookies());
        self::assertCount(1, $seen);
    }

    public function testAHookOfAnotherTypeDoesNotCount(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $sub     = new LastLoginMethodSubscriber($this->resolver(), new LastLoginMethodCookie(new ServiceLocator(['default' => static fn (): object => new stdClass()])), $tokens);

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));

        self::assertSame([], $this->respond($sub, $request)->headers->getCookies());
    }

    public function testDisabledProfileRecordsNothing(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $seen    = [];
        $sub     = new LastLoginMethodSubscriber(ProfileRegistryFactory::requestResolver(TestUser::class), new LastLoginMethodCookie($this->consent(true, $seen)), $tokens);

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));
        self::assertFalse($request->attributes->has(LastLoginMethod::QUEUED_ATTRIBUTE));

        // A queued method of a profile disabled in the meantime is dropped too.
        LastLoginMethod::queue($request, 'password', self::USER);
        self::assertSame([], $this->respond($sub, $request)->headers->getCookies());
        self::assertSame([], $seen);
    }

    public function testAMethodTheSignInDoesNotNameIsNotRecorded(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(true, $seen));

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), false, $tokens->getToken()));

        self::assertSame([], $this->respond($sub, $request)->headers->getCookies());
    }

    public function testAnUndoneSignInWritesNothing(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login/social/github/check');
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(true, $seen));
        LastLoginMethod::mark($request, 'social:github');

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), false, $tokens->getToken()));
        // A later step rolled the sign-in back (the token of before: nobody, or another account).
        $tokens->setToken(null);
        self::assertSame([], $this->respond($sub, $request)->headers->getCookies());

        LastLoginMethod::queue($request, 'social:github', self::USER);
        $tokens->setToken(new UsernamePasswordToken(new TestUser('grace@example.com'), 'main', ['ROLE_USER']));
        self::assertSame([], $this->respond($sub, $request)->headers->getCookies());
        self::assertSame([], $seen);
    }

    public function testOnlyTheMainResponseAndAQueuedMethod(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login');
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(true, $seen));
        LastLoginMethod::queue($request, 'password', self::USER);

        $sub->onResponse($event = new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::SUB_REQUEST, new Response()));
        self::assertSame([], $event->getResponse()->headers->getCookies());

        self::assertSame([], $this->respond($sub, Request::create('/elsewhere'))->headers->getCookies());
        self::assertSame([], $seen);
    }

    public function testMfaKeepsTheMethodUntilTheSecondStep(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $seen = [];
        $sub  = $this->subscriber($tokens, $this->consent(true, $seen), $requests = new RequestStack());
        $user = new TestUser(self::USER);
        $full = new UsernamePasswordToken($user, 'main', ['ROLE_USER']);

        LastLoginMethod::mark($request, 'passkey');
        $pending = new MfaPendingToken($full, 'main', 'default', 'webauthn', MfaPendingToken::MODE_CHALLENGE, 0);
        $tokens->setToken($pending);
        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), false, $pending));

        self::assertSame('passkey', $session->get(LastLoginMethod::PENDING_SESSION));
        self::assertSame([], $this->respond($sub, $request)->headers->getCookies(), 'Nothing while the second step waits.');

        // The second step completes on another request of the same session.
        $challenge = Request::create('/mfa', 'POST');
        $challenge->setSession($session);
        $requests->push($challenge);
        $tokens->setToken($full);
        $sub->onMfaCompleted(new MfaLoginCompletedEvent('default', $user, $full, $challenge, 'webauthn'));

        self::assertFalse($session->has(LastLoginMethod::PENDING_SESSION));
        $cookies = $this->respond($sub, $challenge)->headers->getCookies();
        self::assertCount(1, $cookies);
        self::assertSame('passkey', $cookies[0]->getValue());
    }

    public function testMfaCompletionWithoutAKeptMethod(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/mfa', 'POST');
        $request->setSession($session = new Session(new MockArraySessionStorage()));
        $session->set(LastLoginMethod::PENDING_SESSION, 'tampered value');
        $requests = new RequestStack();
        $requests->push($request);
        $seen = [];
        $sub  = $this->subscriber($tokens, $this->consent(true, $seen), $requests);
        $user = new TestUser(self::USER);

        $sub->onMfaCompleted(new MfaLoginCompletedEvent('default', $user, new UsernamePasswordToken($user, 'main', []), $request, 'form_login'));

        self::assertNull(LastLoginMethod::queued($request));

        // No request stack (a subscriber built by hand): nothing either.
        $session->set(LastLoginMethod::PENDING_SESSION, 'password');
        (new LastLoginMethodSubscriber($this->resolver()))->onMfaCompleted(new MfaLoginCompletedEvent('default', $user, new UsernamePasswordToken($user, 'main', []), $request, 'form_login'));
        self::assertNull(LastLoginMethod::queued($request));
    }

    public function testPendingWithoutASessionKeepsNothing(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(true, $seen));
        $pending = new MfaPendingToken(new UsernamePasswordToken(new TestUser(self::USER), 'main', []), 'main', 'default', 'form_login', MfaPendingToken::MODE_CHALLENGE, 0);

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $pending));

        self::assertNull(LastLoginMethod::queued($request));
    }

    public function testWithoutATokenStorageTheQueuedMethodIsWritten(): void
    {
        $request = Request::create('/login', 'POST');
        $seen    = [];
        $sub     = new LastLoginMethodSubscriber($this->resolver(), new LastLoginMethodCookie($this->consent(true, $seen)));
        LastLoginMethod::queue($request, 'magic_link', self::USER);

        self::assertSame('magic_link', $this->respond($sub, $request)->headers->getCookies()[0]->getValue());
    }

    /**
     * Audit ZMW-L2: a sign-in after the consent was withdrawn expires the cookie of the earlier consent (both names).
     */
    public function testWithdrawnConsentExpiresTheExistingCookieAtSignIn(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('https://app.example.com/login', 'POST', cookies: ['__Host-' . LoginConfiguration::DEFAULT_COOKIE_NAME => 'passkey']);
        $seen    = [];
        $sub     = $this->subscriber($tokens, $this->consent(false, $seen));

        $sub->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), true, $tokens->getToken()));
        $cookies = $this->respond($sub, $request)->headers->getCookies();

        self::assertCount(2, $cookies);
        foreach ($cookies as $cookie) {
            self::assertTrue($cookie->isCleared());
        }
        self::assertSame(['__Host-' . LoginConfiguration::DEFAULT_COOKIE_NAME, LoginConfiguration::DEFAULT_COOKIE_NAME], [$cookies[0]->getName(), $cookies[1]->getName()]);
    }

    /**
     * Audit ZMW-I5: a method kept for an abandoned second step is dropped by the next first factor.
     */
    public function testANewSignInDropsTheMethodOfAnAbandonedSecondStep(): void
    {
        $tokens  = $this->tokens();
        $request = Request::create('/login', 'POST');
        $request->setSession($session = new Session(new MockArraySessionStorage()));
        $session->set(LastLoginMethod::PENDING_SESSION, 'passkey');
        $seen = [];

        // A QR approval names no method: nothing is kept for a later MFA completion.
        MfaFirstFactor::mark($request, 'qr');
        $this->subscriber($tokens, $this->consent(true, $seen))->onLoginSuccess($this->event($request, $this->createStub(AuthenticatorInterface::class), false, $tokens->getToken()));

        self::assertFalse($session->has(LastLoginMethod::PENDING_SESSION));
    }

    /**
     * @param ServiceLocator<LastLoginMethodConsentInterface>|null $consents
     */
    private function subscriber(TokenStorage $tokens, ?ServiceLocator $consents, ?RequestStack $requests = null): LastLoginMethodSubscriber
    {
        return new LastLoginMethodSubscriber($this->resolver(), new LastLoginMethodCookie($consents), $tokens, $requests);
    }

    private function resolver(): RequestProfileResolver
    {
        return ProfileRegistryFactory::requestResolver(TestUser::class, ['login' => ['alternatives' => 'collapsed', 'last_method' => ['enabled' => true]]]);
    }

    /**
     * @param list<AuthRequestContext> $seen
     *
     * @return ServiceLocator<LastLoginMethodConsentInterface>
     */
    private function consent(bool $answer, array &$seen): ServiceLocator
    {
        $consent = new class($answer, static function (AuthRequestContext $context) use (&$seen): void {
            $seen[] = $context;
        }) implements LastLoginMethodConsentInterface {

            /**
             * @param Closure(AuthRequestContext): void $record
             */
            public function __construct(private readonly bool $answer, private readonly Closure $record)
            {
            }

            public function maySet(AuthRequestContext $context): bool
            {
                ($this->record)($context);

                return $this->answer;
            }
        };

        return new ServiceLocator(['default' => static fn (): LastLoginMethodConsentInterface => $consent]);
    }

    private function tokens(): TokenStorage
    {
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new TestUser(self::USER), 'main', ['ROLE_USER']));

        return $tokens;
    }

    private function respond(LastLoginMethodSubscriber $subscriber, Request $request): Response
    {
        $event = new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, new Response());
        $subscriber->onResponse($event);

        return $event->getResponse();
    }

    private function event(Request $request, AuthenticatorInterface $authenticator, bool $password, mixed $token = null): LoginSuccessEvent
    {
        $user     = new TestUser(self::USER);
        $passport = $password
            ? new Passport(new UserBadge(self::USER, static fn (): TestUser => $user), new PasswordCredentials('secret'))
            : new SelfValidatingPassport(new UserBadge(self::USER, static fn (): TestUser => $user));

        return new LoginSuccessEvent($authenticator, $passport, $token ?? new UsernamePasswordToken($user, 'main', ['ROLE_USER']), $request, null, 'main');
    }

    private function loginLinkAuthenticator(): LoginLinkAuthenticator
    {
        return new LoginLinkAuthenticator(
            $this->createStub(LoginLinkHandlerInterface::class),
            new HttpUtils(),
            $this->createStub(AuthenticationSuccessHandlerInterface::class),
            $this->createStub(AuthenticationFailureHandlerInterface::class),
            [],
        );
    }
}
