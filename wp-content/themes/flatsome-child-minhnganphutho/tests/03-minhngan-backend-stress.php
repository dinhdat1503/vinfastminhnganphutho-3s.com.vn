<?php
/**
 * [SUITE 03] Stress Test & Ma trận Biến đổi Phiên bản / Chính sách giá / Nghiệp vụ Minh Ngân (~950+ ca):
 * - Biến đổi phiên bản trên DB thật (đổi tên, thêm bản mới, PENDING, ẩn hiển thị, xóa bản) trên VF 7, VF 5, VF MPV 7
 * - Ma trận trạng thái duyệt x công khai x thuê/mua pin x giá 0/âm trên 4 mẫu xe (#33, #34, #35, #40)
 * - Ma trận toàn bộ 15 dòng xe x 30+ alias x Repository x Lead x Hậu mãi x REST API
 * - Vòng đời Product mới (Publish -> Draft -> BLOCKED -> Delete)
 * - Ma trận Hồ sơ giá (A -> B -> C bất biến, preview_hash guard, fuzz lỗi đầu vào & XSS)
 * - Ma trận Đặt lịch bảo dưỡng 4 bước (vfvp_service_booking_validate) & Fuzzing SĐT VN / Payload tấn công
 *
 * An toàn DB: toàn bộ dữ liệu tạm & meta sửa đổi đều được khôi phục trong khối finally.
 */

declare(strict_types=1);

define('WP_ROOT', dirname(__DIR__, 4));
require_once WP_ROOT . '/wp-load.php';
require_once __DIR__ . '/_production-guard.php';
require_once dirname(__DIR__) . '/inc/product-template-pricing.php';
require_once dirname(__DIR__) . '/inc/service-booking.php';
wp_set_current_user(1);

$pass = 0;
$fail = 0;

$check = static function (bool $cond, string $msg) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: {$msg}\n";
    }
};

echo "=== [MINH NGÂN BACKEND STRESS] MA TRẬN BIẾN ĐỔI PHIÊN BẢN, CHÍNH SÁCH GIÁ & BẢO MẬT ===\n";

// -------------------------------------------------------------------------
// 1. CATALOGUE, DEALER PROFILE & FEE POLICY BASELINE
// -------------------------------------------------------------------------
$check(class_exists('VF_Vehicle_Repository'), 'Plugin vf-vehicle-catalogue đang bật');
$check(function_exists('vfvp_get_dealer_profile'), 'Helper vfvp_get_dealer_profile sẵn sàng');
$check(function_exists('vfvp_price_record_snapshot'), 'Module Hồ sơ giá sẵn sàng');
$check(function_exists('vfvp_service_booking_validate'), 'Module Đặt lịch bảo dưỡng 4 bước sẵn sàng');

$dealer = vfvp_get_dealer_profile();
$check(strpos((string) ($dealer['name'] ?? ''), 'Minh Ngân') !== false, 'Hồ sơ đại lý là VinFast Minh Ngân');
$check(preg_replace('/\D+/', '', (string) ($dealer['phone'] ?? '')) === '0981335522', 'Hotline chuẩn 0981 33 55 22');

$fee_policy = require dirname(__DIR__) . '/inc/cost-estimate-policy.php';
$check(($fee_policy['registrationTax'] ?? -1) === 0, 'Lệ phí trước bạ ô tô điện = 0%');
$check((int) ($fee_policy['passenger']['plateMetro'] ?? 0) === 14000000, 'Biển số khu vực I xe con = 14.000.000 đ');
$check((int) ($fee_policy['passenger']['plateOther'] ?? 0) === 140000, 'Biển số khu vực II = 140.000 đ');
$check((int) ($fee_policy['passenger']['insuranceUnderSix'] ?? 0) === 480700, 'TNDS < 6 chỗ = 480.700 đ');
$check((int) ($fee_policy['passenger']['insuranceSixToNine'] ?? 0) === 873400, 'TNDS 6-9 chỗ = 873.400 đ');
$check((int) ($fee_policy['lightVan']['insurance'] ?? 0) === 938300, 'TNDS EC Van = 938.300 đ');

$all_cars = VF_Vehicle_Repository::get_all_cars();
$sellable_cars = array_filter($all_cars, static fn(array $c): bool => ($c['status'] ?? '') !== 'BLOCKED');
$check(count($all_cars) >= 15, 'Kho xe có >= 15 mẫu canonical');
$check(count($sellable_cars) === 14, 'Kho xe mở bán có đúng 14 mẫu');

