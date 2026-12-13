<?php

namespace App\Models;

use App\Libraries\LocalizedLabels;
use App\Models\Traits\Datatables;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Config\Administration;

class UserModel extends Model
{
    use Datatables;

    public const KEY = 'user_id';
    public const FIELD = 'username';

    protected $table = 'user';
    protected $primaryKey = self::KEY;
    protected $returnType = 'array';
    protected $allowedFields = [
        'username', 'name', 'email', 'password', 'role_id', 'status_id',
        'created_at', 'created_by', 'updated_at', 'updated_by',
    ];

    private const DUMMY_PASSWORD_HASH = '$argon2id$v=19$m=65536,t=4,p=1$UC83QUpZT3dPYVlHSFBZWQ$FSVdGLWi9FlClEgMImuskJoowcIs5XjegDzIqy5W+rk';

    public function listPage(): array
    {
        $this->recordQuery($this->builder());

        return $this->orderBy('user.' . self::FIELD)->orderBy('user.' . self::KEY)->paginate(self::DATATABLE_PAGE_LENGTH);
    }

    public function tableData(array $request): array
    {
        return $this->dataTablePage(
            $this->recordQuery($this->db->table($this->table)),
            $request,
            ['user.' . self::FIELD, 'user.name', 'user.email', 'role.name', 'status.name'],
            'user.' . self::KEY,
        );
    }

    public function record(int $userId): ?array
    {
        return $this->recordQuery($this->builder())
            ->select('creator.username AS created_by_name, editor.username AS updated_by_name')
            ->join('user AS creator', 'creator.user_id = user.created_by', 'left')
            ->join('user AS editor', 'editor.user_id = user.updated_by', 'left')
            ->where('user.' . self::KEY, $userId)
            ->get()
            ->getRowArray();
    }

    public function saveRecord(?int $userId, int $actorId, array $fields): ?string
    {
        $permission = $userId === null ? 'USER_ADD' : 'USER_EDIT';

        return $this->withUserWriteLock($actorId, $permission, function () use ($userId, $actorId, $fields): ?string {
            $current = $userId === null ? null : $this->record($userId);
            if ($userId !== null && ($current === null || $current['status_code'] === ST_DELETED)) {
                return 'noLongerEditable';
            }

            $currentRoleId = $current === null ? null : (int) $current['role_id'];
            if (! array_key_exists($fields['role_id'], $this->assignableRoles($currentRoleId))) {
                return 'invalidRole';
            }

            if (! array_key_exists($fields['status_id'], $this->editableStatuses())) {
                return 'invalidStatus';
            }

            $username = $this->builder()->where('username', $fields['username']);
            if ($userId !== null) {
                $username->where(self::KEY . ' !=', $userId);
            }
            if ($username->countAllResults() > 0) {
                return 'usernameTaken';
            }

            if ($userId === null) {
                $fields['created_at'] = date('Y-m-d H:i:s');
                $fields['created_by'] = $actorId;

                return $this->insert($fields) === false ? 'saveFailed' : null;
            }

            $changesOwnAccess = $userId === $actorId
                && ($fields['role_id'] !== $currentRoleId || $fields['status_id'] !== (int) $current['status_id']);
            if ($changesOwnAccess && ! $this->hasOtherActiveAdministrator($actorId)) {
                return 'lastAdministrator';
            }

            $fields['updated_at'] = date('Y-m-d H:i:s');
            $fields['updated_by'] = $actorId;

            return $this->update($userId, $fields) ? null : 'saveFailed';
        });
    }

    public function removeRecord(int $userId, int $actorId): ?string
    {
        return $this->withUserWriteLock($actorId, 'USER_DELETE', function () use ($userId, $actorId): ?string {
            $current = $this->record($userId);
            if ($current === null || $current['status_code'] === ST_DELETED) {
                return 'alreadyDeleted';
            }

            if ($userId === $actorId && ! $this->hasOtherActiveAdministrator($actorId)) {
                return 'lastAdministrator';
            }

            $deleted = $this->db->table('status')->where('code', ST_DELETED)->limit(2)->get()->getResultArray();
            if (count($deleted) !== 1) {
                return 'deleteFailed';
            }

            return $this->update($userId, [
                'status_id'  => (int) $deleted[0]['status_id'],
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => $actorId,
            ]) ? null : 'deleteFailed';
        });
    }

    public function editableStatuses(): array
    {
        $statuses = $this->db->table('status')
            ->select('status_id, name, code')
            ->whereIn('code', [ST_ACTIVE, ST_INACTIVE])
            ->orderBy('code')
            ->get()
            ->getResultArray();

        return LocalizedLabels::statusOptions($statuses);
    }

