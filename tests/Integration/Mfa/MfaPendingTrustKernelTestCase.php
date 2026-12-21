<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\Mfa;

use function json_decode;

/**
 * What Symfony's checks answer for a sign-in that waits for its second step, and for a complete one.
 */
abstract class MfaPendingTrustKernelTestCase extends MfaKernelTestCase
{
    protected const PENDING = [
        'IS_AUTHENTICATED_FULLY'      => false,
        'IS_AUTHENTICATED_REMEMBERED' => false,
        'IS_AUTHENTICATED'            => true,
        'IS_REMEMBERED'               => false,
        'IS_MFA_IN_PROGRESS'          => true,
        'ROLE_USER'                   => false,
        'isFullFledged'               => false,
        'isAuthenticated'             => true,
        'isRememberMe'                => false,
    ];

    protected const COMPLETE = [
        'IS_AUTHENTICATED_FULLY'      => true,
        'IS_AUTHENTICATED_REMEMBERED' => true,
        'IS_AUTHENTICATED'            => true,
        'IS_REMEMBERED'               => false,
        'IS_MFA_IN_PROGRESS'          => false,
        'ROLE_USER'                   => true,
        'isFullFledged'               => true,
        'isAuthenticated'             => true,
        'isRememberMe'                => false,
    ];

    /**
     * An enrolled member after the password.
     */
    protected function pendingMember(): string
    {
        $this->signIn('member@example.com', 'member-password-123');
        $secret = $this->enrol()[0];
        $this->client->getCookieJar()->clear();
        $this->nextStep();
        $this->signIn('member@example.com', 'member-password-123');
        self::assertResponseRedirects('/login/mfa');

        return $secret;
    }

    /**
     * @return array<string, bool>
     */
    protected function checks(): array
    {
        $this->client->request('GET', '/host/checks');
        self::assertResponseIsSuccessful();
        /** @var array<string, bool> $checks */
        $checks = json_decode((string) $this->client->getResponse()->getContent(), true);

        return $checks;
    }
}
