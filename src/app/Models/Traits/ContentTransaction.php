<?php

namespace App\Models\Traits;

use Throwable;

trait ContentTransaction
{
    private function transact(callable $operation): ?string
    {
        if (! $this->db->transBegin()) {
            return 'saveFailed';
        }

        try {
            $error = $operation();
            if ($error !== null || ! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();

                return $error ?? 'saveFailed';
            }

            return null;
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
