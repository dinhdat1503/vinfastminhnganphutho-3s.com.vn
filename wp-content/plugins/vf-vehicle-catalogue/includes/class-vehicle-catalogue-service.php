<?php
/**
 * Shared Vehicle Catalogue Write Service (TAC-AUD-003 + TAC-AUD-005)
 * Single write path for both REST /vinfast/v1/sync/vehicles and WP Admin metabox.
 */

defined('ABSPATH') || exit;

class VF_Vehicle_Catalogue_Service {

    const MIN_PRICE      = 50000000;
    const MAX_PRICE      = 20000000000;
    const MAX_BATCH_SIZE = 30;

    const TOP_LEVEL_ALLOWLIST = ['request_id', 'vehicles'];
    const VEHICLE_ALLOWLIST   = ['slug', 'status', 'expected_version', 'deposit_amount', 'variants'];
    const VARIANT_ALLOWLIST   = [
        'variant_id',
        'name',
        'msrp',
        'battery_included_price',
        'approval_status',
        'public_display_enabled',
        'is_active',
        'create_if_missing',
    ];

    const ALLOWED_STATUS     = ['ACTIVE', 'BLOCKED'];
    const ALLOWED_APPROVAL   = ['APPROVED', 'PENDING_APPROVAL', 'REJECTED'];
    const VARIANT_ID_PATTERN = '/\A[a-z0-9][a-z0-9_-]{0,63}\z/';

    /**
     * Tạo bảng InnoDB idempotency & append-only audit log nếu chưa tồn tại (chạy ngoài transaction).
     */
    public static function ensure_tables(): void {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $idem_table      = $wpdb->prefix . 'vf_catalogue_idempotency';
        $audit_table     = $wpdb->prefix . 'vf_catalogue_audit_log';

        $wpdb->query(
            "CREATE TABLE IF NOT EXISTS {$idem_table} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tenant_id VARCHAR(120) NOT NULL,
                request_id VARCHAR(120) NOT NULL,
                payload_hash CHAR(64) NOT NULL,
                response_json LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_tenant_request (tenant_id, request_id)
            ) ENGINE=InnoDB {$charset_collate}"
        );

