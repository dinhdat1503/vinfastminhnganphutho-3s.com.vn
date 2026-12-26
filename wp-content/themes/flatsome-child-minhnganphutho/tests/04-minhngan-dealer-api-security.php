<?php
/**
 * [SUITE 04] Kiểm thử Bảo mật Dealer API trên VinFast Minh Ngân (:10011):
 * - Endpoint: POST /wp-json/vinfast/v1/sync/dealer
 * - Kiểm tra đầy đủ 15+ test cases bắt buộc trên Local (:10011) + Production Guard.
 */

declare(strict_types=1);

define('VFVP_DISABLE_WEBHOOKS', true);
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

$read_db_settings = static function (): array {
    wp_cache_flush();
    $val = get_option(VFVP_DEALER_SETTINGS_OPTION, []);
    return is_array($val) ? $val : [];
};

$http_post = static function (string $url, array $headers, string $body): array {
    $hdr_lines = ["Content-Type: application/json"];
    foreach ($headers as $k => $v) {
        $hdr_lines[] = "{$k}: {$v}";
    }
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => implode("\r\n", $hdr_lines) . "\r\n",
            'content'       => $body,
            'ignore_errors' => true,
            'timeout'       => 10,
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    $json = json_decode((string) $raw, true);
    return [
        'status' => $status,
        'raw'    => (string) $raw,
        'json'   => is_array($json) ? $json : [],
    ];
};

echo "=== [SUITE 04] KIỂM THỬ BẢO MẬT DEALER API MINH NGÂN (:10011) ===\n";

$base     = 'http://localhost:10011';
$endpoint = $base . '/wp-json/vinfast/v1/sync/dealer';

$orig_sentinel = '__MN_DEALER_API_ABSENT__';
$orig_settings = get_option(VFVP_DEALER_SETTINGS_OPTION, $orig_sentinel);
$orig_audit    = get_option('vfvp_dealer_sync_audit', $orig_sentinel);
$orig_user_id  = get_current_user_id();
$sub_user_id   = 0;

$test_token          = 'mn04_qa_token_' . bin2hex(random_bytes(16));
$test_webhook_secret = 'mn04_qa_secret_' . bin2hex(random_bytes(16));
$test_webhook_url    = 'https://catchie.internal.test/hooks/mn-lead';
$nginx_err_log       = dirname(__DIR__, 6) . '/logs/nginx/error.log';
$php_err_log         = dirname(__DIR__, 6) . '/logs/php/error.log';
$wp_debug_log        = WP_CONTENT_DIR . '/debug.log';
$nginx_size_before   = file_exists($nginx_err_log) ? (int) filesize($nginx_err_log) : 0;
$php_size_before     = file_exists($php_err_log) ? (int) filesize($php_err_log) : 0;
$dbg_log_size_before = file_exists($wp_debug_log) ? (int) filesize($wp_debug_log) : 0;

$response_bodies = [];

