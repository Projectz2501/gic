<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Administration;
use RuntimeException;
use Throwable;

class Masterdata extends Seeder
{
    private const DEFAULTS = [
        'content_type' => [
            'VIDEO' => 'Video',
            'IMAGE' => 'Image',
            'TEXT'  => 'Text',
            'AUDIO' => 'Audio',
        ],
        'report_type' => [
            'AI_REVIEW'              => 'AI Review',
            'CONTENT_MANAGER_REVIEW' => 'Content Manager Review',
            'READER_REPORT'          => 'Reader Report',
        ],
    ];

    public function run(): void
    {
        $key = Administration::WRITE_LOCK_PREFIX . sha1($this->db->getDatabase());
        $lock = $this->db->query('SELECT GET_LOCK(?, 10) AS acquired', [$key]);
        if ($lock === false || (int) $lock->getRowArray()['acquired'] !== 1) {
            throw new RuntimeException('Another administration write is in progress.');
        }

        try {
            if (! $this->db->transBegin()) {
                throw new RuntimeException('Could not start the Masterdata seed transaction.');
            }

            try {
                $this->insertDefaults();
                if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                    throw new RuntimeException('Could not commit the Masterdata seed.');
                }
            } catch (Throwable $exception) {
                $this->db->transRollback();
                throw $exception;
            }
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$key]);
        }
    }

    private function insertDefaults(): void
    {
        $statuses = $this->db->table('status')->select('status_id')->where('code', ST_ACTIVE)->limit(2)->get()->getResultArray();
        if (count($statuses) !== 1) {
            throw new RuntimeException('Masterdata seeding requires one ACTIVE status.');
        }

        $statusId = (int) $statuses[0]['status_id'];
        $actor = $this->db->table('user')
            ->select('user.user_id')
            ->join('role', 'role.role_id = user.role_id')
            ->where([
                'role.name'      => Administration::ROLE_NAME,
                'role.status_id' => $statusId,
                'user.status_id' => $statusId,
            ])
            ->orderBy('user.user_id')
            ->limit(1)
            ->get()
            ->getRowArray();
        if ($actor === null) {
            throw new RuntimeException('Masterdata seeding requires an active administrator for audit records.');
        }

        $audit = ['status_id' => $statusId, 'created_by' => (int) $actor['user_id'], 'created_at' => date('Y-m-d H:i:s')];
        foreach (self::DEFAULTS as $table => $records) {
            foreach ($records as $code => $name) {
                $builder = $this->db->table($table);
                if ($builder->where('code', $code)->countAllResults() === 0
                    && ! $builder->insert(['code' => $code, 'name' => $name] + $audit)) {
                    throw new RuntimeException('Could not create the initial Masterdata value ' . $code . '.');
                }
            }
        }
    }
}
