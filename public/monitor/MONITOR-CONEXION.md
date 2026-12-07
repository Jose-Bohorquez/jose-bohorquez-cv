# Monitor de Seguridad — Datos de Conexión

## URLs Endpoints

| Función | Método | URL |
|---------|--------|-----|
| **PUSH** (Recibir logs WordPress) | POST | `https://jose-bohorquez.online/monitor/ingest.php` |
| **PULL** (Solicitar logs on-demand) | GET | `https://jose-bohorquez.online/monitor/pull.php` |
| **Viewer** (Interfaz visual) | GET | `https://jose-bohorquez.online/monitor/ver.php` |

## Autenticación

### HTTP Basic Auth
Válido para todos endpoints (ingest, pull, viewer).

```
Usuario:    admin
Contraseña: Monitor2026
```

**Usar en curl:**
```bash
curl -u admin:Monitor2026 https://jose-bohorquez.online/monitor/ingest.php
```

### HMAC SHA256 (Firmar requests)
Para signar eventos desde WordPress (ingest.php).

```
Header X-RP-Timestamp: <unix_timestamp>
Header X-RP-Signature: HMAC-SHA256(timestamp . '.' . body, secret)
```

Secret para `researchpharmaceutical.com`:
```
Guardado en: public/monitor/config.php
(NO imprimir en chat)
```

## Sitio Monitoreado

```
Nombre:  researchpharmaceutical.com
Ruta:    public/monitor/data/researchpharmaceutical.com/
Logs:    YYYY-MM-DD.jsonl (una línea por evento)
Latido:  heartbeat.json (estado actual)
```

## Configuración WordPress (MU-Plugin)

### Instalación

1. **Copiar archivo:**
   ```
   Desde: public/monitor/mu-plugin-example.php
   Hacia: wp-content/mu-plugins/rp-monitor.php
   ```

2. **Verificar constantes en archivo (líneas 11-15):**
   ```php
   define('RP_MONITOR_ENDPOINT', 'https://jose-bohorquez.online/monitor/ingest.php');
   define('RP_MONITOR_SECRET', 'e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2');
   define('RP_MONITOR_SITE', 'researchpharmaceutical.com');
   define('RP_MONITOR_PUSH_INTERVAL', 300); // 5 minutos
   define('RP_MONITOR_DEBUG', false);
   ```

3. **Activar:**
   - Se carga automático (mu-plugin)
   - Comienza a recolectar eventos

### Eventos Recolectados

- `login` — Ingreso de usuario
- `logout` — Salida de usuario
- `login_failed` — Intento fallido (critical)
- `user_created` — Nuevo usuario (critical)
- `user_deleted` — Usuario eliminado (critical)
- `profile_updated` — Cambio en perfil
- `plugin_activated` — Plugin activado (critical)
- `plugin_deactivated` — Plugin desactivado (critical)
- `blog_switched` — Cambio de blog (critical)

### Envío Automático

- **Intervalo:** 5 minutos
- **Disparadores:** página cargada (frontend o admin)
- **Payload:** eventos + estado (plugins, admins, mu-plugins)
- **Reintento:** automático si falla

## Uso de Endpoints

### PUSH: Ingest (Recibir logs)

**Desde WordPress (automático cada 5 min):**
```bash
POST /monitor/ingest.php
Content-Type: application/json
X-RP-Timestamp: 1702036327
X-RP-Signature: abc123...

{
  "site": "researchpharmaceutical.com",
  "type": "events",
  "seq": 1,
  "sent_at": 1702036327,
  "events": [
    {
      "ts": 1702036320,
      "type": "login",
      "msg": "Login: admin_research",
      "user": "admin_research",
      "ip": "1.2.3.4",
      "critical": false
    }
  ],
  "state": {
    "plugins": ["plugin-name/plugin-name.php"],
    "admins": ["admin_research"],
    "mu": {"rp-monitor.php": "hash"}
  }
}
```

**Respuestas:**
- `200 {"ok":true,"stored":1}` ✓
- `401` Firma inválida
- `408` Timestamp fuera de ±300s
- `413` Cuerpo > 64KB

### PULL: Solicitar logs (On-demand)

**Traer logs en cualquier momento:**
```bash
GET /monitor/pull.php?site=researchpharmaceutical.com&limit=50&days=1&type=login

# Auth: HTTP Basic
curl -u admin:Monitor2026 https://jose-bohorquez.online/monitor/pull.php?site=researchpharmaceutical.com
```

