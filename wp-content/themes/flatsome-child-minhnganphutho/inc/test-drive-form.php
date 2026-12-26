<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/lead-recipients.php';

const VFVP_TEST_DRIVE_FORM_TITLE = 'Đăng Ký Lái Thử VinFast Minh Ngân Phú Thọ';
const VFVP_TEST_DRIVE_ALT_TITLE = 'Đăng ký lái thử VinFast Minh Ngân';
const VFVP_TEST_DRIVE_MAIL_HEADER = 'X-VinFast-Form: test-drive';

function vfvp_is_test_drive_form($contact_form) {
    return $contact_form instanceof WPCF7_ContactForm
        && in_array($contact_form->title(), [VFVP_TEST_DRIVE_FORM_TITLE, VFVP_TEST_DRIVE_ALT_TITLE], true);
}

function vfvp_get_test_drive_form() {
    if (!function_exists('wpcf7_get_contact_form_by_title')) {
        return null;
    }

    return wpcf7_get_contact_form_by_title(VFVP_TEST_DRIVE_FORM_TITLE)
        ?: wpcf7_get_contact_form_by_title(VFVP_TEST_DRIVE_ALT_TITLE);
}

function vfvp_test_drive_locations() {
    return ['Tại showroom', 'Tận nhà'];
}

function vfvp_test_drive_form_fields($markup) {
    $markup = strtr($markup, [
        '<label>Họ và tên *</label>' => '<label for="vf-td-name">Họ và tên *</label>',
        '[text* your-name placeholder' => '[text* your-name id:vf-td-name autocomplete:name maxlength:100 placeholder',
        '<label>Số điện thoại *</label>' => '<label for="vf-td-phone">Số điện thoại *</label>',
        '[tel* your-tel placeholder' => '[tel* your-tel id:vf-td-phone autocomplete:tel maxlength:24 placeholder',
        '<label>Dòng xe muốn lái thử *</label>' => '<label for="vf-td-model">Dòng xe muốn lái thử *</label>',
        '[select* car-model "' => '[select* car-model id:vf-td-model "',
        '<label>Hình thức mua xe</label>' => '<label for="vf-td-payment">Hình thức mua xe</label>',
        '[select payment-method "' => '[select payment-method id:vf-td-payment "',
        '<label>Ghi chú / Yêu cầu lái thử</label>' => '<label for="vf-td-note">Ghi chú / Yêu cầu lái thử</label>',
        '[textarea your-message x3' => '[textarea your-message id:vf-td-note maxlength:500 x3',
    ]);

    if (preg_match('/\[(?:select|radio)\*?\s+drive-location(?:\s|\])/', $markup)) {
        return $markup;
    }

    $locations = '"' . implode('" "', vfvp_test_drive_locations()) . '"';
    $field = '<div class="vf-cf7-field-group full-width"><label for="vf-td-location">Địa điểm lái thử *</label>'
        . '[select* drive-location id:vf-td-location first_as_label "Chọn địa điểm lái thử" ' . $locations . ']'
        . "</div>\n";
    $submit = strpos($markup, '<div class="vf-cf7-submit-wrap');

    return $submit === false ? $field . $markup : substr_replace($markup, $field, $submit, 0);
}

add_filter('wpcf7_contact_form_property_form', function ($markup, $contact_form) {
    return vfvp_is_test_drive_form($contact_form) && !is_admin() ? vfvp_test_drive_form_fields($markup) : $markup;
}, 10, 2);

function vfvp_test_drive_unavailable_message() {
    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/dealer-profile.php';
    return 'Gửi yêu cầu thất bại. Vui lòng thử lại hoặc gọi ' . $dealer['phone'] . ' để được hỗ trợ.';
}

add_filter('wpcf7_contact_form_property_messages', function ($messages, $contact_form) {
    if (!vfvp_is_test_drive_form($contact_form)) {
        return $messages;
    }

    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/dealer-profile.php';
    $dealer_name = trim((string) ($dealer['name'] ?? 'VinFast Minh Ngân'));
    return array_replace((array) $messages, [
        'mail_sent_ok' => 'Đăng ký thành công! Tư vấn viên ' . $dealer_name . ' sẽ liên hệ trong 15 phút.',
        'mail_sent_ng' => vfvp_test_drive_unavailable_message(),
        'validation_error' => 'Vui lòng kiểm tra các mục được đánh dấu.',
        'invalid_required' => 'Vui lòng điền mục này.',
        'invalid_tel' => 'Vui lòng nhập số di động Việt Nam gồm 10 chữ số.',
    ]);
}, 10, 2);

