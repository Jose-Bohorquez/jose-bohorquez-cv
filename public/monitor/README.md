# Monitor de Logs de Seguridad

Receptor mínimo de logs de eventos de seguridad desde WordPress (mu-plugin). Recibe, almacena y visualiza eventos con protección HMAC SHA256.

## Instalación

1. Archivos desplegados en `/public/monitor/`
2. Ver credenciales en `config.php`

## Endpoints

### 1. PUSH — Receptor de logs (POST)
WordPress ENVÍA eventos cada X minutos automáticamente.

```
POST https://jose-bohorquez.online/monitor/ingest.php
Content-Type: application/json
X-RP-Timestamp: <unix_timestamp>
X-RP-Signature: <hmac_sha256_hex>

{
  "site": "researchpharmaceutical.com",
  "type": "events|heartbeat",
  "seq": <numero>,
  "sent_at": <unix_timestamp>,
  "events": [ { "ts": ..., "type": ..., "msg": ..., "user": ..., "ip": ..., "critical": false } ],
  "state": { "plugins": [...], "admins": [...], "mu": {...} }
}
```

Respuestas:
- `200 {"ok":true,"stored":N}` ✓ Éxito
- `401` Firma inválida o sitio desconocido
- `408` Timestamp fuera de ±300 s
- `413` Cuerpo > 64 KB
- `400` JSON inválido
- `405` Método no POST

### 2. PULL — Solicitar logs on-demand (GET)
Monitor SOLICITA logs ya mismo desde WordPress.

```
GET https://jose-bohorquez.online/monitor/pull.php
  ?site=researchpharmaceutical.com
  &limit=100
  &days=1
  &type=login

# Auth: HTTP Basic (admin/Monitor2026) O token HMAC
# Token: timestamp.signature
#   signature = HMAC-SHA256(site.timestamp, secret)
```

Respuestas:
- `200 {"ok":true,"logs":[...],"heartbeat":{...}}`
- `401` Auth inválida
- `405` Método no GET

### 3. Viewer (GET)
Interfaz visual protegida.

```
GET https://jose-bohorquez.online/monitor/ver.php
  ?site=researchpharmaceutical.com
  &type=login
  &user=admin_research
  &ip=1.2.3.4
  &date=2026-12-07
```

HTTP Basic Auth requerido.

## Configuración

Editar `config.php`:
- `sites`: diccionario sitio => secreto HMAC
- `viewer.user`, `viewer.hash`: HTTP Basic Auth
- `retention_days`: días a mantener logs (defecto 90)
- `alert_email`: correo alertas críticas (opcional)

## Seguridad

- Firma HMAC SHA256 sobre timestamp + cuerpo crudo
- Deduplicación (últimos 500 pares timestamp+firma)
- Rate limit: 60 req/min por IP
- `.htaccess`: bloquea acceso a datos, noindex, headers de seguridad
- Validación y recorte de campos (max 500 chars)
- Limpieza automática de logs antiguos (1x/día)

## Almacenamiento

```
data/
├── researchpharmaceutical.com/
│   ├── 2026-12-07.jsonl       (un evento por línea)
│   ├── heartbeat.json         (último heartbeat)
│   ├── .rate_<ip_hash>        (rate limit)
│   └── .dedupe                (deduplicación)
└── .htaccess                  (Require all denied)
```

Cada evento en JSONL contiene:
- Campos originales (ts, type, msg, user, ip, critical)
- `received_at`: timestamp recepción
- `ip_sender`: IP emisor
- `site`: nombre sitio

## Pruebas

```bash
# Secreto en config.php: e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2

TS=$(date +%s)
BODY='{"site":"researchpharmaceutical.com","type":"events","seq":1,"sent_at":'$TS',"events":[{"ts":'$TS',"type":"login","msg":"Test","user":"admin","ip":"127.0.0.1","critical":false}],"state":{"plugins":[],"admins":[],"mu":{}}}'
SIG=$(echo -n "$TS.$BODY" | openssl dgst -sha256 -hex -mac HMAC -macopt key:e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2 | cut -d' ' -f2)

curl -X POST https://jose-bohorquez.online/monitor/ingest.php \
  -H "Content-Type: application/json" \
  -H "X-RP-Timestamp: $TS" \
  -H "X-RP-Signature: $SIG" \
  -d "$BODY"

# Viewer: https://jose-bohorquez.online/monitor/ver.php (HTTP Basic Auth)
```

---

**Versión:** 1.0 | **Fecha:** 2026-12-07
