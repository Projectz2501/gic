<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    public function index(): ResponseInterface
    {
        return $this->renderPage('gic/page', ['title' => lang('Gic.content')]);
    }

    public function dashboard(): ResponseInterface
    {
        $userId = session()->get(self::AUTH_USER_ID);
        if (! is_int($userId)) {
            return redirect()->route('sign-in');
        }

        if (! model(UserModel::class)->hasResource($userId, 'DASHBOARD_VIEW')) {
            return $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
        }

        return $this->renderPage('gic/page', ['title' => lang('Gic.dashboard')]);
    }
}
