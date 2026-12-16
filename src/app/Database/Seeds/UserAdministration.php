<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Administration;
use RuntimeException;
use Throwable;

class UserAdministration extends Seeder
{
    public function run(bool $archiveOnly = false): void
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
                $this->grantResources($archiveOnly);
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

    private function grantResources(bool $archiveOnly): void
    {
        $status = $this->oneRecord('status', ['code' => ST_ACTIVE]);
        $role = $this->oneRecord('role', ['name' => Administration::ROLE_NAME, 'status_id' => $status['status_id']]);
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

        foreach (Administration::RESOURCES as $module => $resources) {
            if ($archiveOnly && $module !== 'ARCHIVE') {
                continue;
            }
            $this->grantModule($module, $resources, (int) $role['role_id'], (int) $status['status_id'], (int) $actor['user_id']);
        }
        $this->createArchivist((int) $status['status_id'], (int) $actor['user_id']);
    }

    private function createArchivist(int $statusId, int $actorId): void
    {
        // A subsequent seed must respect changes to the role made in the administration UI.
        if ($this->oneRecord('role', ['name' => Administration::ARCHIVIST_ROLE], false) !== null) {
            return;
        }

        if (! $this->db->table('role')->insert([
            'name' => Administration::ARCHIVIST_ROLE, 'status_id' => $statusId,
            'created_at' => date('Y-m-d H:i:s'), 'created_by' => $actorId,
        ])) {
            throw new RuntimeException('Could not create the archivist role.');
        }

        $roleId = $this->db->insertID();
        foreach (Administration::ARCHIVIST_GRANTS as $code) {
            $resource = $this->oneRecord('resource', ['code' => $code, 'status_id' => $statusId]);
            if (! $this->db->table('role_resource')->insert(['role_id' => $roleId, 'resource_id' => $resource['resource_id']])) {
                throw new RuntimeException('Could not grant archivist resource ' . $code . '.');
            }
        }
    }

    private function grantModule(string $module, array $resources, int $roleId, int $statusId, int $actorId): void
    {
        foreach ($resources as $code => $name) {
            $resource = $this->oneRecord('resource', ['code' => $code], false);
            if ($resource === null) {
                if (! $this->db->table('resource')->insert([
                    'code'       => $code,
                    'name'       => $name,
                    'module'     => $module,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $actorId,
                    'status_id'  => $statusId,
                ])) {
                    throw new RuntimeException('Could not add user administration resource ' . $code . '.');
                }

                $resourceId = $this->db->insertID();
            } else {
                $resourceId = $resource['resource_id'];
            }

            $grant = ['role_id' => $roleId, 'resource_id' => $resourceId];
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
