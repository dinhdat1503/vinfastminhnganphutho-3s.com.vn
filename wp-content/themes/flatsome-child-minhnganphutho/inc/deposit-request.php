<?php
defined('ABSPATH') || exit;

function vfvp_deposit_labels() {
    return [
        'battery' => ['thue' => 'Thuê pin hàng tháng', 'mua' => 'Mua xe kèm pin'],
        'payment' => [
            'consultation' => 'Cần được tư vấn',
            'showroom'     => 'Trao đổi tại showroom',
            'transfer'     => 'Tư vấn chuyển khoản',
            'financing'    => 'Tư vấn trả góp',
        ],
    ];
}

function vfvp_deposit_catalogue() {
    $plain_text = static fn($value) => is_string($value)
        ? sanitize_text_field(wp_specialchars_decode($value, ENT_QUOTES)) : '';
    $image_url = static fn($value) => is_string($value) ? esc_url_raw($value, ['http', 'https']) : '';
    $catalogue = [];
    foreach (VF_Vehicle_Repository::get_all_cars() as $slug => $car) {
        if (($car['status'] ?? '') === 'BLOCKED') {
            continue;
        }

        $key = $car['legacy_key'] ?? (empty($car['post_id']) ? $slug : 'product-' . $car['post_id']);
        $variants = [];
        foreach ($car['variants'] ?? [] as $variant) {
            if (!is_array($variant) || !VF_Vehicle_Repository::is_variant_active($variant)) {
                continue;
            }
            $id = $variant['variant_id'] ?? '';
            if (is_string($id) && preg_match('/\A[a-z0-9][a-z0-9_-]*\z/', $id)) {
                $variants[$id] = ['name' => $plain_text($variant['name'] ?? '') ?: $id];
            }
        }

        $colors = [];
        foreach ($car['colors'] ?? [] as $color) {
            if (!in_array($color['available'] ?? true, [true, 1, '1', 'true'], true)) {
                continue;
            }
            $name = $plain_text($color['name'] ?? '');
            $id = sanitize_title($name);
            if ($id !== '') {
                $hex = $color['hex'] ?? '';
                $colors[$id] = [
                    'name' => $name,
                    'hex' => is_string($hex) ? (sanitize_hex_color($hex) ?: '') : '',
                    'image' => $image_url($color['image'] ?? ''),
                ];
            }
        }

        $amount = $car['deposit_amount'] ?? null;
        $catalogue[$key] = [
            'slug' => $slug,
            'name' => $plain_text($car['name']),
            'segment' => $plain_text($car['segment'] ?? ''),
            'description' => $plain_text(($car['tagline'] ?? '') ?: ($car['segment'] ?? '')),
            'image' => $image_url($car['image'] ?? ''),
            'status' => ($car['status'] ?? '') === 'COMING_SOON' ? 'Sắp ra mắt' : 'Danh mục xe',
            'variants' => $variants,
            'colors' => $colors,
            'deposit' => $amount ? VF_Vehicle_Repository::format_price($amount) : 'Liên hệ xác nhận',
        ];
    }
    return $catalogue;
}

