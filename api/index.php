<?php

// Entry point Vercel Serverless Function untuk Laravel 13 (Pigura Matahari).
// Filesystem Vercel bersifat read-only selain /tmp, jadi pastikan direktori /tmp/storage tersedia.
$tmpDirs = [
    '/tmp/storage/app/public',
    '/tmp/storage/app/private',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Jika sertifikat CA MySQL diberikan lewat env (format PEM / base64), tulis ke /tmp untuk PDO SSL.
$sslCaPem = getenv('MYSQL_ATTR_SSL_CA_PEM') ?: ($_ENV['MYSQL_ATTR_SSL_CA_PEM'] ?? $_SERVER['MYSQL_ATTR_SSL_CA_PEM'] ?? '');
if (is_string($sslCaPem) && trim($sslCaPem) !== '') {
    $pemContent = str_contains($sslCaPem, 'BEGIN CERTIFICATE')
        ? str_replace('\n', "\n", $sslCaPem)
        : (base64_decode($sslCaPem, true) ?: $sslCaPem);

    $caFile = '/tmp/mysql-ca.pem';
    if (! file_exists($caFile)) {
        @file_put_contents($caFile, $pemContent);
    }
    putenv("MYSQL_ATTR_SSL_CA={$caFile}");
    $_ENV['MYSQL_ATTR_SSL_CA'] = $caFile;
    $_SERVER['MYSQL_ATTR_SSL_CA'] = $caFile;
}

// Vercel menjalankan entrypoint di /api/index.php sehingga Symfony Request mengira basePath = /api
// dan memotong prefix /api dari semua route /api/*. Reset ke /index.php agar route REST API cocok.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../public/index.php';
