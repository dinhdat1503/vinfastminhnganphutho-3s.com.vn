<?php
/**
 * [SUITE 05] Kiểm thử Bảo mật Lead Webhook, Dealer Settings, HMAC-SHA256, SSRF, Queue & Nguồn Lead Minh Ngân:
 * - Có Production Guard bắt buộc (chỉ chạy trên Local :10011).
 * - Dọn sạch toàn bộ fixture Lead, WP-Cron schedule & option trong finally.
 */

declare(strict_types=1);

$wp_load = dirname(__DIR__, 4) . '/wp-load.php';
if (!file_exists($wp_load)) {
    fwrite(STDERR, "Không tìm thấy wp-load.php tại: $wp_load\n");
    exit(1);
}
require_once $wp_load;
require_once __DIR__ . '/_production-guard.php';

$pass = 0;
$fail = 0;

$check = static function (bool $cond, string $msg) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo "PASS: {$msg}\n";
    } else {
        $fail++;
        echo "FAIL: {$msg}\n";
    }
};

$independent_verify_hmac = static function (array $headers, string $raw_body, string $secret): bool {
    $norm = [];
    foreach ($headers as $k => $v) {
        $norm[strtolower((string) $k)] = (string) $v;
    }
    $ver = $norm['x-catchie-signature-version'] ?? '';
    $ts  = $norm['x-catchie-timestamp'] ?? '';
    $ten = $norm['x-catchie-tenant'] ?? '';
    $did = $norm['x-catchie-delivery-id'] ?? '';
    $sig = $norm['x-catchie-signature'] ?? '';
    if ($ver !== 'v1' || $ts === '' || $ten === '' || $did === '' || strpos($sig, 'sha256=') !== 0) {
        return false;
    }
    $canonical = "v1\n{$ts}\n{$ten}\n{$did}\n{$raw_body}";
    $expected  = 'sha256=' . hash_hmac('sha256', $canonical, $secret);
    return hash_equals($expected, $sig);
};

echo "=== [SUITE 05] KIỂM THỬ LEAD WEBHOOK SECURITY, HMAC, SSRF, RETRY & NGUỒN LEAD MINH NGÂN ===\n";

$orig_sentinel = '__MN05_ABSENT__';
$orig_settings = get_option(VFVP_DEALER_SETTINGS_OPTION, $orig_sentinel);
$created_leads = [];
$mock_handler  = null;

$test_secret   = 'mn05_webhook_secret_' . bin2hex(random_bytes(16));
$test_api_tok  = 'mn05_api_token_' . bin2hex(random_bytes(16));
$test_tenant   = 'vinfast-minh-ngan';
$local_hook    = 'http://127.0.0.1:8787/api/webhooks/vinfast-lead';

$register_http_mock = static function (callable $fn) use (&$mock_handler): void {
    if ($mock_handler !== null) {
        remove_filter('pre_http_request', $mock_handler, 10);
    }
    $mock_handler = $fn;
    add_filter('pre_http_request', $mock_handler, 10, 3);
};

