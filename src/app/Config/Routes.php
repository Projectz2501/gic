<?php

use App\Models\ResourceModel;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['filter' => 'auth']);
$manageAccess = 'resource:' . ResourceModel::ACCESS_MANAGE;
$viewUsers = 'resource:' . ResourceModel::USERS_VIEW . ',' . ResourceModel::ACCESS_MANAGE;
$routes->get('users', 'Users::index', ['filter' => ['auth', $viewUsers]]);
$routes->get('users/new', 'Users::edit', ['filter' => ['auth', $manageAccess]]);
$routes->post('users', 'Users::save', ['filter' => ['auth', $manageAccess, 'csrf']]);
$routes->get('users/(:num)/edit', 'Users::edit/$1', ['filter' => ['auth', $manageAccess]]);
$routes->post('users/(:num)', 'Users::save/$1', ['filter' => ['auth', $manageAccess, 'csrf']]);
$routes->post('users/(:num)/delete', 'Users::delete/$1', ['filter' => ['auth', $manageAccess, 'csrf']]);
$routes->post('users/(:num)/role', 'Users::assignRole/$1', ['filter' => ['auth', $manageAccess, 'csrf']]);
$routes->get('roles', 'Roles::index', ['filter' => ['auth', $manageAccess]]);
$routes->post('roles', 'Roles::save', ['filter' => ['auth', $manageAccess, 'csrf']]);
$routes->post('roles/(:num)', 'Roles::save/$1', ['filter' => ['auth', $manageAccess, 'csrf']]);
$routes->get('permission-denied', 'Home::permissionDenied', ['filter' => 'auth']);
$routes->get('login', 'Login::index');
$routes->post('login', 'Login::authenticate', ['filter' => 'csrf']);
$routes->get('signup', 'Register::index');
$routes->post('signup', 'Register::create', ['filter' => 'csrf']);
$routes->post('logout', 'Login::logout', ['filter' => ['auth', 'csrf']]);
$routes->get('health', 'Health::index');
