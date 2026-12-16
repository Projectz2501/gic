<?php

namespace App\Models;

use App\Libraries\ContentPayload;
use App\Models\Traits\ContentTransaction;
use App\Models\Traits\Datatables;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class ContentVersionModel extends Model
{
    use ContentTransaction;
    use Datatables;

    public const KEY = 'content_version_id';
    public const FIELD = 'name';

    protected $table = 'content_version';
    protected $primaryKey = self::KEY;
    protected $returnType = 'array';
    protected $allowedFields = [
        'content_id', 'name', 'content', 'filesize', 'status_id', 'created_at', 'created_by',
    ];

    public function workflowStatusId(string $code): ?int
    {
        return WorkflowStatus::id($this->db, 'content_version', $code);
    }

    public function listPage(int $contentId, ?int $ownerId): array
    {
        $this->recordQuery($this->builder(), $contentId, $ownerId);

        return $this->orderBy('content_version.content_version_id')->paginate(self::DATATABLE_PAGE_LENGTH);
    }

    public function tableData(int $contentId, array $request, ?int $ownerId): array
    {
        return $this->dataTablePage(
            $this->recordQuery($this->db->table($this->table), $contentId, $ownerId),
            $request,
            ['content_version.content_version_id', 'content_version.name', 'status.name', 'content_version.created_at'],
            'content_version.content_version_id',
        );
    }

    public function record(int $contentId, int $id, ?int $ownerId, bool $includeMedia = true): ?array
    {
        $query = $this->recordQuery($this->builder(), $contentId, $ownerId);
        if ($includeMedia) {
            $query->select('content_version.content');
        } else {
            // The version page needs media metadata, while the player fetches the bytes separately.
            $query->select("CASE WHEN JSON_VALID(content_version.content)
                THEN JSON_REPLACE(content_version.content, '$.base64', '')
                ELSE content_version.content END AS content", false);
        }

        return $query
            ->select('content_version.filesize, creator.username AS created_by_name')
            ->join('user AS creator', 'creator.user_id = content_version.created_by', 'left')
            ->where('content_version.content_version_id', $id)
            ->get()
            ->getRowArray();
    }

    public function latestFor(int $contentId, ?int $ownerId): ?array
    {
        return $this->recordQuery($this->builder(), $contentId, $ownerId)
            ->select('content_version.content, content_version.filesize')
            ->orderBy('content_version.content_version_id', 'DESC')
            ->get(1)
            ->getRowArray();
    }

    public function append(int $contentId, ?int $ownerId, string $name, ?array $payload, string $typeCode, int $statusId, int $actorId, ?int $sourceId = null): ?string
    {
        return $this->transact(function () use ($contentId, $ownerId, $name, $payload, $typeCode, $statusId, $actorId, $sourceId): ?string {
            $parent = (new ContentModel($this->db))->lockRecord($contentId, $ownerId);
            if ($parent === null) {
                return 'saveFailed';
            }
            if (strtoupper($parent['type_code']) !== $typeCode) {
                return 'typeChanged';
            }

            if ($sourceId !== null) {
                $source = $this->record($contentId, $sourceId, $ownerId);
                if ($source === null) {
                    return 'saveFailed';
                }
                if ($payload === null && ContentPayload::read($source['content'])['type'] !== $typeCode) {
                    return 'payloadRequired';
                }
                if ($source['name'] === $name && ($payload === null || $payload['content'] === $source['content'])) {
                    return 'unchanged';
                }
                $payload ??= ['content' => $source['content'], 'filesize' => $source['filesize']];
            }

            if ($payload === null) {
                return 'payloadRequired';
            }

            return $this->submitRevision($contentId, $name, $payload, $statusId, $actorId);
        });
    }

    // Both revision paths hold the parent content lock until the transaction commits.
    public function submitRevision(int $contentId, string $name, array $payload, int $statusId, int $actorId): ?string
    {
        $statuses = WorkflowStatus::ids($this->db, 'content_version', [ST_SUBMITTED, ST_ARCHIVED]);
        if ($statuses === [] || $statusId !== $statuses[ST_SUBMITTED]) {
            return 'statusUnavailable';
        }

        $now = date('Y-m-d H:i:s');
        if (! $this->db->table($this->table)->where(['content_id' => $contentId, 'status_id' => $statusId])->update([
            'status_id'           => $statuses[ST_ARCHIVED],
            'archived_unreviewed' => 1,
            'updated_at'          => $now,
            'updated_by'          => $actorId,
        ])) {
            return 'saveFailed';
        }

        $saved = $this->insert([
            'content_id' => $contentId,
            'name'       => $name,
            'status_id'  => $statusId,
            'created_at' => $now,
            'created_by' => $actorId,
        ] + $payload);

        return $saved === false ? 'saveFailed' : null;
    }

    private function recordQuery(BaseBuilder $query, int $contentId, ?int $ownerId): BaseBuilder
    {
        if ($ownerId !== null) {
            $query->where('content.created_by', $ownerId);
        }

        return $query
            ->select('content_version.content_version_id, content_version.name, content_version.created_at, status.name AS status_name, status.code AS status_code')
            ->join('content', 'content.content_id = content_version.content_id')
            ->join('status', 'status.status_id = content_version.status_id')
            ->where('content_version.content_id', $contentId);
    }
}
