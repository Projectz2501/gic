<?php

namespace App\Models;

use App\Libraries\LocalizedLabels;
use App\Models\Traits\Datatables;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Config\Administration;
use Throwable;

class RoleModel extends Model
{
    use Datatables;

    public const KEY = 'role_id';
    public const FIELD = 'name';

    protected $table = 'role';
    protected $primaryKey = self::KEY;
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'status_id', 'created_at', 'created_by', 'updated_at', 'updated_by'];

    public function listPage(): array
    {
        $this->recordQuery($this->builder());

        return $this->orderBy('role.' . self::FIELD)->orderBy('role.' . self::KEY)->paginate(self::DATATABLE_PAGE_LENGTH);
    }

    public function tableData(array $request): array
    {
        return $this->dataTablePage(
            $this->recordQuery($this->db->table($this->table)),
            $request,
            ['role.' . self::FIELD, 'status.name'],
            'role.' . self::KEY,
        );
    }

    public function record(int $id): ?array
    {
        return $this->recordQuery($this->builder())
            ->select('creator.username AS created_by_name, editor.username AS updated_by_name')
            ->join('user AS creator', 'creator.user_id = role.created_by', 'left')
            ->join('user AS editor', 'editor.user_id = role.updated_by', 'left')
            ->where('role.' . self::KEY, $id)
            ->get()
            ->getRowArray();
    }

    public function saveRecord(?int $id, int $actor, string $name, int $statusId, array $selected): ?string
    {
        $permission = $id === null ? 'ROLE_ADD' : 'ROLE_EDIT';

        return $this->write($actor, $permission, function () use ($id, $actor, $name, $statusId, $selected): ?string {
            $current = $id === null ? null : $this->record($id);
            if ($id !== null && ($current === null || $current['status_code'] === ST_DELETED)) {
                return 'noLongerEditable';
            }
            $administrator = (bool) ($current['is_administrator'] ?? false);
            if ($administrator && ($name !== $current['name'] || $statusId !== (int) $current['status_id'])) {
                return 'protectedRole';
            }
            if (! array_key_exists($statusId, $this->editableStatuses())) {
                return 'invalidStatus';
            }

            $names = $this->builder()->where('name', $name);
            if ($id !== null) {
                $names->where(self::KEY . ' !=', $id);
            }
            if ($names->countAllResults() > 0) {
                return 'nameTaken';
            }

            $oldGrants = $id === null ? [] : $this->grantedResourceIds($id);
            $newGrants = $this->resolveGrants($selected, $oldGrants, $administrator);
            if ($newGrants === null) {
                return 'invalidResources';
            }

            $fields = ['name' => $name, 'status_id' => $statusId];
            $timestamp = date('Y-m-d H:i:s');
            if ($id === null) {
                $inserted = $this->insert($fields + ['created_at' => $timestamp, 'created_by' => $actor]);
                if ($inserted === false) {
                    return 'saveFailed';
                }
                $id = (int) $inserted;
            } elseif (! $this->update($id, $fields + ['updated_at' => $timestamp, 'updated_by' => $actor])) {
                return 'saveFailed';
            }

            return $this->syncGrants($id, $oldGrants, $newGrants) ? null : 'saveFailed';
        });
    }

    public function removeRecord(int $id, int $actor): ?string
    {
        return $this->write($actor, 'ROLE_DELETE', function () use ($id, $actor): ?string {
            $role = $this->record($id);
            if ($role === null || $role['status_code'] === ST_DELETED) {
                return 'alreadyDeleted';
            }
            if ($role['is_administrator']) {
                return 'protectedRole';
            }

            $status = $this->db->table('status')->where('code', ST_DELETED)->limit(2)->get()->getResultArray();
            if (count($status) !== 1) {
                return 'deleteFailed';
            }

            return $this->update($id, [
                'status_id'  => (int) $status[0]['status_id'],
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => $actor,
            ]) ? null : 'deleteFailed';
        });
    }

    public function editableStatuses(): array
    {
        return LocalizedLabels::statusOptions($this->db->table('status')
            ->select('status_id, name, code')
            ->whereIn('code', [ST_ACTIVE, ST_INACTIVE])
            ->orderBy('code')
            ->get()
            ->getResultArray());
    }

    public function resources(): array
    {
        $resources = $this->db->table('resource')
            ->select('resource.resource_id, resource.module, resource.code, resource.name, status.code AS status_code, status.name AS status_name')
            ->join('status', 'status.status_id = resource.status_id')
            ->orderBy('resource.module')
            ->orderBy('resource.code')
            ->get()
            ->getResultArray();
        $mandatory = array_merge(...array_values(Administration::RESOURCES));
        foreach ($resources as &$resource) {
            $resource['required_for_administrator'] = isset($mandatory[$resource['code']]);
        }
        unset($resource);

        return $resources;
    }

    public function grantedResourceIds(int $id): array
    {
        $grants = $this->db->table('role_resource')->select('resource_id')->where('role_id', $id)->get()->getResultArray();

        return array_map('intval', array_column($grants, 'resource_id'));
    }

    private function recordQuery(BaseBuilder $query): BaseBuilder
    {
        $administrator = $this->db->escape(Administration::ROLE_NAME);

        return $query
            ->select('role.role_id, role.name, role.status_id, role.created_at, role.updated_at, status.name AS status_name, status.code AS status_code')
            ->select('role.name = ' . $administrator . ' AS is_administrator', false)
            ->join('status', 'status.status_id = role.status_id');
    }

    private function resolveGrants(array $selected, array $existing, bool $administrator): ?array
    {
        $eligible = [];
        $preserved = [];
        foreach ($this->resources() as $resource) {
            $id = (int) $resource['resource_id'];
            if ($resource['status_code'] === ST_ACTIVE) {
                $eligible[] = $id;
            } elseif (in_array($id, $existing, true)) {
                $preserved[] = $id;
            }
            if ($administrator && $resource['required_for_administrator']) {
                $preserved[] = $id;
            }
        }

        return array_diff($selected, $eligible) === []
            ? array_unique(array_merge($selected, $preserved))
            : null;
    }

    private function syncGrants(int $id, array $existing, array $selected): bool
    {
        $grants = $this->db->table('role_resource');
        $removed = array_diff($existing, $selected);
        if ($removed !== [] && ! $grants->where('role_id', $id)->whereIn('resource_id', $removed)->delete()) {
            return false;
        }

        $added = array_map(
            static fn (int $resourceId): array => ['role_id' => $id, 'resource_id' => $resourceId],
            array_values(array_diff($selected, $existing)),
        );

        return $added === [] || $grants->insertBatch($added) !== false;
    }

    private function write(int $actor, string $permission, callable $operation): ?string
    {
        $key = Administration::WRITE_LOCK_PREFIX . sha1($this->db->getDatabase());
        $lock = $this->db->query('SELECT GET_LOCK(?, 5) AS acquired', [$key]);
        if ($lock === false || (int) $lock->getRowArray()['acquired'] !== 1) {
            return 'writeBusy';
        }

        try {
            if (! in_array($permission, model(UserModel::class)->administratorResources($actor), true)) {
                return 'writeDenied';
            }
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
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$key]);
        }
    }
}
