<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * AuthKit 2.16.0 credential health: the client secret's expiry date and the last token exchange outcome of each social
 * credential (eight nullable columns; existing rows keep NULL: no expiry known, no outcome recorded yet).
 */
final class Version20261227000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'AuthKit 2.16.0 credential health columns on auth_kit_social_credential';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE auth_kit_social_credential ADD secret_expires_at DATETIME DEFAULT NULL, ADD secret_expiry_source VARCHAR(16) DEFAULT NULL, ADD last_success_at DATETIME DEFAULT NULL, ADD last_failure_at DATETIME DEFAULT NULL, ADD last_failure_category VARCHAR(16) DEFAULT NULL, ADD last_failure_status_class VARCHAR(8) DEFAULT NULL, ADD last_failure_code VARCHAR(64) DEFAULT NULL, ADD revoked_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE auth_kit_social_credential DROP secret_expires_at, DROP secret_expiry_source, DROP last_success_at, DROP last_failure_at, DROP last_failure_category, DROP last_failure_status_class, DROP last_failure_code, DROP revoked_at');
    }
}
