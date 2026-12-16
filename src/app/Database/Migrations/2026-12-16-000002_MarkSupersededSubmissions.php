<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class MarkSupersededSubmissions extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        // Existing archived versions were archived after approval.
        if (! $this->db->fieldExists('archived_unreviewed', 'content_version')
            && ! $this->forge->addColumn('content_version', [
                'archived_unreviewed' => ['type' => 'TINYINT', 'null' => false, 'default' => 0, 'after' => 'status_before_report_id'],
            ])) {
            throw new RuntimeException('Could not mark superseded submissions.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Removing the archive flag would make unreviewed submissions publishable.');
    }
}
