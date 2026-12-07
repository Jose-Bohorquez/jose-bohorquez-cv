<?php
/**
 * MU-Plugin: Monitor de Seguridad
 *
 * Instrucciones:
 * 1. Renombrar a "rp-monitor.php" (sin el "-example")
 * 2. Copiar a wp-content/mu-plugins/ del sitio WordPress
 * 3. Configurar constantes abajo
 * 4. Activar (carga automático como mu-plugin)
 *
 * Recolecta eventos de seguridad y los envía a monitor.jose-bohorquez.online
 */

// === CONFIGURACIÓN ===
define('RP_MONITOR_ENDPOINT', 'https://jose-bohorquez.online/monitor/ingest.php');
define('RP_MONITOR_SECRET', 'e58c18c77b339740c39a285e1fa2fa17c4eceb856b39df708df891e2ee2641a2');
define('RP_MONITOR_SITE', 'researchpharmaceutical.com');
define('RP_MONITOR_PUSH_INTERVAL', 300); // 5 minutos
define('RP_MONITOR_DEBUG', false);

// === INICIALIZACIÓN ===
if (!class_exists('RP_Monitor')) {
    class RP_Monitor {
        private $events = [];
        private $transient_key = 'rp_monitor_events';

        public function __construct() {
            // Hooks de seguridad
            add_action('wp_login', [$this, 'log_login'], 10, 2);
            add_action('wp_login_failed', [$this, 'log_login_failed']);
            add_action('wp_logout', [$this, 'log_logout']);
            add_action('user_register', [$this, 'log_user_created']);
            add_action('delete_user', [$this, 'log_user_deleted']);
            add_action('profile_update', [$this, 'log_profile_updated']);
            add_action('switch_blog', [$this, 'log_blog_switched']);
            add_action('activated_plugin', [$this, 'log_plugin_activated']);
            add_action('deactivated_plugin', [$this, 'log_plugin_deactivated']);
            add_action('wp_footer', [$this, 'maybe_send_events']);
            add_action('admin_footer', [$this, 'maybe_send_events']);
            add_action('wp_ajax_rp_monitor_pull', [$this, 'ajax_pull']);
            add_action('wp_ajax_nopriv_rp_monitor_pull', [$this, 'ajax_pull']);

            // Scheduler para envío periódico
            if (!wp_next_scheduled('rp_monitor_send_events')) {
                wp_schedule_event(time(), 'every_5_minutes', 'rp_monitor_send_events');
            }
            add_action('rp_monitor_send_events', [$this, 'send_events']);
        }

        public function add_event($type, $msg, $user = null, $critical = false) {
            $event = [
                'ts' => time(),
                'type' => $type,
                'msg' => substr($msg, 0, 500),
                'user' => $user ?: (is_user_logged_in() ? wp_get_current_user()->user_login : 'unknown'),
                'ip' => $this->get_ip(),
                'critical' => (bool)$critical,
            ];

            $events = get_transient($this->transient_key);
            if (!is_array($events)) $events = [];
            $events[] = $event;

            // Mantener máximo 100 eventos en transient
            if (count($events) > 100) {
                array_shift($events);
            }

            set_transient($this->transient_key, $events, DAY_IN_SECONDS);

            if (RP_MONITOR_DEBUG) {
                error_log('RP Monitor: ' . json_encode($event));
            }
        }

        // Hooks específicos
        public function log_login($user_login, $user) {
            $this->add_event('login', "Login: $user_login", $user_login);
        }

        public function log_login_failed($username = '') {
            $this->add_event('login_failed', "Login fallido: $username", $username, true);
        }

        public function log_logout() {
            $user = wp_get_current_user();
            $this->add_event('logout', 'Logout: ' . $user->user_login, $user->user_login);
        }

        public function log_user_created($user_id) {
            $user = get_userdata($user_id);
            $this->add_event('user_created', 'Nuevo usuario: ' . $user->user_login, $user->user_login, true);
        }

        public function log_user_deleted($user_id) {
            $user = get_userdata($user_id);
            $this->add_event('user_deleted', 'Usuario eliminado: ' . $user->user_login, $user->user_login, true);
        }

        public function log_profile_updated($user_id, $old_userdata = null) {
            $user = get_userdata($user_id);
            $this->add_event('profile_updated', 'Perfil actualizado: ' . $user->user_login, $user->user_login);
        }

        public function log_blog_switched($new_blog_id = 0, $old_blog_id = 0) {
            $this->add_event('blog_switched', "Blog switch: $old_blog_id → $new_blog_id", null, true);
        }

        public function log_plugin_activated($plugin_name) {
            $this->add_event('plugin_activated', "Plugin activado: $plugin_name", null, true);
        }

        public function log_plugin_deactivated($plugin_name) {
            $this->add_event('plugin_deactivated', "Plugin desactivado: $plugin_name", null, true);
        }

        // Envío de eventos
        public function maybe_send_events() {
            // Enviar si hay >10 eventos o passou 5 min
            $events = get_transient($this->transient_key);
            if (!is_array($events) || count($events) < 1) return;

            $last_send = get_transient('rp_monitor_last_send');
            if ($last_send && time() - $last_send < RP_MONITOR_PUSH_INTERVAL && count($events) < 10) {
                return;
            }

            $this->send_events();
        }

        public function send_events() {
            $events = get_transient($this->transient_key);
            if (!is_array($events) || count($events) < 1) return;

            // Preparar payload
            $timestamp = time();
            $payload = [
                'site' => RP_MONITOR_SITE,
                'type' => 'events',
                'seq' => (int)get_option('rp_monitor_seq', 0) + 1,
                'sent_at' => $timestamp,
                'events' => $events,
                'state' => $this->get_state(),
            ];

            // Firmar
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $signature = hash_hmac('sha256', $timestamp . '.' . $json, RP_MONITOR_SECRET, false);

            // Enviar
            $response = wp_remote_post(RP_MONITOR_ENDPOINT, [
                'method' => 'POST',
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-RP-Timestamp' => $timestamp,
                    'X-RP-Signature' => $signature,
                ],
                'body' => $json,
                'timeout' => 10,
                'sslverify' => true,
            ]);

            if (!is_wp_error($response)) {
                update_option('rp_monitor_seq', $payload['seq']);
                delete_transient($this->transient_key);

                if (RP_MONITOR_DEBUG) {
                    error_log('RP Monitor: Eventos enviados (' . count($events) . ')');
                }
            } else {
                if (RP_MONITOR_DEBUG) {
                    error_log('RP Monitor Error: ' . $response->get_error_message());
                }
            }
        }

        // Pull on-demand
        public function ajax_pull() {
            check_ajax_referer('rp_monitor_pull', 'nonce');

            if (!current_user_can('manage_options')) {
                wp_send_json_error('No autorizado', 403);
            }

            $events = get_transient($this->transient_key);
            wp_send_json_success([
                'events' => is_array($events) ? $events : [],
                'state' => $this->get_state(),
                'timestamp' => time(),
            ]);
        }

        // Obtener estado
        private function get_state() {
            $plugins = get_option('active_plugins', []);
            $users = get_users(['role' => 'administrator', 'fields' => 'user_login']);

            return [
                'plugins' => array_map(fn($p) => str_replace('/', '\\', basename(dirname($p)) . '/' . basename($p)), $plugins),
                'admins' => array_map(fn($u) => $u->user_login, $users),
                'mu' => $this->get_mu_plugins(),
            ];
        }

        private function get_mu_plugins() {
            $mu = [];
            $mu_dir = WPMU_PLUGIN_DIR;
            if (is_dir($mu_dir)) {
                foreach (scandir($mu_dir) as $file) {
                    if (substr($file, -4) === '.php') {
                        $mu[$file] = md5_file($mu_dir . '/' . $file);
                    }
                }
            }
            return $mu;
        }

        private function get_ip() {
            if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
            return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
    }

    // Instanciar
    new RP_Monitor();

    // Intervalo cron personalizado
    add_filter('cron_schedules', function($schedules) {
        $schedules['every_5_minutes'] = [
            'interval' => 300,
            'display' => 'Cada 5 minutos'
        ];
        return $schedules;
    });
}
