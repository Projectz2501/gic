<?php

namespace App\Models\Masterdata;

use App\Libraries\LocalizedLabels;
use App\Models\Traits\Datatables;
use App\Models\UserModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Config\Administration;

abstract class TypeModel extends Model
{
    use Datatables;

    public const FIELD = 'name';

    protected $returnType = 'array';
    protected $allowedFields = [
        'name', 'code', 'status_id', 'created_at', 'created_by', 'updated_at', 'updated_by',
    ];

    public function listPage(): array
    {
        $this->recordQuery($this->builder());

        return $this->orderBy($this->table . '.name')
            ->orderBy($this->table . '.' . static::KEY)
            ->paginate(self::DATATABLE_PAGE_LENGTH);
    }

    public function tableData(array $request): array
    {
        return $this->dataTablePage(
            $this->recordQuery($this->db->table($this->table)),
            $request,
            [$this->table . '.name', $this->table . '.code', 'status.name'],
            $this->table . '.' . static::KEY,
            typeColumns: [$this->table . '.name' => $this->table === 'content_type' ? 'contentType' : 'reportType'],
        );
    }

    public function record(int $id): ?array
    {
        $table = $this->table;

        return $this->recordQuery($this->builder())
            ->select('creator.username AS created_by_name, editor.username AS updated_by_name')
            ->join('user AS creator', "creator.user_id = $table.created_by", 'left')
            ->join('user AS editor', "editor.user_id = $table.updated_by", 'left')
            ->where($table . '.' . static::KEY, $id)
            ->get()
            ->getRowArray();
    }

    public function editableStatuses(): array
    {
        $rows = $this->db->table('status')
            ->select('status_id, name, code')
            ->whereIn('code', [ST_ACTIVE, ST_INACTIVE])
            ->orderBy('code')
            ->get()
            ->getResultArray();

        return LocalizedLabels::statusOptions($rows);
    }

    public function saveRecord(?int $id, int $actorId, array $values): ?string
    {
        return $this->write($actorId, $id === null ? 'ADD' : 'EDIT', function () use ($id, $actorId, $values): ?string {
            if ($id !== null) {
                $current = $this->record($id);
                if ($current === null || $current['status_code'] === ST_DELETED) {
                    return 'noLongerEditable';
                }
            }

            $statusId = (int) $values['status_id'];
            if (! array_key_exists($statusId, $this->editableStatuses())) {
                return 'invalidStatus';
            }

            $fields = ['name' => $values['name'], 'code' => $values['code'], 'status_id' => $statusId];
            $timestamp = date('Y-m-d H:i:s');
            if ($id === null) {
                $saved = $this->insert($fields + ['created_at' => $timestamp, 'created_by' => $actorId]) !== false;
            } else {
                $saved = $this->update($id, $fields + ['updated_at' => $timestamp, 'updated_by' => $actorId]);
            }

            return $saved ? null : 'saveFailed';
        });
    }

    public function removeRecord(int $id, int $actorId): ?string
    {
        return $this->write($actorId, 'DELETE', function () use ($id, $actorId): ?string {
            $current = $this->record($id);
            if ($current === null || $current['status_code'] === ST_DELETED) {
                return 'alreadyArchived';
            }

            $statuses = $this->db->table('status')
                ->select('status_id')
                ->where('code', ST_DELETED)
                ->limit(2)
                ->get()
                ->getResultArray();
            if (count($statuses) !== 1) {
                return 'archiveFailed';
            }

            return $this->update($id, [
                'status_id'  => (int) $statuses[0]['status_id'],
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => $actorId,
            ]) ? null : 'archiveFailed';
        });
    }

    private function recordQuery(BaseBuilder $query): BaseBuilder
    {
        $table = $this->table;

        return $query
            ->select([$table . '.' . static::KEY, "$table.name", "$table.code", "$table.status_id", "$table.created_at", "$table.updated_at"])
            ->select('status.name AS status_name, status.code AS status_code')
            ->join('status', "status.status_id = $table.status_id");
    }

    private function write(int $actorId, string $action, callable $operation): ?string
    {
        // Role grants, lookup seeding, and status changes use the same lock as these writes.
        $key = Administration::WRITE_LOCK_PREFIX . sha1($this->db->getDatabase());
        $lock = $this->db->query('SELECT GET_LOCK(?, 5) AS acquired', [$key]);
        if ($lock === false || (int) $lock->getRowArray()['acquired'] !== 1) {
            return 'writeBusy';
        }

        try {
            $users = new UserModel($this->db);
            if (! $users->hasResource($actorId, static::RESOURCE . '_' . $action)) {
                return 'writeDenied';
            }

            return $operation();
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$key]);
        }
    }
}
