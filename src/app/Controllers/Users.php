<?php

namespace App\Controllers;

use App\Models\UserModel;

class Users extends BaseController
{
    public function index(): string
    {
        $users = model(UserModel::class)
            ->select('user_id, name, username, email, created_by, created_at, updated_by, updated_at')
            ->orderBy('name')
            ->orderBy('user_id')
            ->findAll();

        return view('users', ['users' => $users, 'activePage' => 'users', 'pageTitle' => 'Users']);
    }
}
