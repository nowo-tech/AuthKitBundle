<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use Nowo\AuthKitBundle\Mfa\Security\MfaPendingToken;
use Symfony\Bundle\SecurityBundle\DataCollector\SecurityDataCollector;
use Symfony\Component\HttpKernel\Profiler\Profile;

/**
 * 2.15.0: a sign-in that waits for its second step is not a full sign-in: `IS_AUTHENTICATED_FULLY` and
 * `IS_AUTHENTICATED_REMEMBERED` refuse it on the host's `mfa.allowed_routes` as well.
 */
final class MfaPendingTrustKernelTest extends MfaPendingTrustKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return MfaAllowedRoutesTestKernel::class;
    }

    public function testAPendingSignInIsNotAFullOne(): void
    {
        $secret = $this->pendingMember();
        self::assertSame(self::PENDING, $this->checks());

        // access_control: to the challenge, which itself still works.
        $this->client->request('GET', '/host/report');
        self::assertResponseRedirects('/login/mfa');
        $this->client->request('GET', '/login/mfa');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/host/report', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"error":"mfa_required"}', $this->client->getResponse()->getContent(), 'The second step is asked for, not a new sign-in.');

        $this->challenge(['code' => $this->code($secret)]);
        self::assertResponseRedirects();
        self::assertSame(self::COMPLETE, $this->checks());
        $this->client->request('GET', '/host/report');
        self::assertResponseIsSuccessful();
    }

    public function testAForcedSetupIsNotAFullSignInAndStillWorks(): void
    {
        $this->signIn('admin@example.com', 'admin-password-123');
        $this->client->request('GET', '/logout');
        $this->clock()->modify('+8 days');
        $this->signIn('admin@example.com', 'admin-password-123');
        self::assertResponseRedirects('/login/mfa/setup');
        self::assertSame(self::PENDING, $this->checks());
        $this->client->request('GET', '/login/mfa/setup');
        self::assertResponseIsSuccessful();
    }

    public function testTheProfilerShowsAPendingSignIn(): void
    {
        $this->pendingMember();
        $this->client->enableProfiler();
        $this->client->request('GET', '/host/checks');
        $profile = $this->client->getProfile();
        self::assertInstanceOf(Profile::class, $profile);
        $security = $profile->getCollector('security');
        self::assertInstanceOf(SecurityDataCollector::class, $security);
        self::assertTrue($security->isAuthenticated());
        self::assertSame('member@example.com', $security->getUser());
        self::assertSame(MfaPendingToken::class, (string) $security->getTokenClass());
    }
}
