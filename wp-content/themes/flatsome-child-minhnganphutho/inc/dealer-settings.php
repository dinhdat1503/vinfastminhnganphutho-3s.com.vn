<?php
/**
 * Cấu hình Đại lý tập trung & Kết nối Multi-Tenant Catchie (VinFast Minh Ngân Phú Thọ 3S).
 *
 * Thứ tự ưu tiên đọc cấu hình:
 *   1. Hằng số PHP / Biến môi trường (wp-config.php / Docker / CI)
 *   2. Tùy chọn trong WP Admin (`vfvp_dealer_settings`)
 *   3. Giá trị mặc định trong `inc/dealer-profile.php`
 */

defined('ABSPATH') || exit;

const VFVP_DEALER_SETTINGS_OPTION = 'vfvp_dealer_settings';

function vfvp_dealer_settings_defaults(): array {
    $file = __DIR__ . '/dealer-profile.php';
    $base = file_exists($file) ? require $file : [];
    $base = is_array($base) ? $base : [];

    $emails = defined('VFVP_CONTACT_EMAILS') && is_array(VFVP_CONTACT_EMAILS) ? array_values(VFVP_CONTACT_EMAILS) : [];
    $phone = (string) ($base['phone'] ?? '0981 33 55 22');
    $digits = preg_replace('/\D+/', '', $phone);
    $default_tenant = defined('VFVP_TENANT_ID') && sanitize_title((string) VFVP_TENANT_ID) !== ''
        ? sanitize_title((string) VFVP_TENANT_ID)
        : 'vinfast-minh-ngan';

    return [
        'tenant_id'              => $default_tenant,
        'name'                   => (string) ($base['name'] ?? 'VinFast Minh Ngân Phú Thọ 3S'),
        'phone'                  => $phone,
        'zalo_url'               => $digits !== '' ? 'https://zalo.me/' . $digits : '',
        'address'                => (string) ($base['address'] ?? ''),
        'maps_url'               => '',
        'email_1'                => (string) ($emails[0] ?? ''),
        'email_2'                => (string) ($emails[1] ?? ''),
        'contact_email'          => (string) ($base['contact_email'] ?? ($emails[0] ?? '')),
        'catchie_api_token'      => '',
        'catchie_webhook_url'    => '',
        'catchie_webhook_secret' => '',
    ];
}

function vfvp_get_dealer_settings(bool $fresh = false): array {
    static $cached = null;
    if (!$fresh && $cached !== null) {
        return $cached;
    }

    $defaults = vfvp_dealer_settings_defaults();
    $saved = get_option(VFVP_DEALER_SETTINGS_OPTION, []);
    $saved = is_array($saved) ? $saved : [];

    $merged = array_merge($defaults, array_filter($saved, static function ($v) {
        return is_string($v) && trim($v) !== '';
    }));

    if (defined('VFVP_DEALER_NAME')) {
        $merged['name'] = (string) VFVP_DEALER_NAME;
    }
    if (defined('VFVP_DEALER_PHONE')) {
        $merged['phone'] = (string) VFVP_DEALER_PHONE;
    }
    if (defined('VFVP_DEALER_ADDRESS')) {
        $merged['address'] = (string) VFVP_DEALER_ADDRESS;
    }
    if (defined('VFVP_DEALER_CONTACT_EMAIL') && is_email((string) VFVP_DEALER_CONTACT_EMAIL)) {
        $merged['contact_email'] = (string) VFVP_DEALER_CONTACT_EMAIL;
    }
    if (defined('VF_CATCHIE_API_TOKEN') && (string) VF_CATCHIE_API_TOKEN !== '') {
        $merged['catchie_api_token'] = (string) VF_CATCHIE_API_TOKEN;
    } elseif (($env_tok = getenv('VF_CATCHIE_API_TOKEN')) !== false && $env_tok !== '') {
        $merged['catchie_api_token'] = (string) $env_tok;
    }
    if (defined('VF_CATCHIE_WEBHOOK_URL') && (string) VF_CATCHIE_WEBHOOK_URL !== '') {
        $merged['catchie_webhook_url'] = (string) VF_CATCHIE_WEBHOOK_URL;
    } elseif (($env_wh_url = getenv('VF_CATCHIE_WEBHOOK_URL')) !== false && $env_wh_url !== '') {
        $merged['catchie_webhook_url'] = (string) $env_wh_url;
    }
    if (defined('VF_CATCHIE_WEBHOOK_SECRET') && (string) VF_CATCHIE_WEBHOOK_SECRET !== '') {
        $merged['catchie_webhook_secret'] = (string) VF_CATCHIE_WEBHOOK_SECRET;
    } elseif (($env_wh_sec = getenv('VF_CATCHIE_WEBHOOK_SECRET')) !== false && $env_wh_sec !== '') {
        $merged['catchie_webhook_secret'] = (string) $env_wh_sec;
    }

    $cached = $merged;
    return $merged;
}

