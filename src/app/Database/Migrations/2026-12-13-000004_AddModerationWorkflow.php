<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class AddModerationWorkflow extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        if (! $this->db->fieldExists('status_before_report_id', 'content_version')) {
            $this->execute(<<<'SQL'
                ALTER TABLE content_version
                    ADD status_before_report_id INT UNSIGNED NULL AFTER filesize,
                    ADD CONSTRAINT fk_version_status_before_report FOREIGN KEY (status_before_report_id) REFERENCES status (status_id)
                SQL);
        }
        if (! $this->db->fieldExists('status_before_report_id', 'article')) {
            $this->execute(<<<'SQL'
                ALTER TABLE article
                    ADD status_before_report_id INT UNSIGNED NULL AFTER published_at,
                    ADD held_for_review TINYINT NOT NULL DEFAULT 0 AFTER status_before_report_id,
                    ADD CONSTRAINT fk_article_status_before_report FOREIGN KEY (status_before_report_id) REFERENCES status (status_id)
                SQL);
        }
        if (! $this->db->fieldExists('article_id', 'report')) {
            $this->execute(<<<'SQL'
                ALTER TABLE report
                    ADD article_id INT UNSIGNED NULL AFTER content_version_id,
                    MODIFY created_by INT UNSIGNED NULL,
                    ADD KEY ix_report_article_version (article_id, content_version_id),
                    ADD CONSTRAINT fk_report_article FOREIGN KEY (article_id) REFERENCES article (article_id)
                SQL);
        }

        if (! $this->db->transBegin()) {
            throw new RuntimeException('Could not start the moderation workflow migration.');
        }
        try {
            $this->registerStatuses();
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Could not commit the moderation workflow migration.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restoring the old workflow would discard guest reports and moderation state.');
    }

    private function registerStatuses(): void
    {
        $groups = $this->db->table('group_status');
        $versionGroup = $this->optionalId('group_status', 'group_status_id', ['name' => 'content_version']);
        if ($versionGroup === null) {
            $versionGroup = $this->requiredId('group_status', 'group_status_id', ['name' => 'content']);
            if (! $groups->where('group_status_id', $versionGroup)->update(['name' => 'content_version'])) {
                throw new RuntimeException('Could not rename the version status group.');
            }
        }

        $headerGroup = $this->findOrInsert('group_status', 'group_status_id', ['name' => 'content']);
        $archived = $this->findOrInsert('status', 'status_id', ['code' => ST_ARCHIVED], ['name' => 'Archived']);
        $this->attach($versionGroup, $archived);

        $headerStatuses = [];
        foreach ([ST_ACTIVE, ST_INACTIVE, ST_DELETED] as $code) {
            $headerStatuses[$code] = $this->requiredId('status', 'status_id', ['code' => $code]);
            $this->attach($headerGroup, $headerStatuses[$code]);
        }

        if (! $this->db->table('content')->whereNotIn('status_id', array_values($headerStatuses))
            ->update(['status_id' => $headerStatuses[ST_ACTIVE]])) {
            throw new RuntimeException('Could not convert stored content headers.');
        }

        // Reported rows that predate this feature were already using a publication workflow.
        $approved = $this->requiredId('status', 'status_id', ['code' => ST_APPROVED]);
        $reported = $this->requiredId('status', 'status_id', ['code' => ST_REPORTED]);
        if (! $this->db->table('article')->where('status_id', $reported)->where('published_at IS NOT NULL', null, false)
            ->where('status_before_report_id', null)->update(['status_before_report_id' => $approved])) {
            throw new RuntimeException('Could not prepare existing reported articles.');
        }
    }

    private function attach(int $group, int $status): void
    {
        $link = ['group_status_id' => $group, 'status_id' => $status];
        $table = $this->db->table('group_status_status');
        if ($table->where($link)->countAllResults() === 0 && ! $table->insert($link)) {
            throw new RuntimeException('Could not register a moderation status.');
        }
    }

    private function findOrInsert(string $table, string $key, array $identity, array $defaults = []): int
    {
        $id = $this->optionalId($table, $key, $identity);
        if ($id !== null) {
            return $id;
        }
        if (! $this->db->table($table)->insert($identity + $defaults + ['created_at' => date('Y-m-d H:i:s')])) {
            throw new RuntimeException('Could not create a moderation lookup.');
        }

        return (int) $this->db->insertID();
    }

    private function requiredId(string $table, string $key, array $identity): int
    {
        return $this->optionalId($table, $key, $identity)
            ?? throw new RuntimeException('A required moderation lookup is missing.');
    }

    private function optionalId(string $table, string $key, array $identity): ?int
    {
        $rows = $this->db->table($table)->select($key)->where($identity)->limit(2)->get()->getResultArray();
        if (count($rows) > 1) {
            throw new RuntimeException('A moderation lookup has duplicate rows.');
        }

        return $rows === [] ? null : (int) $rows[0][$key];
    }

    private function execute(string $sql): void
    {
        if ($this->db->query($sql) === false) {
            throw new RuntimeException('Could not update the moderation schema.');
        }
    }
}
