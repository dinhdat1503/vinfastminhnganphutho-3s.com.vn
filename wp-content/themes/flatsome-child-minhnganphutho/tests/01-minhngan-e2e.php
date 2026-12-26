<?php
/**
 * Live WordPress + REST + All-Model Pricing + Price Record + Form Security Verification (Minh Ngân)
 */
define('WP_ROOT', dirname(__DIR__, 4));
require_once WP_ROOT . '/wp-load.php';
require_once __DIR__ . '/_production-guard.php';

$pass = 0;
$fail = 0;
function check($cond, $msg) {
    global $pass, $fail;
    if ($cond) { $pass++; echo "PASS: $msg\n"; }
    else { $fail++; echo "FAIL: $msg\n"; }
}

function http_get($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 15, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $code = (int) $m[1];
    }
    return [$code, (string) $body];
}

function http_post_form($url, array $fields, array $headers = []) {
    $hdrs = array_merge(["Content-Type: application/x-www-form-urlencoded"], $headers);
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $hdrs),
            'content' => http_build_query($fields),
            'timeout' => 15,
            'ignore_errors' => true,
        ]
    ]);
    $body = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $code = (int) $m[1];
    }
    return [$code, (string) $body];
}

$base = 'http://localhost:10011';
$mailpit = 'http://127.0.0.1:10007';

echo "=== [MINH NGÂN LIVE E2E] KIỂM TRA ĐỒNG BỘ 14 XE, HỒ SƠ GIÁ & FORM/MAILPIT ===\n";

// Clear Mailpit before tests
@file_get_contents("$mailpit/api/v1/messages", false, stream_context_create(['http' => ['method' => 'DELETE', 'ignore_errors' => true]]));

// 1. Test live price sync across ALL 14 ACTIVE models (including newly wired VF8..ECVan + VF2..VF7)
$targets = [
    39 => ['slug' => 'vinfast-vf-2',          'vid' => 'default',  'qa' => 191000000, 'fmt' => '191.000.000 VNĐ'],
    33 => ['slug' => 'vinfast-vf-3',          'vid' => 'eco',      'qa' => 291000000, 'fmt' => '291.000.000 VNĐ'],
    34 => ['slug' => 'vinfast-vf-5',          'vid' => 'plus',     'qa' => 505000000, 'fmt' => '505.000.000 VNĐ'],
    35 => ['slug' => 'vinfast-vf-6',          'vid' => 'eco',      'qa' => 655000000, 'fmt' => '655.000.000 VNĐ'],
    32 => ['slug' => 'vinfast-vf-7',          'vid' => 'eco',      'qa' => 745000000, 'fmt' => '745.000.000 VNĐ'],
    36 => ['slug' => 'vinfast-vf-8',          'vid' => 'eco',      'qa' => 912000000, 'fmt' => '912.000.000 VNĐ'],
    37 => ['slug' => 'vinfast-vf-8-all-new',  'vid' => 'all_new',  'qa' => 915000000, 'fmt' => '915.000.000 VNĐ'],
    38 => ['slug' => 'vinfast-vf-9',          'vid' => 'eco',      'qa' => 1365000000,'fmt' => '1.365.000.000 VNĐ'],
    40 => ['slug' => 'vinfast-vf-mpv-7',      'vid' => 'default',  'qa' => 761000000, 'fmt' => '761.000.000 VNĐ'],
    41 => ['slug' => 'vinfast-vf-wild',       'vid' => 'default',  'qa' => 871000000, 'fmt' => '871.000.000 VNĐ'],
    42 => ['slug' => 'minio-green',           'vid' => 'default',  'qa' => 199000000, 'fmt' => '199.000.000 VNĐ'],
    43 => ['slug' => 'herio-green',           'vid' => 'default',  'qa' => 461000000, 'fmt' => '461.000.000 VNĐ'],
    44 => ['slug' => 'limo-green',            'vid' => 'default',  'qa' => 711000000, 'fmt' => '711.000.000 VNĐ'],
    45 => ['slug' => 'ec-van',                'vid' => 'nc',       'qa' => 293000000, 'fmt' => '293.000.000 VNĐ'],
];

