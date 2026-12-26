<?php
/**
 * VinFast Product & Pricing Database Seeder / Importer
 * Controlled, Idempotent import from vinfast_csbh_2026_10_price_seed.csv
 * File: inc/car-product/car-seeder.php
 */

defined('ABSPATH') || exit;

class VF_Car_Seeder {

    /**
     * Chạy quy trình Seeding (Hỗ trợ dry-run và commit thật)
     */
    public static function run($dry_run = true) {
        $results = [
            'mode'           => $dry_run ? 'DRY-RUN (Không ghi dữ liệu)' : 'COMMIT (Đã ghi vào Database)',
            'total_models'   => 0,
            'created'        => [],
            'updated'        => [],
            'blocked'        => [],
            'price_records'  => 0,
            'log'            => [],
        ];

        $catalogue = vf_get_all_car_catalogue();
        $results['total_models'] = count($catalogue);

        foreach ($catalogue as $slug => $car) {
            if ($car['status'] === 'BLOCKED') {
                $results['blocked'][] = [
                    'slug'   => $slug,
                    'name'   => $car['name'],
                    'reason' => $car['source_doc'],
                ];
                $results['log'][] = "[-] BỎ QUA MODEL [{$car['name']}]: {$car['source_doc']}";
                continue;
            }

            // Đếm số dòng giá
            $var_count = count($car['variants']);
            $results['price_records'] += $var_count;

            // Kiểm tra bài viết đã tồn tại chưa
            $existing_post = get_page_by_path($slug, OBJECT, 'product');
            $post_id = $existing_post ? $existing_post->ID : 0;

            if ($post_id > 0) {
                $results['updated'][] = [
                    'id'       => $post_id,
                    'slug'     => $slug,
                    'name'     => $car['name'],
                    'variants' => $var_count,
                ];
                $results['log'][] = "[✓] CẬP NHẬT MODEL [{$car['name']}] (ID: {$post_id}, {$var_count} phiên bản)";
            } else {
                $results['created'][] = [
                    'slug'     => $slug,
                    'name'     => $car['name'],
                    'variants' => $var_count,
                ];
                $results['log'][] = "[+] TẠO MỚI MODEL [{$car['name']}] (Slug: {$slug}, {$var_count} phiên bản)";
            }

            // Nếu không phải dry-run, tiến hành lưu vào DB
            if (!$dry_run) {
                $post_args = [
                    'post_title'   => $car['name'],
                    'post_name'    => $slug,
                    'post_content' => $car['desc'],
                    'post_excerpt' => $car['tagline'] . ' — ' . $car['segment'],
                    'post_status'  => 'publish',
                    'post_type'    => 'product',
                ];

                if ($post_id > 0) {
                    $post_args['ID'] = $post_id;
                    wp_update_post($post_args);
                } else {
                    $post_id = wp_insert_post($post_args);
                }

                if ($post_id && !is_wp_error($post_id)) {
                    // Đánh dấu cờ VinFast cho template router
                    update_post_meta($post_id, '_vf_is_vinfast', 'yes');
                    update_post_meta($post_id, '_vf_car_tagline', $car['tagline']);
                    update_post_meta($post_id, '_vf_car_segment', $car['segment']);
                    update_post_meta($post_id, '_vf_car_badge', $car['badge']);
                    update_post_meta($post_id, '_vf_car_status', $car['status']);
                    update_post_meta($post_id, '_vf_car_variants', $car['variants']);
                    update_post_meta($post_id, '_vf_car_colors', $car['colors']);

                    // Gán giá tối thiểu cho WooCommerce product
                    $min_msrp = 0;
                    if (!empty($car['variants'])) {
                        $min_msrp = $car['variants'][0]['msrp'];
                    }
                    update_post_meta($post_id, '_regular_price', $min_msrp);
                    update_post_meta($post_id, '_price', $min_msrp);
                    update_post_meta($post_id, '_visibility', 'visible');
                }
            }
        }

        return $results;
    }
}
