<?php
/**
 * Plugin Name: VinFast Vehicle Catalogue
 * Description: Kho xe, REST API và màn hình quản trị xe cho VinFast Minh Ngân Phú Thọ 3S.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

add_action('plugins_loaded', static function () {
    require_once __DIR__ . '/includes/catalogue-bootstrap.php';
});

add_action('after_setup_theme', static function () {
    require_once __DIR__ . '/includes/class-vehicle-api.php';

    if (!function_exists('vfvp_register_cpt')) {
        require_once __DIR__ . '/includes/car-model-registration.php';
    }

    // Nạp trong admin nếu theme chưa nạp metabox.
    if (is_admin() && !function_exists('vf_register_car_product_metabox')) {
        require_once __DIR__ . '/includes/car-admin-metabox.php';
    }
});

$vf_catalogue_reset_legacy_rewrites = static function () {
    // Flatsome Child vẫn đăng ký các đường dẫn này khi plugin tắt.
    if (!in_array(get_stylesheet(), ['flatsome-child', 'flatsome-child-minhnganphutho'], true)) {
        // WordPress tạo lại quy tắc ở request tiếp theo với cấu hình mới.
        delete_option('rewrite_rules');
    }
};
register_activation_hook(__FILE__, $vf_catalogue_reset_legacy_rewrites);
register_deactivation_hook(__FILE__, $vf_catalogue_reset_legacy_rewrites);
