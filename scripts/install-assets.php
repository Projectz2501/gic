<?php

declare(strict_types=1);

// Run inside the development container: php /opt/gic/install-assets.php.
$target = '/var/www/html/public/assets/vendor/bootstrap';
if (! is_dir($target) && ! mkdir($target, 0755, true) && ! is_dir($target)) {
    throw new RuntimeException('Cannot create the Bootstrap asset directory.');
}

$assets = [
    'bootstrap.min.css' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css',
        'sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB',
    ],
    'bootstrap.bundle.min.js' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js',
        'FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI',
    ],
    'LICENSE' => [
        'https://raw.githubusercontent.com/twbs/bootstrap/v5.3.8/LICENSE',
        null,
    ],
];
$context = stream_context_create(['http' => ['timeout' => 90]]);

foreach ($assets as $filename => [$url, $expectedHash]) {
    $data = file_get_contents($url, false, $context);
    if ($data === false) {
        throw new RuntimeException('Download failed: ' . $filename);
    }
    if ($expectedHash !== null && ! hash_equals($expectedHash, base64_encode(hash('sha384', $data, true)))) {
        throw new RuntimeException('Bootstrap integrity check failed: ' . $filename);
    }
    if (file_put_contents($target . '/' . $filename, $data) === false) {
        throw new RuntimeException('Cannot write: ' . $filename);
    }
    echo 'Installed ' . $filename . PHP_EOL;
}
