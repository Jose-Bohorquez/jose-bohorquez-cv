<?php
// Pull logs on-demand desde WordPress — Solicitar logs antes de tiempo

header('Content-Type: application/json');
require_once __DIR__ . '/lib/functions.php';

$cfg = load_config();

// GET solo
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

// Parámetros
$site = $_GET['site'] ?? null;
$token = $_GET['token'] ?? null;

if (!$site || !isset($cfg['sites'][$site])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

// Token = HMAC simple de sitio + timestamp (opcional, o HTTP Basic)
$user = $_SERVER['PHP_AUTH_USER'] ?? null;
$pass = $_SERVER['PHP_AUTH_PW'] ?? null;

$auth_ok = false;

// Opción 1: HTTP Basic Auth (usuario admin)
if ($user === $cfg['viewer']['user'] && password_verify($pass, $cfg['viewer']['hash'])) {
    $auth_ok = true;
}

// Opción 2: Token HMAC en query
if (!$auth_ok && $token) {
    $now = time();
    $window = 300; // ±5 minutos
    if (preg_match('/^(\d+)\.(.+)$/', $token, $m)) {
        $ts = (int)$m[1];
        $sig = $m[2];
        if (abs($now - $ts) <= $window) {
            $expected = hash_hmac('sha256', $site . '.' . $ts, $cfg['sites'][$site], false);
            if (hash_equals($expected, $sig)) {
                $auth_ok = true;
            }
        }
    }
}

if (!$auth_ok) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

// Cargar logs recientes
$limit = (int)($_GET['limit'] ?? 100);
$limit = min($limit, 500);
$days = (int)($_GET['days'] ?? 1);
$type = $_GET['type'] ?? null;

$logs = get_site_logs($site, $limit * 10); // Obtener más y filtrar
$heartbeat = get_heartbeat($site);

// Filtrar por rango días
$cutoff = time() - ($days * 86400);
$logs = array_filter($logs, fn($e) => ($e['ts'] ?? 0) >= $cutoff);

// Filtrar por tipo si se especifica
if ($type) {
    $logs = array_filter($logs, fn($e) => ($e['type'] ?? '') === $type);
}

// Reordenar y limitar
$logs = array_values(array_slice(array_reverse($logs), 0, $limit));

http_response_code(200);
echo json_encode([
    'ok' => true,
    'site' => $site,
    'logs_count' => count($logs),
    'logs' => $logs,
    'heartbeat' => $heartbeat,
    'fetched_at' => time(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
