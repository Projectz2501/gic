<?php

namespace App\Controllers;

use App\Libraries\LocalizedLabels;
use App\Models\RoleModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Roles extends BaseController
{
    private const RESOURCE = 'ROLE';
    private const ROUTES = 'roles';
    private const VIEWS = 'roles';
    private const LANGUAGE = 'Roles';
    private const VALIDATION = 'rolesForm';
    private const ID_RANGE = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
    private const LIST_COLUMNS = [
        RoleModel::FIELD => 'Roles.name',
        'status_name'    => 'Roles.status',
    ];

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed('LIST') ?? redirect()->to($this->url('list'));
    }

    public function list(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('LIST')) !== null) {
            return $denial;
        }

        $model = model(RoleModel::class);
        $roles = $this->listRows($model->listPage());
        $pager = $model->pager;

        return $this->renderPage(self::VIEWS . '/list', [
            'title'            => $this->text('title'),
            'rows'             => $roles,
            'listColumns'      => array_map('lang', self::LIST_COLUMNS),
            'recordNameColumn' => RoleModel::FIELD,
            'addUrl'           => $this->allowed('ADD') ? $this->url('add') : null,
            'addLabel'         => $this->text('add'),
            'showActions'      => $this->allowed('VIEW') || $this->allowed('EDIT') || $this->allowed('DELETE'),
            'emptyMessage'     => $this->text('empty'),
            'pagination'      => $pager->links(),
            'dataTableUrl'     => $this->url('data'),
            'dataTableStart'   => ($pager->getCurrentPage() - 1) * $pager->getPerPage(),
        ]);
    }

    public function ajax_list(): ResponseInterface
    {
        if (! $this->allowed('LIST')) {
            $status = is_int(session()->get(self::AUTH_USER_ID)) ? 403 : 401;

            return $this->response->noCache()->setStatusCode($status)->setJSON(['error' => lang('Gic.accessDenied')]);
        }

        $table = model(RoleModel::class)->tableData($this->request->getGet());
        $table['data'] = array_map(static fn (array $row): array => array_intersect_key($row, self::LIST_COLUMNS) + [
            'actions' => view('gic/crud/actions', ['actions' => $row['actions']]),
        ], $this->listRows($table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ADD')) !== null) {
            return $denial;
        }

        $formUrl = $this->url('add');
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, null);
        } else {
            return $this->form('frmadd', $formUrl, null);
        }
    }

    public function view(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('VIEW')) !== null) {
            return $denial;
        }

        $role = $this->findRecord($id);
        $model = model(RoleModel::class);
        $assigned = $model->grantedResourceIds((int) $role[RoleModel::KEY]);
        $name = LocalizedLabels::label('role', $role[RoleModel::FIELD], $role[RoleModel::FIELD]);

        return $this->renderPage(self::VIEWS . '/frmview', [
            'title'         => $this->text('view'),
            'breadcrumbTitle' => $name,
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                $this->text('name') => $name,
                $this->text('status') => LocalizedLabels::label('status', $role['status_code'], $role['status_name']),
                lang('Gic.created') => LocalizedLabels::date($role['created_at']),
                lang('Gic.createdBy') => $role['created_by_name'],
                lang('Gic.updated') => LocalizedLabels::date($role['updated_at']),
                lang('Gic.updatedBy') => $role['updated_by_name'],
            ], static fn ($value): bool => $value !== null),
            'detailActions' => $this->actions($role),
            'groups'        => $this->resourceGroups($model->resources(), $assigned, $assigned, (bool) $role['is_administrator'], false),
            'backUrl'       => $this->backUrl(),
        ]);
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('EDIT')) !== null) {
            return $denial;
        }

        $role = $this->findRecord($id);
        if ($role['status_code'] === ST_DELETED) {
            return $this->renderPage('gic/page', ['title' => $this->text('noLongerEditable')], 409);
        }

        $roleId = (int) $role[RoleModel::KEY];
        $formUrl = $this->url('edit', $roleId);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $roleId);
        } else {
            return $this->form('frmedit', $formUrl, $role);
        }
    }

    public function delete(string $id): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405)->setHeader('Allow', 'POST');
        }

        if (($denial = $this->denyUnlessAllowed('DELETE')) !== null) {
            return $denial;
        }

        $roleId = (int) $this->findRecord($id)[RoleModel::KEY];
        try {
            $error = model(RoleModel::class)->removeRecord($roleId, $this->actorId());
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not change role {id} to DELETED.', ['id' => $roleId]);
            $error = 'deleteFailed';
        }

        if ($error !== null) {
            $destination = $this->allowed('VIEW') ? $this->url('view', $roleId) : $this->backUrl();

            return redirect()->to($destination, 303)
                ->with('message', $this->notice($error, 'alert-danger'))
                ->withCookies();
        }

        return $this->success('deletedRole');
    }

    private function save(string $formUrl, ?int $roleId): RedirectResponse
    {
        $name = $this->request->getPost('name');
        $status = $this->request->getPost('status_id');
        $selected = $this->parseResourceIds($this->request->getPost('resource_ids') ?? []);
        $values = [
            'name'      => is_string($name) ? trim($name) : '',
            'status_id' => is_string($status) ? $status : '',
        ];
        $errors = [];
        if (! $this->validateData($values, self::VALIDATION)) {
            $errors = $this->validator->getErrors();
        }
        if ($selected === null) {
            $errors['resources'] = $this->text('invalidResources');
        }
        if ($errors !== []) {
            return $this->formFailure($formUrl, $values, $selected ?? [], 'checkFields', $errors);
        }

        try {
            $error = model(RoleModel::class)->saveRecord(
                $roleId,
                $this->actorId(),
                $values[RoleModel::FIELD],
                (int) $values['status_id'],
                $selected,
            );
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save managed role.');
            $error = 'saveFailed';
        }

        if ($error !== null) {
            $field = match ($error) {
                'nameTaken'        => 'name',
                'invalidStatus'    => 'status_id',
                'invalidResources' => 'resources',
                default            => null,
            };

            return $this->formFailure(
                $formUrl,
                $values,
                $selected,
                $field === null ? $error : 'checkFields',
                $field === null ? [] : [$field => $this->text($error)],
            );
        }

        return $this->success($roleId === null ? 'createdRole' : 'updatedRole');
    }

    private function formFailure(string $url, array $values, array $resourceIds, string $message, array $errors): RedirectResponse
    {
        $validation = service('validation');
        foreach ($errors as $field => $error) {
            $validation->setError($field, $error);
        }

        // Record only fields this form accepts and allow an empty selection to survive a redirect.
        $post = [
            'name'         => mb_substr($values['name'], 0, 100),
            'status_id'    => substr($values['status_id'], 0, 10),
            'resource_ids' => $resourceIds,
            'role_form'    => '1',
        ];
        service('superglobals')->setPostArray($post);
        $this->request->setGlobal('post', $post);

        return redirect()->to($url, 303)
            ->withInput()
            ->with('message', $this->notice($message, 'alert-danger'))
            ->withCookies();
    }

    private function form(string $view, string $formUrl, ?array $role): ResponseInterface
    {
        helper('form');
        $errors = validation_errors();
        $model = model(RoleModel::class);
        $statuses = $model->editableStatuses();
        $selected = $role === null ? [] : $model->grantedResourceIds((int) $role[RoleModel::KEY]);
        $protected = (bool) ($role['is_administrator'] ?? false);
        $priorChecked = old('resource_ids', $selected, false);
        $checked = $this->parseResourceIds($priorChecked) ?? [];
        // withInput() always stores POST, including submissions with zero checked boxes.
        if (old('role_form', null, false) === '1' && old('resource_ids', null, false) === null) {
            $checked = [];
        }
        $name = $protected ? $role[RoleModel::FIELD] : old('name', $role[RoleModel::FIELD] ?? '', false);
        $status = $protected ? $role['status_id'] : old('status_id', $role['status_id'] ?? array_key_first($statuses), false);

        return $this->renderPage(self::VIEWS . '/' . $view, [
            'title'       => $this->text($role === null ? 'add' : 'edit'),
            'titleInCard' => true,
            'saveLabel'   => $this->text('save'),
            'formUrl'     => $formUrl,
            'backUrl'     => $this->backUrl(),
            'form_values' => ['name' => is_scalar($name) ? (string) $name : '', 'status_id' => is_scalar($status) ? (string) $status : ''],
            'statuses'    => $statuses,
            'protected'   => $protected,
            'groups'      => $this->resourceGroups($model->resources(), $selected, $checked, $protected, true),
            'errors'      => $errors,
            'firstTab'    => isset($errors['resources']) ? 'role-resources-tab' : 'role-details-tab',
            'tabsScript'  => base_url('assets/js/role-form.js'),
        ]);
    }

    private function resourceGroups(array $resources, array $existing, array $checked, bool $administrator, bool $editing): array
    {
        $groups = [];
        foreach ($resources as $resource) {
            $id = (int) $resource['resource_id'];
            $assigned = in_array($id, $existing, true);
            if (! $editing && ! $assigned) {
                continue;
            }

            $required = $administrator && $resource['required_for_administrator'];
            $available = $resource['status_code'] === ST_ACTIVE;
            $resource['checked'] = $required || ($available ? in_array($id, $checked, true) : $assigned);
            $resource['disabled'] = $required || ! $available;
            $resource['availability'] = $available ? null : LocalizedLabels::label('status', $resource['status_code'], $resource['status_name']);
            $resource['name'] = LocalizedLabels::label('resource', $resource['code'], $resource['name']);
            $groups[LocalizedLabels::label('module', $resource['module'], $resource['module'])][] = $resource;
        }

        return $groups;
    }

    private function parseResourceIds(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT, self::ID_RANGE);
            if ($id === false) {
                return null;
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function success(string $message): RedirectResponse
    {
        return redirect()->to($this->backUrl(), 303)
            ->with('message', $this->notice($message, 'alert-success'))
            ->withCookies();
    }

    private function listRows(array $roles): array
    {
        $canView = $this->allowed('VIEW');
        foreach ($roles as &$role) {
            $role[RoleModel::FIELD] = LocalizedLabels::label('role', $role[RoleModel::FIELD], $role[RoleModel::FIELD]);
            $role['status_name'] = LocalizedLabels::label('status', $role['status_code'], $role['status_name']);
            $role['actions'] = ['viewUrl' => $canView ? $this->url('view', (int) $role[RoleModel::KEY]) : null]
                + $this->actions($role);
        }
        unset($role);

        return $roles;
    }

    private function actions(array $role): array
    {
        $roleId = (int) $role[RoleModel::KEY];
        $editable = $role['status_code'] !== ST_DELETED;

        return [
            'editLabel'   => $this->text('edit'),
            'deleteLabel' => $this->text('delete'),
            'editUrl'     => $editable && $this->allowed('EDIT')
                ? $this->url('edit', $roleId) : null,
            'deleteUrl'   => $editable && ! $role['is_administrator'] && $this->allowed('DELETE')
                ? $this->url('delete', $roleId) : null,
        ];
    }

    private function findRecord(string $id): array
    {
        $roleId = filter_var($id, FILTER_VALIDATE_INT, self::ID_RANGE);
        $role = $roleId === false ? null : model(RoleModel::class)->record($roleId);
        if ($role === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $role;
    }

    private function denyUnlessAllowed(string $action): ?ResponseInterface
    {
        if (! is_int(session()->get(self::AUTH_USER_ID))) {
            return redirect()->route('sign-in');
        }

        return $this->allowed($action) ? null : $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
    }

    private function allowed(string $action): bool
    {
        return $this->hasAdministratorResource(self::RESOURCE . '_' . $action);
    }

    private function url(string $action, int ...$arguments): string
    {
        return url_to(self::ROUTES . '-' . $action, ...$arguments);
    }

    private function backUrl(): string
    {
        return $this->allowed('LIST') ? $this->url('list') : url_to('content');
    }

    private function actorId(): int
    {
        return session()->get(self::AUTH_USER_ID);
    }

    private function notice(string $key, string $class): array
    {
        return ['class' => $class, 'message' => $this->text($key)];
    }

    private function text(string $key): string
    {
        return lang(self::LANGUAGE . '.' . $key);
    }
}
