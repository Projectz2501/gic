<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

class RoleModel extends Model
{
    public const ADMINISTRATOR = 'Administrator';

    protected $table = 'role';
    protected $primaryKey = 'role_id';
    protected $allowedFields = ['name'];

    public function saveWithResources(?int $roleId, string $name, array $resourceIds): bool
    {
        if (! $this->db->transBegin()) {
            return false;
        }

        try {
            $saved = $roleId === null ? $this->insert(['name' => $name]) : $this->update($roleId, ['name' => $name]);
            if ($saved === false) {
                $this->db->transRollback();

                return false;
            }

            $roleId ??= (int) $saved;
            $this->db->table('role_resource')->where('role_id', $roleId)->delete();
            if ($resourceIds !== []) {
                $grants = array_map(static fn (int $resourceId): array => [
                    'role_id' => $roleId,
                    'resource_id' => $resourceId,
                ], $resourceIds);
                $this->db->table('role_resource')->insertBatch($grants);
            }
            if (! $this->db->transStatus()) {
                $this->db->transRollback();

                return false;
            }

            return $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
