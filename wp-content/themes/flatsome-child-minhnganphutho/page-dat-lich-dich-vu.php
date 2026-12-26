<?php
/**
 * Template Name: Đặt lịch dịch vụ - VinFast Minh Ngân
 */
defined('ABSPATH') || exit;

require_once __DIR__ . '/inc/service-booking.php';

$dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/inc/dealer-profile.php';
$choices = vfvp_service_booking_choices();
$now = vfvp_service_booking_now();
$values = vfvp_service_booking_defaults();
$errors = [];
$message = '';
$status = 0;
$booking_url = get_permalink() ?: home_url('/dat-lich-dich-vu/');
$receipt_key = 'vf_booking_receipt';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && (isset($_POST['vf_booking_request']) || isset($_POST['vf_booking_nonce']))) {
    nocache_headers();
    [$values, $errors, $message, $status] = vfvp_service_booking_result(wp_unslash($_POST), $choices, $now, $dealer);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        if ($status === 200) {
            wp_send_json_success(['message' => $message], 200);
        }
        wp_send_json_error(['message' => $message, 'fields' => $errors], $status);
    }
    if ($status === 200) {
        // Redirect native submissions so refreshing the confirmation cannot send the form again.
        $receipt = wp_generate_uuid4();
        if (set_transient($receipt_key . '_' . $receipt, 1, 120)
            && wp_safe_redirect(add_query_arg($receipt_key, $receipt, $booking_url), 303)) {
            exit;
        }
    }
    status_header($status);
} else {
    $receipt = $_GET[$receipt_key] ?? '';
    if (is_string($receipt) && wp_is_uuid($receipt, 4)) {
        nocache_headers();
        $transient = $receipt_key . '_' . $receipt;
        if (get_transient($transient) && delete_transient($transient)) {
            $status = 200;
            $message = vfvp_service_booking_confirmation();
        }
    }
}

$input_errors = static function ($field) use ($errors) {
    if (isset($errors[$field])) {
        echo ' aria-invalid="true"';
    }
    echo ' aria-describedby="vf-b-error-' . esc_attr($field) . '"';
};
$field_error = static function ($field) use ($errors) {
    printf(
        '<p id="vf-b-error-%s" class="vf-b-error" data-vf-booking-error%s>%s</p>',
        esc_attr($field),
        isset($errors[$field]) ? '' : ' hidden',
        esc_html($errors[$field] ?? '')
    );
};
$step_titles = ['Thông tin xe', 'Chọn dịch vụ', 'Chọn thời gian', 'Xác nhận liên hệ'];
$assets_url = get_stylesheet_directory_uri() . '/assets';
wp_enqueue_style('vf-service-booking', $assets_url . '/css/service-booking.css', [], filemtime(__DIR__ . '/assets/css/service-booking.css'));
wp_enqueue_script('vf-service-booking', $assets_url . '/js/service-booking.js', [], filemtime(__DIR__ . '/assets/js/service-booking.js'), true);
get_header();
?>