$nerio = VF_Vehicle_Repository::get_car_by_slug('nerio-green');
$check(is_array($nerio) && ($nerio['status'] ?? '') === 'BLOCKED', 'Nerio Green giữ trạng thái BLOCKED');
$check(empty(VF_Vehicle_Repository::get_public_variants_pricing((int) ($nerio['post_id'] ?? 0))), 'Nerio Green BLOCKED không trả giá công khai');

// -------------------------------------------------------------------------
// 2. LIVE VARIANT MUTATION MATRIX ON VF 7 (#32), VF 5 (#34), VF MPV 7 (#40)
// -------------------------------------------------------------------------
$vf7_id = 32;
$orig_vf7 = get_post_meta($vf7_id, '_vf_car_variants', true);
$created_snaps = [];

try {
    $mutated_vf7 = [
        [
            'variant_id'             => 'eco',
            'name'                   => 'VF 7 Eco Đổi Tên QA',
            'msrp'                   => 777000000,
            'battery_included_price' => 877000000,
            'npp_regular_internal'   => 611111111,
            'npp_caqd_internal'      => 600000000,
            'approval_status'        => 'APPROVED',
            'public_display_enabled' => true,
        ],
        [
            'variant_id'             => 'plus_1cau',
            'name'                   => 'VF 7 Plus 1 Cầu QA',
            'msrp'                   => 888000000,
            'battery_included_price' => 988000000,
            'approval_status'        => 'APPROVED',
            'public_display_enabled' => true,
        ],
        [
            'variant_id'             => 'sport_awd_qa',
            'name'                   => 'VF 7 Sport AWD QA',
            'msrp'                   => 999000000,
            'battery_included_price' => 1099000000,
            'approval_status'        => 'APPROVED',
            'public_display_enabled' => true,
        ],
        [
            'variant_id'             => 'hidden_proto_qa',
            'name'                   => 'VF 7 Hidden Prototype',
            'msrp'                   => 555000000,
            'battery_included_price' => 655000000,
            'approval_status'        => 'PENDING_APPROVAL',
            'public_display_enabled' => true,
        ],
        [
            'variant_id'             => 'unpublished_qa',
            'name'                   => 'VF 7 Unpublished QA',
            'msrp'                   => 444000000,
            'battery_included_price' => 544000000,
            'approval_status'        => 'APPROVED',
            'public_display_enabled' => false,
        ],
    ];
    update_post_meta($vf7_id, '_vf_car_variants', $mutated_vf7);
    wp_cache_flush();

    $vf7_car = VF_Vehicle_Repository::get_car($vf7_id);
    $offers = VF_Vehicle_Repository::get_public_price_options($vf7_id);
    $offer_ids = array_column($offers, 'id');

    $check(in_array('eco-thue', $offer_ids, true), 'VF7 đổi tên: eco-thue tồn tại');
    $check(in_array('eco-mua', $offer_ids, true), 'VF7 đổi tên: eco-mua tồn tại');
    $check(in_array('sport_awd_qa-thue', $offer_ids, true), 'VF7 thêm phiên bản thứ 3: sport_awd_qa-thue tồn tại');
    $check(in_array('sport_awd_qa-mua', $offer_ids, true), 'VF7 thêm phiên bản thứ 3: sport_awd_qa-mua tồn tại');
    $check(!in_array('hidden_proto_qa-thue', $offer_ids, true), 'VF7 PENDING bị lọc khỏi offers');
    $check(!in_array('unpublished_qa-thue', $offer_ids, true), 'VF7 public=false bị lọc khỏi offers');
    $check(!in_array('plus_2cau-thue', $offer_ids, true), 'VF7 phiên bản đã xóa không còn trong offers');

    $rec_offers = vfvp_price_record_offers($vf7_car);
    $check(($rec_offers['eco-thue']['variant_name'] ?? '') === 'VF 7 Eco Đổi Tên QA', 'Hồ sơ giá nhận tên phiên bản mới');
    $check(($rec_offers['sport_awd_qa-mua']['variant_name'] ?? '') === 'VF 7 Sport AWD QA', 'Hồ sơ giá nhận phiên bản mới Sport AWD QA');

    $snap = vfvp_price_record_snapshot('quote', $vf7_id, 'sport_awd_qa-mua');
    $check(!is_wp_error($snap) && (int) ($snap['vehicle_price'] ?? 0) === 1099000000, 'Xem trước Hồ sơ giá đúng cho phiên bản mới 1.099M');
    if (!is_wp_error($snap)) {
        $rec = vfvp_price_record_create('quote', $vf7_id, 'sport_awd_qa-mua', wp_generate_uuid4(), vfvp_price_record_fingerprint($snap));
        $check(!is_wp_error($rec) && !empty($rec['id']), 'Tạo snapshot Hồ sơ giá thành công cho phiên bản mới');
        if (!empty($rec['id'])) {
            $created_snaps[] = (int) $rec['id'];
        }
    }

    $tpl_ctx = vfvp_template_pricing_context($vf7_id, [
        'eco'       => ['eco'],
        'plus_1cau' => ['plus_1cau'],
        'plus_2cau' => ['plus_2cau'],
    ], 'eco');
    $check(($tpl_ctx['prices']['eco']['thue'] ?? '') === '777.000.000 VNĐ', 'Template VF 7 nhận giá eco mới');
    $check(($tpl_ctx['prices']['plus_1cau']['mua'] ?? '') === '988.000.000 VNĐ', 'Template VF 7 nhận giá mua pin plus_1cau mới');
    $check(($tpl_ctx['prices']['plus_2cau']['thue'] ?? '') === 'Liên hệ nhận báo giá', 'Template VF 7 fallback an toàn khi xóa plus_2cau');
    $check(strpos(wp_json_encode($tpl_ctx), '611111111') === false && strpos(wp_json_encode($tpl_ctx), '600000000') === false, 'Template pricing VF 7 không lộ NPP nội bộ');
} finally {
    foreach ($created_snaps as $sid) {
        wp_delete_post($sid, true);
    }
    update_post_meta($vf7_id, '_vf_car_variants', $orig_vf7);
    wp_cache_flush();
}

