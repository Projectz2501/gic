<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class IndividualizeResources extends Migration
{
    private const RESOURCES = [
        'USER_VIEW' => 'View the user directory and account details.',
        'USER_ADD' => 'Create user accounts.',
        'USER_EDIT' => 'Edit user details and passwords.',
        'USER_DELETE' => 'Delete user accounts.',
        'USER_ASSIGN_ROLE' => 'Assign or remove a user role.',
        'ROLE_VIEW' => 'View roles and their resource grants.',
        'ROLE_ADD' => 'Create roles and select their resource grants.',
        'ROLE_EDIT' => 'Edit roles and their resource grants.',
    ];

    public function up()
    {
        if (! $this->db->fieldExists('module', 'resource')) {
            $this->forge->addColumn('resource', [
                'module' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'GENERAL'],
            ]);
        }

        $this->db->transException(true)->transStart();
        $this->db->table('resource')->where('module', 'GENERAL')
            ->set('module', "SUBSTRING_INDEX(code, '_', 1)", false)->update();
        $this->register(self::RESOURCES);
        $this->grant($this->rolesWith(['USERS_VIEW']), ['USER_VIEW']);
        $this->grant($this->rolesWith(['ACCESS_MANAGE']), array_keys(self::RESOURCES));
        $this->db->table('resource')->whereIn('code', ['USERS_VIEW', 'ACCESS_MANAGE'])->delete();
        $this->db->transComplete();
    }

    public function down()
    {
        $this->db->transException(true)->transStart();
        $this->register([
            'USERS_VIEW' => 'View the user directory and account details.',
            'ACCESS_MANAGE' => 'View users, manage roles, grant permissions, and assign roles to users.',
        ]);
        $this->grant($this->rolesWith(['USER_VIEW']), ['USERS_VIEW']);
        $this->grant($this->rolesWith(array_keys(self::RESOURCES)), ['ACCESS_MANAGE']);
        $this->db->table('resource')->whereIn('code', array_keys(self::RESOURCES))->delete();
        $this->db->transComplete();
        $this->forge->dropColumn('resource', 'module');
    }

    private function register(array $resources): void
    {
        $rows = [];
        foreach ($resources as $code => $description) {
            $rows[] = ['code' => $code, 'module' => explode('_', $code, 2)[0], 'description' => $description];
        }
        $this->db->table('resource')->upsertBatch($rows);
    }

    private function rolesWith(array $codes): array
    {
        return $this->db->table('role_resource')->select('role_resource.role_id')
            ->join('resource', 'resource.resource_id = role_resource.resource_id')
            ->whereIn('resource.code', $codes)->groupBy('role_resource.role_id')
            ->having('COUNT(*)', count($codes))->get()->getResultArray();
    }

    private function grant(array $roles, array $codes): void
    {
        $resources = $this->db->table('resource')->select('resource_id')->whereIn('code', $codes)->get()->getResultArray();
        $grants = [];
        foreach ($roles as $role) {
            foreach ($resources as $resource) {
                $grants[] = ['role_id' => $role['role_id'], 'resource_id' => $resource['resource_id']];
            }
        }
        if ($grants !== []) {
            $this->db->table('role_resource')->upsertBatch($grants);
        }
    }
}
