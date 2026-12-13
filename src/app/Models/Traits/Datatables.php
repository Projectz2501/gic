<?php

namespace App\Models\Traits;

use App\Libraries\LocalizedLabels;
use CodeIgniter\Database\BaseBuilder;

trait Datatables
{
    private const DATATABLE_PAGE_LENGTH = 25;
    private const DATATABLE_MAX_LENGTH = 100;

    /**
     * @param array<string, mixed> $request DataTables server-side request
     * @param list<string>         $columns SQL columns in the same order as the data columns
     * @param list<string>|null    $searchColumns Optional subset for the global search
     * @param array<string, string> $typeColumns Reference-type name columns and their language groups
     *
     * The prepared query must include the list scope and return one row per record.
     * Each column and the unique key come from the model.
     */
    private function dataTablePage(
        BaseBuilder $query,
        array $request,
        array $columns,
        string $uniqueKey,
        ?array $searchColumns = null,
        array $typeColumns = [],
    ): array {
        $draw = max(0, $this->dataTableInt($request['draw'] ?? null, 0));
        $start = max(0, $this->dataTableInt($request['start'] ?? null, 0));
        $length = $this->dataTableInt($request['length'] ?? null, self::DATATABLE_PAGE_LENGTH);
        $length = $length === -1
            ? self::DATATABLE_MAX_LENGTH
            : min(self::DATATABLE_MAX_LENGTH, max(1, $length));

        $total = (int) (clone $query)->countAllResults();
        $search = is_array($request['search'] ?? null) ? ($request['search']['value'] ?? null) : null;
        $term = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $filtered = $total;
        $searchColumns ??= $columns;

        if ($term !== '' && $searchColumns !== []) {
            $query->groupStart();
            foreach ($searchColumns as $column) {
                $query->orLike($column, $term);
                if ($column === 'status.name') {
                    $codes = array_keys(LocalizedLabels::searchMatches('status', $term));
                    if ($codes !== []) {
                        $query->orWhereIn('status.code', $codes);
                    }
                }
                if ($column === 'role.name') {
                    $names = LocalizedLabels::searchMatches('role', $term);
                    if ($names !== []) {
                        $query->orWhereIn($column, array_values($names));
                    }
                }
                if (isset($typeColumns[$column])) {
                    $this->orLikeTranslatedType($query, $column, $typeColumns[$column], $term);
                }
            }
            $query->groupEnd();
            $filtered = (int) (clone $query)->countAllResults();
        }

        $rows = [];
        if ($start < $filtered) {
            $this->orderDataTable($query, $request['order'] ?? null, $columns);
            $rows = $query->orderBy($uniqueKey, 'ASC')->get($length, $start)->getResultArray();
        }

        return [
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
        ];
    }

    protected function orLikeTranslatedType(BaseBuilder $query, string $column, string $group, string $term): void
    {
        $codeColumn = substr($column, 0, -strlen('name')) . 'code';
        foreach (LocalizedLabels::searchMatches($group, $term) as $code => $name) {
            $query->orGroupStart()->where($column, $name)->where($codeColumn, $code)->groupEnd();
        }
    }

    private function orderDataTable(BaseBuilder $query, mixed $order, array $columns): void
    {
        $ordered = false;
        foreach (is_array($order) ? array_slice($order, 0, count($columns)) : [] as $sort) {
            if (! is_array($sort)) {
                continue;
            }

            $position = $this->dataTableInt($sort['column'] ?? null, -1);
            $direction = $sort['dir'] ?? null;
            if (isset($columns[$position]) && in_array($direction, ['asc', 'desc'], true)) {
                $query->orderBy($columns[$position], $direction);
                $ordered = true;
            }
        }

        if (! $ordered && isset($columns[0])) {
            $query->orderBy($columns[0], 'ASC');
        }
    }

    private function dataTableInt(mixed $value, int $default): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);

        return $number === false ? $default : $number;
    }
}
