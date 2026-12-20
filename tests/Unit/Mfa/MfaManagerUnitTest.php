<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\Mfa;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ClassMetadataFactory;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Nowo\AuthKitBundle\Mfa\MfaManager;
use Nowo\AuthKitBundle\Mfa\MfaOwnerResolver;
use Nowo\AuthKitBundle\Mfa\MfaRequirement;
use Nowo\AuthKitBundle\Mfa\MfaStore;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Settings\AuthKitConfig;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Tests\Stub\TestUser;
use Nowo\AuthKitBundle\Tests\Support\ProfileRegistryFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

use function in_array;

final class MfaManagerUnitTest extends TestCase
{
    public function testAProfileWithoutMfaIsRefusedByName(): void
    {
        $manager = new MfaManager(
            ProfileRegistryFactory::single(TestUser::class),
            new MfaStore($this->createStub(ManagerRegistry::class)),
            new MfaOwnerResolver(),
            new MockClock(),
            new AuthKitAttemptLimiter(new ArrayAdapter()),
        );
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('has mfa.enabled: false');
        $manager->profileNamed('default');
    }

    public function testTheIssuerComesFromTheSettingsPortOnEveryCall(): void
    {
        $registry = ProfileRegistryFactory::single(TestUser::class, ['mfa' => ['enabled' => true, 'issuer' => 'Configured']]);
        $settings = $this->createMock(AuthKitConfigProviderInterface::class);
        $settings->expects(self::exactly(2))->method('current')->with('default')->willReturnOnConsecutiveCalls(new AuthKitConfig(mfaIssuer: 'Acme'), new AuthKitConfig(mfaIssuer: 'Acme EU'));
        $manager = new MfaManager($registry, new MfaStore($this->createStub(ManagerRegistry::class)), new MfaOwnerResolver(), new MockClock(), new AuthKitAttemptLimiter(new ArrayAdapter()), settings: $settings);

        self::assertSame('Acme', $manager->issuer($registry->getDefault()));
        self::assertSame('Acme EU', $manager->issuer($registry->getDefault()));

        $configured = new MfaManager($registry, new MfaStore($this->createStub(ManagerRegistry::class)), new MfaOwnerResolver(), new MockClock(), new AuthKitAttemptLimiter(new ArrayAdapter()));
        self::assertSame('Configured', $configured->issuer($registry->getDefault()));
    }

    public function testRequiredRolesThatAreNotRoleNamesAreSkippedAndLogged(): void
    {
        // 2.14.3 (audit ZNP-L2): an env entry resolved to "" or to a non-ROLE_* name is ignored with an error log.
        $registry = ProfileRegistryFactory::single(TestUser::class, ['mfa' => ['enabled' => true, 'issuer' => 'Acme', 'required_roles' => ['', 'ROLE_ADMIN', 'admin']]]);
        $logger   = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly(4))->method('error')->with(
            'An mfa.required_roles entry is not a ROLE_* name and is ignored; fix the variable it comes from.',
            self::callback(static fn (array $context): bool => $context['profile'] === 'default' && in_array($context['role'], ['', 'admin'], true)),
        );
        $manager = new MfaManager($registry, new MfaStore($this->createStub(ManagerRegistry::class)), new MfaOwnerResolver(), new MockClock(), new AuthKitAttemptLimiter(new ArrayAdapter()), logger: $logger);

        $admin = new TestUser('admin@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        self::assertSame(MfaRequirement::Required, $manager->requirement($admin));
        self::assertSame(MfaRequirement::Optional, $manager->requirement(new TestUser('member@example.com')));
    }

    public function testCompositeIdentifiersCannotHaveMfa(): void
    {
        $factory = $this->createStub(ClassMetadataFactory::class);
        $factory->method('isTransient')->willReturn(false);
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('getIdentifierValues')->willReturn(['a' => 1, 'b' => 2]);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getMetadataFactory')->willReturn($factory);
        $em->method('getClassMetadata')->willReturn($metadata);
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($em);

        self::assertNull((new MfaOwnerResolver($doctrine))->resolve(new TestUser()));
    }
}
