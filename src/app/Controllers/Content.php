<?php

namespace App\Controllers;

use App\Libraries\LocalizedLabels;
use App\Controllers\Traits\ContentActions;
use App\Models\ContentModel;
use App\Models\ContentVersionModel;
use App\Models\Masterdata\ContentTypeModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\ContentPayload;

class Content extends BaseController
{
    use ContentActions;

    private const LIST_COLUMNS = [
        ContentModel::FIELD => 'Content.name',
        'type_name'         => 'Content.type',
        'status_name'       => 'Content.status',
        'anonymous_label'   => 'Content.anonymous',
    ];

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed($this->contentResource('LIST')) ?? redirect()->route($this->contentRoute('list'));
    }

    public function list(): ResponseInterface
    {
        $resource = $this->contentResource('LIST');
        if (($denial = $this->denyUnlessAllowed($resource)) !== null) {
            return $denial;
        }

        $model = model(ContentModel::class);
        $rows = $this->listRows($model->listPage($this->ownerId($resource), $this->inArchive()));
        $pager = $model->pager;

        return $this->renderPage('content/list', [
            'title'            => lang($this->inArchive() ? 'Gic.contentArchive' : 'Gic.contentLibrary'),
            'rows'             => $rows,
            'listColumns'      => array_map('lang', self::LIST_COLUMNS),
            'recordNameColumn' => ContentModel::FIELD,
            'addUrl'           => ! $this->inArchive() && $this->hasGrantedResource('CONTENT_ADD') ? url_to('content-add') : null,
            'addLabel'         => lang('Content.add'),
            'showActions'      => $this->hasGrantedResource($this->contentResource('VIEW'))
                || (! $this->inArchive() && $this->hasGrantedResource('CONTENT_EDIT'))
                || $this->hasGrantedResource($this->contentResource('VERSION_LIST')),
            'emptyMessage'     => lang('Content.empty'),
            'pagination'       => $pager->links(),
            'dataTableUrl'     => url_to($this->contentRoute('data')),
            'dataTableStart'   => ($pager->getCurrentPage() - 1) * $pager->getPerPage(),
        ]);
    }

    public function ajax_list(): ResponseInterface
    {
        $resource = $this->contentResource('LIST');
        if (! $this->hasGrantedResource($resource)) {
            return $this->deniedJson();
        }

        $table = model(ContentModel::class)->tableData($this->request->getGet(), $this->ownerId($resource), $this->inArchive());
        $table['data'] = array_map(static fn (array $row): array => array_intersect_key($row, self::LIST_COLUMNS) + [
            'actions' => view('gic/crud/actions', ['actions' => $row['actions']]),
        ], $this->listRows($table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function ajax_select_content_type(?string $id = null): ResponseInterface
    {
        $resource = $id === null ? 'CONTENT_ADD' : 'CONTENT_EDIT';
        if (! $this->hasGrantedResource($resource)) {
            return $this->deniedJson();
        }
        if ($id !== null) {
            $this->findRecord($id, $resource);
        }

        $term = $this->request->getGet('term');
        $term = is_string($term) ? mb_substr(trim($term), 0, 100) : '';
        $page = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        $result = model(ContentTypeModel::class)->searchSelectableTypes($term, $page ?: 1);

        return $this->response->noCache()->setJSON([
            'results'    => array_map($this->typeOption(...), $result['rows']),
            'pagination' => ['more' => $result['more']],
        ]);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_ADD')) !== null) {
            return $denial;
        }

        $formUrl = url_to('content-add');
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, null);
        } else {
            return $this->form('frmadd', $formUrl, null);
        }
    }

    public function view(string $id): ResponseInterface
    {
        $resource = $this->contentResource('VIEW');
        if (($denial = $this->denyUnlessAllowed($resource)) !== null) {
            return $denial;
        }

        $record = $this->findRecord($id, $resource);
        $anonymous = $this->inArchive() && (int) $record['is_anonymous'] === 1;

        return $this->renderPage('content/frmview', [
            'title'         => lang('Content.view'),
            'breadcrumbTitle' => $record['name'],
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                lang('Content.name')      => $record['name'],
                lang('Content.type')      => LocalizedLabels::namedType('contentType', $record['type_code'], $record['type_name']),
                lang('Content.status')    => LocalizedLabels::label('status', $record['status_code'], $record['status_name']),
                lang('Content.anonymous') => $this->anonymityLabel($record),
                lang('Gic.created')       => LocalizedLabels::date($record['created_at']),
                lang('Gic.createdBy')     => $anonymous ? null : $record['created_by_name'],
                lang('Gic.updated')       => LocalizedLabels::date($record['updated_at']),
                lang('Gic.updatedBy')     => $anonymous ? null : $record['updated_by_name'],
            ], static fn ($value): bool => $value !== null),
            'detailActions' => $this->actions($record),
            'backUrl'       => $this->backUrl(),
        ]);
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_EDIT')) !== null) {
            return $denial;
        }

        $record = $this->findRecord($id, 'CONTENT_EDIT');
        $formUrl = url_to('content-edit', $record[ContentModel::KEY]);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $record);
        } else {
            return $this->form('frmedit', $formUrl, $record);
        }
    }

    private function save(string $formUrl, ?array $record): RedirectResponse
    {
        $anonymous = $this->postedText('is_anonymous');
        $hasAnonymousValue = in_array($anonymous, ['0', '1'], true);
        $values = [
            'name'            => trim($this->postedText('name')),
            'content_type_id' => $this->postedText('content_type_id'),
            'text'            => $this->postedText('text'),
            'is_anonymous'    => $hasAnonymousValue ? $anonymous : (string) ($record['is_anonymous'] ?? '0'),
        ];

        if (! $this->validateData($values, 'contentForm')) {
            return $this->formFailure($formUrl, $values);
        }

        $typeId = (int) $values['content_type_id'];
        $typeChanged = $record === null || (int) $record['content_type_id'] !== $typeId;
        $type = $typeChanged ? model(ContentTypeModel::class)->selectableType($typeId) : ['code' => $record['type_code']];
        $typeCode = strtoupper($type['code'] ?? '');
        if (! array_key_exists($typeCode, ContentPayload::FORMATS)) {
            $this->validator->setError('content_type_id', lang('Content.invalidType'));

            return $this->formFailure($formUrl, $values);
        }

        $payload = $this->preparePayload($typeCode, $values['text'], $typeChanged);
        if ($this->validator->getErrors() !== []) {
            return $this->formFailure($formUrl, $values);
        }

        $model = model(ContentModel::class);
        $statusId = $record === null ? null : model(ContentVersionModel::class)->workflowStatusId(ST_SUBMITTED);

        $fields = ['name' => $values['name'], 'content_type_id' => $typeId];
        if ($record === null || $hasAnonymousValue) {
            $fields['is_anonymous'] = (int) $values['is_anonymous'];
        }

        try {
            $error = $record === null
                ? $model->createWithVersion($fields, $payload, $typeCode, $this->actorId())
                : $model->updateWithVersion((int) $record[ContentModel::KEY], $this->ownerId('CONTENT_EDIT'), $fields, $payload, $typeCode, $statusId, $this->actorId());
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save content and its version.');
            $error = 'saveFailed';
        }

        if ($error !== null && $error !== 'unchanged') {
            if ($error === 'invalidType') {
                $this->validator->setError('content_type_id', lang('Content.invalidType'));
            }

            return $this->formFailure($formUrl, $values, $error);
        }

        return redirect()->to($this->backUrl(), 303)
            ->with('message', $this->notice(
                $error ?? ($record === null ? 'created' : 'updated'),
                $error === null ? 'alert-success' : 'alert-info',
            ))
            ->withCookies();
    }

    private function form(string $view, string $formUrl, ?array $record): ResponseInterface
    {
        helper('form');
        $errors = validation_errors();
        $types = model(ContentTypeModel::class);
        $selectedId = $this->oldText('content_type_id', (string) ($record['content_type_id'] ?? ''));
        $choices = array_column($types->searchSelectableTypes('', 1)['rows'], null, ContentTypeModel::KEY);
        if ($record !== null && ! isset($choices[$record['content_type_id']])) {
            $choices[$record['content_type_id']] = [
                ContentTypeModel::KEY => $record['content_type_id'],
                'name'                => $record['type_name'],
                'code'                => $record['type_code'],
            ];
        }
        if (! isset($choices[$selectedId]) && ctype_digit($selectedId)) {
            $selected = $types->selectableType((int) $selectedId);
            if ($selected !== null) {
                $choices[$selectedId] = $selected;
            }
        }

        return $this->renderPage('content/' . $view, [
            'title'             => lang($record === null ? 'Content.add' : 'Content.edit'),
            'titleInCard'       => true,
            'formUrl'           => $formUrl,
            'backUrl'           => $this->backUrl(),
            'saveLabel'         => lang('Content.save'),
            'errors'            => $errors,
            'form_values'       => [
                'name'            => $this->oldText('name', $record['name'] ?? ''),
                'content_type_id' => $selectedId,
                'text'            => $this->oldText('text'),
                'is_anonymous'    => $this->oldText('is_anonymous', (string) ($record['is_anonymous'] ?? '0')) === '1',
            ],
            'originalTypeId'    => $record === null ? '' : (string) $record['content_type_id'],
            'contentTypes'      => array_map($this->typeOption(...), $choices),
            'contentTypeUrl'    => $record === null ? url_to('content-type-select') : url_to('content-edit-type-select', $record[ContentModel::KEY]),
            'contentFormScript' => base_url('assets/js/content-form.js'),
        ]);
    }

    private function typeOption(array $type): array
    {
        $code = strtoupper($type['code']);

        return [
            'id'     => (string) $type[ContentTypeModel::KEY],
            'text'   => LocalizedLabels::namedType('contentType', $code, $type['name']),
            'code'   => $code,
            'accept' => implode(',', array_keys(ContentPayload::FORMATS[$code] ?? [])),
        ];
    }

    private function listRows(array $rows): array
    {
        foreach ($rows as &$row) {
            $id = (int) $row[ContentModel::KEY];
            $row['type_name'] = LocalizedLabels::namedType('contentType', $row['type_code'], $row['type_name']);
            $row['status_name'] = LocalizedLabels::label('status', $row['status_code'], $row['status_name']);
            $row['anonymous_label'] = $this->anonymityLabel($row);
            $row['actions'] = ['viewUrl' => $this->canAccessRecord($this->contentResource('VIEW'), (int) $row['created_by'])
                ? url_to($this->contentRoute('view'), $id) : null] + $this->actions($row);
        }
        unset($row);

        return $rows;
    }

    private function anonymityLabel(array $record): string
    {
        return lang((int) $record['is_anonymous'] === 1 ? 'Content.yes' : 'Content.no');
    }

    private function actions(array $record): array
    {
        $id = (int) $record[ContentModel::KEY];
        $createdBy = (int) $record['created_by'];

        return [
            'relatedUrl'   => $this->canAccessRecord($this->contentResource('VERSION_LIST'), $createdBy)
                ? url_to($this->contentRoute('version-list'), $id) : null,
            'relatedLabel' => lang('Content.versions'),
            'editUrl'      => ! $this->inArchive() && $this->canAccessRecord('CONTENT_EDIT', $createdBy) ? url_to('content-edit', $id) : null,
            'editLabel'    => lang('Content.edit'),
            'deleteUrl'    => null,
        ];
    }

    private function findRecord(string $id, string $resource): array
    {
        $record = model(ContentModel::class)->record($this->routeId($id), $this->ownerId($resource), $this->inArchive());
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $record;
    }

    private function backUrl(): string
    {
        return $this->hasGrantedResource($this->contentResource('LIST')) ? url_to($this->contentRoute('list')) : url_to('content');
    }
}