try {
    // Case 01: Lưu Lead trước; thiếu catchie_webhook_secret => skipped
    update_option(VFVP_DEALER_SETTINGS_OPTION, [
        'tenant_id'              => $test_tenant,
        'name'                   => 'VinFast Minh Ngân Phú Thọ 3S',
        'phone'                  => '0981 33 55 22',
        'catchie_api_token'      => $test_api_tok,
        'catchie_webhook_url'    => $local_hook,
        'catchie_webhook_secret' => '',
    ], true);
    vfvp_clear_dealer_settings_cache();

    $lead_skip = vfvp_record_lead([
        'source'    => 'quote',
        'name'      => 'Nguyen Van Skip MN',
        'phone'     => '0901112233',
        'car_model' => 'VinFast VF 7',
        'status'    => 'contacted',
    ]);
    $created_leads[] = $lead_skip;
    $check(
        $lead_skip > 0
        && get_post_type($lead_skip) === VFVP_LEAD_POST_TYPE
        && get_post_meta($lead_skip, '_vf_lead_catchie_sync_status', true) === 'skipped'
        && get_post_meta($lead_skip, '_vf_lead_status', true) === 'contacted',
        'Case 01: Lead lưu DB trước; thiếu catchie_webhook_secret => sync_status = skipped & status contacted'
    );

    // Cấu hình đủ URL + Secret
    update_option(VFVP_DEALER_SETTINGS_OPTION, [
        'tenant_id'              => $test_tenant,
        'name'                   => 'VinFast Minh Ngân Phú Thọ 3S',
        'phone'                  => '0981 33 55 22',
        'catchie_api_token'      => $test_api_tok,
        'catchie_webhook_url'    => $local_hook,
        'catchie_webhook_secret' => $test_secret,
    ], true);
    vfvp_clear_dealer_settings_cache();

    // Case 01b: Admin UI cả 2 secret dùng type="password" value="" placeholder masked ****xxxx; để trống giữ nguyên giá trị cũ
    if (function_exists('vfvp_render_dealer_settings_page')) {
        require_once ABSPATH . 'wp-admin/includes/template.php';
        require_once ABSPATH . 'wp-admin/includes/user.php';
        $admin_uid = wp_create_user('mn05_admin_' . wp_rand(1000, 9999), wp_generate_password(24), 'mn05_adm_' . wp_rand(1000, 9999) . '@example.com');
        $orig_uid  = get_current_user_id();
        $orig_req  = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $orig_post = $_POST;
        if (is_int($admin_uid) && $admin_uid > 0) {
            try {
                (new WP_User($admin_uid))->set_role('administrator');
                wp_set_current_user($admin_uid);

                ob_start();
                vfvp_render_dealer_settings_page();
                $admin_html = (string) ob_get_clean();

                // Giả lập POST lưu form với 2 trường secret để trống -> giữ nguyên giá trị cũ
                $_SERVER['REQUEST_METHOD'] = 'POST';
                $_POST = [
                    'vfvp_dealer_settings_nonce' => wp_create_nonce('vfvp_save_dealer_settings'),
                    'tenant_id'                  => $test_tenant,
                    'dealer_name'                => 'VinFast Minh Ngân Phú Thọ 3S',
                    'dealer_phone'               => '0981 33 55 22',
                    'zalo_url'                   => 'https://zalo.me/0981335522',
                    'dealer_address'             => 'Việt Trì, Phú Thọ',
                    'maps_url'                   => 'https://maps.google.com/?q=vinfast',
                    'email_1'                    => 'a@example.com',
                    'email_2'                    => 'b@example.com',
                    'contact_email'              => 'c@example.com',
                    'catchie_api_token'          => '',
                    'catchie_webhook_url'        => $local_hook,
                    'catchie_webhook_secret'     => '',
                ];
                $_REQUEST['vfvp_dealer_settings_nonce'] = $_POST['vfvp_dealer_settings_nonce'];
                ob_start();
                vfvp_render_dealer_settings_page();
                ob_end_clean();

                $after_empty_save = vfvp_get_dealer_settings(true);

                $check(
                    strpos($admin_html, 'id="catchie_api_token" type="password"') !== false
                    && strpos($admin_html, 'id="catchie_webhook_secret" type="password"') !== false
                    && strpos($admin_html, 'value=""') !== false
                    && strpos($admin_html, $test_api_tok) === false
                    && strpos($admin_html, $test_secret) === false
                    && strpos($admin_html, '****' . substr($test_api_tok, -4)) !== false
                    && strpos($admin_html, '****' . substr($test_secret, -4)) !== false
                    && ($after_empty_save['catchie_api_token'] ?? '') === $test_api_tok
                    && ($after_empty_save['catchie_webhook_secret'] ?? '') === $test_secret,
                    'Case 01b: Admin UI cả 2 secret dùng type="password" value="" masked ****xxxx và lưu để trống giữ nguyên giá trị cũ'
                );
            } finally {
                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                $_SERVER['REQUEST_METHOD'] = $orig_req;
                $_POST = $orig_post;
                unset($_REQUEST['vfvp_dealer_settings_nonce']);
                wp_set_current_user($orig_uid);
                wp_delete_user($admin_uid);
            }
        }
    }

    // Khôi phục lại settings fixture chuẩn sau test Admin POST
    update_option(VFVP_DEALER_SETTINGS_OPTION, [
        'tenant_id'              => $test_tenant,
        'name'                   => 'VinFast Minh Ngân Phú Thọ 3S',
        'phone'                  => '0981 33 55 22',
        'catchie_api_token'      => $test_api_tok,
        'catchie_webhook_url'    => $local_hook,
        'catchie_webhook_secret' => $test_secret,
    ], true);
    vfvp_clear_dealer_settings_cache();

    // Case 02 + 03 + 04: HMAC-SHA256 5 dòng + 6 headers (tenant_id=vinfast-minh-ngan) & 200 OK
    $lead_ok = vfvp_record_lead([
        'source'    => 'footer_service',
        'name'      => 'Tran Thi HMAC MN',
        'phone'     => '0912345678',
        'email'     => 'hmac@example.com',
        'car_model' => 'VinFast VF 5 Plus',
        'note'      => 'Tu van tra gop',
        'utm'       => ['utm_source' => 'google', 'utm_campaign' => 'mn_vf5_2026'],
    ]);
    $created_leads[] = $lead_ok;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];

    $captured_req = null;
    $register_http_mock(static function ($preempt, $args, $url) use (&$captured_req) {
        $captured_req = ['url' => $url, 'args' => $args];
        return [
            'headers'  => [],
            'body'     => '{"ok":true}',
            'response' => ['code' => 200, 'message' => 'OK'],
        ];
    });

    $res_ok = vfvp_dispatch_lead_webhook($lead_ok, 2.5);
    $hdrs   = (array) ($captured_req['args']['headers'] ?? []);
    $body   = (string) ($captured_req['args']['body'] ?? '');
    $dec    = json_decode($body, true);

    $check(
        $independent_verify_hmac($hdrs, $body, $test_secret)
        && !$independent_verify_hmac($hdrs, $body, 'wrong_secret_000000000000')
        && !$independent_verify_hmac($hdrs, $body . ' ', $test_secret),
        'Case 02: HMAC-SHA256 5 dòng chuẩn (đúng secret PASS, sai secret FAIL, sửa 1 ký tự body FAIL)'
    );

    $uuid_re = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
    $expected_idem = $test_tenant . ':' . $lead_ok;
    $has_6_headers = (($hdrs['Content-Type'] ?? '') === 'application/json; charset=utf-8')
        && (($hdrs['X-Catchie-Signature-Version'] ?? '') === 'v1')
        && (($hdrs['X-Catchie-Tenant'] ?? '') === 'vinfast-minh-ngan')
        && ctype_digit((string) ($hdrs['X-Catchie-Timestamp'] ?? ''))
        && preg_match($uuid_re, (string) ($hdrs['X-Catchie-Delivery-Id'] ?? '')) === 1
        && strpos((string) ($hdrs['X-Catchie-Signature'] ?? ''), 'sha256=') === 0;
    $check(
        $has_6_headers
        && is_array($dec)
        && ($dec['event'] ?? '') === 'lead.created'
        && ($dec['idempotency_key'] ?? '') === $expected_idem
        && ($dec['tenant_id'] ?? '') === 'vinfast-minh-ngan'
        && (int) ($dec['lead_id'] ?? 0) === $lead_ok,
        'Case 03: Đủ 6 headers bắt buộc (tenant_id=vinfast-minh-ngan), UUID v4 delivery_id & idempotency_key'
    );

    $check(
        ($res_ok['status'] ?? '') === 'synced'
        && get_post_meta($lead_ok, '_vf_lead_catchie_sync_status', true) === 'synced'
        && get_post_meta($lead_ok, '_vf_lead_catchie_synced_at', true) !== '',
        'Case 04a: HTTP 200 OK chuyển sync_status = synced'
    );

    // Case 04b: 200 {"deduplicated":true}
    $lead_dedup = vfvp_record_lead(['source' => 'quote', 'name' => 'Dedup Lead MN', 'phone' => '0902223344']);
    $created_leads[] = $lead_dedup;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    $register_http_mock(static fn($preempt, $args, $url) => [
        'headers' => [], 'body' => '{"deduplicated":true}', 'response' => ['code' => 200, 'message' => 'OK'],
    ]);
    $res_dedup = vfvp_dispatch_lead_webhook($lead_dedup, 2.5);
    $check(($res_dedup['status'] ?? '') === 'synced', 'Case 04b: HTTP 200 {"deduplicated":true} chuyển sync_status = synced');

    // Case 05 + 06 + 07: Retry backoff [30,120,600,1800,3600], 429 Retry-After, new delivery_id, >5 retries => failed
    $lead_retry = vfvp_record_lead(['source' => 'test_drive', 'name' => 'Retry Lead MN', 'phone' => '0903334455']);
    $created_leads[] = $lead_retry;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];

    $delivery_ids = [];
    $idem_keys    = [];
    $responses    = [
        ['headers' => [], 'body' => 'err500', 'response' => ['code' => 500, 'message' => 'Internal Server Error']],
        ['headers' => [], 'body' => 'err503', 'response' => ['code' => 503, 'message' => 'Service Unavailable']],
        new WP_Error('http_request_failed', 'cURL error 28: timed out with ' . $test_secret),
        ['headers' => ['retry-after' => '2400'], 'body' => 'rate_limited', 'response' => ['code' => 429, 'message' => 'Too Many Requests']],
        ['headers' => [], 'body' => 'err502', 'response' => ['code' => 502, 'message' => 'Bad Gateway']],
        ['headers' => [], 'body' => 'err500_final', 'response' => ['code' => 500, 'message' => 'Internal Server Error']],
    ];
    $attempt_idx = 0;
    $register_http_mock(static function ($preempt, $args, $url) use (&$responses, &$attempt_idx, &$delivery_ids, &$idem_keys) {
        $hdrs = (array) ($args['headers'] ?? []);
        $delivery_ids[] = (string) ($hdrs['X-Catchie-Delivery-Id'] ?? '');
        $b = json_decode((string) ($args['body'] ?? ''), true);
        $idem_keys[] = (string) ($b['idempotency_key'] ?? '');
        $resp = $responses[$attempt_idx] ?? $responses[0];
        $attempt_idx++;
        return $resp;
    });

    $expected_delays = [30, 120, 600, 2400, 3600];
    $backoff_ok = true;
    $cron_ok    = true;
    for ($i = 1; $i <= 5; $i++) {
        $t0 = time();
        $rr = vfvp_dispatch_lead_webhook($lead_retry, 5.0);
        $sched = wp_next_scheduled(VFVP_LEAD_WEBHOOK_CRON_HOOK, [$lead_retry, $i]);
        $actual_delay = (int) ($rr['next_retry_at'] ?? 0) - $t0;
        if (
            ($rr['status'] ?? '') !== 'pending'
            || (int) get_post_meta($lead_retry, '_vf_lead_catchie_retry_count', true) !== $i
            || $actual_delay < ($expected_delays[$i - 1] - 2)
            || $actual_delay > ($expected_delays[$i - 1] + 5)
        ) {
            $backoff_ok = false;
        }
        if ($sched === false) {
            $cron_ok = false;
        }
    }
    $check($backoff_ok && $cron_ok, 'Case 05: 500/503/timeout/429 Retry-After lên lịch backoff [30,120,600,1800/2400,3600] với args [$post_id, $next_retry]');

    $check(
        count(array_unique(array_filter($delivery_ids))) === 5
        && count(array_unique(array_filter($idem_keys))) === 1
        && ($idem_keys[0] ?? '') === ($test_tenant . ':' . $lead_retry),
        'Case 06: Mỗi lần retry sinh delivery_id mới (5/5 duy nhất) và giữ nguyên idempotency_key'
    );

    $rr_final = vfvp_dispatch_lead_webhook($lead_retry, 5.0);
    $check(
        ($rr_final['status'] ?? '') === 'failed'
        && get_post_meta($lead_retry, '_vf_lead_catchie_sync_status', true) === 'failed'
        && (int) get_post_meta($lead_retry, '_vf_lead_catchie_next_retry_at', true) === 0,
        'Case 07: Quá 5 lần retry chuyển sang failed và dừng lên lịch'
    );

    $err_saved = (string) get_post_meta($lead_retry, '_vf_lead_catchie_last_error', true);
    $no_secret_in_err = (strpos($err_saved, $test_secret) === false && strpos($err_saved, $test_api_tok) === false);

    // Case 08: 400/401/403/409/422 -> failed ngay, 0 retry
    $non_retry_ok = true;
    foreach ([400, 401, 403, 409, 422] as $bad_code) {
        $lid = vfvp_record_lead(['source' => 'quote', 'name' => "Fail {$bad_code}", 'phone' => '0904445566']);
        $created_leads[] = $lid;
        $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
        $register_http_mock(static fn($preempt, $args, $url) => [
            'headers' => [], 'body' => 'bad', 'response' => ['code' => $bad_code, 'message' => 'Err'],
        ]);
        $rb = vfvp_dispatch_lead_webhook($lid, 2.5);
        if (
            ($rb['status'] ?? '') !== 'failed'
            || get_post_meta($lid, '_vf_lead_catchie_sync_status', true) !== 'failed'
            || (int) get_post_meta($lid, '_vf_lead_catchie_retry_count', true) !== 0
        ) {
            $non_retry_ok = false;
        }
    }
    $check($non_retry_ok, 'Case 08: HTTP 400/401/403/409/422 chuyển ngay sang failed với 0 lần retry');

    // Case 09: Lease lock 60s chống gửi trùng
    $lead_lock = vfvp_record_lead(['source' => 'quote', 'name' => 'Lock Lead MN', 'phone' => '0905556677']);
    $created_leads[] = $lead_lock;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    update_post_meta($lead_lock, '_vf_lead_catchie_locked_until', (string) (time() + 60));
    $lock_http_sent = false;
    $register_http_mock(static function ($preempt, $args, $url) use (&$lock_http_sent) {
        $lock_http_sent = true;
        return ['headers' => [], 'body' => 'ok', 'response' => ['code' => 200, 'message' => 'OK']];
    });
    $res_lock = vfvp_dispatch_lead_webhook($lead_lock, 5.0);
    $check(($res_lock['status'] ?? '') === 'locked' && $lock_http_sent === false, 'Case 09: Lease lock 60s chống gửi trùng');

    // Case 10: SSRF chặn 169.254.169.254 & private IP; redirection => 0; gỡ filter loopback trong finally
    $ssrf_meta = vfvp_validate_webhook_url('http://169.254.169.254/latest/meta-data/');
    $ssrf_priv = vfvp_validate_webhook_url('http://10.0.0.1/internal');

    update_option(VFVP_DEALER_SETTINGS_OPTION, [
        'tenant_id'              => $test_tenant,
        'name'                   => 'VinFast Minh Ngân Phú Thọ 3S',
        'catchie_webhook_url'    => 'http://169.254.169.254/latest/meta-data/',
        'catchie_webhook_secret' => $test_secret,
    ], true);
    vfvp_clear_dealer_settings_cache();

    $lead_ssrf = vfvp_record_lead(['source' => 'quote', 'name' => 'SSRF MN', 'phone' => '0906667788']);
    $created_leads[] = $lead_ssrf;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    $ssrf_net = false;
    $register_http_mock(static function ($preempt, $args, $url) use (&$ssrf_net) {
        $ssrf_net = true;
        return ['headers' => [], 'body' => '', 'response' => ['code' => 200, 'message' => 'OK']];
    });
    $res_ssrf = vfvp_dispatch_lead_webhook($lead_ssrf, 2.5);

    update_option(VFVP_DEALER_SETTINGS_OPTION, [
        'tenant_id'              => $test_tenant,
        'name'                   => 'VinFast Minh Ngân Phú Thọ 3S',
        'catchie_webhook_url'    => $local_hook,
        'catchie_webhook_secret' => $test_secret,
    ], true);
    vfvp_clear_dealer_settings_cache();

    $lead_local = vfvp_record_lead(['source' => 'quote', 'name' => 'Local Loopback MN', 'phone' => '0907778899']);
    $created_leads[] = $lead_local;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    $captured_redir = null;
    $filter_during = null;
    $register_http_mock(static function ($preempt, $args, $url) use (&$captured_redir, &$filter_during) {
        $captured_redir = $args['redirection'] ?? null;
        $filter_during = apply_filters('http_request_host_is_external', false, '127.0.0.1', $url);
        return ['headers' => [], 'body' => '{"ok":true}', 'response' => ['code' => 200, 'message' => 'OK']];
    });
    $res_local = vfvp_dispatch_lead_webhook($lead_local, 2.5);
    $filter_after = apply_filters('http_request_host_is_external', false, '127.0.0.1', $local_hook);

    $check(
        !$ssrf_meta['valid']
        && !$ssrf_priv['valid']
        && ($res_ssrf['status'] ?? '') === 'failed'
        && $ssrf_net === false
        && ($res_local['status'] ?? '') === 'synced'
        && $captured_redir === 0
        && $filter_during === true
        && $filter_after === false,
        'Case 10: SSRF chặn 169.254.169.254 & private IP, redirection=0, gỡ filter loopback sau khi chạy'
    );

    // Case 11: vfvp_process_due_lead_webhooks()
    $lead_due = vfvp_record_lead(['source' => 'quote', 'name' => 'Due Worker MN', 'phone' => '0908889900']);
    $created_leads[] = $lead_due;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    update_post_meta($lead_due, '_vf_lead_catchie_sync_status', 'pending');
    update_post_meta($lead_due, '_vf_lead_catchie_next_retry_at', time() - 10);

    $lead_future = vfvp_record_lead(['source' => 'quote', 'name' => 'Future Worker MN', 'phone' => '0908889911']);
    $created_leads[] = $lead_future;
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    update_post_meta($lead_future, '_vf_lead_catchie_sync_status', 'pending');
    update_post_meta($lead_future, '_vf_lead_catchie_next_retry_at', time() + 300);

    $register_http_mock(static fn($preempt, $args, $url) => [
        'headers' => [], 'body' => '{"ok":true}', 'response' => ['code' => 200, 'message' => 'OK'],
    ]);
    $worker_summary = vfvp_process_due_lead_webhooks(20);
    $check(
        ($worker_summary['synced'] ?? 0) >= 1
        && get_post_meta($lead_due, '_vf_lead_catchie_sync_status', true) === 'synced'
        && get_post_meta($lead_future, '_vf_lead_catchie_sync_status', true) === 'pending',
        'Case 11: vfvp_process_due_lead_webhooks() xử lý đúng job pending đến hạn và bỏ qua job chưa đến hạn'
    );

    // Case 12: Không lộ secret trong meta, error hay payload
    $meta_dump_ok = $no_secret_in_err;
    foreach ($created_leads as $cl_id) {
        $blob = wp_json_encode(get_post_meta($cl_id));
        if (strpos((string) $blob, $test_secret) !== false || strpos((string) $blob, $test_api_tok) !== false) {
            $meta_dump_ok = false;
        }
    }
    $check(
        $meta_dump_ok && strpos($body, $test_secret) === false && strpos($body, $test_api_tok) === false,
        'Case 12: Không rò rỉ catchie_webhook_secret hay catchie_api_token trong meta, last_error hay JSON payload'
    );

    // Case 13: Xác minh các nguồn Lead riêng của Minh Ngân qua vfvp_record_lead()
    $sources_map = vfvp_lead_sources();
    $mn_sources_ok = isset($sources_map['deposit_request'], $sources_map['service_booking'], $sources_map['footer_service'], $sources_map['accessory']);
    foreach (['deposit_request', 'service_booking', 'footer_service', 'accessory'] as $src_key) {
        $lid = vfvp_record_lead([
            'source'    => $src_key,
            'name'      => 'MN Source ' . $src_key,
            'phone'     => '0981335522',
            'car_model' => 'VinFast VF 7',
            'note'      => 'Test nguồn ' . $src_key,
        ]);
        $created_leads[] = $lid;
        $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
        $env = vfvp_build_lead_webhook_envelope($lid, vfvp_get_dealer_settings(true));
        if (
            $lid <= 0
            || get_post_meta($lid, '_vf_lead_source', true) !== $src_key
            || ($env['payload']['source'] ?? '') !== $src_key
            || ($env['payload']['tenant_id'] ?? '') !== 'vinfast-minh-ngan'
        ) {
            $mn_sources_ok = false;
        }
    }
    $check($mn_sources_ok, 'Case 13: vfvp_record_lead() & webhook envelope hỗ trợ đủ 4 nguồn riêng Minh Ngân (deposit_request, service_booking, footer_service, accessory)');
} finally {
    $GLOBALS['vfvp_shutdown_lead_webhook_queue'] = [];
    if ($mock_handler !== null) {
        remove_filter('pre_http_request', $mock_handler, 10);
    }
    foreach ($created_leads as $pid) {
        if ($pid > 0) {
            for ($a = 0; $a <= 6; $a++) {
                wp_clear_scheduled_hook(VFVP_LEAD_WEBHOOK_CRON_HOOK, [$pid, $a]);
            }
            wp_delete_post($pid, true);
        }
    }
    if ($orig_settings === $orig_sentinel) {
        delete_option(VFVP_DEALER_SETTINGS_OPTION);
    } else {
        update_option(VFVP_DEALER_SETTINGS_OPTION, $orig_settings, true);
    }
    vfvp_clear_dealer_settings_cache();
    wp_cache_flush();
}

echo "--- SUITE 05 SUMMARY: PASS={$pass} FAIL={$fail} ---\n";
exit($fail === 0 ? 0 : 1);
