<?php

namespace App\Controllers;

use App\Models\ModerationModel;
use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    public function dashboard(): ResponseInterface
    {
        if (! is_int(session()->get(self::AUTH_USER_ID))) {
            return redirect()->route('sign-in');
        }

        if (! $this->hasGrantedResource('DASHBOARD_VIEW')) {
            return $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
        }

        $workLinks = [];
        foreach ([
            ['CONTENT_LIST', 'content-list', 'Gic.contentLibrary'],
            ['ARCHIVE_LIST', 'archive-list', 'Gic.contentArchive'],
            ['ARTICLE_LIST', 'article-list', 'Article.title'],
            ['ARTICLE_ADD', 'article-add', 'Article.add'],
        ] as [$resource, $route, $label]) {
            if ($this->hasGrantedResource($resource)) {
                $workLinks[] = ['url' => url_to($route), 'label' => lang($label)];
            }
        }
        $workLinks[] = ['url' => url_to('content'), 'label' => lang('Gic.feed')];

        $queues = [];
        foreach ([
            ['REVIEW_CONTENT', 'review-content', 'Moderation.reviewContent', false, ST_SUBMITTED],
            ['REVIEW_ARTICLES', 'review-articles', 'Moderation.reviewArticles', true, ST_SUBMITTED],
            ['REPORT_CONTENT', 'reports-content', 'Moderation.reportsContent', false, ST_REPORTED],
            ['REPORT_ARTICLES', 'reports-articles', 'Moderation.reportsArticles', true, ST_REPORTED],
        ] as [$resource, $route, $label, $articles, $status]) {
            if ($this->hasGrantedResource($resource)) {
                $queues[] = [
                    'url' => url_to($route),
                    'label' => lang($label),
                    'count' => model(ModerationModel::class)->queueCount($articles, $status),
                ];
            }
        }

        return $this->renderPage('gic/dashboard', [
            'title' => lang('Gic.dashboard'),
            'workLinks' => $workLinks,
            'queues' => $queues,
        ]);
    }
}
