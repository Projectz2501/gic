<?php

namespace App\Commands;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class GrantAdministrator extends BaseCommand
{
    protected $group = 'Authentication';
    protected $name = 'auth:grant-admin';
    protected $description = 'Assign the Administrator role to an existing account.';
    protected $usage = 'auth:grant-admin username-or-email';

    public function run(array $params): int
    {
        if (count($params) !== 1 || ! isset($params[0])) {
            CLI::error('Usage: php spark ' . $this->usage);

            return EXIT_ERROR;
        }

        $identifier = strtolower(trim($params[0]));
        $field = str_contains($identifier, '@') ? 'email' : 'username';
        $users = model(UserModel::class);
        $user = $users->select('user_id, role_id')->where($field, $identifier)->first();
        $admin = model(RoleModel::class)->where('name', RoleModel::ADMINISTRATOR)->first();
        if ($user === null || $admin === null) {
            CLI::error('The account or Administrator role was not found.');

            return EXIT_ERROR;
        }

        if ((int) $user['role_id'] !== (int) $admin['role_id']
            && ! $users->update($user['user_id'], ['role_id' => $admin['role_id'], 'updated_by' => null])
        ) {
            CLI::error('The Administrator role could not be assigned.');

            return EXIT_ERROR;
        }

        CLI::write('Administrator access granted.');

        return EXIT_SUCCESS;
    }
}
