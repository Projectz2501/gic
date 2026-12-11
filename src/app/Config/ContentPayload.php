<?php

namespace Config;

class ContentPayload
{
    public const FORMATS = [
        'TEXT' => [],
        'IMAGE' => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ],
        'VIDEO' => [
            'video/mp4'       => 'mp4',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
            'video/ogg'       => 'ogv',
        ],
        'AUDIO' => [
            'audio/mpeg' => 'mp3',
            'audio/mp4'  => 'm4a',
            'audio/wav'  => 'wav',
            'audio/x-wav' => 'wav',
            'audio/ogg'  => 'ogg',
            'audio/webm' => 'webm',
            'audio/flac' => 'flac',
        ],
    ];

    public const MAX_UPLOAD_KIB = 10240;
}
