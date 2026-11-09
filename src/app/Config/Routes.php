<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['filter' => 'auth']);
$routes->get('users', 'Users::index', ['filter' => 'auth']);
$routes->get('login', 'Login::index');
$routes->post('login', 'Login::authenticate', ['filter' => 'csrf']);
$routes->get('signup', 'Register::index');
$routes->post('signup', 'Register::create', ['filter' => 'csrf']);
$routes->post('logout', 'Login::logout', ['filter' => ['auth', 'csrf']]);
$routes->get('health', 'Health::index');
