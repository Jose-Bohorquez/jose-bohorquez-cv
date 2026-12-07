<?php
// Receptor de logs de seguridad — Contrato HMAC SHA256

header('Content-Type: application/json');
require_once __DIR__ . '/lib/functions.php';

$cfg = load_config();

// Método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

// Lectura cuerpo
$body = file_get_contents('php://input');
$size = strlen($body);

if ($size > $cfg['max_body_size']) {
    http_response_code(413);
    echo json_encode(['ok' => false]);
    exit;
}

// Parse JSON
$data = json_decode($body, true);
if ($data === null) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

// Validar campos requeridos
$site = $data['site'] ?? null;
$timestamp = $data['sent_at'] ?? null;

if (!$site || !isset($cfg['sites'][$site])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

if (!is_int($timestamp) || !validate_timestamp($timestamp, $cfg['timestamp_window_seconds'])) {
    http_response_code(408);
    echo json_encode(['ok' => false]);
    exit;
}

// Cabeceras
$header_ts = $_SERVER['HTTP_X_RP_TIMESTAMP'] ?? null;
$signature = $_SERVER['HTTP_X_RP_SIGNATURE'] ?? null;

if (!$header_ts || !$signature) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

// Validar firma
if (!validate_signature($header_ts, $body, $signature, $cfg['sites'][$site])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

// IP emisor
$ip = get_client_ip();

// Rate limit
if (!check_rate_limit($site, $ip)) {
    http_response_code(429);
    echo json_encode(['ok' => false]);
    exit;
}

// Deduplicación
if (check_duplicate($site, $header_ts, $signature)) {
    http_response_code(200);
    echo json_encode(['ok' => true, 'stored' => 0]);
    exit;
}

// Procesar eventos
$stored = 0;
$type = $data['type'] ?? null;

if ($type === 'events' && isset($data['events']) && is_array($data['events'])) {
    foreach ($data['events'] as $event) {
        if (!is_array($event)) continue;

        $e = [
            'ts' => (int)($event['ts'] ?? time()),
            'type' => sanitize_field($event['type'] ?? '', 50),
            'msg' => sanitize_field($event['msg'] ?? '', $cfg['max_field_length']),
            'user' => sanitize_field($event['user'] ?? '', 100),
            'ip' => sanitize_field($event['ip'] ?? '', 50),
            'critical' => (bool)($event['critical'] ?? false),
        ];

        save_event($site, $e['ts'], $ip, $e);
        $stored++;

        // Alert si critical
        if ($e['critical'] && $cfg['alert_email']) {
            // Implementar si es necesario
        }
    }
}

if ($type === 'heartbeat' && isset($data['state'])) {
    save_heartbeat($site, $timestamp, $data['seq'] ?? 0, $data['state']);
}

// Limpieza (máximo una vez al día por sitio)
$lock_file = $cfg['data_dir'] . '/' . $site . '/.cleanup_lock';
if (!file_exists($lock_file) || time() - filemtime($lock_file) > 86400) {
    cleanup_old_logs();
    @touch($lock_file);
}

http_response_code(200);
echo json_encode(['ok' => true, 'stored' => $stored]);
