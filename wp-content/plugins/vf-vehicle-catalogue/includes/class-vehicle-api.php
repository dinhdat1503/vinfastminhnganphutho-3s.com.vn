<?php
/**
 * VinFast Vehicles REST API Provider
 * Provides standard, secure REST endpoints for vehicle catalogue data & Catchie Multi-Tenant Sync
 * File: includes/class-vehicle-api.php
 */

defined('ABSPATH') || exit;

class VF_Vehicle_REST_Controller {

    const NAMESPACE = 'vinfast/v1';

    const DEALER_SYNC_ALLOWLIST = ['name', 'phone', 'address', 'zalo_url', 'maps_url'];

    const DEALER_SYNC_DENYLIST = [
        'email_1',
        'email_2',
        'contact_email',
        'tenant_id',
        'catchie_api_token',
        'catchie_webhook_secret',
        'catchie_webhook_url',
    ];

    const DEALER_ZALO_ALLOWED_HOSTS = ['zalo.me'];

    const DEALER_MAPS_ALLOWED_HOSTS = [
        'maps.google.com',
        'www.google.com',
        'google.com',
        'maps.app.goo.gl',
        'goo.gl',
    ];

    /**
     * Đăng ký routes cho REST API
     */
    public static function register_routes() {
        // 1. Danh sách xe công khai
        register_rest_route(self::NAMESPACE, '/vehicles', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_vehicles'],
            'permission_callback' => '__return_true',
        ]);

