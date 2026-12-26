<?php
/**
 * Đăng ký Mẫu xe và Phân loại xe trong WordPress.
 */

defined('ABSPATH') || exit;

add_action('init', 'vfvp_register_cpt');
function vfvp_register_cpt() {
    // CPT: Mẫu xe
    register_post_type('car_model', [
        'label'               => 'Mẫu xe',
        'labels'              => [
            'name'               => 'Mẫu xe',
            'singular_name'      => 'Mẫu xe',
            'add_new'            => 'Thêm xe mới',
            'add_new_item'       => 'Thêm mẫu xe',
            'edit_item'          => 'Chỉnh sửa xe',
            'new_item'           => 'Xe mới',
            'view_item'          => 'Xem xe',
            'search_items'       => 'Tìm xe',
            'not_found'          => 'Không tìm thấy xe',
            'menu_name'          => 'Mẫu xe',
        ],
        'public'              => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'query_var'           => true,
        'rewrite'             => ['slug' => 'xe', 'with_front' => false],
        'capability_type'     => 'post',
        'has_archive'         => 'dong-xe',
        'hierarchical'        => false,
        'menu_position'       => 5,
        'menu_icon'           => 'dashicons-car',
        'supports'            => ['title', 'editor', 'thumbnail', 'excerpt'],
        'show_in_rest'        => true,
    ]);

    // Taxonomy: Phân loại xe (chỉ 2 loại: Xe cá nhân, Xe dịch vụ)
    register_taxonomy('car_category', 'car_model', [
        'label'             => 'Phân loại xe',
        'labels'            => [
            'name'          => 'Phân loại xe',
            'singular_name' => 'Phân loại',
            'search_items'  => 'Tìm loại xe',
            'all_items'     => 'Tất cả',
            'edit_item'     => 'Chỉnh sửa',
            'add_new_item'  => 'Thêm phân loại',
        ],
        'hierarchical'      => true,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'phan-loai-xe'],
        'show_in_rest'      => true,
    ]);
}

// Tự động tạo 2 term mặc định
add_action('init', 'vfvp_create_default_terms', 20);
function vfvp_create_default_terms() {
    if (!term_exists('Xe cá nhân', 'car_category')) {
        wp_insert_term('Xe cá nhân', 'car_category', ['slug' => 'xe-ca-nhan']);
    }
    if (!term_exists('Xe dịch vụ', 'car_category')) {
        wp_insert_term('Xe dịch vụ', 'car_category', ['slug' => 'xe-dich-vu']);
    }
}

// Làm mới rewrite sau khi đổi theme.
add_action('after_switch_theme', 'vfvp_flush_rewrite');
function vfvp_flush_rewrite() {
    if (!post_type_exists('car_model') || !taxonomy_exists('car_category')) {
        vfvp_register_cpt();
    }
    flush_rewrite_rules();
}
