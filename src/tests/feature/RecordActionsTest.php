<?php

use App\Models\ContentModel;
use App\Models\ContentVersionModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Dom\Element;
use Dom\HTMLDocument;

final class RecordActionsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testContentListAndAjaxUseTheSamePermittedActions(): void
    {
        $this->signInWith(['CONTENT_LIST', 'CONTENT_VIEW', 'CONTENT_EDIT', 'CONTENT_VERSION_LIST'], ['CONTENT_LIST']);
        $fields = [
            'type_code' => 'IMAGE',
            'type_name' => 'Image',
            'status_code' => ST_ACTIVE,
            'status_name' => 'Active',
            'is_anonymous' => 0,
        ];
        $rows = [
            ['content_id' => 42, 'name' => 'Own <image>', 'created_by' => 23] + $fields,
            ['content_id' => 43, 'name' => 'Other image', 'created_by' => 99] + $fields,
        ];
        $content = $this->createMock(ContentModel::class);
        $content->method('listPage')->with(null)->willReturn($rows);
        $content->method('tableData')->with([], null)->willReturn(['data' => $rows]);
        $content->pager = service('pager')->store('default', 1, 25, count($rows));
        Factories::injectMock('models', ContentModel::class, $content);

        $page = $this->get('content/list');
        $page->assertStatus(200);
        $document = HTMLDocument::createFromString($page->response()->getBody(), LIBXML_NOERROR);
        $names = $document->querySelectorAll('tbody th[scope="row"]');
        $this->assertSame('Own <image>', $names->item(0)->textContent);
        $this->assertSame(0, $names->item(0)->childElementCount);
        $this->assertSame(0, $names->item(1)->childElementCount);
        $expected = [
            ['View', 'gic-icon-view', '/content/view/42'],
            ['Edit content', 'gic-icon-edit', '/content/edit/42'],
            ['Versions', 'gic-icon-versions', '/content/42/versions/list'],
        ];
        $cells = $document->querySelectorAll('tbody .gic-content-actions');
        $this->assertSame($expected, $this->actions($cells->item(0)));
        $this->assertSame([], $this->actions($cells->item(1)));

        $ajax = $this->get('content/ajax_list');
        $ajax->assertStatus(200);
        $data = json_decode($ajax->response()->getBody(), true, 512, JSON_THROW_ON_ERROR)['data'];
        $this->assertSame('Own <image>', $data[0]['name']);
        $this->assertArrayNotHasKey('viewUrl', $data[0]);
        $document = HTMLDocument::createFromString('<main>' . $data[0]['actions'] . '</main>', LIBXML_NOERROR);
        $this->assertSame($expected, $this->actions($document->querySelector('main')));
        $document = HTMLDocument::createFromString('<main>' . $data[1]['actions'] . '</main>', LIBXML_NOERROR);
        $this->assertSame([], $this->actions($document->querySelector('main')));
    }

    public function testArchiveActionsForAnotherAuthorStayInsideTheArchive(): void
    {
        $this->signInWith(['ARCHIVE_LIST', 'ARCHIVE_VIEW', 'ARCHIVE_VERSION_LIST', 'CONTENT_EDIT'], ['CONTENT_EDIT']);
        $content = $this->createMock(ContentModel::class);
        $content->expects($this->once())->method('tableData')->with([], null, true)->willReturn(['data' => [[
            'content_id' => 42, 'name' => 'Other image', 'created_by' => 99, 'is_anonymous' => 0,
            'type_code' => 'IMAGE', 'type_name' => 'Image', 'status_code' => ST_ACTIVE, 'status_name' => 'Active',
        ]]]);
        Factories::injectMock('models', ContentModel::class, $content);

        $ajax = $this->get('archive/ajax_list');
        $ajax->assertStatus(200);
        $row = json_decode($ajax->response()->getBody(), true, 512, JSON_THROW_ON_ERROR)['data'][0];
        $document = HTMLDocument::createFromString('<main>' . $row['actions'] . '</main>', LIBXML_NOERROR);
        $this->assertSame([
            ['View', 'gic-icon-view', '/archive/view/42'],
            ['Versions', 'gic-icon-versions', '/archive/42/versions/list'],
        ], $this->actions($document->querySelector('main')));
        $this->get('content/ajax_list')->assertStatus(403);
    }

    public function testArchivePreviewDoesNotGrantFileDownloadsOrRevisionRights(): void
    {
        $this->signInWith(['ARCHIVE_VERSION_VIEW', 'CONTENT_VERSION_VIEW', 'CONTENT_VERSION_EDIT'], []);
        $content = $this->createMock(ContentModel::class);
        $content->expects($this->once())->method('record')->with(42, null, true)->willReturn([
            'content_id' => 42, 'name' => 'Image', 'created_by' => 99, 'is_anonymous' => 1,
        ]);
        Factories::injectMock('models', ContentModel::class, $content);
        $versions = $this->createMock(ContentVersionModel::class);
        $versions->expects($this->once())->method('record')->with(42, 43, null, false, true)->willReturn([
            'content_version_id' => 43, 'name' => 'First version', 'created_by_name' => 'Private author',
            'created_at' => '2026-12-16 10:00:00', 'status_code' => ST_ARCHIVED, 'status_name' => 'Archived',
            'content' => '{"type":"IMAGE","mime":"image/png","base64":""}', 'filesize' => 42,
        ]);
        Factories::injectMock('models', ContentVersionModel::class, $versions);

        $page = $this->get('archive/42/versions/view/43');
        $page->assertStatus(200);
        $page->assertDontSee('Private author');
        $document = HTMLDocument::createFromString($page->response()->getBody(), LIBXML_NOERROR);
        $this->assertNotNull($document->querySelector('img[src$="/archive/42/versions/media/43"]'));
        $this->assertNull($document->querySelector('.gic-icon-download'));
        $this->get('archive/42/versions/download/43')->assertStatus(403);
        $this->get('archive/42/versions/add')->assertStatus(403);
        $this->get('archive/42/versions/edit/43')->assertStatus(403);
    }

    public function testRoleActionsUseTranslatedLabelsAndPutDeleteLast(): void
    {
        $rights = ['ROLE_LIST', 'ROLE_VIEW', 'ROLE_EDIT', 'ROLE_DELETE'];
        $this->signInWith($rights, $rights);
        service('superglobals')->setCookie(config('Cookie')->prefix . 'gic_locale', 'pt-PT');
        $roles = $this->createMock(RoleModel::class);
        $roles->method('tableData')->willReturn(['data' => [[
            'role_id' => 42, 'name' => 'Editor', 'status_code' => ST_ACTIVE,
            'status_name' => 'Active', 'is_administrator' => false,
        ]]]);
        Factories::injectMock('models', RoleModel::class, $roles);

        $ajax = $this->get('roles/ajax_list');
        $ajax->assertStatus(200);
        $row = json_decode($ajax->response()->getBody(), true, 512, JSON_THROW_ON_ERROR)['data'][0];
        $document = HTMLDocument::createFromString('<main>' . $row['actions'] . '</main>', LIBXML_NOERROR);
        $this->assertSame([
            ['Ver', 'gic-icon-view', '/roles/view/42'],
            ['Editar perfil', 'gic-icon-edit', '/roles/edit/42'],
            ['Eliminar', 'gic-icon-delete', '/roles/delete/42'],
        ], $this->actions($document->querySelector('main')));
        $this->assertNotNull($document->querySelector('form[method="post"] input[type="hidden"]'));
    }

    private function signInWith(array $granted, array $admin): void
    {
        $users = $this->createMock(UserModel::class);
        $users->method('grantedResources')->willReturn($granted);
        $users->method('administratorResources')->willReturn($admin);
        Factories::injectMock('models', UserModel::class, $users);
        $this->withSession(['gic_user_id' => 23]);
    }

    private function actions(Element $container): array
    {
        $actions = [];
        foreach ($container->querySelectorAll('.gic-icon-button') as $button) {
            $label = $button->getAttribute('title');
            $this->assertSame($label, $button->getAttribute('aria-label'));
            $icon = $button->querySelector('span[aria-hidden="true"]');
            $url = $button->getAttribute('href') ?? $button->closest('form')->getAttribute('action');
            $actions[] = [$label, $icon->classList->item(1), parse_url($url, PHP_URL_PATH)];
        }

        return $actions;
    }
}
