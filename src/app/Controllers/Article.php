<?php

namespace App\Controllers;

use App\Libraries\LocalizedLabels;
use App\Controllers\Traits\ContentActions;
use App\Libraries\ContentMediaResponse;
use App\Libraries\ContentPayload;
use App\Models\ArticleModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;

class Article extends BaseController
{
    use ContentActions;

    public function feed(): ResponseInterface
    {
        $model = model(ArticleModel::class);
        $articles = $model->publishedPage();
        $page = $model->pager->getCurrentPage('published');
        $feedUrl = url_to('content');
        $guide = [];
        foreach ($model->publishedTitles() as $index => $article) {
            $targetPage = intdiv($index, ArticleModel::PUBLISHED_PER_PAGE) + 1;
            $fragment = '#article-' . (int) $article['article_id'];
            $pageUrl = $targetPage === 1 ? $feedUrl : $feedUrl . '?page_published=' . $targetPage;
            $guide[] = [
                'title' => $article['title'],
                'url' => $targetPage === $page ? $fragment : $pageUrl . $fragment,
            ];
        }

        $items = [];
        foreach ($model->composition(array_column($articles, 'article_id'), public: true) as $row) {
            $items[$row['article_id']][] = $row;
        }

        helper('form');
        $errors = validation_errors();
        $reportId = session()->getFlashdata('reportArticleId');
        $oldVersions = old('versions', [], false);
        $previousSelection = is_array($oldVersions) ? array_map('intval', $oldVersions) : [];
        $cards = [];
        foreach ($articles as $article) {
            $id = (int) $article['article_id'];
            $date = $article['published_at'] ?? $article['updated_at'] ?? $article['created_at'];
            $cards[] = [
                'id' => $id,
                'title' => $article['title'],
                'reportUrl' => url_to('article-report', $id),
                'showReport' => $id === $reportId,
                'reportErrors' => $id === $reportId ? $errors : [],
                'reportSelection' => $id === $reportId ? $previousSelection : [],
                'reportDescription' => $id === $reportId ? $this->oldText('description') : '',
                'author' => (int) $article['is_anonymous'] === 1 ? lang('Article.anonymous') : $article['author_name'],
                'date' => LocalizedLabels::date($date),
                'dateTime' => date(DATE_ATOM, strtotime($date)),
                'items' => $this->feedItems($items[$id] ?? [], $id, (int) $article['created_by']),
            ];
        }

        return $this->renderPage('article/feed', [
            'title' => lang('Gic.feed'),
            'publicLayout' => true,
            'cards' => $cards,
            'guide' => $guide,
            'page' => $page,
            'pagination' => $model->pager->getPageCount('published') > 1 ? $model->pager->links('published') : '',
        ]);
    }

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed('ARTICLE_LIST') ?? redirect()->route('article-list');
    }

    public function list(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ARTICLE_LIST')) !== null) {
            return $denial;
        }

        $model = model(ArticleModel::class);
        $rows = $model->listPage($this->ownerId('ARTICLE_LIST'));
        foreach ($rows as &$row) {
            $row['status_name'] = LocalizedLabels::label('status', $row['status_code'], $row['status_name']);
            $row['actions'] = [
                'viewUrl' => $this->recordUrl('ARTICLE_VIEW', 'article-view', $row),
                'editUrl' => $this->recordUrl('ARTICLE_EDIT', 'article-edit', $row),
                'editLabel' => lang('Article.edit'),
            ];
        }
        unset($row);

        return $this->renderPage('article/list', [
            'title' => lang('Article.title'),
            'rows' => $rows,
            'addUrl' => $this->hasGrantedResource('ARTICLE_ADD') ? url_to('article-add') : null,
            'pagination' => $model->pager->links('articles'),
        ]);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ARTICLE_ADD')) !== null) {
            return $denial;
        }

        if ($this->request->getMethod() === 'POST') {
            return $this->save(url_to('article-add'), null);
        } else {
            return $this->form(null);
        }
    }

    public function view(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ARTICLE_VIEW')) !== null) {
            return $denial;
        }

        $record = $this->find($id, 'ARTICLE_VIEW');

        return $this->renderPage('article/frmview', [
            'title' => $record['title'],
            'titleInCard' => true,
            'status' => LocalizedLabels::label('status', $record['status_code'], $record['status_name']),
            'items' => array_map(fn (array $row): array => $this->previewItem($row, 'article-media', [$id]),
                model(ArticleModel::class)->composition([(int) $id])),
            'editUrl' => $this->recordUrl('ARTICLE_EDIT', 'article-edit', $record),
            'backUrl' => $this->backUrl(),
        ]);
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ARTICLE_EDIT')) !== null) {
            return $denial;
        }
        $record = $this->find($id, 'ARTICLE_EDIT');

        if ($this->request->getMethod() === 'POST') {
            return $this->save(url_to('article-edit', $id), $record);
        } else {
            return $this->form($record);
        }
    }

    public function browse(?string $article = null): ResponseInterface
    {
        if (! $this->hasGrantedResource($article === null ? 'ARTICLE_ADD' : 'ARTICLE_EDIT')) {
            return $this->deniedJson();
        }
        if ($article !== null) {
            $this->find($article, 'ARTICLE_EDIT');
        }

        $search = $this->request->getGet('q');
        $term = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $page = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $exclude = $this->request->getGet('exclude');
        $ids = is_string($exclude) ? array_filter(array_map($this->inputId(...), explode(',', $exclude))) : [];
        $result = model(ArticleModel::class)->browse($term, min($page ?: 1, 10000), $ids);
        $route = $article === null ? 'article-add-preview' : 'article-edit-preview';
        $arguments = $article === null ? [] : [$article];

        return $this->response->noCache()->setJSON([
            'items' => array_map(fn (array $row): array => $this->previewItem($row, $route, $arguments), $result['rows']),
            'more' => $result['more'],
        ]);
    }

    public function preview(string $version, ?string $article = null): ResponseInterface
    {
        $resource = $article === null ? 'ARTICLE_ADD' : 'ARTICLE_EDIT';
        if (! $this->hasGrantedResource($resource)) {
            return $this->deniedJson();
        }
        if ($article !== null) {
            $this->find($article, $resource);
        }

        return $this->mediaResponse(model(ArticleModel::class)->media(
            $this->routeId($version), $article === null ? null : $this->routeId($article),
            $this->ownerId($resource), public: false, picker: true,
        ));
    }

    public function media(string $article, string $version): ResponseInterface
    {
        if (! $this->hasGrantedResource('ARTICLE_VIEW')) {
            return $this->deniedJson();
        }

        return $this->mediaResponse(model(ArticleModel::class)->media(
            $this->routeId($version), $this->routeId($article), $this->ownerId('ARTICLE_VIEW'), public: false,
        ));
    }

    public function feedMedia(string $article, string $version): ResponseInterface
    {
        return $this->mediaResponse(model(ArticleModel::class)->media(
            $this->routeId($version), $this->routeId($article), null, public: true,
        ));
    }

    private function save(string $formUrl, ?array $record): RedirectResponse
    {
        $values = [
            'title' => trim($this->postedText('title')),
            'is_anonymous' => $this->postedText('is_anonymous') === '1' ? '1' : '0',
            'composition' => $this->postedText('composition'),
        ];
        $this->validateData($values, 'articleForm');
        $items = $this->parseComposition($values['composition']);
        if ($items === []) {
            $this->validator->setError('composition', lang('Article.contentRequired'));
        }

        foreach ($items as &$item) {
            if ($item['kind'] !== 'text') {
                continue;
            }

            try {
                if ($item['name'] === '' || mb_strlen($item['name']) > 150) {
                    throw new InvalidArgumentException();
                }
                $item['payload'] = ContentPayload::prepare('TEXT', $item['text'], null, true);
            } catch (InvalidArgumentException $exception) {
                $this->validator->setError('composition', lang('Article.invalidText'));
            }
        }
        unset($item);

        if ($this->validator->getErrors() !== []) {
            return $this->articleFailure($formUrl, $values, 'checkFields');
        }

        $error = null;
        try {
            $error = model(ArticleModel::class)->saveComposition(
                $record === null ? null : (int) $record['article_id'],
                $this->ownerId('ARTICLE_EDIT'),
                ['title' => $values['title'], 'is_anonymous' => (int) $values['is_anonymous']],
                $items,
                $this->actorId(),
            );
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save an article and its contents.');
            $error = 'saveFailed';
        }

        if ($error !== null) {
            return $this->articleFailure($formUrl, $values, $error);
        }

        return redirect()->to($this->backUrl(), 303)->with('message', [
            'class' => 'alert-success',
            'message' => lang($record === null ? 'Article.created' : 'Article.updated'),
        ])->withCookies();
    }

    private function form(?array $record): ResponseInterface
    {
        helper('form');
        $errors = validation_errors();
        $id = $record === null ? null : (int) $record['article_id'];
        $model = model(ArticleModel::class);
        $route = $id === null ? 'article-add-preview' : 'article-edit-preview';
        $arguments = $id === null ? [] : [$id];
        $saved = $id === null ? [] : $model->composition([$id]);
        $old = old('composition', null, false);
        if (is_string($old)) {
            $submitted = $this->parseComposition($old);
            $approved = $model->approvedPreviews(array_values(array_filter(array_column($submitted, 'versionId'))));
            $rows = [];
            foreach (array_merge($approved, $saved) as $row) {
                $rows[$row['content_id'] . ':' . (int) $row['content_version_id']] = $row;
            }

            $items = [];
            foreach ($submitted as $item) {
                if ($item['kind'] === 'text') {
                    $items[] = $item;
                } else {
                    $row = $rows[$item['contentId'] . ':' . $item['versionId']] ?? null;
                    $items[] = $row === null ? $item + ['name' => lang('Article.unavailableContent')]
                        : $this->previewItem($row, $route, $arguments);
                }
            }
        } else {
            $items = array_map(fn (array $row): array => $this->previewItem($row, $route, $arguments), $saved);
        }

        return $this->renderPage($id === null ? 'article/frmadd' : 'article/frmedit', [
            'title' => lang($id === null ? 'Article.add' : 'Article.edit'),
            'titleInCard' => true,
            'errors' => $errors,
            'articleTitle' => $this->oldText('title', $record['title'] ?? ''),
            'anonymous' => $this->oldText('is_anonymous', (string) ($record['is_anonymous'] ?? '0')) === '1',
            'formUrl' => $id === null ? url_to('article-add') : url_to('article-edit', $id),
            'browseUrl' => $id === null ? url_to('article-add-browse') : url_to('article-edit-browse', $id),
            'backUrl' => $this->backUrl(),
            'items' => $items,
            'script' => $this->assetUrl('assets/js/article-editor.js'),
        ]);
    }

    private function parseComposition(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded) || ! array_is_list($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                return [];
            }
            if (($item['kind'] ?? null) === 'text' && is_string($item['name'] ?? null) && is_string($item['text'] ?? null)) {
                $items[] = ['kind' => 'text', 'name' => trim($item['name']), 'text' => $item['text']];
                continue;
            }

            $id = $this->inputId($item['contentId'] ?? null);
            $version = $this->inputId($item['versionId'] ?? null);
            if (($item['kind'] ?? null) !== 'content' || $id === null || ($version === null && ($item['versionId'] ?? null) !== 0)) {
                return [];
            }
            $items[] = ['kind' => 'content', 'contentId' => $id, 'versionId' => $version ?? 0];
        }

        return $items;
    }

    private function inputId(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) ?: null;
    }

    private function feedItems(array $rows, int $articleId, int $authorId): array
    {
        $items = array_map(function (array $row) use ($articleId, $authorId): array {
            $item = $this->previewItem($row, 'article-feed-media', [$articleId]);
            if ((int) $row['created_by'] === $authorId) {
                $item['creator'] = null;
            }

            return $item;
        }, $rows);

        $shortText = array_map(static fn (array $item): bool => $item['text'] !== null && mb_strlen($item['text']) <= 300, $items);
        for ($index = 0, $limit = count($items) - 1; $index < $limit; $index++) {
            if ($shortText[$index] && $shortText[$index + 1]) {
                $items[$index]['paired'] = true;
                $items[$index + 1]['paired'] = true;
                $index++;
            }
        }

        return $items;
    }

    private function previewItem(array $row, string $route, array $routeArgs): array
    {
        $version = (int) $row['content_version_id'];
        $payload = $row['payload'] === null ? [] : ContentPayload::read($row['payload']);

        return [
            'kind' => 'content',
            'contentId' => (int) $row['content_id'],
            'versionId' => $version,
            'name' => $row['name'],
            'creator' => (int) $row['is_anonymous'] === 1 ? lang('Article.anonymous') : $row['creator_name'],
            'type' => $payload['type'] ?? null,
            'text' => $payload['text'] ?? null,
            'mediaUrl' => isset($payload['base64']) ? url_to($route, ...[...$routeArgs, $version]) : null,
        ];
    }

    private function mediaResponse(?string $raw): ResponseInterface
    {
        $payload = $raw === null ? [] : ContentPayload::read($raw);
        $bytes = isset($payload['base64']) ? base64_decode($payload['base64'], true) : false;
        if ($bytes === false || $bytes === '') {
            throw PageNotFoundException::forPageNotFound();
        }

        return ContentMediaResponse::build($this->response, $payload['mime'], $bytes,
            $this->request->getHeaderLine('Range'), $this->request->getMethod() === 'HEAD');
    }

    private function find(string $id, string $resource): array
    {
        $article = model(ArticleModel::class)->record($this->routeId($id), $this->ownerId($resource));
        if ($article === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $article;
    }

    private function recordUrl(string $resource, string $route, array $record): ?string
    {
        return $this->canAccessRecord($resource, (int) $record['created_by']) ? url_to($route, $record['article_id']) : null;
    }

    private function backUrl(): string
    {
        return url_to($this->hasGrantedResource('ARTICLE_LIST') ? 'article-list' : 'content');
    }

    private function articleFailure(string $url, array $values, string $key): RedirectResponse
    {
        service('superglobals')->setPostArray($values);
        $this->request->setGlobal('post', $values);

        return redirect()->to($url, 303)->withInput()->with('message', [
            'class' => 'alert-danger',
            'message' => lang('Article.' . $key),
        ])->withCookies();
    }
}
