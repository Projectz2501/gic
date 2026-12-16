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
    private const PASSWORD = '123';

    private const CONTENT_RESOURCES = [
        'CONTENT_LIST',
        'CONTENT_VIEW',
        'CONTENT_ADD',
        'CONTENT_EDIT',
        'CONTENT_VERSION_LIST',
        'CONTENT_VERSION_VIEW',
        'CONTENT_VERSION_ADD',
        'CONTENT_VERSION_EDIT',
    ];

    private const EXAMPLES = [
        'Jornalista' => [
            'username'  => 'joao.silva',
            'name'      => 'João Silva',
            'resources' => [...self::CONTENT_RESOURCES, 'ARTICLE_LIST', 'ARTICLE_VIEW', 'ARTICLE_ADD', 'ARTICLE_EDIT'],
        ],
        'Gestor Multimédia' => [
            'username'  => 'marta.ferreira',
            'name'      => 'Marta Ferreira',
            'resources' => [...self::CONTENT_RESOURCES, 'CONTENT_ACCESS_ALL'],
        ],
        'Agência Noticiosa' => [
            'username'  => 'ines.costa',
            'name'      => 'Inês Costa',
            'resources' => ['CONTENT_VIEW', 'CONTENT_ADD', 'CONTENT_VERSION_LIST', 'CONTENT_VERSION_VIEW', 'CONTENT_VERSION_ADD'],
        ],
        'Editor de Multimédia' => [
            'username'  => 'tiago.pereira',
            'name'      => 'Tiago Pereira',
            'resources' => [...self::CONTENT_RESOURCES, 'CONTENT_ACCESS_ALL'],
        ],
        'Editor Responsável' => [
            'username'  => 'ana.santos',
            'name'      => 'Ana Santos',
            'resources' => ['ARTICLE_LIST', 'ARTICLE_VIEW', 'ARTICLE_ADD', 'ARTICLE_EDIT'],
        ],
        'Equipa de Verificação' => [
            'username'  => 'rita.almeida',
            'name'      => 'Rita Almeida',
            'resources' => [
                'CONTENT_LIST', 'CONTENT_VIEW', 'CONTENT_VERSION_LIST', 'CONTENT_VERSION_VIEW', 'CONTENT_ACCESS_ALL',
                'ARTICLE_LIST', 'ARTICLE_VIEW', 'REVIEW_CONTENT', 'REVIEW_ARTICLES', 'REPORT_CONTENT', 'REPORT_ARTICLES',
            ],
        ],
        'Gestor de Sistema' => [
            'username'  => 'pedro.rodrigues',
            'name'      => 'Pedro Rodrigues',
            'resources' => [
                'CONTENT_LIST', 'CONTENT_VIEW', 'CONTENT_VERSION_LIST', 'CONTENT_VERSION_VIEW', 'CONTENT_ACCESS_ALL',
                'ARTICLE_LIST', 'ARTICLE_VIEW',
            ],
        ],
    ];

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
                CLI::write('Demo accounts skipped because the user table already contains records.');

                return;
            }

            if (! $this->db->transBegin()) {
                throw new RuntimeException('Could not start the demo seed transaction.');
            }

            try {
                $audit = $this->createAdministrator();
                $this->call(UserAdministration::class);
                $this->call(Masterdata::class);
                $this->createExamples($audit);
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

        CLI::write('Local demo accounts created. Initial password: ' . self::PASSWORD);
    }

    private function createAdministrator(): array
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
            'password' => password_hash(self::PASSWORD, User::PASSWORD_ALGORITHM),
            'role_id'  => $roleId,
        ] + $audit);

        $resourceId = $this->insert('resource', [
            'code' => 'DASHBOARD_VIEW',
            'name' => 'View dashboard',
            'module' => 'DASHBOARD',
        ] + $audit);
        $this->insert('role_resource', ['role_id' => $roleId, 'resource_id' => $resourceId]);

        return $audit;
    }

    private function createExamples(array $audit): void
    {
        $resources = $this->db->table('resource')->select('code, resource_id')->get()->getResultArray();
        $resourceIds = array_column($resources, 'resource_id', 'code');

        foreach (self::EXAMPLES as $role => $example) {
            $roleId = $this->insert('role', ['name' => $role] + $audit);
            $this->insert('user', [
                'username' => $example['username'],
                'name'     => $example['name'],
                'email'    => $example['username'] . '@example.test',
                'password' => password_hash(self::PASSWORD, User::PASSWORD_ALGORITHM),
                'role_id'  => $roleId,
            ] + $audit);

            foreach (['DASHBOARD_VIEW', ...$example['resources']] as $code) {
                $resourceId = $resourceIds[$code] ?? throw new RuntimeException('Missing demo resource ' . $code . '.');
                $this->insert('role_resource', ['role_id' => $roleId, 'resource_id' => $resourceId]);
            }
        }
    }

    private function insert(string $table, array $row): int
    {
        if (! $this->db->table($table)->insert($row)) {
            throw new RuntimeException('Could not insert a demo record into ' . $table . '.');
        }

        return (int) $this->db->insertID();
    }
}