// -------------------------------------------------------------------------
// 3. APPROVAL x PUBLIC x PRICE COMBINATORIAL MATRIX (4 MODELS x 4 STATUS x 2 PUB x 3 MSRP x 2 BAT = 192 STATES)
// -------------------------------------------------------------------------
$matrix_models = [
    33 => ['slug' => 'vinfast-vf-3', 'vid' => 'eco'],
    34 => ['slug' => 'vinfast-vf-5', 'vid' => 'plus'],
    35 => ['slug' => 'vinfast-vf-6', 'vid' => 'eco'],
    40 => ['slug' => 'vinfast-vf-mpv-7', 'vid' => 'default'],
];
foreach ($matrix_models as $pid => $info) {
    $orig_meta = get_post_meta($pid, '_vf_car_variants', true);
    $vid = $info['vid'];
    try {
        foreach (['APPROVED', 'PENDING_APPROVAL', 'REJECTED', 'INVALID_STATUS'] as $status) {
            foreach ([true, false] as $pub) {
                foreach ([450000000, 0, -50000000] as $msrp) {
                    foreach ([520000000, 0] as $bat) {
                        update_post_meta($pid, '_vf_car_variants', [[
                            'variant_id'             => $vid,
                            'name'                   => "Test {$info['slug']}",
                            'msrp'                   => $msrp,
                            'battery_included_price' => $bat,
                            'npp_regular_internal'   => 888888888,
                            'npp_caqd_internal'      => 777777777,
                            'approval_status'        => $status,
                            'public_display_enabled' => $pub,
                        ]]);
                        wp_cache_flush();

                        $should_pub = ($status === 'APPROVED' && $pub);
                        $pricing = VF_Vehicle_Repository::get_public_variants_pricing($pid);
                        $expected_thue = ($should_pub && $msrp > 0) ? VF_Vehicle_Repository::format_price($msrp) : 'Liên hệ nhận báo giá';
                        $expected_mua  = ($should_pub && $bat > 0)  ? VF_Vehicle_Repository::format_price($bat)  : 'Liên hệ nhận báo giá';

                        $check(($pricing[$vid]['thue'] ?? '') === $expected_thue, "Matrix {$info['slug']} [{$status}/pub=" . (int)$pub . "/msrp={$msrp}] thue");
                        $check(($pricing[$vid]['mua'] ?? '') === $expected_mua, "Matrix {$info['slug']} [{$status}/pub=" . (int)$pub . "/bat={$bat}] mua");
                        $json_str = wp_json_encode($pricing);
                        $check(strpos($json_str, '888888888') === false && strpos($json_str, '777777777') === false, "Matrix {$info['slug']} không rò giá NPP nội bộ");
                    }
                }
            }
        }
    } finally {
        update_post_meta($pid, '_vf_car_variants', $orig_meta);
        wp_cache_flush();
    }
}

