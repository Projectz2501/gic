<?php

namespace App\Models;

use App\Models\Traits\ContentTransaction;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class ModerationModel extends Model
{
    use ContentTransaction;

    public const PAGE_SIZE = 25;
    public const READER_REPORT = 'READER_REPORT';

    protected $table = 'report';

    public function queue(bool $articles, string $status, int $page): array
    {
        $table = $articles ? 'article' : 'content_version';
        $id = $table . '.' . $table . '_id';
        $name = $table . ($articles ? '.title' : '.name');
        $query = $this->queueQuery($table, $status);
        $total = (clone $query)->countAllResults();
        if ($articles && $status === ST_REPORTED) {
            $query->select('article.held_for_review, previous_status.code AS previous_status')
                ->join('status AS previous_status', 'previous_status.status_id = article.status_before_report_id', 'left');
        }
        $rows = $query->select("$id AS id, $name AS name, $table.created_at, author.name AS author")
            ->orderBy($table . '.created_at')->orderBy($id)
            ->get(self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE)->getResultArray();

        return ['rows' => $rows, 'total' => $total];
    }

    public function queueCount(bool $articles, string $status): int
    {
        return $this->queueQuery($articles ? 'article' : 'content_version', $status)->countAllResults();
    }

    private function queueQuery(string $table, string $status): BaseBuilder
    {
        return $this->db->table($table)
            ->join('status', 'status.status_id = ' . $table . '.status_id')
            ->join('user AS author', 'author.user_id = ' . $table . '.created_by')
            ->where('status.code', $status);
    }

    public function version(int $id, string $status, bool $includeBytes = false): ?array
    {
        $query = $this->db->table('content_version')
            ->select('content_version.content_version_id, content_version.name, content_version.created_at, status.name AS status_name, status.code AS status_code')
            ->join('status', 'status.status_id = content_version.status_id')
            ->where(['content_version.content_version_id' => $id, 'status.code' => $status]);

        return $this->versionPayload($query, $includeBytes)->get()->getRowArray();
    }

    public function article(int $id, string $status): ?array
    {
        return $this->db->table('article')
            ->select('article.article_id, article.title, article.held_for_review, status.name AS status_name, status.code AS status_code, previous_status.code AS previous_status')
            ->join('status', 'status.status_id = article.status_id')
            ->join('status AS previous_status', 'previous_status.status_id = article.status_before_report_id', 'left')
            ->where(['article.article_id' => $id, 'status.code' => $status])->get()->getRowArray();
    }

    public function articleAttachment(int $article, int $version, string $status): ?array
    {
        return $this->db->table('article_content')->select('content_version.content')
            ->join('article', 'article.article_id = article_content.article_id')
            ->join('content_version', 'content_version.content_version_id = article_content.content_version_id'
                . ' AND content_version.content_id = article_content.content_id')
            ->join('status', 'status.status_id = article.status_id')
            ->where(['article.article_id' => $article, 'content_version.content_version_id' => $version, 'status.code' => $status])
            ->get()->getRowArray();
    }

    public function reportTypes(): array
    {
        return $this->reportTypeQuery()->where('report_type.code !=', self::READER_REPORT)
            ->orderBy('report_type.name')->get()->getResultArray();
    }

    public function reports(int $id, bool $article): array
    {
        $key = $article ? 'report.article_id' : 'report.content_version_id';

        return $this->db->table('report')
            ->select('report.description, report.created_at, report_type.name AS type_name, report_type.code AS type_code, content_version.name AS content_name, reporter.name AS reporter')
            ->join('report_type', 'report_type.report_type_id = report.report_type_id')
            ->join('content_version', 'content_version.content_version_id = report.content_version_id')
            ->join('user AS reporter', 'reporter.user_id = report.created_by', 'left')
            ->where($key, $id)->orderBy('report.report_id', 'DESC')->get()->getResultArray();
    }

    public function decideVersion(int $id, string $from, bool $approve, int $actor, ?int $type, string $reason): ?string
    {
        return $this->transact(function () use ($id, $from, $approve, $actor, $type, $reason): ?string {
            $statuses = WorkflowStatus::ids($this->db, 'content_version', [ST_SUBMITTED, ST_APPROVED, ST_ARCHIVED, ST_REJECTED, ST_REPORTED]);
            if ($statuses === []) {
                return 'statusUnavailable';
            }
            $version = $this->lockVersion($id);
            if ($version === null || (int) $version['status_id'] !== $statuses[$from]) {
                return 'alreadyDecided';
            }

            $now = date('Y-m-d H:i:s');
            $audit = ['updated_at' => $now, 'updated_by' => $actor];
            $target = $statuses[ST_REJECTED];
            if ($approve) {
                $target = $this->approveVersion($version, $statuses, $audit);
                if ($target === null) {
                    return 'saveFailed';
                }
            } else {
                if ($type === null || $this->reportTypeQuery()->where('report_type.report_type_id', $type)
                    ->where('report_type.code !=', self::READER_REPORT)->get()->getRowArray() === null) {
                    return 'invalidType';
                }
                $rejection = [
                    'content_version_id' => $id, 'report_type_id' => $type, 'description' => $reason,
                    'created_at' => $now, 'created_by' => $actor, 'status_id' => $target,
                ];
                if (! $this->db->table('report')->insert($rejection)) {
                    return 'saveFailed';
                }
                if ($from === ST_REPORTED && ! $this->holdLinkedArticles($rejection, $audit)) {
                    return 'saveFailed';
                }
            }

            if (! $this->db->table('content_version')->where('content_version_id', $id)
                ->update(['status_id' => $target, 'status_before_report_id' => null] + $audit)) {
                return 'saveFailed';
            }
            if ($from === ST_REPORTED && ! $this->db->table('report')
                ->where(['content_version_id' => $id, 'status_id' => $statuses[ST_REPORTED]])
                ->update(['status_id' => $approve ? $statuses[ST_APPROVED] : $statuses[ST_REJECTED]] + $audit)) {
                return 'saveFailed';
            }

            return null;
        });
    }

    public function decideArticle(int $id, string $from, bool $approve, int $actor): ?string
    {
        return $this->transact(function () use ($id, $from, $approve, $actor): ?string {
            $statuses = WorkflowStatus::ids($this->db, 'article', [ST_SUBMITTED, ST_IN_REVIEW, ST_APPROVED, ST_REJECTED, ST_REPORTED]);
            if ($statuses === []) {
                return 'statusUnavailable';
            }
            $article = $this->lockArticle($id);
            if ($article === null || (int) $article['status_id'] !== $statuses[$from]) {
                return 'alreadyDecided';
            }

            $now = date('Y-m-d H:i:s');
            $fields = ['updated_at' => $now, 'updated_by' => $actor, 'status_before_report_id' => null, 'held_for_review' => 0];
            $target = $statuses[ST_REJECTED];
            if ($approve) {
                if (! $this->publishable($this->lockAttachments($id))) {
                    return 'blockedArticle';
                }
                $target = $from === ST_REPORTED ? ((int) $article['status_before_report_id'] ?: $statuses[ST_APPROVED]) : $statuses[ST_APPROVED];
                if ($target === $statuses[ST_APPROVED] && $article['published_at'] === null) {
                    $fields['published_at'] = $now;
                }
            }

            return $this->db->table('article')->where('article_id', $id)->update(['status_id' => $target] + $fields)
                ? null : 'saveFailed';
        });
    }

    public function reportArticle(int $id, array $versions, string $reason, ?int $actor): ?string
    {
        return $this->transact(function () use ($id, $versions, $reason, $actor): ?string {
            $articleStatuses = WorkflowStatus::ids($this->db, 'article', [ST_APPROVED, ST_REPORTED]);
            $versionStatuses = WorkflowStatus::ids($this->db, 'content_version', [ST_APPROVED, ST_ARCHIVED, ST_REPORTED]);
            if ($articleStatuses === [] || $versionStatuses === []) {
                return 'statusUnavailable';
            }

            $article = $this->lockArticle($id);
            if ($article === null || (int) $article['held_for_review'] === 1
                || ((int) $article['status_id'] !== $articleStatuses[ST_APPROVED]
                    && ((int) $article['status_id'] !== $articleStatuses[ST_REPORTED]
                        || (int) $article['status_before_report_id'] !== $articleStatuses[ST_APPROVED]))) {
                return 'unavailableArticle';
            }
            $type = $this->reportTypeQuery()->where('report_type.code', self::READER_REPORT)->limit(2)->get()->getResultArray();
            if (count($type) !== 1) {
                return 'readerTypeUnavailable';
            }

            $parts = array_column($this->lockAttachments($id), null, 'content_version_id');
            $now = date('Y-m-d H:i:s');
            $published = [$versionStatuses[ST_APPROVED], $versionStatuses[ST_ARCHIVED]];
            foreach ($versions as $versionId) {
                $part = $parts[$versionId] ?? null;
                if ($part === null || $part['header_status'] !== ST_ACTIVE || $part['archived_unreviewed']) {
                    return 'unavailableVersion';
                }
                $current = (int) $part['status_id'];
                $previous = $current === $versionStatuses[ST_REPORTED] ? (int) $part['status_before_report_id'] : $current;
                if (! in_array($previous, $published, true)) {
                    return 'unavailableVersion';
                }

                $report = [
                    'article_id' => $id, 'content_version_id' => $versionId, 'report_type_id' => $type[0]['report_type_id'],
                    'description' => $reason, 'created_by' => $actor, 'status_id' => $versionStatuses[ST_REPORTED],
                ];
                $existing = $this->db->table('report')->where($report)->countAllResults() > 0;
                if (! $existing && ! $this->db->table('report')->insert($report + ['created_at' => $now])) {
                    return 'saveFailed';
                }
                if ($current !== $versionStatuses[ST_REPORTED] && ! $this->db->table('content_version')
                    ->where('content_version_id', $versionId)->update([
                        'status_id' => $versionStatuses[ST_REPORTED], 'status_before_report_id' => $previous,
                        'updated_at' => $now, 'updated_by' => $actor,
                    ])) {
                    return 'saveFailed';
                }
            }

            if ((int) $article['status_id'] !== $articleStatuses[ST_REPORTED]
                && ! $this->db->table('article')->where('article_id', $id)->update([
                    'status_id' => $articleStatuses[ST_REPORTED], 'status_before_report_id' => $articleStatuses[ST_APPROVED],
                    'updated_at' => $now, 'updated_by' => $actor,
                ])) {
                return 'saveFailed';
            }

            return null;
        });
    }

    public function publishable(array $parts): bool
    {
        if ($parts === []) {
            return false;
        }
        foreach ($parts as $part) {
            if ($part['header_status'] !== ST_ACTIVE || $part['archived_unreviewed']
                || ! in_array($part['version_status'], [ST_APPROVED, ST_ARCHIVED], true)) {
                return false;
            }
        }

        return true;
    }

    private function approveVersion(array $version, array $statuses, array $audit): ?int
    {
        $id = (int) $version['content_version_id'];
        $contentId = (int) $version['content_id'];
        $archived = $statuses[ST_ARCHIVED];
        $approved = $statuses[ST_APPROVED];
        $reported = $statuses[ST_REPORTED];
        $considered = [$approved, $archived];
        // Read the latest committed family state after acquiring the header lock.
        $newer = $this->db->query(<<<'SQL'
            SELECT content_version_id
            FROM content_version
            WHERE content_id = ? AND content_version_id > ?
              AND archived_unreviewed = 0
              AND (status_id IN ? OR (status_id = ? AND status_before_report_id IN ?))
            LIMIT 1 FOR UPDATE
            SQL, [$contentId, $id, $considered, $reported, $considered]);
        if ($newer === false) {
            return null;
        }
        if ($newer->getRowArray() !== null || (int) $version['status_before_report_id'] === $archived) {
            return $archived;
        }

        $table = $this->db->table('content_version');
        if (! $table->where(['content_id' => $contentId, 'status_id' => $approved])->where('content_version_id <', $id)
            ->update(['status_id' => $archived] + $audit)
            || ! $table->where(['content_id' => $contentId, 'status_id' => $reported, 'status_before_report_id' => $approved])
                ->where('content_version_id <', $id)->update(['status_before_report_id' => $archived] + $audit)) {
            return null;
        }

        return $approved;
    }

    private function holdLinkedArticles(array $rejection, array $audit): bool
    {
        $statuses = WorkflowStatus::ids($this->db, 'article', [ST_SUBMITTED, ST_IN_REVIEW, ST_APPROVED, ST_REPORTED]);
        if ($statuses === []) {
            return false;
        }

        $version = $rejection['content_version_id'];
        $articles = $this->db->query(<<<'SQL'
            SELECT article.article_id, article.status_id, article.status_before_report_id
            FROM article JOIN article_content ON article_content.article_id = article.article_id
            WHERE article_content.content_version_id = ? AND article.status_id IN ?
            ORDER BY article.article_id FOR UPDATE
            SQL, [$version, array_values($statuses)]);
        if ($articles === false) {
            return false;
        }

        foreach ($articles->getResultArray() as $article) {
            $id = (int) $article['article_id'];
            $before = (int) $article['status_id'] === $statuses[ST_REPORTED]
                ? $article['status_before_report_id'] : $article['status_id'];
            if (! $this->db->table('report')->insert(['article_id' => $id] + $rejection)
                || ! $this->db->table('article')->where('article_id', $id)->update([
                    'status_id' => $statuses[ST_REPORTED], 'status_before_report_id' => $before, 'held_for_review' => 1,
                ] + $audit)) {
                return false;
            }
        }

        return true;
    }

    private function lockVersion(int $id): ?array
    {
        $version = $this->db->table('content_version')->select('content_id')->where('content_version_id', $id)->get()->getRowArray();
        if ($version === null || (new ContentModel($this->db))->lockRecord((int) $version['content_id'], null) === null) {
            return null;
        }

        $result = $this->db->query('SELECT content_version_id, content_id, status_id, status_before_report_id
            FROM content_version WHERE content_version_id = ? FOR UPDATE', [$id]);

        return $result === false ? null : $result->getRowArray();
    }

    private function lockArticle(int $id): ?array
    {
        $result = $this->db->query('SELECT article_id, status_id, status_before_report_id, held_for_review, published_at
            FROM article WHERE article_id = ? FOR UPDATE', [$id]);

        return $result === false ? null : $result->getRowArray();
    }

    private function lockAttachments(int $id): array
    {
        $result = $this->db->query(<<<'SQL'
            SELECT content_version.content_version_id, content_version.status_id, content_version.status_before_report_id,
                   content_version.archived_unreviewed,
                   header_status.code AS header_status, version_status.code AS version_status
            FROM article_content
            JOIN content ON content.content_id = article_content.content_id
            JOIN status AS header_status ON header_status.status_id = content.status_id
            LEFT JOIN content_version ON content_version.content_version_id = article_content.content_version_id
                AND content_version.content_id = article_content.content_id
            LEFT JOIN status AS version_status ON version_status.status_id = content_version.status_id
            WHERE article_content.article_id = ? ORDER BY content.content_id FOR UPDATE
            SQL, [$id]);

        return $result === false ? [] : $result->getResultArray();
    }

    private function versionPayload(BaseBuilder $query, bool $includeBytes): BaseBuilder
    {
        if ($includeBytes) {
            return $query->select('content_version.content');
        }

        return $query->select("CASE WHEN JSON_VALID(content_version.content)
            THEN JSON_REPLACE(content_version.content, '$.base64', '')
            ELSE content_version.content END AS content", false);
    }

    private function reportTypeQuery(): BaseBuilder
    {
        return $this->db->table('report_type')->select('report_type.report_type_id, report_type.name, report_type.code')
            ->join('status', 'status.status_id = report_type.status_id')->where('status.code', ST_ACTIVE);
    }
}
