<?php
// Funciones compartidas monitor de logs

function load_config() {
    return require __DIR__ . '/../config.php';
}

function validate_signature($timestamp, $body, $signature, $secret) {
    $expected = hash_hmac('sha256', $timestamp . '.' . $body, $secret, false);
    return hash_equals($expected, $signature);
}

function validate_timestamp($timestamp, $window = 300) {
    $now = time();
    return abs($now - $timestamp) <= $window;
}

function load_dedupe_cache($site) {
    $cfg = load_config();
    $cache_file = $cfg['data_dir'] . '/' . $site . '/.dedupe';
    if (!file_exists($cache_file)) return [];
    $data = @json_decode(file_get_contents($cache_file), true);
    return is_array($data) ? $data : [];
}

function save_dedupe_cache($site, $cache) {
    $cfg = load_config();
    $cache_file = $cfg['data_dir'] . '/' . $site . '/.dedupe';
    $cache = array_slice($cache, 0, $cfg['dedupe_cache_size']);
    @file_put_contents($cache_file, json_encode($cache), LOCK_EX);
}

function check_duplicate($site, $timestamp, $signature) {
    $cache = load_dedupe_cache($site);
    $key = $timestamp . '|' . substr($signature, 0, 16);
    if (in_array($key, $cache, true)) return true;
    array_unshift($cache, $key);
    save_dedupe_cache($site, $cache);
    return false;
}

function get_client_ip() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function check_rate_limit($site, $ip) {
    $cfg = load_config();
    $rate_file = $cfg['data_dir'] . '/' . $site . '/.rate_' . md5($ip);
    $data = [];
    if (file_exists($rate_file)) {
        $data = @json_decode(file_get_contents($rate_file), true) ?? [];
    }
    $now = time();
    $window = $cfg['rate_limit_window_seconds'];
    $data = array_filter($data, fn($t) => $now - $t < $window);
    if (count($data) >= $cfg['rate_limit_requests']) {
        return false;
    }
    $data[] = $now;
    @file_put_contents($rate_file, json_encode($data), LOCK_EX);
    return true;
}

function sanitize_field($value, $max_length = 500) {
    if (!is_string($value)) return '';
    return substr($value, 0, $max_length);
}

function save_event($site, $timestamp, $ip, $event) {
    $cfg = load_config();
    $date = date('Y-m-d', $timestamp);
    $dir = $cfg['data_dir'] . '/' . $site;
    @mkdir($dir, 0755, true);
    $file = $dir . '/' . $date . '.jsonl';

    $event['received_at'] = time();
    $event['ip_sender'] = $ip;
    $event['site'] = $site;

    $line = json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}

function save_heartbeat($site, $timestamp, $seq, $state) {
    $cfg = load_config();
    $dir = $cfg['data_dir'] . '/' . $site;
    @mkdir($dir, 0755, true);
    $file = $dir . '/heartbeat.json';

    $data = [
        'ts' => time(),
        'seq' => $seq,
        'sent_at' => $timestamp,
        'state' => $state,
    ];
    @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function cleanup_old_logs() {
    $cfg = load_config();
    $cutoff = time() - ($cfg['retention_days'] * 86400);
    $dir = $cfg['data_dir'];

    if (!is_dir($dir)) return;

    $sites = array_filter(scandir($dir) ?? [], fn($d) => !str_starts_with($d, '.') && is_dir($dir . '/' . $d));

    foreach ($sites as $site) {
        $site_dir = $dir . '/' . $site;
        $files = array_filter(scandir($site_dir) ?? [], fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}\.jsonl$/', $f));

        foreach ($files as $file) {
            $file_path = $site_dir . '/' . $file;
            if (filemtime($file_path) < $cutoff) {
                @unlink($file_path);
            }
        }
    }
}

function get_all_sites() {
    $cfg = load_config();
    return array_keys($cfg['sites']);
}

function get_site_logs($site, $limit = 200) {
    $cfg = load_config();
    $dir = $cfg['data_dir'] . '/' . $site;
    if (!is_dir($dir)) return [];

    $files = array_filter(scandir($dir) ?? [], fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}\.jsonl$/', $f));
    rsort($files);

    $logs = [];
    foreach (array_slice($files, 0, 10) as $file) {
        $lines = file($dir . '/' . $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach (array_reverse($lines ?? []) as $line) {
            if (count($logs) >= $limit) break 2;
            $event = json_decode($line, true);
            if ($event) $logs[] = $event;
        }
    }
    return $logs;
}

function get_heartbeat($site) {
    $cfg = load_config();
    $file = $cfg['data_dir'] . '/' . $site . '/heartbeat.json';
    if (!file_exists($file)) return null;
    return json_decode(file_get_contents($file), true);
}

function delete_log_file($site, $date) {
    $cfg = load_config();
    $file = $cfg['data_dir'] . '/' . $site . '/' . $date . '.jsonl';
    if (file_exists($file)) {
        @unlink($file);
        return true;
    }
    return false;
}

function delete_event($site, $date, $index) {
    $cfg = load_config();
    $file = $cfg['data_dir'] . '/' . $site . '/' . $date . '.jsonl';
    if (!file_exists($file)) return false;

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    array_splice($lines, $index, 1);
    @file_put_contents($file, implode("\n", $lines) . "\n", LOCK_EX);
    return true;
}

function truncate_all_logs($site) {
    $cfg = load_config();
    $dir = $cfg['data_dir'] . '/' . $site;
    if (!is_dir($dir)) return false;

    $files = array_filter(scandir($dir) ?? [], fn($f) => preg_match('/^\d{4}-\d{2}-\d{2}\.jsonl$/', $f));
    foreach ($files as $file) {
        @unlink($dir . '/' . $file);
    }
    @unlink($dir . '/heartbeat.json');
    return true;
}

function format_timestamp($ts) {
    return date('Y-m-d H:i:s', $ts ?? time());
}

function escape($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
