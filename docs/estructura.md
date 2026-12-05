# Estructura del Proyecto

## Raíz

Configuración, documentación y grafo. No es servible directamente.

```
./
├── public/           # Web root en Hostinger
├── scripts/          # Utilidades mantenimiento
├── docs/             # Documentación
├── graphify-out/     # Grafo conocimiento
├── .git/             # Repositorio
├── .gitignore
└── CLAUDE.md         # Esta guía
```

## /public — Contenido Servible

```
public/
├── index.php                 # Selector CV simple (2 opciones)
├── index.html                # Selector CV (fallback HTML)
├── assets/                   # Recursos compartidos
│   ├── cv-tools.css          # Estilos exportación
│   └── cv-tools.js           # JavaScript exportación
├── cv-site/                  # Proyecto CV dinámico
│   ├── index.php             # Landing con selector perfiles
│   ├── README.md             # Documentación cv-site
│   ├── cv/
│   │   ├── perfiles.json     # Config perfiles (enabled, orden, default)
│   │   ├── panel_users.json  # Usuarios panel (email, hash)
│   │   ├── panel/            # Mini-panel admin
│   │   │   └── index.php     # Login email+contraseña, control perfiles
│   │   ├── fullstack/        # Perfil Full Stack
│   │   │   ├── a4.html       # CV formato A4
│   │   │   └── full.html     # CV continuo (1 hoja)
│   │   ├── qa/               # Perfil QA Engineer
│   │   │   ├── a4.html
│   │   │   └── full.html
│   │   └── analista-qa/      # Perfil Analista QA
│   │       ├── a4.html
│   │       └── full.html
│   ├── graphify-out/         # Grafo cv-site (lectura)
│   ├── _secret/              # 🔒 Sensible (no comitear)
│   │   └── cv_panel_secret.php # Contraseña legacy (si existe)
│   └── perfil.jpeg           # Foto perfil
├── cv_bd_06_a4.html          # CV legado formato A4
├── cv_bd_06_full.html        # CV legado continuo
├── cv_bd_*.pdf               # PDFs legado
├── cv.zip                    # Respaldo legado
├── base.txt, base_cv_bd.html, etc. # Otros archivos legado
└── .htaccess                 # Rewrite perfiles + seguridad
```

## /scripts — Utilidades

```
scripts/
├── exportar_cv_lineal.sh     # Script bash exportar PDF
└── exportar_lineal.php       # PHP exportar PDF
```

## /docs — Documentación

```
docs/
├── estructura.md             # Esta guía
├── errores-frecuentes.md     # Troubleshooting
└── despliegue.md             # Procedimiento despliegue (crear)
```

## Flujo CV

1. Usuario entra a `/` → `index.php` / `index.html`
2. Selector: A4 o Full PDF
3. Click → `/cv_bd_06_a4.html` o `/cv_bd_06_full.html`
4. O accede `/cv-site/` → editor CV dinámico

## Rutas Protegidas

- `/public/cv-site/_secret/` — no listable, solo con archivo directo
- Raíz (`/CLAUDE.md`, `/docs/`, `/scripts/`) — no servible (web root es `/public/`)

## Despliegue

1. Cambios locales en rama DEV
2. Merge a master
3. `git push` → Hostinger (SSH o CLI Hostinger)
4. Hostinger web root configurado a `/public/`

Verificar post-despliegue:
- `curl -I https://jose-bohorquez.online/` → 200 OK
- `curl -I https://jose-bohorquez.online/cv-site/` → 200 OK
