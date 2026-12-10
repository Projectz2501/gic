<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class RegisterUserStatuses extends Migration
{
    protected $DBGroup = 'default';

    public function up(): void
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Could not start the status registration transaction.');
        }

        try {
            foreach ([ST_ACTIVE => 'Active', ST_INACTIVE => 'Inactive', ST_DELETED => 'Deleted'] as $code => $name) {
                $count = $this->db->table('status')->where('code', $code)->countAllResults();
                if ($count > 1) {
                    throw new RuntimeException('More than one status uses code ' . $code . '.');
                }

                if ($count === 0 && ! $this->db->table('status')->insert([
                    'code'       => $code,
                    'name'       => $name,
                    'created_at' => date('Y-m-d H:i:s'),
                ])) {
                    throw new RuntimeException('Could not register status ' . $code . '.');
                }
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Could not commit user status registration.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        // Keep shared lookup rows that can predate this migration or be referenced by records.
    }
}
