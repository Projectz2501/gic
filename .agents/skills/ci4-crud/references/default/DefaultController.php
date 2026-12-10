<?php

namespace App\Controllers;

use App\Models\DefaultModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class DefaultController extends BaseController
{
    private const RESOURCE = '{{MODULE_CODE}}';
    private const ROUTES = '{{ROUTE_NAME_PREFIX}}';
    private const VIEWS = '{{VIEW_DIRECTORY}}';
    private const LANGUAGE = '{{LANGUAGE_FILE}}';
    private const VALIDATION = '{{VALIDATION_GROUP}}';
    private const MAX_LENGTH = '{{DISPLAY_FIELD_LENGTH}}';

    private array $permissions = [];

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed('LIST') ?? redirect()->to($this->url('list'));
    }

    public function list(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('LIST')) !== null) {
            return $denial;
        }

        $model = model(DefaultModel::class);
        $rows = $this->listRows($model->listPage());
        $pager = $model->pager;

        return $this->renderPage(self::VIEWS . '/list', [
            'title'            => $this->text('title'),
            'rows'             => $rows,
            'listColumns'      => [DefaultModel::FIELD => $this->text('field')],
            'recordLinkColumn' => DefaultModel::FIELD,
            'addUrl'           => $this->allowed('ADD') ? $this->url('add') : null,
            'addLabel'         => $this->text('add'),
            'showActions'      => $this->allowed('EDIT') || $this->allowed('DELETE'),
            'emptyMessage'     => $this->text('empty'),
            'pagination'       => $pager->links(),
            'dataTableUrl'     => $this->url('data'),
            'dataTableStart'   => ($pager->getCurrentPage() - 1) * $pager->getPerPage(),
        ]);
    }

    public function ajax_list(): ResponseInterface
    {
        if (! $this->allowed('LIST')) {
            $status = is_int(session()->get(self::AUTH_USER_ID)) ? 403 : 401;

            return $this->response->noCache()->setStatusCode($status)->setJSON(['error' => lang('Gic.accessDenied')]);
        }

        $table = model(DefaultModel::class)->tableData($this->request->getGet());
        $table['data'] = array_map(static fn (array $row): array => [
            DefaultModel::FIELD => $row[DefaultModel::FIELD],
            'viewUrl'           => $row['viewUrl'],
            'actions'           => view('gic/crud/actions', $row['actions']),
        ], $this->listRows($table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ADD')) !== null) {
            return $denial;
        }

        if ($this->request->getMethod() === 'POST') {
            return $this->save($this->url('add'), null);
        } else {
            return $this->form('frmadd', $this->url('add'), null);
        }
    }

    public function view(int $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('VIEW')) !== null) {
            return $denial;
        }

        $record = $this->findRecord($id);

        return $this->renderPage(self::VIEWS . '/frmview', [
            'title'         => $this->text('view'),
            'titleInCard'   => true,
            'detailFields'  => [$this->text('field') => $record[DefaultModel::FIELD]],
            'detailActions' => $this->actions($id),
            'backUrl'       => $this->backUrl(),
            'backLabel'     => $this->text('back'),
        ]);
    }

    public function edit(int $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('EDIT')) !== null) {
            return $denial;
        }

        $record = $this->findRecord($id);
        $formUrl = $this->url('edit', $id);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $id);
        } else {
            return $this->form('frmedit', $formUrl, $record);
        }
    }

    public function delete(int $id): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405)->setHeader('Allow', 'POST');
        }

        if (($denial = $this->denyUnlessAllowed('DELETE')) !== null) {
            return $denial;
        }

        $this->findRecord($id);
        try {
            $deleted = model(DefaultModel::class)->removeRecord($id, session()->get(self::AUTH_USER_ID));
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not delete record {id}.', ['id' => $id]);
            $deleted = false;
        }

        return redirect()->to($this->backUrl(), 303)
            ->with('message', $this->notice($deleted ? 'deleted' : 'deleteFailed', $deleted ? 'alert-success' : 'alert-danger'))
            ->withCookies();
    }

    private function save(string $formUrl, ?int $id): RedirectResponse
    {
        $field = $this->request->getPost(DefaultModel::FIELD);
        $values = [DefaultModel::FIELD => is_string($field) ? trim($field) : ''];

        if (! $this->validateData($values, self::VALIDATION)) {
            return $this->formFailure($formUrl, $values, 'checkFields');
        }

        $model = model(DefaultModel::class);
        try {
            $saved = $id === null ? $model->insert($values) !== false : $model->update($id, $values);
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save managed record.');
            $saved = false;
        }

        if (! $saved) {
            return $this->formFailure($formUrl, $values, 'saveFailed');
        }

        return redirect()->to($this->backUrl(), 303)
            ->with('message', $this->notice($id === null ? 'created' : 'updated', 'alert-success'))
            ->withCookies();
    }

    private function formFailure(string $formUrl, array $values, string $message): RedirectResponse
    {
        $values[DefaultModel::FIELD] = mb_substr($values[DefaultModel::FIELD], 0, (int) self::MAX_LENGTH);
        service('superglobals')->setPostArray($values);
        $this->request->setGlobal('post', $values);

        return redirect()->to($formUrl, 303)
            ->withInput()
            ->with('message', $this->notice($message, 'alert-danger'))
            ->withCookies();
    }

    private function form(string $view, string $url, ?array $record): ResponseInterface
    {
        helper('form');
        $field = DefaultModel::FIELD;
        $value = old($field, $record[$field] ?? '', false);

        return $this->renderPage(self::VIEWS . '/' . $view, [
            'title'       => $this->text($record === null ? 'add' : 'edit'),
            'titleInCard' => true,
            'formUrl'     => $url,
            'backUrl'     => $this->backUrl(),
            'saveLabel'   => $this->text('save'),
            'errors'      => validation_errors(),
            'fieldName'   => $field,
            'fieldLabel'  => $this->text('field'),
            'fieldLength' => self::MAX_LENGTH,
            'fieldValue'  => is_string($value) ? $value : '',
        ]);
    }

    private function listRows(array $rows): array
    {
        foreach ($rows as &$row) {
            $id = (int) $row[DefaultModel::KEY];
            $row['viewUrl'] = $this->allowed('VIEW') ? $this->url('view', $id) : null;
            $row['actions'] = $this->actions($id);
        }
        unset($row);

        return $rows;
    }

    private function actions(int $id): array
    {
        return [
            'editUrl'     => $this->allowed('EDIT') ? $this->url('edit', $id) : null,
            'deleteUrl'   => $this->allowed('DELETE') ? $this->url('delete', $id) : null,
            'editLabel'   => $this->text('edit'),
            'deleteLabel' => $this->text('delete'),
        ];
    }

    private function findRecord(int $id): array
    {
        $record = $id > 0 ? model(DefaultModel::class)->record($id) : null;
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $record;
    }

    private function denyUnlessAllowed(string $action): ?ResponseInterface
    {
        if (! is_int(session()->get(self::AUTH_USER_ID))) {
            return redirect()->route('sign-in');
        }

        return $this->allowed($action) ? null : $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
    }

    private function allowed(string $action): bool
    {
        $actor = session()->get(self::AUTH_USER_ID);

        // Add the target module's role or tenant restrictions here when applicable.
        return $this->permissions[$action] ??= is_int($actor)
            && model(UserModel::class)->hasResource($actor, self::RESOURCE . '_' . $action);
    }

    private function url(string $action, int ...$arguments): string
    {
        return url_to(self::ROUTES . '-' . $action, ...$arguments);
    }

    private function backUrl(): string
    {
        return $this->allowed('LIST') ? $this->url('list') : url_to('content');
    }

    private function notice(string $key, string $class): array
    {
        return ['class' => $class, 'message' => $this->text($key)];
    }

    private function text(string $key): string
    {
        return lang(self::LANGUAGE . '.' . $key);
    }
}
