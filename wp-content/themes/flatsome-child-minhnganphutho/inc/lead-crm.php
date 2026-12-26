<?php
/**
 * Quản trị Lead tập trung (CRM Mini), Theo dõi nguồn quảng cáo UTM & Đẩy Webhook Catchie.
 * Thiết kế độc lập theo tenant qua `vfvp_get_dealer_profile()`.
 */

defined('ABSPATH') || exit;

const VFVP_LEAD_POST_TYPE = 'vf_lead';
const VFVP_LEAD_WEBHOOK_MAX_RETRIES = 5;
const VFVP_LEAD_WEBHOOK_BACKOFF_SECONDS = [30, 120, 600, 1800, 3600];
const VFVP_LEAD_WEBHOOK_LEASE_SECONDS = 60;
const VFVP_LEAD_WEBHOOK_CRON_HOOK = 'vfvp_dispatch_lead_webhook_event';

function vfvp_lead_statuses(): array {
    return [
        'new'       => 'Mới tiếp nhận',
        'contacted' => 'Đã liên hệ',
        'qualified' => 'Đang tư vấn / Hẹn xem xe',
        'won'       => 'Đã chốt / Ký hợp đồng',
        'lost'      => 'Không nhu cầu / Hủy',
    ];
}

function vfvp_lead_sources(): array {
    return [
        'quote'           => 'Yêu cầu Báo giá (CF7)',
        'test_drive'      => 'Đăng ký Lái thử (CF7)',
        'service_booking' => 'Đặt lịch Bảo dưỡng',
        'accessory'       => 'Đặt mua Phụ kiện',
        'deposit_request' => 'Đặt cọc xe Online',
        'footer_service'  => 'Tư vấn nhanh / Modal',
        'api'             => 'API / Khác',
    ];
}

add_action('init', static function () {
    register_post_type(VFVP_LEAD_POST_TYPE, [
        'labels' => [
            'name'          => 'Khách hàng (Leads)',
            'singular_name' => 'Lead Khách hàng',
            'menu_name'     => 'Khách hàng (Leads)',
            'edit_item'     => 'Chi tiết Lead',
            'search_items'  => 'Tìm theo tên / SĐT',
        ],
        'public'              => false,
        'publicly_queryable'  => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_position'       => 26,
        'menu_icon'           => 'dashicons-groups',
        'show_in_rest'        => false,
        'exclude_from_search' => true,
        'capability_type'     => 'post',
        'capabilities'        => [
            'create_posts' => 'do_not_allow',
        ],
        'map_meta_cap'        => true,
        'supports'            => ['title'],
    ]);
});

/**
 * Chuẩn hóa & cắt tối đa 120 ký tự cho mỗi trường UTM (TAC-AUD-012).
 */
function vfvp_sanitize_utm_array(array $raw): array {
    $clean = [];
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'referrer'] as $k) {
        if (!empty($raw[$k]) && is_string($raw[$k])) {
            $val = sanitize_text_field($raw[$k]);
            if ($val !== '') {
                $clean[$k] = mb_substr($val, 0, 120, 'UTF-8');
            }
        }
    }
    if (!empty($raw['landing_page']) && is_string($raw['landing_page'])) {
        $lp = esc_url_raw($raw['landing_page']);
        if ($lp !== '') {
            $clean['landing_page'] = $lp;
        }
    }
    return $clean;
}

/**
 * Thu thập ngữ cảnh UTM / Landing page từ cookie 30 ngày & POST hiện tại một cách an toàn.
 */
function vfvp_extract_request_utm(): array {
    $utm = [];

    $cookie_raw = isset($_COOKIE['vf_utm_ctx']) ? wp_unslash((string) $_COOKIE['vf_utm_ctx']) : '';
    if ($cookie_raw !== '' && strlen($cookie_raw) <= 4096) {
        $decoded_cookie = json_decode($cookie_raw, true);
        if (is_array($decoded_cookie)) {
            $utm = vfvp_sanitize_utm_array($decoded_cookie);
        }
    }

    $raw_json = isset($_POST['vf_utm_json']) ? wp_unslash((string) $_POST['vf_utm_json']) : '';
    if ($raw_json !== '' && strlen($raw_json) <= 4096) {
        $decoded = json_decode($raw_json, true);
        if (is_array($decoded)) {
            $utm = array_merge($utm, vfvp_sanitize_utm_array($decoded));
        }
    }

    if (!empty($_POST['vf_landing_page']) && is_string($_POST['vf_landing_page'])) {
        $utm['landing_page'] = esc_url_raw(wp_unslash($_POST['vf_landing_page']));
    } elseif (!empty($_SERVER['HTTP_REFERER'])) {
        $utm['landing_page'] = esc_url_raw((string) $_SERVER['HTTP_REFERER']);
    }

    return $utm;
}

/**
 * Sinh UUID v4 hợp lệ cho X-Catchie-Delivery-Id.
 */
