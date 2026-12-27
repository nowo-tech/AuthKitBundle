<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;

use function array_map;
use function implode;
use function sprintf;

/**
 * 2.16.0 (credential health): a replaced client secret clears the recorded outcome and the revocation date on the row.
 *
 * {@see SocialCredentialOutcomeRecorder} writes those columns through DBAL, so the entity a host edits does not hold
 * them: setting them to null on the entity changes nothing Doctrine would write. `postUpdate` runs inside the flush's
 * transaction, right after the entity's UPDATE (the row is already locked by it): one DBAL UPDATE there clears them
 * with the new secret, atomically. The typed expiry date is kept. `postPersist` only takes the mark of a new row.
 *
 * Stateless (the mark lives on the entity).
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final class SocialCredentialSecretChangeListener
{
    private const CLEARED = ['lastSuccessAt', 'lastFailureAt', 'lastFailureCategory', 'lastFailureStatusClass', 'lastFailureCode', 'revokedAt'];

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof SocialLoginCredential) {
            $entity->takeSecretReplaced();
        }
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof SocialLoginCredential || !$entity->takeSecretReplaced() || $entity->getId() === null) {
            return;
        }
        $manager    = $args->getObjectManager();
        $connection = $manager->getConnection();
        $platform   = $connection->getDatabasePlatform();
        $metadata   = $manager->getClassMetadata(SocialLoginCredential::class);
        $quotes     = $manager->getConfiguration()->getQuoteStrategy();
        $set        = implode(', ', array_map(static fn (string $field): string => $quotes->getColumnName($field, $metadata, $platform) . ' = NULL', self::CLEARED));

        $connection->executeStatement(
            sprintf('UPDATE %s SET %s WHERE %s = :id', $quotes->getTableName($metadata, $platform), $set, $quotes->getColumnName('id', $metadata, $platform)),
            ['id' => $entity->getId()],
            ['id' => ParameterType::INTEGER],
        );
    }
}