// -------------------------------------------------------------------------
// 4. CATALOGUE LIFECYCLE & BLOCKED TOGGLE + NEW PRODUCT TEST
// -------------------------------------------------------------------------
$orig_vf6_status = get_post_meta(35, '_vf_car_status', true);
$temp_prod_id = 0;
try {
    update_post_meta(35, '_vf_car_status', 'BLOCKED');
    wp_cache_flush();
    $vf6_b = VF_Vehicle_Repository::get_car(35);
    $check(($vf6_b['status'] ?? '') === 'BLOCKED', 'Đặt VF 6 sang BLOCKED thành công');
    $check(empty(VF_Vehicle_Repository::get_public_variants_pricing(35)), 'VF 6 BLOCKED trả pricing rỗng');
    $check(empty(VF_Vehicle_Repository::get_public_price_options(35)), 'VF 6 BLOCKED trả public price options rỗng');
    $check(!isset(vfvp_price_record_vehicles()[35]), 'VF 6 BLOCKED bị loại khỏi Hồ sơ giá');

    // Create temporary new published Product
    $temp_prod_id = (int) wp_insert_post([
        'post_title'  => 'VinFast QA Temp Model',
        'post_name'   => 'vinfast-qa-temp-model',
        'post_status' => 'publish',
        'post_type'   => 'product',
    ]);
    $check($temp_prod_id > 0, 'Tạo Product mới tạm thời thành công');
    if ($temp_prod_id > 0) {
        update_post_meta($temp_prod_id, '_vf_is_vinfast', 'yes');
        update_post_meta($temp_prod_id, '_vf_car_slug', 'vinfast-qa-temp-model');
        update_post_meta($temp_prod_id, '_vf_car_collection_group', 'personal');
        update_post_meta($temp_prod_id, '_vf_car_fee_group', 'passenger_under_6');
        update_post_meta($temp_prod_id, '_vf_car_variants', [[
            'variant_id'             => 'std',
            'name'                   => 'QA Temp Standard',
            'msrp'                   => 612000000,
            'battery_included_price' => 712000000,
            'approval_status'        => 'APPROVED',
            'public_display_enabled' => true,
        ]]);
        wp_cache_flush();

        $all_after = VF_Vehicle_Repository::get_all_cars();
        $check(isset($all_after['vinfast-qa-temp-model']), 'Product mới (_vf_is_vinfast=yes) tự xuất hiện trong kho xe trung tâm');
        $opts = VF_Vehicle_Repository::get_public_price_options($temp_prod_id);
        $check(count($opts) === 2 && (int) ($opts[0]['price'] ?? 0) === 612000000, 'Product mới xuất đúng 2 option thuê/mua pin');
        $check(isset(vfvp_price_record_vehicles()[$temp_prod_id]), 'Product mới khả dụng trong Hồ sơ giá');

        wp_update_post(['ID' => $temp_prod_id, 'post_status' => 'draft']);
        wp_cache_flush();
        $all_draft = VF_Vehicle_Repository::get_all_cars();
        $check(!isset($all_draft['vinfast-qa-temp-model']), 'Product chuyển Draft tự biến mất khỏi kho xe công khai');
    }
} finally {
    if ($temp_prod_id > 0) {
        wp_delete_post($temp_prod_id, true);
    }
    if ($orig_vf6_status === '' || $orig_vf6_status === false) {
        delete_post_meta(35, '_vf_car_status');
    } else {
        update_post_meta(35, '_vf_car_status', $orig_vf6_status);
    }
    wp_cache_flush();
}

