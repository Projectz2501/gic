<?php

namespace App\Controllers\Masterdata;

use App\Libraries\LocalizedLabels;
use App\Controllers\BaseController;
use App\Models\Masterdata\TypeModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

abstract class TypeController extends BaseController
{
    private const ID_RANGE = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
    private const LIST_COLUMNS = [
        TypeModel::FIELD => 'Masterdata.name',
        'code'           => 'Masterdata.code',
        'status_name'    => 'Masterdata.status',
    ];

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed('LIST') ?? redirect()->to($this->url('list'));
    }

    public function list(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('LIST')) !== null) {
            return $denial;
        }

        $model = $this->typeModel();
        $rows = $this->listRows($model->listPage());
        $pager = $model->pager;

        return $this->renderPage(static::VIEWS . '/list', [
            'title'            => $this->text('title'),
            'rows'             => $rows,
            'listColumns'      => array_map('lang', self::LIST_COLUMNS),
            'recordNameColumn' => TypeModel::FIELD,
            'addUrl'           => $this->allowed('ADD') ? $this->url('add') : null,
            'addLabel'         => $this->text('add'),
            'showActions'      => $this->allowed('VIEW') || $this->allowed('EDIT') || $this->allowed('DELETE'),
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

        $table = $this->typeModel()->tableData($this->request->getGet());
        $table['data'] = array_map(static fn (array $row): array => array_intersect_key($row, self::LIST_COLUMNS) + [
            'actions' => view('gic/crud/actions', ['actions' => $row['actions']]),
        ], $this->listRows($table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ADD')) !== null) {
            return $denial;
        }

        $formUrl = $this->url('add');
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, null);
        } else {
            return $this->form('frmadd', $formUrl, null);
        }
    }

    public function view(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('VIEW')) !== null) {
            return $denial;
        }

        $record = $this->findRecord($id);
        $name = LocalizedLabels::namedType(lcfirst(static::LANGUAGE), $record['code'], $record['name']);

        return $this->renderPage(static::VIEWS . '/frmview', [
            'title'         => $this->text('view'),
            'breadcrumbTitle' => $name,
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                lang('Masterdata.name')   => $name,
                lang('Masterdata.code')   => $record['code'],
                lang('Masterdata.status') => LocalizedLabels::label('status', $record['status_code'], $record['status_name']),
                lang('Gic.created')       => LocalizedLabels::date($record['created_at']),
                lang('Gic.createdBy')     => $record['created_by_name'],
                lang('Gic.updated')       => LocalizedLabels::date($record['updated_at']),
                lang('Gic.updatedBy')     => $record['updated_by_name'],
            ], static fn ($value): bool => $value !== null),
            'detailActions' => $this->actions($record),
            'backUrl'       => $this->backUrl(),
        ]);
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('EDIT')) !== null) {
            return $denial;
        }

        $record = $this->findRecord($id);
        if ($record['status_code'] === ST_DELETED) {
            return $this->renderPage('gic/page', ['title' => lang('Masterdata.noLongerEditable')], 409);
        }

        $model = static::MODEL;
        $recordId = (int) $record[$model::KEY];
        $formUrl = $this->url('edit', $recordId);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $recordId);
        } else {
            return $this->form('frmedit', $formUrl, $record);
        }
    }

    public function delete(string $id): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405)->setHeader('Allow', 'POST');
        }

        if (($denial = $this->denyUnlessAllowed('DELETE')) !== null) {
            return $denial;
        }

        $model = $this->typeModel();
        $recordId = (int) $this->findRecord($id)[$model::KEY];
        try {
            $error = $model->removeRecord($recordId, session()->get(self::AUTH_USER_ID));
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not archive {type} record {id}.', ['type' => static::RESOURCE, 'id' => $recordId]);
            $error = 'archiveFailed';
        }

        $destination = $error !== null && $this->allowed('VIEW') ? $this->url('view', $recordId) : $this->backUrl();

        return redirect()->to($destination, 303)
            ->with('message', $this->notice($error ?? 'archived', $error === null ? 'alert-success' : 'alert-danger'))
            ->withCookies();
    }

    private function save(string $formUrl, ?int $id): RedirectResponse
    {
        $values = [];
        foreach (['code', 'name', 'status_id'] as $field) {
            $value = $this->request->getPost($field);
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        if (! $this->validateData($values, static::VALIDATION)) {
            return $this->formFailure($formUrl, $values, 'checkFields');
        }

        try {
            $error = $this->typeModel()->saveRecord($id, session()->get(self::AUTH_USER_ID), $values);
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save {type} record.', ['type' => static::RESOURCE]);
            $error = 'saveFailed';
        }

        if ($error !== null) {
            if ($error === 'invalidStatus') {
                $this->validator->setError('status_id', lang('Masterdata.invalidStatus'));
                return $this->formFailure($formUrl, $values, 'checkFields');
            }

            return $this->formFailure($formUrl, $values, $error);
        }

        return redirect()->to($this->backUrl(), 303)
            ->with('message', $this->notice($id === null ? 'created' : 'updated', 'alert-success'))
            ->withCookies();
    }

    private function formFailure(string $formUrl, array $values, string $message): RedirectResponse
    {
        $model = static::MODEL;
        $values['code'] = mb_substr($values['code'], 0, $model::TEXT_LENGTH);
        $values['name'] = mb_substr($values['name'], 0, $model::TEXT_LENGTH);
        $values['status_id'] = substr($values['status_id'], 0, 10);
        service('superglobals')->setPostArray($values);
        $this->request->setGlobal('post', $values);

        return redirect()->to($formUrl, 303)
            ->withInput()
            ->with('message', $this->notice($message, 'alert-danger'))
            ->withCookies();
    }

    private function form(string $view, string $formUrl, ?array $record): ResponseInterface
    {
        helper('form');
        $errors = validation_errors();
        $model = $this->typeModel();
        $statuses = $model->editableStatuses();
        $defaults = $record ?? ['status_id' => array_key_first($statuses)];
        $values = [];
        foreach (['code', 'name', 'status_id'] as $field) {
            $value = old($field, $defaults[$field] ?? '', false);
            $values[$field] = is_scalar($value) ? (string) $value : '';
        }

        return $this->renderPage(static::VIEWS . '/' . $view, [
            'title'       => $this->text($record === null ? 'add' : 'edit'),
            'titleInCard' => true,
            'formUrl'     => $formUrl,
            'backUrl'     => $this->backUrl(),
            'saveLabel'   => lang('Masterdata.save'),
            'errors'      => $errors,
            'form_values' => $values,
            'statuses'    => $statuses,
            'fieldLength' => $model::TEXT_LENGTH,
        ]);
    }

    private function listRows(array $rows): array
    {
        $model = static::MODEL;
        foreach ($rows as &$row) {
            $row['name'] = LocalizedLabels::namedType(lcfirst(static::LANGUAGE), $row['code'], $row['name']);
            $row['status_name'] = LocalizedLabels::label('status', $row['status_code'], $row['status_name']);
            $row['actions'] = ['viewUrl' => $this->allowed('VIEW') ? $this->url('view', (int) $row[$model::KEY]) : null]
                + $this->actions($row);
        }
        unset($row);

        return $rows;
    }

    private function actions(array $record): array
    {
        $model = static::MODEL;
        $id = (int) $record[$model::KEY];
        $editable = $record['status_code'] !== ST_DELETED;

        return [
            'editUrl'     => $editable && $this->allowed('EDIT') ? $this->url('edit', $id) : null,
            'deleteUrl'   => $editable && $this->allowed('DELETE') ? $this->url('delete', $id) : null,
            'editLabel'   => $this->text('edit'),
            'deleteLabel' => lang('Masterdata.archive'),
            'deleteIcon'  => 'archive',
        ];
    }

    private function findRecord(string $id): array
    {
        $recordId = filter_var($id, FILTER_VALIDATE_INT, self::ID_RANGE);
        $record = $recordId === false ? null : $this->typeModel()->record($recordId);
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
        return $this->hasGrantedResource(static::RESOURCE . '_' . $action);
    }

    private function url(string $action, int ...$arguments): string
    {
        return url_to(static::ROUTES . '-' . $action, ...$arguments);
    }

    private function backUrl(): string
    {
        return $this->allowed('LIST') ? $this->url('list') : url_to('content');
    }

    private function notice(string $key, string $class): array
    {
        return ['class' => $class, 'message' => lang('Masterdata.' . $key)];
    }

    private function text(string $key): string
    {
        return lang(static::LANGUAGE . '.' . $key);
    }

    private function typeModel(): TypeModel
    {
        return model(static::MODEL);
    }
}
