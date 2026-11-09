<?php

namespace App\Models;

use CodeIgniter\Model;

class ResourceModel extends Model
{
    public const USERS_VIEW = 'USERS_VIEW';
    public const ACCESS_MANAGE = 'ACCESS_MANAGE';

    protected $table = 'resource';
    protected $primaryKey = 'resource_id';
}