// -------------------------------------------------------------------------
// 5. ALL 15 CANONICAL VEHICLES x FEE GROUPS x REPOSITORY & NO NPP LEAK MATRIX
// -------------------------------------------------------------------------
$canonical_cars = [
    'vinfast-vf-2'         => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-3'         => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-5'         => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-6'         => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-7'         => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-8'         => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-8-all-new' => ['group' => 'personal',   'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-9'         => ['group' => 'personal',   'fee' => 'six_to_nine', 'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-mpv-7'     => ['group' => 'personal',   'fee' => 'six_to_nine', 'blocked' => false, 'has_public_offers' => true],
    'vinfast-vf-wild'      => ['group' => 'personal',   'fee' => 'unassigned',  'blocked' => false, 'has_public_offers' => true],
    'minio-green'          => ['group' => 'commercial', 'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => false],
    'herio-green'          => ['group' => 'commercial', 'fee' => 'under_six',   'blocked' => false, 'has_public_offers' => false],
    'nerio-green'          => ['group' => 'commercial', 'fee' => 'under_six',   'blocked' => true,  'has_public_offers' => false],
    'limo-green'           => ['group' => 'commercial', 'fee' => 'six_to_nine', 'blocked' => false, 'has_public_offers' => true],
    'ec-van'               => ['group' => 'commercial', 'fee' => 'light_van',   'blocked' => false, 'has_public_offers' => true],
];
$all_repo_cars = VF_Vehicle_Repository::get_all_cars();
foreach ($canonical_cars as $canonical => $meta) {
    $car = VF_Vehicle_Repository::get_car_by_slug($canonical);
    $check(is_array($car) && isset($all_repo_cars[$canonical]), "Canonical '{$canonical}' tồn tại trong kho xe");
    $check(is_array($car) && !empty($car['name']), "Canonical '{$canonical}' có tên xe");
    $actual_group = ($car['collection_group'] ?? '') ?: 'personal';
    $check($actual_group === $meta['group'], "Canonical '{$canonical}' đúng nhóm {$meta['group']}");
    $check(($car['fee_group'] ?? '') === $meta['fee'], "Canonical '{$canonical}' đúng fee_group {$meta['fee']}");
    if ($car) {
        $pid = (int) ($car['post_id'] ?? 0);
        $pub = $pid > 0 ? VF_Vehicle_Repository::get_public_variants_pricing($pid) : [];
        $check(strpos(wp_json_encode($pub), 'npp_') === false, "Repository '{$canonical}' không lộ field npp_");
        if ($meta['blocked']) {
            $check(($car['status'] ?? '') === 'BLOCKED' && empty($pub), "Xe ngừng bán '{$canonical}' bị BLOCKED và ẩn giá");
        } elseif ($meta['has_public_offers']) {
            $opts = VF_Vehicle_Repository::get_public_price_options($pid);
            $check(!empty($opts), "Xe mở bán '{$canonical}' có public offers cho Dự toán & Hồ sơ giá");
            foreach ($opts as $opt) {
                $check(!empty($opt['id']) && (int) ($opt['price'] ?? 0) > 0, "Offer '{$canonical}:{$opt['id']}' có giá > 0");
            }
        } else {
            $opts = $pid > 0 ? VF_Vehicle_Repository::get_public_price_options($pid) : [];
            $check(empty($opts), "Xe chờ duyệt '{$canonical}' đang ẩn offer công khai");
        }
    }
    // Check invalid fake slug never resolves accidentally
    $check(VF_Vehicle_Repository::get_car_by_slug($canonical . '-fake-qa') === null, "Slug giả '{$canonical}-fake-qa' trả null");
    // Check fee policy coverage for car fee_group across both regions (metro vs other)
    if ($meta['fee'] !== 'unassigned') {
        $is_van = ($meta['fee'] === 'light_van');
        $plate_metro = $is_van ? (int) $fee_policy['lightVan']['plateMetro'] : (int) $fee_policy['passenger']['plateMetro'];
        $plate_other = $is_van ? (int) $fee_policy['lightVan']['plateOther'] : (int) $fee_policy['passenger']['plateOther'];
        $check($plate_metro > $plate_other && $plate_other > 0, "Biểu phí biển số hợp lệ cho '{$canonical}'");
    }
}

// -------------------------------------------------------------------------
// 6. PRICE RECORD IMMUTABILITY A->B->C & SECURITY FUZZ MATRIX
// -------------------------------------------------------------------------
$vf5_id = 34;
$orig_vf5 = get_post_meta($vf5_id, '_vf_car_variants', true);
$rec_ids = [];
try {
    $vf5_car = vfvp_price_record_vehicles()[$vf5_id] ?? null;
    $check(is_array($vf5_car), 'VF 5 (#34) có trong danh sách Hồ sơ giá');
    $vf5_offers = $vf5_car ? vfvp_price_record_offers($vf5_car) : [];
    $ok_key = (string) array_key_first($vf5_offers);
    $check($ok_key !== '', 'VF 5 có offer hợp lệ');

    $snap_a = vfvp_price_record_snapshot('quote', $vf5_id, $ok_key);
    $check(!is_wp_error($snap_a), 'Preview A thành công');
    $price_a = (int) ($snap_a['vehicle_price'] ?? 0);
    $fp_a = vfvp_price_record_fingerprint($snap_a);

    $rec_a = vfvp_price_record_create('quote', $vf5_id, $ok_key, wp_generate_uuid4(), $fp_a);
    $check(!is_wp_error($rec_a) && !empty($rec_a['id']), 'Tạo Hồ sơ giá A thành công');
    $rec_a_id = (int) ($rec_a['id'] ?? 0);
    if ($rec_a_id > 0) $rec_ids[] = $rec_a_id;

    // Update price -> B
    $price_b = $price_a + 15000000;
    $mod_b = is_array($orig_vf5) ? $orig_vf5 : [];
    $mod_b[0]['msrp'] = $price_b;
    $mod_b[0]['battery_included_price'] = $price_b + 50000000;
    update_post_meta($vf5_id, '_vf_car_variants', $mod_b);
    wp_cache_flush();

    $stale_try = vfvp_price_record_create('quote', $vf5_id, $ok_key, wp_generate_uuid4(), $fp_a);
    $check(is_wp_error($stale_try) && $stale_try->get_error_code() === 'vf_price_changed', 'Chặn tạo hồ sơ với preview_hash cũ A khi giá sang B');

    $snap_b = vfvp_price_record_snapshot('quote', $vf5_id, $ok_key);
    $fp_b = is_wp_error($snap_b) ? '' : vfvp_price_record_fingerprint($snap_b);
    $rec_b = vfvp_price_record_create('quote', $vf5_id, $ok_key, wp_generate_uuid4(), $fp_b);
    $check(!is_wp_error($rec_b) && !empty($rec_b['id']), 'Tạo Hồ sơ giá B thành công');
    $rec_b_id = (int) ($rec_b['id'] ?? 0);
    if ($rec_b_id > 0) $rec_ids[] = $rec_b_id;

    // Update price -> C
    $price_c = $price_a + 35000000;
    $mod_c = $mod_b;
    $mod_c[0]['msrp'] = $price_c;
    $mod_c[0]['battery_included_price'] = $price_c + 50000000;
    update_post_meta($vf5_id, '_vf_car_variants', $mod_c);
    wp_cache_flush();

    $reread_a = vfvp_price_record_read($rec_a_id);
    $reread_b = vfvp_price_record_read($rec_b_id);
    $check((int) ($reread_a['vehicle_price'] ?? 0) === $price_a, 'Hồ sơ A giữ nguyên giá A khi Product nhảy sang C');
    $check((int) ($reread_b['vehicle_price'] ?? 0) === $price_b, 'Hồ sơ B giữ nguyên giá B khi Product nhảy sang C');
} finally {
    foreach ($rec_ids as $rid) {
        wp_delete_post($rid, true);
    }
    update_post_meta($vf5_id, '_vf_car_variants', $orig_vf5);
    wp_cache_flush();
}

// Validation errors & fuzzing on price records
$bad_kinds = ['', 'sale', 'admin', '<script>', '123', 'order'];
foreach ($bad_kinds as $bk) {
    $check(is_wp_error(vfvp_price_record_snapshot($bk, 32, 'eco-thue')), "Hồ sơ giá chặn loại hồ sơ sai '{$bk}'");
}
$bad_ids = [0, -1, 1, 2, 999999];
foreach ($bad_ids as $bid) {
    $check(is_wp_error(vfvp_price_record_snapshot('quote', $bid, 'eco-thue')), "Hồ sơ giá chặn Product ID #{$bid}");
}
$check(is_wp_error(vfvp_price_record_snapshot('quote', 32, 'fake-offer')), 'Hồ sơ giá chặn offer không tồn tại');
$check(is_wp_error(vfvp_price_record_create('quote', 32, 'eco-thue', 'bad-token', 'abc')), 'Chặn request_token sai UUID');
foreach (['', 'BG-999999', '<script>alert(1)</script>', "' OR 1=1 --", "../../etc/passwd"] as $q) {
    $check(vfvp_price_record_find($q) === null, "vfvp_price_record_find từ chối an toàn '{$q}'");
}

// -------------------------------------------------------------------------
// 7. SERVICE BOOKING 4-STEP VALIDATION MATRIX (~180 CASES)
// -------------------------------------------------------------------------
$choices = vfvp_service_booking_choices();
$now = new DateTimeImmutable('2026-12-20 10:00:00', new DateTimeZone('Asia/Ho_Chi_Minh'));
$base_booking = [
    'car_model'     => array_key_first($choices['model_labels']),
    'plate'         => '19A-123.45',
    'mileage'       => '12000',
    'services'      => [$choices['services'][0]],
    'note'          => 'Bảo dưỡng định kỳ 12.000 km',
    'province'      => $choices['regions'][0] ?? 'Phú Thọ',
    'location_type' => array_key_first($choices['locations']),
    'booking_date'  => '2026-12-21',
    'booking_time'  => '14:00',
    'fullname'      => 'Nguyễn Văn Khách',
    'phone'         => '0912345678',
    'email'         => 'khach@example.com',
    'terms'         => '1',
];
[$v_ok, $e_ok] = vfvp_service_booking_validate($base_booking, $choices, $now);
$check(empty($e_ok), 'Đặt lịch bảo dưỡng hợp lệ trả về 0 lỗi');

// Valid model choices & legacy keys
foreach (array_keys($choices['model_labels']) as $mkey) {
    $p = $base_booking;
    $p['car_model'] = $mkey;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(!isset($e['car_model']), "Bảo dưỡng chấp nhận model '{$mkey}'");
}
foreach ($choices['legacy_model_keys'] as $lkey => $mapped) {
    $p = $base_booking;
    $p['car_model'] = $lkey;
    [$v, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(!isset($e['car_model']) && $v['car_model'] === $mapped, "Bảo dưỡng ánh xạ legacy '{$lkey}' -> '{$mapped}'");
}
foreach (['', 'vf999', '<script>', 'product-999999'] as $bad_m) {
    $p = $base_booking;
    $p['car_model'] = $bad_m;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['car_model']), "Bảo dưỡng chặn model sai '{$bad_m}'");
}

// Plates & mileage fuzzing
foreach (['', str_repeat('A', 25)] as $bad_plate) {
    $p = $base_booking;
    $p['plate'] = $bad_plate;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['plate']), 'Bảo dưỡng chặn biển số rỗng/quá 24 ký tự');
}
foreach (['', '5000', '12 000', '12.000', '120,000'] as $ok_km) {
    $p = $base_booking;
    $p['mileage'] = $ok_km;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(!isset($e['mileage']), "Bảo dưỡng chấp nhận số km '{$ok_km}'");
}
foreach (['12abc', '-100', str_repeat('9', 17), '12km', 'alert(1)'] as $bad_km) {
    $p = $base_booking;
    $p['mileage'] = $bad_km;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['mileage']), "Bảo dưỡng chặn số km sai '{$bad_km}'");
}
// XSS tags inside mileage are stripped by sanitize_text_field
$p_xss_km = $base_booking;
$p_xss_km['mileage'] = '<script>alert(1)</script>12000';
[$v_xss_km, $e_xss_km] = vfvp_service_booking_validate($p_xss_km, $choices, $now);
$check(!isset($e_xss_km['mileage']) && $v_xss_km['mileage'] === '12000', 'Bảo dưỡng loại bỏ thẻ XSS khỏi mileage trước khi kiểm tra');

