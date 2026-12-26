<?php
defined('ABSPATH') || exit;

/**
 * Lấy thông tin định danh đại lý từ WP Admin (vfvp_dealer_settings), hằng số site hoặc inc/dealer-profile.php.
 *
 * @return array{name:string,phone:string,address:string,zalo_url:string,maps_url:string,tenant_id:string,contact_email:string}
 */
function vfvp_get_dealer_profile(bool $fresh = false) {
    static $cached = null;
    if (!$fresh && $cached !== null) {
        return $cached;
    }

    if (function_exists('vfvp_get_dealer_settings')) {
        $settings = vfvp_get_dealer_settings($fresh);
        $cached = [
            'tenant_id'     => (string) ($settings['tenant_id'] ?? 'vinfast-minh-ngan'),
            'name'          => (string) ($settings['name'] ?? 'VinFast Minh Ngân Phú Thọ 3S'),
            'phone'         => (string) ($settings['phone'] ?? '0981 33 55 22'),
            'address'       => (string) ($settings['address'] ?? ''),
            'zalo_url'      => (string) ($settings['zalo_url'] ?? ''),
            'maps_url'      => (string) ($settings['maps_url'] ?? ''),
            'contact_email' => (string) ($settings['contact_email'] ?? ''),
        ];
        return $cached;
    }

    $file = __DIR__ . '/dealer-profile.php';
    $data = file_exists($file) ? require $file : [];
    $data = is_array($data) ? $data : [];

    $phone = defined('VFVP_DEALER_PHONE') ? (string) VFVP_DEALER_PHONE : (string) ($data['phone'] ?? '0981 33 55 22');
    $digits = preg_replace('/\D+/', '', $phone);
    $emails = defined('VFVP_CONTACT_EMAILS') && is_array(VFVP_CONTACT_EMAILS) ? array_values(VFVP_CONTACT_EMAILS) : [];
    $cached = [
        'tenant_id'     => defined('VFVP_TENANT_ID') ? sanitize_title((string) VFVP_TENANT_ID) : 'vinfast-minh-ngan',
        'name'          => defined('VFVP_DEALER_NAME') ? (string) VFVP_DEALER_NAME : (string) ($data['name'] ?? 'VinFast Minh Ngân Phú Thọ 3S'),
        'phone'         => $phone,
        'address'       => defined('VFVP_DEALER_ADDRESS') ? (string) VFVP_DEALER_ADDRESS : (string) ($data['address'] ?? ''),
        'zalo_url'      => $digits !== '' ? 'https://zalo.me/' . $digits : '',
        'maps_url'      => '',
        'contact_email' => (string) ($data['contact_email'] ?? ($emails[0] ?? '')),
    ];

    return $cached;
}

/**
 * Chuẩn hóa danh sách đúng 2 người nhận chính thức (hợp đồng Dual-Recipient Minh Ngân).
 *
 * @param mixed $configured Danh sách email cấu hình.
 * @return array<int, string>
 */
function vfvp_dual_recipient_list($configured) {
    if (!is_array($configured) || count($configured) !== 2) {
        return [];
    }

    $recipients = [];
    foreach ($configured as $email) {
        if (!is_string($email) || !is_email(trim($email))) {
            return [];
        }
        $email = trim($email);
        $recipients[strtolower($email)] = $email;
    }

    return count($recipients) === 2 ? array_values($recipients) : [];
}

/**
 * Lấy danh sách người nhận Lead hợp lệ cho đại lý (ưu tiên vfvp_dealer_settings rồi mới tới VFVP_CONTACT_EMAILS).
 *
 * @return array<int, string>
 */
function vfvp_get_lead_recipients() {
    if (function_exists('vfvp_get_dealer_settings')) {
        $settings = vfvp_get_dealer_settings();
        $admin_emails = array_values(array_filter([
            (string) ($settings['email_1'] ?? ''),
            (string) ($settings['email_2'] ?? ''),
        ], static fn($e) => $e !== ''));
        $admin_dual = vfvp_dual_recipient_list($admin_emails);
        if (!empty($admin_dual)) {
            return $admin_dual;
        }
    }

    $configured = defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : [];
    $dual = vfvp_dual_recipient_list($configured);
    if (!empty($dual)) {
        return $dual;
    }

    $valid = [];
    if (is_array($configured)) {
        foreach ($configured as $email) {
            if (is_string($email) && is_email(trim($email))) {
                $clean = trim($email);
                $valid[strtolower($clean)] = $clean;
            }
        }
    }

    if (!empty($valid)) {
        return array_values($valid);
    }

    $fallback = get_option('admin_email');
    return (is_string($fallback) && is_email($fallback)) ? [$fallback] : [];
}

/**
 * Tạo địa chỉ email From hợp lệ theo chuẩn RFC (tránh lỗi cổng :PORT trên localhost).
 *
 * @param string $local_part Phần tên trước @ (mặc định 'no-reply').
 * @return string
 */
function vfvp_get_safe_mail_from_address($local_part = 'no-reply') {
    $local_part = preg_replace('/[^a-zA-Z0-9._+-]/', '', (string) $local_part);
    if ($local_part === '') {
        $local_part = 'no-reply';
    }

    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        $raw_host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
        $host = preg_replace('/:\d+$/', '', $raw_host);
    }
    $host = strtolower(trim((string) $host));
    if (strpos($host, 'www.') === 0) {
        $host = substr($host, 4);
    }

    if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || strpos($host, '.') === false) {
        $host = 'vinfastminhnganphutho-3s.local';
    }

    $candidate = $local_part . '@' . $host;
    return is_email($candidate) ? $candidate : 'no-reply@vinfastminhnganphutho-3s.local';
}
