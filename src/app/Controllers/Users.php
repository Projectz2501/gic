<?php

namespace App\Controllers;

use App\Libraries\LocalizedLabels;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\User;

class Users extends BaseController
{
    private const RESOURCE = 'USER';
    private const ROUTES = 'users';
    private const VIEWS = 'users';
    private const LANGUAGE = 'Users';
    private const ADD_VALIDATION = 'usersAdd';
    private const EDIT_VALIDATION = 'usersEdit';
    private const ID_RANGE = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
    private const LIST_COLUMNS = [
        UserModel::FIELD => 'Gic.username',
        'name'           => 'Users.name',
        'email'          => 'Users.email',
        'role_name'      => 'Users.role',
        'status_name'    => 'Users.status',
    ];

    private const FORM_LIMITS = [
        'username'  => 45,
        'name'      => 100,
        'email'     => 100,
        'role_id'   => 10,
        'status_id' => 10,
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

        $model = model(UserModel::class);
        $users = $this->listRows($model->listPage());
        $pager = $model->pager;

        return $this->renderPage(self::VIEWS . '/list', [
            'title'            => $this->text('title'),
            'rows'             => $users,
            'listColumns'      => array_map('lang', self::LIST_COLUMNS),
            'recordNameColumn' => UserModel::FIELD,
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

        $table = model(UserModel::class)->tableData($this->request->getGet());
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

        $user = $this->findRecord($id);

        return $this->renderPage(self::VIEWS . '/frmview', [
            'title'         => $this->text('view'),
            'breadcrumbTitle' => $user['name'],
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                lang('Gic.username') => $user[UserModel::FIELD],
                $this->text('name') => $user['name'],
                $this->text('email') => $user['email'],
                $this->text('role') => LocalizedLabels::label('role', $user['role_name'], $user['role_name']),
                $this->text('status') => LocalizedLabels::label('status', $user['status_code'], $user['status_name']),
                lang('Gic.created') => LocalizedLabels::date($user['created_at']),
                lang('Gic.createdBy') => $user['created_by_name'],
                lang('Gic.updated') => LocalizedLabels::date($user['updated_at']),
                lang('Gic.updatedBy') => $user['updated_by_name'],
            ], static fn ($value): bool => $value !== null),
            'detailActions' => $this->actions($user),
            'backUrl'       => $this->backUrl(),
        ]);
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('EDIT')) !== null) {
            return $denial;
        }

        $user = $this->findRecord($id);
        if ($user['status_code'] === ST_DELETED) {
            return $this->renderPage('gic/page', ['title' => $this->text('noLongerEditable')], 409);
        }

        $userId = (int) $user[UserModel::KEY];
        $formUrl = $this->url('edit', $userId);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $userId);
        } else {
            return $this->form('frmedit', $formUrl, $user);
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

        $userId = (int) $this->findRecord($id)[UserModel::KEY];
        try {
            $error = model(UserModel::class)->removeRecord($userId, $this->actorId());
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not change user {id} to DELETED.', ['id' => $userId]);
            $error = 'deleteFailed';
        }

        if ($error !== null) {
            $destination = $this->allowed('VIEW')
                ? $this->url('view', $userId)
                : $this->backUrl();

            return redirect()->to($destination, 303)
                ->with('message', $this->notice($error, 'alert-danger'))
                ->withCookies();
        }

        return $this->afterWrite('deleted', $userId);
    }

    private function save(string $formUrl, ?int $userId): RedirectResponse
    {
        $password = $this->takePostedPassword() ?? '';
        $values = [];
        $errors = [];
        foreach (array_keys(self::FORM_LIMITS) as $field) {
            $value = $this->request->getPost($field) ?? '';
            if (! is_string($value)) {
                $errors[$field] = $this->text('invalidInput');
                $value = '';
            }
            $values[$field] = trim($value);
        }

        if (! is_string($password)) {
            $errors['password'] = $this->text('invalidInput');
            $password = '';
        } elseif ($password !== '' && trim($password) === '') {
            $errors['password'] = $this->text('invalidPassword');
        }

        $group = $userId === null ? self::ADD_VALIDATION : self::EDIT_VALIDATION;
        if (! $this->validateData($values + ['password' => $password], $group)) {
            $errors += $this->validator->getErrors();
        }
        if ($errors !== []) {
            return $this->formFailure($formUrl, $values, 'checkFields', $errors);
        }

        $fields = $values;
        $fields['role_id'] = (int) $values['role_id'];
        $fields['status_id'] = (int) $values['status_id'];
        if ($password !== '') {
            $fields['password'] = password_hash($password, User::PASSWORD_ALGORITHM);
        }

        try {
            $error = model(UserModel::class)->saveRecord($userId, $this->actorId(), $fields);
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save managed user record.');
            $error = 'saveFailed';
        }

        if ($error !== null) {
            $field = match ($error) {
                'usernameTaken' => 'username',
                'invalidRole'   => 'role_id',
                'invalidStatus' => 'status_id',
                default         => null,
            };

            return $this->formFailure(
                $formUrl,
                $values,
                $field === null ? $error : 'checkFields',
                $field === null ? [] : [$field => $this->text($error)],
            );
        }

        return $this->afterWrite($userId === null ? 'createdUser' : 'updatedUser', $userId);
    }

    private function formFailure(string $formUrl, array $values, string $message, array $errors): RedirectResponse
    {
        foreach (self::FORM_LIMITS as $field => $limit) {
            $values[$field] = mb_substr($values[$field], 0, $limit);
        }

        return redirect()->to($formUrl, 303)
            ->with('usersFormValues', $values)
            ->with('usersErrors', $errors)
            ->with('message', $this->notice($message, 'alert-danger'))
            ->withCookies();
    }

    private function form(string $view, string $formUrl, ?array $user): ResponseInterface
    {
        helper('form');
        $errors = session()->getFlashdata('usersErrors') ?? validation_errors();
        $model = model(UserModel::class);
        $statuses = $model->editableStatuses();
        $roles = $model->assignableRoles($user === null ? null : (int) $user['role_id']);
        $defaults = $user ?? ['status_id' => array_key_first($statuses)];
        $retained = session()->getFlashdata('usersFormValues') ?? [];
        $values = [];
        foreach (array_keys(self::FORM_LIMITS) as $field) {
            $values[$field] = (string) ($retained[$field] ?? $defaults[$field] ?? '');
        }

        return $this->renderPage(self::VIEWS . '/' . $view, [
            'title'            => $this->text($user === null ? 'add' : 'edit'),
            'titleInCard'      => true,
            'saveLabel'        => $this->text('save'),
            'formUrl'          => $formUrl,
            'backUrl'          => $this->backUrl(),
            'form_values'      => $values,
            'errors'           => $errors,
            'roles'            => array_map(static fn (string $role): string => LocalizedLabels::label('role', $role, $role), $roles),
            'statuses'         => $statuses,
            'passwordMin'      => User::PASSWORD_MIN_LENGTH,
            'passwordMax'      => User::PASSWORD_MAX_LENGTH,
        ]);
    }

    private function afterWrite(string $message, ?int $modifiedUserId): RedirectResponse
    {
        $backUrl = $this->backUrl();
        $actorId = $this->actorId();
        if ($modifiedUserId === $actorId) {
            $model = model(UserModel::class);
            $user = $model->record($actorId);
            if ($user === null || $user['status_code'] !== ST_ACTIVE) {
                session()->remove(self::AUTH_USER_ID);
                session()->regenerate(true);
            }
            // The account may have lost list access during this write.
            $backUrl = in_array(self::RESOURCE . '_LIST', $model->administratorResources($actorId), true)
                ? $this->url('list')
                : url_to('content');
        }

        return redirect()->to($backUrl, 303)
            ->with('message', $this->notice($message, 'alert-success'))
            ->withCookies();
    }

    private function listRows(array $users): array
    {
        $canView = $this->allowed('VIEW');
        foreach ($users as &$user) {
            $user['role_name'] = LocalizedLabels::label('role', $user['role_name'], $user['role_name']);
            $user['status_name'] = LocalizedLabels::label('status', $user['status_code'], $user['status_name']);
            $user['actions'] = ['viewUrl' => $canView ? $this->url('view', (int) $user[UserModel::KEY]) : null]
                + $this->actions($user);
        }
        unset($user);

        return $users;
    }

    private function actions(array $user): array
    {
        $userId = (int) $user[UserModel::KEY];
        $editable = $user['status_code'] !== ST_DELETED;

        return [
            'editLabel'   => $this->text('edit'),
            'deleteLabel' => $this->text('delete'),
            'editUrl'     => $editable && $this->allowed('EDIT')
                ? $this->url('edit', $userId) : null,
            'deleteUrl'   => $editable && $this->allowed('DELETE')
                ? $this->url('delete', $userId) : null,
        ];
    }

    private function findRecord(string $id): array
    {
        $userId = filter_var($id, FILTER_VALIDATE_INT, self::ID_RANGE);
        $user = $userId === false ? null : model(UserModel::class)->record($userId);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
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
