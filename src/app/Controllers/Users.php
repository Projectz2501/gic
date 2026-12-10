<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class Users extends BaseController
{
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
        $users = $model->administrationPage();
        $canView = $this->hasAdministratorResource('USER_VIEW');
        foreach ($users as &$user) {
            $user['viewUrl'] = $canView ? url_to('users-view', $user['user_id']) : null;
        }
        unset($user);

        return $this->renderPage('users/list', [
            'title'      => lang('Users.title'),
            'users'      => $users,
            'pagination' => $model->pager->links(),
        ]);
    }

    public function view(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('USER_VIEW')) !== null) {
            return $denial;
        }

        return $this->renderPage('users/frmview', [
            'title'   => lang('Users.view'),
            'user'    => $this->findUser($id),
            'listUrl' => url_to('users-list'),
        ]);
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