        $wpdb->query(
            "CREATE TABLE IF NOT EXISTS {$audit_table} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tenant_id VARCHAR(120) NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                slug VARCHAR(200) NOT NULL,
                actor VARCHAR(160) NOT NULL,
                source VARCHAR(32) NOT NULL,
                request_id VARCHAR(120) NOT NULL DEFAULT '',
                old_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
                new_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
                old_prices LONGTEXT NOT NULL,
                new_prices LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_product_created (product_id, created_at),
                KEY idx_request_id (request_id)
            ) ENGINE=InnoDB {$charset_collate}"
        );

        $ensured = true;
    }

    public static function get_tenant_id(): string {
        if (function_exists('vfvp_get_dealer_settings')) {
            $settings = vfvp_get_dealer_settings();
            $tid = sanitize_title((string) ($settings['tenant_id'] ?? ''));
            if ($tid !== '') {
                return $tid;
            }
        }
        return 'vinfast-minh-ngan';
    }

    public static function get_version(int $post_id): int {
        wp_cache_delete($post_id, 'post_meta');
        $ver = get_post_meta($post_id, '_vf_catalogue_version', true);
        if ($ver === '' || $ver === false || !is_numeric($ver)) {
            return 0;
        }
        return max(0, (int) $ver);
    }

    public static function is_remote_sync_locked(int $post_id): bool {
        if ($post_id <= 0) {
            return false;
        }
        wp_cache_delete($post_id, 'post_meta');
        return get_post_meta($post_id, '_vf_remote_sync_locked', true) === 'yes';
    }

    public static function is_valid_price($val): bool {
        if (!is_int($val)) {
            return false;
        }
        return $val === 0 || ($val >= self::MIN_PRICE && $val <= self::MAX_PRICE);
    }

    /**
     * Đọc danh sách variants hiện có của Product (từ post meta hoặc seed fallback).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function get_existing_variants_map(int $post_id): array {
        wp_cache_delete($post_id, 'post_meta');
        $raw = get_post_meta($post_id, '_vf_car_variants', true);
        if (!is_array($raw) || empty($raw)) {
            $car = function_exists('vf_get_car_data') ? vf_get_car_data($post_id) : null;
            $raw = is_array($car['variants'] ?? null) ? $car['variants'] : [];
        }

        $map = [];
        foreach ($raw as $v) {
            if (!is_array($v) || empty($v['variant_id'])) {
                continue;
            }
            $vid = (string) $v['variant_id'];
            $map[$vid] = $v;
        }
        return $map;
    }

    private static function snapshot_price_state(
        int $post_id,
        ?array $variants_list = null,
        ?string $status = null,
        ?int $deposit_amount = null
    ): array {
        if ($variants_list === null) {
            $variants_list = array_values(self::get_existing_variants_map($post_id));
        }
        if ($status === null) {
            $st = (string) get_post_meta($post_id, '_vf_car_status', true);
            $status = $st !== '' ? $st : 'ACTIVE';
        }
        if ($deposit_amount === null) {
            $dep = get_post_meta($post_id, '_vf_car_deposit_amount', true);
            $deposit_amount = is_numeric($dep) ? (int) $dep : 0;
        }

        $clean_variants = [];
        foreach ($variants_list as $v) {
            if (!is_array($v) || empty($v['variant_id'])) {
                continue;
            }
            $clean_variants[(string) $v['variant_id']] = [
                'variant_id'             => (string) $v['variant_id'],
                'name'                   => (string) ($v['name'] ?? ''),
                'msrp'                   => (int) ($v['msrp'] ?? 0),
                'battery_included_price' => (int) ($v['battery_included_price'] ?? ($v['price_with_battery'] ?? 0)),
                'approval_status'        => (string) ($v['approval_status'] ?? 'PENDING_APPROVAL'),
                'public_display_enabled' => !empty($v['public_display_enabled']),
                'is_active'              => !array_key_exists('is_active', $v) || in_array($v['is_active'], [true, 1, '1', 'true'], true),
            ];
        }

        return [
            'status'         => $status,
            'deposit_amount' => $deposit_amount,
            'variants'       => $clean_variants,
        ];
    }

    private static function canonicalize_for_hash($value) {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map([__CLASS__, 'canonicalize_for_hash'], $value);
        }
        $copy = [];
        foreach ($value as $k => $v) {
            $copy[$k] = self::canonicalize_for_hash($v);
        }
        ksort($copy, SORT_STRING);
        return $copy;
    }

    private static function compute_payload_hash(array $body): string {
        $normalized = self::canonicalize_for_hash($body);
        return hash('sha256', (string) wp_json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function resolve_canonical_product_id(string $raw_slug): int {
        if (!class_exists('VF_Vehicle_Repository')) {
            return 0;
        }
        $slug = VF_Vehicle_Repository::normalize_slug($raw_slug);
        if ($slug === '') {
            return 0;
        }
        $car = VF_Vehicle_Repository::get_car_by_slug($slug);
        $pid = (int) ($car['post_id'] ?? 0);
        if ($pid > 0 && get_post_type($pid) === 'product') {
            return $pid;
        }
        return 0;
    }

    private static function insert_audit_entry(array $entry): bool {
        global $wpdb;
        $audit_table = $wpdb->prefix . 'vf_catalogue_audit_log';
        $res = $wpdb->insert(
            $audit_table,
            [
                'tenant_id'   => (string) $entry['tenant_id'],
                'product_id'  => (int) $entry['product_id'],
                'slug'        => (string) $entry['slug'],
                'actor'       => (string) $entry['actor'],
                'source'      => (string) $entry['source'],
                'request_id'  => (string) ($entry['request_id'] ?? ''),
                'old_version' => (int) $entry['old_version'],
                'new_version' => (int) $entry['new_version'],
                'old_prices'  => (string) wp_json_encode($entry['old_prices'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'new_prices'  => (string) wp_json_encode($entry['new_prices'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at'  => gmdate('Y-m-d H:i:s'),
            ],
            ['%s', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s']
        );
        return $res !== false;
    }

    private static function invalidate_post_caches(array $post_ids): void {
        foreach ($post_ids as $pid) {
            clean_post_cache((int) $pid);
            wp_cache_delete((int) $pid, 'post_meta');
        }
        wp_cache_flush();
    }

    /**
     * Đồng bộ batch xe từ Catchie REST API theo thứ tự bắt buộc:
     * Validate All-or-Nothing -> GET_LOCK -> Idempotency -> Version Guard -> Transaction + Audit -> Cache Invalidation.
     *
     * @return array<string, mixed>|WP_Error
     */
    public static function sync_vehicles_batch(array $body, string $actor) {
        global $wpdb;

        if (empty($body) || array_is_list($body)) {
            return new WP_Error('invalid_payload', 'Payload phải là JSON object hợp lệ.', ['status' => 422]);
        }

        // Kiểm tra top-level allowlist
        foreach (array_keys($body) as $k) {
            $ks = (string) $k;
            if (stripos($ks, 'npp_') === 0 || !in_array($ks, self::TOP_LEVEL_ALLOWLIST, true)) {
                return new WP_Error(
                    'unsupported_top_level_field',
                    "Payload chứa trường không được phép ở cấp root: {$ks}.",
                    ['status' => 422]
                );
            }
        }

        // Validate request_id
        $request_id = $body['request_id'] ?? null;
        if (!is_string($request_id)) {
            return new WP_Error('invalid_request_id', 'Thiếu hoặc sai kiểu request_id (bắt buộc chuỗi <= 120 ký tự).', ['status' => 422]);
        }
        $request_id = trim($request_id);
        if ($request_id === '' || strlen($request_id) > 120 || preg_match('/[\x00-\x1F\x7F]/', $request_id)) {
            return new WP_Error('invalid_request_id', 'request_id không được rỗng và tối đa 120 ký tự.', ['status' => 422]);
        }

        // Validate vehicles array
        $items = $body['vehicles'] ?? null;
        if (!is_array($items) || empty($items) || !array_is_list($items)) {
            return new WP_Error('invalid_vehicles', 'Trường vehicles bắt buộc là mảng không rỗng.', ['status' => 422]);
        }
        if (count($items) > self::MAX_BATCH_SIZE) {
            return new WP_Error('batch_too_large', 'Tối đa ' . self::MAX_BATCH_SIZE . ' xe trong một batch.', ['status' => 422]);
        }

        $validation_errors = [];
        $not_found_errors  = [];
        $locked_slugs      = [];
        $seen_slugs        = [];
        $plan              = [];

        foreach ($items as $idx => $item) {
            if (!is_array($item) || array_is_list($item)) {
                $validation_errors[] = ['index' => $idx, 'code' => 'invalid_vehicle_item', 'message' => 'Mỗi phần tử vehicles phải là JSON object.'];
                continue;
            }

            $raw_slug = $item['slug'] ?? '';
            $slug_label = is_string($raw_slug) && trim($raw_slug) !== '' ? trim($raw_slug) : "index_{$idx}";

            // Kiểm tra per-vehicle allowlist & denylist
            $item_bad_keys = [];
            foreach (array_keys($item) as $vk) {
                $vks = (string) $vk;
                if (stripos($vks, 'npp_') === 0 || !in_array($vks, self::VEHICLE_ALLOWLIST, true)) {
                    $item_bad_keys[] = $vks;
                }
            }
            if (!empty($item_bad_keys)) {
                $validation_errors[] = [
                    'slug'    => $slug_label,
                    'code'    => 'forbidden_vehicle_fields',
                    'message' => 'Chứa trường bị cấm hoặc ngoài allowlist: ' . implode(', ', $item_bad_keys),
                ];
                continue;
            }

            if (!is_string($raw_slug) || trim($raw_slug) === '') {
                $validation_errors[] = ['slug' => $slug_label, 'code' => 'missing_slug', 'message' => 'Thiếu slug hợp lệ.'];
                continue;
            }

            $slug = VF_Vehicle_Repository::normalize_slug($raw_slug);
            if (isset($seen_slugs[$slug])) {
                $validation_errors[] = ['slug' => $slug, 'code' => 'duplicate_slug', 'message' => 'Trùng lặp slug trong cùng batch.'];
                continue;
            }
            $seen_slugs[$slug] = true;

            $pid = self::resolve_canonical_product_id($slug);
            if ($pid <= 0) {
                $not_found_errors[] = ['slug' => $slug, 'code' => 'vehicle_not_found', 'message' => "Không tìm thấy Product canonical cho slug {$slug}."];
                continue;
            }

            if (self::is_remote_sync_locked($pid)) {
                $locked_slugs[] = $slug;
                continue;
            }

            $has_variants = array_key_exists('variants', $item);
            $has_deposit  = array_key_exists('deposit_amount', $item);
            $has_status   = array_key_exists('status', $item);

            if (!$has_variants && !$has_deposit && !$has_status) {
                $validation_errors[] = ['slug' => $slug, 'code' => 'empty_vehicle_update', 'message' => 'Không có trường cập nhật nào cho xe này.'];
                continue;
            }

            // expected_version bắt buộc cho mọi thao tác sync (kể cả khi chỉ đổi status ACTIVE/BLOCKED)
            if (!array_key_exists('expected_version', $item)) {
                $validation_errors[] = [
                    'slug'    => $slug,
                    'code'    => 'missing_expected_version',
                    'message' => 'Thiếu expected_version bắt buộc cho mọi phần tử vehicles.',
                ];
                continue;
            }
            if (!is_int($item['expected_version']) || $item['expected_version'] < 0) {
                $validation_errors[] = [
                    'slug'    => $slug,
                    'code'    => 'invalid_expected_version',
                    'message' => 'expected_version bắt buộc là số nguyên >= 0.',
                ];
                continue;
            }
            $expected_version = $item['expected_version'];

            $next_status = null;
            if ($has_status) {
                if (!is_string($item['status']) || !in_array($item['status'], self::ALLOWED_STATUS, true)) {
                    $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_status', 'message' => 'status phải là ACTIVE hoặc BLOCKED.'];
                    continue;
                }
                $next_status = $item['status'];
            }

            $next_deposit = null;
            if ($has_deposit) {
                if (!is_int($item['deposit_amount']) || $item['deposit_amount'] < 0 || $item['deposit_amount'] > self::MAX_PRICE) {
                    $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_deposit_amount', 'message' => 'deposit_amount phải là số nguyên >= 0.'];
                    continue;
                }
                $next_deposit = $item['deposit_amount'];
            }

            $existing_map = self::get_existing_variants_map($pid);
            $merged_variants_list = null;

            if ($has_variants) {
                if (!is_array($item['variants']) || empty($item['variants']) || !array_is_list($item['variants'])) {
                    $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_variants', 'message' => 'variants phải là mảng không rỗng.'];
                    continue;
                }

                $merged_map  = $existing_map;
                $seen_vids   = [];
                $variant_err = false;

                foreach ($item['variants'] as $v_idx => $v) {
                    if (!is_array($v) || array_is_list($v)) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_variant_item', 'message' => "Variant #{$v_idx} phải là JSON object."];
                        $variant_err = true;
                        break;
                    }

                    $bad_v_keys = [];
                    foreach (array_keys($v) as $vk) {
                        $vks = (string) $vk;
                        if (stripos($vks, 'npp_') === 0 || !in_array($vks, self::VARIANT_ALLOWLIST, true)) {
                            $bad_v_keys[] = $vks;
                        }
                    }
                    if (!empty($bad_v_keys)) {
                        $validation_errors[] = [
                            'slug'    => $slug,
                            'code'    => 'forbidden_variant_fields',
                            'message' => 'Variant chứa trường bị cấm hoặc ngoài allowlist: ' . implode(', ', $bad_v_keys),
                        ];
                        $variant_err = true;
                        break;
                    }

                    $vid = $v['variant_id'] ?? null;
                    if (!is_string($vid) || !preg_match(self::VARIANT_ID_PATTERN, $vid)) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_variant_id', 'message' => 'variant_id không hợp lệ.'];
                        $variant_err = true;
                        break;
                    }
                    if (isset($seen_vids[$vid])) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'duplicate_variant_id', 'message' => "Trùng lặp variant_id {$vid}."];
                        $variant_err = true;
                        break;
                    }
                    $seen_vids[$vid] = true;

                    $create_if_missing = false;
                    if (array_key_exists('create_if_missing', $v)) {
                        if (!is_bool($v['create_if_missing'])) {
                            $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_create_if_missing', 'message' => "Variant {$vid}: create_if_missing phải là boolean."];
                            $variant_err = true;
                            break;
                        }
                        $create_if_missing = $v['create_if_missing'];
                    }

                    $is_existing_variant = isset($existing_map[$vid]);
                    if (!$is_existing_variant && !$create_if_missing) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'unknown_variant_id', 'message' => "Không tồn tại variant_id '{$vid}' trên xe {$slug} (không tự tạo mới)."];
                        $variant_err = true;
                        break;
                    }

                    $clean_name = null;
                    if (array_key_exists('name', $v)) {
                        if (!is_string($v['name'])) {
                            $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_variant_name', 'message' => "Variant {$vid}: name phải là chuỗi."];
                            $variant_err = true;
                            break;
                        }
                        $clean_name = trim(sanitize_text_field($v['name']));
                        if ($clean_name === '' || mb_strlen($clean_name, 'UTF-8') > 160) {
                            $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_variant_name', 'message' => "Variant {$vid}: name rỗng hoặc vượt quá 160 ký tự."];
                            $variant_err = true;
                            break;
                        }
                    }

                    if (array_key_exists('msrp', $v) && !self::is_valid_price($v['msrp'])) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_msrp', 'message' => "Variant {$vid}: msrp phải là số nguyên 0 hoặc trong [50.000.000..20.000.000.000]."];
                        $variant_err = true;
                        break;
                    }

                    if (array_key_exists('battery_included_price', $v) && !self::is_valid_price($v['battery_included_price'])) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_battery_included_price', 'message' => "Variant {$vid}: battery_included_price phải là số nguyên 0 hoặc trong [50.000.000..20.000.000.000]."];
                        $variant_err = true;
                        break;
                    }

                    if (array_key_exists('approval_status', $v) && (!is_string($v['approval_status']) || !in_array($v['approval_status'], self::ALLOWED_APPROVAL, true))) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_approval_status', 'message' => "Variant {$vid}: approval_status không hợp lệ."];
                        $variant_err = true;
                        break;
                    }

                    if (array_key_exists('public_display_enabled', $v) && !is_bool($v['public_display_enabled'])) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_public_display_enabled', 'message' => "Variant {$vid}: public_display_enabled phải là boolean."];
                        $variant_err = true;
                        break;
                    }

                    if (array_key_exists('is_active', $v) && !is_bool($v['is_active'])) {
                        $validation_errors[] = ['slug' => $slug, 'code' => 'invalid_is_active', 'message' => "Variant {$vid}: is_active phải là boolean."];
                        $variant_err = true;
                        break;
                    }

                    if (!$is_existing_variant) {
                        if ($clean_name === null || !array_key_exists('msrp', $v)) {
                            $validation_errors[] = ['slug' => $slug, 'code' => 'missing_new_variant_fields', 'message' => "Variant {$vid}: tạo mới bắt buộc có name và msrp."];
                            $variant_err = true;
                            break;
                        }
                        $batt_price = array_key_exists('battery_included_price', $v) ? $v['battery_included_price'] : 0;
                        $merged = [
                            'variant_id'             => $vid,
                            'name'                   => $clean_name,
                            'msrp'                   => $v['msrp'],
                            'battery_included_price' => $batt_price,
                            'price_with_battery'     => $batt_price,
                            'npp_regular_internal'   => 0,
                            'npp_caqd_internal'      => 0,
                            'approval_status'        => $v['approval_status'] ?? 'PENDING_APPROVAL',
                            'public_display_enabled' => $v['public_display_enabled'] ?? false,
                            'is_active'              => $v['is_active'] ?? true,
                            'specs'                  => [],
                        ];
                    } else {
                        $merged = $existing_map[$vid];
                        unset($merged['create_if_missing']);
                        if ($clean_name !== null) {
                            $merged['name'] = $clean_name;
                        }
                        if (array_key_exists('msrp', $v)) {
                            $merged['msrp'] = $v['msrp'];
                        }
                        if (array_key_exists('battery_included_price', $v)) {
                            $merged['battery_included_price'] = $v['battery_included_price'];
                            $merged['price_with_battery']     = $v['battery_included_price'];
                        }
                        if (array_key_exists('approval_status', $v)) {
                            $merged['approval_status'] = $v['approval_status'];
                        }
                        if (array_key_exists('public_display_enabled', $v)) {
                            $merged['public_display_enabled'] = $v['public_display_enabled'];
                        }
                        if (array_key_exists('is_active', $v)) {
                            $merged['is_active'] = $v['is_active'];
                        }
                    }

                    $merged_map[$vid] = $merged;
                }

                if ($variant_err) {
                    continue;
                }

                $merged_variants_list = array_values($merged_map);
            }

            $plan[] = [
                'post_id'          => $pid,
                'slug'             => $slug,
                'expected_version' => $expected_version,
                'status'           => $next_status,
                'deposit_amount'   => $next_deposit,
                'variants'         => $merged_variants_list,
            ];
        }

        if (!empty($locked_slugs)) {
            return new WP_Error(
                'vehicle_remote_sync_locked',
                'Dòng xe bị khóa đồng bộ từ xa (_vf_remote_sync_locked): ' . implode(', ', $locked_slugs) . '.',
                [
                    'status'       => 422,
                    'locked_slugs' => $locked_slugs,
                ]
            );
        }

        if (!empty($validation_errors)) {
            return new WP_Error(
                'vehicle_sync_validation_failed',
                'Dữ liệu đồng bộ xe không hợp lệ (All-or-Nothing, không có thay đổi nào được ghi).',
                [
                    'status' => 422,
                    'errors' => array_merge($validation_errors, $not_found_errors),
                ]
            );
        }

        if (!empty($not_found_errors)) {
            return new WP_Error(
                'vehicle_not_found',
                'Không tìm thấy Product canonical trong kho xe.',
                [
                    'status' => 404,
                    'errors' => $not_found_errors,
                ]
            );
        }

        self::ensure_tables();
        $tenant_id    = self::get_tenant_id();
        $payload_hash = self::compute_payload_hash($body);
        $lock_name    = 'vf_cat_sync_' . substr(hash('sha256', $tenant_id), 0, 32);

        $got_lock = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $lock_name, 5));
        if ((int) $got_lock !== 1) {
            return new WP_Error('sync_lock_busy', 'Hệ thống đang bận đồng bộ kho xe, vui lòng thử lại.', ['status' => 409]);
        }

        try {
            // Bước 4: Kiểm tra request_id idempotency theo (tenant_id, request_id)
            $idem_table = $wpdb->prefix . 'vf_catalogue_idempotency';
            $existing_idem = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT payload_hash, response_json FROM {$idem_table} WHERE tenant_id = %s AND request_id = %s LIMIT 1",
                    $tenant_id,
                    $request_id
                ),
                ARRAY_A
            );

            if (is_array($existing_idem)) {
                if (hash_equals((string) $existing_idem['payload_hash'], $payload_hash)) {
                    $cached_resp = json_decode((string) $existing_idem['response_json'], true);
                    if (!is_array($cached_resp)) {
                        $cached_resp = ['success' => true, 'request_id' => $request_id, 'updated' => []];
                    }
                    $cached_resp['idempotent'] = true;
                    return $cached_resp;
                }
                return new WP_Error(
                    'idempotency_payload_mismatch',
                    'request_id đã tồn tại với payload khác (409 Conflict).',
                    ['status' => 409]
                );
            }

            // Bước 5: Kiểm tra expected_version cho toàn bộ batch trước khi ghi
            $conflicts = [];
            foreach ($plan as &$p) {
                $cur_ver = self::get_version((int) $p['post_id']);
                $p['current_version'] = $cur_ver;
                if ($p['expected_version'] !== null && $p['expected_version'] !== $cur_ver) {
                    $conflicts[] = [
                        'slug'             => $p['slug'],
                        'post_id'          => $p['post_id'],
                        'expected_version' => $p['expected_version'],
                        'current_version'  => $cur_ver,
                    ];
                }
            }
            unset($p);

            if (!empty($conflicts)) {
                return new WP_Error(
                    'version_conflict',
                    'Xung đột phiên bản dữ liệu xe (_vf_catalogue_version). Toàn bộ batch bị hủy.',
                    [
                        'status'    => 409,
                        'conflicts' => $conflicts,
                    ]
                );
            }

            // Bước 6: Ghi toàn bộ batch trong InnoDB transaction + tăng version + append-only audit + idempotency
            $wpdb->query('START TRANSACTION');
            $committed = false;

            try {
                $updated_rows = [];
                $touched_pids = [];

                foreach ($plan as $p) {
                    $pid         = (int) $p['post_id'];
                    $old_version = (int) $p['current_version'];
                    $new_version = $old_version + 1;
                    $old_prices  = self::snapshot_price_state($pid);

                    if ($p['status'] !== null) {
                        update_post_meta($pid, '_vf_car_status', $p['status']);
                    }
                    if ($p['deposit_amount'] !== null) {
                        if ($p['deposit_amount'] === 0) {
                            delete_post_meta($pid, '_vf_car_deposit_amount');
                        } else {
                            update_post_meta($pid, '_vf_car_deposit_amount', $p['deposit_amount']);
                        }
                    }
                    if ($p['variants'] !== null) {
                        update_post_meta($pid, '_vf_car_variants', wp_slash($p['variants']));
                    }
                    update_post_meta($pid, '_vf_catalogue_version', $new_version);

                    $new_prices = self::snapshot_price_state(
                        $pid,
                        $p['variants'],
                        $p['status'],
                        $p['deposit_amount']
                    );

                    $audit_ok = self::insert_audit_entry([
                        'tenant_id'   => $tenant_id,
                        'product_id'  => $pid,
                        'slug'        => $p['slug'],
                        'actor'       => $actor,
                        'source'      => 'catchie_api',
                        'request_id'  => $request_id,
                        'old_version' => $old_version,
                        'new_version' => $new_version,
                        'old_prices'  => $old_prices,
                        'new_prices'  => $new_prices,
                    ]);
                    if (!$audit_ok) {
                        throw new RuntimeException('Không thể ghi audit log cho xe ' . $p['slug']);
                    }

                    $updated_rows[] = [
                        'slug'        => $p['slug'],
                        'post_id'     => $pid,
                        'old_version' => $old_version,
                        'new_version' => $new_version,
                    ];
                    $touched_pids[] = $pid;
                }

                $response_payload = [
                    'success'    => true,
                    'idempotent' => false,
                    'request_id' => $request_id,
                    'actor'      => $actor,
                    'updated'    => $updated_rows,
                    'errors'     => [],
                ];

                $idem_ok = $wpdb->insert(
                    $idem_table,
                    [
                        'tenant_id'     => $tenant_id,
                        'request_id'    => $request_id,
                        'payload_hash'  => $payload_hash,
                        'response_json' => (string) wp_json_encode($response_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at'    => gmdate('Y-m-d H:i:s'),
                    ],
                    ['%s', '%s', '%s', '%s', '%s']
                );
                if ($idem_ok === false) {
                    throw new RuntimeException('Không thể lưu idempotency record.');
                }

                if ($wpdb->last_error !== '') {
                    throw new RuntimeException('DB error: ' . $wpdb->last_error);
                }

                $wpdb->query('COMMIT');
                $committed = true;

                // Bước 7: Invalidate cache sau khi commit thành công
                self::invalidate_post_caches($touched_pids);

                return $response_payload;
            } catch (Throwable $e) {
                if (!$committed) {
                    $wpdb->query('ROLLBACK');
                    self::invalidate_post_caches(array_column($plan, 'post_id'));
                }
                return new WP_Error('vehicle_sync_commit_failed', 'Lỗi khi lưu dữ liệu đồng bộ xe.', ['status' => 500]);
            }
        } finally {
            $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock_name));
        }
    }

    /**
     * Lưu thay đổi giá/phiên bản từ WP Admin Metabox qua cùng Repository/Service (TAC-AUD-005).
     *
     * @param int                  $post_id
     * @param array<int, array>    $variants_list
     * @param string               $actor
     * @param array<string, mixed> $meta_updates
     * @return array<string, mixed>|WP_Error
     */
    public static function apply_admin_update(int $post_id, array $variants_list, string $actor, array $meta_updates = []) {
        global $wpdb;

        if ($post_id <= 0 || !in_array(get_post_type($post_id), ['product', 'car_model'], true)) {
            return new WP_Error('invalid_product', 'Product không hợp lệ.', ['status' => 400]);
        }

        self::ensure_tables();
        $tenant_id = self::get_tenant_id();
        $lock_name = 'vf_cat_sync_' . substr(hash('sha256', $tenant_id), 0, 32);

        $got_lock = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $lock_name, 5));
        if ((int) $got_lock !== 1) {
            return new WP_Error('sync_lock_busy', 'Không thể lấy khóa cập nhật dữ liệu xe.', ['status' => 409]);
        }

        try {
            $old_version = self::get_version($post_id);
            $new_version = $old_version + 1;
            $old_prices  = self::snapshot_price_state($post_id);
            $slug        = (string) get_post_field('post_name', $post_id);

            $wpdb->query('START TRANSACTION');
            $committed = false;

            try {
                if (array_key_exists('status', $meta_updates) && is_string($meta_updates['status'])) {
                    update_post_meta($post_id, '_vf_car_status', $meta_updates['status']);
                }
                if (array_key_exists('deposit_amount', $meta_updates)) {
                    $dep = $meta_updates['deposit_amount'];
                    if ($dep === null || $dep === '') {
                        delete_post_meta($post_id, '_vf_car_deposit_amount');
                    } else {
                        update_post_meta($post_id, '_vf_car_deposit_amount', (int) $dep);
                    }
                }
                if (!empty($variants_list)) {
                    update_post_meta($post_id, '_vf_car_variants', wp_slash(array_values($variants_list)));
                }
                update_post_meta($post_id, '_vf_catalogue_version', $new_version);

                $new_prices = self::snapshot_price_state(
                    $post_id,
                    !empty($variants_list) ? array_values($variants_list) : null,
                    $meta_updates['status'] ?? null,
                    isset($meta_updates['deposit_amount']) && is_numeric($meta_updates['deposit_amount']) ? (int) $meta_updates['deposit_amount'] : null
                );

                $audit_ok = self::insert_audit_entry([
                    'tenant_id'   => $tenant_id,
                    'product_id'  => $post_id,
                    'slug'        => $slug,
                    'actor'       => $actor,
                    'source'      => 'wp_admin',
                    'request_id'  => '',
                    'old_version' => $old_version,
                    'new_version' => $new_version,
                    'old_prices'  => $old_prices,
                    'new_prices'  => $new_prices,
                ]);
                if (!$audit_ok) {
                    throw new RuntimeException('Không thể ghi audit log từ WP Admin.');
                }

                $wpdb->query('COMMIT');
                $committed = true;

                self::invalidate_post_caches([$post_id]);

                return [
                    'post_id'     => $post_id,
                    'slug'        => $slug,
                    'old_version' => $old_version,
                    'new_version' => $new_version,
                    'actor'       => $actor,
                ];
            } catch (Throwable $e) {
                if (!$committed) {
                    $wpdb->query('ROLLBACK');
                    self::invalidate_post_caches([$post_id]);
                }
                return new WP_Error('admin_update_failed', 'Lỗi khi lưu phiên bản giá từ WP Admin.', ['status' => 500]);
            }
        } finally {
            $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock_name));
        }
    }
}