add_action('wp_ajax_vf_submit_deposit_form', 'vfvp_handle_deposit_form_ajax');
add_action('wp_ajax_nopriv_vf_submit_deposit_form', 'vfvp_handle_deposit_form_ajax');
function vfvp_handle_deposit_form_ajax() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_send_json_error(['message' => 'Phương thức gửi yêu cầu không hợp lệ.'], 405);
    }
    if (!is_string($_POST['vf_deposit_nonce_field'] ?? null)
        || !check_ajax_referer('vf_deposit_nonce', 'vf_deposit_nonce_field', false)) {
        wp_send_json_error(['message' => 'Vui lòng tải lại trang rồi gửi yêu cầu.'], 403);
    }

    $read = static function ($field) {
        $value = $_POST[$field] ?? '';
        return is_string($value) ? trim(wp_unslash($value)) : null;
    };
    $name = sanitize_text_field($read('customer_name') ?? '');
    $phone = vfvp_test_drive_phone($read('customer_phone'));
    $email = $read('customer_email');
    $location = sanitize_text_field($read('delivery_location') ?? '');
    $note = sanitize_textarea_field($read('customer_note') ?? '');
    if ($name === '' || mb_strlen($name) > 100 || !$phone || $email === null
        || ($email !== '' && (strlen($email) > 254 || !is_email($email)))) {
        wp_send_json_error(['message' => 'Vui lòng kiểm tra họ tên, số điện thoại và email liên hệ.'], 422);
    }
    if (mb_strlen($location) > 150 || mb_strlen($note) > 500) {
        wp_send_json_error(['message' => 'Vui lòng rút gọn địa điểm nhận xe hoặc ghi chú.'], 422);
    }

    $catalogue = vfvp_deposit_catalogue();
    $car = $catalogue[$read('car_model') ?? ''] ?? null;
    $variant = $car['variants'][$read('car_variant') ?? '']['name'] ?? '';
    if (!$car || $variant === '') {
        wp_send_json_error(['message' => 'Vui lòng tải lại trang và chọn dòng xe, phiên bản hiện có.'], 422);
    }

    $color_key = $read('car_color');
    $color = $color_key === '' ? 'Chưa chọn' : ($car['colors'][$color_key]['name'] ?? '');
    $labels = vfvp_deposit_labels();
    $battery = $labels['battery'][$read('battery_type') ?? ''] ?? '';
    $payment = $labels['payment'][$read('payment_type') ?? ''] ?? '';
    if ($color === '' || $battery === '' || $payment === '') {
        wp_send_json_error(['message' => 'Vui lòng kiểm tra màu, hình thức pin và nhu cầu tư vấn.'], 422);
    }

    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/dealer-profile.php';
    $subject = '[YÊU CẦU ĐẶT CỌC] ' . $car['name'] . ' - ' . $variant;
    $body = implode("\n", [
        'Yêu cầu đặt cọc gửi đến ' . $dealer['name'],
        '',
        'Họ và tên: ' . $name,
        'Số điện thoại: ' . $phone,
        'Email: ' . $email,
        'Dòng xe: ' . $car['name'],
        'Phiên bản: ' . $variant,
        'Hình thức pin: ' . $battery,
        'Màu ngoại thất: ' . $color,
        'Tiền cọc tham chiếu: ' . $car['deposit'],
        'Nhu cầu tư vấn: ' . $payment,
        'Khu vực nhận xe: ' . $location,
        'Ghi chú: ' . $note,
        'Thời điểm gửi: ' . current_time('d/m/Y H:i:s'),
    ]);
    $sender = is_email(VFVP_SMTP_USERNAME) ? VFVP_SMTP_USERNAME : get_option('admin_email');
    $headers = [
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . $dealer['name'] . ' <' . $sender . '>',
        'X-VinFast-Form: deposit-request',
    ];
    if ($email !== '') {
        $headers[] = 'Reply-To: ' . $email;
    }
    $lead_id = 0;
    if (function_exists('vfvp_record_lead')) {
        $note_parts = array_filter([
            'Pin: ' . $battery,
            'Màu: ' . $color,
            'Cọc tham chiếu: ' . $car['deposit'],
            'Tư vấn: ' . $payment,
            $location !== '' ? 'Khu vực: ' . $location : '',
            $note !== '' ? 'Ghi chú: ' . $note : '',
        ]);
        $lead_id = (int) vfvp_record_lead([
            'source'    => 'deposit_request',
            'name'      => $name,
            'phone'     => $phone,
            'email'     => $email,
            'car_model' => $car['name'] . ' - ' . $variant,
            'note'      => implode(' | ', $note_parts),
        ]);
    }

    $mail_sent = !empty($recipients) && (bool) wp_mail($recipients, $subject, $body, $headers);
    if (!$mail_sent && $lead_id <= 0) {
        wp_send_json_error(['message' => 'Chưa gửi được yêu cầu. Vui lòng thử lại sau.'], 503);
    }

    wp_send_json_success(['message' => 'Đã gửi yêu cầu đặt cọc. Đại lý sẽ liên hệ để xác nhận thông tin.']);
}