function vfvp_generate_uuid_v4(): string {
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * Loại bỏ secret/token khỏi thông điệp lỗi trước khi lưu vào DB.
 */
function vfvp_sanitize_webhook_error(string $msg, array $settings = []): string {
    $msg = str_replace(["\r", "\n"], ' ', trim($msg));
    foreach (['catchie_webhook_secret', 'catchie_api_token'] as $sk) {
        $sec = trim((string) ($settings[$sk] ?? ''));
        if ($sec !== '') {
            $msg = str_replace($sec, '[REDACTED]', $msg);
        }
    }
    if (mb_strlen($msg, 'UTF-8') > 240) {
        $msg = mb_substr($msg, 0, 240, 'UTF-8');
    }
    return $msg;
}

/**
 * Kiểm tra URL Webhook hợp lệ và chống SSRF (TAC-AUD-009).
 *
 * @return array{valid:bool,is_local_loopback:bool,host:string,reason:string}
 */
function vfvp_validate_webhook_url(string $url): array {
    $url = trim($url);
    if ($url === '' || strlen($url) > 512 || preg_match('/[\x00-\x1F\x7F\s]/', $url)) {
        return ['valid' => false, 'is_local_loopback' => false, 'host' => '', 'reason' => 'URL webhook rỗng hoặc chứa ký tự không hợp lệ.'];
    }

    $parts = wp_parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return ['valid' => false, 'is_local_loopback' => false, 'host' => '', 'reason' => 'URL webhook thiếu scheme hoặc host.'];
    }

    if (isset($parts['user']) || isset($parts['pass'])) {
        return ['valid' => false, 'is_local_loopback' => false, 'host' => '', 'reason' => 'URL webhook không được chứa thông tin đăng nhập.'];
    }

    $env          = function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production';
    $is_local_env = ($env === 'local');
    $scheme       = strtolower((string) $parts['scheme']);
    $host         = strtolower(rtrim((string) $parts['host'], '.'));
    $host_bare    = trim($host, '[]');

    if ($is_local_env) {
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['valid' => false, 'is_local_loopback' => false, 'host' => $host, 'reason' => 'Scheme webhook không hợp lệ.'];
        }
    } else {
        if ($scheme !== 'https') {
            return ['valid' => false, 'is_local_loopback' => false, 'host' => $host, 'reason' => 'Môi trường non-local bắt buộc HTTPS cho webhook.'];
        }
    }

    $is_loopback_host = in_array($host_bare, ['127.0.0.1', 'localhost'], true);
    if ($is_loopback_host) {
        if (!$is_local_env) {
            return ['valid' => false, 'is_local_loopback' => false, 'host' => $host, 'reason' => 'Chặn loopback webhook ngoài môi trường local.'];
        }
        return ['valid' => true, 'is_local_loopback' => true, 'host' => $host_bare, 'reason' => ''];
    }

    if (
        $host_bare === '0.0.0.0'
        || $host_bare === '::1'
        || substr($host_bare, -6) === '.local'
        || substr($host_bare, -9) === '.internal'
    ) {
        return ['valid' => false, 'is_local_loopback' => false, 'host' => $host, 'reason' => 'Chặn host nội bộ/metadata (SSRF guard).'];
    }

    if (filter_var($host_bare, FILTER_VALIDATE_IP) !== false) {
        if (filter_var($host_bare, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return ['valid' => false, 'is_local_loopback' => false, 'host' => $host, 'reason' => 'Chặn dải IP private/link-local/metadata (SSRF guard).'];
        }
    }

    return ['valid' => true, 'is_local_loopback' => false, 'host' => $host, 'reason' => ''];
}

/**
 * Đọc giá trị Retry-After (số giây hoặc HTTP-date) hợp lệ.
 */
function vfvp_parse_retry_after_seconds($header_val): int {
    if (is_array($header_val)) {
        $header_val = reset($header_val);
    }
    $raw = trim((string) $header_val);
    if ($raw === '') {
        return 0;
    }
    if (ctype_digit($raw)) {
        return max(0, min(86400, (int) $raw));
    }
    $target = strtotime($raw);
    if ($target !== false) {
        return max(0, min(86400, $target - time()));
    }
    return 0;
}

/**
 * Dựng payload JSON cố định, canonical message 5 dòng và bộ 6 headers chuẩn HMAC-SHA256.
 */
function vfvp_build_lead_webhook_envelope(int $post_id, array $settings, ?int $unix_ts = null, ?string $delivery_id = null): array {
    $tenant_id = sanitize_title((string) ($settings['tenant_id'] ?? 'vinfast-minh-ngan'));
    if ($tenant_id === '') {
        $tenant_id = 'vinfast-minh-ngan';
    }

    $idempotency_key = trim((string) get_post_meta($post_id, '_vf_lead_idempotency_key', true));
    if ($idempotency_key === '') {
        $idempotency_key = $tenant_id . ':' . $post_id;
        update_post_meta($post_id, '_vf_lead_idempotency_key', $idempotency_key);
    }

    $utm_raw = get_post_meta($post_id, '_vf_lead_utm', true);
    $utm     = is_string($utm_raw) ? json_decode($utm_raw, true) : [];
    if (!is_array($utm)) {
        $utm = [];
    }

    $now         = $unix_ts ?? time();
    $ts_str      = (string) $now;
    $delivery_id = ($delivery_id !== null && $delivery_id !== '') ? $delivery_id : vfvp_generate_uuid_v4();

    $payload = [
        'event'           => 'lead.created',
        'idempotency_key' => $idempotency_key,
        'tenant_id'       => $tenant_id,
        'lead_id'         => (int) $post_id,
        'source'          => (string) get_post_meta($post_id, '_vf_lead_source', true),
        'status'          => (string) (get_post_meta($post_id, '_vf_lead_status', true) ?: 'new'),
        'name'            => (string) get_post_meta($post_id, '_vf_lead_name', true),
        'phone'           => (string) get_post_meta($post_id, '_vf_lead_phone', true),
        'email'           => (string) get_post_meta($post_id, '_vf_lead_email', true),
        'car_model'       => (string) get_post_meta($post_id, '_vf_lead_car_model', true),
        'note'            => (string) get_post_meta($post_id, '_vf_lead_note', true),
        'utm'             => $utm,
        'timestamp'       => gmdate('Y-m-d\TH:i:s\Z', $now),
    ];

    $raw_body       = (string) wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $canonical      = "v1\n{$ts_str}\n{$tenant_id}\n{$delivery_id}\n{$raw_body}";
    $webhook_secret = trim((string) ($settings['catchie_webhook_secret'] ?? ''));
    $signature      = 'sha256=' . hash_hmac('sha256', $canonical, $webhook_secret);

    $headers = [
        'Content-Type'                => 'application/json; charset=utf-8',
        'X-Catchie-Signature-Version' => 'v1',
        'X-Catchie-Tenant'            => $tenant_id,
        'X-Catchie-Timestamp'         => $ts_str,
        'X-Catchie-Delivery-Id'       => $delivery_id,
        'X-Catchie-Signature'         => $signature,
    ];

    return [
        'payload'         => $payload,
        'raw_body'        => $raw_body,
        'canonical'       => $canonical,
        'signature'       => $signature,
        'delivery_id'     => $delivery_id,
        'timestamp'       => $ts_str,
        'tenant_id'       => $tenant_id,
        'idempotency_key' => $idempotency_key,
        'headers'         => $headers,
    ];
}

