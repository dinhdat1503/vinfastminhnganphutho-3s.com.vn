<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/after-sales-vehicles.php';
require_once __DIR__ . '/lead-recipients.php';

function vfvp_accessory_catalogue() {
    static $catalogue;
    if ($catalogue !== null) {
        return $catalogue;
    }

    $vehicles = vfvp_after_sales_vehicles();
    $labels = array_map(static fn($vehicle) => $vehicle['name'], $vehicles);
    $aliases = [];
    foreach ($vehicles as $key => $vehicle) {
        $aliases[$vehicle['slug']] = $key;
        if ($vehicle['post_key'] !== '') {
            $aliases[$vehicle['post_key']] = $key;
        }
    }

    $items = [];
    foreach (vfvp_get_accessories() as $item) {
        $codes = is_string($item['car_slug']) ? trim($item['car_slug']) : '';
        $universal = $codes === 'all';
        $compatible = $universal ? $labels : [];
        if (!$universal) {
            foreach (explode(',', $codes) as $code) {
                $code = trim($code);
                $key = isset($labels[$code]) ? $code : ($aliases[$code] ?? '');
                if ($key !== '') {
                    $compatible[$key] = $labels[$key];
                }
            }
        }

        $item['name'] = sanitize_text_field(wp_specialchars_decode($item['name'], ENT_QUOTES));
        $item['desc'] = sanitize_textarea_field(wp_specialchars_decode($item['desc'], ENT_QUOTES));
        $item['price'] = is_string($item['price']) ? sanitize_text_field($item['price']) : 'Liên hệ báo giá';
        $item['image'] = esc_url_raw($item['image'], ['http', 'https']);
        $item['model_keys'] = array_keys($compatible);
        $item['consultation'] = $universal ? 'Khác / Chưa mua xe'
            : ($compatible ? '' : 'Cần tư vấn xác nhận tương thích');
        $item['car_model'] = $universal ? 'Tất cả dòng xe'
            : ($compatible ? implode(', ', $compatible) : 'Liên hệ xác nhận tương thích');
        foreach (['Dòng xe', 'Tương thích'] as $label) {
            if (isset($item['specs'][$label])) {
                $item['specs'][$label] = $item['car_model'];
            }
        }
        unset($item['car_slug']);
        $items[$item['request_key']] = $item;
    }

    $catalogue = ['vehicles' => $labels, 'items' => $items];
    return $catalogue;
}

function vfvp_accessory_request(array $fields) {
    $catalogue = vfvp_accessory_catalogue();
    $item = $catalogue['items'][$fields['item'] ?? ''] ?? null;
    $name = sanitize_text_field($fields['name'] ?? '');
    $phone = preg_replace('/[\s.-]+/u', '', $fields['phone'] ?? '');
    $note = sanitize_textarea_field($fields['note'] ?? '');
    $car = $fields['car'] ?? '';
    $model = $item && in_array($car, $item['model_keys'], true) ? $catalogue['vehicles'][$car] : '';
    if ($item && $car === 'other') {
        $model = $item['consultation'];
    }

    $errors = [];
    if (!$item) {
        $errors['item'] = 'Vui lòng mở lại phụ kiện đang có trong danh mục.';
    } elseif ($model === '') {
        $errors['car'] = 'Vui lòng chọn dòng xe tương thích với phụ kiện này.';
    }
    if ($name === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'Nhập họ tên tối đa 100 ký tự.';
    }
    if (!is_string($phone) || !preg_match('/\A[0-9]{10,11}\z/', $phone)) {
        $errors['phone'] = 'Nhập số điện thoại gồm 10 hoặc 11 chữ số.';
    }
    if (mb_strlen($note) > 500) {
        $errors['note'] = 'Ghi chú chỉ được tối đa 500 ký tự.';
    }

    return [['item' => $item, 'model' => $model, 'name' => $name, 'phone' => $phone, 'note' => $note], $errors];
}