add_filter('wpcf7_form_hidden_fields', function ($fields) {
    $form = wpcf7_get_current_contact_form();
    if (vfvp_is_test_drive_form($form)) {
        $fields['_vf_test_drive_nonce'] = wp_create_nonce('vf_test_drive_' . $form->id());
    }
    return $fields;
});

function vfvp_test_drive_phone($phone) {
    if (!is_string($phone)) {
        return '';
    }

    $phone = preg_replace('/[\s.-]+/u', '', $phone);
    return is_string($phone) && preg_match('/\A0[35789][0-9]{8}\z/', $phone) ? $phone : '';
}

function vfvp_test_drive_value($submission, $field) {
    $value = $submission->get_posted_data($field);
    if (is_array($value) && count($value) === 1) {
        $value = reset($value);
    }

    return is_string($value) ? $value : '';
}

add_filter('wpcf7_validate', function ($result) {
    $submission = WPCF7_Submission::get_instance();
    if (!$submission || !vfvp_is_test_drive_form($submission->get_contact_form())) {
        return $result;
    }

    if (!vfvp_test_drive_phone($submission->get_posted_data('your-tel'))) {
        $result->invalidate('your-tel', 'Nhập số di động Việt Nam gồm 10 chữ số, bắt đầu bằng 0.');
    }
    if (!in_array(vfvp_test_drive_value($submission, 'drive-location'), vfvp_test_drive_locations(), true)) {
        $result->invalidate('drive-location', 'Chọn lái thử tại showroom hoặc tận nhà.');
    }

    return $result;
}, 20);

function vfvp_test_drive_recipients() {
    if (defined('VFVP_TEST_DRIVE_RECIPIENTS')) {
        $custom = vfvp_dual_recipient_list(VFVP_TEST_DRIVE_RECIPIENTS);
        if (!empty($custom)) {
            return $custom;
        }
    }
    return function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
}

add_action('wpcf7_before_send_mail', function ($contact_form, &$abort, $submission) {
    if ($abort || !vfvp_is_test_drive_form($contact_form)) {
        return;
    }

    $nonce = $_POST['_vf_test_drive_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'vf_test_drive_' . $contact_form->id())) {
        $abort = true;
        $submission->set_response('Phiên đăng ký đã hết hạn. Vui lòng tải lại trang rồi thử lại.');
        return;
    }

    if (!vfvp_test_drive_recipients() || $contact_form->in_demo_mode() || $contact_form->is_true('skip_mail')) {
        $abort = true;
        $submission->set_response(vfvp_test_drive_unavailable_message());
    }
}, 10, 3);

function vfvp_test_drive_mail_components($components) {
    $submission = WPCF7_Submission::get_instance();
    if (!$submission || !vfvp_is_test_drive_form($submission->get_contact_form())) {
        return $components;
    }

    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/dealer-profile.php';
    $sender = is_email(VFVP_SMTP_USERNAME) ? VFVP_SMTP_USERNAME : get_option('admin_email');
    $model = vfvp_lead_submitted_vehicle($submission)['name'] ?? '';
    $components['recipient'] = implode(', ', vfvp_test_drive_recipients());
    $components['sender'] = $dealer['name'] . ' <' . $sender . '>';
    $components['subject'] = '[LÁI THỬ] ' . $model;
    $components['additional_headers'] = VFVP_TEST_DRIVE_MAIL_HEADER;
    $components['body'] = implode("\n", [
        'Yêu cầu đăng ký lái thử tại ' . $dealer['name'],
        '',
        'Họ và tên: ' . sanitize_text_field(vfvp_test_drive_value($submission, 'your-name')),
        'Số di động: ' . vfvp_test_drive_phone($submission->get_posted_data('your-tel')),
        'Dòng xe: ' . $model,
        'Địa điểm: ' . vfvp_test_drive_value($submission, 'drive-location'),
        'Hình thức mua: ' . sanitize_text_field(vfvp_test_drive_value($submission, 'payment-method')),
        'Ghi chú: ' . sanitize_textarea_field(vfvp_test_drive_value($submission, 'your-message')),
        'Thời gian tiếp nhận: ' . current_time('d/m/Y H:i'),
    ]);
    return $components;
}

add_filter('wpcf7_mail_components', function ($components, $contact_form) {
    return vfvp_is_test_drive_form($contact_form) ? vfvp_test_drive_mail_components($components) : $components;
}, 9999, 2);

add_filter('wpcf7_additional_mail', function ($templates, $contact_form) {
    return vfvp_is_test_drive_form($contact_form) ? [] : $templates;
}, 9999, 2);