        // 2. Chi tiết 1 xe công khai
        register_rest_route(self::NAMESPACE, '/vehicles/(?P<slug>[a-zA-Z0-9-]+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_vehicle_detail'],
            'permission_callback' => '__return_true',
            'args' => [
                'slug' => [
                    'validate_callback' => function($param, $request, $key) {
                        return is_string($param) && !empty($param);
                    }
                ]
            ]
        ]);

        // 3. Multi-Tenant Catchie Health / Diagnostics
        register_rest_route(self::NAMESPACE, '/tenant/health', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_tenant_health'],
            'permission_callback' => '__return_true',
        ]);

        // 4. Multi-Tenant Catchie Vehicle Sync (Authenticated GET & POST)
        register_rest_route(self::NAMESPACE, '/sync/vehicles', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [__CLASS__, 'get_sync_vehicles'],
                'permission_callback' => [__CLASS__, 'check_catchie_vehicles_auth'],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [__CLASS__, 'sync_vehicles'],
                'permission_callback' => [__CLASS__, 'check_catchie_vehicles_auth'],
            ],
        ]);

        // 5. Multi-Tenant Catchie Dealer Config Sync (Authenticated)
        register_rest_route(self::NAMESPACE, '/sync/dealer', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [__CLASS__, 'sync_dealer'],
            'permission_callback' => [__CLASS__, 'check_catchie_dealer_auth'],
        ]);
    }

    private static function is_remote_dealer_sync_allowed($request, string $actor): bool {
        if (defined('VF_CATCHIE_DEALER_SYNC_DISABLED') && VF_CATCHIE_DEALER_SYNC_DISABLED) {
            return false;
        }
        return (bool) apply_filters('vf_catchie_dealer_sync_allowed', true, $request, $actor);
    }

    private static function resolve_catchie_auth($request, string $scope = 'catchie') {
        $x_token_raw = $request->get_header('x-catchie-token');
        $auth_raw    = $request->get_header('authorization');
        $has_x_token = is_string($x_token_raw) && trim($x_token_raw) !== '';
        $has_auth    = is_string($auth_raw) && trim($auth_raw) !== '';

        $token = '';
        if ($has_x_token) {
            $token = trim($x_token_raw);
        } elseif ($has_auth) {
            if (!preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $auth_raw, $m)) {
                return new WP_Error(
                    'rest_unauthorized',
                    'Header Authorization không hợp lệ.',
                    ['status' => 401]
                );
            }
            $token = trim($m[1]);
        } elseif ($x_token_raw !== null || $auth_raw !== null) {
            return new WP_Error(
                'rest_unauthorized',
                'Thiếu Catchie Token hợp lệ.',
                ['status' => 401]
            );
        }

        if ($token !== '') {
            if (!function_exists('vfvp_verify_catchie_token') || !vfvp_verify_catchie_token($token)) {
                return new WP_Error(
                    'rest_unauthorized',
                    'Xác thực Catchie Token không hợp lệ hoặc server chưa cấu hình token.',
                    ['status' => 401]
                );
            }
            $actor = 'catchie_api_token';
            if ($scope === 'dealer_sync' && !self::is_remote_dealer_sync_allowed($request, $actor)) {
                return new WP_Error(
                    'rest_forbidden',
                    'Quyền đồng bộ cấu hình đại lý từ xa đang bị từ chối hoặc tắt.',
                    ['status' => 403]
                );
            }
            if ($scope === 'vehicle_sync' && !self::is_remote_vehicle_sync_allowed($request, $actor)) {
                return new WP_Error(
                    'rest_forbidden',
                    'Quyền đồng bộ kho xe từ xa đang bị từ chối hoặc tắt.',
                    ['status' => 403]
                );
            }
            return ['actor' => $actor];
        }

        if (is_user_logged_in()) {
            if (!current_user_can('manage_options')) {
                return new WP_Error(
                    'rest_forbidden',
                    'Tài khoản hiện tại không có quyền manage_options.',
                    ['status' => 403]
                );
            }
            $user  = wp_get_current_user();
            $actor = 'wp_user:' . (int) $user->ID . ':' . sanitize_user((string) $user->user_login, true);
            if ($scope === 'dealer_sync' && !self::is_remote_dealer_sync_allowed($request, $actor)) {
                return new WP_Error(
                    'rest_forbidden',
                    'Quyền đồng bộ cấu hình đại lý đang bị từ chối hoặc tắt.',
                    ['status' => 403]
                );
            }
            if ($scope === 'vehicle_sync' && !self::is_remote_vehicle_sync_allowed($request, $actor)) {
                return new WP_Error(
                    'rest_forbidden',
                    'Quyền đồng bộ kho xe đang bị từ chối hoặc tắt.',
                    ['status' => 403]
                );
            }
            return ['actor' => $actor];
        }

        return new WP_Error(
            'rest_unauthorized',
            'Thiếu thông tin xác thực Catchie Token.',
            ['status' => 401]
        );
    }

    public static function check_catchie_auth($request) {
        $auth = self::resolve_catchie_auth($request, 'catchie');
        return is_wp_error($auth) ? $auth : true;
    }

    private static function is_remote_vehicle_sync_allowed($request, string $actor): bool {
        if (defined('VF_CATCHIE_VEHICLE_SYNC_DISABLED') && VF_CATCHIE_VEHICLE_SYNC_DISABLED) {
            return false;
        }
        return (bool) apply_filters('vf_catchie_vehicle_sync_allowed', true, $request, $actor);
    }

    public static function check_catchie_vehicles_auth($request) {
        $auth = self::resolve_catchie_auth($request, 'vehicle_sync');
        return is_wp_error($auth) ? $auth : true;
    }

    public static function check_catchie_dealer_auth($request) {
        $auth = self::resolve_catchie_auth($request, 'dealer_sync');
        return is_wp_error($auth) ? $auth : true;
    }

    private static function validate_dealer_remote_url(string $raw_url, array $allowed_hosts, string $field) {
        $trimmed = trim($raw_url);
        if ($trimmed === '' || strlen($trimmed) > 512 || preg_match('/[\x00-\x1F\x7F\s]/', $trimmed)) {
            return new WP_Error(
                'invalid_' . $field,
                "Trường {$field} chứa URL không hợp lệ.",
                ['status' => 422]
            );
        }

        $parts = wp_parse_url($trimmed);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return new WP_Error(
                'invalid_' . $field,
                "Trường {$field} phải là URL https:// đầy đủ.",
                ['status' => 422]
            );
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return new WP_Error(
                'invalid_' . $field,
                "Trường {$field} không được chứa thông tin đăng nhập hoặc cổng tùy chỉnh.",
                ['status' => 422]
            );
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host   = strtolower(rtrim((string) $parts['host'], '.'));
        if ($scheme !== 'https' || !in_array($host, $allowed_hosts, true)) {
            return new WP_Error(
                'invalid_' . $field,
                "Trường {$field} bắt buộc dùng scheme https:// và host thuộc danh sách cho phép.",
                ['status' => 422]
            );
        }

        $sanitized = esc_url_raw($trimmed, ['https']);
        if ($sanitized === '' || filter_var($sanitized, FILTER_VALIDATE_URL) === false) {
            return new WP_Error(
                'invalid_' . $field,
                "Trường {$field} không vượt qua kiểm tra định dạng URL.",
                ['status' => 422]
            );
        }

        $recheck = wp_parse_url($sanitized);
        if (
            !is_array($recheck)
            || strtolower((string) ($recheck['scheme'] ?? '')) !== 'https'
            || !in_array(strtolower(rtrim((string) ($recheck['host'] ?? ''), '.')), $allowed_hosts, true)
        ) {
            return new WP_Error(
                'invalid_' . $field,
                "Trường {$field} không hợp lệ sau chuẩn hóa URL.",
                ['status' => 422]
            );
        }

        return $sanitized;
    }

    /**
     * Báo cáo trạng thái site cho Catchie (Multi-Tenant Discovery).
     */
    public static function get_tenant_health($request) {
        $all_cars = class_exists('VF_Vehicle_Repository') ? VF_Vehicle_Repository::get_all_cars() : [];
        $active_count = 0;
        $blocked_count = 0;
        foreach ($all_cars as $c) {
            if (($c['status'] ?? '') === 'BLOCKED') {
                $blocked_count++;
            } else {
                $active_count++;
            }
        }
        $dealer = function_exists('vfvp_get_dealer_profile')
            ? vfvp_get_dealer_profile()
            : ['tenant_id' => 'vinfast-minh-ngan', 'name' => get_bloginfo('name')];
        $payload = [
            'success'         => true,
            'api_version'     => '1.1.0',
            'tenant_id'       => $dealer['tenant_id'] ?? 'vinfast-minh-ngan',
            'dealer_name'     => $dealer['name'] ?? '',
            'vehicles_total'  => count($all_cars),
            'vehicles_active' => $active_count,
            'vehicles_blocked'=> $blocked_count,
            'fee_policy_ver'  => defined('VFVP_COST_ESTIMATE_VER') ? VFVP_COST_ESTIMATE_VER : '2026.01',
        ];

        $is_auth = self::check_catchie_auth($request) === true;
        if ($is_auth) {
            $lead_counts = wp_count_posts('vf_lead');
            $rec_counts  = wp_count_posts('vf_price_record');
            $payload['leads_total']         = (int) ($lead_counts->publish ?? 0);
            $payload['price_records_total'] = (int) ($rec_counts->private ?? 0);
        }

        return rest_ensure_response($payload);
    }

    /**
     * Trả bảng xe & _vf_catalogue_version thực tế cho Catchie (Authenticated Read-Only, lọc sạch npp_*).
     */
    public static function get_sync_vehicles($request) {
        if (!class_exists('VF_Vehicle_Repository')) {
            return new WP_Error('no_repository', 'Vehicle Repository unavailable', ['status' => 500]);
        }

        $auth = self::resolve_catchie_auth($request, 'vehicle_sync');
        if (is_wp_error($auth)) {
            return $auth;
        }

        $dealer    = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : [];
        $tenant_id = sanitize_title((string) ($dealer['tenant_id'] ?? 'vinfast-minh-ngan'));
        if ($tenant_id === '') {
            $tenant_id = 'vinfast-minh-ngan';
        }

        $all_cars = VF_Vehicle_Repository::get_all_cars();
        $vehicles = [];
        $sync_locked_count = 0;

        foreach ($all_cars as $slug => $car) {
            $pid = (int) ($car['post_id'] ?? 0);
            $version = ($pid > 0 && class_exists('VF_Vehicle_Catalogue_Service'))
                ? VF_Vehicle_Catalogue_Service::get_version($pid)
                : 0;
            $sync_locked = ($pid > 0 && class_exists('VF_Vehicle_Catalogue_Service'))
                ? VF_Vehicle_Catalogue_Service::is_remote_sync_locked($pid)
                : false;
            if ($sync_locked) {
                $sync_locked_count++;
            }

            $raw_status = $pid > 0 ? (string) get_post_meta($pid, '_vf_car_status', true) : '';
            $status = $raw_status !== '' ? $raw_status : (string) ($car['status'] ?? 'ACTIVE');
            if ($status !== 'BLOCKED') {
                $status = 'ACTIVE';
            }

            $deposit_amount = $pid > 0
                ? (int) get_post_meta($pid, '_vf_car_deposit_amount', true)
                : (int) ($car['deposit_amount'] ?? 0);

            $raw_variants = $pid > 0 ? get_post_meta($pid, '_vf_car_variants', true) : [];
            if (!is_array($raw_variants) || empty($raw_variants)) {
                $raw_variants = is_array($car['variants'] ?? null) ? $car['variants'] : [];
            }

            $clean_variants = [];
            foreach ($raw_variants as $v) {
                if (!is_array($v)) {
                    continue;
                }
                $clean_variants[] = [
                    'variant_id'             => (string) ($v['variant_id'] ?? ''),
                    'name'                   => (string) ($v['name'] ?? ''),
                    'msrp'                   => (int) ($v['msrp'] ?? 0),
                    'battery_included_price' => (int) ($v['battery_included_price'] ?? ($v['price_with_battery'] ?? 0)),
                    'approval_status'        => (string) ($v['approval_status'] ?? 'PENDING_APPROVAL'),
                    'public_display_enabled' => in_array($v['public_display_enabled'] ?? false, [true, 1, '1', 'true'], true),
                    'is_active'              => !array_key_exists('is_active', $v) || in_array($v['is_active'], [true, 1, '1', 'true'], true),
                ];
            }

            $vehicles[] = [
                'slug'           => (string) $slug,
                'name'           => (string) ($car['name'] ?? ''),
                'status'         => $status,
                'version'        => (int) $version,
                'deposit_amount' => $deposit_amount,
                'sync_locked'    => $sync_locked,
                'variants'       => $clean_variants,
            ];
        }

        return rest_ensure_response([
            'success'           => true,
            'tenant_id'         => $tenant_id,
            'sync_locked_count' => $sync_locked_count,
            'vehicles'          => $vehicles,
        ]);
    }

    /**
     * Nhận đồng bộ giá & trạng thái xe hàng loạt từ Catchie qua Repository/Service dùng chung.
     */
    public static function sync_vehicles($request) {
        if (!class_exists('VF_Vehicle_Catalogue_Service') || !class_exists('VF_Vehicle_Repository')) {
            return new WP_Error('catalogue_service_unavailable', 'Catalogue service unavailable', ['status' => 500]);
        }

        $auth = self::resolve_catchie_auth($request, 'vehicle_sync');
        if (is_wp_error($auth)) {
            return $auth;
        }
        $actor = $auth['actor'];

        $raw_body = (string) $request->get_body();
        if (trim($raw_body) !== '') {
            $body = json_decode($raw_body, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($body)) {
                return new WP_Error('invalid_payload', 'Payload JSON không hợp lệ.', ['status' => 400]);
            }
        } else {
            $body = $request->get_json_params();
            if (!is_array($body) || empty($body)) {
                $body = $request->get_body_params();
            }
        }

        if (!is_array($body)) {
            return new WP_Error('invalid_payload', 'Payload JSON không hợp lệ.', ['status' => 422]);
        }

        $result = VF_Vehicle_Catalogue_Service::sync_vehicles_batch($body, $actor);
        if (is_wp_error($result)) {
            return $result;
        }

        return self::respond_with_litespeed_purge(is_array($result) ? $result : ['success' => true]);
    }

    private static function respond_with_litespeed_purge(array $payload) {
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        do_action('litespeed_purge_all');
        $response = rest_ensure_response($payload);
        if ($response instanceof WP_REST_Response) {
            $response->header('X-LiteSpeed-Purge', '*');
        }
        return $response;
    }

    /**
     * Đồng bộ cấu hình đại lý từ Catchie xuống tenant theo strict allowlist.
     */
    public static function sync_dealer($request) {
        if (!function_exists('vfvp_get_dealer_settings') || !defined('VFVP_DEALER_SETTINGS_OPTION')) {
            return new WP_Error('settings_unavailable', 'Dealer settings unavailable', ['status' => 500]);
        }

        $auth = self::resolve_catchie_auth($request, 'dealer_sync');
        if (is_wp_error($auth)) {
            return $auth;
        }
        $actor = $auth['actor'];

        $raw_body = (string) $request->get_body();
        if (trim($raw_body) !== '') {
            $body = json_decode($raw_body, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($body)) {
                return new WP_Error('invalid_payload', 'Payload JSON không hợp lệ.', ['status' => 400]);
            }
        } else {
            $body = $request->get_json_params();
            if (!is_array($body) || empty($body)) {
                $body = $request->get_body_params();
            }
        }

        if (!is_array($body) || empty($body) || array_is_list($body)) {
            return new WP_Error('empty_dealer_payload', 'Payload cập nhật đại lý phải là JSON object không rỗng.', ['status' => 422]);
        }

        $rejected_sensitive = [];
        $rejected_unknown   = [];
        foreach (array_keys($body) as $key) {
            $key_str = (string) $key;
            if (in_array($key_str, self::DEALER_SYNC_DENYLIST, true)) {
                $rejected_sensitive[] = $key_str;
            } elseif (!in_array($key_str, self::DEALER_SYNC_ALLOWLIST, true)) {
                $rejected_unknown[] = $key_str;
            }
        }

        if (!empty($rejected_sensitive)) {
            return new WP_Error(
                'forbidden_dealer_fields',
                'Không được phép cập nhật từ xa các trường nhạy cảm: ' . implode(', ', $rejected_sensitive) . '.',
                [
                    'status'          => 422,
                    'rejected_fields' => $rejected_sensitive,
                ]
            );
        }

        if (!empty($rejected_unknown)) {
            return new WP_Error(
                'unsupported_dealer_fields',
                'Payload chứa trường không nằm trong allowlist: ' . implode(', ', $rejected_unknown) . '.',
                [
                    'status'          => 422,
                    'rejected_fields' => $rejected_unknown,
                ]
            );
        }

        $validated = [];

        if (array_key_exists('name', $body)) {
            if (!is_string($body['name'])) {
                return new WP_Error('invalid_dealer_name', 'Trường name phải là chuỗi hợp lệ.', ['status' => 422]);
            }
            $name = trim(sanitize_text_field($body['name']));
            if ($name === '' || mb_strlen($name, 'UTF-8') > 160) {
                return new WP_Error('invalid_dealer_name', 'Trường name không được rỗng và tối đa 160 ký tự.', ['status' => 422]);
            }
            $validated['name'] = $name;
        }

        if (array_key_exists('phone', $body)) {
            if (!is_string($body['phone'])) {
                return new WP_Error('invalid_dealer_phone', 'Trường phone phải là chuỗi hợp lệ.', ['status' => 422]);
            }
            $phone_raw = trim($body['phone']);
            $phone     = trim(sanitize_text_field($phone_raw));
            if (($phone_raw !== '' && $phone === '') || $phone === '' || mb_strlen($phone, 'UTF-8') > 32) {
                return new WP_Error('invalid_dealer_phone', 'Trường phone không được rỗng và tối đa 32 ký tự.', ['status' => 422]);
            }
            $validated['phone'] = $phone;
        }

        if (array_key_exists('address', $body)) {
            if (!is_string($body['address'])) {
                return new WP_Error('invalid_dealer_address', 'Trường address phải là chuỗi hợp lệ.', ['status' => 422]);
            }
            $addr_raw = trim($body['address']);
            $address  = trim(sanitize_text_field($addr_raw));
            if (($addr_raw !== '' && $address === '') || mb_strlen($address, 'UTF-8') > 255) {
                return new WP_Error('invalid_dealer_address', 'Trường address không hợp lệ hoặc vượt quá 255 ký tự.', ['status' => 422]);
            }
            $validated['address'] = $address;
        }

        if (array_key_exists('zalo_url', $body)) {
            if (!is_string($body['zalo_url'])) {
                return new WP_Error('invalid_zalo_url', 'Trường zalo_url phải là chuỗi URL hợp lệ.', ['status' => 422]);
            }
            $zalo_url = self::validate_dealer_remote_url($body['zalo_url'], self::DEALER_ZALO_ALLOWED_HOSTS, 'zalo_url');
            if (is_wp_error($zalo_url)) {
                return $zalo_url;
            }
            $validated['zalo_url'] = $zalo_url;
        }

        if (array_key_exists('maps_url', $body)) {
            if (!is_string($body['maps_url'])) {
                return new WP_Error('invalid_maps_url', 'Trường maps_url phải là chuỗi URL hợp lệ.', ['status' => 422]);
            }
            $maps_url = self::validate_dealer_remote_url($body['maps_url'], self::DEALER_MAPS_ALLOWED_HOSTS, 'maps_url');
            if (is_wp_error($maps_url)) {
                return $maps_url;
            }
            $validated['maps_url'] = $maps_url;
        }

        if (empty($validated)) {
            return new WP_Error('empty_dealer_payload', 'Không có trường hợp lệ nào để cập nhật.', ['status' => 422]);
        }

        $raw_current = get_option(VFVP_DEALER_SETTINGS_OPTION, []);
        $next = is_array($raw_current) ? $raw_current : [];
        foreach ($validated as $k => $v) {
            $next[$k] = $v;
        }

        update_option(VFVP_DEALER_SETTINGS_OPTION, $next, true);
        if (function_exists('vfvp_clear_dealer_settings_cache')) {
            vfvp_clear_dealer_settings_cache();
        }

        $audit_log = get_option('vfvp_dealer_sync_audit', []);
        $audit_log = is_array($audit_log) ? $audit_log : [];
        $audit_log[] = [
            'at'     => gmdate('c'),
            'actor'  => $actor,
            'fields' => array_keys($validated),
        ];
        if (count($audit_log) > 20) {
            $audit_log = array_slice($audit_log, -20);
        }
        update_option('vfvp_dealer_sync_audit', $audit_log, false);

        return self::respond_with_litespeed_purge([
            'success'        => true,
            'actor'          => $actor,
            'updated_fields' => array_keys($validated),
            'dealer'         => vfvp_get_dealer_profile(true),
        ]);
    }

    /**
     * Xử lý lấy danh sách toàn bộ xe
     */
    public static function get_vehicles($request) {
        if (!class_exists('VF_Vehicle_Repository')) {
            return new WP_Error('no_repository', 'Vehicle Repository unavailable', ['status' => 500]);
        }

        $all_cars = VF_Vehicle_Repository::get_all_cars();
        $response_data = [];

        foreach ($all_cars as $slug => $car) {
            if (($car['status'] ?? '') === 'BLOCKED') {
                continue;
            }

            // Lọc dữ liệu công khai, loại bỏ thông tin nội bộ
            $public_car = self::sanitize_public_car($slug, $car);
            $response_data[] = $public_car;
        }

        return rest_ensure_response([
            'success' => true,
            'total'   => count($response_data),
            'data'    => $response_data,
        ]);
    }

    /**
     * Xử lý lấy chi tiết 1 xe
     */
    public static function get_vehicle_detail($request) {
        $raw_slug = sanitize_title($request->get_param('slug'));
        if (!class_exists('VF_Vehicle_Repository')) {
            return new WP_Error('no_repository', 'Vehicle Repository unavailable', ['status' => 500]);
        }

        $slug = VF_Vehicle_Repository::normalize_slug($raw_slug);
        $car  = VF_Vehicle_Repository::get_car_by_slug($slug);
        if (!$car || ($car['status'] ?? '') === 'BLOCKED') {
            return new WP_Error('not_found', 'Vehicle not found or unavailable', ['status' => 404]);
        }

        $public_car = self::sanitize_public_car($slug, $car);
        return rest_ensure_response([
            'success' => true,
            'data'    => $public_car,
        ]);
    }

    /**
     * Lọc bỏ hoàn toàn các trường bí mật kinh doanh / giá nội bộ (Task S1-04, I1-04)
     */
    private static function sanitize_public_car($slug, array $car): array {
        $clean_variants = [];
        $vf7_specs = $car['vf7_shared_specs'] ?? null;
        $vf7_groups = [
            'eco' => 'eco',
            'eco_hud' => 'eco',
            'plus_1cau' => 'plus',
            'plus_2cau' => 'plus_awd',
            'plus_2cau_awd' => 'plus_awd',
            'plus' => 'plus_awd',
        ];
        if (!empty($car['variants'])) {
            foreach ($car['variants'] as $v) {
                if (!is_array($v) || !VF_Vehicle_Repository::is_variant_active($v)) {
                    continue;
                }
                // Tuân thủ nghiêm ngặt chính sách hiển thị công khai (API-02)
                $is_approved = VF_Vehicle_Repository::can_publish_price($v);
                $is_public   = $is_approved;

                $msrp = ($is_approved && $is_public) ? intval($v['msrp'] ?? 0) : 0;
                $price_formatted = ($is_approved && $is_public)
                    ? VF_Vehicle_Repository::format_price($msrp)
                    : 'Liên hệ nhận báo giá';

                $specs = $v['specs'] ?? [];
                if ($vf7_specs !== null) {
                    $specs = is_array($specs) ? $specs : [];
                    $specs['seats'] = $car['specs_summary']['seats'];
                    $variant_id = $v['variant_id'] ?? '';
                    $group = is_string($variant_id) ? ($vf7_groups[$variant_id] ?? null) : null;
                    if ($group !== null) {
                        $power_kw = $vf7_specs[$group . '_power_kw'];
                        $specs['nedc_range_km'] = $vf7_specs[$group . '_range_km'];
                        $specs['power_kw'] = $power_kw;
                        $specs['power'] = vf_vf7_power_hp($power_kw) . ' hp / ' . vf_format_vf7_number($power_kw) . ' kW';
                        $specs['usable_battery_kwh'] = $vf7_specs[$group . '_usable_battery_kwh'];
                        $specs['ac_charge_kw'] = $vf7_specs[$group . '_ac_charge_kw'];
                        $specs['dc_charge_kw'] = $vf7_specs[$group . '_dc_charge_kw'];
                        $specs['fast_charge_minutes_10_70'] = $vf7_specs[$group . '_fast_charge_minutes'];
                        $specs['charging'] = vf_format_vf7_number($specs['fast_charge_minutes_10_70']) . ' phút (10–70% DC)';
                    }
                } elseif ($slug === 'vinfast-vf-2') {
                    $specs = array_replace(
                        is_array($specs) ? $specs : [],
                        array_intersect_key($car['specs_summary'] ?? [], ['seats' => true, 'range' => true])
                    );
                }

                $clean_variants[] = [
                    'variant_id'      => $v['variant_id'] ?? '',
                    'name'            => $v['name'] ?? '',
                    'msrp'            => $msrp,
                    'price_formatted' => $price_formatted,
                    'is_price_public' => ($is_approved && $is_public),
                    'specs'           => $specs,
                ];
            }
        }

        return [
            'id'            => $slug,
            'slug'          => $slug,
            'name'          => $car['name'] ?? '',
            'headline'      => $car['headline'] ?? '',
            'tagline'       => $car['tagline'] ?? '',
            'segment'       => $car['segment'] ?? '',
            'badge'         => $car['badge'] ?? '',
            'image'         => $car['image'] ?? '',
            'specs_summary' => $car['specs_summary'] ?? [],
            'colors'        => $car['colors'] ?? [],
            'variants'      => $clean_variants,
        ];
    }

    /**
     * Đăng ký WordPress Post Meta Schemas (API-01)
     */
    public static function register_meta_fields() {
        $post_types = ['product', 'car_model', 'page'];
        foreach ($post_types as $pt) {
            register_post_meta($pt, '_vf_car_segment', [
                'show_in_rest' => true,
                'single'       => true,
                'type'         => 'string',
                'auth_callback'=> function() { return current_user_can('edit_posts'); }
            ]);
            register_post_meta($pt, '_vf_car_badge', [
                'show_in_rest' => true,
                'single'       => true,
                'type'         => 'string',
                'auth_callback'=> function() { return current_user_can('edit_posts'); }
            ]);
            register_post_meta($pt, '_vf_car_tagline', [
                'show_in_rest' => true,
                'single'       => true,
                'type'         => 'string',
                'auth_callback'=> function() { return current_user_can('edit_posts'); }
            ]);
            register_post_meta($pt, '_vf_car_status', [
                'show_in_rest' => true,
                'single'       => true,
                'type'         => 'string',
                'auth_callback'=> function() { return current_user_can('edit_posts'); }
            ]);
            register_post_meta($pt, '_vf_car_brochure_url', [
                'show_in_rest' => true,
                'single'       => true,
                'type'         => 'string',
                'auth_callback'=> function() { return current_user_can('edit_posts'); }
            ]);
            register_post_meta($pt, '_vf_car_variants', [
                'show_in_rest' => [
                    'schema' => [
                        'type'  => 'array',
                        'items' => ['type' => 'object']
                    ]
                ],
                'single'       => true,
                'type'         => 'array',
                'auth_callback'=> function() { return current_user_can('manage_options'); }
            ]);
            register_post_meta($pt, '_vf_car_colors', [
                'show_in_rest' => [
                    'schema' => [
                        'type'  => 'array',
                        'items' => ['type' => 'object']
                    ]
                ],
                'single'       => true,
                'type'         => 'array',
                'auth_callback'=> function() { return current_user_can('manage_options'); }
            ]);
        }
    }
}

add_action('rest_api_init', ['VF_Vehicle_REST_Controller', 'register_routes']);
add_action('init', ['VF_Vehicle_REST_Controller', 'register_meta_fields']);
