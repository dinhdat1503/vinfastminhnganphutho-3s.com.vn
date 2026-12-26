<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/lead-recipients.php';
require_once __DIR__ . '/after-sales-vehicles.php';

function vfvp_service_booking_choices() {
    $models = [];
    $legacy_model_keys = [];
    foreach (vfvp_after_sales_vehicles() as $key => $vehicle) {
        if (!$vehicle['service']) {
            continue;
        }
        $group = $vehicle['commercial'] ? 'Xe dịch vụ và thương mại' : 'Ô tô điện cá nhân';
        $models[$group][$key] = $vehicle['name'];
        if ($vehicle['booking_label'] !== '') {
            $legacy_model_keys[$vehicle['booking_label']] = $key;
        }
    }

    return [
        'models' => $models,
        'model_labels' => array_merge(...array_values($models)),
        'legacy_model_keys' => $legacy_model_keys,
        'services' => ['Bảo dưỡng', 'Sửa chữa chung', 'Đồng sơn'],
        'regions' => ['Phú Thọ', 'Vĩnh Phúc', 'Hà Nội', 'Khu vực khác'],
        'locations' => [
            'workshop' => 'Xưởng dịch vụ VinFast Minh Ngân',
            'mobile-service' => 'Dịch vụ sửa chữa lưu động',
        ],
    ];
}

function vfvp_service_booking_defaults() {
    return [
        'car_model' => '',
        'plate' => '',
        'mileage' => '',
        'services' => ['Bảo dưỡng'],
        'note' => '',
        'province' => 'Phú Thọ',
        'location_type' => 'workshop',
        'booking_date' => '',
        'booking_time' => '08:30',
        'fullname' => '',
        'phone' => '',
        'email' => '',
        'terms' => '',
    ];
}

function vfvp_service_booking_now() {
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
}

function vfvp_service_booking_validate(array $posted, array $choices, DateTimeImmutable $now) {
    $values = [];
    foreach (array_keys(vfvp_service_booking_defaults()) as $field) {
        $raw = $posted[$field] ?? '';
        if ($field === 'services') {
            $items = is_array($raw) ? $raw : [];
            $values[$field] = array_map(static function ($item) {
                return is_string($item) ? sanitize_text_field($item) : '';
            }, $items);
        } elseif (!is_string($raw)) {
            $values[$field] = '';
        } elseif ($field === 'email') {
            $values[$field] = trim($raw);
        } else {
            $values[$field] = $field === 'note' ? sanitize_textarea_field($raw) : sanitize_text_field($raw);
        }
    }

    $errors = [];
    if (!isset($choices['model_labels'][$values['car_model']])) {
        $values['car_model'] = $choices['legacy_model_keys'][$values['car_model']] ?? '';
    }
    if ($values['car_model'] === '') {
        $errors['car_model'] = 'Chọn mẫu xe cần bảo dưỡng.';
    }
    if ($values['plate'] === '' || mb_strlen($values['plate']) > 24) {
        $errors['plate'] = 'Nhập biển số xe tối đa 24 ký tự.';
    }
    if ($values['mileage'] !== '' && !preg_match('/\A[0-9]+(?:[ .,][0-9]{3})*\z/', $values['mileage'])) {
        $errors['mileage'] = 'Nhập số km bằng chữ số, ví dụ 12000.';
    }
    if (strlen($values['mileage']) > 16) {
        $errors['mileage'] = 'Số km dài quá giới hạn. Vui lòng kiểm tra lại.';
    }
    if (!$values['services'] || array_diff($values['services'], $choices['services'])) {
        $errors['services'] = 'Chọn ít nhất một dịch vụ trong danh sách.';
    }
    $values['services'] = array_values(array_unique($values['services']));
    if (mb_strlen($values['note']) > 500) {
        $errors['note'] = 'Ghi chú chỉ được tối đa 500 ký tự.';
    }
    if (!in_array($values['province'], $choices['regions'], true)) {
        $errors['province'] = 'Chọn khu vực.';
    }
    if (!isset($choices['locations'][$values['location_type']])) {
        $errors['location_type'] = 'Chọn hình thức bảo dưỡng.';
    }
    $day = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $values['booking_date'])
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $values['booking_date'], $now->getTimezone())
        : false;
    if (!$day || $day->format('Y-m-d') !== $values['booking_date'] || $day < $now->setTime(0, 0)) {
        $errors['booking_date'] = 'Chọn ngày từ hôm nay trở đi.';
    }
    if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $values['booking_time'])) {
        $errors['booking_time'] = 'Chọn giờ mong muốn.';
    } elseif ($values['booking_date'] === $now->format('Y-m-d') && $values['booking_time'] <= $now->format('H:i')) {
        $errors['booking_time'] = 'Chọn giờ sau thời điểm hiện tại.';
    }
    if ($values['fullname'] === '' || mb_strlen($values['fullname']) > 80) {
        $errors['fullname'] = 'Nhập họ tên tối đa 80 ký tự.';
    }
    $phone = preg_replace('/[\s.-]+/u', '', $values['phone']);
    if (!is_string($phone) || !preg_match('/\A[0-9]{10,11}\z/', $phone)) {
        $errors['phone'] = 'Nhập số điện thoại gồm 10 hoặc 11 chữ số.';
    } else {
        $values['phone'] = $phone;
    }
    if (!is_email($values['email']) || strlen($values['email']) > 254) {
        $errors['email'] = 'Nhập địa chỉ email hợp lệ.';
    }
    if ($values['terms'] !== '1') {
        $errors['terms'] = 'Xác nhận đồng ý cho đại lý xử lý thông tin để tiếp nhận yêu cầu.';
    }

    return [$values, $errors];
}

