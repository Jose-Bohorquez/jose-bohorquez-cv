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
├── index.php                 # Selector CV (PHP dinámico)
├── index.html                # Selector CV (HTML fallback)
├── cv-site/                  # Proyecto CV completo
│   ├── index.php
│   ├── cv/                   # Datos CV
│   ├── graphify-out/         # Grafo cv-site
│   └── _secret/              # 🔒 Sensible (no comitear)
├── cv_bd_06_a4.html          # CV formato A4
├── cv_bd_06_full.html        # CV full/continuo
├── cv_bd_*.pdf               # PDFs exportados
├── alura.pdf                 # Certificado
├── cv.zip                    # Respaldo
├── base.txt                  # Datos base
├── base_cv_bd.html           # Template base
├── default.php               # Fallback PHP
├── perfil.jpeg               # Foto perfil
└── cv_bd_06_full.png         # Preview PNG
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
