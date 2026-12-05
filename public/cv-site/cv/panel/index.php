<?php
/* Panel admin de perfiles CV: login email+contraseña, gestionar perfiles
   (habilitar/deshabilitar, ordenar, elegir default), agregar nuevos.
   Autenticación: bcrypt desde panel_users.json. Escribe cv/perfiles.json. */
session_start();

$USUARIOS_FILE = __DIR__ . '/../panel_users.json';
$USUARIOS = json_decode(@file_get_contents($USUARIOS_FILE), true);
$USUARIOS = is_array($USUARIOS) && isset($USUARIOS['usuarios']) ? $USUARIOS['usuarios'] : [];

$JSON = __DIR__ . '/../perfiles.json';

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
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = $_POST['pass'] ?? '';
        $user = null;
        foreach ($USUARIOS as $u) {
            if (strtolower($u['email'] ?? '') === $email && password_verify($pass, $u['hash'] ?? '')) {
                $user = $u;
                break;
            }
        }
        if ($user) {
            $_SESSION['cv_admin'] = $user['email'];
            session_regenerate_id(true);
            $_SESSION['cv_csrf'] = $CSRF;
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?')); exit;
        }
        $error = 'Email o contraseña incorrectos.';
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
        if (guardar($JSON, $cfg)) {
            $verify = json_decode(@file_get_contents($JSON), true);
            if (is_array($verify) && isset($verify['perfiles'])) {
                $aviso = 'Cambios guardados.';
            } else {
                $error = 'Error: archivo guardado pero no válido.';
            }
        } else {
            $error = 'No se pudo escribir perfiles.json.';
        }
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
  :root {
    --navy: #2c3e50;
    --accent: #0a84ff;
    --accent-2: #5e5ce6;
    --line: #dde3ea;
    --muted: #66707a;
    --bg: #eef2f6;
    --ok: #1e8e4e;
    --err: #c0392b;
    --glass: rgba(255,255,255,.55);
    --glass-line: rgba(255,255,255,.65);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
    background: var(--bg);
    color: #2b2f33;
    padding: 24px 16px;
    line-height: 1.45;
  }
  .wrap {
    max-width: 720px;
    margin: 0 auto;
    background: var(--glass);
    backdrop-filter: blur(30px) saturate(180%);
    -webkit-backdrop-filter: blur(30px) saturate(180%);
    border: 1px solid var(--glass-line);
    border-radius: 20px;
    box-shadow: 0 10px 30px -10px rgba(44,62,80,.2);
    padding: 28px;
  }
  h1 { font-size: 20px; color: var(--navy); margin-bottom: 4px; }
  h2 { font-size: 14px; color: var(--navy); font-weight: 600; margin: 20px 0 12px; }
  .lead { color: var(--muted); font-size: 13px; margin-bottom: 20px; }
  .msg { padding: 10px 14px; border-radius: 6px; font-size: 14px; margin-bottom: 16px; }
  .msg.ok { background: #e8f7ee; color: var(--ok); border: 1px solid #bce8cd; }
  .msg.err { background: #fdecea; color: var(--err); border: 1px solid #f5c6c0; }
  table { width: 100%; border-collapse: collapse; margin: 8px 0 18px; }
  th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--line); font-size: 14px; vertical-align: middle; }
  th { font-size: 12px; text-transform: uppercase; color: var(--muted); letter-spacing: .04em; }
  td .k { color: var(--muted); font-size: 12px; }
  input[type=email], input[type=number], input[type=text], input[type=password] {
    padding: 10px;
    border: 1px solid var(--line);
    border-radius: 6px;
    font: inherit;
    background: rgba(255,255,255,.8);
  }
  input[type=email], input[type=text], input[type=password] { width: 100%; }
  input[type=number] { width: 64px; }
  input[type=email]:focus, input[type=number]:focus, input[type=text]:focus, input[type=password]:focus {
    outline: none;
    border-color: var(--accent);
    background: rgba(255,255,255,.95);
    box-shadow: 0 0 0 3px rgba(10,132,255,.1);
  }
  .btn {
    display: inline-block;
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    border-radius: 12px;
    padding: 10px 16px;
    border: none;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #fff;
    cursor: pointer;
    text-decoration: none;
    transition: transform .15s, filter .15s;
  }
  .btn:hover { filter: brightness(1.05); }
  .btn:active { transform: scale(.98); }
  .btn.sec { background: rgba(255,255,255,.65); color: var(--navy); }
  .btn.sec:hover { background: rgba(255,255,255,.85); }
  .row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
  fieldset { border: 1px solid var(--line); border-radius: 8px; padding: 16px; margin-top: 20px; }
  legend { font-size: 13px; color: var(--navy); font-weight: 600; padding: 0 6px; }
  .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
  label.lbl { display: block; font-size: 12px; color: var(--muted); margin-bottom: 4px; }
  .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; gap: 12px; }
  .topbar div { flex: 1; }
  .topbar form { flex-shrink: 0; }
  .preview-config { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--line); }
  .preview-config p { font-size: 12px; color: var(--muted); margin-top: 12px; }
  code { background: rgba(255,255,255,.5); padding: 1px 5px; border-radius: 4px; font-size: 12px; }
  hr { border: none; border-top: 1px solid var(--line); margin: 18px 0; }

  @media (max-width: 560px) {
    .wrap { padding: 24px 18px; border-radius: 18px; }
    .grid2 { grid-template-columns: 1fr; }
    .topbar { flex-direction: column; align-items: flex-start; }
    .topbar form { align-self: flex-end; }
  }

  @media (prefers-color-scheme: dark) {
    :root {
      --navy: #f2f5fb;
      --muted: #9aa5b8;
      --line: #3a4452;
      --bg: #0a0e1a;
      --ok: #4ade80;
      --err: #f87171;
      --glass: rgba(28,32,44,.55);
      --glass-line: rgba(255,255,255,.12);
    }
    body { background: linear-gradient(160deg, #0a0e1a 0%, #0d1324 50%, #0a0e1a 100%); }
    input[type=email], input[type=number], input[type=text], input[type=password] {
      background: rgba(255,255,255,.08);
      color: #f2f5fb;
    }
    input[type=email]:focus, input[type=number]:focus, input[type=text]:focus, input[type=password]:focus {
      background: rgba(255,255,255,.12);
      box-shadow: 0 0 0 3px rgba(111,180,255,.2);
    }
    .btn.sec { background: rgba(255,255,255,.08); color: #6fb4ff; }
    .btn.sec:hover { background: rgba(255,255,255,.12); }
    code { background: rgba(255,255,255,.08); }
    .msg.ok { background: rgba(16,185,129,.15); color: #4ade80; border-color: rgba(16,185,129,.3); }
    .msg.err { background: rgba(248,113,113,.15); color: #f87171; border-color: rgba(248,113,113,.3); }
  }

  @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>
</head>
<body>
<div class="wrap">
<?php if ($aviso): ?><div class="msg ok"><?= h($aviso) ?></div><?php endif; ?>
<?php if ($error): ?><div class="msg err"><?= h($error) ?></div><?php endif; ?>

<?php if (!$logueado): ?>
  <h1>Panel de hojas de vida</h1>
  <p class="lead">Ingresa para gestionar los perfiles.</p>

  <div class="preview-config">
    <h2>Configuración actual</h2>
    <table>
      <thead><tr><th>Perfil</th><th>Estado</th><th>Orden</th><th>Por defecto</th></tr></thead>
      <tbody>
<?php foreach ($perfiles as $p): $k = $p['key']; ?>
        <tr>
          <td><strong><?= h($p['titulo']) ?></strong></td>
          <td><?= !empty($p['enabled']) ? '✓ Visible' : '✗ Oculto' ?></td>
          <td><?= (int)($p['orden'] ?? 1) ?></td>
          <td><?= $default === $k ? '★ Sí' : '—' ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
    <p>Haz login para editar esta configuración.</p>
  </div>

  <hr>

  <form method="post" autocomplete="off">
    <input type="hidden" name="accion" value="login">
    <input type="hidden" name="csrf" value="<?= h($CSRF) ?>">
    <label class="lbl">Email</label>
    <div class="row">
      <input type="email" name="email" autocomplete="email" autofocus required>
    </div>
    <label class="lbl">Contraseña</label>
    <div class="row">
      <input type="password" name="pass" autocomplete="current-password" required>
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
      <p class="lead" style="margin-top: 10px">Se crea deshabilitado. Sube sus archivos a <code>/cv/&lt;clave&gt;/a4.html</code> y <code>/cv/&lt;clave&gt;/full.html</code>, luego habilítalo arriba.</p>
    </form>
  </fieldset>
<?php endif; ?>
</div>
</body>
</html>