function vfvp_service_booking_send(array $values, array $choices, array $dealer) {
    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    if (!$recipients) {
        return false;
    }

    $subject = '[DỊCH VỤ] Yêu cầu đặt lịch bảo dưỡng';
    $sender = is_email(VFVP_SMTP_USERNAME) ? VFVP_SMTP_USERNAME : get_option('admin_email');
    $headers = [
        'X-VinFast-Form: service-booking',
        'Content-Type: text/plain; charset=UTF-8',
    ];
    if (is_email($sender)) {
        $headers[] = 'From: ' . $dealer['name'] . ' <' . $sender . '>';
    }
    $body = implode("\n", [
        'Yêu cầu đặt lịch bảo dưỡng tại ' . $dealer['name'],
        '',
        'Mẫu xe: ' . $choices['model_labels'][$values['car_model']],
        'Biển số: ' . $values['plate'],
        'Số km: ' . $values['mileage'],
        'Dịch vụ: ' . implode(', ', $values['services']),
        'Ghi chú: ' . $values['note'],
        'Khu vực: ' . $values['province'],
        'Hình thức: ' . $choices['locations'][$values['location_type']],
        'Thời gian mong muốn: ' . $values['booking_date'] . ' ' . $values['booking_time'] . ' (giờ Việt Nam)',
        '',
        'Họ và tên: ' . $values['fullname'],
        'Điện thoại: ' . $values['phone'],
        'Email liên hệ: ' . $values['email'],
    ]);

    return wp_mail($recipients, $subject, $body, $headers);
}

function vfvp_service_booking_result(array $posted, array $choices, DateTimeImmutable $now, array $dealer) {
    // A top-level car_model would be read as the catalogue post type's public query variable.
    $fields = $posted['vf_booking'] ?? [];
    [$values, $errors] = vfvp_service_booking_validate(is_array($fields) ? $fields : [], $choices, $now);
    $nonce = $posted['vf_booking_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce($nonce, 'vf_booking_submit')) {
        return [$values, [], 'Phiên đăng ký đã hết hạn. Vui lòng tải lại trang rồi thử lại.', 403];
    }
    if ($errors) {
        return [$values, $errors, 'Vui lòng kiểm tra thông tin được đánh dấu.', 422];
    }
    $lead_id = 0;
    if (function_exists('vfvp_record_lead')) {
        $car_label = $choices['model_labels'][$values['car_model']] ?? $values['car_model'];
        $note_parts = array_filter([
            'Biển số: ' . $values['plate'],
            $values['mileage'] !== '' ? 'Số km: ' . $values['mileage'] : '',
            'Dịch vụ: ' . implode(', ', $values['services']),
            'Khu vực: ' . $values['province'],
            'Hình thức: ' . ($choices['locations'][$values['location_type']] ?? $values['location_type']),
            'Lịch hẹn: ' . $values['booking_date'] . ' ' . $values['booking_time'],
            $values['note'] !== '' ? 'Ghi chú: ' . $values['note'] : '',
        ]);
        $lead_id = (int) vfvp_record_lead([
            'source'    => 'service_booking',
            'name'      => $values['fullname'],
            'phone'     => $values['phone'],
            'email'     => $values['email'],
            'car_model' => $car_label,
            'note'      => implode(' | ', $note_parts),
        ]);
    }

    $mail_sent = (bool) vfvp_service_booking_send($values, $choices, $dealer);
    if (!$mail_sent && $lead_id <= 0) {
        return [$values, [], 'Chưa gửi được yêu cầu. Vui lòng thử lại hoặc gọi ' . $dealer['phone'] . ' để được hỗ trợ.', 503];
    }

    return [$values, [], vfvp_service_booking_confirmation(), 200];
}

function vfvp_service_booking_confirmation() {
    return 'Đã gửi yêu cầu đến đại lý. Xưởng dịch vụ sẽ liên hệ xác nhận lịch hẹn.';
}
