<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\PhoneVerification;

use Nowo\AuthKitBundle\Enum\QrLoginChallengeStatus;

use function str_replace;

/**
 * 2.15.0: the approve token works only at the address of the profile that created the sign-in request, so that
 * profile's `approve_requires` applies.
 */
final class QrTwoProfilesKernelTest extends QrApprovalKernelTestCase
{
    protected static function getKernelClass(): string
    {
        return QrTwoProfilesTestKernel::class;
    }

    public function testAnotherProfilesAddressDoesNotApprove(): void
    {
        $this->signInMember();
        [$id, $url] = $this->computerAsks();
        $other      = '/staff' . $url;
        foreach (['GET' => $other, 'POST' => $other] as $method => $address) {
            $this->client->request($method, $address);
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->request('POST', str_replace('/approve', '/deny', $other));
        self::assertResponseStatusCodeSame(403);
        self::assertSame(QrLoginChallengeStatus::Pending, $this->challenge($id)->getStatus());

        // Its own address: the page, with the SMS code of its profile.
        self::assertCount(1, $this->client->request('GET', $url)->filter('input[name="qr_login_approve[sms_code]"]'));
    }

    public function testTheOtherProfileApprovesItsOwnRequests(): void
    {
        $this->signInMember();
        [$id, $url] = $this->computerAsks(profile: 'staff');
        $this->submitApproval($this->client->request('GET', '/staff' . $url));
        self::assertSame(QrLoginChallengeStatus::Approved, $this->challenge($id)->getStatus());
    }
}
