<?php

use App\Models\ContentModel;
use App\Models\ContentVersionModel;
use App\Models\ModerationModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;

final class NavigationTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const USER_ID = 23;

    #[DataProvider('listEntries')]
    public function testIndexOpensThePermittedList(string $index, string $list, string $resource, bool $admin = false): void
    {
        $this->signInWith([$resource], $admin ? [$resource] : []);
        if ($resource === 'CONTENT_VERSION_LIST') {
            $content = $this->createMock(ContentModel::class);
            $content->method('record')->with(42, self::USER_ID)->willReturn(['content_id' => 42]);
            Factories::injectMock('models', ContentModel::class, $content);
        }

        $this->get($index)->assertRedirectTo($list);
    }

    public static function listEntries(): iterable
    {
        yield ['article', 'article/list', 'ARTICLE_LIST'];
        yield ['content', 'content/list', 'CONTENT_LIST'];
        yield ['content/42/versions', 'content/42/versions/list', 'CONTENT_VERSION_LIST'];
        yield ['users', 'users/list', 'USER_LIST', true];
        yield ['roles', 'roles/list', 'ROLE_LIST', true];
        yield ['masterdata/content_type', 'masterdata/content_type/list', 'MASTERDATA_CONTENT_TYPE_LIST'];
        yield ['masterdata/report_type', 'masterdata/report_type/list', 'MASTERDATA_REPORT_TYPE_LIST'];
        yield ['review', 'review/articles', 'REVIEW_ARTICLES'];
        yield ['reports', 'reports/content', 'REPORT_CONTENT'];
    }

    public function testArticleIndexRequiresListAccess(): void
    {
        $this->signInWith(['ARTICLE_ADD']);

        $this->get('article')->assertStatus(403);
    }

    public function testQueueListDoesNotRepeatItsOwnLinkInTheBreadcrumb(): void
    {
        $this->signInWith(['DASHBOARD_VIEW', 'REPORT_CONTENT']);
        $moderation = $this->createMock(ModerationModel::class);
        $moderation->method('queue')->willReturn(['rows' => [], 'total' => 0]);
        Factories::injectMock('models', ModerationModel::class, $moderation);

        $this->assertSame([
            ['Dashboard', '/dashboard'],
            ['Reported content versions', null],
        ], $this->readBreadcrumb($this->get('reports/content')));
    }

    #[DataProvider('nestedTrails')]
    public function testVersionBreadcrumbLinksToItsAccessibleParents(int $ownerId, array $admin, array $parents, string $backPath): void
    {
        $this->signInWith(['DASHBOARD_VIEW', 'CONTENT_LIST', 'CONTENT_VIEW', 'CONTENT_VERSION_LIST', 'CONTENT_VERSION_VIEW'], $admin);
        $content = $this->createMock(ContentModel::class);
        $content->method('record')->willReturn(['content_id' => 42, 'name' => 'Parent <image>', 'created_by' => $ownerId]);
        Factories::injectMock('models', ContentModel::class, $content);
        $version = $this->createMock(ContentVersionModel::class);
        $version->method('record')->willReturn([
            'content_version_id' => 7,
            'name' => 'Second <version>',
            'content' => 'Version contents',
            'status_code' => ST_APPROVED,
            'status_name' => 'Approved',
            'filesize' => 16,
            'created_at' => '2026-12-10 10:00:00',
            'created_by_name' => 'Reviewer',
        ]);
        Factories::injectMock('models', ContentVersionModel::class, $version);

        $response = $this->get('content/42/versions/view/7');
        $this->assertSame([
            ['Dashboard', '/dashboard'],
            ['Content library', '/content/list'],
            ...$parents,
            ['Second <version>', null],
        ], $this->readBreadcrumb($response));
        $document = HTMLDocument::createFromString($response->response()->getBody(), LIBXML_NOERROR);
        $back = $document->querySelector('.gic-page-back');
        $this->assertNotNull($back);
        $this->assertSame($backPath, parse_url($back->getAttribute('href'), PHP_URL_PATH));
    }

    public static function nestedTrails(): iterable
    {
        yield 'own content' => [self::USER_ID, [], [
            ['Parent <image>', '/content/view/42'],
            ['Versions', '/content/42/versions/list'],
        ], '/content/42/versions/list'];
        yield 'another owner with version detail access only' => [99, ['CONTENT_VERSION_VIEW'], [], '/content/list'];
    }

    private function signInWith(array $granted, array $admin = []): void
    {
        $users = $this->createMock(UserModel::class);
        $users->method('grantedResources')->willReturn($granted);
        $users->method('administratorResources')->willReturn($admin);
        Factories::injectMock('models', UserModel::class, $users);
        $this->withSession(['gic_user_id' => self::USER_ID]);
    }

    private function readBreadcrumb(TestResponse $response): array
    {
        $response->assertStatus(200);
        $document = HTMLDocument::createFromString($response->response()->getBody(), LIBXML_NOERROR);
        $navigation = $document->querySelector('main > nav[aria-label="Breadcrumb"]');
        $this->assertNotNull($navigation);

        $trail = [];
        foreach ($navigation->querySelectorAll('li') as $item) {
            $link = $item->querySelector('a');
            $path = $link === null ? null : parse_url($link->getAttribute('href'), PHP_URL_PATH);
            $trail[] = [trim($item->textContent), $path];
        }
        $this->assertSame(1, count($navigation->querySelectorAll('li[aria-current="page"]')));

        return $trail;
    }
}
