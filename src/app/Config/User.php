<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class User extends BaseConfig
{
    // PHP supplies a fresh random salt for each password hash.
    public const PASSWORD_ALGORITHM = PASSWORD_ARGON2ID;
    public const PASSWORD_MIN_LENGTH = 8;
    public const PASSWORD_MAX_LENGTH = 4096;
}
