<?php
// Viewer protegido de logs

require_once __DIR__ . '/lib/functions.php';

$cfg = load_config();

// HTTP Basic Auth
$user = $_SERVER['PHP_AUTH_USER'] ?? null;
$pass = $_SERVER['PHP_AUTH_PW'] ?? null;

if (!$user || !password_verify($pass, $cfg['viewer']['hash'])) {
    header('WWW-Authenticate: Basic realm="Monitor"');
    http_response_code(401);
    echo 'Acceso denegado';
    exit;
}

// Selector sitio
$sites = get_all_sites();
$site = $_GET['site'] ?? ($sites[0] ?? null);

if (!$site || !in_array($site, $sites, true)) {
    $site = $sites[0] ?? null;
}

// Acciones
$action = $_GET['action'] ?? null;
$date = $_GET['date'] ?? null;
$index = $_GET['index'] ?? null;

if ($action === 'delete_file' && $date && $site) {
    delete_log_file($site, $date);
    header('Location: ?site=' . urlencode($site));
    exit;
}

if ($action === 'delete_event' && $date && is_numeric($index) && $site) {
    delete_event($site, $date, (int)$index);
    header('Location: ?site=' . urlencode($site));
    exit;
}

if ($action === 'truncate' && $site) {
    truncate_all_logs($site);
    header('Location: ?site=' . urlencode($site));
    exit;
}

// Cargar datos
$heartbeat = get_heartbeat($site);
$logs = get_site_logs($site, 200);

// Filtros
$filter_type = $_GET['type'] ?? null;
$filter_user = $_GET['user'] ?? null;
$filter_ip = $_GET['ip'] ?? null;
$filter_date = $_GET['date'] ?? null;

$filtered = $logs;
if ($filter_type) $filtered = array_filter($filtered, fn($e) => $e['type'] === $filter_type);
if ($filter_user) $filtered = array_filter($filtered, fn($e) => stripos($e['user'], $filter_user) !== false);
if ($filter_ip) $filtered = array_filter($filtered, fn($e) => $e['ip'] === $filter_ip);
if ($filter_date) {
    $date_start = strtotime($filter_date);
    $date_end = $date_start + 86400;
    $filtered = array_filter($filtered, fn($e) => $e['ts'] >= $date_start && $e['ts'] < $date_end);
}

// Stats
$stats = [];
foreach ($logs as $e) {
    $t = $e['type'] ?? 'unknown';
    $stats[$t] = ($stats[$t] ?? 0) + 1;
}

