<?php
declare(strict_types=1);

$root = __DIR__;
$sourceHtml = $root . '/cv_bd_06.html';
$tempHtml = $root . '/.cv_bd_06_lineal_tmp.html';
$outputPng = $root . '/cv_bd_06_full.png';
$outputPdf = $root . '/cv_bd_06_lineal.pdf';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (is_file($outputPdf) && filesize($outputPdf) > 0) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="cv_bd_06_lineal.pdf"');
    header('Content-Length: ' . (string) filesize($outputPdf));
    readfile($outputPdf);
    exit;
}

if (!is_file($sourceHtml)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'No se encontro el archivo fuente del CV.';
    exit;
}

if (!function_exists('exec')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "El hosting no permite ejecutar comandos del sistema.\n";
    echo "Sube tambien el archivo cv_bd_06_lineal.pdf para servirlo de forma estatica.\n";
    exit;
}

$disabledFunctions = array_map('trim', explode(',', (string) ini_get('disable_functions')));
if (in_array('exec', $disabledFunctions, true)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "La funcion exec() esta deshabilitada en este hosting.\n";
    echo "Sube tambien el archivo cv_bd_06_lineal.pdf para servirlo de forma estatica.\n";
    exit;
}

$html = file_get_contents($sourceHtml);
if ($html === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'No fue posible leer el HTML del CV.';
    exit;
}

$html = str_replace('<body class="mode-a4">', '<body class="mode-linear exporting">', $html);

if (file_put_contents($tempHtml, $html) === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'No fue posible preparar la vista lineal temporal.';
    exit;
}

$chromiumCmd = sprintf(
    'chromium --headless --no-sandbox --disable-gpu --window-size=794,16000 --screenshot=%s %s 2>&1',
    escapeshellarg($outputPng),
    escapeshellarg('file://' . $tempHtml)
);

$convertCmd = sprintf(
    'convert %s -trim +repage -bordercolor white -border 20 %s 2>&1',
    escapeshellarg($outputPng),
    escapeshellarg($outputPdf)
);

$chromiumOutput = [];
$chromiumExit = 0;

$chromiumCheck = [];
$chromiumCheckExit = 0;
exec('command -v chromium 2>&1', $chromiumCheck, $chromiumCheckExit);
if ($chromiumCheckExit !== 0) {
    @unlink($tempHtml);
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "El servidor no tiene chromium disponible.\n";
    echo "Sube tambien cv_bd_06_lineal.pdf para evitar generacion dinamica.\n";
    exit;
}

$convertCheck = [];
$convertCheckExit = 0;
exec('command -v convert 2>&1', $convertCheck, $convertCheckExit);
if ($convertCheckExit !== 0) {
    @unlink($tempHtml);
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "El servidor no tiene ImageMagick convert disponible.\n";
    echo "Sube tambien cv_bd_06_lineal.pdf para evitar generacion dinamica.\n";
    exit;
}

exec($chromiumCmd, $chromiumOutput, $chromiumExit);

if ($chromiumExit !== 0 || !is_file($outputPng)) {
    @unlink($tempHtml);
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Fallo la generacion de la captura lineal.\n\n";
    echo implode("\n", $chromiumOutput);
    exit;
}

$convertOutput = [];
$convertExit = 0;
exec($convertCmd, $convertOutput, $convertExit);
@unlink($tempHtml);

if ($convertExit !== 0 || !is_file($outputPdf)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Fallo la conversion del PDF lineal.\n\n";
    echo implode("\n", $convertOutput);
    exit;
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="cv_bd_06_lineal.pdf"');
header('Content-Length: ' . (string) filesize($outputPdf));
readfile($outputPdf);
