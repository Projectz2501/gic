<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUsernameToUser extends Migration
{
    public function up()
    {
        $table = $this->db->escapeIdentifiers($this->db->prefixTable('user'));
        $this->db->query(
            "ALTER TABLE {$table} ADD COLUMN username VARCHAR(100) NULL, ADD UNIQUE KEY uq_user_username (username)"
        );
    }

    public function down()
    {
        $this->forge->dropColumn('user', 'username');
    }
}
