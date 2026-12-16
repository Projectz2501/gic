<?php

namespace App\Controllers;

use App\Libraries\LocalizedLabels;
use App\Controllers\Traits\ContentActions;
use App\Libraries\ContentMediaResponse;
use App\Libraries\ContentPayload;
use App\Models\ContentModel;
use App\Models\ContentVersionModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\ContentPayload as PayloadConfig;

class ContentVersion extends BaseController
{
    use ContentActions;

    private const LIST_COLUMNS = [
        ContentVersionModel::KEY   => 'ContentVersion.id',
        ContentVersionModel::FIELD => 'ContentVersion.name',
        'status_name'              => 'Content.status',
        'created_at'               => 'Gic.created',
    ];

    public function index(string $contentId): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_LIST')) !== null) {
            return $denial;
        }

        $parent = $this->findParent($contentId, 'CONTENT_VERSION_LIST');

        return redirect()->route('content-version-list', [$parent[ContentModel::KEY]]);
    }

    public function list(string $contentId): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_LIST')) !== null) {
            return $denial;
        }

        $parent = $this->findParent($contentId, 'CONTENT_VERSION_LIST');
        $parentId = (int) $parent[ContentModel::KEY];
        $model = model(ContentVersionModel::class);
        $rows = $this->listRows($parent, $model->listPage($parentId, $this->ownerId('CONTENT_VERSION_LIST')));
        $pager = $model->pager;

        return $this->renderPage('content_version/list', [
            'title'            => lang('ContentVersion.title', [$parent['name']]),
            'breadcrumbTitle'  => lang('Content.versions'),
            'breadcrumbParents' => $this->breadcrumbParents($parent, includeVersions: false),
            'rows'             => $rows,
            'listColumns'      => array_map('lang', self::LIST_COLUMNS),
            'recordNameColumn' => ContentVersionModel::FIELD,
            'addUrl'           => $this->hasGrantedResource('CONTENT_VERSION_ADD') ? url_to('content-version-add', $parentId) : null,
            'addLabel'         => lang('ContentVersion.add'),
            'showActions'      => $this->hasGrantedResource('CONTENT_VERSION_VIEW') || $this->hasGrantedResource('CONTENT_VERSION_EDIT'),
            'emptyMessage'     => lang('ContentVersion.empty'),
            'pagination'       => $pager->links(),
            'dataTableUrl'     => url_to('content-version-data', $parentId),
            'dataTableStart'   => ($pager->getCurrentPage() - 1) * $pager->getPerPage(),
            'backUrl'          => $this->backUrl($parent, includeVersions: false),
        ]);
    }

    public function ajax_list(string $contentId): ResponseInterface
    {
        if (! $this->hasGrantedResource('CONTENT_VERSION_LIST')) {
            return $this->deniedJson();
        }

        $parent = $this->findParent($contentId, 'CONTENT_VERSION_LIST');
        $parentId = (int) $parent[ContentModel::KEY];
        $table = model(ContentVersionModel::class)->tableData($parentId, $this->request->getGet(), $this->ownerId('CONTENT_VERSION_LIST'));
        $table['data'] = array_map(static fn (array $row): array => array_intersect_key($row, self::LIST_COLUMNS) + [
            'actions' => view('gic/crud/actions', ['actions' => $row['actions']]),
        ], $this->listRows($parent, $table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function add(string $contentId): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_ADD')) !== null) {
            return $denial;
        }

        $parent = $this->findParent($contentId, 'CONTENT_VERSION_ADD');
        $formUrl = url_to('content-version-add', $parent[ContentModel::KEY]);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $parent, 'CONTENT_VERSION_ADD', null);
        } else {
            return $this->form('frmadd', $formUrl, $parent, null);
        }
    }

    public function view(string $contentId, string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_VIEW')) !== null) {
            return $denial;
        }

        $parent = $this->findParent($contentId, 'CONTENT_VERSION_VIEW');
        $parentId = (int) $parent[ContentModel::KEY];
        $version = $this->findVersion($parentId, $id, 'CONTENT_VERSION_VIEW', includeMedia: false);
        $versionId = (int) $version[ContentVersionModel::KEY];
        $payload = ContentPayload::read($version['content']);

        return $this->renderPage('content_version/frmview', [
            'title'         => lang('ContentVersion.view'),
            'breadcrumbTitle' => $version['name'],
            'breadcrumbParents' => $this->breadcrumbParents($parent),
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                lang('ContentVersion.header') => $parent['name'],
                lang('ContentVersion.id')     => $versionId,
                lang('ContentVersion.name')   => $version['name'],
                lang('Content.type')          => lang('ContentVersion.type' . $payload['type']),
                lang('Content.status')        => LocalizedLabels::label('status', $version['status_code'], $version['status_name']),
                lang('ContentVersion.size')   => lang('ContentVersion.bytes', [(int) $version['filesize']]),
                lang('Gic.created')           => LocalizedLabels::date($version['created_at']),
                lang('Gic.createdBy')         => $version['created_by_name'],
            ], static fn ($value): bool => $value !== null),
            'textPayload'   => $payload['text'] ?? null,
            'mediaType'     => $payload['type'],
            'mediaLabel'    => $version['name'],
            'mediaUrl'      => isset($payload['base64']) ? url_to('content-version-media', $parentId, $versionId) : null,
            'downloadUrl'   => isset($payload['base64']) ? url_to('content-version-download', $parentId, $versionId) : null,
            'detailActions' => $this->actions($parent, $versionId),
            'backUrl'       => $this->backUrl($parent),
        ]);
    }

    public function download(string $contentId, string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_VIEW')) !== null) {
            return $denial;
        }

        $media = $this->findMedia($contentId, $id);

        return $this->response->download($media['filename'], $media['bytes'])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->noCache();
    }

    public function media(string $contentId, string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_VIEW')) !== null) {
            return $denial;
        }

        $media = $this->findMedia($contentId, $id);
        session()->close();

        // Without a matching validator, If-Range requests receive the complete representation.
        $range = $this->request->hasHeader('If-Range') ? '' : $this->request->getHeaderLine('Range');

        return ContentMediaResponse::build(
            $this->response,
            $media['mime'],
            $media['bytes'],
            $range,
            $this->request->getMethod() === 'HEAD',
        );
    }

    public function edit(string $contentId, string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('CONTENT_VERSION_EDIT')) !== null) {
            return $denial;
        }

        $parent = $this->findParent($contentId, 'CONTENT_VERSION_EDIT');
        $source = $this->findVersion((int) $parent[ContentModel::KEY], $id, 'CONTENT_VERSION_EDIT');
        $formUrl = url_to('content-version-edit', $parent[ContentModel::KEY], $source[ContentVersionModel::KEY]);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, $parent, 'CONTENT_VERSION_EDIT', $source);
        } else {
            return $this->form('frmedit', $formUrl, $parent, $source);
        }
    }

    private function save(string $formUrl, array $parent, string $resource, ?array $source): RedirectResponse
    {
        $values = ['name' => trim($this->postedText('name')), 'text' => $this->postedText('text')];
        if (! $this->validateData($values, 'contentVersionForm')) {
            return $this->formFailure($formUrl, $values);
        }

        $typeCode = strtoupper($parent['type_code']);
        if (! array_key_exists($typeCode, PayloadConfig::FORMATS)) {
            return $this->formFailure($formUrl, $values, 'invalidType');
        }

        $needsPayload = $source === null || ContentPayload::read($source['content'])['type'] !== $typeCode;
        $payload = $this->preparePayload($typeCode, $values['text'], $needsPayload);
        if ($this->validator->getErrors() !== []) {
            return $this->formFailure($formUrl, $values);
        }

        $statusId = model(ContentVersionModel::class)->workflowStatusId(ST_SUBMITTED);
        if ($statusId === null) {
            return $this->formFailure($formUrl, $values, 'statusUnavailable');
        }

        $parentId = (int) $parent[ContentModel::KEY];
        try {
            $error = model(ContentVersionModel::class)->append(
                $parentId,
                $this->ownerId($resource),
                $values['name'],
                $payload,
                $typeCode,
                $statusId,
                $this->actorId(),
                $source === null ? null : (int) $source[ContentVersionModel::KEY],
            );
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save version for content {id}.', ['id' => $parentId]);
            $error = 'saveFailed';
        }

        if ($error !== null && $error !== 'unchanged') {
            return $this->formFailure($formUrl, $values, $error);
        }

        return redirect()->to($this->backUrl($parent), 303)
            ->with('message', $this->notice($error ?? 'versionCreated', $error === null ? 'alert-success' : 'alert-info'))
            ->withCookies();
    }

    private function form(string $view, string $formUrl, array $parent, ?array $source): ResponseInterface
    {
        helper('form');
        $errors = validation_errors();
        $typeCode = strtoupper($parent['type_code']);
        if (! array_key_exists($typeCode, PayloadConfig::FORMATS)) {
            return $this->renderPage('gic/page', ['title' => lang('Content.invalidType')], 409);
        }

        $payload = $source === null ? null : ContentPayload::read($source['content']);
        $needsPayload = $payload === null || $payload['type'] !== $typeCode;

        return $this->renderPage('content_version/' . $view, [
            'title'        => lang($source === null ? 'ContentVersion.add' : 'ContentVersion.revise'),
            'breadcrumbParents' => $this->breadcrumbParents($parent),
            'titleInCard'  => true,
            'formUrl'      => $formUrl,
            'backUrl'      => $this->backUrl($parent),
            'saveLabel'    => lang('ContentVersion.save'),
            'errors'       => $errors,
            'form_values'  => [
                'name' => $this->oldText('name', $source['name'] ?? $parent['name']),
                'text' => $this->oldText('text', $needsPayload ? '' : ($payload['text'] ?? '')),
            ],
            'parentName'   => $parent['name'],
            'isText'       => $typeCode === 'TEXT',
            'needsPayload' => $needsPayload,
            'accept'       => implode(',', array_keys(PayloadConfig::FORMATS[$typeCode])),
        ]);
    }

    private function listRows(array $parent, array $rows): array
    {
        $canView = $this->canAccessRecord('CONTENT_VERSION_VIEW', (int) $parent['created_by']);
        foreach ($rows as &$row) {
            $versionId = (int) $row[ContentVersionModel::KEY];
            $row['status_name'] = LocalizedLabels::label('status', $row['status_code'], $row['status_name']);
            $row['created_at'] = LocalizedLabels::date($row['created_at']);
            $row['actions'] = ['viewUrl' => $canView ? url_to('content-version-view', $parent[ContentModel::KEY], $versionId) : null]
                + $this->actions($parent, $versionId);
        }
        unset($row);

        return $rows;
    }

    private function actions(array $parent, int $id): array
    {
        return [
            'editUrl'   => $this->canAccessRecord('CONTENT_VERSION_EDIT', (int) $parent['created_by'])
                ? url_to('content-version-edit', $parent[ContentModel::KEY], $id) : null,
            'editLabel' => lang('ContentVersion.revise'),
            'deleteUrl' => null,
        ];
    }

    private function findParent(string $id, string $resource): array
    {
        $record = model(ContentModel::class)->record($this->routeId($id), $this->ownerId($resource));
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $record;
    }

    private function findMedia(string $contentId, string $id): array
    {
        $version = $this->findVersion($this->routeId($contentId), $id, 'CONTENT_VERSION_VIEW');
        $payload = ContentPayload::read($version['content']);
        $bytes = isset($payload['base64']) ? base64_decode($payload['base64'], true) : false;
        if ($bytes === false || $bytes === '' || strlen($bytes) > PayloadConfig::MAX_UPLOAD_KIB * 1024) {
            throw PageNotFoundException::forPageNotFound();
        }

        return [
            'bytes'    => $bytes,
            'mime'     => $payload['mime'],
            'filename' => 'content-version-' . $version[ContentVersionModel::KEY] . '.' . $payload['extension'],
        ];
    }

    private function findVersion(int $contentId, string $id, string $resource, bool $includeMedia = true): array
    {
        $record = model(ContentVersionModel::class)->record($contentId, $this->routeId($id), $this->ownerId($resource), $includeMedia);
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $record;
    }

    private function backUrl(array $parent, bool $includeVersions = true): string
    {
        $trail = $this->breadcrumbParents($parent, $includeVersions);

        return $trail[array_key_last($trail)]['url']
            ?? url_to($this->hasGrantedResource('CONTENT_LIST') ? 'content-list' : 'content');
    }

    private function breadcrumbParents(array $parent, bool $includeVersions = true): array
    {
        $destinations = ['CONTENT_VIEW' => ['content-view', $parent['name']]];
        if ($includeVersions) {
            $destinations['CONTENT_VERSION_LIST'] = ['content-version-list', lang('Content.versions')];
        }

        $trail = [];
        foreach ($destinations as $resource => [$route, $label]) {
            if ($this->canAccessRecord($resource, (int) $parent['created_by'])) {
                $trail[] = ['label' => $label, 'url' => url_to($route, $parent[ContentModel::KEY])];
            }
        }

        return $trail;
    }
}
