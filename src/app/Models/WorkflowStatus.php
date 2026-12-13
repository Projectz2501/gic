<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;

final class WorkflowStatus
{
    public static function id(BaseConnection $db, string $group, string $code): ?int
    {
        $statuses = self::ids($db, $group, [$code]);

        return $statuses[$code] ?? null;
    }

    public static function ids(BaseConnection $db, string $group, array $codes): array
    {
        $rows = $db->table('group_status')->select('status.code, status.status_id')
            ->join('group_status_status', 'group_status_status.group_status_id = group_status.group_status_id')
            ->join('status', 'status.status_id = group_status_status.status_id')
            ->where('group_status.name', $group)->whereIn('status.code', $codes)->get()->getResultArray();

        return count($rows) === count($codes) && count(array_unique(array_column($rows, 'code'))) === count($codes)
            ? array_map('intval', array_column($rows, 'status_id', 'code'))
            : [];
    }
}
