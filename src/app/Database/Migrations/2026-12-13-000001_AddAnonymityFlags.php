<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddAnonymityFlags extends Migration
{
    protected $DBGroup = 'default';

    private const TABLES = ['content', 'article'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! $this->db->fieldExists('is_anonymous', $table) && ! $this->forge->addColumn($table, [
                'is_anonymous' => ['type' => 'TINYINT', 'null' => false, 'default' => 0],
            ])) {
                throw new RuntimeException('Could not add the is_anonymous column to ' . $table . '.');
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if ($this->db->fieldExists('is_anonymous', $table) && ! $this->forge->dropColumn($table, 'is_anonymous')) {
                throw new RuntimeException('Could not drop the is_anonymous column from ' . $table . '.');
            }
        }
    }
}
