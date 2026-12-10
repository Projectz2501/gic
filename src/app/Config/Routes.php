<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['as' => 'content']);
$routes->get('dashboard', 'Home::dashboard', ['as' => 'dashboard']);
$routes->get('sign-in', 'Auth::signIn', ['as' => 'sign-in']);
$routes->post('sign-in', 'Auth::signIn', ['filter' => 'csrf']);
$routes->post('sign-out', 'Auth::signOut', ['as' => 'sign-out', 'filter' => 'csrf']);
$routes->get('users', 'Users::index');
$routes->get('users/list', 'Users::list', ['as' => 'users-list']);
$routes->get('users/ajax_list', 'Users::ajax_list', ['as' => 'users-data']);
$routes->get('users/add', 'Users::add', ['as' => 'users-add']);
$routes->post('users/add', 'Users::add', ['filter' => 'csrf']);
$routes->get('users/view/(:num)', 'Users::view/$1', ['as' => 'users-view']);
$routes->get('users/edit/(:num)', 'Users::edit/$1', ['as' => 'users-edit']);
$routes->post('users/edit/(:num)', 'Users::edit/$1', ['filter' => 'csrf']);
$routes->post('users/delete/(:num)', 'Users::delete/$1', ['as' => 'users-delete', 'filter' => 'csrf']);
$routes->get('roles', 'Roles::index');
$routes->get('roles/list', 'Roles::list', ['as' => 'roles-list']);
$routes->get('roles/ajax_list', 'Roles::ajax_list', ['as' => 'roles-data']);
$routes->get('roles/add', 'Roles::add', ['as' => 'roles-add']);
$routes->post('roles/add', 'Roles::add', ['filter' => 'csrf']);
$routes->get('roles/view/(:num)', 'Roles::view/$1', ['as' => 'roles-view']);
$routes->get('roles/edit/(:num)', 'Roles::edit/$1', ['as' => 'roles-edit']);
$routes->post('roles/edit/(:num)', 'Roles::edit/$1', ['filter' => 'csrf']);
$routes->post('roles/delete/(:num)', 'Roles::delete/$1', ['as' => 'roles-delete', 'filter' => 'csrf']);
$routes->get('health', 'Health::index');