/**
 * Chiếm lease lock an toàn trên DB để tránh 2 worker gửi trùng một Lead.
 */
function vfvp_acquire_lead_webhook_lease(int $post_id, int $lease_seconds = VFVP_LEAD_WEBHOOK_LEASE_SECONDS): bool {
    global $wpdb;
    $now = time();
    add_post_meta($post_id, '_vf_lead_catchie_locked_until', '0', true);
    wp_cache_delete($post_id, 'post_meta');
    $current_lock = (int) get_post_meta($post_id, '_vf_lead_catchie_locked_until', true);
    if ($current_lock > $now) {
        return false;
    }

    $lease_until = $now + max(5, $lease_seconds);
    $updated = $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key = '_vf_lead_catchie_locked_until' AND CAST(meta_value AS UNSIGNED) <= %d",
        (string) $lease_until,
        $post_id,
        $now
    ));
    wp_cache_delete($post_id, 'post_meta');
    return (int) $updated > 0;
}

function vfvp_release_lead_webhook_lease(int $post_id): void {
    update_post_meta($post_id, '_vf_lead_catchie_locked_until', '0');
}

/**
 * Gửi Lead Webhook có ký HMAC-SHA256, chống SSRF và xử lý Retry Backoff / Failure Policy.
 */
function vfvp_dispatch_lead_webhook(int $post_id, float $timeout = 5.0): array {
    if ($post_id <= 0 || get_post_type($post_id) !== VFVP_LEAD_POST_TYPE) {
        return ['status' => 'invalid_post'];
    }
    if (defined('VFVP_DISABLE_WEBHOOKS') && VFVP_DISABLE_WEBHOOKS) {
        return ['status' => 'skipped'];
    }

    $cur_status = (string) get_post_meta($post_id, '_vf_lead_catchie_sync_status', true);
    if ($cur_status === 'synced') {
        return ['status' => 'synced', 'already_synced' => true];
    }

    if (!vfvp_acquire_lead_webhook_lease($post_id)) {
        return ['status' => 'locked', 'skipped' => true];
    }

    try {
        $settings       = function_exists('vfvp_get_dealer_settings') ? vfvp_get_dealer_settings(true) : [];
        $webhook_url    = trim((string) ($settings['catchie_webhook_url'] ?? ''));
        $webhook_secret = trim((string) ($settings['catchie_webhook_secret'] ?? ''));

        if ($webhook_url === '' || $webhook_secret === '') {
            update_post_meta($post_id, '_vf_lead_catchie_sync_status', 'skipped');
            update_post_meta($post_id, '_vf_lead_catchie_next_retry_at', 0);
            return ['status' => 'skipped'];
        }

        $url_check = vfvp_validate_webhook_url($webhook_url);
        if (!$url_check['valid']) {
            $err = vfvp_sanitize_webhook_error('ssrf_blocked: ' . $url_check['reason'], $settings);
            update_post_meta($post_id, '_vf_lead_catchie_sync_status', 'failed');
            update_post_meta($post_id, '_vf_lead_catchie_next_retry_at', 0);
            update_post_meta($post_id, '_vf_lead_catchie_last_error', $err);
            return ['status' => 'failed', 'error' => $err];
        }

        $envelope    = vfvp_build_lead_webhook_envelope($post_id, $settings);
        $delivery_id = $envelope['delivery_id'];
        update_post_meta($post_id, '_vf_lead_catchie_last_delivery_id', $delivery_id);

        $env            = function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production';
        $loopback_host  = $url_check['is_local_loopback'] ? $url_check['host'] : '';
        $parsed_wh      = wp_parse_url($webhook_url);
        $loopback_port  = is_array($parsed_wh) ? (int) ($parsed_wh['port'] ?? 0) : 0;
        $loopback_cb    = null;
        $port_cb        = null;
        if ($env === 'local' && $loopback_host !== '') {
            $loopback_cb = static function ($external, $req_host) use ($loopback_host) {
                $norm = strtolower(rtrim((string) $req_host, '.'));
                if ($norm === $loopback_host && in_array($norm, ['127.0.0.1', 'localhost'], true)) {
                    return true;
                }
                return $external;
            };
            add_filter('http_request_host_is_external', $loopback_cb, 10, 2);

            if ($loopback_port > 0) {
                $port_cb = static function ($ports, $req_host = '') use ($loopback_host, $loopback_port) {
                    $norm = strtolower(rtrim((string) $req_host, '.'));
                    if ($norm === $loopback_host && in_array($norm, ['127.0.0.1', 'localhost'], true) && is_array($ports)) {
                        $ports[] = $loopback_port;
                    }
                    return $ports;
                };
                add_filter('http_allowed_safe_ports', $port_cb, 10, 2);
            }
        }

        try {
            $response = wp_safe_remote_post($webhook_url, [
                'timeout'     => $timeout,
                'redirection' => 0,
                'sslverify'   => ($env !== 'local'),
                'headers'     => $envelope['headers'],
                'body'        => $envelope['raw_body'],
            ]);
        } finally {
            if ($loopback_cb !== null) {
                remove_filter('http_request_host_is_external', $loopback_cb, 10);
            }
            if ($port_cb !== null) {
                remove_filter('http_allowed_safe_ports', $port_cb, 10);
            }
        }

        if (!is_wp_error($response)) {
            $code = (int) wp_remote_retrieve_response_code($response);
            if ($code >= 200 && $code < 300) {
                update_post_meta($post_id, '_vf_lead_catchie_sync_status', 'synced');
                update_post_meta($post_id, '_vf_lead_catchie_synced_at', gmdate('Y-m-d\TH:i:s\Z'));
                update_post_meta($post_id, '_vf_lead_catchie_next_retry_at', 0);
                update_post_meta($post_id, '_vf_lead_catchie_last_error', '');
                return [
                    'status'          => 'synced',
                    'http_code'       => $code,
                    'delivery_id'     => $delivery_id,
                    'idempotency_key' => $envelope['idempotency_key'],
                ];
            }

            if (in_array($code, [400, 401, 403, 409, 422], true)) {
                $err = vfvp_sanitize_webhook_error("HTTP {$code}", $settings);
                update_post_meta($post_id, '_vf_lead_catchie_sync_status', 'failed');
                update_post_meta($post_id, '_vf_lead_catchie_next_retry_at', 0);
                update_post_meta($post_id, '_vf_lead_catchie_last_error', $err);
                return [
                    'status'      => 'failed',
                    'http_code'   => $code,
                    'delivery_id' => $delivery_id,
                    'error'       => $err,
                ];
            }

            $err_raw = "HTTP {$code}";
        } else {
            $code    = 0;
            $err_raw = $response->get_error_message();
        }

        $safe_err    = vfvp_sanitize_webhook_error($err_raw, $settings);
        $retry_count = (int) get_post_meta($post_id, '_vf_lead_catchie_retry_count', true);
        $next_retry  = $retry_count + 1;

        if ($next_retry > VFVP_LEAD_WEBHOOK_MAX_RETRIES) {
            update_post_meta($post_id, '_vf_lead_catchie_sync_status', 'failed');
            update_post_meta($post_id, '_vf_lead_catchie_next_retry_at', 0);
            update_post_meta($post_id, '_vf_lead_catchie_last_error', $safe_err);
            return [
                'status'      => 'failed',
                'http_code'   => $code,
                'retry_count' => $retry_count,
                'delivery_id' => $delivery_id,
                'error'       => $safe_err,
            ];
        }

        $backoffs = VFVP_LEAD_WEBHOOK_BACKOFF_SECONDS;
        $delay    = (int) ($backoffs[$next_retry - 1] ?? 3600);
        if (!is_wp_error($response) && $code === 429) {
            $retry_after = vfvp_parse_retry_after_seconds(wp_remote_retrieve_header($response, 'retry-after'));
            if ($retry_after > 0) {
                $delay = max($delay, $retry_after);
            }
        }

        $next_retry_at = time() + $delay;
        update_post_meta($post_id, '_vf_lead_catchie_sync_status', 'pending');
        update_post_meta($post_id, '_vf_lead_catchie_retry_count', $next_retry);
        update_post_meta($post_id, '_vf_lead_catchie_next_retry_at', $next_retry_at);
        update_post_meta($post_id, '_vf_lead_catchie_last_error', $safe_err);

        wp_schedule_single_event($next_retry_at, VFVP_LEAD_WEBHOOK_CRON_HOOK, [$post_id, $next_retry]);

        return [
            'status'        => 'pending',
            'http_code'     => $code,
            'retry_count'   => $next_retry,
            'next_retry_at' => $next_retry_at,
            'delivery_id'   => $delivery_id,
            'error'         => $safe_err,
        ];
    } finally {
        vfvp_release_lead_webhook_lease($post_id);
    }
}