**Parámetros:**
- `site` (required) — Nombre sitio
- `limit` (optional, default 100) — Máximo eventos (1-500)
- `days` (optional, default 1) — Rango días
- `type` (optional) — Filtrar tipo evento (login, logout, etc)
- `token` (optional) — HMAC token alternativo a Basic Auth

**Respuesta:**
```json
{
  "ok": true,
  "site": "researchpharmaceutical.com",
  "logs_count": 25,
  "logs": [
    {
      "ts": 1702036320,
      "type": "login",
      "msg": "Login: admin_research",
      "user": "admin_research",
      "ip": "1.2.3.4",
      "critical": false,
      "received_at": 1702036327,
      "ip_sender": "1.2.3.4",
      "site": "researchpharmaceutical.com"
    }
  ],
  "heartbeat": {
    "ts": 1702036327,
    "seq": 123,
    "sent_at": 1702036320,
    "state": {...}
  },
  "fetched_at": 1702036330
}
```

### Viewer: Interfaz Visual

**Acceder (HTTP Basic Auth requerido):**
```
https://jose-bohorquez.online/monitor/ver.php?site=researchpharmaceutical.com
```

**Filtros disponibles:**
- `type=login` — Solo logins
- `user=admin_research` — Solo usuario específico
- `ip=1.2.3.4` — Solo IP específica
- `date=2026-12-07` — Solo fecha específica
- `days=7` — Últimos N días

**Acciones:**
- Ver eventos recientes (200)
- Filtrar por tipo/usuario/IP/fecha
- Eliminar evento individual
- Eliminar día completo
- Eliminar TODOS los logs
- Ver estado (último latido, plugins, admins)

## Configuración Local

**Archivo:** `public/monitor/config.php`

**Contenido relevante:**
```php
'sites' => [
    'researchpharmaceutical.com' => 'e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2',
],

'viewer' => [
    'user' => 'admin',
    'hash' => '$2b$10$JkQGGraMc7kmFwPSPmqp.OknUPUmx2j2PY8I0QykQjbAnpdaiFDci',
],

'retention_days' => 90,
'rate_limit_requests' => 60,
'rate_limit_window_seconds' => 60,
```

## Almacenamiento

```
public/monitor/data/
├── researchpharmaceutical.com/
│   ├── 2026-12-07.jsonl       (eventos del día)
│   ├── 2026-12-06.jsonl       (día anterior)
│   ├── heartbeat.json         (último latido)
│   ├── .rate_<ip_hash>        (rate limit tracking)
│   └── .dedupe                (deduplicación)
└── .htaccess                  (Require all denied)
```

**Limpieza automática:**
- Archivos > 90 días se eliminan automáticamente
- Máximo una vez al día
- Se dispara al recibir evento

## Ejemplos curl

### Recibir logs (PUSH)
```bash
TS=$(date +%s)
SECRET="e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2"
BODY='{"site":"researchpharmaceutical.com","type":"events","seq":1,"sent_at":'$TS',"events":[{"ts":'$TS',"type":"login","msg":"Test","user":"admin","ip":"127.0.0.1","critical":false}],"state":{"plugins":[],"admins":[],"mu":{}}}'
SIG=$(echo -n "$TS.$BODY" | openssl dgst -sha256 -hex -mac HMAC -macopt key:$SECRET | cut -d' ' -f2)

curl -X POST https://jose-bohorquez.online/monitor/ingest.php \
  -H "Content-Type: application/json" \
  -H "X-RP-Timestamp: $TS" \
  -H "X-RP-Signature: $SIG" \
  -d "$BODY"
```

### Solicitar logs (PULL)
```bash
curl -u admin:Monitor2026 \
  "https://jose-bohorquez.online/monitor/pull.php?site=researchpharmaceutical.com&limit=50&days=1"
```

### Viewer
```bash
curl -u admin:Monitor2026 \
  "https://jose-bohorquez.online/monitor/ver.php?site=researchpharmaceutical.com&type=login"
```

## Troubleshooting

| Problema | Causa | Solución |
|----------|-------|----------|
| 401 en ingest | Firma inválida | Verificar secret en config.php |
| 408 en ingest | Timestamp fuera rango | Sincronizar hora servidor |
| 429 en ingest | Rate limit excedido | Esperar 1 minuto o aumentar limit en config |
| Viewer rechaza auth | Contraseña inválida | Usar: admin / Monitor2026 |
| Logs no se envían desde WP | MU-plugin no activado | Verificar archivo en wp-content/mu-plugins/ |
| Logs vacíos en pull | Sin eventos en rango | Verificar días / type / fecha |

---

**Versión:** 1.0 | **Última actualización:** 2026-12-07
