<?php
defined('ABSPATH') || exit;

const VFVP_PRICE_RECORD_TYPE = 'vf_price_record';
const VFVP_PRICE_RECORD_CAP = 'manage_woocommerce';

function vfvp_register_price_records() {
    register_post_type(VFVP_PRICE_RECORD_TYPE, [
        'label' => 'Hồ sơ giá',
        'public' => false,
        'publicly_queryable' => false,
        'show_ui' => false,
        'show_in_rest' => false,
        'exclude_from_search' => true,
        'can_export' => false,
        'rewrite' => false,
        'query_var' => false,
        'supports' => false,
        // Records are written only through the confirmation action.
        'capabilities' => [
            'create_posts' => 'do_not_allow',
            'edit_post' => 'do_not_allow',
            'edit_posts' => 'do_not_allow',
            'delete_post' => 'do_not_allow',
        ],
    ]);
}
add_action('init', 'vfvp_register_price_records');

function vfvp_price_record_types() {
    return ['quote' => ['label' => 'Báo giá', 'prefix' => 'BG'],
        'deposit' => ['label' => 'Hồ sơ cọc', 'prefix' => 'DC']];
}

function vfvp_price_record_pin_labels() {
    return ['thue' => 'Thuê pin', 'mua' => 'Mua xe kèm pin'];
}

function vfvp_price_record_vehicles() {
    $vehicles = [];
    foreach (VF_Vehicle_Repository::get_all_cars() as $slug => $car) {
        $id = (int) ($car['post_id'] ?? 0);
        if ($id && get_post_type($id) === 'product' && ($car['status'] ?? '') !== 'BLOCKED') {
            $car['slug'] = $slug;
            $vehicles[$id] = $car;
        }
    }
    return $vehicles;
}

function vfvp_price_record_offers(array $car) {
    $options = [];
    $variants = array_column($car['variants'] ?? [], null, 'variant_id');
    foreach (VF_Vehicle_Repository::get_public_price_options_for_car($car) as $offer) {
        if (!preg_match('/\A([a-z0-9][a-z0-9_-]*)-(thue|mua)\z/', $offer['id'], $parts)) {
            continue;
        }
        [, $variant, $pin] = $parts;
        $label = $variants[$variant]['name'] ?? $variant;
        $options[$offer['id']] = [
            'variant_id' => $variant,
            'variant_name' => sanitize_text_field(wp_specialchars_decode($label, ENT_QUOTES)),
            'pin' => $pin,
            'vehicle_price' => $offer['price'],
        ];
    }
    return $options;
}

function vfvp_price_record_snapshot($kind, $product_id, $offer_id) {
    if (!isset(vfvp_price_record_types()[$kind])) {
        return new WP_Error('vf_price_kind', 'Chọn loại hồ sơ hợp lệ.', ['status' => 422]);
    }

    $car = vfvp_price_record_vehicles()[$product_id] ?? null;
    $offer = $car ? (vfvp_price_record_offers($car)[$offer_id] ?? null) : null;
    if (!$offer) {
        return new WP_Error('vf_price_unavailable', 'Phiên bản và hình thức pin cần có giá đã duyệt và đang hiển thị công khai.', ['status' => 422]);
    }

    $deposit = $kind === 'deposit' ? ($car['deposit_amount'] ?? null) : null;
    if ($kind === 'deposit' && (!is_int($deposit) || $deposit < 1)) {
        return new WP_Error('vf_deposit_unavailable', 'Nhập tiền cọc tham chiếu đã được xác nhận trong Product trước khi lập hồ sơ cọc.', ['status' => 422]);
    }

    return [
        'version' => 1,
        'kind' => $kind,
        'product_id' => (int) $product_id,
        'model_slug' => $car['slug'],
        'model_name' => sanitize_text_field(wp_specialchars_decode($car['name'], ENT_QUOTES)),
        'deposit_amount' => $deposit,
        'currency' => 'VND',
    ] + $offer;
}

function vfvp_price_record_fingerprint(array $snapshot) {
    return hash('sha256', wp_json_encode($snapshot));
}

