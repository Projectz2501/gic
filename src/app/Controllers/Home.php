<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    public function index(): string
    {
        return view('gic_home', ['activePage' => 'home', 'pageTitle' => 'Home']);
    }

    public function permissionDenied(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody(
            view('permission_denied', ['activePage' => '', 'pageTitle' => 'Permission denied'])
        );
    }
}