function vfvp_queue_lead_webhook_for_shutdown(int $post_id): void {
    global $vfvp_shutdown_lead_webhook_queue;
    if (!is_array($vfvp_shutdown_lead_webhook_queue)) {
        $vfvp_shutdown_lead_webhook_queue = [];
    }
    if ($post_id > 0 && !in_array($post_id, $vfvp_shutdown_lead_webhook_queue, true)) {
        $vfvp_shutdown_lead_webhook_queue[] = $post_id;
    }
}

function vfvp_flush_shutdown_lead_webhooks(): void {
    global $vfvp_shutdown_lead_webhook_queue;
    if (empty($vfvp_shutdown_lead_webhook_queue) || !is_array($vfvp_shutdown_lead_webhook_queue)) {
        return;
    }
    $queue = $vfvp_shutdown_lead_webhook_queue;
    $vfvp_shutdown_lead_webhook_queue = [];

    if (PHP_SAPI !== 'cli' && function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    }

    foreach ($queue as $post_id) {
        vfvp_dispatch_lead_webhook((int) $post_id, 2.5);
    }
}
add_action('shutdown', 'vfvp_flush_shutdown_lead_webhooks', 999);

add_action(VFVP_LEAD_WEBHOOK_CRON_HOOK, static function ($post_id, $attempt = 0) {
    vfvp_dispatch_lead_webhook((int) $post_id, 5.0);
}, 10, 2);

/**
 * Worker quét các job pending đến hạn (chạy độc lập qua system cron / WP-CLI ngay cả khi DISABLE_WP_CRON = true).
 */
function vfvp_process_due_lead_webhooks(int $limit = 20): array {
    $limit = max(1, min(100, $limit));
    $now   = time();

    $due_ids = get_posts([
        'post_type'      => VFVP_LEAD_POST_TYPE,
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'fields'         => 'ids',
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => [
            'relation' => 'AND',
            [
                'key'     => '_vf_lead_catchie_sync_status',
                'value'   => 'pending',
                'compare' => '=',
            ],
            [
                'relation' => 'OR',
                [
                    'key'     => '_vf_lead_catchie_next_retry_at',
                    'value'   => $now,
                    'type'    => 'NUMERIC',
                    'compare' => '<=',
                ],
                [
                    'key'     => '_vf_lead_catchie_next_retry_at',
                    'compare' => 'NOT EXISTS',
                ],
            ],
        ],
    ]);

    $summary = [
        'processed' => 0,
        'synced'    => 0,
        'pending'   => 0,
        'failed'    => 0,
        'locked'    => 0,
        'skipped'   => 0,
    ];

    foreach ($due_ids as $pid) {
        $res = vfvp_dispatch_lead_webhook((int) $pid, 5.0);
        $summary['processed']++;
        $st = (string) ($res['status'] ?? 'skipped');
        if (isset($summary[$st])) {
            $summary[$st]++;
        }
    }

    return $summary;
}

