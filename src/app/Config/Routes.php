<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index', ['as' => 'content']);
$routes->get('dashboard', 'Home::dashboard', ['as' => 'dashboard']);
$routes->get('sign-in', 'Auth::signIn', ['as' => 'sign-in']);
$routes->post('sign-in', 'Auth::signIn', ['filter' => 'csrf']);
$routes->post('sign-out', 'Auth::signOut', ['as' => 'sign-out', 'filter' => 'csrf']);
$routes->get('health', 'Health::index');
