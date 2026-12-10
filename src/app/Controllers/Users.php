<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\User;

class Users extends BaseController
{
    private const FORM_LIMITS = [
        'username'  => 45,
        'name'      => 100,
        'email'     => 100,
        'role_id'   => 10,
        'status_id' => 10,
    ];

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed('USER_LIST') ?? redirect()->route('users-list');
    }

    public function list(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('USER_LIST')) !== null) {
            return $denial;
        }

        $model = model(UserModel::class);
        $users = $this->listRows($model->administrationPage());
        $pager = $model->pager;

        return $this->renderPage('users/list', [
            'title'            => lang('Users.title'),
            'rows'             => $users,
            'listColumns'      => [
                'username' => lang('Gic.username'),
                'name' => lang('Users.name'),
                'email' => lang('Users.email'),
                'role_name' => lang('Users.role'),
                'status_name' => lang('Users.status'),
            ],
            'recordLinkColumn' => 'username',
            'addUrl'           => $this->hasAdministratorResource('USER_ADD') ? url_to('users-add') : null,
            'addLabel'         => lang('Users.add'),
            'showActions'      => $this->hasAdministratorResource('USER_EDIT') || $this->hasAdministratorResource('USER_DELETE'),
            'emptyMessage'     => lang('Users.empty'),
            'pagination'      => $pager->links(),
            'dataTableUrl'     => url_to('users-data'),
            'dataTableStart'   => ($pager->getCurrentPage() - 1) * $pager->getPerPage(),
        ]);
    }

    public function ajax_list(): ResponseInterface
    {
        if (! $this->hasAdministratorResource('USER_LIST')) {
            $status = is_int(session()->get(self::AUTH_USER_ID)) ? 403 : 401;

            return $this->response->noCache()->setStatusCode($status)->setJSON(['error' => lang('Gic.accessDenied')]);
        }

        $table = model(UserModel::class)->administrationDataTable($this->request->getGet());
        $table['data'] = array_map(static fn (array $user): array => [
            'username'    => $user['username'],
            'name'        => $user['name'],
            'email'       => $user['email'],
            'role_name'   => $user['role_name'],
            'status_name' => $user['status_name'],
            'viewUrl'     => $user['viewUrl'],
            'actions'     => view('gic/crud/actions', $user['actions']),
        ], $this->listRows($table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function view(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('USER_VIEW')) !== null) {
            return $denial;
        }

        $user = $this->findUser($id);

        return $this->renderPage('users/frmview', [
            'title'         => lang('Users.view'),
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                lang('Gic.username') => $user['username'],
                lang('Users.name') => $user['name'],
                lang('Users.email') => $user['email'],
                lang('Users.role') => $user['role_name'],
                lang('Users.status') => $user['status_name'],
                lang('Gic.created') => $user['created_at'],
                lang('Gic.createdBy') => $user['created_by_name'],
                lang('Gic.updated') => $user['updated_at'],
                lang('Gic.updatedBy') => $user['updated_by_name'],
            ], static fn ($value): bool => $value !== null),
            'detailActions' => $this->writeActions($user),
            'backUrl'       => url_to($this->backRoute()),
            'backLabel'     => lang('Users.back'),
        ]);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('USER_ADD')) !== null) {
            return $denial;
        }

        $formUrl = url_to('users-add');
        if ($this->request->getMethod() === 'POST') {
            return $this->saveUser($formUrl, null);
        } else {
            return $this->renderUserForm($formUrl, null);
        }
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('USER_EDIT')) !== null) {
            return $denial;
        }

        $user = $this->findUser($id);
        if ($user['status_code'] === ST_DELETED) {
            return $this->renderPage('gic/page', ['title' => lang('Users.noLongerEditable')], 409);
        }

        $formUrl = url_to('users-edit', $user['user_id']);
        if ($this->request->getMethod() === 'POST') {
            return $this->saveUser($formUrl, (int) $user['user_id']);
        } else {
            return $this->renderUserForm($formUrl, $user);
        }
    }

    public function delete(string $id): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405)->setHeader('Allow', 'POST');
        }

        if (($denial = $this->denyUnlessAllowed('USER_DELETE')) !== null) {
            return $denial;
        }

        $userId = (int) $this->findUser($id)['user_id'];
        try {
            $error = model(UserModel::class)->markDeleted($userId, $this->actorId());
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not change user {id} to DELETED.', ['id' => $userId]);
            $error = 'deleteFailed';
        }

        if ($error !== null) {
            $destination = $this->hasAdministratorResource('USER_VIEW')
                ? url_to('users-view', $userId)
                : url_to($this->backRoute());

            return redirect()->to($destination, 303)
                ->with('message', $this->notice($error, 'alert-danger'))
                ->withCookies();
        }

        return $this->afterWrite('deleted', $userId);
    }

    private function saveUser(string $formUrl, ?int $userId): RedirectResponse
    {
        $password = $this->takePostedPassword() ?? '';
        $values = [];
        $errors = [];
        foreach (array_keys(self::FORM_LIMITS) as $field) {
            $value = $this->request->getPost($field) ?? '';
            if (! is_string($value)) {
                $errors[$field] = lang('Users.invalidInput');
                $value = '';
            }
            $values[$field] = trim($value);
        }

        if (! is_string($password)) {
            $errors['password'] = lang('Users.invalidInput');
            $password = '';
        } elseif ($password !== '' && trim($password) === '') {
            $errors['password'] = lang('Users.invalidPassword');
        }

        $group = $userId === null ? 'usersAdd' : 'usersEdit';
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
            $error = model(UserModel::class)->saveManagedUser($userId, $this->actorId(), $fields);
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
                $field === null ? [] : [$field => lang('Users.' . $error)],
            );
        }

        return $this->afterWrite($userId === null ? 'createdUser' : 'updatedUser', $userId);
    }

    private function renderUserForm(string $formUrl, ?array $user): ResponseInterface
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

        $view = $user === null ? 'users/frmadd' : 'users/frmedit';

        return $this->renderPage($view, [
            'title'            => lang($user === null ? 'Users.add' : 'Users.edit'),
            'titleInCard'      => true,
            'saveLabel'        => lang('Users.save'),
            'formUrl'          => $formUrl,
            'backUrl'          => url_to($this->backRoute()),
            'form_values'      => $values,
            'errors'           => $errors,
            'roles'            => $roles,
            'statuses'         => $statuses,
            'passwordRequired' => $user === null,
            'passwordMin'      => User::PASSWORD_MIN_LENGTH,
            'passwordMax'      => User::PASSWORD_MAX_LENGTH,
        ]);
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

    private function afterWrite(string $message, ?int $modifiedUserId): RedirectResponse
    {
        $route = $this->backRoute();
        $actorId = $this->actorId();
        if ($modifiedUserId === $actorId) {
            $model = model(UserModel::class);
            $user = $model->administrationRecord($actorId);
            if ($user === null || $user['status_code'] !== ST_ACTIVE) {
                session()->remove(self::AUTH_USER_ID);
                session()->regenerate(true);
            }
            $route = in_array('USER_LIST', $model->administratorResources($actorId), true) ? 'users-list' : 'content';
        }

        return redirect()->route($route, [], 303)
            ->with('message', $this->notice($message, 'alert-success'))
            ->withCookies();
    }

    private function writeActions(array $user): array
    {
        $editable = $user['status_code'] !== ST_DELETED;

        return [
            'editLabel'   => lang('Users.edit'),
            'deleteLabel' => lang('Users.delete'),
            'editUrl'   => $editable && $this->hasAdministratorResource('USER_EDIT')
                ? url_to('users-edit', $user['user_id']) : null,
            'deleteUrl' => $editable && $this->hasAdministratorResource('USER_DELETE')
                ? url_to('users-delete', $user['user_id']) : null,
        ];
    }

    private function listRows(array $users): array
    {
        $canView = $this->hasAdministratorResource('USER_VIEW');
        foreach ($users as &$user) {
            $user['viewUrl'] = $canView ? url_to('users-view', $user['user_id']) : null;
            $user['actions'] = $this->writeActions($user);
        }
        unset($user);

        return $users;
    }

    private function notice(string $key, string $class): array
    {
        return ['class' => $class, 'message' => lang('Users.' . $key)];
    }

    private function backRoute(): string
    {
        return $this->hasAdministratorResource('USER_LIST') ? 'users-list' : 'content';
    }

    private function actorId(): int
    {
        return session()->get(self::AUTH_USER_ID);
    }

    private function findUser(string $id): array
    {
        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if ($userId === false) {
            throw PageNotFoundException::forPageNotFound();
        }

        $user = model(UserModel::class)->administrationRecord($userId);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
    }

    private function denyUnlessAllowed(string $resource): ?ResponseInterface
    {
        if (! is_int(session()->get(self::AUTH_USER_ID))) {
            return redirect()->route('sign-in');
        }

        if (! $this->hasAdministratorResource($resource)) {
            return $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
        }

        return null;
    }
}
