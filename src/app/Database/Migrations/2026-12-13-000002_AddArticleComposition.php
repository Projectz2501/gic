<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class AddArticleComposition extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        if (! $this->db->tableExists('article_content') && ! $this->forge->renameTable('content_article', 'article_content')) {
            throw new RuntimeException('Could not rename the article link table.');
        }

        if (! $this->db->fieldExists('published_at', 'article')) {
            $this->execute('ALTER TABLE article ADD published_at DATETIME NULL');
        }

        if (! $this->db->fieldExists('order', 'article_content')) {
            $this->execute(<<<'SQL'
                ALTER TABLE article_content
                    ADD `order` INT UNSIGNED NULL,
                    ADD content_version_id INT UNSIGNED NULL,
                    ADD is_inline TINYINT NOT NULL DEFAULT 0,
                    ADD KEY ix_article_content_version (content_version_id),
                    ADD CONSTRAINT fk_article_content_version FOREIGN KEY (content_version_id)
                        REFERENCES content_version (content_version_id)
                SQL);
        }

        if (! isset($this->db->getIndexData('article_content')['uq_article_content_order'])) {
            $this->execute(<<<'SQL'
                UPDATE article_content AS link
                JOIN (
                    SELECT article_id, content_id, ROW_NUMBER() OVER (PARTITION BY article_id ORDER BY content_id) AS position
                    FROM article_content
                ) AS ranked ON ranked.article_id = link.article_id AND ranked.content_id = link.content_id
                SET link.`order` = ranked.position
                WHERE link.`order` IS NULL
                SQL);
            $this->execute(<<<'SQL'
                ALTER TABLE article_content
                    MODIFY `order` INT UNSIGNED NOT NULL,
                    ADD UNIQUE KEY uq_article_content_order (article_id, `order`)
                SQL);
        }

        if (! $this->db->transBegin()) {
            throw new RuntimeException('Could not register article workflow statuses.');
        }
        try {
            $groupId = $this->lookup('group_status', 'group_status_id', ['name' => 'article']);
            $contentGroupId = $this->lookup('group_status', 'group_status_id', ['name' => 'content']);
            $reportedId = $this->lookup('status', 'status_id', ['code' => ST_REPORTED], ['name' => 'Reported']);
            $this->attachStatus($contentGroupId, $reportedId);

            $statuses = $this->db->table('group_status_status')->select('status_id')
                ->where('group_status_id', $contentGroupId)->get()->getResultArray();
            foreach ($statuses as $status) {
                $this->attachStatus($groupId, (int) $status['status_id']);
            }

            $this->execute(<<<'SQL'
                UPDATE article JOIN status ON status.status_id = article.status_id
                SET article.published_at = COALESCE(article.updated_at, article.created_at)
                WHERE status.code = ? AND article.published_at IS NULL
                SQL, [ST_APPROVED]);

            // Legacy links did not record versions. Pin the latest approved version where one exists.
            $this->execute(<<<'SQL'
                UPDATE article_content AS link
                JOIN (
                    SELECT content_version.content_id, MAX(content_version.content_version_id) AS version_id
                    FROM content_version
                    JOIN status ON status.status_id = content_version.status_id
                    WHERE status.code = ?
                    GROUP BY content_version.content_id
                ) AS approved ON approved.content_id = link.content_id
                SET link.content_version_id = approved.version_id
                WHERE link.content_version_id IS NULL
                SQL, [ST_APPROVED]);

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Could not commit article workflow statuses.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        // Keep shared status rows that can already be referenced by content or articles.
        if ($this->db->tableExists('article_content')) {
            $this->execute(<<<'SQL'
                ALTER TABLE article_content
                    DROP FOREIGN KEY fk_article_content_version, DROP INDEX ix_article_content_version,
                    DROP INDEX uq_article_content_order, DROP COLUMN `order`,
                    DROP COLUMN content_version_id, DROP COLUMN is_inline
                SQL);
            if (! $this->forge->renameTable('article_content', 'content_article')) {
                throw new RuntimeException('Could not restore the original article link table name.');
            }
        }
        $this->execute('ALTER TABLE article DROP published_at');
    }

    private function lookup(string $table, string $key, array $identity, array $defaults = []): int
    {
        $rows = $this->db->table($table)->select($key)->where($identity)->limit(2)->get()->getResultArray();
        if (count($rows) > 1) {
            throw new RuntimeException('More than one row matches an article workflow lookup.');
        }

        if ($rows !== []) {
            return (int) $rows[0][$key];
        }

        if (! $this->db->table($table)->insert($identity + $defaults + ['created_at' => date('Y-m-d H:i:s')])) {
            throw new RuntimeException('Could not insert an article workflow lookup.');
        }

        return (int) $this->db->insertID();
    }

    private function attachStatus(int $groupId, int $statusId): void
    {
        $keys = ['group_status_id' => $groupId, 'status_id' => $statusId];
        $links = $this->db->table('group_status_status');
        if ($links->where($keys)->countAllResults() === 0 && ! $links->insert($keys)) {
            throw new RuntimeException('Could not link an article workflow status.');
        }
    }

    private function execute(string $sql, array $parameters = []): void
    {
        if ($this->db->query($sql, $parameters) === false) {
            throw new RuntimeException('Could not update the article schema.');
        }
    }
}
