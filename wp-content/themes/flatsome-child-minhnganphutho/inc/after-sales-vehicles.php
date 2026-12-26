<?php
defined('ABSPATH') || exit;

function vfvp_after_sales_vehicles() {
    // Keep previously accepted booking values and service for older, sales-blocked models.
    $legacy_booking_labels = [
        'vf3' => 'VF 3', 'vf5' => 'VF 5', 'vf6' => 'VF 6', 'mpv7' => 'VF MPV 7',
        'vf7' => 'VF 7', 'vf8' => 'VF 8', 'vf8_allnew' => 'VF 8 The All New', 'vf9' => 'VF 9',
        'minio' => 'Minio Green', 'herio' => 'Herio Green', 'nerio' => 'Nerio Green',
        'limo' => 'Limo Green', 'ecvan' => 'EC Van',
    ];

    $vehicles = [];
    foreach (VF_Vehicle_Repository::get_all_cars() as $slug => $car) {
        $legacy = $car['legacy_key'] ?? '';
        $post_key = empty($car['post_id']) ? '' : 'product-' . $car['post_id'];
        $status = $car['status'] ?? 'ACTIVE';
        $booking_label = $legacy_booking_labels[$legacy] ?? '';
        $service_override = $post_key === '' ? '' : get_post_meta($car['post_id'], '_vf_car_service_booking', true);
        $service = match ($service_override) {
            'yes' => true,
            'no'  => false,
            default => $status === 'ACTIVE' || ($status === 'BLOCKED' && $booking_label !== ''),
        };
        if ($status !== 'ACTIVE' && !$service) {
            continue;
        }

        $vehicles[$legacy ?: ($post_key ?: $slug)] = [
            'name'          => sanitize_text_field(wp_specialchars_decode($car['name'], ENT_QUOTES)),
            'slug'          => $slug,
            'post_key'      => $post_key,
            'booking_label' => $booking_label,
            'commercial'    => ($car['collection_group'] ?? '') === 'commercial',
            'service'       => $service,
        ];
    }

    return $vehicles;
}
