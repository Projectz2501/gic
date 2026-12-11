<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;

class ContentMediaResponse
{
    public static function build(ResponseInterface $response, string $mime, string $bytes, string $range, bool $head = false): ResponseInterface
    {
        $size = strlen($bytes);
        $response->noCache()
            ->setContentType($mime, '')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline')
            ->setHeader('Accept-Ranges', 'bytes');

        if ($head || ! preg_match('/^bytes=(\d*)-(\d*)$/iD', trim($range), $match) || $match[1] . $match[2] === '') {
            return $response->setStatusCode(200)
                ->setHeader('Content-Length', (string) $size)
                ->setBody($head ? '' : $bytes);
        }

        // A suffix starts at the end of the file. An omitted end extends to the last byte.
        $start = $match[1] === '' ? max(0, $size - (int) $match[2]) : (int) $match[1];
        $end = $match[1] === '' || $match[2] === '' ? $size - 1 : min((int) $match[2], $size - 1);
        if ($start > $end) {
            return $response->setStatusCode(416)
                ->setHeader('Content-Range', "bytes */$size")
                ->setHeader('Content-Length', '0')
                ->setBody('');
        }

        $length = $end - $start + 1;

        return $response->setStatusCode(206)
            ->setHeader('Content-Range', "bytes $start-$end/$size")
            ->setHeader('Content-Length', (string) $length)
            ->setBody(substr($bytes, $start, $length));
    }
}
