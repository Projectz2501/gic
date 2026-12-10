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
$routes->get('users/view/(:num)', 'Users::view/$1', ['as' => 'users-view']);
$routes->get('health', 'Health::index');
