<?php

namespace App\Models;

use App\Models\Traits\ContentTransaction;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class ArticleModel extends Model
{
    use ContentTransaction;

    public const PUBLISHED_PER_PAGE = 10;

    protected $table = 'article';
    protected $primaryKey = 'article_id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'title', 'is_anonymous', 'status_id', 'created_at', 'created_by', 'updated_at', 'updated_by', 'published_at',
    ];

    public function listPage(?int $ownerId): array
    {
        $this->articles($ownerId);

        return $this->orderBy('article.article_id', 'DESC')->paginate(25, 'articles');
    }

    public function publishedPage(): array
    {
        $this->publishedFeedQuery($this->articles(null));

        return $this->paginate(self::PUBLISHED_PER_PAGE, 'published');
    }

    public function publishedTitles(): array
    {
        return $this->publishedFeedQuery($this->articleQuery()->select('article.article_id, article.title'))
            ->get()->getResultArray();
    }

    public function record(int $id, ?int $ownerId): ?array
    {
        return $this->articles($ownerId)->where('article.article_id', $id)->get()->getRowArray();
    }

    public function composition(array $articleIds, bool $public = false): array
    {
        if ($articleIds === []) {
            return [];
        }

        $query = $this->links()->whereIn('article_content.article_id', $articleIds);
        if ($public) {
            $this->publicLinks($query);
        }

        return $this->selectPreview($query)
            ->select('article_content.article_id, article_content.order, article_content.is_inline')
            ->select('content_version.archived_unreviewed')
            ->select('content_status.code AS header_status, version_status.code AS version_status, version_status.name AS version_status_name')
            ->orderBy('article_content.order')
            ->get()
            ->getResultArray();
    }

    public function browse(string $term, int $page, array $exclude): array
    {
        $query = $this->versions($this->db->table('content_version'));
        $this->approvedContent($query);
        $query->where('content_version.content_version_id = (
            SELECT MAX(candidate.content_version_id)
            FROM content_version AS candidate
            WHERE candidate.content_id = content.content_id
              AND candidate.status_id = content_version.status_id
        )', null, false);
        if ($term !== '') {
            $query->like('content_version.name', $term);
        }
        if ($exclude !== []) {
            $query->whereNotIn('content.content_id', $exclude);
        }

        $rows = $this->selectPreview($query)->orderBy('content_version.name')->orderBy('content.content_id')
            ->get(16, ($page - 1) * 15)->getResultArray();

        return ['rows' => array_slice($rows, 0, 15), 'more' => count($rows) > 15];
    }

    public function approvedPreviews(array $versionIds): array
    {
        if ($versionIds === []) {
            return [];
        }

        $query = $this->approvedContent($this->versions($this->db->table('content_version')));

        return $this->selectPreview($query)->whereIn('content_version.content_version_id', $versionIds)
            ->get()->getResultArray();
    }

    public function media(int $versionId, ?int $articleId, ?int $ownerId, bool $public, bool $picker = false): ?string
    {
        if ($articleId !== null) {
            $query = $this->links()->where('article_content.article_id', $articleId);
            if ($ownerId !== null) {
                $query->where('article.created_by', $ownerId);
            }
            if ($public) {
                $this->publicLinks($query);
            }

            $attached = $query->select('content_version.content')
                ->where('content_version.content_version_id', $versionId)->get()->getRowArray();
            if ($attached !== null || ! $picker) {
                return $attached['content'] ?? null;
            }
        }

        return $this->approvedContent($this->versions($this->db->table('content_version')))
            ->select('content_version.content')->where('content_version.content_version_id', $versionId)
            ->get()->getRowArray()['content'] ?? null;
    }

    public function saveComposition(?int $id, ?int $ownerId, array $fields, array $items, int $actorId): ?string
    {
        return $this->transact(function () use ($id, $ownerId, $fields, $items, $actorId): ?string {
            $now = date('Y-m-d H:i:s');
            $oldLinks = [];
            $contentModel = new ContentModel($this->db);

            if ($id === null) {
                $statusId = $this->articleStatusId(ST_SUBMITTED);
                if ($statusId === null) {
                    return 'statusUnavailable';
                }

                $saved = $this->insert($fields + ['created_at' => $now, 'created_by' => $actorId, 'status_id' => $statusId]);
                if ($saved === false) {
                    return 'saveFailed';
                }
                $id = (int) $saved;
                $authorId = $actorId;
            } else {
                $sql = 'SELECT created_by FROM article WHERE article_id = ?';
                $arguments = [$id];
                if ($ownerId !== null) {
                    $sql .= ' AND created_by = ?';
                    $arguments[] = $ownerId;
                }
                $locked = $this->db->query($sql . ' FOR UPDATE', $arguments);
                $record = $locked === false ? null : $locked->getRowArray();
                if ($record === null) {
                    return 'saveFailed';
                }
                $authorId = (int) $record['created_by'];
                $oldLinks = array_column($this->db->table('article_content')->where('article_id', $id)
                    ->get()->getResultArray(), null, 'content_id');
                if (! $this->update($id, $fields + ['updated_at' => $now, 'updated_by' => $actorId])) {
                    return 'saveFailed';
                }
            }

            $links = [];
            $approvedStatusId = WorkflowStatus::id($this->db, 'content_version', ST_APPROVED);
            $activeStatusId = $contentModel->workflowStatusId(ST_ACTIVE);
            foreach ($items as $index => $item) {
                if (isset($item['payload'])) {
                    $link = $this->createInlineText($contentModel, $item, $authorId, $now);
                    if (is_string($link)) {
                        return $link;
                    }
                } else {
                    $link = $this->selectedLink($item, $oldLinks, $approvedStatusId, $activeStatusId);
                    if ($link === null) {
                        return 'unavailableContent';
                    }
                }

                if (isset($links[$link['content_id']])) {
                    return 'duplicateContent';
                }
                $links[$link['content_id']] = $link + ['article_id' => $id, 'order' => $index + 1];
            }

            $table = $this->db->table('article_content');
            if (! $table->where('article_id', $id)->delete()
                || $table->insertBatch(array_values($links)) !== count($links)) {
                return 'saveFailed';
            }

            return null;
        });
    }

    private function articles(?int $ownerId): BaseBuilder
    {
        $query = $this->articleQuery()
            ->select('article.article_id, article.title, article.is_anonymous, article.created_by, article.created_at, article.updated_at, article.published_at')
            ->select('article_status.name AS status_name, article_status.code AS status_code, author.name AS author_name');

        return $ownerId === null ? $query : $query->where('article.created_by', $ownerId);
    }

    private function articleQuery(): BaseBuilder
    {
        return $this->builder()
            ->join('status AS article_status', 'article_status.status_id = article.status_id')
            ->join('user AS author', 'author.user_id = article.created_by');
    }

    private function publishedFeedQuery(BaseBuilder $query): BaseBuilder
    {
        $this->publicArticles($query);

        return $query->orderBy('COALESCE(article.published_at, article.updated_at, article.created_at)', 'DESC', false)
            ->orderBy('article.article_id', 'DESC');
    }

    private function links(): BaseBuilder
    {
        return $this->versions($this->db->table('article_content')
            ->join('article', 'article.article_id = article_content.article_id')
            ->join('content', 'content.content_id = article_content.content_id')
            ->join('content_version', 'content_version.content_version_id = article_content.content_version_id'
                . ' AND content_version.content_id = article_content.content_id', 'left'), true);
    }

    private function versions(BaseBuilder $query, bool $joinedContent = false): BaseBuilder
    {
        if (! $joinedContent) {
            $query->join('content', 'content.content_id = content_version.content_id');
        }

        return $query->join('user AS content_author', 'content_author.user_id = content.created_by')
            ->join('status AS content_status', 'content_status.status_id = content.status_id')
            ->join('status AS version_status', 'version_status.status_id = content_version.status_id', 'left');
    }

    private function approvedContent(BaseBuilder $query): BaseBuilder
    {
        return $query->where(['content_status.code' => ST_ACTIVE, 'version_status.code' => ST_APPROVED]);
    }

    private function publicLinks(BaseBuilder $query): void
    {
        $query->join('status AS article_status', 'article_status.status_id = article.status_id')
            ->join('status AS previous_version_status', 'previous_version_status.status_id = content_version.status_before_report_id', 'left')
            ->where('content_status.code', ST_ACTIVE)
            ->where('content_version.archived_unreviewed', 0)
            ->groupStart()
                ->whereIn('version_status.code', [ST_APPROVED, ST_ARCHIVED])
                ->orGroupStart()
                    ->where('version_status.code', ST_REPORTED)
                    ->whereIn('previous_version_status.code', [ST_APPROVED, ST_ARCHIVED])
                ->groupEnd()
            ->groupEnd();
        $this->publicArticles($query);
    }

    private function publicArticles(BaseBuilder $query): void
    {
        $query->join('status AS previous_article_status', 'previous_article_status.status_id = article.status_before_report_id', 'left')
            ->where('article.held_for_review', 0)
            ->groupStart()->where('article_status.code', ST_APPROVED)
                ->orGroupStart()->where('article_status.code', ST_REPORTED)
                    ->where('previous_article_status.code', ST_APPROVED)
                ->groupEnd()
            ->groupEnd();
    }

    private function selectPreview(BaseBuilder $query): BaseBuilder
    {
        return $query->select('content.content_id, content.created_by, content.is_anonymous, content_author.name AS creator_name')
            ->select('content_version.content_version_id, COALESCE(content_version.name, content.name) AS name')
            ->select("CASE WHEN JSON_VALID(content_version.content)
                THEN JSON_REPLACE(content_version.content, '$.base64', '')
                ELSE content_version.content END AS payload", false);
    }

    private function articleStatusId(string $code): ?int
    {
        return WorkflowStatus::id($this->db, 'article', $code);
    }

    private function selectedLink(array $item, array $oldLinks, ?int $approvedStatusId, ?int $activeStatusId): ?array
    {
        $contentId = $item['contentId'];
        $versionId = $item['versionId'];
        $previous = $oldLinks[$contentId] ?? null;
        if ($previous !== null && (int) $previous['content_version_id'] === $versionId) {
            return ['content_id' => $contentId, 'content_version_id' => $versionId ?: null, 'is_inline' => (int) $previous['is_inline']];
        }

        $result = $this->db->query(<<<'SQL'
            SELECT content.status_id AS content_status_id, content_version.status_id AS version_status_id
            FROM content JOIN content_version ON content_version.content_id = content.content_id
            WHERE content.content_id = ? AND content_version.content_version_id = ? FOR UPDATE
            SQL, [$contentId, $versionId]);
        $row = $result === false ? null : $result->getRowArray();
        if ($row === null || (int) $row['content_status_id'] !== $activeStatusId || (int) $row['version_status_id'] !== $approvedStatusId) {
            return null;
        }

        return ['content_id' => $contentId, 'content_version_id' => $versionId, 'is_inline' => 0];
    }

    private function createInlineText(ContentModel $model, array $item, int $authorId, string $now): array|string
    {
        $active = $model->workflowStatusId(ST_ACTIVE);
        $statusId = WorkflowStatus::id($this->db, 'content_version', ST_SUBMITTED);
        $type = $this->db->table('content_type')->select('content_type_id')
            ->join('status', 'status.status_id = content_type.status_id')
            ->where(['content_type.code' => 'TEXT', 'status.code' => ST_ACTIVE])->limit(2)->get()->getResultArray();
        if ($active === null || $statusId === null || count($type) !== 1) {
            return 'textUnavailable';
        }

        $audit = ['name' => $item['name'], 'created_at' => $now, 'created_by' => $authorId];
        $id = $model->insert($audit + ['content_type_id' => (int) $type[0]['content_type_id'], 'is_anonymous' => 0, 'status_id' => $active]);
        if ($id === false) {
            return 'saveFailed';
        }

        $versionId = (new ContentVersionModel($this->db))->insert($audit + $item['payload'] + ['content_id' => (int) $id, 'status_id' => $statusId]);

        return $versionId === false
            ? 'saveFailed'
            : ['content_id' => (int) $id, 'content_version_id' => (int) $versionId, 'is_inline' => 1];
    }
}