// Date & time fuzzing
foreach (['2026-12-19', '2026-02-29', '20-12-2026', 'invalid'] as $bad_date) {
    $p = $base_booking;
    $p['booking_date'] = $bad_date;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['booking_date']), "Bảo dưỡng chặn ngày không hợp lệ '{$bad_date}'");
}
foreach (['09:00', '10:00'] as $past_time_today) {
    $p = $base_booking;
    $p['booking_date'] = '2026-12-20';
    $p['booking_time'] = $past_time_today;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['booking_time']), "Bảo dưỡng chặn giờ quá khứ trong ngày '{$past_time_today}'");
}
foreach (['24:00', '12:60', 'abc', ''] as $bad_time) {
    $p = $base_booking;
    $p['booking_time'] = $bad_time;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['booking_time']), "Bảo dưỡng chặn định dạng giờ sai '{$bad_time}'");
}
$p = $base_booking;
$p['booking_date'] = '2026-12-20';
$p['booking_time'] = '10:01';
[, $e] = vfvp_service_booking_validate($p, $choices, $now);
$check(!isset($e['booking_time']), 'Bảo dưỡng chấp nhận giờ sau hiện tại trong ngày');

// Services, note, province, location, phone, email, terms fuzzing
foreach ([[''], [], ['invalid_svc']] as $idx => $bad_svcs) {
    $p = $base_booking;
    $p['services'] = $bad_svcs;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['services']), "Bảo dưỡng chặn danh sách dịch vụ sai #{$idx}");
}
$p = $base_booking; $p['note'] = str_repeat('a', 501);
[, $e] = vfvp_service_booking_validate($p, $choices, $now);
$check(isset($e['note']), 'Bảo dưỡng chặn ghi chú > 500 ký tự');

