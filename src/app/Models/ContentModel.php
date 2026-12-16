<?php

namespace App\Models;

use App\Libraries\ContentPayload;
use App\Models\Masterdata\ContentTypeModel;
use App\Models\Traits\ContentTransaction;
use App\Models\Traits\Datatables;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class ContentModel extends Model
{
    use ContentTransaction;
    use Datatables;

    public const KEY = 'content_id';
    public const FIELD = 'name';

    protected $table = 'content';
    protected $primaryKey = self::KEY;
    protected $returnType = 'array';
    protected $allowedFields = [
        'name', 'content_type_id', 'status_id', 'is_anonymous', 'created_at', 'created_by', 'updated_at', 'updated_by',
    ];

    public function listPage(?int $ownerId, bool $activeOnly = false): array
    {
        $this->recordQuery($this->builder(), $ownerId, $activeOnly);

        return $this->orderBy('content.name')->orderBy('content.content_id')->paginate(self::DATATABLE_PAGE_LENGTH);
    }

    public function tableData(array $request, ?int $ownerId, bool $activeOnly = false): array
    {
        $searchColumns = ['content.name', 'content_type.name', 'status.name'];

        return $this->dataTablePage(
            $this->recordQuery($this->db->table($this->table), $ownerId, $activeOnly),
            $request,
            [...$searchColumns, 'content.is_anonymous'],
            'content.content_id',
            $searchColumns,
            ['content_type.name' => 'contentType'],
        );
    }

    public function record(int $id, ?int $ownerId, bool $activeOnly = false): ?array
    {
        return $this->recordQuery($this->builder(), $ownerId, $activeOnly)
            ->select('creator.username AS created_by_name, editor.username AS updated_by_name')
            ->join('user AS creator', 'creator.user_id = content.created_by', 'left')
            ->join('user AS editor', 'editor.user_id = content.updated_by', 'left')
            ->where('content.content_id', $id)
            ->get()
            ->getRowArray();
    }

    public function workflowStatusId(string $code): ?int
    {
        return WorkflowStatus::id($this->db, 'content', $code);
    }

    public function createWithVersion(array $fields, array $payload, string $typeCode, int $actorId): ?string
    {
        return $this->transact(function () use ($fields, $payload, $typeCode, $actorId): ?string {
            $type = (new ContentTypeModel($this->db))->selectableType($fields['content_type_id']);
            if ($type === null || strtoupper($type['code']) !== $typeCode) {
                return 'invalidType';
            }

            $headerStatus = $this->workflowStatusId(ST_ACTIVE);
            $versionStatus = WorkflowStatus::id($this->db, 'content_version', ST_SUBMITTED);
            if ($headerStatus === null || $versionStatus === null) {
                return 'statusUnavailable';
            }
            $audit = ['created_at' => date('Y-m-d H:i:s'), 'created_by' => $actorId];
            $id = $this->insert(['status_id' => $headerStatus] + $fields + $audit);
            if ($id === false) {
                return 'saveFailed';
            }

            $versions = new ContentVersionModel($this->db);
            $saved = $versions->insert($payload + [
                'content_id' => (int) $id,
                'name'       => $fields['name'],
                'status_id'  => $versionStatus,
            ] + $audit);

            return $saved === false ? 'saveFailed' : null;
        });
    }

    public function updateWithVersion(int $id, ?int $ownerId, array $fields, ?array $payload, string $typeCode, ?int $statusId, int $actorId): ?string
    {
        return $this->transact(function () use ($id, $ownerId, $fields, $payload, $typeCode, $statusId, $actorId): ?string {
            $record = $this->lockRecord($id, $ownerId);
            if ($record === null) {
                return 'saveFailed';
            }

            $typeChanged = (int) $record['content_type_id'] !== $fields['content_type_id'];
            if ($typeChanged) {
                $type = (new ContentTypeModel($this->db))->selectableType($fields['content_type_id']);
                if ($type === null || strtoupper($type['code']) !== $typeCode) {
                    return 'invalidType';
                }
            } elseif (strtoupper($record['type_code']) !== $typeCode) {
                return 'invalidType';
            }

            $versions = new ContentVersionModel($this->db);
            $latest = $versions->latestFor($id, $ownerId);

            $anonymityChanged = isset($fields['is_anonymous']) && $fields['is_anonymous'] !== (int) $record['is_anonymous'];
            $versionChanged = $typeChanged || $record['name'] !== $fields['name']
                || ($payload !== null && $payload['content'] !== ($latest['content'] ?? null));

            // A change to anonymity alone does not need a usable version payload.
            if (($versionChanged || ! $anonymityChanged) && $payload === null && ($typeChanged || $latest === null
                || ContentPayload::read($latest['content'])['type'] !== $typeCode)) {
                return 'payloadRequired';
            }

            if (! $versionChanged && ! $anonymityChanged) {
                return 'unchanged';
            }
            if ($versionChanged && $statusId === null) {
                return 'statusUnavailable';
            }

            $now = date('Y-m-d H:i:s');
            if (! $this->update($id, $fields + ['updated_at' => $now, 'updated_by' => $actorId])) {
                return 'saveFailed';
            }
            if (! $versionChanged) {
                return null;
            }

            $payload ??= ['content' => $latest['content'], 'filesize' => $latest['filesize']];
            return $versions->submitRevision($id, $fields['name'], $payload, $statusId, $actorId);
        });
    }

    public function lockRecord(int $id, ?int $ownerId, bool $activeOnly = false): ?array
    {
        // Serialize header changes and version inserts for the same parent.
        $sql = 'SELECT content.content_id, content.content_type_id, content.name, content.is_anonymous, content_type.code AS type_code'
            . ' FROM content JOIN content_type ON content_type.content_type_id = content.content_type_id'
            . ' WHERE content.content_id = ?';
        $arguments = [$id];

        if ($activeOnly) {
            $sql .= ' AND content.status_id IN (SELECT status_id FROM status WHERE code = ?)';
            $arguments[] = ST_ACTIVE;
        }

        if ($ownerId !== null) {
            $sql .= ' AND content.created_by = ?';
            $arguments[] = $ownerId;
        }

        $result = $this->db->query($sql . ' FOR UPDATE', $arguments);

        return $result === false ? null : $result->getRowArray();
    }

    private function recordQuery(BaseBuilder $query, ?int $ownerId, bool $activeOnly): BaseBuilder
    {
        if ($activeOnly) {
            $query->where('status.code', ST_ACTIVE);
        }
        if ($ownerId !== null) {
            $query->where('content.created_by', $ownerId);
        }

        return $query
            ->select('content.content_id, content.name, content.content_type_id, content.is_anonymous, content.created_at, content.updated_at, content.created_by')
            ->select('content_type.name AS type_name, content_type.code AS type_code, status.name AS status_name, status.code AS status_code')
            ->join('content_type', 'content_type.content_type_id = content.content_type_id')
            ->join('status', 'status.status_id = content.status_id');
    }
}
