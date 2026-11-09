<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAccessControl extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $foreignId = ['type' => 'INT', 'unsigned' => true];

        $this->forge->addField(['role_id' => $id, 'name' => ['type' => 'VARCHAR', 'constraint' => 100]]);
        $this->forge->addPrimaryKey('role_id');
        $this->forge->addUniqueKey('name', 'uq_role_name');
        $this->forge->createTable('role', true);

        $resource = $this->db->escapeIdentifiers($this->db->prefixTable('resource'));
        $this->db->query("CREATE TABLE IF NOT EXISTS {$resource} (
            resource_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            description VARCHAR(255) NOT NULL,
            UNIQUE KEY uq_resource_code (code),
            CONSTRAINT chk_resource_code CHECK (
                REGEXP_LIKE(code, '^[A-Z]', 'c') AND NOT REGEXP_LIKE(code, '[^A-Z0-9_]', 'c')
            )
        ) ENGINE=InnoDB");

        $this->forge->addField(['role_id' => $foreignId, 'resource_id' => $foreignId]);
        $this->forge->addPrimaryKey(['role_id', 'resource_id']);
        $this->forge->addForeignKey('role_id', 'role', 'role_id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('resource_id', 'resource', 'resource_id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('role_resource', true);

        if (! $this->db->fieldExists('role_id', 'user')) {
            $user = $this->db->escapeIdentifiers($this->db->prefixTable('user'));
            $role = $this->db->escapeIdentifiers($this->db->prefixTable('role'));
            $this->db->query("ALTER TABLE {$user}
                ADD COLUMN role_id INT UNSIGNED NULL,
                ADD CONSTRAINT fk_user_role FOREIGN KEY (role_id) REFERENCES {$role} (role_id) ON DELETE SET NULL");
        }

        $this->db->table('role')->upsert(['name' => 'Administrator']);
        $this->db->table('resource')->upsertBatch([
            ['code' => 'USERS_VIEW', 'description' => 'View the user directory and account details.'],
            ['code' => 'ACCESS_MANAGE', 'description' => 'View users, manage roles, grant permissions, and assign roles to users.'],
        ]);

        $admin = $this->db->table('role')->where('name', 'Administrator')->get()->getRowArray();
        $resources = $this->db->table('resource')->select('resource_id')
            ->whereIn('code', ['USERS_VIEW', 'ACCESS_MANAGE'])->get()->getResultArray();
        $grants = array_map(static fn (array $resource): array => [
            'role_id' => $admin['role_id'],
            'resource_id' => $resource['resource_id'],
        ], $resources);
        $this->db->table('role_resource')->upsertBatch($grants);
    }

    public function down()
    {
        $this->forge->dropForeignKey('user', 'fk_user_role');
        $this->forge->dropColumn('user', 'role_id');
        $this->forge->dropTable('role_resource');
        $this->forge->dropTable('resource');
        $this->forge->dropTable('role');
    }
}
