<?php
/**
 * SEO Schema JSON-LD (AutoDealer & Product/Car) và OpenGraph tự động theo cấu hình đại lý.
 * Không lộ giá chưa duyệt hoặc giá nội bộ NPP.
 */

defined('ABSPATH') || exit;

function vfvp_build_dealer_schema(): array {
    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : [
        'name'    => 'VinFast Minh Ngân Phú Thọ 3S',
        'phone'   => '0981 33 55 22',
        'address' => '',
    ];

    $schema = [
        '@context'  => 'https://schema.org',
        '@type'     => 'AutoDealer',
        'name'      => $dealer['name'],
        'url'       => home_url('/'),
        'telephone' => $dealer['phone'],
        'address'   => [
            '@type'          => 'PostalAddress',
            'streetAddress'  => $dealer['address'],
            'addressCountry' => 'VN',
        ],
        'openingHoursSpecification' => [[
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens'     => '08:00',
            'closes'    => '18:00',
        ]],
    ];

    return $schema;
}

function vfvp_build_vehicle_schema(int $post_id): ?array {
    if (!class_exists('VF_Vehicle_Repository')) {
        return null;
    }

    $car = VF_Vehicle_Repository::get_car($post_id);
    if (!$car || ($car['status'] ?? '') === 'BLOCKED') {
        return null;
    }

    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : ['name' => 'VinFast Minh Ngân Phú Thọ 3S'];
    $product_url = get_permalink($post_id) ?: home_url('/');

    $variant_offers = [];
    foreach (($car['variants'] ?? []) as $variant) {
        if (!is_array($variant) || !VF_Vehicle_Repository::is_variant_active($variant) || !VF_Vehicle_Repository::can_publish_price($variant) || empty($variant['variant_id'])) {
            continue;
        }
        $msrp = max(0, (int) ($variant['msrp'] ?? 0));
        if ($msrp <= 0) {
            continue;
        }
        $variant_name = wp_specialchars_decode(trim((string) ($variant['name'] ?? $variant['variant_id'])), ENT_QUOTES);
        if ($variant_name === '') {
            $variant_name = (string) $variant['variant_id'];
        }
        $variant_offers[] = [
            '@type'         => 'Offer',
            'name'          => $variant_name,
            'priceCurrency' => 'VND',
            'price'         => $msrp,
            'availability'  => 'https://schema.org/InStock',
            'url'           => $product_url,
            'seller'        => ['@type' => 'AutoDealer', 'name' => $dealer['name']],
        ];
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@type'    => ['Product', 'Car'],
        'name'     => wp_specialchars_decode((string) ($car['name'] ?? get_the_title($post_id)), ENT_QUOTES),
        'brand'    => ['@type' => 'Brand', 'name' => 'VinFast'],
        'url'      => $product_url,
    ];

    if (!empty($car['image'])) {
        $schema['image'] = esc_url_raw((string) $car['image']);
    }

    if (count($variant_offers) >= 2) {
        $prices = array_column($variant_offers, 'price');
        $schema['offers'] = [
            '@type'         => 'AggregateOffer',
            'priceCurrency' => 'VND',
            'lowPrice'      => (int) min($prices),
            'highPrice'     => (int) max($prices),
            'offerCount'    => count($variant_offers),
            'offers'        => $variant_offers,
        ];
    } elseif (count($variant_offers) === 1) {
        $schema['offers'] = $variant_offers[0];
    }

    return $schema;
}

/**
 * Lấy danh sách xe đang ACTIVE từ VF_Vehicle_Repository phân theo nhóm Cá nhân / Dịch vụ cho Menu & Footer.
 *
 * @return array{personal: array<int, array<string, mixed>>, commercial: array<int, array<string, mixed>>}
 */
function vfvp_get_menu_vehicle_groups(): array {
    $groups = ['personal' => [], 'commercial' => []];
    if (!class_exists('VF_Vehicle_Repository')) {
        return $groups;
    }

    $personal_order   = ['vf2' => 1, 'vf3' => 2, 'vf5' => 3, 'vf6' => 4, 'mpv7' => 5, 'vf7' => 6, 'vf8' => 7, 'vf8_allnew' => 8, 'vf9' => 9, 'vfwild' => 10];
    $commercial_order = ['minio' => 1, 'herio' => 2, 'nerio' => 3, 'limo' => 4, 'ecvan' => 5];
    $idx = 0;

    foreach (VF_Vehicle_Repository::get_all_cars() as $slug => $car) {
        if (!is_array($car) || ($car['status'] ?? '') === 'BLOCKED') {
            continue;
        }
        $post_id = (int) ($car['post_id'] ?? 0);
        if ($post_id <= 0) {
            continue;
        }
        $permalink = get_permalink($post_id);
        if (!$permalink) {
            continue;
        }
        $legacy        = (string) ($car['legacy_key'] ?? '');
        $is_commercial = (($car['collection_group'] ?? '') === 'commercial')
            || in_array($legacy, ['minio', 'herio', 'nerio', 'limo', 'ecvan'], true);
        $full_name     = wp_specialchars_decode(trim((string) ($car['name'] ?? get_the_title($post_id))), ENT_QUOTES);
        $short_name    = trim((string) preg_replace('/^VinFast\s+/iu', '', $full_name));
        if ($short_name === '') {
            $short_name = $full_name;
        }
        $segment = wp_specialchars_decode(trim((string) ($car['segment'] ?? '')), ENT_QUOTES);
        $image   = esc_url_raw((string) ($car['image'] ?? ''));

        $bucket = $is_commercial ? 'commercial' : 'personal';
        $map    = $is_commercial ? $commercial_order : $personal_order;
        $groups[$bucket][] = [
            'post_id'    => $post_id,
            'slug'       => (string) ($car['slug'] ?? $slug),
            'legacy_key' => $legacy,
            'name'       => $full_name,
            'short_name' => $short_name,
            'segment'    => $segment,
            'url'        => $permalink,
            'image'      => $image,
            '_sort'      => ($map[$legacy] ?? (1000 + $idx)),
        ];
        $idx++;
    }

    foreach (['personal', 'commercial'] as $bucket) {
        usort($groups[$bucket], static fn(array $a, array $b): int => $a['_sort'] <=> $b['_sort']);
    }

    return $groups;
}

add_action('wp_head', static function () {
    if (is_admin()) {
        return;
    }

    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : ['name' => 'VinFast Minh Ngân Phú Thọ 3S'];

    if (is_front_page() || is_home()) {
        $dealer_schema = vfvp_build_dealer_schema();
        echo '<script type="application/ld+json">' . wp_json_encode($dealer_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
        echo '<meta property="og:type" content="website">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr($dealer['name']) . '">' . "\n";
    } elseif (is_singular(['product', 'car_model'])) {
        $post_id = (int) get_queried_object_id();
        $veh_schema = vfvp_build_vehicle_schema($post_id);
        if ($veh_schema) {
            echo '<script type="application/ld+json">' . wp_json_encode($veh_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
            echo '<meta property="og:type" content="product">' . "\n";
            echo '<meta property="og:title" content="' . esc_attr($veh_schema['name'] . ' | ' . $dealer['name']) . '">' . "\n";
            if (!empty($veh_schema['image'])) {
                echo '<meta property="og:image" content="' . esc_url($veh_schema['image']) . '">' . "\n";
            }
        }
    }
}, 25);
