<?php

use App\Models\ResourceModel;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['filter' => 'auth']);

$userAdd = ['auth', 'resource:' . ResourceModel::USER_ADD, 'csrf'];
$userEdit = ['auth', 'resource:' . ResourceModel::USER_EDIT, 'csrf'];
$routes->get('users', 'Users::list', ['filter' => ['auth', 'resource:' . ResourceModel::USER_VIEW]]);
$routes->match(['get', 'post'], 'users/new', 'Users::add', ['filter' => $userAdd]);
$routes->match(['get', 'post'], 'users/(:num)/edit', 'Users::edit/$1', ['filter' => $userEdit]);
$routes->post('users', 'Users::add', ['filter' => $userAdd]);
$routes->post('users/(:num)', 'Users::edit/$1', ['filter' => $userEdit]);
$routes->post('users/(:num)/delete', 'Users::delete/$1', ['filter' => ['auth', 'resource:' . ResourceModel::USER_DELETE, 'csrf']]);
$routes->post('users/(:num)/role', 'Users::assignRole/$1', ['filter' => ['auth', 'resource:' . ResourceModel::USER_ASSIGN_ROLE, 'csrf']]);

$roleAdd = ['auth', 'resource:' . ResourceModel::ROLE_ADD, 'csrf'];
$roleEdit = ['auth', 'resource:' . ResourceModel::ROLE_EDIT, 'csrf'];
$routes->get('roles', 'Roles::list', ['filter' => ['auth', 'resource:' . ResourceModel::ROLE_VIEW]]);
$routes->match(['get', 'post'], 'roles/new', 'Roles::add', ['filter' => $roleAdd]);
$routes->match(['get', 'post'], 'roles/(:num)/edit', 'Roles::edit/$1', ['filter' => $roleEdit]);
$routes->post('roles', 'Roles::add', ['filter' => $roleAdd]);
$routes->post('roles/(:num)', 'Roles::edit/$1', ['filter' => $roleEdit]);

$routes->get('permission-denied', 'Home::permissionDenied', ['filter' => 'auth']);
$routes->get('login', 'Login::index');
$routes->post('login', 'Login::authenticate', ['filter' => 'csrf']);
$routes->match(['get', 'post'], 'signup', 'Register::add', ['filter' => 'csrf']);
$routes->post('logout', 'Login::logout', ['filter' => ['auth', 'csrf']]);
$routes->get('health', 'Health::index');