function vfvp_accessory_mail(array $request) {
    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/dealer-profile.php';
    $sender = is_email(VFVP_SMTP_USERNAME) ? VFVP_SMTP_USERNAME : get_option('admin_email');
    $item = $request['item'];

    return [
        'subject' => '[PHỤ KIỆN] ' . $item['name'],
        'sender' => $dealer['name'] . ' <' . $sender . '>',
        'header' => 'X-VinFast-Form: accessory-order',
        'body' => implode("\n", [
            'Yêu cầu tư vấn phụ kiện tại ' . $dealer['name'],
            '',
            'Sản phẩm phụ kiện: ' . $item['name'],
            'Giá tham khảo: ' . $item['price'],
            'Dòng xe đang sử dụng: ' . $request['model'],
            'Họ và tên: ' . $request['name'],
            'Số điện thoại: ' . $request['phone'],
            'Ghi chú: ' . $request['note'],
            'Thời điểm gửi: ' . current_time('d/m/Y H:i:s'),
        ]),
    ];
}

function vfvp_accessory_sent_message() {
    return 'Đã gửi yêu cầu phụ kiện. Đại lý sẽ liên hệ để xác nhận thông tin.';
}

function vfvp_accessory_failed_message() {
    return 'Chưa gửi được yêu cầu phụ kiện. Vui lòng thử lại sau.';
}

// Keep the existing AJAX route for the native form and previously rendered pages.
add_action('wp_ajax_vf_submit_acc_order', 'vf_handle_acc_order_submission');
add_action('wp_ajax_nopriv_vf_submit_acc_order', 'vf_handle_acc_order_submission');
function vf_handle_acc_order_submission() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_send_json_error(['message' => 'Phương thức gửi yêu cầu không hợp lệ.'], 405);
    }
    if (!is_string($_POST['nonce'] ?? null) || !check_ajax_referer('vfvp_ajax_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => 'Vui lòng tải lại trang rồi gửi yêu cầu.'], 403);
    }

    $fields = [];
    foreach (['item' => 'accessory_id', 'name' => 'name', 'phone' => 'phone', 'car' => 'car_model', 'note' => 'note'] as $key => $input) {
        $value = $_POST[$input] ?? '';
        $fields[$key] = is_string($value) ? trim(wp_unslash($value)) : '';
    }
    if (!array_key_exists('accessory_id', $_POST) && is_string($_POST['prod_name'] ?? null)) {
        $item_name = sanitize_text_field(wp_unslash($_POST['prod_name']));
        $catalogue = vfvp_accessory_catalogue();
        $items = array_keys(array_filter($catalogue['items'], static fn($item) => $item['name'] === $item_name));
        if (count($items) === 1) {
            $fields['item'] = $items[0];
        }
        if (!isset($catalogue['vehicles'][$fields['car']])) {
            $vehicle_keys = array_keys(array_filter(vfvp_after_sales_vehicles(), static fn($vehicle) =>
                $fields['car'] !== '' && in_array($fields['car'], [$vehicle['name'], $vehicle['booking_label'],
                    'VinFast ' . $vehicle['booking_label']], true)));
            if (count($vehicle_keys) === 1) {
                $fields['car'] = $vehicle_keys[0];
            } elseif (in_array($fields['car'], ['', 'Khác / Chưa mua xe'], true)) {
                $fields['car'] = 'other';
            }
        }
    }

    [$request, $errors] = vfvp_accessory_request($fields);
    if ($errors) {
        wp_send_json_error(['message' => reset($errors)], 422);
    }
    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    $mail = vfvp_accessory_mail($request);
    $lead_id = 0;
    if (function_exists('vfvp_record_lead')) {
        $lead_id = (int) vfvp_record_lead([
            'source'    => 'accessory',
            'name'      => $request['name'],
            'phone'     => $request['phone'],
            'car_model' => trim($request['item']['name'] . ($request['model'] !== '' ? ' (' . $request['model'] . ')' : '')),
            'note'      => $request['note'],
        ]);
    }
    $mail_sent = !empty($recipients) && (bool) wp_mail($recipients, $mail['subject'], $mail['body'], [
        'Content-Type: text/plain; charset=UTF-8', 'From: ' . $mail['sender'], $mail['header'],
    ]);
    if (!$mail_sent && $lead_id <= 0) {
        wp_send_json_error(['message' => vfvp_accessory_failed_message()], 503);
    }
    wp_send_json_success(['message' => vfvp_accessory_sent_message()]);
}