<div class="vf-b-page-wrapper vf-b-wizard" lang="vi">
    <div class="vf-b-container">
        <h1 class="vf-b-main-title">Đặt lịch bảo dưỡng VinFast</h1>

        <div class="vf-b-card">
            <div class="vf-b-status<?php echo $status === 200 ? ' is-success' : ($message !== '' ? ' is-error' : ''); ?>"
                data-vf-booking-status role="status" tabindex="-1"><?php echo esc_html($message); ?></div>

            <a class="vf-b-restart" href="<?php echo esc_url($booking_url); ?>" data-vf-booking-restart
                <?php echo $status === 200 ? '' : 'hidden'; ?>>Gửi yêu cầu khác</a>

            <?php if ($status !== 200) : ?>
                <ol class="vf-b-progress" data-vf-booking-progress aria-label="Các bước đặt lịch" hidden>
                    <?php foreach ($step_titles as $index => $title) : ?>
                        <li><span aria-hidden="true"><?php echo esc_html((string) ($index + 1)); ?></span><?php echo esc_html($title); ?></li>
                    <?php endforeach; ?>
                </ol>

                <form action="<?php echo esc_url($booking_url); ?>" method="post" data-vf-booking-form
                    data-request-error="<?php echo esc_attr('Chưa xác nhận được yêu cầu. Vui lòng gọi ' . $dealer['phone'] . ' để kiểm tra.'); ?>">
                    <input type="hidden" name="vf_booking_request" value="1">
                    <?php wp_nonce_field('vf_booking_submit', 'vf_booking_nonce', false); ?>

                    <section class="vf-b-block" data-vf-booking-step aria-labelledby="vf-b-step-1">
                        <h2 id="vf-b-step-1" tabindex="-1"><?php echo esc_html($step_titles[0]); ?></h2>
                        <div class="vf-b-field" data-vf-booking-field="car_model">
                            <label for="vf-b-model">Mẫu xe</label>
                            <select id="vf-b-model" name="vf_booking[car_model]" required<?php $input_errors('car_model'); ?>>
                                <option value="">Chọn mẫu xe</option>
                                <?php foreach ($choices['models'] as $group => $models) : ?>
                                    <optgroup label="<?php echo esc_attr($group); ?>">
                                        <?php foreach ($models as $key => $model) : ?>
                                            <option value="<?php echo esc_attr($key); ?>" <?php selected($values['car_model'], $key); ?>><?php echo esc_html($model); ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$choices['models']) : ?>
                                <p class="vf-b-help">Hiện chưa có mẫu xe nhận đặt lịch trực tuyến. Vui lòng gọi <?php echo esc_html($dealer['phone']); ?>.</p>
                            <?php endif; ?>
                            <?php $field_error('car_model'); ?>
                        </div>
                        <div class="vf-b-fields">
                            <div class="vf-b-field" data-vf-booking-field="plate">
                                <label for="vf-b-plate">Biển số xe</label>
                                <input type="text" id="vf-b-plate" name="vf_booking[plate]" value="<?php echo esc_attr($values['plate']); ?>"
                                    maxlength="24" autocapitalize="characters" required<?php $input_errors('plate'); ?>>
                                <?php $field_error('plate'); ?>
                            </div>
                            <div class="vf-b-field" data-vf-booking-field="mileage">
                                <label for="vf-b-mileage">Số km đã đi (không bắt buộc)</label>
                                <input type="text" id="vf-b-mileage" name="vf_booking[mileage]" value="<?php echo esc_attr($values['mileage']); ?>"
                                    inputmode="numeric" pattern="[0-9]+(?:[ .,][0-9]{3})*" maxlength="16"<?php $input_errors('mileage'); ?>>
                                <?php $field_error('mileage'); ?>
                            </div>
                        </div>
                    </section>

                    <section class="vf-b-block" data-vf-booking-step aria-labelledby="vf-b-step-2">
                        <h2 id="vf-b-step-2" tabindex="-1"><?php echo esc_html($step_titles[1]); ?></h2>
                        <fieldset class="vf-b-field" data-vf-booking-field="services">
                            <legend>Hạng mục cần thực hiện</legend>
                            <div class="vf-b-checkbox-list">
                                <?php foreach ($choices['services'] as $service) : ?>
                                    <label class="vf-b-choice">
                                        <input type="checkbox" name="vf_booking[services][]" value="<?php echo esc_attr($service); ?>"
                                            <?php checked(in_array($service, $values['services'], true)); ?><?php $input_errors('services'); ?>>
                                        <?php echo esc_html($service); ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php $field_error('services'); ?>
                        </fieldset>
                        <div class="vf-b-field" data-vf-booking-field="note">
                            <label for="vf-b-note">Ghi chú cho xưởng (không bắt buộc)</label>
                            <textarea id="vf-b-note" name="vf_booking[note]" rows="3" maxlength="500"<?php $input_errors('note'); ?>><?php echo esc_textarea($values['note']); ?></textarea>
                            <?php $field_error('note'); ?>
                        </div>
                    </section>

                    <section class="vf-b-block" data-vf-booking-step aria-labelledby="vf-b-step-3">
                        <h2 id="vf-b-step-3" tabindex="-1"><?php echo esc_html($step_titles[2]); ?></h2>
                        <div class="vf-b-fields">
                            <div class="vf-b-field" data-vf-booking-field="province">
                                <label for="vf-b-region">Khu vực</label>
                                <select id="vf-b-region" name="vf_booking[province]" required<?php $input_errors('province'); ?>>
                                    <option value="">Chọn khu vực</option>
                                    <?php foreach ($choices['regions'] as $region) : ?>
                                        <option value="<?php echo esc_attr($region); ?>" <?php selected($values['province'], $region); ?>><?php echo esc_html($region); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $field_error('province'); ?>
                            </div>
                            <div class="vf-b-field" data-vf-booking-field="location_type">
                                <label for="vf-b-location">Hình thức bảo dưỡng</label>
                                <select id="vf-b-location" name="vf_booking[location_type]" required<?php $input_errors('location_type'); ?>>
                                    <option value="">Chọn hình thức</option>
                                    <?php foreach ($choices['locations'] as $value => $location) : ?>
                                        <option value="<?php echo esc_attr($value); ?>" <?php selected($values['location_type'], $value); ?>><?php echo esc_html($location); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $field_error('location_type'); ?>
                            </div>
                        </div>
                        <div class="vf-b-fields">
                            <div class="vf-b-field" data-vf-booking-field="booking_date">
                                <label for="vf-b-date">Ngày mong muốn</label>
                                <input type="date" id="vf-b-date" name="vf_booking[booking_date]" min="<?php echo esc_attr($now->format('Y-m-d')); ?>"
                                    value="<?php echo esc_attr($values['booking_date']); ?>" required<?php $input_errors('booking_date'); ?>>
                                <?php $field_error('booking_date'); ?>
                            </div>
                            <div class="vf-b-field" data-vf-booking-field="booking_time">
                                <label for="vf-b-time">Giờ mong muốn (giờ Việt Nam)</label>
                                <input type="time" id="vf-b-time" name="vf_booking[booking_time]" value="<?php echo esc_attr($values['booking_time']); ?>"
                                    required<?php $input_errors('booking_time'); ?>>
                                <?php $field_error('booking_time'); ?>
                            </div>
                        </div>
                        <p class="vf-b-help">Xưởng dịch vụ sẽ gọi lại để xác nhận lịch hẹn.</p>
                    </section>

                    <section class="vf-b-block" data-vf-booking-step aria-labelledby="vf-b-step-4">
                        <h2 id="vf-b-step-4" tabindex="-1"><?php echo esc_html($step_titles[3]); ?></h2>
                        <dl class="vf-b-review" data-vf-booking-review hidden>
                            <dt>Mẫu xe</dt><dd data-vf-review-model></dd>
                            <dt>Dịch vụ</dt><dd data-vf-review-services></dd>
                            <dt>Thời gian</dt><dd data-vf-review-time></dd>
                        </dl>
                        <div class="vf-b-field" data-vf-booking-field="fullname">
                            <label for="vf-b-name">Họ và tên</label>
                            <input type="text" id="vf-b-name" name="vf_booking[fullname]" autocomplete="name" maxlength="80"
                                value="<?php echo esc_attr($values['fullname']); ?>" required<?php $input_errors('fullname'); ?>>
                            <?php $field_error('fullname'); ?>
                        </div>
                        <div class="vf-b-fields">
                            <div class="vf-b-field" data-vf-booking-field="phone">
                                <label for="vf-b-phone">Số điện thoại</label>
                                <input type="tel" id="vf-b-phone" name="vf_booking[phone]" autocomplete="tel" maxlength="24"
                                    value="<?php echo esc_attr($values['phone']); ?>" required<?php $input_errors('phone'); ?>>
                                <?php $field_error('phone'); ?>
                            </div>
                            <div class="vf-b-field" data-vf-booking-field="email">
                                <label for="vf-b-email">Email</label>
                                <input type="email" id="vf-b-email" name="vf_booking[email]" autocomplete="email" maxlength="254"
                                    value="<?php echo esc_attr($values['email']); ?>" required<?php $input_errors('email'); ?>>
                                <?php $field_error('email'); ?>
                            </div>
                        </div>
                        <div class="vf-b-field" data-vf-booking-field="terms">
                            <label class="vf-b-choice">
                                <input type="checkbox" name="vf_booking[terms]" value="1" required
                                    <?php checked($values['terms'], '1'); ?><?php $input_errors('terms'); ?>>
                                Tôi đồng ý để đại lý dùng thông tin trên để xử lý yêu cầu đặt lịch.
                            </label>
                            <a class="vf-b-privacy" href="<?php echo esc_url(home_url('/chinh-sach-bao-mat/')); ?>"
                                target="_blank" rel="noopener">Đọc chính sách bảo mật (mở tab mới)</a>
                            <?php $field_error('terms'); ?>
                        </div>
                    </section>

                    <div class="vf-b-actions">
                        <button class="vf-b-back" type="button" data-vf-booking-back hidden>Quay lại</button>
                        <button type="button" data-vf-booking-next hidden>Tiếp tục</button>
                        <button type="submit" data-vf-booking-submit>Gửi yêu cầu</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <aside class="vf-b-warranty" aria-labelledby="vf-b-warranty-title">
            <h2 id="vf-b-warranty-title">Bảo hành chính hãng</h2>
            <p>VF 7 sử dụng tiêu chuẩn được bảo hành 10 năm hoặc 200.000 km, tùy điều kiện nào đến trước. Thời hạn thay đổi theo mẫu xe và mục đích sử dụng.</p>
            <a href="https://vinfastauto.com/vn_vi/cau-hoi-thuong-gap/cau-hoi-xe-o-to/san-pham/vf-7">Xem thông tin bảo hành VF 7 trên VinFast</a>
        </aside>
    </div>
</div>

<?php get_footer(); ?>