    public function authenticate(string $username, string $password): ?int
    {
        $matches = $this->builder()
            ->select('user.user_id, user.password, status.code AS status_code')
            ->join('status', 'status.status_id = user.status_id')
            ->where('user.username', $username)
            ->limit(2)
            ->get()
            ->getResultArray();

        // The Workbench model does not declare usernames unique.
        $user = count($matches) === 1 ? $matches[0] : null;

        // Verify a hash even for an unknown username to keep failure handling uniform.
        $hash = $user['password'] ?? self::DUMMY_PASSWORD_HASH;
        $verified = password_verify($password, $hash);

        return $verified && $user !== null && $user['status_code'] === ST_ACTIVE
            ? (int) $user['user_id']
            : null;
    }

    public function hasResource(int $userId, string $resourceCode): bool
    {
        return $this->activeResourceQuery($userId)
            ->select('resource.resource_id')
            ->where('resource.code', $resourceCode)
            ->limit(1)
            ->get()
            ->getRowArray() !== null;
    }

    public function grantedResources(int $userId): array
    {
        $resources = $this->activeResourceQuery($userId)
            ->select('resource.code')
            ->get()
            ->getResultArray();

        return array_column($resources, 'code');
    }

    public function administratorResources(int $userId): array
    {
        $resources = $this->activeResourceQuery($userId)
            ->select('resource.code')
            ->where('role.name', Administration::ROLE_NAME)
            ->get()
            ->getResultArray();

        return array_column($resources, 'code');
    }

    public function assignableRoles(?int $currentRoleId = null): array
    {
        $roles = $this->db->table('role')
            ->select('role.role_id, role.name')
            ->join('status', 'status.status_id = role.status_id')
            ->groupStart()
            ->where('status.code', ST_ACTIVE);
        if ($currentRoleId !== null) {
            $roles->orWhere('role.role_id', $currentRoleId);
        }

        return array_column($roles->groupEnd()->orderBy('role.name')->get()->getResultArray(), 'name', 'role_id');
    }

    private function recordQuery(BaseBuilder $query): BaseBuilder
    {
        return $query
            ->select('user.user_id, user.username, user.name, user.email, user.role_id, user.status_id')
            ->select('user.created_at, user.updated_at, role.name AS role_name, status.name AS status_name, status.code AS status_code')
            ->join('role', 'role.role_id = user.role_id')
            ->join('status', 'status.status_id = user.status_id');
    }

    private function withUserWriteLock(int $actorId, string $resource, callable $write): ?string
    {
        // The schema has no unique username key. Serialize the CRUD writes and
        // recheck access after acquiring the lock for concurrent account changes.
        $key = Administration::WRITE_LOCK_PREFIX . sha1($this->db->getDatabase());
        $result = $this->db->query('SELECT GET_LOCK(?, 5) AS acquired', [$key]);
        if ($result === false || (int) $result->getRowArray()['acquired'] !== 1) {
            return 'writeBusy';
        }

        try {
            if (! in_array($resource, $this->administratorResources($actorId), true)) {
                return 'writeDenied';
            }

            return $write();
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$key]);
        }
    }

    private function hasOtherActiveAdministrator(int $actorId): bool
    {
        return $this->builder()
            ->join('role', 'role.role_id = user.role_id')
            ->join('status AS user_status', 'user_status.status_id = user.status_id')
            ->join('status AS role_status', 'role_status.status_id = role.status_id')
            ->where([
                'user.user_id !='  => $actorId,
                'role.name'        => Administration::ROLE_NAME,
                'user_status.code' => ST_ACTIVE,
                'role_status.code' => ST_ACTIVE,
            ])
            ->limit(1)
            ->get()
            ->getRowArray() !== null;
    }

    private function activeResourceQuery(int $userId): BaseBuilder
    {
        return $this->builder()
            ->join('role', 'role.role_id = user.role_id')
            ->join('role_resource', 'role_resource.role_id = role.role_id')
            ->join('resource', 'resource.resource_id = role_resource.resource_id')
            ->join('status AS user_status', 'user_status.status_id = user.status_id')
            ->join('status AS role_status', 'role_status.status_id = role.status_id')
            ->join('status AS resource_status', 'resource_status.status_id = resource.status_id')
            ->where([
                'user.user_id'           => $userId,
                'user_status.code'       => ST_ACTIVE,
                'role_status.code'       => ST_ACTIVE,
                'resource_status.code'   => ST_ACTIVE,
            ]);
    }
}
