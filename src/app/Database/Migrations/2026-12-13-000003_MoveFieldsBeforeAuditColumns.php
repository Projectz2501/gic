<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class MoveFieldsBeforeAuditColumns extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        $this->reorder(
            'ALTER TABLE `content` MODIFY COLUMN `is_anonymous` TINYINT NOT NULL DEFAULT 0 AFTER `name`',
            'ALTER TABLE `article`'
            . ' MODIFY COLUMN `is_anonymous` TINYINT NOT NULL DEFAULT 0 AFTER `title`,'
            . ' MODIFY COLUMN `published_at` DATETIME NULL AFTER `is_anonymous`',
        );
    }

    public function down(): void
    {
        $this->reorder(
            'ALTER TABLE `content` MODIFY COLUMN `is_anonymous` TINYINT NOT NULL DEFAULT 0 AFTER `status_id`',
            'ALTER TABLE `article`'
            . ' MODIFY COLUMN `is_anonymous` TINYINT NOT NULL DEFAULT 0 AFTER `status_id`,'
            . ' MODIFY COLUMN `published_at` DATETIME NULL AFTER `is_anonymous`',
        );
    }

    private function reorder(string $content, string $article): void
    {
        if ($this->db->query($content) === false || $this->db->query($article) === false) {
            throw new RuntimeException('Could not reorder the content and article columns.');
        }
    }
}