function vfvp_price_record_read($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== VFVP_PRICE_RECORD_TYPE || $post->post_status !== 'private') {
        return null;
    }

    $record = json_decode($post->post_content, true);
    if (!is_array($record) || ($record['version'] ?? null) !== 1
        || !is_string($record['kind'] ?? null) || !is_string($record['pin'] ?? null)
        || !isset(vfvp_price_record_types()[$record['kind'] ?? ''])
        || !isset(vfvp_price_record_pin_labels()[$record['pin'] ?? ''])
        || !isset($record['vehicle_price'], $record['model_name'], $record['model_slug'],
            $record['variant_id'], $record['variant_name'], $record['currency'], $record['product_id'], $record['created_at'])
        || !array_key_exists('deposit_amount', $record)
        || !is_int($record['vehicle_price']) || $record['vehicle_price'] < 1
        || ($record['kind'] === 'deposit' && (!is_int($record['deposit_amount']) || $record['deposit_amount'] < 1))) {
        return null;
    }

    $record['id'] = $post->ID;
    $record['code'] = vfvp_price_record_types()[$record['kind']]['prefix'] . '-' . $post->ID;
    return $record;
}

function vfvp_price_record_find($code) {
    if (!preg_match('/\A(?:BG|DC)-([1-9][0-9]*)\z/', $code, $matches)) {
        return null;
    }
    $id = filter_var($matches[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $record = $id ? vfvp_price_record_read($id) : null;
    return $record && $record['code'] === $code ? $record : null;
}

function vfvp_price_record_create($kind, $product_id, $offer_id, $token, $fingerprint) {
    global $wpdb;
    if (!current_user_can(VFVP_PRICE_RECORD_CAP)) {
        return new WP_Error('vf_price_permission', 'Tài khoản này chưa có quyền lập hồ sơ giá.', ['status' => 403]);
    }
    $failure = new WP_Error('vf_price_save', 'Chưa lưu được hồ sơ. Vui lòng thử lại.', ['status' => 503]);
    if (!wp_is_uuid($token, 4) || !preg_match('/\A[a-f0-9]{64}\z/', $fingerprint)) {
        return new WP_Error('vf_price_confirmation', 'Mở lại bản xem trước rồi xác nhận lập hồ sơ.', ['status' => 422]);
    }

    $author = get_current_user_id();
    $slug = 'vf-' . $author . '-' . strtolower($token);
    $lock = 'vfpr_' . substr(hash('sha256', $wpdb->posts . '/' . $slug), 0, 59);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock)) !== '1') {
        return $failure;
    }

    try {
        $existing = get_posts([
            'name' => $slug,
            'post_status' => 'private',
            'post_type' => VFVP_PRICE_RECORD_TYPE,
            'numberposts' => 1,
            'fields' => 'ids',
            'cache_results' => false,
        ]);
        if ($existing) {
            $record = vfvp_price_record_read($existing[0]);
            if (!$record) {
                return $failure;
            }
            $saved_snapshot = array_diff_key($record, array_flip(['id', 'code', 'created_at']));
            return hash_equals(vfvp_price_record_fingerprint($saved_snapshot), $fingerprint)
                ? $record
                : new WP_Error('vf_price_conflict', 'Mã xác nhận này đã được dùng. Mở bản xem trước mới để lập hồ sơ khác.', ['status' => 409]);
        }

        $snapshot = vfvp_price_record_snapshot($kind, $product_id, $offer_id);
        if (is_wp_error($snapshot)) {
            return $snapshot;
        }
        if (!hash_equals(vfvp_price_record_fingerprint($snapshot), $fingerprint)) {
            return new WP_Error('vf_price_changed', 'Dữ liệu Product đã thay đổi. Vui lòng xem trước mức mới rồi xác nhận lại.', ['status' => 409]);
        }

        $snapshot['created_at'] = gmdate('Y-m-d\TH:i:s\Z');
        $json = wp_json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json === false) {
            return $failure;
        }

        $id = wp_insert_post(wp_slash([
            'post_type' => VFVP_PRICE_RECORD_TYPE,
            'post_status' => 'private',
            'post_author' => $author,
            'post_title' => vfvp_price_record_types()[$kind]['label'],
            'post_name' => $slug,
            'post_content' => $json,
        ]), true);
        if (is_wp_error($id) || !$id) {
            return $failure;
        }
        return vfvp_price_record_read($id) ?? $failure;
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}
