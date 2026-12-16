<?php

use App\Models\ContentVersionModel;
use App\Models\ModerationModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class ContentRevisionTest extends CIUnitTestCase
{
    public function testRevisionArchivesOnlyPendingVersionsOfTheSameContent(): void
    {
        $db = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => ''], false);
        $db->query('CREATE TABLE status (status_id INTEGER PRIMARY KEY, code TEXT)');
        $db->query('CREATE TABLE group_status (group_status_id INTEGER PRIMARY KEY, name TEXT)');
        $db->query('CREATE TABLE group_status_status (group_status_id INTEGER, status_id INTEGER)');
        $db->query('CREATE TABLE content_version (
            content_version_id INTEGER PRIMARY KEY, content_id INTEGER, name TEXT, content TEXT, filesize INTEGER,
            archived_unreviewed INTEGER DEFAULT 0, created_at TEXT, created_by INTEGER,
            updated_at TEXT, updated_by INTEGER, status_id INTEGER
        )');
        $db->query("INSERT INTO group_status VALUES (1, 'content_version')");
        $db->query('INSERT INTO status VALUES (1, ?), (2, ?), (3, ?)', [ST_SUBMITTED, ST_ARCHIVED, ST_APPROVED]);
        $db->query('INSERT INTO group_status_status VALUES (1, 1), (1, 2), (1, 3)');
        $db->query('INSERT INTO content_version (content_id, status_id) VALUES (10, 1), (10, 1), (10, 3), (11, 1)');

        $versions = new ContentVersionModel($db);
        $db->transBegin();
        $this->assertNull($versions->submitRevision(10, 'Revision', ['content' => 'text', 'filesize' => 4], 1, 23));
        $db->transCommit();

        $rows = $db->table('content_version')->orderBy('content_version_id')->get()->getResultArray();
        $this->assertSame([2, 2, 3, 1, 1], array_column($rows, 'status_id'));
        $this->assertSame([1, 1, 0, 0, 0], array_column($rows, 'archived_unreviewed'));
        $this->assertSame([23, 23, null, null, null], array_column($rows, 'updated_by'));
        $this->assertSame(23, $rows[4]['created_by']);
    }

    public function testOnlyPreviouslyApprovedArchivesCanBePublished(): void
    {
        $moderation = new ModerationModel();
        $part = ['header_status' => ST_ACTIVE, 'version_status' => ST_ARCHIVED];
        $this->assertFalse($moderation->publishable([$part + ['archived_unreviewed' => 1]]));
        $this->assertTrue($moderation->publishable([$part + ['archived_unreviewed' => 0]]));
    }
}
