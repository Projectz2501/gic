<?php

use App\Libraries\ContentMediaResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use PHPUnit\Framework\Attributes\DataProvider;

final class ContentMediaResponseTest extends CIUnitTestCase
{
    #[DataProvider('ranges')]
    public function testMediaResponse(string $range, bool $head, int $status, string $contentRange, string $body): void
    {
        $response = ContentMediaResponse::build(new Response(config(App::class)), 'video/mp4', '0123456789', $range, $head);

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame('video/mp4', $response->getHeaderLine('Content-Type'));
        $this->assertSame('bytes', $response->getHeaderLine('Accept-Ranges'));
        $this->assertSame($contentRange, $response->getHeaderLine('Content-Range'));
        $this->assertSame((string) ($head ? 10 : strlen($body)), $response->getHeaderLine('Content-Length'));
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        $this->assertSame($body, $response->getBody());
    }

    public static function ranges(): iterable
    {
        yield 'whole file' => ['', false, 200, '', '0123456789'];
        yield 'metadata probe' => ['bytes=0-1', false, 206, 'bytes 0-1/10', '01'];
        yield 'open end' => ['bytes=7-', false, 206, 'bytes 7-9/10', '789'];
        yield 'suffix' => ['bytes=-3', false, 206, 'bytes 7-9/10', '789'];
        yield 'end past EOF' => ['bytes=8-99', false, 206, 'bytes 8-9/10', '89'];
        yield 'oversized suffix' => ['bytes=-99', false, 206, 'bytes 0-9/10', '0123456789'];
        yield 'start past EOF' => ['bytes=10-', false, 416, 'bytes */10', ''];
        yield 'reversed bounds' => ['bytes=8-4', false, 416, 'bytes */10', ''];
        yield 'zero suffix' => ['bytes=-0', false, 416, 'bytes */10', ''];
        yield 'multiple ranges' => ['bytes=0-1,4-5', false, 200, '', '0123456789'];
        yield 'head metadata' => ['bytes=0-1', true, 200, '', ''];
    }
}
