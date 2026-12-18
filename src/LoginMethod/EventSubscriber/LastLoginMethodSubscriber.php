<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\LoginMethod\EventSubscriber;

use Nowo\AuthKitBundle\LoginMethod\LastLoginMethod;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodConsentInterface;
use Nowo\AuthKitBundle\LoginMethod\LastLoginMethodCookie;
use Nowo\AuthKitBundle\LoginMethod\LoginMethodKey;
use Nowo\AuthKitBundle\Mfa\Event\MfaLoginCompletedEvent;
use Nowo\AuthKitBundle\Mfa\MfaFirstFactor;
use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Nowo\AuthKitBundle\Port\AuthRequestContexts;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Profile\RequestProfileResolver;
use Nowo\AuthKitBundle\ValueObject\AuthRequestContext;
use Psr\Container\ContainerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

use function in_array;
use function is_string;

/**
 * The "last sign-in method" cookie (2.13.0, `login.last_method`):
 *
 * - `LoginSuccessEvent` (every firewall, `Security::login()` included): the method of the sign-in, named by the AuthKit
 *   controller that made it ({@see LastLoginMethod::mark()}: passkey, social, SSO, magic link) or recognised from the
 *   authenticator (Symfony's login link: magic link; password credentials: password). AuthKit's other programmatic
 *   sign-ins (registration, invitation, QR approval) and remember-me name no method. A complete sign-in queues the
 *   cookie on the request; one waiting for its second step (MFA) keeps the method in the session;
 * - `MfaLoginCompletedEvent`: the second step completed, the kept method is queued;
 * - `kernel.response` (main request): the queued cookie is written when the profile enables it, the same identifier is
 *   still signed in (a sign-in undone before the response writes nothing) and the profile's consent hook allows it.
 *   No hook: never written (fail closed).
 *
 * Lives in AuthKit's own namespace, not in a public port (REQ-ARCH-001 rule 3: the host hook sees only
 * {@see AuthRequestContext}). No state of its own: the method travels on the request
 * and in the visitor's session (FrankenPHP worker mode, kernel reset off).
 */
final readonly class LastLoginMethodSubscriber implements EventSubscriberInterface
{
    /** The first factors of AuthKit's programmatic sign-ins that are not a sign-in method of the page. */
    private const AUTHENTICATOR_FACTORS = ['form_login', 'login_link'];

    /**
     * @param ContainerInterface|null $consents profile name => {@see LastLoginMethodConsentInterface} (`login.last_method.consent`)
     */
    public function __construct(
        private RequestProfileResolver $profiles,
        private LastLoginMethodCookie $cookie = new LastLoginMethodCookie(),
        private ?ContainerInterface $consents = null,
        private ?TokenStorageInterface $tokens = null,
        private ?RequestStack $requests = null,
    ) {
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class      => ['onLoginSuccess', -128],
            MfaLoginCompletedEvent::class => ['onMfaCompleted', 0],
            KernelEvents::RESPONSE        => ['onResponse', 0],
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();
        if (!$this->profiles->resolve($request)->lastLoginMethodEnabled()) {
            return;
        }
        $key = self::methodOf($event);
        if ($key === null) {
            return;
        }
        $token = $event->getAuthenticatedToken();
        if ($token instanceof MfaPendingToken) {
            if ($request->hasSession()) {
                $request->getSession()->set(LastLoginMethod::PENDING_SESSION, $key);
            }

            return;
        }
        LastLoginMethod::queue($request, $key, $token->getUserIdentifier());
    }

    public function onMfaCompleted(MfaLoginCompletedEvent $event): void
    {
        $key     = LoginMethodKey::normalize($event->requestContext()->sessionRemove(LastLoginMethod::PENDING_SESSION));
        $request = $this->requests?->getMainRequest();
        $token   = $this->tokens?->getToken();
        if ($key === null || !$request instanceof Request || !$token instanceof TokenInterface) {
            return;
        }
        LastLoginMethod::queue($request, $key, $token->getUserIdentifier());
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $queued  = LastLoginMethod::queued($request);
        if ($queued === null) {
            return;
        }
        $request->attributes->remove(LastLoginMethod::QUEUED_ATTRIBUTE);
        $token = $this->tokens?->getToken();
        if ($this->tokens instanceof TokenStorageInterface && (!$token instanceof TokenInterface || $token instanceof MfaPendingToken || $token->getUserIdentifier() !== $queued[1])) {
            return;
        }
        $profile = $this->profiles->resolve($request);
        if (!$profile->lastLoginMethodEnabled() || !$this->consented($request, $profile)) {
            return;
        }
        $this->cookie->write($event->getResponse(), $request, $profile, $queued[0]);
    }

    /**
     * The method of this sign-in, or null when it is not one the sign-in page offers.
     */
    public static function methodOf(LoginSuccessEvent $event): ?string
    {
        $request = $event->getRequest();
        $marked  = LastLoginMethod::markedOn($request);
        if ($marked !== null) {
            return $marked;
        }
        $factor = $request->attributes->get(MfaFirstFactor::REQUEST_ATTRIBUTE);
        if (is_string($factor) && !in_array($factor, self::AUTHENTICATOR_FACTORS, true)) {
            return null;
        }
        if (MfaFirstFactor::fromAuthenticator($event->getAuthenticator()) === 'login_link') {
            return LoginMethodKey::MAGIC_LINK;
        }

        return $event->getPassport()->hasBadge(PasswordCredentials::class) ? LoginMethodKey::PASSWORD : null;
    }

    private function consented(Request $request, ProfileSettings $profile): bool
    {
        if (!$this->consents instanceof ContainerInterface || !$this->consents->has($profile->name)) {
            return false;
        }
        $consent = $this->consents->get($profile->name);

        return $consent instanceof LastLoginMethodConsentInterface
            && $consent->maySet(AuthRequestContexts::fromRequest($request, $profile->firewall, $profile->name));
    }
}
