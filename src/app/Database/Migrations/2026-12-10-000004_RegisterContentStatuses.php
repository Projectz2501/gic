<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class RegisterContentStatuses extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Could not start the content status registration.');
        }

        try {
            $groupId = $this->findOrInsert('group_status', 'group_status_id', ['name' => 'content']);
            foreach ([
                ST_SUBMITTED => 'Submitted',
                ST_IN_REVIEW => 'In review',
                ST_REJECTED  => 'Rejected',
                ST_APPROVED  => 'Approved',
            ] as $code => $name) {
                $statusId = $this->findOrInsert('status', 'status_id', ['code' => $code], ['name' => $name]);
                $link = ['group_status_id' => $groupId, 'status_id' => $statusId];
                $links = $this->db->table('group_status_status');
                if ($links->where($link)->countAllResults() === 0 && ! $links->insert($link)) {
                    throw new RuntimeException('Could not assign a status to the content group.');
                }
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Could not commit the content status registration.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        // Preserve statuses and group memberships that may already be referenced by records.
    }

    private function findOrInsert(string $table, string $key, array $identity, array $defaults = []): int
    {
        $rows = $this->db->table($table)->select($key)->where($identity)->limit(2)->get()->getResultArray();
        if (count($rows) > 1) {
            throw new RuntimeException('More than one row matches a content status lookup.');
        }

        if ($rows !== []) {
            return (int) $rows[0][$key];
        }

        if (! $this->db->table($table)->insert($identity + $defaults + ['created_at' => date('Y-m-d H:i:s')])) {
            throw new RuntimeException('Could not insert a content status lookup.');
        }

        return (int) $this->db->insertID();
    }
}