$p = $base_booking; $p['terms'] = '0';
[, $e] = vfvp_service_booking_validate($p, $choices, $now);
$check(isset($e['terms']), 'Bảo dưỡng bắt buộc tick đồng ý xử lý thông tin');

foreach (['bad-email', 'a@', str_repeat('a', 60) . '@' . str_repeat('b', 191) . '.com'] as $bad_em) {
    $p = $base_booking; $p['email'] = $bad_em;
    [, $e] = vfvp_service_booking_validate($p, $choices, $now);
    $check(isset($e['email']), "Bảo dưỡng chặn email sai '{$bad_em}'");
}

// Combinatorial valid regions x locations x service combinations (4 regions x 2 locations x 7 service combos = 56 checks)
$svc_combos = [
    [$choices['services'][0]],
    [$choices['services'][1]],
    [$choices['services'][2]],
    [$choices['services'][0], $choices['services'][1]],
    [$choices['services'][0], $choices['services'][2]],
    [$choices['services'][1], $choices['services'][2]],
    $choices['services'],
];
foreach ($choices['regions'] as $reg) {
    foreach (array_keys($choices['locations']) as $loc) {
        foreach ($svc_combos as $sc) {
            $p = $base_booking;
            $p['province'] = $reg;
            $p['location_type'] = $loc;
            $p['services'] = $sc;
            [, $e] = vfvp_service_booking_validate($p, $choices, $now);
            $check(empty($e), "Combo bảo dưỡng hợp lệ [{$reg}/{$loc}/" . count($sc) . "svcs]");
        }
    }
}

