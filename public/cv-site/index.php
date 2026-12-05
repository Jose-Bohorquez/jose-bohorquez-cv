<?php
/* Landing de hojas de vida — perfiles dinámicos desde cv/perfiles.json.
   La salida se ve estática: si solo hay 1 perfil habilitado se muestra directo,
   sin el paso "elige el perfil". */
// La landing cambia según el panel: no debe cachearse.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$cfgFile = __DIR__ . '/cv/perfiles.json';
$cfg = json_decode(@file_get_contents($cfgFile), true);
if (!is_array($cfg)) { $cfg = []; }
$perfiles = isset($cfg['perfiles']) && is_array($cfg['perfiles']) ? $cfg['perfiles'] : [];

$habil = array_values(array_filter($perfiles, function ($p) { return !empty($p['enabled']); }));
usort($habil, function ($a, $b) {
    return (int)($a['orden'] ?? 99) <=> (int)($b['orden'] ?? 99);
});
$keys = array_column($habil, 'key');

$default = $cfg['default'] ?? ($keys[0] ?? null);
if (!in_array($default, $keys, true)) { $default = $keys[0] ?? null; }

// Perfil fijado por la URL (/fullstack, /qa) o ?perfil=
$rutaPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '';
$ruta  = strtolower(trim($rutaPath, '/'));
$param = strtolower($_GET['perfil'] ?? '');
$fijado = in_array($ruta, $keys, true) ? $ruta : (in_array($param, $keys, true) ? $param : null);
// Con un solo perfil habilitado el sitio se comporta como enlace directo a ese perfil.
if (!$fijado && count($habil) === 1) { $fijado = $habil[0]['key']; }