/**
 * Ghi nhận 1 Lead vào CRM nội bộ và xếp hàng gửi Webhook Catchie ở shutdown.
 */
function vfvp_record_lead(array $data): int {
    $statuses = vfvp_lead_statuses();
    $source_key = sanitize_key((string) ($data['source'] ?? 'api'));
    $name = sanitize_text_field((string) ($data['name'] ?? 'Khách hàng'));
    $phone = sanitize_text_field((string) ($data['phone'] ?? ''));
    $email = sanitize_email((string) ($data['email'] ?? ''));
    $car_model = sanitize_text_field((string) ($data['car_model'] ?? ''));
    $note = sanitize_textarea_field((string) ($data['note'] ?? ''));
    $status = isset($statuses[$data['status'] ?? '']) ? (string) $data['status'] : 'new';
    $utm = is_array($data['utm'] ?? null) ? vfvp_sanitize_utm_array($data['utm']) : vfvp_extract_request_utm();

    $title = trim($name . ($phone !== '' ? ' - ' . $phone : '') . ($car_model !== '' ? ' (' . $car_model . ')' : ''));
    if ($title === '') {
        $title = 'Lead #' . gmdate('Ymd-His');
    }

    $post_id = wp_insert_post([
        'post_type'   => VFVP_LEAD_POST_TYPE,
        'post_status' => 'publish',
        'post_title'  => $title,
    ]);

    if (is_wp_error($post_id) || !$post_id) {
        return 0;
    }

    $settings       = function_exists('vfvp_get_dealer_settings') ? vfvp_get_dealer_settings() : [];
    $tenant_id      = sanitize_title((string) ($settings['tenant_id'] ?? 'vinfast-minh-ngan'));
    if ($tenant_id === '') {
        $tenant_id = 'vinfast-minh-ngan';
    }
    $webhook_url    = trim((string) ($settings['catchie_webhook_url'] ?? ''));
    $webhook_secret = trim((string) ($settings['catchie_webhook_secret'] ?? ''));
    $should_queue   = (!defined('VFVP_DISABLE_WEBHOOKS') || !VFVP_DISABLE_WEBHOOKS) && $webhook_url !== '' && $webhook_secret !== '';

    $meta = [
        '_vf_lead_source'                  => $source_key,
        '_vf_lead_name'                    => $name,
        '_vf_lead_phone'                   => $phone,
        '_vf_lead_email'                   => $email,
        '_vf_lead_car_model'               => $car_model,
        '_vf_lead_note'                    => $note,
        '_vf_lead_status'                  => $status,
        '_vf_lead_utm'                     => wp_json_encode($utm),
        '_vf_lead_idempotency_key'         => $tenant_id . ':' . (int) $post_id,
        '_vf_lead_catchie_sync_status'     => $should_queue ? 'pending' : 'skipped',
        '_vf_lead_catchie_retry_count'     => 0,
        '_vf_lead_catchie_next_retry_at'   => 0,
        '_vf_lead_catchie_locked_until'    => '0',
        '_vf_lead_catchie_last_error'      => '',
        '_vf_lead_catchie_last_delivery_id'=> '',
        '_vf_lead_catchie_synced_at'       => '',
    ];
    foreach ($meta as $k => $v) {
        update_post_meta($post_id, $k, $v);
    }

    if ($should_queue) {
        vfvp_queue_lead_webhook_for_shutdown((int) $post_id);
    }

    return (int) $post_id;
}

/**
 * Tự động lưu Lead vào CRM từ submission Contact Form 7 (dùng chung cho cả mail_sent và fallback mail_failed).
 */
function vfvp_record_lead_from_cf7($contact_form): int {
    static $recorded_request = false;
    if ($recorded_request || !class_exists('WPCF7_Submission')) {
        return 0;
    }
    $submission = WPCF7_Submission::get_instance();
    if (!$submission) {
        return 0;
    }
    $posted = $submission->get_posted_data();
    if (!is_array($posted)) {
        return 0;
    }

    $title_lower = mb_strtolower((string) $contact_form->title(), 'UTF-8');
    $source = 'quote';
    if (mb_strpos($title_lower, 'lái thử') !== false) {
        $source = 'test_drive';
    } elseif (mb_strpos($title_lower, 'phụ kiện') !== false) {
        $source = 'accessory';
    }

    $first_str = static function ($val): string {
        if (is_array($val)) {
            $val = reset($val);
        }
        return is_string($val) ? trim($val) : '';
    };

    $car_label = $first_str($posted['car-model'] ?? '');
    if (preg_match('/^product-(\d+)$/', $car_label, $m)) {
        $p = get_post((int) $m[1]);
        if ($p) {
            $car_label = $p->post_title;
        }
    }
    if ($source === 'accessory') {
        $acc_name = $first_str($posted['accessory-name'] ?? '');
        if ($acc_name !== '') {
            $car_label = trim($acc_name . ($car_label !== '' ? ' (' . $car_label . ')' : ''));
        }
    }

    $recorded_request = true;
    return vfvp_record_lead([
        'source'    => $source,
        'name'      => $first_str($posted['your-name'] ?? ($posted['fullname'] ?? '')),
        'phone'     => $first_str($posted['your-tel'] ?? ($posted['phone'] ?? '')),
        'email'     => $first_str($posted['your-email'] ?? ($posted['email'] ?? '')),
        'car_model' => $car_label,
        'note'      => $first_str($posted['your-message'] ?? ''),
    ]);
}

