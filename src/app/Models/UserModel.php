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
    protected $useSoftDeletes = true;
    protected $validationRules = [
        'name' => 'required|max_length[100]',
        'email' => 'required|valid_email|max_length[100]',
        'username' => 'permit_empty|' . self::USERNAME_RULES,
        'password' => 'required|max_length[255]',
    ];

    public function createAccount(array $account, #[\SensitiveParameter] string $password): int|string|false
    {
        $account['password'] = $this->hashPassword($password);

        return $this->insert($account);
    }

    public function updateAccount(int $userId, array $account, #[\SensitiveParameter] ?string $password, ?int $roleId): bool
    {
        if ($password !== null) {
            $account['password'] = $this->hashPassword($password);
        }

        return $this->where('deleted_at', null)->where('role_id', $roleId)->update($userId, $account);
    }

    public function deleteAccount(int $userId, int $actorId, ?int $roleId): bool
    {
        $this->builder()->set('updated_by', $actorId)->where('role_id', $roleId);

        return $this->delete($userId);
    }

    private function hashPassword(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
