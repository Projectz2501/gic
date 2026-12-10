<?php

namespace App\Database\Migrations;

use App\Database\Seeds\UserAdministration;
use CodeIgniter\Database\Migration;
use Config\Administration;
use Config\Database;
use RuntimeException;

class GroupRoleResources extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        if (! $this->db->fieldExists('module', 'resource') && ! $this->forge->addColumn('resource', [
            'module' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true, 'after' => 'name'],
        ])) {
            throw new RuntimeException('Could not add the resource module column.');
        }

        if ($this->db->query(<<<'SQL'
            UPDATE resource
            SET module = UPPER(CASE WHEN LOCATE('_', code) > 0
                THEN LEFT(code, CHAR_LENGTH(code) - CHAR_LENGTH(SUBSTRING_INDEX(code, '_', -1)) - 1)
                ELSE code END)
            WHERE module IS NULL
            SQL) === false) {
            throw new RuntimeException('Could not backfill resource modules.');
        }

        $this->renameResource('USER_DEL', 'USER_DELETE');

        if (! $this->forge->modifyColumn('resource', [
            'module' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => false],
        ])) {
            throw new RuntimeException('Could not require a module on every resource.');
        }

        $administrator = $this->db->table('user')
            ->join('role', 'role.role_id = user.role_id')
            ->join('status AS user_status', 'user_status.status_id = user.status_id')
            ->join('status AS role_status', 'role_status.status_id = role.status_id')
            ->where([
                'role.name'        => Administration::ROLE_NAME,
                'user_status.code' => ST_ACTIVE,
                'role_status.code' => ST_ACTIVE,
            ])
            ->countAllResults();
        if ($administrator > 0) {
            (new UserAdministration(config(Database::class), $this->db))->run();
        }
    }

    public function down(): void
    {
        $this->renameResource('USER_DELETE', 'USER_DEL');
        if (! $this->forge->dropColumn('resource', 'module')) {
            throw new RuntimeException('Could not drop the resource module column.');
        }
    }

    private function renameResource(string $from, string $to): void
    {
        $resources = $this->db->table('resource');
        $count = $resources->where('code', $from)->countAllResults();
        if ($count === 0) {
            return;
        }

        if ($count !== 1 || $resources->where('code', $to)->countAllResults() !== 0) {
            throw new RuntimeException('Conflicting resource codes for ' . $from . ' and ' . $to . '.');
        }

        // Preserve the resource ID and all entries in role_resource.
        if (! $resources->where('code', $from)->update(['code' => $to])) {
            throw new RuntimeException('Could not rename resource ' . $from . '.');
        }
    }
}
