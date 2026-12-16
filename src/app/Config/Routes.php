<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Article::feed', ['as' => 'content']);
$routes->get('dashboard', 'Home::dashboard', ['as' => 'dashboard']);
$routes->post('language', 'LanguagePreference::select', ['as' => 'language-select', 'filter' => 'csrf']);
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
$routes->get('masterdata/content_type', 'Masterdata\\ContentType::index');
$routes->get('masterdata/content_type/list', 'Masterdata\\ContentType::list', ['as' => 'masterdata-content-type-list']);
$routes->get('masterdata/content_type/ajax_list', 'Masterdata\\ContentType::ajax_list', ['as' => 'masterdata-content-type-data']);
$routes->get('masterdata/content_type/add', 'Masterdata\\ContentType::add', ['as' => 'masterdata-content-type-add']);
$routes->post('masterdata/content_type/add', 'Masterdata\\ContentType::add', ['filter' => 'csrf']);
$routes->get('masterdata/content_type/view/(:num)', 'Masterdata\\ContentType::view/$1', ['as' => 'masterdata-content-type-view']);
$routes->get('masterdata/content_type/edit/(:num)', 'Masterdata\\ContentType::edit/$1', ['as' => 'masterdata-content-type-edit']);
$routes->post('masterdata/content_type/edit/(:num)', 'Masterdata\\ContentType::edit/$1', ['filter' => 'csrf']);
$routes->post('masterdata/content_type/delete/(:num)', 'Masterdata\\ContentType::delete/$1', ['as' => 'masterdata-content-type-delete', 'filter' => 'csrf']);

$routes->get('masterdata/report_type', 'Masterdata\\ReportType::index');
$routes->get('masterdata/report_type/list', 'Masterdata\\ReportType::list', ['as' => 'masterdata-report-type-list']);
$routes->get('masterdata/report_type/ajax_list', 'Masterdata\\ReportType::ajax_list', ['as' => 'masterdata-report-type-data']);
$routes->get('masterdata/report_type/add', 'Masterdata\\ReportType::add', ['as' => 'masterdata-report-type-add']);
$routes->post('masterdata/report_type/add', 'Masterdata\\ReportType::add', ['filter' => 'csrf']);
$routes->get('masterdata/report_type/view/(:num)', 'Masterdata\\ReportType::view/$1', ['as' => 'masterdata-report-type-view']);
$routes->get('masterdata/report_type/edit/(:num)', 'Masterdata\\ReportType::edit/$1', ['as' => 'masterdata-report-type-edit']);
$routes->post('masterdata/report_type/edit/(:num)', 'Masterdata\\ReportType::edit/$1', ['filter' => 'csrf']);
$routes->post('masterdata/report_type/delete/(:num)', 'Masterdata\\ReportType::delete/$1', ['as' => 'masterdata-report-type-delete', 'filter' => 'csrf']);


$routes->get('content', 'Content::index', ['as' => 'content-index']);
$routes->get('content/list', 'Content::list', ['as' => 'content-list']);
$routes->get('content/ajax_list', 'Content::ajax_list', ['as' => 'content-data']);
$routes->get('content/ajax_select_content_type', 'Content::ajax_select_content_type', ['as' => 'content-type-select']);
$routes->get('content/edit/(:num)/ajax_select_content_type', 'Content::ajax_select_content_type/$1', ['as' => 'content-edit-type-select']);
$routes->get('content/add', 'Content::add', ['as' => 'content-add']);
$routes->post('content/add', 'Content::add', ['filter' => 'csrf']);
$routes->get('content/view/(:num)', 'Content::view/$1', ['as' => 'content-view']);
$routes->get('content/edit/(:num)', 'Content::edit/$1', ['as' => 'content-edit']);
$routes->post('content/edit/(:num)', 'Content::edit/$1', ['filter' => 'csrf']);

$routes->get('content/(:num)/versions', 'ContentVersion::index/$1');
$routes->get('content/(:num)/versions/list', 'ContentVersion::list/$1', ['as' => 'content-version-list']);
$routes->get('content/(:num)/versions/ajax_list', 'ContentVersion::ajax_list/$1', ['as' => 'content-version-data']);
$routes->get('content/(:num)/versions/add', 'ContentVersion::add/$1', ['as' => 'content-version-add']);
$routes->post('content/(:num)/versions/add', 'ContentVersion::add/$1', ['filter' => 'csrf']);
$routes->get('content/(:num)/versions/view/(:num)', 'ContentVersion::view/$1/$2', ['as' => 'content-version-view']);
$routes->get('content/(:num)/versions/download/(:num)', 'ContentVersion::download/$1/$2', ['as' => 'content-version-download']);
$routes->match(['GET', 'HEAD'], 'content/(:num)/versions/media/(:num)', 'ContentVersion::media/$1/$2', ['as' => 'content-version-media']);
$routes->get('content/(:num)/versions/edit/(:num)', 'ContentVersion::edit/$1/$2', ['as' => 'content-version-edit']);
$routes->post('content/(:num)/versions/edit/(:num)', 'ContentVersion::edit/$1/$2', ['filter' => 'csrf']);

