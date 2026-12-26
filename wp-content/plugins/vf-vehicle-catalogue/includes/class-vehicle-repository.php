<?php
/**
 * Canonical Vehicle Data Repository
 * Single Source of Truth for VinFast Cars, Specs, Versions, and Pricing
 * Uses WordPress query and metadata caches for the public catalogue.
 * File: inc/car-product/class-vehicle-repository.php
 */

defined('ABSPATH') || exit;

class VF_Vehicle_Repository {

    /** Public lookup. Numeric IDs and URL slugs have distinct entry points. */
    public static function get_car($slug_or_id) {
        if (!is_numeric($slug_or_id)) {
            return self::get_car_by_slug($slug_or_id);
        }

        $post = (int) $slug_or_id > 0 ? get_post((int) $slug_or_id) : null;
        $seed = vf_get_all_car_catalogue();
        if (!$post || !self::is_public($post) || !vf_is_catalogue_post($post, $seed)) {
            return null;
        }

        return self::build_public_car($post, $seed);
    }

    private static function is_public($post) {
        return $post->post_status === 'publish' && $post->post_password === '';
    }

    private static function build_public_car($post, $seed) {
        $car = vf_build_catalogue_car($post, $seed[$post->post_name] ?? null);
        return self::with_starting_price($car);
    }

    private static function with_starting_price($car) {
        if (empty($car['price_from']) && !empty($car['variants'])) {
            $prices = array_filter(array_map('intval', array_column($car['variants'], 'msrp')));
            if ($prices) {
                $car['price_from'] = min($prices);
            }
        }
        return $car;
    }

    /** Use WP's invalidated post/query/meta caches instead of caching a second public snapshot. */
    private static function catalogue_posts($seed, $slug = null) {
        $args = [
            'numberposts' => -1,
            'post_status' => 'publish',
            'orderby' => 'ID',
            'order' => 'ASC',
            'has_password' => false,
            'update_post_term_cache' => false,
        ];
        if ($slug !== null) {
            $args['post_name__in'] = [$slug];
        }

        // Existing stored seed rows also govern visibility (including unpublished rows).
        $legacy = [];
        if ($seed && ($slug === null || isset($seed[$slug]))) {
            $legacy_args = $args;
            unset($legacy_args['has_password']);
            $legacy_args['post_type'] = ['product', 'car_model'];
            $legacy_args['post_status'] = array_values(get_post_stati());
            $legacy_args['post_name__in'] = $slug === null ? array_keys($seed) : [$slug];
            $legacy = get_posts($legacy_args);
        }

        $product_args = $args;
        unset($product_args['has_password']);
        $product_args['post_status'] = array_values(get_post_stati());
        $products = get_posts($product_args + [
            'post_type' => 'product',
            'meta_key' => '_vf_is_vinfast',
            'meta_value' => 'yes',
        ]);
        $models = get_posts($args + ['post_type' => 'car_model']);

        $posts = [];
        foreach (array_merge($legacy, $models) as $post) {
            if (self::is_public($post) || !array_key_exists($post->post_name, $posts)) {
                $posts[$post->post_name] = $post;
            }
        }

        // An explicitly marked Product owns its slug, including its visibility.
        $owners = [];
        foreach ($products as $product) {
            $slug = $product->post_name;
            if ($slug !== '' && (self::is_public($product) || !isset($owners[$slug]))) {
                $owners[$slug] = $product;
            }
        }

        return $owners + $posts;
    }

    public static function normalize_slug($slug) {
        $slug = sanitize_title((string) $slug);
        static $aliases = [
            'vf2'                 => 'vinfast-vf-2',
            'vf-2'                => 'vinfast-vf-2',
            'vf3'                 => 'vinfast-vf-3',
            'vf-3'                => 'vinfast-vf-3',
            'vf5'                 => 'vinfast-vf-5',
            'vf-5'                => 'vinfast-vf-5',
            'vf6'                 => 'vinfast-vf-6',
            'vf-6'                => 'vinfast-vf-6',
            'vf7'                 => 'vinfast-vf-7',
            'vf-7'                => 'vinfast-vf-7',
            'vf8'                 => 'vinfast-vf-8',
            'vf-8'                => 'vinfast-vf-8',
            'vf8_allnew'          => 'vinfast-vf-8-all-new',
            'vf8-allnew'          => 'vinfast-vf-8-all-new',
            'vf-8-all-new'        => 'vinfast-vf-8-all-new',
            'vf9'                 => 'vinfast-vf-9',
            'vf-9'                => 'vinfast-vf-9',
            'mpv7'                => 'vinfast-vf-mpv-7',
            'mpv-7'               => 'vinfast-vf-mpv-7',
            'vf-mpv-7'            => 'vinfast-vf-mpv-7',
            'vfwild'              => 'vinfast-vf-wild',
            'vf-wild'             => 'vinfast-vf-wild',
            'minio'               => 'minio-green',
            'vinfast-minio-green' => 'minio-green',
            'herio'               => 'herio-green',
            'vinfast-herio-green' => 'herio-green',
            'nerio'               => 'nerio-green',
            'vinfast-nerio-green' => 'nerio-green',
            'limo'                => 'limo-green',
            'vinfast-limo-green'  => 'limo-green',
            'ecvan'               => 'ec-van',
            'vinfast-ec-van'      => 'ec-van',
        ];
        return $aliases[$slug] ?? $slug;
    }

    public static function get_car_by_slug($slug) {
        $slug = self::normalize_slug($slug);
        if ($slug === '') {
            return null;
        }
        $seed = vf_get_all_car_catalogue();
        $posts = self::catalogue_posts($seed, $slug);
        if (isset($posts[$slug])) {
            return self::is_public($posts[$slug]) ? self::build_public_car($posts[$slug], $seed) : null;
        }
        return isset($seed[$slug]) ? self::with_starting_price($seed[$slug]) : null;
    }

