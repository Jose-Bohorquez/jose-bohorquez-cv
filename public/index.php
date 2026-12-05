<?php
declare(strict_types=1);

$indexHtml = __DIR__ . '/index.html';

if (!is_file($indexHtml)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'No se encontro index.html';
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
readfile($indexHtml);
exit;
