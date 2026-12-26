<?php
defined('ABSPATH') || exit;

function vfvp_is_promotion_popup($popup_id) {
    return get_post_field('post_name', $popup_id) === 'uu-dai-vinfast';
}

add_filter('pum_popup_overlay_classes', function ($classes, $popup_id) {
    if (vfvp_is_promotion_popup($popup_id)) {
        $classes[] = 'vf-promotion-popup';
    }
    return $classes;
}, 10, 2);

add_action('pum_preload_popup', function ($popup_id) {
    if (!vfvp_is_promotion_popup($popup_id)) {
        return;
    }

    $assets_url = get_stylesheet_directory_uri() . '/assets';
    $assets_path = dirname(__DIR__) . '/assets';
    wp_enqueue_style('vf-promotion-popup', $assets_url . '/css/promotion-popup.css', ['popup-maker-site'],
        filemtime($assets_path . '/css/promotion-popup.css'));
    wp_enqueue_script('vf-promotion-popup', $assets_url . '/js/promotion-popup.js', ['popup-maker-site'],
        filemtime($assets_path . '/js/promotion-popup.js'), true);
}, 20);
