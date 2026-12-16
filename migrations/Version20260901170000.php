<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Tracking table for the demo-reset job: a single dirty flag, set by
 * DemoActivityTrackerListener on any real ORM write and cleared by
 * DemoResetCommand after it resets. Lets the hourly reset skip when
 * nothing's changed. Deliberately excluded from the reset's own truncate
 * loop so it survives across resets. Defaults dirty=1 so a never-reset
 * database is correctly treated as needing a reset.
 */
final class Version20260901170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create demo_reset_state tracking table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE demo_reset_state (id INT NOT NULL, dirty TINYINT(1) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('INSERT INTO demo_reset_state (id, dirty) VALUES (1, 1)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE demo_reset_state');
    }
}
