<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class UserAdministration extends Seeder
{
    private const RESOURCES = [
        'USER_LIST' => 'List users',
        'USER_VIEW' => 'View users',
        'USER_ADD'  => 'Add users',
        'USER_EDIT' => 'Edit users',
        'USER_DEL'  => 'Delete users',
    ];

    public function run(): void
    {
        $lockName = 'gic-users-rbac-' . sha1($this->db->getDatabase());
        $lock = $this->db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->getRowArray();
        if ((int) $lock['acquired'] !== 1) {
            throw new RuntimeException('Another user administration seed is in progress.');
        }

        try {
            if (! $this->db->transBegin()) {
                throw new RuntimeException('Could not start the user administration seed transaction.');
            }

            try {
                $this->grantResources();
                if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                    throw new RuntimeException('Could not commit user administration permissions.');
                }
            } catch (Throwable $exception) {
                $this->db->transRollback();
                throw $exception;
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    private function grantResources(): void
    {
        $status = $this->oneRecord('status', ['code' => ST_ACTIVE]);
        $role = $this->oneRecord('role', ['name' => 'ADMINISTRATOR', 'status_id' => $status['status_id']]);
        $actor = $this->db->table('user')
            ->select('user_id')
            ->where(['role_id' => $role['role_id'], 'status_id' => $status['status_id']])
            ->orderBy('user_id')
            ->limit(1)
            ->get()
            ->getRowArray();
        if ($actor === null) {
            throw new RuntimeException('User administration seeding requires an active administrator for audit records.');
        }

        foreach (self::RESOURCES as $code => $name) {
            $resource = $this->oneRecord('resource', ['code' => $code], false);
            if ($resource === null) {
                if (! $this->db->table('resource')->insert([
                    'code'       => $code,
                    'name'       => $name,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $actor['user_id'],
                    'status_id'  => $status['status_id'],
                ])) {
                    throw new RuntimeException('Could not add user administration resource ' . $code . '.');
                }

                $resourceId = $this->db->insertID();
            } else {
                $resourceId = $resource['resource_id'];
            }

            $grant = ['role_id' => $role['role_id'], 'resource_id' => $resourceId];
            $grants = $this->db->table('role_resource');
            if ($grants->where($grant)->countAllResults() === 0 && ! $grants->insert($grant)) {
                throw new RuntimeException('Could not grant user administration resource ' . $code . '.');
            }
        }
    }

    private function oneRecord(string $table, array $where, bool $required = true): ?array
    {
        $matches = $this->db->table($table)->where($where)->limit(2)->get()->getResultArray();
        if (count($matches) > 1 || ($required && $matches === [])) {
            throw new RuntimeException('Could not identify one matching row in ' . $table . '.');
        }

        return $matches[0] ?? null;
    }
}
