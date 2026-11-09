<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    public function index(): ResponseInterface
    {
        if (! session()->has('user_id')) {
            return redirect()->to(site_url('login'));
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(view('gic_home'));
    }
}
