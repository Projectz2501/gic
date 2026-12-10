<?php

namespace App\Models;

use App\Models\Traits\Datatables;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use LogicException;

class DefaultModel extends Model
{
    use Datatables;

    public const KEY = '{{PRIMARY_KEY}}';
    public const FIELD = '{{DISPLAY_FIELD}}';

    protected $table = '{{TABLE}}';
    protected $primaryKey = self::KEY;
    protected $returnType = 'array';
    protected $allowedFields = [self::FIELD];

    public function listPage(): array
    {
        $this->recordQuery($this->builder());

        return $this->orderBy(self::FIELD)->orderBy(self::KEY)->paginate(self::DATATABLE_PAGE_LENGTH);
    }

    public function tableData(array $request): array
    {
        return $this->dataTablePage(
            $this->recordQuery($this->db->table($this->table)),
            $request,
            [self::FIELD],
            self::KEY,
        );
    }

    public function record(int $id): ?array
    {
        return $this->recordQuery($this->builder())->where(self::KEY, $id)->get()->getRowArray();
    }

    public function removeRecord(int $id, int $actorId): bool
    {
        // Use the confirmed delete or archive operation and the target module's audit policy.
        throw new LogicException('Configure the target module deletion policy.');
    }

    private function recordQuery(BaseBuilder $query): BaseBuilder
    {
        // Use the same eligible-record scope here and in the module's writes.
        return $query->select([self::KEY, self::FIELD]);
    }
}
