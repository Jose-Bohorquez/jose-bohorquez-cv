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

- **Raíz (/):** Redirige a `/public/` → selector CV (2 formatos)
- **Acceso directo:** `/cv-site/` accesible por ruta explícita
- **Web root Hostinger:** `/public/` (configurado en panel)

## Cambios recientes

- Refactorización: todo contenido servible en `/public/`
- Raíz: documentación y config solamente
- Git: inicializado rama master

## Validación post-despliegue

- [ ] / → muestra selector CV
- [ ] /cv-site/ → proyecto CV completo
- [ ] PDFs descargables
- [ ] Responsivo móvil

## Secretos

- `/public/cv-site/_secret/` no comitear — datos sensibles
