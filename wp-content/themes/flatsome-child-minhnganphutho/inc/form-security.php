<?php
/**
 * Helper bảo mật dùng chung cho toàn bộ biểu mẫu Lead / Hậu mãi.
 *
 * Bao gồm: chuẩn hóa & kiểm tra SĐT di động Việt Nam 10 chữ số,
 * Honeypot chống bot, Transient Rate Limiting theo IP (45s),
 * và xử lý AJAX Form Đăng ký tư vấn Footer.
 */
defined('ABSPATH') || exit;

/**
 * Chuẩn hóa và kiểm tra SĐT di động Việt Nam 10 chữ số (bắt đầu bằng 03, 05, 07, 08, 09).
 *
 * @param mixed $raw Số điện thoại thô.
 * @return string Chuỗi 10 chữ số hợp lệ hoặc chuỗi rỗng nếu sai định dạng.
 */
function vfvp_normalize_vn_phone($raw) {
    if (!is_string($raw) || preg_match('/[\x00-\x1F\x7F]/', $raw)) {
        return '';
    }
    $clean = preg_replace('/[\s.\-()]+/u', '', trim($raw));
    if (!is_string($clean) || $clean === '') {
        return '';
    }
    if (strpos($clean, '+84') === 0) {
        $clean = '0' . substr($clean, 3);
    } elseif (strpos($clean, '84') === 0 && strlen($clean) === 11) {
        $clean = '0' . substr($clean, 2);
    }
    if (!preg_match('/\A0[35789][0-9]{8}\z/', $clean)) {
        return '';
    }
    return $clean;
}

/**
 * Lấy IP của client hiện tại để phục vụ giới hạn tần suất (Rate Limiting).
 */
function vfvp_form_client_ip() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field((string) $_SERVER['REMOTE_ADDR']) : '';
    return $ip !== '' ? $ip : 'unknown';
}

function vfvp_form_rate_limit_key($scope, $ip = '') {
    $ip = $ip !== '' ? $ip : vfvp_form_client_ip();
    return 'vf_rate_' . md5($scope . '|' . $ip);
}

function vfvp_form_is_rate_limited($scope, $ip = '') {
    return (bool) get_transient(vfvp_form_rate_limit_key($scope, $ip));
}

function vfvp_form_mark_rate_limited($scope, $cooldown_seconds = 45, $ip = '') {
    set_transient(vfvp_form_rate_limit_key($scope, $ip), 1, max(1, (int) $cooldown_seconds));
}

function vfvp_form_honeypot_tripped($field = 'vf_hp_check') {
    $val = $_POST[$field] ?? '';
    return is_string($val) ? trim($val) !== '' : !empty($val);
}

function vfvp_honeypot_input_html($field = 'vf_hp_check') {
    return sprintf(
        '<div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;pointer-events:none;" aria-hidden="true">'
        . '<label for="%1$s">Không điền ô này</label>'
        . '<input type="text" id="%1$s" name="%2$s" value="" tabindex="-1" autocomplete="off">'
        . '</div>',
        esc_attr($field . '_' . wp_rand(100, 999)),
        esc_attr($field)
    );
}

add_action('wp_ajax_vf_submit_footer_service_form', 'vfvp_handle_footer_service_form');
add_action('wp_ajax_nopriv_vf_submit_footer_service_form', 'vfvp_handle_footer_service_form');

/**
 * Xử lý AJAX Form Tư vấn chân trang (Cột 4 Footer) — Nonce, Honeypot, Rate Limit 45s, gửi mail thật + lưu CRM.
 */
