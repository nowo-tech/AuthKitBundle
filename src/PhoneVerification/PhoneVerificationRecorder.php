<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\AuthKitBundle\Doctrine\AuthKitSavepoint;
use Nowo\AuthKitBundle\Port\Internal\UserWriterInterface;
use Nowo\AuthKitBundle\Profile\ProfileSettings;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\User\UserInterface;

use function count;
use function is_int;
use function is_string;
use function spl_object_id;
use function sprintf;

/**
 * Writes a successful phone verification (2.12.0, audit ZKN-M-1): `qr_login.phone_verified_field` is set only while the
 * stored number is still the one the code was sent to, atomically in the database.
 *
 * For a Doctrine ORM user entity (managed, single-column id, both fields mapped columns) it runs one conditional
 * statement, `UPDATE <user table> SET <verified> = :at WHERE <id> = :id AND <phone> = :loaded`, with the number the
 * request loaded. A concurrent number change that committed first leaves 0 rows (the code's number is gone: refused);
 * one that commits later clears the flag itself ({@see PhoneNumberChangeListener} always writes the cleared field
 * with the new number, whatever the request's copy holds). The host entity manager is never flushed, cleared or reset
 * here: the entity and its original data take the written value, so a later flush does not write it again.
 *
 * Any other user store (no ORM mapping, a host port over another persistence) gets the plain write through the user
 * store port: such a host must make the number change and the verification exclusive itself.
 *
 * Stateless (FrankenPHP worker mode, kernel reset false).
 *
 * @internal
 */
final readonly class PhoneVerificationRecorder
{
    public function __construct(
        private PropertyAccessorInterface $propertyAccessor,
        private UserWriterInterface $users,
        private PhoneNumberCanonicalizerInterface $canonicalizer = new E164PhoneNumberCanonicalizer(),
        private ?ManagerRegistry $doctrine = null,
    ) {
    }

    /**
     * Marks the account verified at `$at` if its stored number still canonicalises to `$number`.
     *
     * @param string $number the canonical number the code was sent to
     *
     * @return bool false when the stored number changed meanwhile (nothing written)
     */
    public function record(ProfileSettings $profile, UserInterface $user, string $number, DateTimeImmutable $at): bool
    {
        $phoneField    = (string) ($profile->qrLogin['phone_field'] ?? 'phone');
        $verifiedField = (string) ($profile->qrLogin['phone_verified_field'] ?? 'phoneVerifiedAt');
        $manager       = $this->doctrine?->getManagerForClass($user::class);
        if (!$manager instanceof EntityManagerInterface || !$manager->contains($user)) {
            $this->propertyAccessor->setValue($user, $verifiedField, $at);
            $this->users->save($profile, $user);

            return true;
        }

        $metadata = $manager->getClassMetadata($user::class);
        $loaded   = $manager->getUnitOfWork()->getOriginalEntityData($user)[$phoneField] ?? null;
        $id       = $metadata->getIdentifierValues($user);
        if (!is_string($loaded) || !$this->mapped($metadata, $phoneField, $verifiedField) || count($id) !== 1) {
            // @codeCoverageIgnoreStart
            $this->propertyAccessor->setValue($user, $verifiedField, $at);
            $this->users->save($profile, $user);

            return true;
            // @codeCoverageIgnoreEnd
        }
        if ($this->canonicalizer->canonical($loaded) !== $number) {
            return false;
        }

        $connection = $manager->getConnection();
        $platform   = $connection->getDatabasePlatform();
        $quotes     = $manager->getConfiguration()->getQuoteStrategy();
        $idField    = $metadata->getSingleIdentifierFieldName();
        $sql        = sprintf(
            'UPDATE %s SET %s = :at WHERE %s = :id AND %s = :loaded',
            $quotes->getTableName($metadata, $platform),
            $quotes->getColumnName($verifiedField, $metadata, $platform),
            $quotes->getColumnName($idField, $metadata, $platform),
            $quotes->getColumnName($phoneField, $metadata, $platform),
        );
        $rows = AuthKitSavepoint::write($connection, static fn (): int|string => $connection->executeStatement(
            $sql,
            ['at' => $at, 'id' => $id[$idField], 'loaded' => $loaded],
            ['at' => (string) $metadata->getTypeOfField($verifiedField), 'id' => (string) $metadata->getTypeOfField($idField), 'loaded' => (string) $metadata->getTypeOfField($phoneField)],
        ), $manager);
        if ((is_int($rows) ? $rows : (int) $rows) !== 1) {
            return false;
        }

        // The row holds the value now: the entity and its original data follow, so no flush writes it again.
        // @igor-ignore - Writes the request's own user entity (its field and its loaded snapshot), not service state.
        $metadata->setFieldValue($user, $verifiedField, $at);
        // @igor-ignore - The unit of work's snapshot of that same entity (no flush, clear or reset of the manager).
        $manager->getUnitOfWork()->setOriginalEntityProperty(spl_object_id($user), $verifiedField, $at);

        return true;
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function mapped(ClassMetadata $metadata, string $phoneField, string $verifiedField): bool
    {
        return $metadata->hasField($phoneField) && $metadata->hasField($verifiedField)
            && !$metadata->isIdentifierComposite && $metadata->hasField($metadata->getSingleIdentifierFieldName());
    }
}
