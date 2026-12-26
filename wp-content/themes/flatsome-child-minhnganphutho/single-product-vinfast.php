<?php
/**
 * Template Name: VinFast Product Page Router
 */

defined('ABSPATH') || exit;

$vehicle_post = get_queried_object();
if (!$vehicle_post instanceof WP_Post || !in_array($vehicle_post->post_type, ['product', 'car_model'], true)) {
    return;
}

$vehicle_id = (int) $vehicle_post->ID;
$published = $vehicle_post->post_status === 'publish';
$editable_preview = is_preview() && current_user_can('edit_post', $vehicle_id);
$readable_private = $vehicle_post->post_status === 'private' && current_user_can('read_post', $vehicle_id);
if (!$published && !$editable_preview && !$readable_private) {
    status_header(404);
    nocache_headers();
    $not_found = get_404_template();
    if ($not_found) {
        require $not_found;
    }
    return;
}

if (post_password_required($vehicle_post)) {
    get_header();
    echo get_the_password_form($vehicle_post);
    get_footer();
    return;
}

$catalogue = vf_get_all_car_catalogue();
if (!vf_is_catalogue_post($vehicle_post, $catalogue)) {
    if ($vehicle_post->post_type === 'product') {
        require __DIR__ . '/single-product.php';
    }
    return;
}

$public_request = $published && $vehicle_post->post_password === '' && !is_preview();
$vehicle = $public_request
    ? VF_Vehicle_Repository::get_car($vehicle_id)
    : vf_get_car_data($vehicle_id);

$slug = $vehicle_post->post_name;
$canonical_key = $catalogue[$slug]['legacy_key'] ?? '';
$model_key = $canonical_key;
if ($model_key === '' && in_array($slug, array_column($catalogue, 'legacy_key'), true)) {
    $model_key = $slug;
}

$can_trade = $public_request && is_array($vehicle) && ($vehicle['status'] ?? '') !== 'BLOCKED';
$has_context_renderer = $canonical_key !== '' || in_array($model_key, ['vf2', 'vf3', 'vf5', 'vf6', 'vf7'], true);
$directory = __DIR__ . '/template-parts/product/';
$dedicated = $directory . 'single-' . $model_key . '.php';
$template_key = $can_trade && $has_context_renderer && is_file($dedicated) ? $model_key : 'default-car';

// The context identifies this request. Repository data stays on the server.
$vf_product_context = [
    'post_id' => $vehicle_id,
    'slug' => $slug,
    'model_key' => $model_key,
    'template_key' => $template_key,
    'name' => get_the_title($vehicle_id),
    'can_trade' => $can_trade,
];
require $directory . 'single-' . $vf_product_context['template_key'] . '.php';
