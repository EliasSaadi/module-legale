<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Configuration, publications, demandes, suivi et preuves du module légal';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE configuration (
                singleton SMALLINT PRIMARY KEY CHECK (singleton = 1),
                initialized BOOLEAN NOT NULL DEFAULT FALSE,
                body JSONB NOT NULL DEFAULT '{}'
            )
            SQL);
        $this->addSql('INSERT INTO configuration (singleton) VALUES (1)');
        $this->addSql(<<<'SQL'
            CREATE TABLE documents (
                key VARCHAR(40) PRIMARY KEY,
                source_id VARCHAR(80),
                position INTEGER NOT NULL,
                active SMALLINT NOT NULL DEFAULT 0 CHECK (active IN (0, 1)),
                published_id VARCHAR(80)
            )
            SQL);
        $this->addSql(<<<'SQL'
            INSERT INTO documents (key, position) VALUES
                ('notice', 0), ('privacy', 1), ('terms', 2), ('sales', 3), ('accessibility', 4), ('moderation', 5)
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE versions (
                id VARCHAR(80) PRIMARY KEY,
                document_key VARCHAR(40) NOT NULL REFERENCES documents(key),
                version VARCHAR(32) NOT NULL,
                status VARCHAR(16) NOT NULL CHECK (status IN ('draft', 'published', 'archived')),
                body JSONB NOT NULL,
                created_at VARCHAR(24) NOT NULL,
                created_by VARCHAR(80),
                published_at VARCHAR(24),
                published_by VARCHAR(80),
                UNIQUE(document_key, version),
                UNIQUE(document_key, id)
            )
            SQL);
        $this->addSql("CREATE UNIQUE INDEX one_published_version ON versions (document_key) WHERE status = 'published'");
        $this->addSql('ALTER TABLE documents ADD CONSTRAINT document_published_version FOREIGN KEY (key, published_id) REFERENCES versions (document_key, id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE consent_policies (
                revision VARCHAR(64) PRIMARY KEY,
                body JSONB NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE consents (
                id VARCHAR(80) PRIMARY KEY,
                revision VARCHAR(64) NOT NULL REFERENCES consent_policies(revision),
                body JSONB NOT NULL,
                recorded_at VARCHAR(24) NOT NULL,
                superseded_by VARCHAR(80)
            )
            SQL);
        $this->addSql('CREATE INDEX consents_revision ON consents (revision)');
        $this->addSql(<<<'SQL'
            CREATE TABLE document_snapshots (
                digest VARCHAR(64) PRIMARY KEY,
                body JSONB NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE acceptances (
                id VARCHAR(80) PRIMARY KEY,
                digest VARCHAR(64) NOT NULL REFERENCES document_snapshots(digest),
                subject VARCHAR(80) NOT NULL,
                locale VARCHAR(60) NOT NULL,
                recorded_at VARCHAR(24) NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX acceptances_digest ON acceptances (digest)');
        $this->addSql(<<<'SQL'
            CREATE TABLE requests (
                id VARCHAR(80) PRIMARY KEY,
                type VARCHAR(40) NOT NULL,
                body JSONB NOT NULL,
                status VARCHAR(16) NOT NULL CHECK (status IN ('received', 'reviewed', 'resolved', 'refused')),
                received_at VARCHAR(24) NOT NULL,
                due_at VARCHAR(24),
                updated_at VARCHAR(24) NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX requests_received_at ON requests (received_at DESC)');
        $this->addSql(<<<'SQL'
            CREATE TABLE tasks (
                id VARCHAR(80) PRIMARY KEY,
                request_id VARCHAR(80) NOT NULL REFERENCES requests(id) ON DELETE CASCADE,
                action VARCHAR(40) NOT NULL,
                status VARCHAR(16) NOT NULL CHECK (status IN ('queued', 'leased', 'done', 'failed')),
                lease_id VARCHAR(80),
                lease_until VARCHAR(24),
                result TEXT,
                created_at VARCHAR(24) NOT NULL,
                UNIQUE(request_id, action)
            )
            SQL);
        $this->addSql('CREATE INDEX tasks_next ON tasks (status, lease_until, created_at)');
        $this->addSql(<<<'SQL'
            CREATE TABLE rule_evidence (
                rule_id VARCHAR(80) PRIMARY KEY,
                status VARCHAR(24) NOT NULL CHECK (status IN ('planned', 'in_progress', 'documented')),
                reference TEXT NOT NULL,
                updated_at VARCHAR(24) NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE sellers (
                ref VARCHAR(80) PRIMARY KEY,
                body JSONB NOT NULL,
                verified SMALLINT NOT NULL CHECK (verified IN (0, 1)),
                updated_at VARCHAR(24) NOT NULL
            )
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE audit (
                seq BIGINT GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
                action VARCHAR(80) NOT NULL,
                ref VARCHAR(80) NOT NULL,
                actor VARCHAR(80) NOT NULL,
                recorded_at VARCHAR(24) NOT NULL
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE documents DROP CONSTRAINT document_published_version');
        $this->addSql('DROP TABLE audit, sellers, rule_evidence, tasks, requests, acceptances, document_snapshots, consents, consent_policies, versions, documents, configuration');
    }
}
