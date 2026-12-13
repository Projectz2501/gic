<?php

namespace App\Models\Masterdata;

use CodeIgniter\Database\BaseBuilder;
use Config\ContentPayload;

class ContentTypeModel extends TypeModel
{
    public const KEY = 'content_type_id';
    public const RESOURCE = 'MASTERDATA_CONTENT_TYPE';
    public const TEXT_LENGTH = 100;

    private const LOOKUP_PAGE_LENGTH = 20;

    protected $table = 'content_type';
    protected $primaryKey = self::KEY;

    public function selectableType(int $id): ?array
    {
        return $this->selectableTypesQuery()->where('content_type.content_type_id', $id)->get()->getRowArray();
    }

    public function searchSelectableTypes(string $term, int $page): array
    {
        $query = $this->selectableTypesQuery();
        if ($term !== '') {
            $query->groupStart()->like('content_type.name', $term);
            $this->orLikeTranslatedType($query, 'content_type.name', 'contentType', $term);
            $query->groupEnd();
        }

        $rows = $query->orderBy('content_type.name')
            ->orderBy('content_type.content_type_id')
            ->get(self::LOOKUP_PAGE_LENGTH + 1, ($page - 1) * self::LOOKUP_PAGE_LENGTH)
            ->getResultArray();

        return [
            'rows' => array_slice($rows, 0, self::LOOKUP_PAGE_LENGTH),
            'more' => count($rows) > self::LOOKUP_PAGE_LENGTH,
        ];
    }

    private function selectableTypesQuery(): BaseBuilder
    {
        return $this->db->table('content_type')
            ->select('content_type.content_type_id, content_type.name, content_type.code')
            ->join('status', 'status.status_id = content_type.status_id')
            ->where('status.code', ST_ACTIVE)
            ->whereIn('content_type.code', array_keys(ContentPayload::FORMATS));
    }
}
