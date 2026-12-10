<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'user';
    protected $primaryKey = 'user_id';

    private const ACTIVE = 'ACTIVE';

    public function authenticate(string $username, string $password): ?int
    {
        $matches = $this->builder()
            ->select('user.user_id, user.password, status.code AS status_code')
            ->join('status', 'status.status_id = user.status_id')
            ->where('user.username', $username)
            ->limit(2)
            ->get()
            ->getResultArray();

        // The Workbench model does not declare usernames unique.
        $user = count($matches) === 1 ? $matches[0] : null;

        // Verify a hash even for an unknown username to keep failure handling uniform.
        $hash = $user['password'] ?? '$2y$12$4WN5GajBHZwr.I7ndEBMLeXCGM1AJxNsh2dVrVQp8bOZGFXY.TbsC';
        $verified = password_verify($password, $hash);

        return $verified && $user !== null && $user['status_code'] === self::ACTIVE
            ? (int) $user['user_id']
            : null;
    }

    public function hasResource(int $userId, string $resourceCode): bool
    {
        return $this->builder()
            ->select('resource.resource_id')
            ->join('role', 'role.role_id = user.role_id')
            ->join('role_resource', 'role_resource.role_id = role.role_id')
            ->join('resource', 'resource.resource_id = role_resource.resource_id')
            ->join('status AS user_status', 'user_status.status_id = user.status_id')
            ->join('status AS role_status', 'role_status.status_id = role.status_id')
            ->join('status AS resource_status', 'resource_status.status_id = resource.status_id')
            ->where([
                'user.user_id'           => $userId,
                'resource.code'          => $resourceCode,
                'user_status.code'       => self::ACTIVE,
                'role_status.code'       => self::ACTIVE,
                'resource_status.code'   => self::ACTIVE,
            ])
            ->limit(1)
            ->get()
            ->getRowArray() !== null;
    }
}
