<?php

namespace App\Commands;

use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CreateUser extends BaseCommand
{
    protected $group = 'Authentication';
    protected $name = 'auth:create-user';
    protected $description = 'Create a user with a generated password.';
    protected $usage = 'auth:create-user "Full Name" email@example.com';

    public function run(array $params): int
    {
        if (count($params) !== 2) {
            CLI::error('Usage: php spark ' . $this->usage);

            return EXIT_ERROR;
        }

        $name = trim($params[0]);
        $email = strtolower(trim($params[1]));
        $users = model(UserModel::class);

        if ($users->where('email', $email)->first() !== null) {
            CLI::error('A user with that email already exists.');

            return EXIT_ERROR;
        }

        $password = bin2hex(random_bytes(16));
        $userId = $users->insert([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
        ]);

        if ($userId === false) {
            $errors = $users->errors();
            CLI::error($errors === [] ? 'Could not create the user.' : implode(PHP_EOL, $errors));

            return EXIT_ERROR;
        }

        CLI::write('User created: ' . $email);
        CLI::write('Generated password: ' . $password);

        return EXIT_SUCCESS;
    }
}
