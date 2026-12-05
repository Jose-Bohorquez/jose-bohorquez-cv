<?php
/* Mini-panel de perfiles de CV: habilitar/deshabilitar, ordenar, elegir cuál sale
   primero y agregar nuevos perfiles. Escribe cv/perfiles.json. Password simple. */
session_start();

$SECRET = @include __DIR__ . '/../../../cv_panel_secret.php';
$HASH   = is_array($SECRET) ? ($SECRET['hash'] ?? '') : '';
$JSON   = __DIR__ . '/../perfiles.json';

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function cargar($f) {
    $c = json_decode(@file_get_contents($f), true);
    if (!is_array($c)) { $c = []; }
    if (!isset($c['perfiles']) || !is_array($c['perfiles'])) { $c['perfiles'] = []; }
    return $c;
}
function guardar($f, $cfg) {
    $tmp = $f . '.tmp';
    $ok = file_put_contents($tmp, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    if ($ok === false) { return false; }
    return rename($tmp, $f);
}

if (empty($_SESSION['cv_csrf'])) { $_SESSION['cv_csrf'] = bin2hex(random_bytes(16)); }
$CSRF = $_SESSION['cv_csrf'];
function check_csrf() {
    if (!hash_equals($_SESSION['cv_csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('CSRF inválido.');
    }
}

$logueado = !empty($_SESSION['cv_admin']);
$aviso = ''; $error = '';

// --- Acciones ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'login') {
        check_csrf();
        $pass = $_POST['pass'] ?? '';
        if ($HASH && password_verify($pass, $HASH)) {
            $_SESSION['cv_admin'] = true;
            session_regenerate_id(true);
            $_SESSION['cv_csrf'] = $CSRF;
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?')); exit;
        }
        $error = 'Contraseña incorrecta.';
    } elseif ($accion === 'logout') {
        check_csrf();
        $_SESSION = []; session_destroy();
        header('Location: /'); exit;
    } elseif ($logueado && $accion === 'guardar') {
        check_csrf();
        $cfg = cargar($JSON);
        $enabled = $_POST['enabled'] ?? [];        // [key => 'on']
        $orden   = $_POST['orden'] ?? [];          // [key => n]
        foreach ($cfg['perfiles'] as &$p) {
            $k = $p['key'];
            $p['enabled'] = isset($enabled[$k]);
            if (isset($orden[$k])) { $p['orden'] = max(1, (int)$orden[$k]); }
        }
        unset($p);
        $def = $_POST['default'] ?? ($cfg['default'] ?? '');
        $kps = array_column($cfg['perfiles'], 'key');
        if (in_array($def, $kps, true)) { $cfg['default'] = $def; }
        $aviso = guardar($JSON, $cfg) ? 'Cambios guardados.' : 'No se pudo escribir perfiles.json.';
    } elseif ($logueado && $accion === 'agregar') {
        check_csrf();
        $cfg = cargar($JSON);
        $key = strtolower(trim($_POST['key'] ?? ''));
        $key = preg_replace('/[^a-z0-9_-]/', '', $key);
        $titulo = trim($_POST['titulo'] ?? '');
        if ($key === '' || $titulo === '') {
            $error = 'Clave y título son obligatorios.';
        } elseif (in_array($key, array_column($cfg['perfiles'], 'key'), true)) {
            $error = 'Ya existe un perfil con esa clave.';
        } else {
            $maxOrd = 0;
            foreach ($cfg['perfiles'] as $p) { $maxOrd = max($maxOrd, (int)($p['orden'] ?? 0)); }
            $cfg['perfiles'][] = [
                'key'     => $key,
                'titulo'  => $titulo,
                'desc'    => trim($_POST['desc'] ?? ''),
                'sub'     => trim($_POST['sub'] ?? '') ?: $titulo,
                'enabled' => false,
                'orden'   => $maxOrd + 1,
            ];
            $aviso = guardar($JSON, $cfg)
                ? 'Perfil agregado (deshabilitado). Sube sus archivos a /cv/' . h($key) . '/a4.html y /full.html.'
                : 'No se pudo escribir perfiles.json.';
        }
    }
}

$cfg = cargar($JSON);
$perfiles = $cfg['perfiles'];
usort($perfiles, function ($a, $b) { return (int)($a['orden'] ?? 99) <=> (int)($b['orden'] ?? 99); });
$default = $cfg['default'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Panel CV</title>
<style>
  :root { --navy:#2c3e50; --accent:#3498db; --line:#dde3ea; --muted:#66707a; --bg:#eef2f6; --ok:#1e8e4e; --err:#c0392b; }
  * { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:'Segoe UI',Roboto,Arial,sans-serif; background:var(--bg); color:#2b2f33; padding:24px 16px; line-height:1.45; }
  .wrap { max-width:720px; margin:0 auto; background:#fff; border-top:6px solid var(--navy); border-radius:8px; box-shadow:0 10px 30px rgba(44,62,80,.1); padding:28px; }
  h1 { font-size:20px; color:var(--navy); margin-bottom:4px; }
  .lead { color:var(--muted); font-size:13px; margin-bottom:20px; }
  .msg { padding:10px 14px; border-radius:6px; font-size:14px; margin-bottom:16px; }
  .msg.ok { background:#e8f7ee; color:var(--ok); border:1px solid #bce8cd; }
  .msg.err { background:#fdecea; color:var(--err); border:1px solid #f5c6c0; }
  table { width:100%; border-collapse:collapse; margin:8px 0 18px; }
  th, td { text-align:left; padding:10px 8px; border-bottom:1px solid var(--line); font-size:14px; vertical-align:middle; }
  th { font-size:12px; text-transform:uppercase; color:var(--muted); letter-spacing:.04em; }
  td .k { color:var(--muted); font-size:12px; }
  input[type=number] { width:64px; padding:6px; border:1px solid var(--line); border-radius:6px; }
  input[type=text], input[type=password] { width:100%; padding:10px; border:1px solid var(--line); border-radius:6px; font:inherit; }
  .btn { display:inline-block; font:inherit; font-size:14px; font-weight:600; border-radius:6px; padding:10px 16px; border:2px solid var(--navy); background:var(--navy); color:#fff; cursor:pointer; text-decoration:none; }
  .btn.sec { background:#fff; color:var(--navy); }
  .row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
  fieldset { border:1px solid var(--line); border-radius:8px; padding:16px; margin-top:20px; }
  legend { font-size:13px; color:var(--navy); font-weight:600; padding:0 6px; }
  .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px; }
  label.lbl { display:block; font-size:12px; color:var(--muted); margin-bottom:4px; }
  .topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
  code { background:#f1f5f9; padding:1px 5px; border-radius:4px; font-size:12px; }
  @media (max-width:560px){ .grid2{ grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="wrap">
<?php if ($aviso): ?><div class="msg ok"><?= h($aviso) ?></div><?php endif; ?>
<?php if ($error): ?><div class="msg err"><?= h($error) ?></div><?php endif; ?>

<?php if (!$logueado): ?>
  <h1>Panel de hojas de vida</h1>
  <p class="lead">Ingresa para gestionar los perfiles.</p>
  <form method="post" autocomplete="off">
    <input type="hidden" name="accion" value="login">
    <input type="hidden" name="csrf" value="<?= h($CSRF) ?>">
    <label class="lbl">Contraseña</label>
    <div class="row">
      <input type="password" name="pass" autofocus required>
      <button class="btn" type="submit">Entrar</button>
    </div>
  </form>
<?php else: ?>
  <div class="topbar">
    <div>
      <h1>Perfiles de CV</h1>
      <p class="lead">Marca cuáles se muestran, su orden y cuál sale primero.</p>
    </div>
    <form method="post"><input type="hidden" name="accion" value="logout"><input type="hidden" name="csrf" value="<?= h($CSRF) ?>"><button class="btn sec" type="submit">Salir</button></form>
  </div>

  <form method="post">
    <input type="hidden" name="accion" value="guardar">
    <input type="hidden" name="csrf" value="<?= h($CSRF) ?>">
    <table>
      <thead><tr><th>Mostrar</th><th>Perfil</th><th>Orden</th><th>Primero</th></tr></thead>
      <tbody>
<?php foreach ($perfiles as $p): $k = $p['key']; ?>
        <tr>
          <td><input type="checkbox" name="enabled[<?= h($k) ?>]"<?= !empty($p['enabled']) ? ' checked' : '' ?>></td>
          <td><strong><?= h($p['titulo']) ?></strong><br><span class="k"><?= h($k) ?></span></td>
          <td><input type="number" name="orden[<?= h($k) ?>]" min="1" value="<?= (int)($p['orden'] ?? 1) ?>"></td>
          <td><input type="radio" name="default" value="<?= h($k) ?>"<?= $default === $k ? ' checked' : '' ?>></td>
        </tr>
<?php endforeach; ?>
<?php if (!$perfiles): ?>
        <tr><td colspan="4" class="k">No hay perfiles. Agrega uno abajo.</td></tr>
<?php endif; ?>
      </tbody>
    </table>
    <button class="btn" type="submit">Guardar cambios</button>
  </form>

  <fieldset>
    <legend>Agregar perfil</legend>
    <form method="post">
      <input type="hidden" name="accion" value="agregar">
      <input type="hidden" name="csrf" value="<?= h($CSRF) ?>">
      <div class="grid2">
        <div><label class="lbl">Clave (carpeta en /cv/, solo a-z 0-9 - _)</label><input type="text" name="key" placeholder="devops" required></div>
        <div><label class="lbl">Título</label><input type="text" name="titulo" placeholder="DevOps Engineer" required></div>
      </div>
      <div class="grid2">
        <div><label class="lbl">Descripción corta (tarjeta)</label><input type="text" name="desc" placeholder="CI/CD, contenedores, cloud."></div>
        <div><label class="lbl">Subtítulo (al abrir el perfil)</label><input type="text" name="sub" placeholder="DevOps Engineer"></div>
      </div>
      <button class="btn sec" type="submit">Agregar</button>
      <p class="lead" style="margin-top:10px">Se crea deshabilitado. Sube sus archivos a <code>/cv/&lt;clave&gt;/a4.html</code> y <code>/cv/&lt;clave&gt;/full.html</code>, luego habilítalo arriba.</p>
    </form>
  </fieldset>
<?php endif; ?>
</div>
</body>
</html>
