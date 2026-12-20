<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PasswordReset;

use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\MappingException as ORMMappingException;
use Doctrine\ORM\Query;
use Doctrine\Persistence\Mapping\MappingException as PersistenceMappingException;
use LogicException;
use Nowo\AuthKitBundle\DependencyInjection\Configuration;
use Nowo\AuthKitBundle\Doctrine\EntityManagerRecovery;
use Nowo\AuthKitBundle\Enum\PasswordResetDeliveryMode;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Nowo\AuthKitBundle\Security\AuthKitAttemptLimiter;
use Nowo\AuthKitBundle\Settings\AuthKitConfigProviderInterface;
use Nowo\AuthKitBundle\Settings\ConfiguredAuthKitConfigProvider;
use Nowo\AuthKitBundle\Transaction\AuthKitTransactionRunner;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\User\UserInterface;

use function hash;
use function is_string;
use function spl_object_id;
use function sprintf;

/**
 * Stores hashed reset credentials on configurable user entity properties.
 */
final class PasswordResetTokenManager implements PasswordResetTokenManagerInterface, PasswordResetCredentialClaimInterface
{
    // 1.50.0: the EntityManagerRecovery argument is kept for compatibility (closed managers are replaced at the boundary).
    // @phpstan-ignore constructor.unusedParameter
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly PasswordResetUserResolver $userResolver,
        private readonly ProfileRegistry $profileRegistry,
        private readonly ClockInterface $clock,
        private readonly AuthKitAttemptLimiter $attemptLimiter,
        EntityManagerRecovery $entityManagerRecovery = new EntityManagerRecovery(),
        private readonly ?AuthKitTransactionRunner $transactions = null,
        private readonly ?AuthKitConfigProviderInterface $settings = null,
    ) {
    }

    public function createForUser(object $user): PasswordResetTokenResult
    {
        $profile  = $this->requireProfileForUser($user);
        $settings = $profile->passwordReset;
        $delivery = PasswordResetDeliveryMode::from($settings['delivery']);
        $expires  = $this->clock->now()->modify('+' . ConfiguredAuthKitConfigProvider::resolve($this->settings, $profile)->passwordResetTokenTtl() . ' seconds');
        $plain    = PasswordResetCredentials::generate($profile, $delivery);
        $stored   = PasswordResetCredentials::storageValue($plain, $delivery);

        $this->write(function () use ($user, $settings, $stored, $expires): void {
            $this->propertyAccessor->setValue($user, $settings['token_field'], $stored);
            $this->propertyAccessor->setValue($user, $settings['token_expires_field'], $expires);
            $this->entityManager->persist($user);
        });

        return new PasswordResetTokenResult($user, $plain, $expires, $delivery);
    }

    public function resolveUserByLinkToken(string $linkToken, ?string $profileName = null): ?object
    {
        $profile = $this->resolveProfile($profileName);
        $hash    = hash('sha256', $linkToken);
        $user    = $this->findUserByStoredToken($profile, $hash);

        return $this->validateExpiry($profile, $user);
    }

    public function resolveUserByIdentifierAndCode(string $identifier, string $code, ?string $profileName = null): ?object
    {
        $profile     = $this->resolveProfile($profileName);
        $maxAttempts = (int) ($profile->passwordReset['max_code_attempts'] ?? 5);
        // 2.11 (ZJN-1): the configured lifetime until the stored credential is known, then its remaining lifetime.
        $window     = PasswordResetCredentials::attemptWindow($profile, null, $this->clock->now());
        $user       = $this->userResolver->findByIdentifier($identifier, $profile->name);
        $attemptKey = PasswordResetCredentials::codeAttemptKey($this->propertyAccessor, $profile, $user, $identifier);

        if (!$this->attemptLimiter->isAllowed($attemptKey, $maxAttempts)) {
            if ($user instanceof UserInterface) {
                $this->clearForUser($user);
            }
            $this->attemptLimiter->reset($attemptKey);

            return null;
        }

        if (!$user instanceof UserInterface) {
            $this->attemptLimiter->hit($attemptKey, $window);

            return null;
        }

        $this->refreshIfManaged($user);

        $tokenField = $profile->passwordReset['token_field'];
        $stored     = $this->propertyAccessor->getValue($user, $tokenField);

        if (!is_string($stored)) {
            $this->attemptLimiter->hit($attemptKey, $window);

            return null;
        }
        $window = PasswordResetCredentials::attemptWindow($profile, $this->propertyAccessor->getValue($user, $profile->passwordReset['token_expires_field']), $this->clock->now());

        if (!PasswordResetCredentials::codeMatches($stored, $code)) {
            $this->attemptLimiter->hit($attemptKey, $window);
            if (!$this->attemptLimiter->isAllowed($attemptKey, $maxAttempts)) {
                $this->clearForUser($user);
                $this->attemptLimiter->reset($attemptKey);
            }

            return null;
        }

        $valid = $this->validateExpiry($profile, $user);
        if ($valid === null) {
            $this->attemptLimiter->hit($attemptKey, $window);

            return null;
        }

        $this->attemptLimiter->reset($attemptKey);

        return $valid;
    }

    public function clearForUser(object $user): void
    {
        $profile      = $this->requireProfileForUser($user);
        $tokenField   = $profile->passwordReset['token_field'];
        $expiresField = $profile->passwordReset['token_expires_field'];

        $this->write(function () use ($user, $tokenField, $expiresField): void {
            $this->propertyAccessor->setValue($user, $tokenField, null);
            $this->propertyAccessor->setValue($user, $expiresField, null);
            $this->entityManager->persist($user);
        });
    }

    /**
     * 2.2.0 (REQ-RUNTIME-003): one conditional UPDATE of the user row, guarded on the stored value this request read
     * (`token_field = :seen`), and only when that value is the credential this request validated (`$credential` proves
     * it): a credential a newer reset request stored is never claimed. Of two completions racing for one credential,
     * the second one waits on the row lock and then matches no row, on MySQL / MariaDB (a locking read sees the
     * committed row) as on PostgreSQL (the row is evaluated again after the wait). The UPDATE addresses the row by id, so
     * a user the manager does not hold (a host user directory) is bound the same way. A managed user takes the cleared
     * values as its original data, so the flush that follows does not write them again. Only a user AuthKit cannot
     * address (a class this manager does not map, the fields not mapped, a composite or missing id) is cleared as
     * before, unguarded (docs/CONCURRENCY.md, residual risks).
     */
    public function claimForUser(object $user, #[SensitiveParameter] string $credential): bool
    {
        $profile      = $this->requireProfileForUser($user);
        $tokenField   = $profile->passwordReset['token_field'];
        $expiresField = $profile->passwordReset['token_expires_field'];
        $seen         = $this->propertyAccessor->getValue($user, $tokenField);
        if (!is_string($seen) || $seen === '' || !PasswordResetCredentials::proves($seen, $credential)) {
            return false;
        }

        // Audit ZZ-A-L2: getClassMetadata() resolves a Doctrine proxy class to its entity (isTransient() does not).
        try {
            $metadata = $this->entityManager->getClassMetadata($user::class);
        } catch (PersistenceMappingException|ORMMappingException) {
            $metadata = null;
        }
        $idField = null;
        $id      = null;
        if ($metadata instanceof ClassMetadata && !$metadata->isIdentifierComposite && $metadata->hasField($tokenField) && $metadata->hasField($expiresField)) {
            $idField = $metadata->getSingleIdentifierFieldName();
            $id      = $metadata->getFieldValue($user, $idField);
        }
        if (!$metadata instanceof ClassMetadata || $idField === null || $id === null) {
            $this->clearForUser($user);

            return true;
        }

        $query = $this->entityManager->createQuery(sprintf(
            'UPDATE %s u SET u.%s = NULL, u.%s = NULL WHERE u.%s = :id AND u.%s = :seen',
            $metadata->getName(),
            $tokenField,
            $expiresField,
            $idField,
            $tokenField,
        ))
            ->setParameter('id', $id, $metadata->getTypeOfField($idField))
            ->setParameter('seen', $seen);

        $affected = (int) $this->transactions()->runWithAccounts(static fn (): mixed => $query->execute());
        if ($affected !== 1) {
            return false;
        }

        $managed    = $this->entityManager->contains($user);
        $unitOfWork = $this->entityManager->getUnitOfWork();
        foreach ([$tokenField, $expiresField] as $field) {
            // @igor-ignore - Writes the user's field (a per-request object), not a shared service's state.
            $this->propertyAccessor->setValue($user, $field, null);
            if ($managed) {
                // @igor-ignore - The original data of this managed entity only, matching the row the UPDATE just wrote.
                $unitOfWork->setOriginalEntityProperty(spl_object_id($user), $field, null);
            }
        }

        return true;
    }

    /**
     * 1.50.0 (Beacon spec 239): the reset credential of the account is written in a unit of work of AuthKit's runner
     * (nested in the caller's when there is one), flushed inside its transaction.
     *
     * @param callable(): void $change
     */
    private function write(callable $change): void
    {
        $this->transactions()->runWithAccounts(function () use ($change): void {
            $change();
            $this->entityManager->flush();
        });
    }

    /**
     * Reloads the reset credential columns from the database: an entity kept in the identity map
     * by a long-running worker may hold a hash or expiry that another process already changed.
     */
    private function transactions(): AuthKitTransactionRunner
    {
        return $this->transactions ?? new AuthKitTransactionRunner($this->entityManager);
    }

    private function refreshIfManaged(object $user): void
    {
        if ($this->entityManager->contains($user)) {
            $this->entityManager->refresh($user);
        }
    }

    private function findUserByStoredToken(ProfileSettings $profile, string $hash): ?object
    {
        $tokenField = $profile->passwordReset['token_field'];
        // 2.14.3: an env token_field is only known at run time (the build checks literals), and it goes into DQL.
        if (!Configuration::isPropertyPath($tokenField)) {
            throw new LogicException(sprintf('AuthKit profile "%s": password_reset.token_field is not a property name (letters, digits, "_"; "." for embeddables).', $profile->name));
        }
        $repository = $this->entityManager->getRepository($profile->userClass);

        /** @var object|null $user */
        $user = $repository->createQueryBuilder('u')
            ->where('u.' . $tokenField . ' = :hash OR u.' . $tokenField . ' LIKE :prefix')
            ->setParameter('hash', $hash)
            ->setParameter('prefix', $hash . '|%')
            ->setMaxResults(1)
            ->getQuery()
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();

        return $user;
    }

    private function validateExpiry(ProfileSettings $profile, ?object $user): ?object
    {
        if ($user === null) {
            return null;
        }

        $expiresField = $profile->passwordReset['token_expires_field'];
        $expires      = $this->propertyAccessor->getValue($user, $expiresField);

        if (!$expires instanceof DateTimeImmutable && !$expires instanceof DateTimeInterface) {
            return null;
        }

        if ($expires < $this->clock->now()) {
            return null;
        }

        return $user;
    }

    private function requireProfileForUser(object $user): ProfileSettings
    {
        $profile = $this->profileRegistry->resolveForObject($user);

        if (!$profile instanceof ProfileSettings) {
            throw new LogicException(sprintf('No Auth Kit profile is configured for user class "%s".', $user::class));
        }

        return $profile;
    }

    private function resolveProfile(?string $profileName): ProfileSettings
    {
        return $profileName !== null
            ? $this->profileRegistry->getByName($profileName)
            : $this->profileRegistry->getDefault();
    }
}