function vfvp_handle_footer_service_form() {
    if (!isset($_POST['vf_consult_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vf_consult_nonce'])), 'vf_footer_consult_nonce')) {
        wp_send_json_error([
            'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang rồi thử lại.',
        ], 403);
    }

    if (vfvp_form_honeypot_tripped('vf_hp_check')) {
        wp_send_json_error([
            'message' => 'Yêu cầu không hợp lệ. Vui lòng thử lại.',
        ], 400);
    }

    $client_ip = vfvp_form_client_ip();
    if (vfvp_form_is_rate_limited('footer_consult', $client_ip)) {
        wp_send_json_error([
            'message' => 'Hệ thống đã tiếp nhận yêu cầu trước đó. Vui lòng đợi 45 giây trước khi gửi lại.',
        ], 429);
    }

    $clean_phone = vfvp_normalize_vn_phone(wp_unslash($_POST['phone'] ?? ''));
    if ($clean_phone === '') {
        wp_send_json_error([
            'message' => 'Vui lòng nhập số điện thoại di động Việt Nam hợp lệ (10 chữ số, bắt đầu bằng 03/05/07/08/09).',
        ], 422);
    }

    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : ['name' => 'VinFast Minh Ngân Phú Thọ 3S', 'phone' => '0981 33 55 22'];
    $lead_source = sanitize_text_field(wp_unslash($_POST['lead_source'] ?? 'footer_web_service_consultation'));
    $recipients  = function_exists('vfvp_get_lead_recipients') ? vfvp_get_lead_recipients() : [];
    if (empty($recipients)) {
        wp_send_json_error([
            'message' => 'Chưa cấu hình hộp thư tiếp nhận. Quý khách vui lòng gọi trực tiếp ' . $dealer['phone'] . '.',
        ], 503);
    }

    $time    = current_time('d/m/Y H:i:s');
    $subject = "[TƯ VẤN FOOTER] Yêu cầu gọi lại từ SĐT {$clean_phone}";
    $body    = "YÊU CẦU ĐĂNG KÝ TƯ VẤN TỪ CHÂN TRANG WEBSITE " . mb_strtoupper($dealer['name']) . "\n"
             . "-----------------------------------------------------------------\n"
             . "Số điện thoại khách hàng: {$clean_phone}\n"
             . "Nguồn tiếp nhận: {$lead_source}\n"
             . "Thời gian tiếp nhận: {$time}\n"
             . "Địa chỉ IP: {$client_ip}\n"
             . "-----------------------------------------------------------------\n";

    $from_addr = function_exists('vfvp_get_safe_mail_from_address')
        ? vfvp_get_safe_mail_from_address('no-reply')
        : 'no-reply@vinfastminhnganphutho-3s.local';
    $headers = [
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . $dealer['name'] . ' <' . $from_addr . '>',
        'X-VinFast-Form: footer-consultation',
    ];

    $lead_id = 0;
    if (function_exists('vfvp_record_lead')) {
        $opt_name = isset($_POST['name']) ? sanitize_text_field(wp_unslash((string) $_POST['name'])) : '';
        $lead_id = (int) vfvp_record_lead([
            'source' => 'footer_service',
            'name'   => $opt_name !== '' ? $opt_name : 'Khách hàng Footer',
            'phone'  => $clean_phone,
            'note'   => 'Nguồn: ' . $lead_source,
        ]);
    }

    $mail_sent = !empty($recipients) && (bool) wp_mail($recipients, $subject, $body, $headers);
    if (!$mail_sent && $lead_id <= 0) {
        wp_send_json_error([
            'message' => 'Chưa gửi được yêu cầu do lỗi hệ thống thư. Quý khách vui lòng gọi ' . $dealer['phone'] . '.',
        ], 500);
    }

    vfvp_form_mark_rate_limited('footer_consult', 45, $client_ip);

    wp_send_json_success([
        'message' => 'Đăng ký thành công! Chuyên viên ' . $dealer['name'] . ' sẽ liên hệ số ' . $clean_phone . ' trong ít phút.',
    ]);
}

/**
 * Kiểm tra SĐT di động Việt Nam 10 chữ số cho Contact Form 7.
 *
 * @param WPCF7_Validation $result
 * @param WPCF7_Submission $submission
 * @param string           $field_name
 * @return WPCF7_Validation
 */
function vfvp_cf7_validate_vn_phone($result, $submission, $field_name = 'your-tel') {
    if (!$result || !$submission || !$result->is_valid($field_name)) {
        return $result;
    }

    $posted = $submission->get_posted_data($field_name);
    if (is_array($posted)) {
        $posted = reset($posted);
    }
    $raw = is_scalar($posted) ? trim((string) $posted) : '';

    if (vfvp_normalize_vn_phone($raw) === '') {
        $result->invalidate(
            $field_name,
            'Vui lòng nhập số điện thoại di động Việt Nam hợp lệ (10 số, bắt đầu bằng 03/05/07/08/09).'
        );
    }

    return $result;
}

/**
 * Chốt chặn trước khi gửi mail Contact Form 7: demo mode, skip_mail, email nhận và Rate Limit 45s.
 *
 * @param WPCF7_ContactForm $contact_form
 * @param bool              $abort
 * @param WPCF7_Submission  $submission
 * @param string            $rate_scope
 */
function vfvp_cf7_before_send_guard($contact_form, &$abort, $submission, $rate_scope) {
    if ($abort || !$contact_form || !$submission) {
        return;
    }

    if ($contact_form->in_demo_mode() || (method_exists($contact_form, 'is_true') && $contact_form->is_true('skip_mail'))) {
        return;
    }

    $recipients = function_exists('vfvp_get_lead_recipients') ? vfvp_get_lead_recipients() : [];
    if (empty($recipients)) {
        $dealer_phone = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile()['phone'] : '0981 33 55 22';
        $abort = true;
        $submission->set_status('aborted');
        $submission->set_response('Hệ thống chưa cấu hình hộp thư tiếp nhận. Quý khách vui lòng gọi trực tiếp ' . $dealer_phone . '.');
        return;
    }

    if (vfvp_form_is_rate_limited($rate_scope)) {
        $abort = true;
        $submission->set_status('aborted');
        $submission->set_response('Bạn vừa gửi yêu cầu trước đó. Vui lòng đợi 45 giây trước khi gửi lại.');
    }
}
