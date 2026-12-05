# Despliegue — jose-bohorquez.online

Procedimiento desplegar cambios a Hostinger.

## Pre-despliegue

```bash
cd /home/jose/proyectos/hostinger/jose-bohorquez.online
git status           # verificar cambios
git log --oneline    # revisar commits
```

## Despliegue

Hosting API (recomendado):
```bash
# Desde Python o usando el MCP de Hostinger:
hosting_deploy \
  --domain jose-bohorquez.online \
  --path ./public \
  --type static \
  --message "mensaje de cambio"
```

Alternativa SSH (si SSH está disponible):
```bash
rsync -av --delete ./public/ u682531786@85.192.33.52:domains/jose-bohorquez.online/public_html/
rsync -av ./scripts/ u682531786@85.192.33.52:domains/jose-bohorquez.online/
```

## Post-despliegue

Validar URLs clave:

```bash
# Raíz: selector CV simple
curl -I https://jose-bohorquez.online/

# Landing dinámico (perfiles)
curl -I https://jose-bohorquez.online/cv-site/

# Perfiles: fullstack, qa, analista-qa (A4 y full)
curl -I https://jose-bohorquez.online/fullstack/a4
curl -I https://jose-bohorquez.online/fullstack/full
curl -I https://jose-bohorquez.online/qa/a4
curl -I https://jose-bohorquez.online/analista-qa/a4

# Panel admin
curl -I https://jose-bohorquez.online/cv-site/cv/panel/

# Assets
curl -I https://jose-bohorquez.online/assets/cv-tools.css
curl -I https://jose-bohorquez.online/assets/cv-tools.js

# Protegido (debe ser 404)
curl -I https://jose-bohorquez.online/CLAUDE.md
curl -I https://jose-bohorquez.online/docs/
```

Todos deben ser **200 OK** excepto CLAUDE.md y docs/ (404 OK).

## Rollback

Si necesitas revertir:

```bash
git revert HEAD                 # crear commit deshaciendo cambios
git push                        # push commit revert
# O volver a commit anterior:
git reset --hard <commit-hash>  # cuidado: perderá commits posteriores
git push --force-with-lease     # push force (usar con cuidado)

# Luego re-desplegar con commit anterior
```

## Notas

- Web root en Hostinger: `/home/u682531786/domains/jose-bohorquez.online/public_html`
- Código fuente local: `/home/jose/proyectos/hostinger/jose-bohorquez.online/`
- Cambios en `/public/` → `/public_html/` del servidor
- Cambios en `/scripts/`, `/docs/` → raíz del servidor (no se sirven públicamente)
- `.htaccess` maneja rewrite de `/fullstack/a4` → `/cv-site/cv/fullstack/a4.html`
- Panel admin: `/cv-site/cv/panel/` (requiere contraseña hash en `cv_panel_secret.php`)
