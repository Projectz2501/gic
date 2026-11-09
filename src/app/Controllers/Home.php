<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('gic_home', ['activePage' => 'home', 'pageTitle' => 'Home']);
    }
}