// -------------------------------------------------------------------------
// 8. VN MOBILE REGEX & PAYLOAD SECURITY FUZZING (~200 CASES) + LEAD/AFTER-SALES RESOLVERS
// -------------------------------------------------------------------------
$vn_mobile_regex = '/\A0[35789][0-9]{8}\z/';
$valid_prefixes = ['032','033','034','035','036','037','038','039','052','055','056','058','059','070','076','077','078','079','081','082','083','084','085','086','088','089','090','091','092','093','094','096','097','098','099'];
foreach ($valid_prefixes as $pfx) {
    $raw = $pfx . '1234567';
    $check(preg_match($vn_mobile_regex, $raw) === 1, "Regex VN chấp nhận đầu số {$pfx}");
    $norm_dot = preg_replace('/[\s.\-()]+/', '', $pfx . ' 123.4567');
    $check(preg_match($vn_mobile_regex, (string) $norm_dot) === 1, "Chuẩn hóa dấu chấm/cách đầu số {$pfx}");
    $intl = preg_replace('/^(?:\+?84|0084)/', '0', '+84' . substr($raw, 1));
    $check(preg_match($vn_mobile_regex, (string) $intl) === 1, "Chuẩn hóa +84 đầu số {$pfx}");
}

$bad_phones = [
    '', ' ', '0', '12345', '0123456789', '02438251234', '02838123456', '01691234567',
    '091234567', '09123456789', '0412345678', '0612345678', '0000000000', '0100000000',
    '09123abcde', '<script>alert(1)</script>', "0912345678' OR '1'='1", "0912345678\0",
    '０９１２３４５６７８', 'abcdefghij', "0912345678\nBcc: evil@attacker.com",
];
foreach ($bad_phones as $idx => $bad_ph) {
    $clean_ph = str_contains($bad_ph, "\0") ? '' : preg_replace('/[\s.\-()]+/', '', $bad_ph);
    $check(!is_string($clean_ph) || preg_match($vn_mobile_regex, $clean_ph) !== 1, "Chặn SĐT không hợp lệ / payload #{$idx}");
}

// Lead vehicles & After-sales vehicle catalogue boundary checks
$lead_opts = vfvp_lead_vehicle_options();
$as_opts = vfvp_after_sales_vehicles();
$check(count($lead_opts) === 14, 'Lead vehicle options trả đúng 14 xe bán hàng');
$check(count($as_opts) >= 15, 'After-sales vehicle options bao gồm cả xe cũ đã ngừng bán (' . count($as_opts) . ')');
foreach ($lead_opts as $lk => $lval) {
    $check(!empty($lval['slug']) && !empty($lval['name']), "Lead vehicle {$lk} đầy đủ metadata");
}
foreach (['', 'product-0', 'product-999999', '<script>alert(1)</script>', "' OR 1=1 --"] as $bad_key) {
    $check(!isset($lead_opts[$bad_key]) && !isset($as_opts[$bad_key]), "Không chấp nhận key xe giả mạo '{$bad_key}'");
}

// Verify wp_mail() is NOT hijacked for unrelated system mail
$probe_mail = ['to' => 'sysadmin@example.com', 'subject' => 'WordPress Password Reset', 'message' => 'Test', 'headers' => []];
$filtered_mail = apply_filters('wp_mail', $probe_mail);
$check(($filtered_mail['to'] ?? '') === 'sysadmin@example.com', 'wp_mail hệ thống không bị hijack sang email đại lý');

echo "--- BACKEND STRESS SUMMARY: PASS={$pass} FAIL={$fail} ---\n";
exit($fail === 0 ? 0 : 1);