$map = [];
foreach ($habil as $p) { $map[$p['key']] = $p['sub'] ?? $p['titulo']; }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$tituloFijado = $fijado ? ($map[$fijado] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0a0e1a">
<title><?= $fijado ? 'CV ' . h($tituloFijado) . ' - Jose Julio Bohorquez Delgado' : 'CV Jose Julio Bohorquez Delgado' ?></title>
<meta name="description" content="Hoja de vida de Jose Julio Bohorquez Delgado: Desarrollador Full Stack y QA Engineer en Bogotá.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #0b1220;
    --muted: #5b6676;
    --accent: #0a84ff;          /* iOS blue */
    --accent-2: #5e5ce6;        /* iOS indigo */
    --glass: rgba(255,255,255,.55);
    --glass-strong: rgba(255,255,255,.72);
    --glass-line: rgba(255,255,255,.65);
    --hair: rgba(15,23,42,.08);
    --shadow: 0 30px 60px -20px rgba(20,32,61,.45);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
  html { -webkit-text-size-adjust: 100%; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, 'Inter', 'Segoe UI', Roboto, sans-serif;
    color: var(--ink);
    min-height: 100vh;
    min-height: 100dvh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 28px 18px;
    line-height: 1.5;
    position: relative;
    overflow-x: hidden;
    background: radial-gradient(1200px 700px at 10% -10%, #dfe8ff 0%, transparent 55%),
                radial-gradient(1000px 650px at 110% 10%, #e7dcff 0%, transparent 50%),
                linear-gradient(160deg, #eef3fb 0%, #e7edf7 45%, #eef0f8 100%);
  }
  /* Blobs de color detrás del vidrio */
  .blob { position: fixed; border-radius: 50%; filter: blur(70px); opacity: .55; z-index: 0; pointer-events: none; }
  .blob.b1 { width: 380px; height: 380px; top: -90px; left: -80px; background: #7ab8ff; }
  .blob.b2 { width: 420px; height: 420px; bottom: -120px; right: -90px; background: #b99bff; }
  .blob.b3 { width: 300px; height: 300px; top: 40%; left: 55%; background: #8ef0d2; opacity: .4; }

  .sheet {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 560px;
    background: var(--glass);
    backdrop-filter: blur(30px) saturate(180%);
    -webkit-backdrop-filter: blur(30px) saturate(180%);
    border: 1px solid var(--glass-line);
    border-radius: 30px;
    box-shadow: var(--shadow);
    padding: 30px 26px 24px;
  }

  header { display: flex; align-items: center; gap: 16px; padding-bottom: 20px; margin-bottom: 6px; border-bottom: 1px solid var(--hair); }
  header img {
    width: 76px; height: 76px; border-radius: 22px; object-fit: cover;
    box-shadow: 0 10px 24px -8px rgba(10,34,80,.5); border: 2px solid rgba(255,255,255,.7); flex-shrink: 0;
  }
  h1 { font-size: 21px; font-weight: 700; letter-spacing: -.3px; line-height: 1.15; }
  .sub { color: var(--muted); font-size: 13.5px; margin-top: 3px; font-weight: 500; }

  h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); margin: 22px 0 12px; font-weight: 600; }
  .step {
    display: inline-flex; align-items: center; justify-content: center;
    width: 18px; height: 18px; border-radius: 50%; margin-right: 8px; font-size: 11px;
    color: #fff; background: linear-gradient(135deg, var(--accent), var(--accent-2)); vertical-align: middle;
  }

  .perfiles { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .perfil {
    text-align: left; font: inherit; color: inherit;
    background: var(--glass-strong);
    border: 1px solid rgba(255,255,255,.7);
    border-radius: 20px; padding: 16px; cursor: pointer;
    box-shadow: 0 6px 18px -12px rgba(20,32,61,.4);
    transition: transform .18s cubic-bezier(.3,.8,.3,1), box-shadow .18s, border-color .18s, background .18s;
  }
  .perfil:hover { transform: translateY(-2px); box-shadow: 0 16px 30px -16px rgba(20,32,61,.55); }
  .perfil[aria-pressed="true"] {
    border-color: transparent;
    background: linear-gradient(135deg, rgba(10,132,255,.14), rgba(94,92,230,.14));
    box-shadow: 0 0 0 2px rgba(10,132,255,.55), 0 14px 28px -16px rgba(10,80,200,.6);
  }
  .perfil strong { display: block; font-size: 15.5px; font-weight: 650; letter-spacing: -.2px; margin-bottom: 4px; }
  .perfil span { font-size: 12.5px; color: var(--muted); }

  .acciones { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .grupo {
    background: rgba(255,255,255,.4);
    border: 1px solid rgba(255,255,255,.6);
    border-radius: 20px; padding: 16px;
  }
  .grupo h3 { font-size: 13px; font-weight: 650; letter-spacing: -.2px; margin-bottom: 3px; }
  .grupo p { font-size: 12px; color: var(--muted); margin-bottom: 14px; min-height: 34px; }
  .btns { display: flex; flex-direction: column; gap: 9px; }
  .btn {
    display: block; text-align: center; text-decoration: none; font-weight: 600; font-size: 14px;
    border-radius: 14px; padding: 11px 12px; border: 1px solid transparent; transition: transform .15s, filter .15s, background .15s;
  }
  .btn:active { transform: scale(.97); }
  .btn.ver { color: #fff; background: linear-gradient(135deg, var(--accent), var(--accent-2)); box-shadow: 0 10px 22px -10px rgba(10,110,235,.7); }
  .btn.ver:hover { filter: brightness(1.05); }
  .btn.bajar { color: var(--accent); background: rgba(255,255,255,.65); border-color: rgba(10,132,255,.25); }
  .btn.bajar:hover { background: rgba(255,255,255,.9); }
  .btn:focus-visible, .perfil:focus-visible, .copiar:focus-visible { outline: 3px solid rgba(10,132,255,.5); outline-offset: 2px; }

  .hint { font-size: 11.5px; color: var(--muted); margin-top: 12px; text-align: center; }
  .pie {
    display: flex; justify-content: space-between; align-items: center; gap: 12px;
    margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--hair); font-size: 12px; color: var(--muted);
  }
  .copiar {
    font: inherit; font-size: 12.5px; font-weight: 600; color: var(--accent);
    background: rgba(255,255,255,.6); border: 1px solid rgba(10,132,255,.25);
    border-radius: 999px; padding: 8px 15px; cursor: pointer; transition: background .15s, transform .15s;
  }
  .copiar:hover { background: rgba(255,255,255,.9); }
  .copiar:active { transform: scale(.96); }
  .vacio { color: var(--muted); font-size: 14px; margin: 26px 0 10px; text-align: center; }

  .cv-foot { text-align: center; margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--hair); font-size: 11.5px; color: var(--muted); }
  .cv-foot .corazon { color: #e4312b; font-style: normal; }
  .cv-foot-links { display: flex; justify-content: center; flex-wrap: wrap; gap: 9px; margin-top: 11px; }
  .cv-foot-links a {
    display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px;
    border-radius: 50%; color: var(--muted); background: rgba(255,255,255,.55);
    border: 1px solid rgba(255,255,255,.65); text-decoration: none;
    transition: color .15s, background .15s, border-color .15s, transform .15s;
  }
  .cv-foot-links a:hover { color: #fff; background: linear-gradient(135deg, var(--accent), var(--accent-2)); border-color: transparent; transform: translateY(-2px); }
  .cv-foot-links svg { width: 17px; height: 17px; display: block; }

  [hidden] { display: none !important; }

  @media (max-width: 560px) {
    .sheet { padding: 24px 18px 20px; border-radius: 26px; }
    .perfiles, .acciones { grid-template-columns: 1fr; }
    .grupo p { min-height: 0; }
    .pie { flex-direction: column; align-items: flex-start; }
  }

  /* Modo oscuro — vidrio oscuro estilo iOS */
  @media (prefers-color-scheme: dark) {
    :root {
      --ink: #f2f5fb; --muted: #9aa5b8;
      --glass: rgba(28,32,44,.55); --glass-strong: rgba(40,44,58,.6); --glass-line: rgba(255,255,255,.12);
      --hair: rgba(255,255,255,.1); --shadow: 0 30px 60px -20px rgba(0,0,0,.6);
    }
    body {
      background: radial-gradient(1200px 700px at 10% -10%, #1b2748 0%, transparent 55%),
                  radial-gradient(1000px 650px at 110% 10%, #2a1f4d 0%, transparent 50%),
                  linear-gradient(160deg, #0a0e1a 0%, #0d1324 50%, #0a0e1a 100%);
    }
    .blob { opacity: .35; }
    header img { border-color: rgba(255,255,255,.25); }
    .grupo { background: rgba(255,255,255,.05); border-color: rgba(255,255,255,.1); }
    .perfil { border-color: rgba(255,255,255,.1); }
    .btn.bajar { background: rgba(255,255,255,.08); color: #6fb4ff; border-color: rgba(111,180,255,.3); }
    .copiar { background: rgba(255,255,255,.08); color: #6fb4ff; }
    .cv-foot-links a { background: rgba(255,255,255,.07); border-color: rgba(255,255,255,.12); }
  }
  @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>
</head>
<body>
<div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
<main class="sheet">
  <header>
    <img src="/perfil.jpeg" alt="Foto de Jose Julio Bohorquez Delgado">
    <div>
      <h1>Jose Julio Bohorquez Delgado</h1>
      <p class="sub" id="subtitulo"><?= $fijado ? 'Hoja de vida — ' . h($tituloFijado) : 'Hoja de vida — elige el perfil y el formato' ?></p>
    </div>
  </header>

<?php if (empty($habil)): ?>
  <p class="vacio">La hoja de vida no está disponible por el momento.</p>
<?php else: ?>

  <section id="paso-perfil"<?= ($fijado || count($habil) === 1) ? ' hidden' : '' ?>>
    <h2><span class="step">1</span>¿Qué perfil quieres ver?</h2>
    <div class="perfiles">
<?php foreach ($habil as $p): ?>
      <button type="button" class="perfil" data-perfil="<?= h($p['key']) ?>" aria-pressed="false">
        <strong><?= h($p['titulo']) ?></strong>
        <span><?= h($p['desc']) ?></span>
      </button>
<?php endforeach; ?>
    </div>
  </section>

  <section id="paso-formato" hidden>
    <h2><span class="step" id="num-formato">2</span>¿Verlo o descargarlo?</h2>
    <div class="acciones">
      <div class="grupo">
        <h3>Formato A4</h3>
        <p>Paginado en hojas A4, listo para imprimir.</p>
        <div class="btns">
          <a class="btn ver" id="ver-a4" href="#">Ver A4</a>
          <a class="btn bajar" id="bajar-a4" href="#">Descargar PDF A4</a>
        </div>
      </div>
      <div class="grupo">
        <h3>Formato continuo</h3>
        <p>Una sola hoja larga, cómoda para WhatsApp o LinkedIn.</p>
        <div class="btns">
          <a class="btn ver" id="ver-full" href="#">Ver continuo</a>
          <a class="btn bajar" id="bajar-full" href="#">Descargar PDF continuo</a>
        </div>
      </div>
    </div>
    <p class="hint">En “Descargar PDF A4” se abre el diálogo de impresión: elige <b>Guardar como PDF</b>.</p>
  </section>

  <div class="pie">
    <span>Bogotá, Colombia · josejbohorquezd@gmail.com</span>
    <button type="button" class="copiar" id="copiar" hidden>Copiar enlace</button>
  </div>
<?php endif; ?>

  <footer class="cv-foot">
    <div>&copy; <?= date('Y') ?> &middot; Hecho con <span class="corazon" aria-label="amor" title="amor">&hearts;</span> por Jose Bohórquez</div>
    <div class="cv-foot-links">
      <a href="https://jose-bohorquez.github.io/" target="_blank" rel="noopener noreferrer" title="Portafolio" aria-label="Portafolio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></a>
      <a href="https://github.com/jose-bohorquez" target="_blank" rel="noopener noreferrer" title="GitHub" aria-label="GitHub"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5A11.5 11.5 0 0 0 .5 12a11.5 11.5 0 0 0 7.86 10.92c.58.1.79-.25.79-.56v-2c-3.2.7-3.88-1.37-3.88-1.37-.53-1.34-1.29-1.7-1.29-1.7-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.2 1.77 1.2 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.56-.3-5.25-1.28-5.25-5.7 0-1.26.45-2.28 1.2-3.09-.12-.3-.52-1.48.11-3.08 0 0 .97-.31 3.18 1.18a11 11 0 0 1 5.8 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.6.23 2.78.11 3.08.75.81 1.2 1.83 1.2 3.09 0 4.43-2.69 5.4-5.26 5.69.41.36.78 1.07.78 2.16v3.2c0 .31.21.67.8.56A11.5 11.5 0 0 0 23.5 12 11.5 11.5 0 0 0 12 .5z"/></svg></a>
      <a href="https://www.linkedin.com/in/jose-bohorquez-full-stack-software-developer/" target="_blank" rel="noopener noreferrer" title="LinkedIn" aria-label="LinkedIn"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.42v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.07 2.07 0 1 1 0-4.14 2.07 2.07 0 0 1 0 4.14zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.22.79 24 1.77 24h20.45c.98 0 1.78-.78 1.78-1.73V1.73C24 .77 23.2 0 22.22 0z"/></svg></a>
      <a href="mailto:josejbohorquezd@gmail.com" title="Correo" aria-label="Correo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg></a>
      <a href="https://wa.me/573178773186" target="_blank" rel="noopener noreferrer" title="WhatsApp" aria-label="WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M.06 24l1.68-6.13A11.86 11.86 0 0 1 .16 11.9C.16 5.33 5.5 0 12.06 0a11.8 11.8 0 0 1 8.4 3.49 11.8 11.8 0 0 1 3.48 8.41c0 6.56-5.34 11.9-11.9 11.9a11.9 11.9 0 0 1-5.68-1.45L.06 24zM6.6 20.2c1.68 1 3.28 1.6 5.4 1.6 5.45 0 9.9-4.43 9.9-9.89a9.82 9.82 0 0 0-2.9-7 9.78 9.78 0 0 0-6.98-2.9C6.56 2.01 2.1 6.44 2.1 11.9c0 2.23.62 3.9 1.66 5.65l-1 3.63 3.84-.98zM17.9 14.7c-.07-.12-.27-.2-.57-.35-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.76-1.64-2.05-.17-.3-.02-.46.13-.6.13-.14.3-.35.44-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5l-.57-.01c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.63.71.22 1.36.2 1.87.12.57-.08 1.76-.72 2-1.42.25-.7.25-1.28.17-1.42z"/></svg></a>
      <a href="/cv/panel/" title="Panel (admin)" aria-label="Panel admin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></a>
    </div>
  </footer>
</main>

<?php if (!empty($habil)): ?>
<script>
(function () {
  'use strict';
  var PERFILES = <?= json_encode($map, JSON_UNESCAPED_UNICODE) ?>;
  var FIJADO = <?= json_encode($fijado) ?>;
  var DEFECTO = <?= json_encode($default) ?>;

  var pasoFormato = document.getElementById('paso-formato');
  var botones = document.querySelectorAll('.perfil');
  var copiar = document.getElementById('copiar');
  var actual = null;

  function elegir(perfil) {
    if (!PERFILES[perfil]) { return; }
    actual = perfil;
    botones.forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-perfil') === perfil ? 'true' : 'false');
    });
    var base = '/' + perfil;
    document.getElementById('ver-a4').href = base + '/a4';
    document.getElementById('bajar-a4').href = base + '/a4?export=1';
    document.getElementById('ver-full').href = base + '/full';
    document.getElementById('bajar-full').href = base + '/full?export=1';
    pasoFormato.hidden = false;
    copiar.hidden = false;
  }

  botones.forEach(function (b) {
    b.addEventListener('click', function () { elegir(b.getAttribute('data-perfil')); });
  });

  if (FIJADO) {
    // Perfil único o enlace a un perfil concreto: formato directo, sin paso de selección.
    document.getElementById('num-formato').hidden = true;
    elegir(FIJADO);
  } else if (DEFECTO) {
    // Varios perfiles: se preselecciona el marcado como primero.
    elegir(DEFECTO);
  }

  copiar.addEventListener('click', function () {
    if (!actual) return;
    var url = window.location.origin + '/' + actual;
    var listo = function () {
      copiar.textContent = 'Enlace copiado';
      setTimeout(function () { copiar.textContent = 'Copiar enlace'; }, 2500);
    };
    if (navigator.clipboard) { navigator.clipboard.writeText(url).then(listo, function () { prompt('Copia este enlace:', url); }); }
    else { prompt('Copia este enlace:', url); }
  });
})();
</script>
<?php endif; ?>
</body>
</html>