$routes->get('archive', 'Content::index', ['as' => 'archive-index']);
$routes->get('archive/list', 'Content::list', ['as' => 'archive-list']);
$routes->get('archive/ajax_list', 'Content::ajax_list', ['as' => 'archive-data']);
$routes->get('archive/view/(:num)', 'Content::view/$1', ['as' => 'archive-view']);
$routes->get('archive/(:num)/versions/list', 'ContentVersion::list/$1', ['as' => 'archive-version-list']);
$routes->get('archive/(:num)/versions/ajax_list', 'ContentVersion::ajax_list/$1', ['as' => 'archive-version-data']);
$routes->get('archive/(:num)/versions/add', 'ContentVersion::add/$1', ['as' => 'archive-version-add']);
$routes->post('archive/(:num)/versions/add', 'ContentVersion::add/$1', ['as' => 'archive-version-submit', 'filter' => 'csrf']);
$routes->get('archive/(:num)/versions/view/(:num)', 'ContentVersion::view/$1/$2', ['as' => 'archive-version-view']);
$routes->get('archive/(:num)/versions/download/(:num)', 'ContentVersion::download/$1/$2', ['as' => 'archive-version-download']);
$routes->match(['GET', 'HEAD'], 'archive/(:num)/versions/media/(:num)', 'ContentVersion::media/$1/$2', ['as' => 'archive-version-media']);
$routes->get('archive/(:num)/versions/edit/(:num)', 'ContentVersion::edit/$1/$2', ['as' => 'archive-version-edit']);
$routes->post('archive/(:num)/versions/edit/(:num)', 'ContentVersion::edit/$1/$2', ['as' => 'archive-version-revise', 'filter' => 'csrf']);

$routes->get('article', 'Article::index');
$routes->get('article/list', 'Article::list', ['as' => 'article-list']);
$routes->get('article/add', 'Article::add', ['as' => 'article-add']);
$routes->post('article/add', 'Article::add', ['filter' => 'csrf']);
$routes->get('article/add/browse', 'Article::browse', ['as' => 'article-add-browse']);
$routes->match(['GET', 'HEAD'], 'article/add/preview/(:num)', 'Article::preview/$1', ['as' => 'article-add-preview']);
$routes->get('article/edit/(:num)', 'Article::edit/$1', ['as' => 'article-edit']);
$routes->post('article/edit/(:num)', 'Article::edit/$1', ['filter' => 'csrf']);
$routes->get('article/edit/(:num)/browse', 'Article::browse/$1', ['as' => 'article-edit-browse']);
$routes->match(['GET', 'HEAD'], 'article/edit/(:num)/preview/(:num)', 'Article::preview/$2/$1', ['as' => 'article-edit-preview']);
$routes->get('article/view/(:num)', 'Article::view/$1', ['as' => 'article-view']);
$routes->match(['GET', 'HEAD'], 'article/view/(:num)/media/(:num)', 'Article::media/$1/$2', ['as' => 'article-media']);
$routes->match(['GET', 'HEAD'], 'articles/(:num)/media/(:num)', 'Article::feedMedia/$1/$2', ['as' => 'article-feed-media']);

$routes->post('articles/(:num)/report', 'Moderation::submitReport/$1', ['as' => 'article-report', 'filter' => 'csrf']);

foreach (['review', 'reports'] as $queue) {
    $routes->get($queue, 'Moderation::index/' . $queue);
    $routes->get($queue . '/content', 'Moderation::content/' . $queue, ['as' => $queue . '-content']);
    $routes->get($queue . '/content/(:num)', 'Moderation::version/' . $queue . '/$1', ['as' => $queue . '-version']);
    $routes->post($queue . '/content/(:num)/decision', 'Moderation::versionDecision/' . $queue . '/$1',
        ['as' => $queue . '-version-decision', 'filter' => 'csrf']);
    $routes->match(['GET', 'HEAD'], $queue . '/content/(:num)/media', 'Moderation::versionMedia/' . $queue . '/$1',
        ['as' => $queue . '-version-media']);

    $routes->get($queue . '/articles', 'Moderation::articles/' . $queue, ['as' => $queue . '-articles']);
    $routes->get($queue . '/articles/(:num)', 'Moderation::article/' . $queue . '/$1', ['as' => $queue . '-article']);
    $routes->post($queue . '/articles/(:num)/decision', 'Moderation::articleDecision/' . $queue . '/$1',
        ['as' => $queue . '-article-decision', 'filter' => 'csrf']);
    $routes->match(['GET', 'HEAD'], $queue . '/articles/(:num)/media/(:num)', 'Moderation::articleMedia/' . $queue . '/$1/$2',
        ['as' => $queue . '-article-media']);
}

$routes->get('health', 'Health::index');
