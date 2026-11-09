<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserDeletion extends Migration
{
    public function up()
    {
        $this->forge->addColumn('user', ['deleted_at' => ['type' => 'DATETIME', 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('user', 'deleted_at');
    }
}