foreach ($targets as $pid => $info) {
    $orig = get_post_meta($pid, '_vf_car_variants', true);
    try {
        // First confirm unapproved/PENDING hides price and never leaks old hardcoded values (except VF7 which is APPROVED)
        $mut = is_array($orig) ? $orig : [];
        foreach ($mut as &$row) {
            if (($row['variant_id'] ?? '') === $info['vid']) {
                $row['msrp'] = $info['qa'];
                $row['approval_status'] = 'APPROVED';
                $row['public_display_enabled'] = true;
            }
        }
        unset($row);
        update_post_meta($pid, '_vf_car_variants', $mut);
        wp_cache_flush();

        [$code, $html] = http_get("$base/product/{$info['slug']}/");
        check($code === 200 && strpos($html, $info['fmt']) !== false, "{$info['slug']} (#$pid) hiển thị giá APPROVED mới ({$info['fmt']}) trên trang chi tiết");
        check(strpos($html, 'npp_regular_internal') === false && strpos($html, 'npp_caqd_internal') === false, "{$info['slug']} không rò giá NPP nội bộ");

        [$rcode, $rbody] = http_get("$base/wp-json/vinfast/v1/vehicles/{$info['slug']}");
        $rdata = json_decode($rbody, true);
        $found_rest = false;
        foreach (($rdata['data']['variants'] ?? []) as $rv) {
            if (($rv['variant_id'] ?? '') === $info['vid'] && (int) ($rv['msrp'] ?? 0) === $info['qa']) {
                $found_rest = true;
            }
        }
        check($rcode === 200 && $found_rest, "{$info['slug']} REST API cập nhật đúng MSRP={$info['qa']}");

        // Hide price -> verify template switches to Liên hệ nhận báo giá
        foreach ($mut as &$row) {
            if (($row['variant_id'] ?? '') === $info['vid']) {
                $row['approval_status'] = 'PENDING_APPROVAL';
                $row['public_display_enabled'] = false;
            }
        }
        unset($row);
        update_post_meta($pid, '_vf_car_variants', $mut);
        wp_cache_flush();
        [$hcode, $hhtml] = http_get("$base/product/{$info['slug']}/");
        check($hcode === 200 && strpos($hhtml, 'Liên hệ nhận báo giá') !== false && strpos($hhtml, $info['fmt']) === false, "{$info['slug']} ẩn giá khi PENDING_APPROVAL/OFF (hiện 'Liên hệ nhận báo giá')");
    } finally {
        update_post_meta($pid, '_vf_car_variants', $orig);
        wp_cache_flush();
    }
}

// 2. Price Record A/B snapshot immutability test on VF 7 (#32)
$orig32 = get_post_meta(32, '_vf_car_variants', true);
$orig_uid = get_current_user_id();
$created_rec_id = 0;
try {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ids']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
    $cars_rec = vfvp_price_record_vehicles();
    $offers = isset($cars_rec[32]) ? vfvp_price_record_offers($cars_rec[32]) : [];
    check(!empty($offers), 'VF 7 (#32) có offer công khai để lập Hồ sơ giá');
    $first_oid = array_key_first($offers);
    $pA = vfvp_price_record_snapshot('quote', 32, $first_oid);
    check(!is_wp_error($pA), 'Lấy xem trước giá A thành công');
    $fpA = vfvp_price_record_fingerprint($pA);
    $tok = wp_generate_uuid4();
    $created = vfvp_price_record_create('quote', 32, $first_oid, $tok, $fpA);
    check(!is_wp_error($created) && !empty($created['code']), 'Tạo snapshot Hồ sơ giá A thành công (' . (is_wp_error($created) ? $created->get_error_message() : $created['code']) . ')');
    $created_rec_id = (int) ($created['id'] ?? 0);

    // Change price to B -> old fingerprint must return vf_price_changed, old snapshot preserves price A
    $mut32 = $orig32;
    $mut32[0]['msrp'] = 752000000;
    update_post_meta(32, '_vf_car_variants', $mut32);
    wp_cache_flush();
    $stale = vfvp_price_record_create('quote', 32, $first_oid, wp_generate_uuid4(), $fpA);
    check(is_wp_error($stale) && $stale->get_error_code() === 'vf_price_changed', 'Chặn lập hồ sơ khi giá Product đổi sau preview (vf_price_changed)');
    $loaded = vfvp_price_record_find($created['code']);
    check($loaded && (int) $loaded['vehicle_price'] === (int) $pA['vehicle_price'], 'Hồ sơ giá cũ giữ nguyên giá A bất biến sau khi Product đổi sang B');
} finally {
    wp_set_current_user($orig_uid);
    if ($created_rec_id > 0) {
        wp_delete_post($created_rec_id, true);
    }
    update_post_meta(32, '_vf_car_variants', $orig32);
    wp_cache_flush();
}