    public static function get_all_cars() {
        $seed = vf_get_all_car_catalogue();
        $cars = array_map([__CLASS__, 'with_starting_price'], $seed);
        foreach (self::catalogue_posts($seed) as $slug => $post) {
            if (self::is_public($post)) {
                $cars[$slug] = self::build_public_car($post, $seed);
            } else {
                unset($cars[$slug]);
            }
        }
        return $cars;
    }

    /**
     * Lấy danh sách màu sắc & ảnh tương ứng cho Color Studio
     *
     * @param int|string $slug_or_id
     * @return array
     */
    public static function get_color_studio($slug_or_id) {
        $car = self::get_car($slug_or_id);
        if (!$car || empty($car['colors'])) {
            return [];
        }
        return $car['colors'];
    }

    /**
     * Lấy ma trận giá các phiên bản (kèm pin / thuê pin)
     *
     * @param int|string $slug_or_id
     * @return array
     */
    public static function get_variants_pricing($slug_or_id) {
        $car = self::get_car($slug_or_id);
        if (!$car || empty($car['variants'])) {
            return [];
        }

        $matrix = [];
        foreach ($car['variants'] as $v) {
            if (!is_array($v) || !self::is_variant_active($v)) {
                continue;
            }
            $vid = $v['variant_id'] ?? sanitize_title($v['name']);
            $msrp = intval($v['msrp'] ?? 0);
            
            // Lấy giá mua đứt pin thực tế đã cấu hình, không cộng ước lượng không kiểm chứng (DATA-05)
            $battery_price = 0;
            if (!empty($v['battery_included_price']) && intval($v['battery_included_price']) > 0) {
                $battery_price = intval($v['battery_included_price']);
            } elseif (!empty($v['price_with_battery']) && intval($v['price_with_battery']) > 0) {
                $battery_price = intval($v['price_with_battery']);
            }

            $matrix[$vid] = [
                'name'                   => $v['name'],
                'msrp'                   => $msrp,
                'thue'                   => self::format_price($msrp),
                'mua'                    => $battery_price > 0 ? self::format_price($battery_price) : 'Liên hệ nhận báo giá',
                'approval_status'        => $v['approval_status'] ?? 'APPROVED',
                'public_display_enabled' => $v['public_display_enabled'] ?? true,
                'specs'                  => $v['specs'] ?? [],
            ];
        }

        return $matrix;
    }

    /** Check whether a variant is active (not soft-hidden on website). Defaults to true for legacy records. */
    public static function is_variant_active(array $variant): bool {
        if (!array_key_exists('is_active', $variant)) {
            return true;
        }
        return in_array($variant['is_active'], [true, 1, '1', 'true'], true);
    }

    /** Public numeric offers for cards and calculators, keyed by canonical variant and ownership. */
    public static function get_public_price_options($slug_or_id) {
        return self::get_public_price_options_for_car(self::get_car($slug_or_id) ?? []);
    }

    /** Apply the same price policy when the catalogue reader has already resolved the car. */
    public static function get_public_price_options_for_car(array $car) {
        $offers = [];
        if (!$car || ($car['status'] ?? '') === 'BLOCKED') {
            return $offers;
        }
        foreach ($car['variants'] ?? [] as $variant) {
            if (!is_array($variant) || !self::is_variant_active($variant) || !self::can_publish_price($variant) || empty($variant['variant_id'])) {
                continue;
            }
            $prices = [
                'thue' => $variant['msrp'] ?? 0,
                'mua' => $variant['battery_included_price'] ?? ($variant['price_with_battery'] ?? 0),
            ];
            foreach ($prices as $ownership => $price) {
                $price = max(0, (int) $price);
                if ($price === 0) {
                    continue;
                }
                $offers[] = [
                    'id' => $variant['variant_id'] . '-' . $ownership,
                    'name' => ($variant['name'] ?? $variant['variant_id']) . ($ownership === 'mua' ? ' (Mua pin)' : ' (Thuê pin)'),
                    'price' => $price,
                ];
            }
        }
        return $offers;
    }

    /** Normalize the flag explicitly so stored "false" never enables publication. */
    public static function can_publish_price(array $variant) {
        return ($variant['approval_status'] ?? '') === 'APPROVED'
            && in_array($variant['public_display_enabled'] ?? false, [true, 1, '1', 'true'], true);
    }

    /** Only these formatted values may be embedded in a public price selector. */
    public static function get_public_variants_pricing($slug_or_id) {
        $car = self::get_car($slug_or_id);
        $prices = [];
        if (($car['status'] ?? '') === 'BLOCKED') {
            return $prices;
        }

        foreach ($car['variants'] ?? [] as $variant) {
            if (!is_array($variant) || !self::is_variant_active($variant)) {
                continue;
            }
            $id = $variant['variant_id'] ?? '';
            if ($id === '') {
                continue;
            }
            $public = self::can_publish_price($variant);
            $battery = $variant['battery_included_price'] ?? ($variant['price_with_battery'] ?? 0);
            $prices[$id] = [
                'thue' => self::format_price($public ? ($variant['msrp'] ?? 0) : 0),
                'mua' => self::format_price($public ? $battery : 0),
            ];
        }
        return $prices;
    }

    /**
     * Định dạng giá tiền chuẩn VNĐ
     *
     * @param int|float $amount
     * @return string
     */
    public static function format_price($amount) {
        $num = intval($amount);
        if ($num <= 0) {
            return 'Liên hệ nhận báo giá';
        }
        return number_format($num, 0, ',', '.') . ' VNĐ';
    }
}
