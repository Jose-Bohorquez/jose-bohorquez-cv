# Instrucciones — jose-bohorquez.online

Proyecto CV/Portafolio de Jose Bohorquez desplegado en Hostinger.

## Estructura

```
./
├── public/              # Contenido servible (web root)
│   ├── index.php        # Selector CV dinámico
│   ├── index.html       # Selector CV (fallback)
│   ├── cv-site/         # Proyecto CV completo con editor
│   ├── cv_bd_*.html     # Variantes CV generadas
│   ├── cv_bd_*.pdf      # Exportaciones PDF
│   └── ...otros archivos
├── scripts/             # Scripts mantenimiento
│   ├── exportar_cv_lineal.sh
│   └── exportar_lineal.php
├── docs/                # Documentación
├── graphify-out/        # Grafo conocimiento (lectura)
└── .gitignore, CLAUDE.md, etc.
```

## Comportamiento

- **Raíz (/):** `index.php` selector CV simple (2 formatos: A4, Full PDF)
- **CV-site (`/cv-site/`):** Landing dinámico con perfiles (fullstack, qa, analista-qa)
  - Selector automático si 2+ perfiles habilitados
  - Directo al perfil si 1 solo habilitado
  - Footer con links a panel admin
- **Perfiles:** `/fullstack/a4`, `/fullstack/full`, `/qa/a4`, `/analista-qa/a4`, etc.
  - Rewrite automático por .htaccess: `/fullstack/a4` → `/cv-site/cv/fullstack/a4.html`
- **Panel admin:** `/cv-site/cv/panel/` 
  - **Login:** email jose@bohorquez.online + contraseña
  - **Control:** habilitar/deshabilitar perfiles, reordenar, elegir CV predeterminado
  - **Agregar:** nuevos perfiles dinámicamente
- **Web root Hostinger:** `/public/` (configurado en panel)

## Cambios recientes (2026-12-05)

- Refactorización: web root → `/public/`
- Git: inicializado, 5 commits
- Perfiles CV: fullstack, qa, analista-qa (dinámicos)
- Assets: cv-tools.css y cv-tools.js (estilos + exportación)
- .htaccess: rewrite dinámico perfiles + seguridad
- Panel admin: accesible en `/cv-site/cv/panel/`

## Validación post-despliegue

- [ ] / → muestra selector CV
- [ ] /cv-site/ → proyecto CV completo
- [ ] PDFs descargables
- [ ] Responsivo móvil

## Secretos

- `/public/cv-site/_secret/` no comitear — datos sensibles
