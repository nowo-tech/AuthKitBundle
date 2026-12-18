<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The demo turns social login on (AuthKit 2.13.0 sign-in page with every built-in brand mark): the social credential
 * and account columns AuthKit added since the demo's social tables were created (2.3.0 issuer / provider settings,
 * 1.48 authorization params, 2.7.0 listed / per-credential policies, 2.8.0 RP-initiated logout).
 */
final class Version20261218000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'AuthKit social login columns for the demo (2.13.0 sign-in page)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE auth_kit_social_credential ADD authorization_params JSON NOT NULL, ADD issuer VARCHAR(512) DEFAULT NULL, ADD provider_settings JSON DEFAULT NULL, ADD listed TINYINT DEFAULT NULL, ADD link_existing_account VARCHAR(16) DEFAULT NULL, ADD mfa_first_factor VARCHAR(16) DEFAULT NULL, ADD mfa_accepted_amr JSON DEFAULT NULL, ADD rp_initiated_logout TINYINT DEFAULT NULL');
        $this->addSql('ALTER TABLE auth_kit_social_account ADD issuer VARCHAR(512) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE auth_kit_social_account DROP issuer');
        $this->addSql('ALTER TABLE auth_kit_social_credential DROP authorization_params, DROP issuer, DROP provider_settings, DROP listed, DROP link_existing_account, DROP mfa_first_factor, DROP mfa_accepted_amr, DROP rp_initiated_logout');
    }
}
