<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use Config\ContentPayload as Config;
use InvalidArgumentException;

class ContentPayload
{
    public static function prepare(string $type, string $text, ?UploadedFile $media, bool $required): ?array
    {
        if (! array_key_exists($type, Config::FORMATS)) {
            throw new InvalidArgumentException('invalidType');
        }

        if ($type === 'TEXT') {
            if (trim($text) === '') {
                if ($required) {
                    throw new InvalidArgumentException('textRequired');
                }

                return null;
            }

            if (strlen($text) > Config::MAX_UPLOAD_KIB * 1024 || ! mb_check_encoding($text, 'UTF-8')) {
                throw new InvalidArgumentException('invalidText');
            }

            return [
                'content'  => json_encode(['type' => $type, 'text' => $text], JSON_THROW_ON_ERROR),
                'filesize' => strlen($text),
            ];
        }

        if ($media === null || $media->getError() === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new InvalidArgumentException('uploadRequired');
            }

            return null;
        }

        if (! $media->isValid() || $media->getSize() > Config::MAX_UPLOAD_KIB * 1024) {
            throw new InvalidArgumentException('invalidUpload');
        }

        $mime = $media->getMimeType();
        if (! isset(Config::FORMATS[$type][$mime])) {
            throw new InvalidArgumentException('invalidFormat');
        }

        $bytes = file_get_contents($media->getTempName());
        if ($bytes === false || $bytes === '' || strlen($bytes) > Config::MAX_UPLOAD_KIB * 1024) {
            throw new InvalidArgumentException('invalidUpload');
        }

        return [
            'content'  => json_encode(['type' => $type, 'mime' => $mime, 'base64' => base64_encode($bytes)], JSON_THROW_ON_ERROR),
            'filesize' => strlen($bytes),
        ];
    }

    public static function read(string $value): array
    {
        $payload = json_decode($value, true);
        $type = $payload['type'] ?? null;
        $mime = $payload['mime'] ?? null;
        if ($type === 'TEXT' && is_string($payload['text'] ?? null)) {
            return $payload;
        }

        if (is_string($type) && is_string($mime) && isset(Config::FORMATS[$type][$mime])
            && is_string($payload['base64'] ?? null)) {
            return [
                'type'      => $type,
                'mime'      => $mime,
                'base64'    => $payload['base64'],
                'extension' => Config::FORMATS[$type][$mime],
            ];
        }

        // Older plain-text rows have no payload metadata.
        return ['type' => 'TEXT', 'text' => $value];
    }
}
