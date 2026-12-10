<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Administration extends BaseConfig
{
    public const ROLE_NAME = 'ADMINISTRATOR';
    public const WRITE_LOCK_PREFIX = 'gic-admin-write-';

    public const RESOURCES = [
        'USER' => [
            'USER_LIST'   => 'List users',
            'USER_VIEW'   => 'View users',
            'USER_ADD'    => 'Add users',
            'USER_EDIT'   => 'Edit users',
            'USER_DELETE' => 'Delete users',
        ],
        'ROLE' => [
            'ROLE_LIST'   => 'List roles',
            'ROLE_VIEW'   => 'View roles',
            'ROLE_ADD'    => 'Add roles',
            'ROLE_EDIT'   => 'Edit roles',
            'ROLE_DELETE' => 'Delete roles',
        ],
    ];
}
