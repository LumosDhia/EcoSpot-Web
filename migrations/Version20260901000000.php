<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Renames user -> app_user and converts its primary key (and every FK
 * referencing it) from auto-increment INT to UUID (BINARY(16)), plus adds
 * the Blameable createdBy/updatedBy columns and the assignedNgo relation.
 * Reconstructed from a diff of the live schema against current entity
 * mappings — the migration that should have shipped this was missing from
 * the repo, and two downstream migrations (now removed) assumed it had
 * already run.
 */
final class Version20260901000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename user to app_user, convert PK/FKs to UUID, add blameable + assignedNgo columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_user (id BINARY(16) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, address VARCHAR(255) DEFAULT NULL, zipcode VARCHAR(5) DEFAULT NULL, city VARCHAR(150) DEFAULT NULL, created_at DATETIME NOT NULL, timeout_until DATETIME DEFAULT NULL, face_enrolled TINYINT(1) NOT NULL, ngo_description LONGTEXT DEFAULT NULL, email VARCHAR(180) NOT NULL, firstname VARCHAR(100) NOT NULL, lastname VARCHAR(100) NOT NULL, created_by_id BINARY(16) NOT NULL, updated_by_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), INDEX IDX_88BDF3E9B03A8386 (created_by_id), INDEX IDX_88BDF3E9896DBBDE (updated_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE event_participation (evenement_id INT NOT NULL, user_id BINARY(16) NOT NULL, INDEX IDX_8F0C52E3FD02F13 (evenement_id), INDEX IDX_8F0C52E3A76ED395 (user_id), PRIMARY KEY(evenement_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');

        $this->addSql('INSERT INTO app_user (id, roles, password, address, zipcode, city, created_at, timeout_until, face_enrolled, email, firstname, lastname, created_by_id, updated_by_id)
            SELECT UNHEX(REPLACE(UUID(), \'-\', \'\')), roles, password, address, zipcode, city, created_at, timeout_until, face_enrolled, email, firstname, lastname, NULL, NULL FROM `user`');
        $this->addSql('UPDATE app_user SET created_by_id = id WHERE created_by_id IS NULL');

        $this->addSql('ALTER TABLE app_user ADD CONSTRAINT FK_88BDF3E9B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE app_user ADD CONSTRAINT FK_88BDF3E9896DBBDE FOREIGN KEY (updated_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE event_participation ADD CONSTRAINT FK_8F0C52E3FD02F13 FOREIGN KEY (evenement_id) REFERENCES event (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event_participation ADD CONSTRAINT FK_8F0C52E3A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');

        foreach ([
            'ngo_assignment_request' => 'ngo_id',
            'reset_password_request' => 'user_id',
            'notification' => 'user_id',
            'article' => 'writer_id',
            'article_reaction' => 'user_id',
            'comment' => 'author_user_id',
            'ticket' => ['user_id', 'completed_by_id', 'assigned_ngo_id'],
        ] as $table => $cols) {
            foreach ((array) $cols as $col) {
                $this->addSql("UPDATE {$table} t JOIN `user` u ON t.{$col} = u.id SET t.{$col} = (SELECT id FROM app_user a WHERE a.email = u.email)");
            }
        }

        $this->addSql('ALTER TABLE sponsor CHANGE image image VARCHAR(255) DEFAULT NULL');

        $this->addSql('ALTER TABLE ngo_assignment_request DROP FOREIGN KEY FK_5A785EEE526B9FA3');
        $this->addSql('ALTER TABLE ngo_assignment_request ADD created_by_id BINARY(16) NOT NULL, ADD updated_by_id BINARY(16) DEFAULT NULL, CHANGE ngo_id ngo_id BINARY(16) NOT NULL');
        $this->addSql('UPDATE ngo_assignment_request SET created_by_id = ngo_id WHERE created_by_id IS NULL');
        $this->addSql('ALTER TABLE ngo_assignment_request ADD CONSTRAINT FK_5A785EEEB03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE ngo_assignment_request ADD CONSTRAINT FK_5A785EEE896DBBDE FOREIGN KEY (updated_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE ngo_assignment_request ADD CONSTRAINT FK_5A785EEE526B9FA3 FOREIGN KEY (ngo_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_5A785EEEB03A8386 ON ngo_assignment_request (created_by_id)');
        $this->addSql('CREATE INDEX IDX_5A785EEE896DBBDE ON ngo_assignment_request (updated_by_id)');

        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql('ALTER TABLE reset_password_request CHANGE user_id user_id BINARY(16) NOT NULL');
        $this->addSql('ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id)');

        $this->addSql('ALTER TABLE event CHANGE started_at started_at DATETIME DEFAULT NULL, CHANGE ended_at ended_at DATETIME DEFAULT NULL, CHANGE image image VARCHAR(255) DEFAULT NULL, CHANGE latitude latitude DOUBLE PRECISION DEFAULT NULL, CHANGE longitude longitude DOUBLE PRECISION DEFAULT NULL');

        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE notification ADD created_by_id BINARY(16) NOT NULL, ADD updated_by_id BINARY(16) DEFAULT NULL, CHANGE user_id user_id BINARY(16) NOT NULL');
        $this->addSql('UPDATE notification SET created_by_id = user_id WHERE created_by_id IS NULL');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAB03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA896DBBDE FOREIGN KEY (updated_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_BF5476CAB03A8386 ON notification (created_by_id)');
        $this->addSql('CREATE INDEX IDX_BF5476CA896DBBDE ON notification (updated_by_id)');

        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E661BC7E6B6');
        $this->addSql('ALTER TABLE article ADD created_by_id BINARY(16) NOT NULL, ADD updated_by_id BINARY(16) DEFAULT NULL, CHANGE image image VARCHAR(255) DEFAULT NULL, CHANGE published_at published_at DATETIME DEFAULT NULL, CHANGE seo_title seo_title VARCHAR(255) DEFAULT NULL, CHANGE writer_id writer_id BINARY(16) DEFAULT NULL');
        $this->addSql('UPDATE article SET created_by_id = writer_id WHERE created_by_id IS NULL AND writer_id IS NOT NULL');
        $this->addSql('UPDATE article SET created_by_id = (SELECT id FROM app_user ORDER BY created_at LIMIT 1) WHERE created_by_id IS NULL');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66896DBBDE FOREIGN KEY (updated_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E661BC7E6B6 FOREIGN KEY (writer_id) REFERENCES app_user (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_23A0E66B03A8386 ON article (created_by_id)');
        $this->addSql('CREATE INDEX IDX_23A0E66896DBBDE ON article (updated_by_id)');

        $this->addSql('ALTER TABLE article_reaction DROP FOREIGN KEY FK_F13FF39CA76ED395');
        $this->addSql('ALTER TABLE article_reaction CHANGE user_id user_id BINARY(16) NOT NULL');
        $this->addSql('ALTER TABLE article_reaction ADD CONSTRAINT FK_F13FF39CA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');

        $this->addSql('ALTER TABLE comment DROP FOREIGN KEY FK_9474526CE2544CD6');
        $this->addSql('ALTER TABLE comment CHANGE author_user_id author_user_id BINARY(16) NOT NULL');
        $this->addSql('ALTER TABLE comment ADD CONSTRAINT FK_9474526CE2544CD6 FOREIGN KEY (author_user_id) REFERENCES app_user (id) ON DELETE CASCADE');

        $this->addSql("ALTER TABLE consigne ADD created_by_id BINARY(16) NOT NULL, ADD updated_by_id BINARY(16) DEFAULT NULL, CHANGE updated_at updated_at DATETIME DEFAULT NULL, CHANGE difficulty difficulty VARCHAR(20) DEFAULT 'MEDIUM' NOT NULL");
        $this->addSql('UPDATE consigne SET created_by_id = (SELECT id FROM app_user ORDER BY created_at LIMIT 1) WHERE created_by_id IS NULL');
        $this->addSql('ALTER TABLE consigne ADD CONSTRAINT FK_72406DAB03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE consigne ADD CONSTRAINT FK_72406DA896DBBDE FOREIGN KEY (updated_by_id) REFERENCES app_user (id)');
        $this->addSql('CREATE INDEX IDX_72406DAB03A8386 ON consigne (created_by_id)');
        $this->addSql('CREATE INDEX IDX_72406DA896DBBDE ON consigne (updated_by_id)');

        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA3A76ED395');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA3CA7D372D');
        $this->addSql('ALTER TABLE ticket DROP FOREIGN KEY FK_97A0ADA385ECDE76');
        $this->addSql('ALTER TABLE ticket ADD created_by_id BINARY(16) NOT NULL, ADD updated_by_id BINARY(16) DEFAULT NULL, CHANGE image image VARCHAR(255) DEFAULT NULL, CHANGE latitude latitude DOUBLE PRECISION DEFAULT NULL, CHANGE longitude longitude DOUBLE PRECISION DEFAULT NULL, CHANGE updated_at updated_at DATETIME DEFAULT NULL, CHANGE completion_image completion_image VARCHAR(255) DEFAULT NULL, CHANGE completion_submitted_at completion_submitted_at DATETIME DEFAULT NULL, CHANGE achieved_at achieved_at DATETIME DEFAULT NULL, CHANGE user_id user_id BINARY(16) NOT NULL, CHANGE completed_by_id completed_by_id BINARY(16) DEFAULT NULL, CHANGE assigned_ngo_id assigned_ngo_id BINARY(16) DEFAULT NULL');
        $this->addSql('UPDATE ticket SET created_by_id = user_id WHERE created_by_id IS NULL');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA3B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA3896DBBDE FOREIGN KEY (updated_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA3A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA3CA7D372D FOREIGN KEY (assigned_ngo_id) REFERENCES app_user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE ticket ADD CONSTRAINT FK_97A0ADA385ECDE76 FOREIGN KEY (completed_by_id) REFERENCES app_user (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_97A0ADA3B03A8386 ON ticket (created_by_id)');
        $this->addSql('CREATE INDEX IDX_97A0ADA3896DBBDE ON ticket (updated_by_id)');

        $this->addSql('ALTER TABLE messenger_messages CHANGE delivered_at delivered_at DATETIME DEFAULT NULL');

        $this->addSql('DROP TABLE `user`');
    }

    public function down(Schema $schema): void
    {
        throw new \Doctrine\Migrations\Exception\IrreversibleMigration('This migration converts user.id from INT to UUID across every referencing table; reversing it would require regenerating auto-increment ids and is not implemented.');
    }
}
