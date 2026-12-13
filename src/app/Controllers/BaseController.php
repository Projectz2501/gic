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
        $data += [
            'bootstrapCss'  => base_url('assets/vendor/bootstrap/bootstrap.min.css'),
            'appCss'        => base_url('assets/css/gic.css'),
            'contentUrl'    => site_url(),
            'showSignOut'   => $showSignOut,
            'sessionAction' => url_to($showSignOut ? 'sign-out' : 'sign-in'),
            'usersUrl'      => $this->hasAdministratorResource('USER_LIST') ? url_to('users-list') : null,
            'rolesUrl'      => $this->hasAdministratorResource('ROLE_LIST') ? url_to('roles-list') : null,
            'contentListUrl'  => $this->hasGrantedResource('CONTENT_LIST') ? url_to('content-list') : null,
            'articleListUrl'  => $this->hasGrantedResource('ARTICLE_LIST') ? url_to('article-list') : null,
            'articleAddUrl'   => $this->hasGrantedResource('ARTICLE_ADD') ? url_to('article-add') : null,
            'moderationMenus' => $this->moderationMenus(),
            'masterdataLinks' => $this->masterdataLinks(),
            'masterdataOpen'  => str_starts_with($view, 'masterdata/'),
            'message'       => session()->getFlashdata('message'),
            'titleInCard'   => false,
        ];
        $data['dataTableAssets'] = isset($data['dataTableUrl']) ? [
            'css'  => base_url('assets/vendor/datatables/dataTables.bootstrap5.min.css'),
            'core' => base_url('assets/vendor/datatables/dataTables.min.js'),
            'theme' => base_url('assets/vendor/datatables/dataTables.bootstrap5.min.js'),
            'lists' => base_url('assets/js/data-lists.js'),
        ] : null;

        return $this->response->noCache()->setStatusCode($status)->setBody(view($view, $data));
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

    private function moderationMenus(): array
    {
        $menus = [];
        foreach (['review' => 'REVIEW', 'reports' => 'REPORT'] as $route => $resource) {
            $links = [];
            if ($this->hasGrantedResource($resource . '_CONTENT')) {
                $links[] = ['url' => url_to($route . '-content'), 'label' => lang('Moderation.content')];
            }
            if ($this->hasGrantedResource($resource . '_ARTICLES')) {
                $links[] = ['url' => url_to($route . '-articles'), 'label' => lang('Moderation.articles')];
            }
            if ($links !== []) {
                $menus[] = ['label' => lang('Moderation.' . $route), 'links' => $links];
            }
        }

        return $menus;
    }

    private function masterdataLinks(): array
    {
        $links = [];
        if ($this->hasGrantedResource('MASTERDATA_CONTENT_TYPE_LIST')) {
            $links[] = ['url' => url_to('masterdata-content-type-list'), 'label' => lang('ContentType.title')];
        }
        if ($this->hasGrantedResource('MASTERDATA_REPORT_TYPE_LIST')) {
            $links[] = ['url' => url_to('masterdata-report-type-list'), 'label' => lang('ReportType.title')];
        }

        return $links;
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
