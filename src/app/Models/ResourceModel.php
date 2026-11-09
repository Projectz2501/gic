<?php

namespace App\Models;

use CodeIgniter\Model;

class ResourceModel extends Model
{
    public const USER_VIEW = 'USER_VIEW';
    public const USER_ADD = 'USER_ADD';
    public const USER_EDIT = 'USER_EDIT';
    public const USER_DELETE = 'USER_DELETE';
    public const USER_ASSIGN_ROLE = 'USER_ASSIGN_ROLE';
    public const ROLE_VIEW = 'ROLE_VIEW';
    public const ROLE_ADD = 'ROLE_ADD';
    public const ROLE_EDIT = 'ROLE_EDIT';

    protected $table = 'resource';
    protected $primaryKey = 'resource_id';

    public function grantsByRole(): array
    {
        $grants = [];
        foreach ($this->db->table('role_resource')->get()->getResultArray() as $grant) {
            $grants[$grant['role_id']][] = (int) $grant['resource_id'];
        }

        return $grants;
    }
}
