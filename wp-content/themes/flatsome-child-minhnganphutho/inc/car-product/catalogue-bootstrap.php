<?php
/**
 * Cầu nối cho Flatsome Child khi plugin kho xe được cài cùng bộ mã.
 */

defined('ABSPATH') || exit;

// Giữ thứ tự đăng ký hook REST của theme, kể cả khi plugin đang tắt.
if (file_exists(WP_PLUGIN_DIR . '/vf-vehicle-catalogue/includes/catalogue-bootstrap.php')) {
    require_once WP_PLUGIN_DIR . '/vf-vehicle-catalogue/includes/catalogue-bootstrap.php';
}
if (file_exists(WP_PLUGIN_DIR . '/vf-vehicle-catalogue/includes/class-vehicle-api.php')) {
    require_once WP_PLUGIN_DIR . '/vf-vehicle-catalogue/includes/class-vehicle-api.php';
}