function vfvp_clear_dealer_settings_cache(): void {
    vfvp_get_dealer_settings(true);
    if (function_exists('vfvp_get_dealer_profile')) {
        vfvp_get_dealer_profile(true);
    }
}
add_action('update_option_' . VFVP_DEALER_SETTINGS_OPTION, 'vfvp_clear_dealer_settings_cache');
add_action('add_option_' . VFVP_DEALER_SETTINGS_OPTION, 'vfvp_clear_dealer_settings_cache');

/**
 * Xác thực Bearer / X-Catchie-Token an toàn thời gian hằng (constant-time).
 */
function vfvp_verify_catchie_token(string $provided): bool {
    $provided = trim($provided);
    if ($provided === '') {
        return false;
    }
    $settings = vfvp_get_dealer_settings();
    $expected = trim((string) ($settings['catchie_api_token'] ?? ''));
    if ($expected === '' || strlen($expected) < 24) {
        return false;
    }
    return hash_equals($expected, $provided);
}

/**
 * Đăng ký màn hình Cấu hình Đại lý & Catchie trong WP Admin.
 */
add_action('admin_menu', static function () {
    add_options_page(
        'Cấu hình Đại lý VinFast & Catchie',
        'Đại lý VinFast & Catchie',
        'manage_options',
        'vfvp-dealer-settings',
        'vfvp_render_dealer_settings_page'
    );
});

