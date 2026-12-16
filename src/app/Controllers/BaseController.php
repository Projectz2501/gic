<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    protected const AUTH_USER_ID = 'gic_user_id';

    protected $helpers = ['url'];

    private ?array $administratorResources = null;
    private ?array $grantedResources = null;

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    protected function renderPage(string $view, array $data, int $status = 200): ResponseInterface
    {
        $showSignOut = is_int(session()->get(self::AUTH_USER_ID));
        $path = trim($this->request->getUri()->getRoutePath(), '/');
        $navigation = $this->navigation($path);
        $locale = $this->request->getLocale();
        $query = $this->request->getUri()->getQuery();
        $data += [
            'bootstrapCss' => base_url('assets/vendor/bootstrap/bootstrap.min.css'),
            'appCss' => $this->assetUrl('assets/css/gic.css'),
            'dialogScript' => $this->assetUrl('assets/js/moderation-dialog.js'),
            'contentUrl' => url_to('content'),
            'locale' => $locale,
            'languageAction' => url_to('language-select'),
            'languageReturn' => $path . ($query === '' ? '' : '?' . $query),
            'languages' => [
                ['locale' => 'pt-PT', 'title' => lang('Gic.portuguese', [], 'pt-PT'), 'flag' => base_url('assets/images/flags/pt.png')],
                ['locale' => 'en', 'title' => lang('Gic.english', [], 'en'), 'flag' => base_url('assets/images/flags/gb.png')],
            ],
            'workspaceUrl' => $navigation['workspaceUrl'],
            'navigationLinks' => $navigation['links'],
            'navigationGroups' => $navigation['groups'],
            'publicLayout' => ! $showSignOut,
            'showSignOut' => $showSignOut,
            'sessionAction' => url_to($showSignOut ? 'sign-out' : 'sign-in'),
            'backUrl' => null,
            'message' => session()->getFlashdata('message'),
            'titleInCard' => false,
        ];
        $data['dataTableAssets'] = isset($data['dataTableUrl']) ? [
            'css'  => base_url('assets/vendor/datatables/dataTables.bootstrap5.min.css'),
            'core' => base_url('assets/vendor/datatables/dataTables.min.js'),
            'theme' => base_url('assets/vendor/datatables/dataTables.bootstrap5.min.js'),
            'lists' => $this->assetUrl('assets/js/data-lists.js'),
        ] : null;
        $data['breadcrumbs'] = $data['publicLayout'] ? [] : $this->breadcrumbs($navigation, $data);

        return $this->response->noCache()->setHeader('Content-Language', $locale)
            ->setStatusCode($status)->setBody(view($view, $data));
    }

    protected function hasAdministratorResource(string $resource): bool
    {
        if ($this->administratorResources === null) {
            $userId = session()->get(self::AUTH_USER_ID);
            $this->administratorResources = is_int($userId)
                ? model(UserModel::class)->administratorResources($userId)
                : [];
        }

        return in_array($resource, $this->administratorResources, true);
    }

    protected function hasGrantedResource(string $resource): bool
    {
        if ($this->grantedResources === null) {
            $userId = session()->get(self::AUTH_USER_ID);
            $this->grantedResources = is_int($userId)
                ? model(UserModel::class)->grantedResources($userId)
                : [];
        }

        return in_array($resource, $this->grantedResources, true);
    }

    protected function assetUrl(string $path): string
    {
        return base_url($path) . '?v=' . filemtime(FCPATH . $path);
    }

    private function breadcrumbs(array $navigation, array $data): array
    {
        $route = service('router')->getMatchedRouteOptions()['as'] ?? null;
        if ($route === 'dashboard') {
            return [];
        }

        $hasDashboard = $this->hasGrantedResource('DASHBOARD_VIEW');
        $trail = [[
            'label' => lang($hasDashboard ? 'Gic.dashboard' : 'Gic.feed'),
            'url' => url_to($hasDashboard ? 'dashboard' : 'content'),
        ]];
        $links = array_merge($navigation['links'], ...array_column($navigation['groups'], 'links'));
        foreach ($links as $link) {
            if ($link['active'] && $link['route'] !== $route) {
                $trail[] = ['label' => $link['breadcrumbLabel'] ?? $link['label'], 'url' => $link['url']];
                break;
            }
        }

        return array_merge($trail, $data['breadcrumbParents'] ?? [], [[
            'label' => $data['breadcrumbTitle'] ?? $data['title'],
            'url' => null,
        ]]);
    }

    private function navigation(string $path): array
    {
        $links = [];
        if ($this->hasGrantedResource('DASHBOARD_VIEW')) {
            $links[] = $this->navigationLink($path, 'dashboard', 'dashboard', 'Gic.dashboard');
        }
        if ($this->hasGrantedResource('CONTENT_LIST')) {
            $links[] = $this->navigationLink($path, 'content', 'content-list', 'Gic.contentLibrary');
        }
        if ($this->hasGrantedResource('ARCHIVE_LIST')) {
            $links[] = $this->navigationLink($path, 'archive', 'archive-list', 'Gic.contentArchive');
        }
        if ($this->hasGrantedResource('ARTICLE_LIST')) {
            $links[] = $this->navigationLink($path, 'article', 'article-list', 'Article.title');
        } elseif ($this->hasGrantedResource('ARTICLE_ADD')) {
            $links[] = $this->navigationLink($path, 'article/add', 'article-add', 'Article.add');
        }
        $groups = [];
        foreach (['review' => 'REVIEW', 'reports' => 'REPORT'] as $route => $resource) {
            $groupLinks = [];
            if ($this->hasGrantedResource($resource . '_CONTENT')) {
                $groupLinks[] = $this->navigationLink($path, $route . '/content', $route . '-content', 'Moderation.content')
                    + ['breadcrumbLabel' => lang('Moderation.' . $route . 'Content')];
            }
            if ($this->hasGrantedResource($resource . '_ARTICLES')) {
                $groupLinks[] = $this->navigationLink($path, $route . '/articles', $route . '-articles', 'Moderation.articles')
                    + ['breadcrumbLabel' => lang('Moderation.' . $route . 'Articles')];
            }
            if ($groupLinks !== []) {
                $groups[] = ['label' => lang('Moderation.' . $route), 'links' => $groupLinks];
            }
        }

        $adminLinks = [];
        if ($this->hasAdministratorResource('USER_LIST')) {
            $adminLinks[] = $this->navigationLink($path, 'users', 'users-list', 'Users.title');
        }
        if ($this->hasAdministratorResource('ROLE_LIST')) {
            $adminLinks[] = $this->navigationLink($path, 'roles', 'roles-list', 'Roles.title');
        }
        if ($this->hasGrantedResource('MASTERDATA_CONTENT_TYPE_LIST')) {
            $adminLinks[] = $this->navigationLink($path, 'masterdata/content_type', 'masterdata-content-type-list', 'ContentType.title');
        }
        if ($this->hasGrantedResource('MASTERDATA_REPORT_TYPE_LIST')) {
            $adminLinks[] = $this->navigationLink($path, 'masterdata/report_type', 'masterdata-report-type-list', 'ReportType.title');
        }
        if ($adminLinks !== []) {
            $groups[] = ['label' => lang('Gic.administration'), 'links' => $adminLinks];
        }

        $workspaceUrl = $links[0]['url'] ?? $groups[0]['links'][0]['url'] ?? null;
        $links[] = $this->navigationLink($path, '', 'content', 'Gic.feed');

        return ['workspaceUrl' => $workspaceUrl, 'links' => $links, 'groups' => $groups];
    }

    private function navigationLink(string $path, string $prefix, string $route, string $label): array
    {
        return [
            'route' => $route,
            'url' => url_to($route),
            'label' => lang($label),
            'active' => $path === $prefix || str_starts_with($path, $prefix . '/'),
        ];
    }

    protected function takePostedPassword(): mixed
    {
        $password = $this->request->getPost('password');
        // The development toolbar can inspect remaining POST fields.
        $post = service('superglobals')->unsetPost('password')->getPostArray();
        $this->request->setGlobal('post', $post);

        return $password;
    }
}
