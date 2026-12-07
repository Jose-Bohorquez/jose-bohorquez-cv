<?php
// Monitor de logs de seguridad — Configuración centralizada

return [
    // Sitios autorizados: nombre => secreto HMAC
    'sites' => [
        'researchpharmaceutical.com' => 'e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2',
    ],

    // Viewer HTTP Basic Auth
    'viewer' => [
        'user' => 'admin',
        'hash' => '$2y$10$YJFqRlPKvzSPH3qYRvWlbuyL.MIvFJKJL.MIvFJKJL.MIvFJKJL.Mi', // password: Monitor2026
    ],

    // Almacenamiento y retención
    'data_dir' => __DIR__ . '/data',
    'retention_days' => 90,

    // Email alertas (opcional)
    'alert_email' => '',
    'alert_min_interval_seconds' => 60,

    // Rate limiting
    'rate_limit_requests' => 60,
    'rate_limit_window_seconds' => 60,

    // Deduplicación
    'dedupe_cache_size' => 500,

    // Validación
    'max_body_size' => 65536,
    'max_field_length' => 500,
    'timestamp_window_seconds' => 300,
];