// 3. Footer AJAX security & Mailpit local delivery test
[, $home_html] = http_get("$base/");
preg_match('/name="vf_consult_nonce"\s+value="([^"]+)"/', $home_html, $nm);
$nonce = $nm[1] ?? '';
check($nonce !== '', 'Footer trích xuất được vf_consult_nonce');

[, $bad_nonce] = http_post_form("$base/wp-admin/admin-ajax.php", [
    'action' => 'vf_submit_footer_service_form', 'vf_consult_nonce' => 'invalid', 'phone' => '0912345678'
], ['REMOTE_ADDR: 10.0.0.51']);
$bn = json_decode($bad_nonce, true);
check(isset($bn['success']) && $bn['success'] === false, 'Footer chặn Nonce sai');

[, $bad_null] = http_post_form("$base/wp-admin/admin-ajax.php", [
    'action' => 'vf_submit_footer_service_form', 'vf_consult_nonce' => $nonce, 'phone' => "0912345678\0"
], ['REMOTE_ADDR: 10.0.0.52']);
$bnul = json_decode($bad_null, true);
check(isset($bnul['success']) && $bnul['success'] === false, 'Footer chặn SĐT chứa null-byte');

[, $bad_prefix] = http_post_form("$base/wp-admin/admin-ajax.php", [
    'action' => 'vf_submit_footer_service_form', 'vf_consult_nonce' => $nonce, 'phone' => '0123456789'
], ['REMOTE_ADDR: 10.0.0.53']);
$bpr = json_decode($bad_prefix, true);
check(isset($bpr['success']) && $bpr['success'] === false, 'Footer chặn SĐT sai đầu số 012...');

[$ok_code, $ok_body] = http_post_form("$base/wp-admin/admin-ajax.php", [
    'action' => 'vf_submit_footer_service_form', 'vf_consult_nonce' => $nonce, 'phone' => '0912345678'
]);
$okj = json_decode($ok_body, true);
check($ok_code === 200 && !empty($okj['success']), 'Footer AJAX gửi Lead thành công qua Mailpit local');

[, $rate_body] = http_post_form("$base/wp-admin/admin-ajax.php", [
    'action' => 'vf_submit_footer_service_form', 'vf_consult_nonce' => $nonce, 'phone' => '0912345678'
]);
$rj = json_decode($rate_body, true);
check(isset($rj['success']) && $rj['success'] === false, 'Footer chặn spam lặp 45s');

[, $mp_json] = http_get("$mailpit/api/v1/messages");
$mp = json_decode($mp_json, true);
$msgs = $mp['messages'] ?? [];
$to_addrs = array_map(fn($x) => strtolower($x['Address'] ?? ''), $msgs[0]['To'] ?? []);
check(count($msgs) >= 1 && count($to_addrs) === 2, 'Mailpit nhận đủ thư Dual-Recipient (2 địa chỉ To)');

// Cleanup rate transients, QA vf_lead created by footer test & Mailpit
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_vf_footer_rate_%' OR option_name LIKE '_transient_timeout_vf_footer_rate_%' OR option_name LIKE '_transient_vf_rate_%' OR option_name LIKE '_transient_timeout_vf_rate_%'");
foreach (get_posts(['post_type' => 'vf_lead', 'post_status' => 'any', 'numberposts' => 20, 'meta_key' => '_vf_lead_phone', 'meta_value' => '0912345678', 'fields' => 'ids']) as $qa_lead_id) {
    wp_delete_post((int) $qa_lead_id, true);
}
@file_get_contents("$mailpit/api/v1/messages", false, stream_context_create(['http' => ['method' => 'DELETE', 'ignore_errors' => true]]));

echo "--- LIVE E2E SUMMARY: PASS=$pass FAIL=$fail ---\n";
exit($fail > 0 ? 1 : 0);
