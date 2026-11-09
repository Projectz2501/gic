<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    public const USERNAME_RULES = 'alpha_dash|max_length[100]';

    protected $table = 'user';
    protected $primaryKey = 'user_id';
    protected $allowedFields = ['name', 'email', 'username', 'password', 'role_id', 'created_by', 'updated_by'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'email' => 'required|valid_email|max_length[100]',
        'username' => 'permit_empty|' . self::USERNAME_RULES,
        'password' => 'required|max_length[255]',
    ];

    public function createAccount(array $account, #[\SensitiveParameter] string $password): int|string|false
    {
        $account['password'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        return $this->insert($account);
    }
}