function vfvp_is_accessory_order_form($form) {
    if (!$form instanceof WPCF7_ContactForm || mb_stripos($form->title(), 'phụ kiện') === false) {
        return false;
    }
    $markup = (string) $form->prop('form');
    return str_contains($markup, ' accessory-name') && str_contains($markup, ' car-model');
}

function vfvp_accessory_form() {
    if (!class_exists('WPCF7_ContactForm')) {
        return null;
    }
    foreach (get_posts(['post_type' => 'wpcf7_contact_form', 'numberposts' => -1, 'post_status' => 'publish']) as $post) {
        $form = WPCF7_ContactForm::get_instance($post->ID);
        if (vfvp_is_accessory_order_form($form)) {
            return $form;
        }
    }
    return null;
}

function vfvp_render_acc_form() {
    $form = vfvp_accessory_form();
    if ($form) {
        return do_shortcode('[contact-form-7 id="' . (int) $form->id() . '"]');
    }

    ob_start();
    ?>
    <form action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" method="post" data-vf-accessory-fallback>
        <input type="hidden" name="action" value="vf_submit_acc_order">
        <?php wp_nonce_field('vfvp_ajax_nonce', 'nonce', false); ?>
        <input type="hidden" name="accessory_id">
        <div class="vf-cf7-quote-wrapper">
            <div class="vf-cf7-field-group">
                <label for="vf-cf7-acc-name">Sản phẩm phụ kiện</label>
                <input id="vf-cf7-acc-name" type="text" readonly>
            </div>
            <div class="vf-cf7-field-group">
                <label for="vf-cf7-acc-price">Giá tham khảo</label>
                <input id="vf-cf7-acc-price" type="text" readonly>
            </div>
            <div class="vf-cf7-field-group">
                <label for="vf-accessory-name">Họ và tên *</label>
                <input id="vf-accessory-name" type="text" name="name" maxlength="100" autocomplete="name" required>
            </div>
            <div class="vf-cf7-field-group">
                <label for="vf-accessory-phone">Số điện thoại *</label>
                <input id="vf-accessory-phone" type="tel" name="phone" maxlength="24" autocomplete="tel" required>
            </div>
            <div class="vf-cf7-field-group full-width">
                <label for="vf-accessory-model">Dòng xe đang sử dụng *</label>
                <select id="vf-accessory-model" name="car_model" required>
                    <option value="">Chọn dòng xe</option>
                </select>
            </div>
            <div class="vf-cf7-field-group full-width">
                <label for="vf-accessory-note">Ghi chú / Yêu cầu thêm</label>
                <textarea id="vf-accessory-note" name="note" rows="2" maxlength="500"></textarea>
            </div>
            <div class="vf-cf7-submit-wrap full-width">
                <button type="submit" class="vf-btn vf-btn-primary">Gửi yêu cầu phụ kiện</button>
            </div>
        </div>
        <p data-vf-accessory-status role="status" hidden></p>
    </form>
    <?php
    return ob_get_clean();
}

add_filter('wpcf7_contact_form_property_form', static function ($markup, $form) {
    if (is_admin() || !vfvp_is_accessory_order_form($form)) {
        return $markup;
    }

    $markup = preg_replace('/\[select\*?\s+car-model(?=\s|\])[^\]]*\]/',
        '[select* car-model id:vf-accessory-model vf-accessory-vehicle]', $markup);
    return '[hidden accessory-id id:vf-accessory-id]' . strtr($markup, [
        '<label>Dòng xe đang sử dụng</label>' => '<label for="vf-accessory-model">Dòng xe đang sử dụng</label>',
        '<label>Sản phẩm phụ kiện:</label>' => '<label for="vf-cf7-acc-name">Sản phẩm phụ kiện</label>',
        '<label>Giá tham khảo:</label>' => '<label for="vf-cf7-acc-price">Giá tham khảo</label>',
        '<label>Họ và tên *</label>' => '<label for="vf-accessory-name">Họ và tên *</label>',
        '<label>Số điện thoại *</label>' => '<label for="vf-accessory-phone">Số điện thoại *</label>',
        '<label>Ghi chú / Yêu cầu thêm</label>' => '<label for="vf-accessory-note">Ghi chú / Yêu cầu thêm</label>',
        '[text* your-name placeholder' => '[text* your-name id:vf-accessory-name autocomplete:name maxlength:100 placeholder',
        '[tel* your-tel placeholder' => '[tel* your-tel id:vf-accessory-phone autocomplete:tel maxlength:24 placeholder',
        '[textarea your-message x2' => '[textarea your-message id:vf-accessory-note maxlength:500 x2',
    ]);
}, 20, 2);

