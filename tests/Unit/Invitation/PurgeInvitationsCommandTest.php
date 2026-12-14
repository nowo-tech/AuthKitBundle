<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Invitation;

use DateTimeImmutable;
use Nowo\AuthKitBundle\Command\PurgeInvitationsCommand;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Repository\InvitationRepository;
use Nowo\AuthKitBundle\Settings\AuthKitConfig;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Tests\Stub\ChildTestUser;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Profiles with invitations disabled are skipped by the purge (nothing deleted, no event).
 */
final class PurgeInvitationsCommandTest extends TestCase
{
    public function testSkipsProfilesWithInvitationsDisabled(): void
    {
        $repository = $this->createMock(InvitationRepository::class);
        $repository->expects(self::never())->method('deleteClosedBefore');
        $tester = new CommandTester(new PurgeInvitationsCommand($repository, ProfileRegistryFactory::single(TestUser::class), new MockClock()));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Deleted 0 invitation(s).', $tester->getDisplay());
    }

    public function testTheAgeComesFromTheSettingsPortOnEveryRun(): void
    {
        $clock      = new MockClock('2026-12-01 00:00:00');
        $cutoffs    = [];
        $repository = $this->createMock(InvitationRepository::class);
        $repository->expects(self::exactly(2))->method('deleteClosedBefore')->willReturnCallback(static function (DateTimeImmutable $before) use (&$cutoffs): int {
            $cutoffs[] = $before->format('Y-m-d');

            return 1;
        });
        $settings = $this->createMock(AuthKitConfigProviderInterface::class);
        $settings->expects(self::exactly(2))->method('current')->with('default')->willReturnOnConsecutiveCalls(
            new AuthKitConfig(invitationsPurgeAfterDays: 30),
            new AuthKitConfig(invitationsPurgeAfterDays: 10),
        );
        $tester = new CommandTester(new PurgeInvitationsCommand($repository, $this->enabled(), $clock, settings: $settings));

        self::assertSame([Command::SUCCESS, Command::SUCCESS], [$tester->execute([]), $tester->execute([])]);
        self::assertSame(['2026-11-01', '2026-11-21'], $cutoffs);
    }

    public function testAnInvalidAgeFromThePortFailsClosed(): void
    {
        $repository = $this->createMock(InvitationRepository::class);
        $repository->expects(self::once())->method('deleteClosedBefore')->with(self::anything(), 'staff')->willReturn(0);
        $settings = $this->createStub(AuthKitConfigProviderInterface::class);
        $settings->method('current')->willReturnCallback(static fn (?string $profile): AuthKitConfig => $profile === 'default'
            ? (new AuthKitConfig())->withPurgeUnavailable()
            : new AuthKitConfig());
        $profiles = ProfileRegistryFactory::fromProfiles([
            'default' => ProfileRegistryFactory::defaultProfileConfig(TestUser::class) + ['invitations' => ['mode' => 'enabled']],
            'staff'   => ProfileRegistryFactory::defaultProfileConfig(ChildTestUser::class) + ['invitations' => ['mode' => 'enabled']],
        ]);
        $tester = new CommandTester(new PurgeInvitationsCommand($repository, $profiles, new MockClock(), settings: $settings));

        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('default: The invitations.purge_after_days setting is unavailable', $tester->getDisplay());
        self::assertStringNotContainsString('Deleted', $tester->getDisplay());
    }

    public function testTheDaysOptionDoesNotAskThePort(): void
    {
        $repository = $this->createMock(InvitationRepository::class);
        $repository->expects(self::once())->method('deleteClosedBefore')->willReturn(0);
        $settings = $this->createMock(AuthKitConfigProviderInterface::class);
        $settings->expects(self::never())->method('current');
        $tester = new CommandTester(new PurgeInvitationsCommand($repository, $this->enabled(), new MockClock(), settings: $settings));

        self::assertSame(Command::SUCCESS, $tester->execute(['--days' => '5']));
    }

    private function enabled(): ProfileRegistry
    {
        return ProfileRegistryFactory::single(TestUser::class, ['invitations' => ['mode' => 'enabled', 'purge_after_days' => 90]]);
    }
}
