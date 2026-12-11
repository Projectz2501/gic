<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use Config\Administration;
use Config\User;
use RuntimeException;
use Throwable;

class DemoAdministrators extends Seeder
{
    public function run(): void
    {
        if (! is_cli() || ENVIRONMENT !== 'development') {
            throw new RuntimeException('Demo administrators can only be seeded from the development CLI.');
        }

        $lockName = 'gic-demo-' . sha1($this->db->getDatabase());
        $lock = $this->db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->getRowArray();
        if ((int) $lock['acquired'] !== 1) {
            throw new RuntimeException('Another demo seed is in progress.');
        }

        try {
            if ($this->db->table('user')->countAll() !== 0) {
                throw new RuntimeException('Demo seeding requires an empty user table. Existing accounts were preserved.');
            }

            $passwords = [
                'demo-admin'   => bin2hex(random_bytes(16)),
                'demo-admin-2' => bin2hex(random_bytes(16)),
            ];

            if (! $this->db->transBegin()) {
                throw new RuntimeException('Could not start the demo seed transaction.');
            }

            try {
                $this->createAccounts($passwords);
                $this->call(UserAdministration::class);
                $this->call(Masterdata::class);
                if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                    throw new RuntimeException('Could not commit the demo accounts.');
                }
            } catch (Throwable $exception) {
                $this->db->transRollback();
                throw $exception;
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        CLI::write('Local administrator credentials');
        foreach ($passwords as $username => $password) {
            CLI::write($username . ' ' . $password);
        }
    }

    private function createAccounts(array $passwords): void
    {
        $now = date('Y-m-d H:i:s');
        $statuses = $this->db->table('status')->where('code', ST_ACTIVE)->limit(2)->get()->getResultArray();
        if (count($statuses) > 1) {
            throw new RuntimeException('More than one ACTIVE status exists.');
        }
        $statusId = isset($statuses[0])
            ? (int) $statuses[0]['status_id']
            : $this->insert('status', ['code' => ST_ACTIVE, 'name' => 'Active', 'created_at' => $now]);

        // The user table is empty. The first demo account owns the initial audit records.
        $creatorId = 1;
        $audit = ['created_at' => $now, 'created_by' => $creatorId, 'status_id' => $statusId];

        // The first user needs a role, and that role needs the user as its creator.
        // Defer this single insert on this connection. The transaction only commits
        // after the matching user is inserted with foreign-key checks enabled.
        if ($this->db->query('SET SESSION FOREIGN_KEY_CHECKS = 0') === false) {
            throw new RuntimeException('Could not defer the initial role audit reference.');
        }
        try {
            $roleId = $this->insert('role', ['name' => Administration::ROLE_NAME] + $audit);
        } finally {
            if ($this->db->query('SET SESSION FOREIGN_KEY_CHECKS = 1') === false) {
                throw new RuntimeException('Could not restore foreign-key checks.');
            }
        }

        $this->insert('user', [
            'user_id'  => $creatorId,
            'username' => 'demo-admin',
            'name'     => 'Demo Administrator',
            'email'    => 'demo-admin@example.test',
            'password' => password_hash($passwords['demo-admin'], User::PASSWORD_ALGORITHM),
            'role_id'  => $roleId,
        ] + $audit);
        $this->insert('user', [
            'username' => 'demo-admin-2',
            'name'     => 'Demo Administrator 2',
            'email'    => 'demo-admin-2@example.test',
            'password' => password_hash($passwords['demo-admin-2'], User::PASSWORD_ALGORITHM),
            'role_id'  => $roleId,
        ] + $audit);

        $resourceId = $this->insert('resource', [
            'code' => 'DASHBOARD_VIEW',
            'name' => 'View dashboard',
            'module' => 'DASHBOARD',
        ] + $audit);
        $this->insert('role_resource', ['role_id' => $roleId, 'resource_id' => $resourceId]);
    }

    private function insert(string $table, array $row): int
    {
        if (! $this->db->table($table)->insert($row)) {
            throw new RuntimeException('Could not insert a demo record into ' . $table . '.');
        }

        return (int) $this->db->insertID();
    }
}
