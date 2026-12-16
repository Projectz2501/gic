<?php

namespace App\Controllers;

use App\Libraries\LocalizedLabels;
use App\Controllers\Traits\ContentActions;
use App\Libraries\ContentMediaResponse;
use App\Libraries\ContentPayload;
use App\Models\ArticleModel;
use App\Models\ModerationModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Moderation extends BaseController
{
    use ContentActions;

    public function index(string $queue): ResponseInterface
    {
        if ($this->hasGrantedResource($this->resource($queue, false))) {
            return redirect()->route($queue . '-content');
        }

        return $this->denyUnlessAllowed($this->resource($queue, true)) ?? redirect()->route($queue . '-articles');
    }

    public function content(string $queue): ResponseInterface
    {
        return $this->listing($queue, false);
    }

    public function articles(string $queue): ResponseInterface
    {
        return $this->listing($queue, true);
    }

    public function version(string $queue, string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed($this->resource($queue, false))) !== null) {
            return $denial;
        }

        $model = model(ModerationModel::class);
        $record = $model->version($this->routeId($id), $this->status($queue));
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        helper('form');
        $errors = validation_errors();
        $preview = $this->preview($record['name'], $record['content'], url_to($queue . '-version-media', $id));
        $canAnalyze = $preview['mediaUrl'] !== null && in_array($preview['type'], ['IMAGE', 'AUDIO', 'VIDEO'], true);

        return $this->renderPage('moderation/version', [
            'title' => $record['name'], 'titleInCard' => true, 'status' => LocalizedLabels::label('status', $record['status_code'], $record['status_name']),
            'preview' => $preview,
            'aiAnalysisScript' => $canAnalyze ? $this->assetUrl('assets/js/moderation-ai-analysis.mjs') : null,
            'reports' => $this->reportRows($model->reports((int) $id, false)),
            'types' => array_map(static function (array $type): array {
                $type['name'] = LocalizedLabels::namedType('reportType', $type['code'], $type['name']);

                return $type;
            }, $model->reportTypes()),
            'decisionUrl' => url_to($queue . '-version-decision', $id),
            'backUrl' => url_to($queue . '-content'),
            'errors' => $errors,
            'description' => $this->oldText('description'),
            'reportTypeId' => $this->oldText('report_type_id'),
            'showRejection' => $this->oldText('decision') === 'reject',
        ]);
    }

    public function article(string $queue, string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed($this->resource($queue, true))) !== null) {
            return $denial;
        }

        $model = model(ModerationModel::class);
        $record = $model->article($this->routeId($id), $this->status($queue));
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $items = model(ArticleModel::class)->composition([(int) $id]);
        $parts = [];
        $blockers = [];
        foreach ($items as $row) {
            $version = $row['content_version_id'];
            $preview = $this->preview($row['name'], $row['payload'],
                $version === null ? null : url_to($queue . '-article-media', $id, $version));
            $versionQueue = match ($row['version_status']) {
                ST_REPORTED => 'reports',
                ST_SUBMITTED => 'review',
                default => null,
            };
            $partId = 'article-piece-' . $row['order'];
            $status = match (true) {
                $row['header_status'] !== ST_ACTIVE => lang('Moderation.inactiveContent'),
                $row['version_status'] === null => lang('Moderation.missingVersion'),
                (bool) $row['archived_unreviewed'] => lang('Moderation.supersededVersion'),
                default => LocalizedLabels::label('status', $row['version_status'], $row['version_status_name']),
            };
            $reviewUrl = $versionQueue !== null && $this->hasGrantedResource($this->resource($versionQueue, false))
                ? url_to($versionQueue . '-version', $version) : null;
            $parts[] = $preview + ['status' => $status, 'reviewUrl' => $reviewUrl, 'id' => $partId];
            if (! $model->publishable([$row])) {
                $blockers[] = [
                    'name' => $row['name'],
                    'status' => $status,
                    'url' => $reviewUrl ?? '#' . $partId,
                ];
            }
        }

        return $this->renderPage('moderation/article', [
            'title' => $record['title'], 'titleInCard' => true, 'status' => LocalizedLabels::label('status', $record['status_code'], $record['status_name']),
            'items' => $parts, 'reports' => $this->reportRows($model->reports((int) $id, true)),
            'canPublish' => $model->publishable($items),
            'blockers' => $blockers,
            'visibility' => $queue === 'reports' ? $this->articleVisibility($record) : null,
            'canReject' => $queue === 'reports',
            'approveLabel' => lang($queue === 'reports' ? 'Moderation.approve' : 'Moderation.publish'),
            'decisionUrl' => url_to($queue . '-article-decision', $id),
            'backUrl' => url_to($queue . '-articles'),
        ]);
    }

    public function versionMedia(string $queue, string $id): ResponseInterface
    {
        if (! $this->hasGrantedResource($this->resource($queue, false))) {
            return $this->deniedJson();
        }

        return $this->mediaResponse(model(ModerationModel::class)->version(
            $this->routeId($id), $this->status($queue), includeBytes: true,
        )['content'] ?? null);
    }

    public function articleMedia(string $queue, string $id, string $version): ResponseInterface
    {
        if (! $this->hasGrantedResource($this->resource($queue, true))) {
            return $this->deniedJson();
        }

        return $this->mediaResponse(model(ModerationModel::class)->articleAttachment(
            $this->routeId($id), $this->routeId($version), $this->status($queue),
        )['content'] ?? null);
    }

    public function versionDecision(string $queue, string $id): ResponseInterface
    {
        $this->requirePost();
        if (($denial = $this->denyUnlessAllowed($this->resource($queue, false))) !== null) {
            return $denial;
        }

        $values = [
            'decision' => $this->postedText('decision'),
            'report_type_id' => $this->postedText('report_type_id'),
            'description' => trim($this->postedText('description')),
        ];
        $formUrl = url_to($queue . '-version', $id);
        $approve = $values['decision'] === 'approve';
        if (! $approve && ! $this->validateData($values, 'versionRejection')) {
            return $this->failure($formUrl, $values, 'checkFields');
        }

        try {
            $error = model(ModerationModel::class)->decideVersion($this->routeId($id), $this->status($queue),
                $approve, $this->actorId(), $approve ? null : (int) $values['report_type_id'], $values['description']);
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save version moderation decision.');
            $error = 'saveFailed';
        }

        if ($error !== null && $error !== 'alreadyDecided') {
            return $this->failure($formUrl, $values, $error);
        }

        return $this->result(url_to($queue . '-content'), $error, $approve ? 'versionApproved' : 'versionRejected');
    }

    public function articleDecision(string $queue, string $id): ResponseInterface
    {
        $this->requirePost();
        if (($denial = $this->denyUnlessAllowed($this->resource($queue, true))) !== null) {
            return $denial;
        }

        $decision = $this->postedText('decision');
        if ($decision !== 'approve' && ($decision !== 'reject' || $queue !== 'reports')) {
            throw PageNotFoundException::forPageNotFound();
        }

        try {
            $error = model(ModerationModel::class)->decideArticle($this->routeId($id), $this->status($queue),
                $decision === 'approve', $this->actorId());
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save article moderation decision.');
            $error = 'saveFailed';
        }

        $target = $error === null || $error === 'alreadyDecided'
            ? url_to($queue . '-articles') : url_to($queue . '-article', $id);
        $message = $decision === 'reject' ? 'articleRejected' : ($queue === 'reports' ? 'articleRestored' : 'articlePublished');

        return $this->result($target, $error, $message);
    }

    public function submitReport(string $id): ResponseInterface
    {
        $this->requirePost();
        $article = $this->routeId($id);
        $versions = $this->request->getPost('versions');
        $ids = [];
        foreach (is_array($versions) ? $versions : [] as $version) {
            $value = is_string($version) ? filter_var($version, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) : false;
            if ($value !== false) {
                $ids[$value] = $value;
            }
        }
        $values = ['versions' => array_values($ids), 'description' => trim($this->postedText('description'))];
        $page = $this->page($this->postedText('page'));
        $target = url_to('content') . ($page > 1 ? '?page_published=' . $page : '');
        $error = null;
        if (! $this->validateData($values, 'readerReport') || $ids === []) {
            $error = $ids === [] ? 'selectPieces' : 'checkFields';
        } else {
            try {
                $actor = session()->get(self::AUTH_USER_ID);
                $error = model(ModerationModel::class)->reportArticle($article, $values['versions'], $values['description'],
                    is_int($actor) ? $actor : null);
            } catch (DatabaseException $exception) {
                log_message('error', 'Could not save a reader report.');
                $error = 'saveFailed';
            }
        }

        if ($error !== null) {
            return $this->failure($target, $values, $error)->with('reportArticleId', $article);
        }

        return $this->result($target, null, 'reportSent');
    }

    private function listing(string $queue, bool $articles): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed($this->resource($queue, $articles))) !== null) {
            return $denial;
        }

        $page = $this->page($this->request->getGet('page'));
        $data = model(ModerationModel::class)->queue($articles, $this->status($queue), $page);
        $route = $queue . ($articles ? '-article' : '-version');
        foreach ($data['rows'] as &$row) {
            $row['created_at'] = LocalizedLabels::date($row['created_at']);
            $row['actions'] = ['viewUrl' => url_to($route, $row['id'])];
            $row['visibility'] = $articles && $queue === 'reports' ? $this->articleVisibility($row) : null;
        }
        unset($row);

        return $this->renderPage('moderation/list', [
            'title' => lang('Moderation.' . $queue . ($articles ? 'Articles' : 'Content')),
            'rows' => $data['rows'],
            'pagination' => service('pager')->makeLinks($page, ModerationModel::PAGE_SIZE, $data['total']),
        ]);
    }

    private function reportRows(array $reports): array
    {
        foreach ($reports as &$row) {
            $row['type_name'] = LocalizedLabels::namedType('reportType', $row['type_code'], $row['type_name']);
            $row['created_at'] = LocalizedLabels::date($row['created_at']);
        }
        unset($row);

        return $reports;
    }

    private function articleVisibility(array $article): array
    {
        $visible = (int) $article['held_for_review'] === 0 && $article['previous_status'] === ST_APPROVED;

        return [
            'label' => lang($visible ? 'Moderation.reportedVisible' : 'Moderation.reportedHidden'),
            'visible' => $visible,
        ];
    }

    private function preview(string $name, ?string $raw, ?string $mediaUrl): array
    {
        $payload = $raw === null ? [] : ContentPayload::read($raw);

        return [
            'name' => $name, 'type' => $payload['type'] ?? null, 'text' => $payload['text'] ?? null,
            'mediaUrl' => isset($payload['base64']) ? $mediaUrl : null, 'creator' => null,
        ];
    }

    private function mediaResponse(?string $raw): ResponseInterface
    {
        $payload = $raw === null ? [] : ContentPayload::read($raw);
        $bytes = isset($payload['base64']) ? base64_decode($payload['base64'], true) : false;
        if ($bytes === false || $bytes === '') {
            throw PageNotFoundException::forPageNotFound();
        }
        session()->close();

        return ContentMediaResponse::build($this->response, $payload['mime'], $bytes,
            $this->request->hasHeader('If-Range') ? '' : $this->request->getHeaderLine('Range'),
            $this->request->getMethod() === 'HEAD');
    }

    private function page(mixed $value): int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
    }

    private function requirePost(): void
    {
        if ($this->request->getMethod() !== 'POST') {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function resource(string $queue, bool $articles): string
    {
        return ($queue === 'reports' ? 'REPORT_' : 'REVIEW_') . ($articles ? 'ARTICLES' : 'CONTENT');
    }

    private function status(string $queue): string
    {
        return $queue === 'reports' ? ST_REPORTED : ST_SUBMITTED;
    }

    private function failure(string $url, array $values, string $error): RedirectResponse
    {
        service('superglobals')->setPostArray($values);
        $this->request->setGlobal('post', $values);

        return $this->result($url, $error, 'saveFailed')->withInput();
    }

    private function result(string $url, ?string $error, string $success): RedirectResponse
    {
        return redirect()->to($url, 303)->with('message', [
            'class' => $error === null ? 'alert-success' : 'alert-danger',
            'message' => lang('Moderation.' . ($error ?? $success)),
        ])->withCookies();
    }
}
