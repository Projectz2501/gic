<?php

namespace App\Database\Migrations;

use App\Database\Seeds\UserAdministration;
use CodeIgniter\Database\Migration;
use Config\Database;
use RuntimeException;

class AddContentArchive extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        // Existing archived versions were approved before they were archived.
        if (! $this->db->fieldExists('archived_unreviewed', 'content_version')
            && ! $this->forge->addColumn('content_version', [
                'archived_unreviewed' => ['type' => 'TINYINT', 'null' => false, 'default' => 0, 'after' => 'status_before_report_id'],
            ])) {
            throw new RuntimeException('Could not mark superseded submissions.');
        }

        // Empty installations register the profile when the administrator is seeded.
        if ($this->db->table('user')->countAllResults() > 0) {
            (new UserAdministration(config(Database::class), $this->db))->run(archiveOnly: true);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Removing the archive flag would make unreviewed submissions publishable.');
    }
}