function vfvp_render_dealer_settings_page(): void {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Bạn không có quyền truy cập trang này.', 'flatsome'));
    }

    $notice = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['vfvp_dealer_settings_nonce'])) {
        check_admin_referer('vfvp_save_dealer_settings', 'vfvp_dealer_settings_nonce');

        $current = get_option(VFVP_DEALER_SETTINGS_OPTION, []);
        $current = is_array($current) ? $current : [];

        $raw_api_token = trim(sanitize_text_field(wp_unslash($_POST['catchie_api_token'] ?? '')));
        $token_warn    = false;
        if (!empty($_POST['vfvp_generate_token'])) {
            $new_token = bin2hex(random_bytes(24));
        } elseif ($raw_api_token === '') {
            $new_token = (string) ($current['catchie_api_token'] ?? '');
        } elseif (strlen($raw_api_token) >= 24) {
            $new_token = $raw_api_token;
        } else {
            $new_token  = (string) ($current['catchie_api_token'] ?? '');
            $token_warn = true;
        }

        $new_webhook_secret = sanitize_text_field(wp_unslash($_POST['catchie_webhook_secret'] ?? ''));
        if (!empty($_POST['vfvp_generate_webhook_secret'])) {
            $new_webhook_secret = bin2hex(random_bytes(32));
        } elseif ($new_webhook_secret === '' && !empty($current['catchie_webhook_secret'])) {
            $new_webhook_secret = (string) $current['catchie_webhook_secret'];
        }

        $email_1       = sanitize_email(wp_unslash($_POST['email_1'] ?? ''));
        $email_2       = sanitize_email(wp_unslash($_POST['email_2'] ?? ''));
        $contact_email = sanitize_email(wp_unslash($_POST['contact_email'] ?? ''));

        $payload = [
            'tenant_id'              => sanitize_title(wp_unslash($_POST['tenant_id'] ?? '')),
            'name'                   => sanitize_text_field(wp_unslash($_POST['dealer_name'] ?? '')),
            'phone'                  => sanitize_text_field(wp_unslash($_POST['dealer_phone'] ?? '')),
            'zalo_url'               => esc_url_raw(wp_unslash($_POST['zalo_url'] ?? '')),
            'address'                => sanitize_text_field(wp_unslash($_POST['dealer_address'] ?? '')),
            'maps_url'               => esc_url_raw(wp_unslash($_POST['maps_url'] ?? '')),
            'email_1'                => is_email($email_1) ? $email_1 : '',
            'email_2'                => is_email($email_2) ? $email_2 : '',
            'contact_email'          => is_email($contact_email) ? $contact_email : '',
            'catchie_api_token'      => $new_token,
            'catchie_webhook_url'    => esc_url_raw(wp_unslash($_POST['catchie_webhook_url'] ?? '')),
            'catchie_webhook_secret' => $new_webhook_secret,
        ];

        update_option(VFVP_DEALER_SETTINGS_OPTION, $payload, true);
        vfvp_clear_dealer_settings_cache();
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        do_action('litespeed_purge_all');
        if (!headers_sent()) {
            header('X-LiteSpeed-Purge: *', false);
        }
        if (!empty($_POST['vfvp_generate_token'])) {
            $notice = 'Đã tạo mới Catchie Sync Token an toàn.';
        } elseif (!empty($_POST['vfvp_generate_webhook_secret'])) {
            $notice = 'Đã tạo mới Catchie Webhook Secret an toàn.';
        } elseif ($token_warn) {
            $notice = 'Đã lưu cấu hình đại lý. Token API mới dưới 24 ký tự nên đã giữ nguyên token cũ.';
        } else {
            $notice = 'Đã lưu cấu hình đại lý & Catchie.';
        }
    }

    $cfg = vfvp_get_dealer_settings(true);
    ?>
    <div class="wrap">
      <h1>Cấu hình Đại lý VinFast &amp; Kết nối Multi-Tenant Catchie</h1>
      <p class="description">Thay đổi thông tin tại đây sẽ tự động đồng bộ sang Email gửi khách, Bảng dự toán PDF/CSV, Schema SEO và API kết nối Catchie.</p>
      <?php if ($notice !== '') : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
      <?php endif; ?>

      <form method="post" action="">
        <?php wp_nonce_field('vfvp_save_dealer_settings', 'vfvp_dealer_settings_nonce'); ?>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row"><label for="tenant_id">Mã Tenant (Catchie)</label></th>
            <td><input name="tenant_id" id="tenant_id" type="text" class="regular-text" value="<?php echo esc_attr($cfg['tenant_id']); ?>"></td>
          </tr>
          <tr>
            <th scope="row"><label for="dealer_name">Tên đại lý</label></th>
            <td><input name="dealer_name" id="dealer_name" type="text" class="regular-text" value="<?php echo esc_attr($cfg['name']); ?>" required></td>
          </tr>
          <tr>
            <th scope="row"><label for="dealer_phone">Hotline tư vấn</label></th>
            <td><input name="dealer_phone" id="dealer_phone" type="text" class="regular-text" value="<?php echo esc_attr($cfg['phone']); ?>" required></td>
          </tr>
          <tr>
            <th scope="row"><label for="zalo_url">Link Zalo OA / Tư vấn</label></th>
            <td><input name="zalo_url" id="zalo_url" type="url" class="regular-text" value="<?php echo esc_attr($cfg['zalo_url']); ?>"></td>
          </tr>
          <tr>
            <th scope="row"><label for="dealer_address">Địa chỉ Showroom</label></th>
            <td><input name="dealer_address" id="dealer_address" type="text" class="large-text" value="<?php echo esc_attr($cfg['address']); ?>"></td>
          </tr>
          <tr>
            <th scope="row"><label for="maps_url">Link Google Maps</label></th>
            <td><input name="maps_url" id="maps_url" type="url" class="large-text" value="<?php echo esc_attr($cfg['maps_url']); ?>"></td>
          </tr>
          <tr>
            <th scope="row"><label for="email_1">Email nhận Lead 1</label></th>
            <td><input name="email_1" id="email_1" type="email" class="regular-text" value="<?php echo esc_attr($cfg['email_1']); ?>"></td>
          </tr>
          <tr>
            <th scope="row"><label for="email_2">Email nhận Lead 2</label></th>
            <td><input name="email_2" id="email_2" type="email" class="regular-text" value="<?php echo esc_attr($cfg['email_2']); ?>"></td>
          </tr>
          <tr>
            <th scope="row"><label for="contact_email">Email liên hệ hiển thị (Footer / Trang liên hệ)</label></th>
            <td><input name="contact_email" id="contact_email" type="email" class="regular-text" value="<?php echo esc_attr($cfg['contact_email']); ?>"></td>
          </tr>
          <?php
            $api_tok_current = (string) ($cfg['catchie_api_token'] ?? '');
            $api_tok_placeholder = $api_tok_current !== ''
                ? 'Đã cấu hình (****' . substr($api_tok_current, -4) . ')'
                : 'Tối thiểu 24 ký tự hoặc bấm Tạo Token mới';
          ?>
          <tr>
            <th scope="row"><label for="catchie_api_token">Catchie Sync API Token (Bearer)</label></th>
            <td>
              <input name="catchie_api_token" id="catchie_api_token" type="password" autocomplete="new-password" class="large-text code" value="" placeholder="<?php echo esc_attr($api_tok_placeholder); ?>">
              <p class="description">Endpoint: <code><?php echo esc_html(rest_url('vinfast/v1/sync/vehicles')); ?></code> (Header: <code>X-Catchie-Token</code> hoặc <code>Authorization: Bearer ...</code>). Để trống nếu muốn giữ nguyên token hiện có.</p>
              <button type="submit" name="vfvp_generate_token" value="1" class="button button-secondary" style="margin-top:6px;">Tạo Token mới (48 ký tự hex)</button>
            </td>
          </tr>
          <tr>
            <th scope="row"><label for="catchie_webhook_url">Catchie Lead Webhook URL</label></th>
            <td>
              <input name="catchie_webhook_url" id="catchie_webhook_url" type="url" class="large-text" value="<?php echo esc_attr($cfg['catchie_webhook_url']); ?>" placeholder="https://catchie.example.com/api/webhooks/vinfast-lead">
              <p class="description">Khi khách gửi form (Báo giá, Lái thử, Đặt lịch bảo dưỡng, Phụ kiện, Đặt cọc, Footer), hệ thống tự đẩy bản sao JSON không chặn luồng về URL này.</p>
            </td>
          </tr>
          <?php
            $wh_secret_current = (string) ($cfg['catchie_webhook_secret'] ?? '');
            $wh_secret_placeholder = $wh_secret_current !== ''
                ? 'Đã cấu hình (****' . substr($wh_secret_current, -4) . ')'
                : 'Chưa cấu hình (nhập secret hoặc bấm Tạo mới)';
          ?>
          <tr>
            <th scope="row"><label for="catchie_webhook_secret">Catchie Webhook Secret (HMAC-SHA256)</label></th>
            <td>
              <input name="catchie_webhook_secret" id="catchie_webhook_secret" type="password" autocomplete="new-password" class="large-text code" value="" placeholder="<?php echo esc_attr($wh_secret_placeholder); ?>">
              <p class="description">Secret độc lập dùng để ký header <code>X-Catchie-Signature</code>. Để trống nếu muốn giữ nguyên secret hiện có.</p>
              <button type="submit" name="vfvp_generate_webhook_secret" value="1" class="button button-secondary" style="margin-top:6px;">Tạo Webhook Secret mới (64 ký tự hex)</button>
            </td>
          </tr>
        </table>
        <?php submit_button('Lưu cấu hình Đại lý'); ?>
      </form>
    </div>
    <?php
}