add_action('wpcf7_mail_sent', static function ($contact_form) {
    $lead_id = vfvp_record_lead_from_cf7($contact_form);
    if ($lead_id > 0) {
        $GLOBALS['vfvp_cf7_crm_saved_ok'] = true;
    }
});

add_action('wpcf7_mail_failed', static function ($contact_form) {
    $lead_id = vfvp_record_lead_from_cf7($contact_form);
    if ($lead_id > 0) {
        $GLOBALS['vfvp_cf7_crm_saved_ok'] = true;
    }
});

add_filter('wpcf7_ajax_json_echo', static function ($response, $result) {
    if (!is_array($response)) {
        return $response;
    }
    if (($response['status'] ?? '') === 'mail_failed' && !empty($GLOBALS['vfvp_cf7_crm_saved_ok'])) {
        $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : [];
        $dealer_name = trim((string) ($dealer['name'] ?? 'Showroom VinFast'));
        $response['status'] = 'mail_sent';
        $response['message'] = 'Đăng ký thành công! Tư vấn viên ' . $dealer_name . ' đã tiếp nhận yêu cầu và sẽ liên hệ với Quý khách trong ít phút.';
    }
    return $response;
}, 10, 2);

/**
 * Hiển thị cột CRM & Nút xuất CSV trong WP Admin.
 */
add_filter('manage_' . VFVP_LEAD_POST_TYPE . '_posts_columns', static function (array $cols) {
    return [
        'cb'              => $cols['cb'] ?? '<input type="checkbox" />',
        'title'           => 'Khách hàng',
        'vf_phone'        => 'Số điện thoại',
        'vf_car'          => 'Dòng xe / Nhu cầu',
        'vf_source'       => 'Nguồn',
        'vf_utm'          => 'UTM / Chiến dịch',
        'vf_status'       => 'Trạng thái CRM',
        'vf_catchie_sync' => 'Đồng bộ Catchie',
        'date'            => 'Thời gian',
    ];
});

add_action('manage_' . VFVP_LEAD_POST_TYPE . '_posts_custom_column', static function ($col, $post_id) {
    $sources = vfvp_lead_sources();
    $statuses = vfvp_lead_statuses();
    switch ($col) {
        case 'vf_phone':
            $ph = (string) get_post_meta($post_id, '_vf_lead_phone', true);
            echo $ph !== '' ? '<a href="tel:' . esc_attr($ph) . '"><strong>' . esc_html($ph) . '</strong></a>' : '—';
            break;
        case 'vf_car':
            echo esc_html((string) get_post_meta($post_id, '_vf_lead_car_model', true) ?: '—');
            break;
        case 'vf_source':
            $src = (string) get_post_meta($post_id, '_vf_lead_source', true);
            echo esc_html($sources[$src] ?? $src);
            break;
        case 'vf_utm':
            $utm = json_decode((string) get_post_meta($post_id, '_vf_lead_utm', true), true);
            $parts = is_array($utm) ? array_filter([
                $utm['utm_source'] ?? '',
                $utm['utm_campaign'] ?? '',
            ]) : [];
            echo $parts ? esc_html(implode(' / ', $parts)) : '<span style="color:#94a3b8;">Trực tiếp</span>';
            break;
        case 'vf_status':
            $st = (string) (get_post_meta($post_id, '_vf_lead_status', true) ?: 'new');
            echo '<span style="font-weight:600;">' . esc_html($statuses[$st] ?? $st) . '</span>';
            break;
        case 'vf_catchie_sync':
            $sync_st = (string) (get_post_meta($post_id, '_vf_lead_catchie_sync_status', true) ?: 'skipped');
            $retries = (int) get_post_meta($post_id, '_vf_lead_catchie_retry_count', true);
            $last_err = (string) get_post_meta($post_id, '_vf_lead_catchie_last_error', true);
            $badge_colors = [
                'synced'  => '#15803d',
                'pending' => '#b45309',
                'failed'  => '#b91c1c',
                'skipped' => '#64748b',
            ];
            $color = $badge_colors[$sync_st] ?? '#475569';
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;background:' . esc_attr($color) . ';color:#fff;font-size:11px;font-weight:600;">' . esc_html(strtoupper($sync_st)) . '</span>';
            if ($retries > 0) {
                echo ' <small>(' . esc_html((string) $retries) . ' retry)</small>';
            }
            if ($last_err !== '' && in_array($sync_st, ['pending', 'failed'], true)) {
                echo '<br><small style="color:#991b1b;">' . esc_html(mb_substr($last_err, 0, 80, 'UTF-8')) . '</small>';
            }
            if ($sync_st !== 'synced' && current_user_can('manage_options')) {
                $resend_url = wp_nonce_url(
                    admin_url('admin-post.php?action=vfvp_resend_lead_webhook&lead_id=' . (int) $post_id),
                    'vfvp_resend_lead_webhook_' . (int) $post_id
                );
                echo '<div style="margin-top:4px;"><a class="button button-small" href="' . esc_url($resend_url) . '">Gửi lại Catchie</a></div>';
            }
            break;
    }
}, 10, 2);