add_filter('wpcf7_form_tag', static function ($tag) {
    if ($tag['name'] !== 'car-model' || !in_array('vf-accessory-vehicle', $tag['options'], true)) {
        return $tag;
    }

    $labels = ['' => 'Chọn dòng xe'] + vfvp_accessory_catalogue()['vehicles'] + ['other' => 'Khác / Chưa mua xe'];
    $tag['raw_values'] = $tag['values'] = array_keys($labels);
    $tag['labels'] = array_values($labels);
    $tag['pipes'] = new WPCF7_Pipes($tag['values']);
    $tag['options'][] = 'first_as_label';
    return $tag;
});

add_filter('wpcf7_form_hidden_fields', static function ($fields) {
    $form = wpcf7_get_current_contact_form();
    if (vfvp_is_accessory_order_form($form)) {
        $fields['_vf_accessory_nonce'] = wp_create_nonce('vf_accessory_order_' . $form->id());
    }
    return $fields;
});

function vfvp_accessory_cf7_request($submission) {
    $fields = [];
    foreach (['item' => 'accessory-id', 'car' => 'car-model', 'name' => 'your-name', 'phone' => 'your-tel', 'note' => 'your-message'] as $key => $field) {
        $fields[$key] = vfvp_test_drive_value($submission, $field);
    }
    return vfvp_accessory_request($fields);
}

add_filter('wpcf7_validate', static function ($result) {
    $submission = WPCF7_Submission::get_instance();
    if ($submission && vfvp_is_accessory_order_form($submission->get_contact_form())) {
        [, $errors] = vfvp_accessory_cf7_request($submission);
        $fields = ['item' => 'accessory-name', 'car' => 'car-model', 'name' => 'your-name', 'phone' => 'your-tel', 'note' => 'your-message'];
        foreach ($errors as $key => $message) {
            $result->invalidate($fields[$key], $message);
        }
    }
    return $result;
}, 20);

add_action('wpcf7_before_send_mail', static function ($form, &$abort, $submission) {
    if ($abort || !vfvp_is_accessory_order_form($form)) {
        return;
    }

    $nonce = $_POST['_vf_accessory_nonce'] ?? '';
    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'vf_accessory_order_' . $form->id())) {
        $abort = true;
        $submission->set_response('Phiên đăng ký đã hết hạn. Vui lòng tải lại trang rồi thử lại.');
    } elseif (!$recipients || $form->in_demo_mode() || $form->is_true('skip_mail')) {
        $abort = true;
        $submission->set_response(vfvp_accessory_failed_message());
    }
}, 10, 3);

add_filter('wpcf7_mail_components', static function ($components, $form) {
    $submission = WPCF7_Submission::get_instance();
    if (!$submission || !vfvp_is_accessory_order_form($form)) {
        return $components;
    }

    [$request] = vfvp_accessory_cf7_request($submission);
    $mail = vfvp_accessory_mail($request);
    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    $components['recipient'] = implode(', ', $recipients);
    $components['sender'] = $mail['sender'];
    $components['subject'] = $mail['subject'];
    $components['additional_headers'] = $mail['header'];
    $components['body'] = !empty($form->prop('mail')['use_html']) ? nl2br(esc_html($mail['body'])) : $mail['body'];
    return $components;
}, 9999, 2);

add_filter('wpcf7_additional_mail', static fn($templates, $form) => vfvp_is_accessory_order_form($form) ? [] : $templates, 9999, 2);

add_filter('wpcf7_contact_form_property_messages', static function ($messages, $form) {
    if (!is_admin() && vfvp_is_accessory_order_form($form)) {
        $messages['mail_sent_ok'] = vfvp_accessory_sent_message();
        $messages['mail_sent_ng'] = vfvp_accessory_failed_message();
    }
    return $messages;
}, 10, 2);
