<?php
/**
 * [SUITE 06] Kiểm thử Bảo mật Vehicle Sync API, Canonical Slug Adapter, Version Guard & Audit trên VinFast Minh Ngân (:10011):
 * - Endpoint: POST /wp-json/vinfast/v1/sync/vehicles & WP Admin car-admin-metabox.php
 * - Có Production Guard bắt buộc & khôi phục toàn bộ DB xe, version, audit/idempotency QA trong finally.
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

$http_post = static function (string $url, array $headers, string $body): array {
    $hdr_lines = ['Content-Type: application/json'];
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
    $raw    = (string) @file_get_contents($url, false, $ctx);
    $status = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    $json = json_decode($raw, true);
    return [
        'status' => $status,
        'raw'    => $raw,
        'json'   => is_array($json) ? $json : [],
    ];
};

$http_get = static function (string $url): array {
    $ctx = stream_context_create(['http' => ['timeout' => 10, 'ignore_errors' => true]]);
    $raw = (string) @file_get_contents($url, false, $ctx);
    $status = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return ['status' => $status, 'raw' => $raw];
};

echo "=== [SUITE 06] KIỂM THỬ VEHICLE SYNC SECURITY, CANONICAL SLUG ADAPTER & AUDIT MINH NGÂN (:10011) ===\n";

global $wpdb;
$base     = 'http://localhost:10011';
$endpoint = $base . '/wp-json/vinfast/v1/sync/vehicles';

$vf7_id   = 32; // vinfast-vf-7 trên DB Minh Ngân
$vf5_id   = 34; // vinfast-vf-5 trên DB Minh Ngân
$minio_id = 42; // minio-green trên DB Minh Ngân
$herio_id = 43; // herio-green trên DB Minh Ngân

$orig_sentinel = '__MN06_ABSENT__';
$orig_settings = get_option(VFVP_DEALER_SETTINGS_OPTION, $orig_sentinel);
$orig_user_id  = get_current_user_id();
$sub_uid       = 0;
$adm_uid       = 0;

$orig_meta = [];
foreach ([$vf5_id, $vf7_id, $minio_id] as $pid) {
    foreach (['_vf_car_variants', '_vf_car_status', '_vf_car_deposit_amount', '_vf_catalogue_version'] as $mk) {
        $val = get_post_meta($pid, $mk, true);
        $orig_meta[$pid][$mk] = metadata_exists('post', $pid, $mk) ? $val : $orig_sentinel;
    }
}

VF_Vehicle_Catalogue_Service::ensure_tables();
$max_audit_id_before = (int) $wpdb->get_var("SELECT COALESCE(MAX(id), 0) FROM {$wpdb->prefix}vf_catalogue_audit_log");
$max_idem_id_before  = (int) $wpdb->get_var("SELECT COALESCE(MAX(id), 0) FROM {$wpdb->prefix}vf_catalogue_idempotency");

$test_token = 'mn06_qa_token_' . bin2hex(random_bytes(16));
$test_req   = static function (string $suffix): string {
    return 'mn06_qa_' . $suffix . '_' . bin2hex(random_bytes(4));
};

try {
    update_option(VFVP_DEALER_SETTINGS_OPTION, [
        'tenant_id'         => 'vinfast-minh-ngan',
        'name'              => 'VinFast Minh Ngân Phú Thọ 3S',
        'phone'             => '0981 33 55 22',
        'catchie_api_token' => $test_token,
    ], true);
    vfvp_clear_dealer_settings_cache();

    $vf5_orig_variants   = VF_Vehicle_Catalogue_Service::get_existing_variants_map($vf5_id);
    $vf7_orig_variants   = VF_Vehicle_Catalogue_Service::get_existing_variants_map($vf7_id);
    $minio_orig_variants = VF_Vehicle_Catalogue_Service::get_existing_variants_map($minio_id);

    $vf5_ver0   = VF_Vehicle_Catalogue_Service::get_version($vf5_id);
    $vf7_ver0   = VF_Vehicle_Catalogue_Service::get_version($vf7_id);
    $minio_ver0 = VF_Vehicle_Catalogue_Service::get_version($minio_id);

    // Case 01: Auth 401/403 trước kiểm tra payload
    $r1_noauth = $http_post($endpoint, [], wp_json_encode([
        'request_id' => $test_req('noauth'),
        'vehicles'   => [['slug' => 'vinfast-vf-5', 'npp_regular_internal' => 100]],
    ]));
    $r1_badtok = $http_post($endpoint, ['X-Catchie-Token' => 'wrong_token_00000000000000000000'], wp_json_encode(['request_id' => $test_req('badtok'), 'vehicles' => []]));

    require_once ABSPATH . 'wp-admin/includes/user.php';
    $sub_uid = wp_create_user('mn06_sub_' . wp_rand(1000, 9999), wp_generate_password(24), 'mn06_sub_' . wp_rand(1000, 9999) . '@example.com');
    (new WP_User($sub_uid))->set_role('subscriber');
    wp_set_current_user($sub_uid);
    $req_sub = new WP_REST_Request('POST', '/vinfast/v1/sync/vehicles');
    $req_sub->set_header('Content-Type', 'application/json');
    $req_sub->set_body(wp_json_encode(['request_id' => $test_req('sub'), 'vehicles' => []]));
    $res_sub = rest_do_request($req_sub);
    wp_set_current_user(0);

    $check(
        $r1_noauth['status'] === 401 && $r1_badtok['status'] === 401 && (int) $res_sub->get_status() === 403,
        "Case 01: Auth 401 (thiếu/sai token trước payload) & 403 (user thiếu manage_options) ({$r1_noauth['status']}/{$r1_badtok['status']}/{$res_sub->get_status()})"
    );

    // Case 02 & 03: Sync 1 xe + batch nhiều xe, bảo toàn 100% npp_regular_internal (>0), npp_caqd_internal (>0), specs & variant vắng mặt
    $r2_single = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('valid_single'),
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'status'           => 'ACTIVE',
            'expected_version' => $vf5_ver0,
            'variants'         => [[
                'variant_id'             => 'plus',
                'name'                   => 'VF 5 Plus QA06',
                'msrp'                   => 555000000,
                'battery_included_price' => 655000000,
                'approval_status'        => 'APPROVED',
                'public_display_enabled' => true,
            ]],
        ]],
    ]));
    $vf5_ver1 = VF_Vehicle_Catalogue_Service::get_version($vf5_id);

    $r2_batch = $http_post($endpoint, ['Authorization' => 'Bearer ' . $test_token], wp_json_encode([
        'request_id' => $test_req('valid_batch'),
        'vehicles'   => [
            [
                'slug'             => 'vinfast-vf-5',
                'expected_version' => $vf5_ver1,
                'variants'         => [[
                    'variant_id'             => 'plus',
                    'msrp'                   => 560000000,
                    'approval_status'        => 'APPROVED',
                    'public_display_enabled' => true,
                ]],
            ],
            [
                'slug'             => 'vinfast-vf-7',
                'expected_version' => $vf7_ver0,
                'variants'         => [[
                    'variant_id'             => 'eco',
                    'msrp'                   => 805000000,
                    'battery_included_price' => 905000000,
                    'approval_status'        => 'APPROVED',
                    'public_display_enabled' => true,
                ]],
            ],
        ],
    ]));
    $vf5_ver2 = VF_Vehicle_Catalogue_Service::get_version($vf5_id);
    $vf7_ver1 = VF_Vehicle_Catalogue_Service::get_version($vf7_id);
    $pub_vf5  = json_decode((string) $http_get($base . '/wp-json/vinfast/v1/vehicles/vinfast-vf-5')['raw'], true);

    $check(
        $r2_single['status'] === 200
        && $r2_batch['status'] === 200
        && $vf5_ver1 === ($vf5_ver0 + 1)
        && $vf5_ver2 === ($vf5_ver0 + 2)
        && $vf7_ver1 === ($vf7_ver0 + 1)
        && (int) ($pub_vf5['data']['variants'][0]['msrp'] ?? 0) === 560000000,
        'Case 02: Sync 1 xe & batch nhiều xe thành công (200 OK), version tăng +1 mỗi lần và public REST cập nhật đúng'
    );

    wp_cache_delete($vf7_id, 'post_meta');
    $vf7_after_db = get_post_meta($vf7_id, '_vf_car_variants', true);
    $vf7_after_map = [];
    foreach (is_array($vf7_after_db) ? $vf7_after_db : [] as $vv) {
        if (isset($vv['variant_id'])) {
            $vf7_after_map[$vv['variant_id']] = $vv;
        }
    }
    $eco_orig  = $vf7_orig_variants['eco'] ?? [];
    $eco_after = $vf7_after_map['eco'] ?? [];
    $check(
        (int) ($eco_orig['npp_regular_internal'] ?? 0) > 0
        && ($eco_after['npp_regular_internal'] ?? null) === ($eco_orig['npp_regular_internal'] ?? null)
        && ($eco_after['npp_caqd_internal'] ?? null) === ($eco_orig['npp_caqd_internal'] ?? null)
        && ($eco_after['specs'] ?? null) === ($eco_orig['specs'] ?? null)
        && ($vf7_after_map['eco_hud'] ?? null) === ($vf7_orig_variants['eco_hud'] ?? null)
        && ($vf7_after_map['plus_1cau'] ?? null) === ($vf7_orig_variants['plus_1cau'] ?? null)
        && ($vf7_after_map['plus_2cau'] ?? null) === ($vf7_orig_variants['plus_2cau'] ?? null),
        'Case 03: Bảo toàn 100% npp_regular_internal (>0), npp_caqd_internal (>0), specs & các variant không có trong payload trên VF 7 (#32)'
    );

    // Case 04: Key cấm npp_*, specs, key lạ -> 422
    $bad_keys_payloads = [
        ['request_id' => $test_req('npp1'), 'vehicles' => [['slug' => 'vinfast-vf-5', 'expected_version' => $vf5_ver2, 'variants' => [['variant_id' => 'plus', 'npp_regular_internal' => 500000000]]]]],
        ['request_id' => $test_req('npp2'), 'vehicles' => [['slug' => 'vinfast-vf-5', 'expected_version' => $vf5_ver2, 'variants' => [['variant_id' => 'plus', 'npp_caqd_internal' => 500000000]]]]],
        ['request_id' => $test_req('specs'), 'vehicles' => [['slug' => 'vinfast-vf-5', 'expected_version' => $vf5_ver2, 'variants' => [['variant_id' => 'plus', 'specs' => ['seats' => 9]]]]]],
        ['request_id' => $test_req('unknown'), 'vehicles' => [['slug' => 'vinfast-vf-5', 'expected_version' => $vf5_ver2, 'actor' => 'spoof', 'variants' => [['variant_id' => 'plus', 'msrp' => 560000000]]]]],
    ];
    $case4_ok = true;
    foreach ($bad_keys_payloads as $bp) {
        if ($http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode($bp))['status'] !== 422) {
            $case4_ok = false;
        }
    }
    $check($case4_ok && VF_Vehicle_Catalogue_Service::get_version($vf5_id) === $vf5_ver2, 'Case 04: Gửi npp_*, specs hoặc key lạ trả 422 và DB/version không đổi');

    // Case 05: Strict int / price bounds [0 hoặc 50M..20B] / enum / bool
    $bad_type_payloads = [
        ['msrp' => 745000000.5],
        ['msrp' => '745000000'],
        ['msrp' => -1],
        ['msrp' => 49999999],
        ['msrp' => 20000000001],
        ['approval_status' => 'HACKED'],
        ['public_display_enabled' => 1],
        ['public_display_enabled' => 'true'],
    ];
    $case5_bad_ok = true;
    foreach ($bad_type_payloads as $idx => $v_patch) {
        $rb = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
            'request_id' => $test_req('badval_' . $idx),
            'vehicles'   => [[
                'slug'             => 'vinfast-vf-5',
                'expected_version' => $vf5_ver2,
                'variants'         => [array_merge(['variant_id' => 'plus'], $v_patch)],
            ]],
        ]));
        if ($rb['status'] !== 422) {
            $case5_bad_ok = false;
        }
    }
    $r_zero = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('zero_price'),
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'expected_version' => $vf5_ver2,
            'variants'         => [['variant_id' => 'plus', 'msrp' => 0]],
        ]],
    ]));
    $vf5_ver3 = VF_Vehicle_Catalogue_Service::get_version($vf5_id);
    $check($case5_bad_ok && $r_zero['status'] === 200 && $vf5_ver3 === ($vf5_ver2 + 1), 'Case 05: Giá float/chuỗi/âm/<50M/>20B, sai enum/bool bị chặn 422; giá = 0 hợp lệ (200 OK)');

    // Case 06: Slug / variant_id không tồn tại -> 404/422, không tự tạo mới
    $posts_before = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product'");
    $r6_slug = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('badslug'),
        'vehicles'   => [[
            'slug'             => 'vinfast-nonexistent-999',
            'expected_version' => 0,
            'variants'         => [['variant_id' => 'eco', 'msrp' => 500000000]],
        ]],
    ]));
    $r6_var = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('badvar'),
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'expected_version' => $vf5_ver3,
            'variants'         => [['variant_id' => 'ghost_variant', 'msrp' => 500000000]],
        ]],
    ]));
    $posts_after = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product'");
    $check($r6_slug['status'] === 404 && $r6_var['status'] === 422 && $posts_before === $posts_after, 'Case 06: Slug (404) & variant_id (422) không tồn tại bị chặn, không tự tạo mới');

    // Case 07 & 08: Thiếu expected_version -> 422; sai expected_version -> 409 All-or-Nothing
    $r7 = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('missing_ver'),
        'vehicles'   => [[
            'slug'     => 'vinfast-vf-5',
            'variants' => [['variant_id' => 'plus', 'msrp' => 570000000]],
        ]],
    ]));
    $r8_single = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('stale_ver'),
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'expected_version' => max(0, $vf5_ver3 - 1),
            'variants'         => [['variant_id' => 'plus', 'msrp' => 575000000]],
        ]],
    ]));
    $r8_batch = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('atomic_batch'),
        'vehicles'   => [
            [
                'slug'             => 'vinfast-vf-5',
                'expected_version' => $vf5_ver3,
                'variants'         => [['variant_id' => 'plus', 'msrp' => 580000000]],
            ],
            [
                'slug'             => 'vinfast-vf-7',
                'expected_version' => $vf7_ver1 + 99,
                'variants'         => [['variant_id' => 'eco', 'msrp' => 810000000]],
            ],
        ],
    ]));
    $vf5_check_map = VF_Vehicle_Catalogue_Service::get_existing_variants_map($vf5_id);
    $check(
        $r7['status'] === 422
        && $r8_single['status'] === 409
        && (int) ($r8_single['json']['data']['conflicts'][0]['current_version'] ?? -1) === $vf5_ver3
        && $r8_batch['status'] === 409
        && VF_Vehicle_Catalogue_Service::get_version($vf5_id) === $vf5_ver3
        && VF_Vehicle_Catalogue_Service::get_version($vf7_id) === $vf7_ver1
        && (int) ($vf5_check_map['plus']['msrp'] ?? -1) === 0,
        'Case 07-08: Thiếu expected_version trả 422; sai expected_version trả 409 và batch 2 xe hủy toàn bộ (All-or-Nothing)'
    );

    // Case 09: Idempotency (tenant_id, request_id) + SHA-256
    $idem_req_id = $test_req('idem_fixed');
    $idem_payload = wp_json_encode([
        'request_id' => $idem_req_id,
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'expected_version' => $vf5_ver3,
            'variants'         => [['variant_id' => 'plus', 'msrp' => 565000000]],
        ]],
    ]);
    $r9_first  = $http_post($endpoint, ['X-Catchie-Token' => $test_token], $idem_payload);
    $vf5_ver4  = VF_Vehicle_Catalogue_Service::get_version($vf5_id);
    $r9_replay = $http_post($endpoint, ['X-Catchie-Token' => $test_token], $idem_payload);
    $r9_diff   = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $idem_req_id,
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'expected_version' => $vf5_ver4,
            'variants'         => [['variant_id' => 'plus', 'msrp' => 599000000]],
        ]],
    ]));
    $check(
        $r9_first['status'] === 200
        && ($r9_first['json']['idempotent'] ?? true) === false
        && $r9_replay['status'] === 200
        && ($r9_replay['json']['idempotent'] ?? false) === true
        && VF_Vehicle_Catalogue_Service::get_version($vf5_id) === $vf5_ver4
        && $r9_diff['status'] === 409,
        'Case 09: Idempotency (tenant_id, request_id) + SHA-256: cùng payload -> 200 idempotent=true; khác payload -> 409'
    );

    // Case 10: Canonical Slug Adapter Minh Ngân ("vinfast-minio-green" từ Catchie -> post #42 "minio-green", không trùng, URL /product/minio-green/ HTTP 200)
    $r10_minio = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('minio_canonical_adapter'),
        'vehicles'   => [[
            'slug'             => 'vinfast-minio-green',
            'expected_version' => $minio_ver0,
            'variants'         => [[
                'variant_id'             => 'default',
                'msrp'                   => 195000000,
                'approval_status'        => 'PENDING_APPROVAL',
                'public_display_enabled' => false,
            ]],
        ]],
    ]));
    $posts_after_minio = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product'");
    $minio_after_map   = VF_Vehicle_Catalogue_Service::get_existing_variants_map($minio_id);
    $minio_ver1        = VF_Vehicle_Catalogue_Service::get_version($minio_id);
    $minio_page        = $http_get($base . '/product/minio-green/');
    $all_cars_after    = VF_Vehicle_Repository::get_all_cars();
    $active_count      = count(array_filter($all_cars_after, static fn($c) => ($c['status'] ?? '') !== 'BLOCKED'));

    $check(
        $r10_minio['status'] === 200
        && ($r10_minio['json']['updated'][0]['slug'] ?? '') === 'minio-green'
        && (int) ($r10_minio['json']['updated'][0]['post_id'] ?? 0) === $minio_id
        && $minio_ver1 === ($minio_ver0 + 1)
        && $posts_after_minio === $posts_before
        && $active_count === 14
        && (int) ($minio_after_map['default']['msrp'] ?? 0) === 195000000
        && ($minio_after_map['default']['npp_regular_internal'] ?? null) === ($minio_orig_variants['default']['npp_regular_internal'] ?? null)
        && $minio_page['status'] === 200,
        'Case 10: Canonical Slug Adapter: sync slug "vinfast-minio-green" cập nhật đúng post #42 ("minio-green"), bảo toàn npp_*, 0 bản ghi trùng, /product/minio-green/ HTTP 200'
    );

    // Case 11: WP Admin Metabox tăng _vf_catalogue_version +1, ghi audit source=wp_admin, Catchie version cũ bị 409
    $adm_uid = wp_create_user('mn06_adm_' . wp_rand(1000, 9999), wp_generate_password(24), 'mn06_adm_' . wp_rand(1000, 9999) . '@example.com');
    (new WP_User($adm_uid))->set_role('administrator');
    wp_set_current_user($adm_uid);

    if (!function_exists('vf_save_car_variant_rows')) {
        require_once WP_PLUGIN_DIR . '/vf-vehicle-catalogue/includes/car-admin-metabox.php';
    }
    $metabox_ok = vf_save_car_variant_rows($vf5_id, [
        'vf_var_id'            => ['plus'],
        'vf_var_name'          => ['VF 5 Admin Edited MN'],
        'vf_var_msrp'          => ['572000000'],
        'vf_var_battery_price' => ['672000000'],
        'vf_var_npp_regular'   => ['540000000'],
        'vf_var_npp_caqd'      => ['535000000'],
        'vf_var_status'        => ['APPROVED'],
        'vf_var_public'        => ['1'],
    ]);
    wp_set_current_user(0);

    $vf5_ver5 = VF_Vehicle_Catalogue_Service::get_version($vf5_id);
    $r11_stale = $http_post($endpoint, ['X-Catchie-Token' => $test_token], wp_json_encode([
        'request_id' => $test_req('post_admin_stale'),
        'vehicles'   => [[
            'slug'             => 'vinfast-vf-5',
            'expected_version' => $vf5_ver4,
            'variants'         => [['variant_id' => 'plus', 'msrp' => 580000000]],
        ]],
    ]));
    $check(
        $metabox_ok === true && $vf5_ver5 === ($vf5_ver4 + 1) && $r11_stale['status'] === 409,
        'Case 11: WP Admin Metabox tăng _vf_catalogue_version +1 và chặn Catchie dùng expected_version cũ (409)'
    );

    // Case 12: Append-only audit log
    $audit_rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vf_catalogue_audit_log WHERE id > %d AND product_id = %d ORDER BY id ASC",
            $max_audit_id_before,
            $vf5_id
        ),
        ARRAY_A
    );
    $sources_found = array_column($audit_rows, 'source');
    $last_row = end($audit_rows);
    $audit_blob = wp_json_encode($audit_rows);
    $check(
        count($audit_rows) >= 5
        && in_array('catchie_api', $sources_found, true)
        && in_array('wp_admin', $sources_found, true)
        && is_array($last_row)
        && (int) $last_row['old_version'] === $vf5_ver4
        && (int) $last_row['new_version'] === $vf5_ver5
        && strpos((string) $last_row['old_prices'], '565000000') !== false
        && strpos((string) $last_row['new_prices'], '572000000') !== false
        && strpos((string) $audit_blob, 'npp_') === false
        && strpos((string) $audit_blob, $test_token) === false,
        'Case 12: Append-only audit log ghi đúng catchie_api & wp_admin, old/new versions & prices, 0 rò npp_/token'
    );

    // Case 13: Public Price Policy trên minio-green (#42) & herio-green (#43) (PENDING_APPROVAL / public_display_enabled=false)
    $minio_rest = json_decode((string) $http_get($base . '/wp-json/vinfast/v1/vehicles/minio-green')['raw'], true);
    $herio_rest = json_decode((string) $http_get($base . '/wp-json/vinfast/v1/vehicles/herio-green')['raw'], true);
    $herio_html = $http_get($base . '/product/herio-green/')['raw'];

    $minio_rest_json = (string) wp_json_encode($minio_rest);
    $herio_rest_json = (string) wp_json_encode($herio_rest);

    $check(
        (int) ($minio_rest['data']['variants'][0]['msrp'] ?? -1) === 0
        && ($minio_rest['data']['variants'][0]['price_formatted'] ?? '') === 'Liên hệ nhận báo giá'
        && ($minio_rest['data']['variants'][0]['is_price_public'] ?? true) === false
        && (int) ($herio_rest['data']['variants'][0]['msrp'] ?? -1) === 0
        && ($herio_rest['data']['variants'][0]['price_formatted'] ?? '') === 'Liên hệ nhận báo giá'
        && strpos($minio_rest_json, 'npp_') === false
        && strpos($herio_rest_json, 'npp_') === false
        && strpos($minio_page['raw'], '195.000.000') === false
        && strpos($minio_page['raw'], 'npp_') === false
        && strpos($herio_html, 'npp_') === false,
        'Case 13: Public Price Policy trên minio-green & herio-green (PENDING_APPROVAL/OFF): REST & HTML ẩn giá số, 0 rò npp_*'
    );
} finally {
    wp_set_current_user($orig_user_id);
    if ($sub_uid > 0 || $adm_uid > 0) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        if ($sub_uid > 0) {
            wp_delete_user($sub_uid);
        }
        if ($adm_uid > 0) {
            wp_delete_user($adm_uid);
        }
    }

    foreach ($orig_meta as $pid => $meta_map) {
        foreach ($meta_map as $mk => $val) {
            if ($val === $orig_sentinel) {
                delete_post_meta($pid, $mk);
            } else {
                update_post_meta($pid, $mk, wp_slash($val));
            }
        }
        clean_post_cache($pid);
        wp_cache_delete($pid, 'post_meta');
    }

    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}vf_catalogue_audit_log WHERE id > %d", $max_audit_id_before));
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}vf_catalogue_idempotency WHERE id > %d", $max_idem_id_before));

    if ($orig_settings === $orig_sentinel) {
        delete_option(VFVP_DEALER_SETTINGS_OPTION);
    } else {
        update_option(VFVP_DEALER_SETTINGS_OPTION, $orig_settings, true);
    }
    vfvp_clear_dealer_settings_cache();
    wp_cache_flush();
}

echo "--- SUITE 06 SUMMARY: PASS={$pass} FAIL={$fail} ---\n";
exit($fail === 0 ? 0 : 1);