try {
    // Kiểm tra tenant_id mặc định trước khi ghi fixture
    delete_option(VFVP_DEALER_SETTINGS_OPTION);
    vfvp_clear_dealer_settings_cache();
    $default_cfg = vfvp_get_dealer_settings(true);
    $check(($default_cfg['tenant_id'] ?? '') === 'vinfast-minh-ngan', 'Default tenant_id của Minh Ngân là vinfast-minh-ngan');

    $fixture_settings = [
        'tenant_id'              => 'vinfast-minh-ngan',
        'name'                   => 'VinFast Minh Ngan Fixture Initial',
        'phone'                  => '0981 33 55 22',
        'address'                => 'Nguyen Tat Thanh Fixture',
        'zalo_url'               => 'https://zalo.me/0981335522',
        'maps_url'               => 'https://maps.google.com/?q=vinfast-minh-ngan',
        'email_1'                => 'mn-lead-1@example.com',
        'email_2'                => 'mn-lead-2@example.com',
        'contact_email'          => 'contact@vinfastminhnganphutho-3s.local',
        'catchie_api_token'      => $test_token,
        'catchie_webhook_secret' => $test_webhook_secret,
        'catchie_webhook_url'    => $test_webhook_url,
        'internal_custom_flag'   => 'keep-me-mn-100',
    ];
    update_option(VFVP_DEALER_SETTINGS_OPTION, $fixture_settings, true);
    vfvp_clear_dealer_settings_cache();

    // Case 1: Token hợp lệ -> cập nhật name, phone, address thành công (200 OK)
    $r1 = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'name'    => 'VinFast Minh Ngân Phú Thọ Updated',
        'phone'   => '0981 99 88 77',
        'address' => 'Số 200 Nguyễn Tất Thành Mới, Việt Trì',
    ]));
    $response_bodies[] = $r1['raw'];
    $after1 = $read_db_settings();
    $check(
        $r1['status'] === 200
        && !empty($r1['json']['success'])
        && ($r1['json']['actor'] ?? '') === 'catchie_api_token'
        && ($after1['name'] ?? '') === 'VinFast Minh Ngân Phú Thọ Updated'
        && ($after1['phone'] ?? '') === '0981 99 88 77'
        && ($after1['address'] ?? '') === 'Số 200 Nguyễn Tất Thành Mới, Việt Trì',
        'Case 01: Token hợp lệ cập nhật name, phone, address thành công (HTTP 200)'
    );

    // Case 2: Token sai -> 401 Unauthorized
    $r2 = $http_post($endpoint, ['X-Catchie-Token' => 'wrong_token_00000000000000000000'], wp_json_encode(['name' => 'Should Not Update']));
    $response_bodies[] = $r2['raw'];
    $after2 = $read_db_settings();
    $check(
        $r2['status'] === 401 && ($after2['name'] ?? '') === 'VinFast Minh Ngân Phú Thọ Updated',
        "Case 02: Token sai trả 401 Unauthorized và DB không đổi (HTTP {$r2['status']})"
    );

    // Case 3: Thiếu token / chưa cấu hình token -> 401 Unauthorized
    $r3a = $http_post($endpoint, [], wp_json_encode(['name' => 'No Token']));
    $response_bodies[] = $r3a['raw'];

    $unconfigured_settings = $after2;
    $unconfigured_settings['catchie_api_token'] = '';
    update_option(VFVP_DEALER_SETTINGS_OPTION, $unconfigured_settings, true);
    vfvp_clear_dealer_settings_cache();
    $r3b = $http_post($endpoint, ['Authorization' => 'Bearer ' . $test_token], wp_json_encode(['name' => 'Unconfigured Token']));
    $response_bodies[] = $r3b['raw'];
    update_option(VFVP_DEALER_SETTINGS_OPTION, $after2, true);
    vfvp_clear_dealer_settings_cache();

    $check(
        $r3a['status'] === 401 && $r3b['status'] === 401,
        "Case 03: Thiếu token hoặc server chưa cấu hình token đều trả 401 Unauthorized (HTTP {$r3a['status']} / {$r3b['status']})"
    );

    // Case 4: User thiếu quyền manage_options / remote sync disabled -> 403 Forbidden
    $sub_user_id = wp_create_user('mn_qa_subscriber_' . wp_rand(1000, 9999), wp_generate_password(24), 'mn_sub_' . wp_rand(1000, 9999) . '@example.com');
    $check(is_int($sub_user_id) && $sub_user_id > 0, 'Tạo user subscriber QA tạm thời thành công');
    if (is_int($sub_user_id) && $sub_user_id > 0) {
        (new WP_User($sub_user_id))->set_role('subscriber');
        wp_set_current_user($sub_user_id);

        $req_sub = new WP_REST_Request('POST', '/vinfast/v1/sync/dealer');
        $req_sub->set_header('Content-Type', 'application/json');
        $req_sub->set_body(wp_json_encode(['name' => 'Subscriber Hijack']));
        $res_sub = rest_do_request($req_sub);
        $sub_status = (int) $res_sub->get_status();

        wp_set_current_user(0);
        $deny_cb = static fn() => false;
        add_filter('vf_catchie_dealer_sync_allowed', $deny_cb);
        $req_denied = new WP_REST_Request('POST', '/vinfast/v1/sync/dealer');
        $req_denied->set_header('Content-Type', 'application/json');
        $req_denied->set_header('X-Catchie-Token', $test_token);
        $req_denied->set_body(wp_json_encode(['name' => 'Sync Disabled']));
        $res_denied = rest_do_request($req_denied);
        remove_filter('vf_catchie_dealer_sync_allowed', $deny_cb);
        $denied_status = (int) $res_denied->get_status();

        $after4 = $read_db_settings();
        $check(
            $sub_status === 403 && $denied_status === 403 && ($after4['name'] ?? '') === 'VinFast Minh Ngân Phú Thọ Updated',
            "Case 04: User thiếu quyền manage_options hoặc remote sync bị tắt trả 403 Forbidden (HTTP {$sub_status} / {$denied_status})"
        );
    }

    // Case 5: Cập nhật zalo_url & maps_url hợp lệ -> 200 OK
    $r5 = $http_post($endpoint, ['Authorization' => 'Bearer ' . $test_token], wp_json_encode([
        'zalo_url' => 'https://zalo.me/0981998877',
        'maps_url' => 'https://maps.app.goo.gl/VinFastMinhNganQA',
    ]));
    $response_bodies[] = $r5['raw'];
    $after5 = $read_db_settings();
    $check(
        $r5['status'] === 200
        && ($after5['zalo_url'] ?? '') === 'https://zalo.me/0981998877'
        && ($after5['maps_url'] ?? '') === 'https://maps.app.goo.gl/VinFastMinhNganQA',
        'Case 05: Cập nhật zalo_url (https://zalo.me/...) & maps_url (https://maps.app.goo.gl/...) hợp lệ (HTTP 200)'
    );

    // Case 6: URL độc hại / host lạ -> 422, DB không đổi
    $bad_urls = [
        ['zalo_url' => 'javascript:alert(1)'],
        ['zalo_url' => 'http://127.0.0.1:8787'],
        ['zalo_url' => 'https://evil.example.com/zalo'],
        ['maps_url' => 'javascript:alert(1)'],
        ['maps_url' => 'http://127.0.0.1:8787/maps'],
        ['maps_url' => 'https://evil.example.com/maps'],
    ];
    $bad_url_all_422 = true;
    foreach ($bad_urls as $bad_payload) {
        $ru = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode($bad_payload));
        $response_bodies[] = $ru['raw'];
        if ($ru['status'] !== 422) {
            $bad_url_all_422 = false;
        }
    }
    $after6 = $read_db_settings();
    $check(
        $bad_url_all_422
        && ($after6['zalo_url'] ?? '') === 'https://zalo.me/0981998877'
        && ($after6['maps_url'] ?? '') === 'https://maps.app.goo.gl/VinFastMinhNganQA',
        'Case 06: URL sai scheme/host (javascript:, http://127.0.0.1, host lạ) bị chặn 422 và DB không đổi'
    );

    // Case 7..13: 7 trường nhạy cảm bị cấm (kể cả contact_email) -> 422, DB không đổi
    $forbidden_cases = [
        ['case' => 'Case 07', 'field' => 'email_1', 'val' => 'attacker1@evil.example'],
        ['case' => 'Case 08', 'field' => 'email_2', 'val' => 'attacker2@evil.example'],
        ['case' => 'Case 09', 'field' => 'contact_email', 'val' => 'attacker3@evil.example'],
        ['case' => 'Case 10', 'field' => 'tenant_id', 'val' => 'hijacked-tenant'],
        ['case' => 'Case 11', 'field' => 'catchie_api_token', 'val' => 'attacker_token_000000000000000000'],
        ['case' => 'Case 12', 'field' => 'catchie_webhook_secret', 'val' => 'attacker_secret_00000000000000000'],
        ['case' => 'Case 13', 'field' => 'catchie_webhook_url', 'val' => 'https://evil.example.com/steal-leads'],
    ];
    foreach ($forbidden_cases as $fc) {
        $rf = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([$fc['field'] => $fc['val']]));
        $response_bodies[] = $rf['raw'];
        $after_fc = $read_db_settings();
        $unchanged = ($after_fc[$fc['field']] ?? null) === ($fixture_settings[$fc['field']] ?? null);
        $check(
            $rf['status'] === 422 && $unchanged,
            "{$fc['case']}: Gửi {$fc['field']} qua API bị từ chối 422 và DB không đổi (HTTP {$rf['status']})"
        );
    }

    // Case 14: Payload trộn (name hợp lệ + email_1 bị cấm) -> 422 nguyên khối
    $r14 = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'name'    => 'Mixed Payload Should Fail',
        'email_1' => 'mixed-attacker@evil.example',
    ]));
    $response_bodies[] = $r14['raw'];
    $after14 = $read_db_settings();
    $check(
        $r14['status'] === 422
        && ($after14['name'] ?? '') === 'VinFast Minh Ngân Phú Thọ Updated'
        && ($after14['email_1'] ?? '') === 'mn-lead-1@example.com',
        "Case 14: Payload trộn (name hợp lệ + email_1 bị cấm) bị chặn 422, cả name và email_1 không đổi (HTTP {$r14['status']})"
    );

    // Case 15: Dual-Recipient & cấu hình nội bộ giữ nguyên 100%
    vfvp_clear_dealer_settings_cache();
    $recipients = vfvp_get_lead_recipients();
    $check(
        $recipients === ['mn-lead-1@example.com', 'mn-lead-2@example.com']
        && ($after14['tenant_id'] ?? '') === 'vinfast-minh-ngan'
        && ($after14['contact_email'] ?? '') === 'contact@vinfastminhnganphutho-3s.local'
        && ($after14['catchie_api_token'] ?? '') === $test_token
        && ($after14['catchie_webhook_secret'] ?? '') === $test_webhook_secret
        && ($after14['catchie_webhook_url'] ?? '') === $test_webhook_url
        && ($after14['internal_custom_flag'] ?? '') === 'keep-me-mn-100',
        'Case 15: Dual-Recipient (email_1/email_2) và toàn bộ cấu hình nội bộ giữ nguyên 100% sau cập nhật hợp lệ'
    );

    // Case 16: Không lộ secret trong response hoặc log + permission_callback trước kiểm tra payload
    $health_raw = (string) @file_get_contents($base . '/wp-json/vinfast/v1/tenant/health', false, stream_context_create([
        'http' => ['method' => 'GET', 'header' => "Authorization: Bearer {$test_token}\r\n", 'ignore_errors' => true],
    ]));
    $response_bodies[] = $health_raw;

    $all_resp_blob = implode("\n", $response_bodies);
    $secret_in_resp = (strpos($all_resp_blob, $test_token) !== false) || (strpos($all_resp_blob, $test_webhook_secret) !== false);

    $log_tail = '';
    if (file_exists($nginx_err_log) && (int) filesize($nginx_err_log) > $nginx_size_before) {
        $log_tail .= (string) file_get_contents($nginx_err_log, false, null, $nginx_size_before);
    }
    if (file_exists($php_err_log) && (int) filesize($php_err_log) > $php_size_before) {
        $log_tail .= (string) file_get_contents($php_err_log, false, null, $php_size_before);
    }
    if (file_exists($wp_debug_log) && (int) filesize($wp_debug_log) > $dbg_log_size_before) {
        $log_tail .= (string) file_get_contents($wp_debug_log, false, null, $dbg_log_size_before);
    }
    $secret_in_log = (strpos($log_tail, $test_token) !== false) || (strpos($log_tail, $test_webhook_secret) !== false);

    $r_unauth_forbidden = $http_post($endpoint, [], wp_json_encode(['email_1' => 'hijack@evil.example']));
    $r_long_name        = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode(['name' => str_repeat('A', 161)]));
    $r_unknown_actor    = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode(['name' => 'Ok Name', 'actor' => 'spoofed']));

    $check(
        !$secret_in_resp && !$secret_in_log
        && $r_unauth_forbidden['status'] === 401
        && $r_long_name['status'] === 422
        && $r_unknown_actor['status'] === 422,
        'Case 16: 0 rò rỉ token/secret trong response/logs; permission_callback chạy trước payload (401 trước 422); chặn name > 160 & unknown field'
    );
} finally {
    wp_set_current_user($orig_user_id);
    if ($sub_user_id > 0) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($sub_user_id);
    }
    if ($orig_settings === $orig_sentinel) {
        delete_option(VFVP_DEALER_SETTINGS_OPTION);
    } else {
        update_option(VFVP_DEALER_SETTINGS_OPTION, $orig_settings, true);
    }
    if ($orig_audit === $orig_sentinel) {
        delete_option('vfvp_dealer_sync_audit');
    } else {
        update_option('vfvp_dealer_sync_audit', $orig_audit, false);
    }
    vfvp_clear_dealer_settings_cache();
    wp_cache_flush();
}

echo "--- SUITE 04 SUMMARY: PASS={$pass} FAIL={$fail} ---\n";
exit($fail === 0 ? 0 : 1);