add_action('add_meta_boxes_' . VFVP_LEAD_POST_TYPE, static function () {
    add_meta_box('vf_lead_details', 'Thông tin chi tiết & Trạng thái chăm sóc', static function ($post) {
        wp_nonce_field('vfvp_save_lead_meta', 'vfvp_lead_meta_nonce');
        $statuses = vfvp_lead_statuses();
        $sources = vfvp_lead_sources();
        $cur_status = (string) (get_post_meta($post->ID, '_vf_lead_status', true) ?: 'new');
        $utm = json_decode((string) get_post_meta($post->ID, '_vf_lead_utm', true), true);
        $sync_st = (string) (get_post_meta($post->ID, '_vf_lead_catchie_sync_status', true) ?: 'skipped');
        $idem_key = (string) get_post_meta($post->ID, '_vf_lead_idempotency_key', true);
        $deliv_id = (string) get_post_meta($post->ID, '_vf_lead_catchie_last_delivery_id', true);
        $synced_at = (string) get_post_meta($post->ID, '_vf_lead_catchie_synced_at', true);
        $retries = (int) get_post_meta($post->ID, '_vf_lead_catchie_retry_count', true);
        $last_err = (string) get_post_meta($post->ID, '_vf_lead_catchie_last_error', true);
        $manual_at = (string) get_post_meta($post->ID, '_vf_lead_catchie_manual_resend_at', true);
        ?>
        <table class="form-table">
          <tr><th>Họ tên:</th><td><?php echo esc_html((string) get_post_meta($post->ID, '_vf_lead_name', true)); ?></td></tr>
          <tr><th>SĐT:</th><td><strong><?php echo esc_html((string) get_post_meta($post->ID, '_vf_lead_phone', true)); ?></strong></td></tr>
          <tr><th>Email:</th><td><?php echo esc_html((string) get_post_meta($post->ID, '_vf_lead_email', true) ?: '—'); ?></td></tr>
          <tr><th>Dòng xe:</th><td><?php echo esc_html((string) get_post_meta($post->ID, '_vf_lead_car_model', true) ?: '—'); ?></td></tr>
          <tr><th>Nguồn:</th><td><?php $src = (string) get_post_meta($post->ID, '_vf_lead_source', true); echo esc_html($sources[$src] ?? $src); ?></td></tr>
          <tr><th>Ghi chú:</th><td><?php echo nl2br(esc_html((string) get_post_meta($post->ID, '_vf_lead_note', true) ?: '—')); ?></td></tr>
          <tr><th>UTM / Landing:</th><td><code><?php echo esc_html(wp_json_encode($utm ?: [])); ?></code></td></tr>
          <tr>
            <th><label for="vf_lead_status">Trạng thái CRM:</label></th>
            <td>
              <select name="vf_lead_status" id="vf_lead_status">
                <?php foreach ($statuses as $k => $lbl) : ?>
                  <option value="<?php echo esc_attr($k); ?>" <?php selected($k, $cur_status); ?>><?php echo esc_html($lbl); ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
          <tr>
            <th>Đồng bộ Catchie:</th>
            <td>
              <strong><?php echo esc_html(strtoupper($sync_st)); ?></strong>
              <?php if ($retries > 0) : ?> | Retry: <?php echo esc_html((string) $retries); ?><?php endif; ?>
              <?php if ($idem_key !== '') : ?><br>Idempotency Key: <code><?php echo esc_html($idem_key); ?></code><?php endif; ?>
              <?php if ($deliv_id !== '') : ?><br>Delivery ID gần nhất: <code><?php echo esc_html($deliv_id); ?></code><?php endif; ?>
              <?php if ($synced_at !== '') : ?><br>Synced At (UTC): <code><?php echo esc_html($synced_at); ?></code><?php endif; ?>
              <?php if ($last_err !== '') : ?><br>Lỗi gần nhất: <span style="color:#b91c1c;"><?php echo esc_html($last_err); ?></span><?php endif; ?>
              <?php if ($manual_at !== '') : ?><br>Gửi lại thủ công lúc (UTC): <code><?php echo esc_html($manual_at); ?></code><?php endif; ?>
              <?php if ($sync_st !== 'synced' && current_user_can('manage_options')) : ?>
                <?php
                $resend_url = wp_nonce_url(
                    admin_url('admin-post.php?action=vfvp_resend_lead_webhook&lead_id=' . (int) $post->ID),
                    'vfvp_resend_lead_webhook_' . (int) $post->ID
                );
                ?>
                <div style="margin-top:8px;">
                  <a class="button button-secondary" href="<?php echo esc_url($resend_url); ?>">Gửi lại Catchie</a>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        </table>
        <?php
    }, VFVP_LEAD_POST_TYPE, 'normal', 'high');
});

add_action('admin_post_vfvp_resend_lead_webhook', static function () {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Không có quyền gửi lại webhook.', 'flatsome'));
    }
    $lead_id = isset($_GET['lead_id']) ? (int) $_GET['lead_id'] : 0;
    check_admin_referer('vfvp_resend_lead_webhook_' . $lead_id);

    if ($lead_id <= 0 || get_post_type($lead_id) !== VFVP_LEAD_POST_TYPE) {
        wp_die(esc_html__('Lead không hợp lệ.', 'flatsome'));
    }

    $user = wp_get_current_user();
    update_post_meta($lead_id, '_vf_lead_catchie_manual_resend_at', gmdate('Y-m-d\TH:i:s\Z'));
    update_post_meta($lead_id, '_vf_lead_catchie_manual_resend_by', sanitize_user((string) ($user->user_login ?? 'admin'), true));
    update_post_meta($lead_id, '_vf_lead_catchie_sync_status', 'pending');
    update_post_meta($lead_id, '_vf_lead_catchie_retry_count', 0);
    update_post_meta($lead_id, '_vf_lead_catchie_next_retry_at', 0);
    update_post_meta($lead_id, '_vf_lead_catchie_locked_until', '0');

    $res = vfvp_dispatch_lead_webhook($lead_id, 5.0);
    $redirect = wp_get_referer() ?: admin_url('edit.php?post_type=' . VFVP_LEAD_POST_TYPE);
    $redirect = add_query_arg('vfvp_catchie_resend', rawurlencode((string) ($res['status'] ?? 'done')), $redirect);
    wp_safe_redirect($redirect);
    exit;
});

add_action('admin_notices', static function () {
    global $typenow;
    if ($typenow !== VFVP_LEAD_POST_TYPE || empty($_GET['vfvp_catchie_resend'])) {
        return;
    }
    $status = sanitize_key((string) wp_unslash($_GET['vfvp_catchie_resend']));
    echo '<div class="notice notice-info is-dismissible"><p>Kết quả gửi lại Catchie Webhook: <strong>' . esc_html(strtoupper($status)) . '</strong></p></div>';
});

