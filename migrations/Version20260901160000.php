<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Drops the face_enrolled column — the face-recognition feature (and its
 * face_service microservice) has been removed entirely.
 */
final class Version20260901160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop face_enrolled column (face recognition feature removed)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user DROP face_enrolled');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD face_enrolled TINYINT(1) NOT NULL DEFAULT 0');
    }
}
