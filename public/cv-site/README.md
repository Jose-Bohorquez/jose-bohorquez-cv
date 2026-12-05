# CV jose-bohorquez.online — hojas de vida con selector dinámico

Landing pública que muestra las hojas de vida de Jose Julio Bohórquez Delgado y un mini-panel
para decidir, sin tocar código, qué perfiles se muestran y en qué orden.

Desplegado en `https://jose-bohorquez.online/` (raíz de `public_html` en Hostinger, alias SSH `htg`).

## Qué hace

- **Landing (`index.php`)**: lee `cv/perfiles.json` y muestra un selector de perfil con estética
  glass/iOS (blur, transparencia, modo oscuro automático). Según cuántos perfiles estén habilitados:
  - 1 habilitado → va directo a esa hoja de vida (sin paso "elige perfil"), para que no se note que
    es dinámico.
  - 2 o más → selector con solo los habilitados, con el perfil "primero" preseleccionado.
  - 0 → mensaje "no disponible".
  - Footer dentro del card: "Hecho con ♥ por Jose Bohórquez" + enlaces (portafolio, GitHub,
    LinkedIn, correo, WhatsApp) + icono de engranaje al panel.
  - Manda `Cache-Control: no-store` para que los cambios del panel se reflejen al instante.
- **Hojas de vida**: `cv/<perfil>/a4.html` (paginado A4) y `cv/<perfil>/full.html` (continuo, una
  sola hoja). Perfiles actuales: `fullstack`, `qa`, `analista-qa`.
  - Cada hoja usa `assets/cv-tools.js` (+ `assets/cv-tools.css`): modo `a4` exporta con
    `window.print()`, modo `full` genera una sola hoja con html2canvas + jspdf.
  - `?export=1` dispara la exportación automática al abrir.
- **Mini-panel (`cv/panel/index.php`)**: login con contraseña simple (hash bcrypt en
  `cv_panel_secret.php`, fuera de `public_html`). Permite habilitar/deshabilitar perfiles,
  reordenarlos, elegir cuál sale primero y agregar perfiles nuevos (se crean deshabilitados).
  "Salir" redirige a la raíz del sitio.

## Estructura

```
index.php                     Landing dinámica (selector + footer, estética glass)
cv/perfiles.json              Config de perfiles: {default, perfiles:[{key,titulo,desc,sub,enabled,orden}]}
cv/<perfil>/a4.html           Hoja de vida en formato A4
cv/<perfil>/full.html         Hoja de vida en formato continuo
cv/panel/index.php            Mini-panel admin (login + toggles + orden + agregar)
_secret/cv_panel_secret.php   Hash de la contraseña del panel (va FUERA de public_html en el server)
```

En el servidor hay además (no están en esta copia local): `assets/cv-tools.js`,
`assets/cv-tools.css`, `perfil.jpeg`, `.htaccess` (raíz, compartido), e `index.html` viejo de
respaldo.

## Enrutamiento (.htaccess de la raíz)

El `.htaccess` de `public_html` (compartido con otras apps: fccv3, evaluacion, fcc) enruta por
existencia, así que agregar un perfil nuevo no exige editarlo:

```apache
DirectoryIndex index.php index.html
RewriteCond %{DOCUMENT_ROOT}/cv/$1/$2.html -f
RewriteRule ^([a-z0-9_-]+)/(a4|full)/?$ /cv/$1/$2.html [L,QSA]
RewriteCond %{DOCUMENT_ROOT}/cv/$1 -d
RewriteRule ^([a-z0-9_-]+)/?$ /index.php [L,QSA]
```

Esto convierte `/<perfil>/a4` → `/cv/<perfil>/a4.html` y `/<perfil>` → el index dinámico, solo
cuando la carpeta/archivo existe (no interfiere con las demás apps). Además bloquea el acceso web
directo a `perfiles.json`.

## Agregar una hoja de vida nueva

1. En el panel: "Agregar perfil" con su clave (p. ej. `devops`) y título → se crea deshabilitado.
2. Sube `cv/devops/a4.html` y `cv/devops/full.html` (cableados con `cv-tools.js`: `data-cv-mode`,
   `data-cv-perfil`, `#cv-content`, botón `[data-export]`, foto `src="/perfil.jpeg"`).
3. En el panel, habilítalo y, si quieres, ponlo de primero.

## Despliegue

Desde esta carpeta, con el alias SSH `htg`:

```bash
PH=domains/jose-bohorquez.online/public_html
rsync -a index.php cv/ htg:$PH/
rsync -a _secret/cv_panel_secret.php htg:domains/jose-bohorquez.online/cv_panel_secret.php
```

Nota de red: el puerto SSH 65002 de Hostinger se bloquea en algunas redes WiFi (firewall/ISP). Si
el deploy da `Connection timed out`, usa el hotspot del celular.

## Grafo de conocimiento

Mapeado con graphify (`graphify-out/`). Consulta: `graphify query "<pregunta>"` desde esta carpeta.