add_action('save_post_' . VFVP_LEAD_POST_TYPE, static function ($post_id) {
    if (!isset($_POST['vfvp_lead_meta_nonce']) || !wp_verify_nonce(wp_unslash((string) $_POST['vfvp_lead_meta_nonce']), 'vfvp_save_lead_meta')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $st = sanitize_key((string) ($_POST['vf_lead_status'] ?? 'new'));
    if (isset(vfvp_lead_statuses()[$st])) {
        update_post_meta($post_id, '_vf_lead_status', $st);
    }
});

add_action('manage_posts_extra_tablenav', static function ($which) {
    global $typenow;
    if ($which !== 'top' || $typenow !== VFVP_LEAD_POST_TYPE || !current_user_can('manage_options')) {
        return;
    }
    $url = wp_nonce_url(admin_url('admin-post.php?action=vfvp_export_leads_csv'), 'vfvp_export_leads_csv');
    echo '<div class="alignleft actions"><a href="' . esc_url($url) . '" class="button button-primary">Xuất CSV Leads</a></div>';
});

function vfvp_csv_safe_cell(string $val): string {
    $val = str_replace(["\r", "\n"], ' ', trim($val));
    if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t"], true)) {
        $val = "'" . $val;
    }
    return $val;
}

add_action('admin_post_vfvp_export_leads_csv', static function () {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Không có quyền xuất dữ liệu.', 'flatsome'));
    }
    check_admin_referer('vfvp_export_leads_csv');

    $leads = get_posts([
        'post_type'      => VFVP_LEAD_POST_TYPE,
        'post_status'    => 'publish',
        'posts_per_page' => 2000,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="vinfast-leads-' . gmdate('Ymd-His') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Thời gian', 'Họ tên', 'SĐT', 'Email', 'Dòng xe', 'Nguồn', 'Trạng thái', 'UTM Source', 'UTM Campaign', 'Ghi chú']);

    $statuses = vfvp_lead_statuses();
    $sources = vfvp_lead_sources();
    foreach ($leads as $l) {
        $utm = json_decode((string) get_post_meta($l->ID, '_vf_lead_utm', true), true) ?: [];
        $src = (string) get_post_meta($l->ID, '_vf_lead_source', true);
        $st  = (string) (get_post_meta($l->ID, '_vf_lead_status', true) ?: 'new');
        fputcsv($out, array_map('vfvp_csv_safe_cell', [
            (string) $l->ID,
            (string) $l->post_date,
            (string) get_post_meta($l->ID, '_vf_lead_name', true),
            (string) get_post_meta($l->ID, '_vf_lead_phone', true),
            (string) get_post_meta($l->ID, '_vf_lead_email', true),
            (string) get_post_meta($l->ID, '_vf_lead_car_model', true),
            (string) ($sources[$src] ?? $src),
            (string) ($statuses[$st] ?? $st),
            (string) ($utm['utm_source'] ?? ''),
            (string) ($utm['utm_campaign'] ?? ''),
            (string) get_post_meta($l->ID, '_vf_lead_note', true),
        ]));
    }
    fclose($out);
    exit;
});

/**
 * Bắt UTM từ URL, lưu cookie first-party 30 ngày (SameSite=Lax) & gán vào form khi submit.
 */
add_action('wp_footer', static function () {
    if (is_admin()) {
        return;
    }
    ?>
    <script>
    (function() {
      try {
        var qs = new URLSearchParams(window.location.search);
        var keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'];
        var readCookie = function(name) {
          var parts = document.cookie ? document.cookie.split('; ') : [];
          for (var i = 0; i < parts.length; i++) {
            var idx = parts[i].indexOf('=');
            if (idx > 0 && parts[i].slice(0, idx) === name) {
              return decodeURIComponent(parts[i].slice(idx + 1));
            }
          }
          return '';
        };
        var stored = {};
        try {
          var ck = readCookie('vf_utm_ctx');
          if (ck) stored = JSON.parse(ck) || {};
        } catch (e) {}
        if (!stored || typeof stored !== 'object' || Object.keys(stored).length === 0) {
          try { stored = JSON.parse(sessionStorage.getItem('vf_utm_ctx') || '{}') || {}; } catch (e) { stored = {}; }
        }
        var changed = false;
        keys.forEach(function(k) {
          var v = qs.get(k);
          if (v) { stored[k] = v.slice(0, 120); changed = true; }
        });
        if (!stored.referrer && document.referrer) {
          stored.referrer = document.referrer.slice(0, 120);
          changed = true;
        }
        if (changed) {
          var serialized = JSON.stringify(stored);
          try { sessionStorage.setItem('vf_utm_ctx', serialized); } catch (e) {}
          try {
            var cookieStr = 'vf_utm_ctx=' + encodeURIComponent(serialized) + '; max-age=2592000; path=/; SameSite=Lax';
            if (window.location.protocol === 'https:') cookieStr += '; Secure';
            document.cookie = cookieStr;
          } catch (e) {}
        }
        window.vfGetUtmContext = function() {
          return Object.assign({ landing_page: window.location.href }, stored);
        };
        document.addEventListener('submit', function(e) {
          var form = e.target;
          if (!form || form.tagName !== 'FORM') return;
          var fields = { vf_utm_json: JSON.stringify(stored), vf_landing_page: window.location.href };
          Object.keys(fields).forEach(function(name) {
            var input = form.querySelector('input[name="' + name + '"]');
            if (!input) {
              input = document.createElement('input');
              input.type = 'hidden';
              input.name = name;
              form.appendChild(input);
            }
            input.value = fields[name];
          });
        }, true);
      } catch (err) {}
    })();
    </script>
    <?php
}, 99);