$last_hb = $heartbeat ? time() - $heartbeat['ts'] : null;
$hb_status = $last_hb !== null && $last_hb < 7200 ? '✓ OK' : '✗ CAÍDO';
$hb_color = $last_hb !== null && $last_hb < 7200 ? '#0a8e0a' : '#c0392b';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor — <?= escape($site) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0a0e1a; color: #f2f5fb; padding: 20px; line-height: 1.6; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { font-size: 24px; margin-bottom: 20px; color: #0a84ff; }
        .header { background: rgba(28,32,44,.55); backdrop-filter: blur(30px); border: 1px solid rgba(255,255,255,.12); border-radius: 12px; padding: 20px; margin-bottom: 20px; }
        .sitios { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .sitios a, .sitios button { padding: 8px 14px; border-radius: 6px; border: 1px solid rgba(255,255,255,.2); background: rgba(255,255,255,.08); color: #f2f5fb; cursor: pointer; text-decoration: none; font-size: 13px; transition: all .15s; }
        .sitios a:hover, .sitios button:hover { background: rgba(255,255,255,.12); }
        .sitios a.active { background: #0a84ff; border-color: #0a84ff; color: #fff; }
        .status { margin-top: 15px; padding: 12px; border-radius: 8px; background: rgba(255,255,255,.05); font-size: 13px; }
        .status-ok { color: #4ade80; }
        .status-err { color: #f87171; }
        .hb { font-weight: 600; }
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .card { background: rgba(28,32,44,.55); backdrop-filter: blur(30px); border: 1px solid rgba(255,255,255,.12); border-radius: 12px; padding: 15px; }
        .card h3 { font-size: 13px; text-transform: uppercase; color: #9aa5b8; margin-bottom: 10px; letter-spacing: .05em; }
        .stats-list { display: flex; gap: 15px; flex-wrap: wrap; }
        .stat-item { flex: 1; min-width: 100px; }
        .stat-label { font-size: 12px; color: #9aa5b8; margin-bottom: 3px; }
        .stat-value { font-size: 18px; font-weight: 700; color: #0a84ff; }
        .filtros { background: rgba(28,32,44,.55); border: 1px solid rgba(255,255,255,.12); border-radius: 12px; padding: 15px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
        .filtro-grupo { display: flex; flex-direction: column; gap: 4px; }
        .filtro-grupo label { font-size: 12px; color: #9aa5b8; }
        .filtro-grupo input { padding: 8px; border: 1px solid rgba(255,255,255,.2); border-radius: 6px; background: rgba(255,255,255,.08); color: #f2f5fb; font-family: inherit; }
        .filtro-grupo input:focus { outline: none; border-color: #0a84ff; background: rgba(255,255,255,.12); }
        .btn { padding: 8px 14px; border-radius: 6px; border: none; background: #0a84ff; color: #fff; cursor: pointer; font-size: 13px; font-weight: 600; transition: all .15s; }
        .btn:hover { background: #6fb4ff; }
        .btn.danger { background: #f87171; }
        .btn.danger:hover { background: #ef5350; }
        table { width: 100%; border-collapse: collapse; background: rgba(28,32,44,.55); border: 1px solid rgba(255,255,255,.12); border-radius: 8px; overflow: hidden; }
        thead { background: rgba(255,255,255,.05); }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid rgba(255,255,255,.08); font-size: 13px; }
        th { font-weight: 600; text-transform: uppercase; color: #9aa5b8; letter-spacing: .04em; }
        tr:last-child td { border-bottom: none; }
        .critical { background: rgba(248,113,113,.15); }
        .critical strong { color: #f87171; }
        .ts { color: #9aa5b8; font-size: 12px; }
        .acciones { display: flex; gap: 6px; }
        .acciones a { padding: 4px 8px; font-size: 11px; text-decoration: none; }
        .vacio { padding: 30px; text-align: center; color: #9aa5b8; }
        @media (max-width: 768px) { .grid2 { grid-template-columns: 1fr; } .filtros { flex-direction: column; align-items: stretch; } .filtro-grupo input { width: 100%; } }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 Monitor de Seguridad</h1>

    <div class="header">
        <div>
            <strong>Sitio:</strong>
            <div class="sitios">
                <?php foreach ($sites as $s): ?>
                    <a href="?site=<?= urlencode($s) ?>" class="<?= $s === $site ? 'active' : '' ?>"><?= escape($s) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="status">
            <span class="hb">Último latido:</span>
            <?php if ($heartbeat): ?>
                <span class="<?= $last_hb < 7200 ? 'status-ok' : 'status-err' ?>">
                    <?= $hb_status ?> hace <?= floor($last_hb / 60) ?> min (seq: <?= $heartbeat['seq'] ?>)
                </span>
            <?php else: ?>
                <span class="status-err">✗ Sin latido registrado</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid2">
        <div class="card">
            <h3>Eventos por tipo</h3>
            <div class="stats-list">
                <?php foreach ($stats as $type => $count): ?>
                    <div class="stat-item">
                        <div class="stat-label"><?= escape($type) ?></div>
                        <div class="stat-value"><?= $count ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h3>Acciones</h3>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <form method="get" style="display: contents;">
                    <input type="hidden" name="site" value="<?= escape($site) ?>">
                    <input type="hidden" name="action" value="truncate">
                    <button type="submit" class="btn danger" onclick="return confirm('¿Eliminar TODOS los logs de este sitio?')">Eliminar todo</button>
                </form>
            </div>
        </div>
    </div>

    <div class="filtros">
        <div class="filtro-grupo" style="flex: 1; min-width: 150px;">
            <label>Tipo de evento</label>
            <input type="text" name="type" placeholder="login, logout, etc" value="<?= escape($filter_type ?? '') ?>"
                   onchange="window.location = '?site=' + '<?= urlencode($site) ?>' + (this.value ? '&type=' + this.value : '')">
        </div>
        <div class="filtro-grupo" style="flex: 1; min-width: 150px;">
            <label>Usuario</label>
            <input type="text" name="user" placeholder="nombre de usuario" value="<?= escape($filter_user ?? '') ?>"
                   onchange="window.location = '?site=' + '<?= urlencode($site) ?>' + (this.value ? '&user=' + this.value : '')">
        </div>
        <div class="filtro-grupo" style="flex: 1; min-width: 150px;">
            <label>IP</label>
            <input type="text" name="ip" placeholder="1.2.3.4" value="<?= escape($filter_ip ?? '') ?>"
                   onchange="window.location = '?site=' + '<?= urlencode($site) ?>' + (this.value ? '&ip=' + this.value : '')">
        </div>
        <div class="filtro-grupo" style="flex: 1; min-width: 150px;">
            <label>Fecha</label>
            <input type="date" name="date" value="<?= escape($filter_date ?? '') ?>"
                   onchange="window.location = '?site=' + '<?= urlencode($site) ?>' + (this.value ? '&date=' + this.value : '')">
        </div>
        <a href="?site=<?= urlencode($site) ?>" class="btn">Limpiar</a>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 150px;">Hora</th>
                <th style="width: 100px;">Tipo</th>
                <th style="width: 150px;">Usuario</th>
                <th style="width: 120px;">IP</th>
                <th>Mensaje</th>
                <th style="width: 80px;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$filtered): ?>
                <tr><td colspan="6" class="vacio">Sin eventos</td></tr>
            <?php else: ?>
                <?php $idx = 0; foreach ($filtered as $e): ?>
                    <tr class="<?= $e['critical'] ? 'critical' : '' ?>">
                        <td><span class="ts"><?= escape(format_timestamp($e['ts'])) ?></span></td>
                        <td><strong><?= escape($e['type']) ?></strong></td>
                        <td><?= escape($e['user']) ?></td>
                        <td><?= escape($e['ip']) ?></td>
                        <td><?= escape($e['msg']) ?></td>
                        <td class="acciones">
                            <a href="?site=<?= urlencode($site) ?>&action=delete_event&date=<?= date('Y-m-d', $e['ts']) ?>&index=<?= $idx ?>"
                               class="btn" onclick="return confirm('¿Eliminar evento?')" style="background: #666;">✕</a>
                        </td>
                    </tr>
                    <?php $idx++; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($heartbeat && isset($heartbeat['state'])): ?>
        <div style="margin-top: 30px;">
            <div class="card">
                <h3>Estado del sitio</h3>
                <table style="margin-top: 10px;">
                    <thead>
                        <tr><th>Plugin/Componente</th><th>Valor</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($heartbeat['state'] as $key => $value): ?>
                            <tr>
                                <td><strong><?= escape($key) ?></strong></td>
                                <td><code style="background: rgba(255,255,255,.08); padding: 4px 8px; border-radius: 4px; font-size: 12px; display: inline-block;"><?= escape(json_encode($value)) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
