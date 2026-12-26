<?php
/**
 * WordPress Admin Meta Box & Management Interface for VinFast Cars & Pricing
 * Handles safe editing, approval workflow, and price security in WP Admin
 * File: includes/car-admin-metabox.php
 */

defined('ABSPATH') || exit;

/**
 * Đăng ký Meta Box quản trị xe VinFast cho CPT product và car_model
 */
add_action('add_meta_boxes', 'vf_register_car_product_metabox');
function vf_register_car_product_metabox() {
    $screens = ['product', 'car_model'];
    foreach ($screens as $screen) {
        add_meta_box(
            'vf_car_product_details',
            '⚡ THÔNG TIN XE & QUẢN LÝ BIỂU GIÁ CHÍNH HÃNG VINFAST',
            'vf_render_car_product_metabox',
            $screen,
            'normal',
            'high'
        );
    }
}

function vf_can_manage_vf7_details($post) {
    return $post && $post->post_name === 'vinfast-vf-7'
        && in_array($post->post_type, ['product', 'car_model'], true)
        && current_user_can('manage_options');
}

function vf_render_vf7_color_row($index, array $color = []) {
    ?>
    <tr>
        <td><input type="text" data-key="name" name="vf7_colors[<?php echo esc_attr($index); ?>][name]" aria-label="Tên màu" maxlength="100" value="<?php echo esc_attr($color['name'] ?? ''); ?>" required></td>
        <td><input type="text" data-key="hex" name="vf7_colors[<?php echo esc_attr($index); ?>][hex]" aria-label="Mã HEX" pattern="#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})" placeholder="#2563EB" value="<?php echo esc_attr($color['hex'] ?? ''); ?>" required></td>
        <td><input type="url" class="widefat" data-key="image" name="vf7_colors[<?php echo esc_attr($index); ?>][image]" aria-label="URL ảnh" value="<?php echo esc_attr($color['image'] ?? ''); ?>" required></td>
        <td>
            <select data-key="available" name="vf7_colors[<?php echo esc_attr($index); ?>][available]" aria-label="Hiển thị màu">
                <option value="1" <?php selected(!isset($color['available']) || $color['available']); ?>>Hiện</option>
                <option value="0" <?php selected(isset($color['available']) && !$color['available']); ?>>Ẩn</option>
            </select>
            <button type="button" class="button vf7-remove-color">Xóa</button>
        </td>
    </tr>
    <?php
}

function vf_render_car_variant_row($index, $is_admin, array $variant = []) {
    $index = esc_attr($index);
    $id = $variant['variant_id'] ?? '';
    $status = $variant['approval_status'] ?? 'PENDING_APPROVAL';
    $is_public = in_array($variant['public_display_enabled'] ?? false, [true, 1, '1', 'true'], true);
    ?>
    <tr>
        <td>
            <input type="text" name="vf_var_name[<?php echo $index; ?>]" value="<?php echo esc_attr($variant['name'] ?? $id); ?>" aria-label="Tên phiên bản" required>
            <?php if ($id !== '') : ?>
                <input type="hidden" name="vf_var_id[<?php echo $index; ?>]" value="<?php echo esc_attr($id); ?>">
                <small><?php echo esc_html($id); ?><?php if (array_key_exists('is_active', $variant) && !in_array($variant['is_active'], [true, 1, '1', 'true'], true)) : ?> <span style="color:#991b1b;font-weight:600;">(Đã ẩn trên web)</span><?php endif; ?></small>
            <?php else : ?>
                <input type="text" name="vf_var_id[<?php echo $index; ?>]" aria-label="Mã phiên bản" placeholder="Mã, ví dụ tieu-chuan" pattern="[a-z0-9][a-z0-9_\-]*" required>
                <button type="button" class="button-link vf-variant-remove">Bỏ dòng</button>
            <?php endif; ?>
        </td>
        <td>
            <input type="number" min="0" step="1" name="vf_var_msrp[<?php echo $index; ?>]" value="<?php echo esc_attr($variant['msrp'] ?? ''); ?>" aria-label="Giá thuê pin" placeholder="0">
        </td>
        <td>
            <input type="number" min="0" step="1" name="vf_var_battery_price[<?php echo $index; ?>]" value="<?php echo esc_attr($variant['battery_included_price'] ?? ($variant['price_with_battery'] ?? '')); ?>" aria-label="Giá mua đứt pin" placeholder="0">
        </td>
        <?php if ($is_admin) : ?>
            <td class="vf-internal-col">
                <input type="number" min="0" step="1" name="vf_var_npp_regular[<?php echo $index; ?>]" value="<?php echo esc_attr($variant['npp_regular_internal'] ?? ''); ?>" aria-label="NPP thường nội bộ" placeholder="0">
            </td>
            <td class="vf-internal-col">
                <input type="number" min="0" step="1" name="vf_var_npp_caqd[<?php echo $index; ?>]" value="<?php echo esc_attr($variant['npp_caqd_internal'] ?? ''); ?>" aria-label="NPP CAQĐ nội bộ" placeholder="0">
            </td>
        <?php endif; ?>
        <td>
            <select name="vf_var_status[<?php echo $index; ?>]" aria-label="Phê duyệt giá">
                <option value="PENDING_APPROVAL" <?php selected($status, 'PENDING_APPROVAL'); ?>>PENDING — Chờ duyệt</option>
                <option value="APPROVED" <?php selected($status, 'APPROVED'); ?>>APPROVED — Đã duyệt</option>
                <option value="REJECTED" <?php selected($status, 'REJECTED'); ?>>REJECTED — Từ chối</option>
            </select>
        </td>
        <td>
            <label>
                <input type="checkbox" name="vf_var_public[<?php echo $index; ?>]" value="1" <?php checked($is_public); ?>>
                Bật
            </label>
        </td>
    </tr>
    <?php
}

/**
 * Render giao diện Meta Box trong WP Admin
 */
function vf_render_car_product_metabox($post) {
    wp_nonce_field('vf_car_product_save', 'vf_car_product_nonce');

    $is_admin = current_user_can('manage_options');
    $car_data = vf_get_car_data($post->ID);
    $is_vehicle = $car_data !== null;
    $is_product = $post->post_type === 'product';
    $is_seed_product = $is_product && isset(vf_get_all_car_catalogue()[$post->post_name]);

    // Guard null: Nếu post chưa khớp danh mục catalogue hoặc tạo mới, gán fallback an toàn (ADMIN-01)
    if (empty($car_data) || !is_array($car_data)) {
        $car_data = [
            'tagline'      => '',
            'segment'      => '',
            'badge'        => '',
            'status'       => 'ACTIVE',
            'brochure_url' => '',
            'variants'     => [],
            'source_doc'   => 'Chưa liên kết danh mục chuẩn',
        ];
    }

    $tagline    = get_post_meta($post->ID, '_vf_car_tagline', true) ?: ($car_data['tagline'] ?? '');
    $segment    = get_post_meta($post->ID, '_vf_car_segment', true) ?: ($car_data['segment'] ?? '');
    $badge      = get_post_meta($post->ID, '_vf_car_badge', true) ?: ($car_data['badge'] ?? '');
    $status     = get_post_meta($post->ID, '_vf_car_status', true) ?: ($car_data['status'] ?? 'ACTIVE');
    $brochure   = get_post_meta($post->ID, '_vf_car_brochure_url', true) ?: ($car_data['brochure_url'] ?? '');
    $variants   = get_post_meta($post->ID, '_vf_car_variants', true) ?: ($car_data['variants'] ?? []);
    $variants   = array_values(is_array($variants) ? array_filter($variants, 'is_array') : []);
    $source_doc = $car_data['source_doc'] ?? 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)';
    ?>
    <style>
        .vf-admin-box { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; font-size: 13px; line-height: 1.5; color: #1e293b; }
        .vf-admin-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .vf-admin-field label { display: block; font-weight: 600; margin-bottom: 5px; color: #0f172a; }
        .vf-admin-field input[type="text"], .vf-admin-field select { width: 100%; max-width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 7px 10px; }
        .vf-admin-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
        .vf-admin-card h4 { margin: 0 0 12px; font-size: 14px; font-weight: 700; color: #1e3a8a; text-transform: uppercase; letter-spacing: 0.5px; }
        .vf-variant-table { width: 100%; border-collapse: collapse; background: #ffffff; border-radius: 6px; overflow: hidden; border: 1px solid #e2e8f0; margin-top: 10px; }
        .vf-variant-table th { background: #0f172a; color: #ffffff; font-weight: 600; text-align: left; padding: 10px 12px; font-size: 12px; text-transform: uppercase; }
        .vf-variant-table td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .vf-variant-table tr:hover td { background: #f1f5f9; }
        #vf-catalogue-fields { border: 0; padding: 0; margin: 0; min-width: 0; }
        .vf-variant-scroll { overflow-x: auto; }
        .vf-variant-table input[type="text"], .vf-variant-table input[type="number"], .vf-variant-table select { width: 100%; min-width: 84px; }
        .vf-variant-table input[type="text"] { min-width: 144px; }
        .vf-internal-col { background: #fffbeb !important; color: #92400e; border-left: 1px dashed #f59e0b; border-right: 1px dashed #f59e0b; }
        .vf-badge-internal { display: inline-block; background: #f59e0b; color: #ffffff; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700; margin-left: 4px; }
        .vf-notice-security { background: #eff6ff; border-left: 4px solid #2563eb; padding: 12px 16px; border-radius: 4px; margin-bottom: 18px; font-size: 12.5px; color: #1e40af; }
    </style>

    <div class="vf-admin-box">
        <?php if ($is_product) : ?>
            <div class="vf-admin-card">
                <input type="hidden" name="vf_catalogue_marker_present" value="1">
                <?php if ($is_seed_product) : ?>
                    <input type="hidden" name="vf_catalogue_vehicle" value="yes">
                    <p>Sản phẩm này đã được nhận diện là xe theo danh mục hiện có.</p>
                <?php else : ?>
                    <label>
                        <input type="checkbox" id="vf-catalogue-vehicle" name="vf_catalogue_vehicle" value="yes" <?php checked($is_vehicle); ?>>
                        <strong>Đưa vào danh mục xe VinFast</strong>
                    </label>
                    <p class="description">Sau khi đăng, xe có thể xuất hiện ở các trang dùng danh mục theo trạng thái Catalogue.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <fieldset id="vf-catalogue-fields" <?php if (!$is_vehicle) echo 'hidden disabled'; ?>>
        <div class="vf-notice-security">
            <strong>🔒 NGUYÊN TẮC BẢO MẬT DỮ LIỆU GIÁ:</strong>
            Các trường giá NPP thường và NPP CAQĐ mang nhãn <span class="vf-badge-internal">NỘI BỘ</span> là bí mật thương mại đại lý. Hệ thống tự động ngăn chặn xuất các trường này ra frontend HTML, script hay public API. Giá chỉ được hiển thị công khai khi trạng thái là <strong>APPROVED</strong> và đã tích chọn <strong>Hiển thị công khai</strong>.
        </div>

        <!-- THÔNG TIN CHUNG -->
        <div class="vf-admin-card">
            <h4>1. THÔNG TIN ĐỊNH VỊ SHOWROOM</h4>
            <div class="vf-admin-grid">
                <div class="vf-admin-field">
                    <label>Phân khúc xe (Segment):</label>
                    <input type="text" name="_vf_car_segment" value="<?php echo esc_attr($segment); ?>" placeholder="Ví dụ: C-SUV Thể Thao Cao Cấp">
                </div>
                <div class="vf-admin-field">
                    <label>Huy hiệu nổi bật (Badge):</label>
                    <input type="text" name="_vf_car_badge" value="<?php echo esc_attr($badge); ?>" placeholder="Ví dụ: TIÊU ĐIỂM, BÁN CHẠY">
                </div>
            </div>
            <div class="vf-admin-field">
                <label>Slogan / Tagline truyền thông:</label>
                <input type="text" name="_vf_car_tagline" value="<?php echo esc_attr($tagline); ?>" placeholder="Ví dụ: Bứt Phá Giới Hạn — Phong Cách Thời Thượng">
            </div>
            <?php if (vf_is_vf2_product($post)) : ?>
                <div class="vf-admin-field">
                    <label for="_vf_car_seats">Số chỗ ngồi</label>
                    <input type="number" id="_vf_car_seats" name="_vf_car_seats" min="1" max="9" step="1"
                           value="<?php echo esc_attr(vf_catalogue_seat_count(get_post_meta($post->ID, '_vf_car_seats', true)) ?? ''); ?>"
                           aria-describedby="vf-car-seats-help">
                    <p class="description" id="vf-car-seats-help">Để trống để dùng số chỗ tham chiếu trong kho xe.</p>
                </div>
                <div class="vf-admin-field">
                    <label for="_vf_car_range_km">Quãng đường mỗi lần sạc (km)</label>
                    <input type="number" id="_vf_car_range_km" name="_vf_car_range_km" min="0.1" max="2000" step="0.1"
                           value="<?php echo esc_attr(vf_catalogue_range_km(get_post_meta($post->ID, '_vf_car_range_km', true)) ?? ''); ?>"
                           aria-describedby="vf-car-range-help">
                    <p class="description" id="vf-car-range-help">Để trống để dùng quãng đường tham chiếu trong kho xe.</p>
                </div>
            <?php endif; ?>
            <div class="vf-admin-grid" style="margin-top:12px;">
                <div class="vf-admin-field">
                    <label>Trạng thái Catalogue:</label>
                    <select name="_vf_car_status">
                        <option value="ACTIVE" <?php selected($status, 'ACTIVE'); ?>>ACTIVE — Đang hiển thị chính thức</option>
                        <option value="COMING_SOON" <?php selected($status, 'COMING_SOON'); ?>>COMING_SOON — Sắp ra mắt</option>
                        <option value="BLOCKED" <?php selected($status, 'BLOCKED'); ?>>BLOCKED — Tạm khóa / Chờ xác minh giá</option>
                    </select>
                </div>
                <div class="vf-admin-field">
                    <label>Đường dẫn Brochure PDF (nếu có):</label>
                    <input type="text" name="_vf_car_brochure_url" value="<?php echo esc_attr($brochure); ?>" placeholder="https://.../brochure.pdf">
                </div>
            </div>
            <div class="vf-admin-grid" style="margin-top:12px;">
                <?php
                $group_labels = ['collection_group' => 'Nhóm trưng bày', 'fee_group' => 'Nhóm phí Dự toán'];
                $default_groups = ['collection_group' => 'personal', 'fee_group' => 'unassigned'];
                foreach (vf_catalogue_group_choices() as $field => $choices) :
                    $meta_key = '_vf_car_' . $field;
                    $saved_value = get_post_meta($post->ID, $meta_key, true);
                    $effective = $car_data[$field] ?? $default_groups[$field];
                    ?>
                    <div class="vf-admin-field">
                        <label for="<?php echo esc_attr($meta_key); ?>"><?php echo esc_html($group_labels[$field]); ?></label>
                        <select id="<?php echo esc_attr($meta_key); ?>" name="<?php echo esc_attr($meta_key); ?>">
                            <option value="">Theo cấu hình mẫu xe</option>
                            <?php foreach ($choices as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($saved_value, $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">Đang áp dụng <?php echo esc_html($choices[$effective]); ?>.</p>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="description">Dự toán cần nhóm phí phù hợp và giá công khai để tính và xuất file.</p>
            <div class="vf-admin-field">
                <label for="_vf_car_service_booking">Nhận đặt lịch bảo dưỡng</label>
                <?php $service_booking = get_post_meta($post->ID, '_vf_car_service_booking', true); ?>
                <select id="_vf_car_service_booking" name="_vf_car_service_booking">
                    <option value="">Theo trạng thái và lịch sử phục vụ</option>
                    <option value="yes" <?php selected($service_booking, 'yes'); ?>>Có</option>
                    <option value="no" <?php selected($service_booking, 'no'); ?>>Không</option>
                </select>
                <p class="description">Chọn Có nếu xưởng vẫn nhận xe đã ngừng bán. Product phải được đăng để xuất hiện.</p>
            </div>
            <div class="vf-admin-field">
                <label for="_vf_car_deposit_amount">Tiền cọc tham chiếu (VNĐ)</label>
                <input id="_vf_car_deposit_amount" name="_vf_car_deposit_amount" type="number" min="1" step="1"
                       value="<?php echo esc_attr($car_data['deposit_amount'] ?? ''); ?>">
                <p class="description">Nhập mức đã được đại lý xác nhận. Bỏ trống để hiện “Liên hệ xác nhận” ở trang Đặt cọc.</p>
            </div>
            <div style="font-size:11.5px; color:#64748b; margin-top:8px;">
                Nguồn dữ liệu tham chiếu: <strong><?php echo esc_html($source_doc); ?></strong>
            </div>
        </div>

        <div class="vf-admin-card">
            <h4>2. QUẢN LÝ PHIÊN BẢN &amp; BIỂU GIÁ BÁN HÀNG</h4>
            <?php if ($variants || $is_product) : ?>
                <div class="vf-variant-scroll">
                    <table class="vf-variant-table">
                        <thead>
                            <tr>
                                <th scope="col">Phiên bản</th>
                                <th scope="col">MSRP Thuê Pin (VNĐ)</th>
                                <th scope="col">Giá Mua Đứt Pin (VNĐ)</th>
                                <?php if ($is_admin) : ?>
                                    <th scope="col" class="vf-internal-col">NPP Thường · Nội bộ</th>
                                    <th scope="col" class="vf-internal-col">NPP CAQĐ · Nội bộ</th>
                                <?php endif; ?>
                                <th scope="col">Phê duyệt giá</th>
                                <th scope="col">Hiển thị Public</th>
                            </tr>
                        </thead>
                        <tbody id="vf-variant-rows">
                            <?php foreach ($variants as $idx => $variant) :
                                vf_render_car_variant_row($idx, $is_admin, $variant + ['variant_id' => 'default']);
                            endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($is_product) : ?>
                    <template id="vf-variant-template"><?php vf_render_car_variant_row('__INDEX__', $is_admin); ?></template>
                    <p><button type="button" class="button" id="vf-variant-add">Thêm phiên bản</button></p>
                    <p class="description">Nhập mã duy nhất bằng chữ thường, số, dấu gạch ngang hoặc gạch dưới. Sau khi lưu, sửa tên để đổi nhãn hiển thị.</p>
                <?php endif; ?>
                <p class="description">Giá bán công khai cần trạng thái APPROVED và tích cột Hiển thị Public.</p>
            <?php else : ?>
                <p>Chưa có phiên bản giá cho dòng xe này.</p>
            <?php endif; ?>
        </div>
        <?php if (vf_can_manage_vf7_details($post)) : ?>
            <div class="vf-admin-card" id="vf7-color-editor">
                <h4>3. Màu ngoại thất VF 7</h4>
                <p>Tải ảnh lên Thư viện Media, sao chép URL ảnh rồi dán vào bảng. Bấm Cập nhật để lưu.</p>
                <table class="widefat striped">
                    <thead><tr><th>Tên màu</th><th>Mã HEX</th><th>URL ảnh</th><th>Hiển thị</th></tr></thead>
                    <tbody>
                    <?php foreach (array_values($car_data['colors'] ?? []) as $index => $color) : ?>
                        <?php if (is_array($color)) { vf_render_vf7_color_row($index, $color); } ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <template><?php vf_render_vf7_color_row('__INDEX__'); ?></template>
                <p><button type="button" class="button vf7-add-color">Thêm màu</button></p>
            </div>
            <script>
            (() => {
                const editor = document.getElementById('vf7-color-editor');
                const rows = editor.querySelector('tbody');
                const add = editor.querySelector('.vf7-add-color');
                const sync = () => {
                    [...rows.rows].forEach((row, index) => {
                        row.querySelectorAll('[data-key]').forEach(field => {
                            field.name = 'vf7_colors[' + index + '][' + field.dataset.key + ']';
                        });
                        row.querySelector('.vf7-remove-color').disabled = rows.rows.length <= 1;
                    });
                    add.disabled = rows.rows.length >= 24;
                };
                add.addEventListener('click', () => {
                    rows.append(editor.querySelector('template').content.cloneNode(true));
                    sync();
                    rows.lastElementChild.querySelector('input').focus();
                });
                rows.addEventListener('click', event => {
                    if (event.target.matches('.vf7-remove-color') && rows.rows.length > 1) {
                        event.target.closest('tr').remove();
                        sync();
                    }
                });
                sync();
            })();
            </script>
            <?php
            $vf7_specs = $car_data['vf7_shared_specs'] ?? vf_get_vf7_shared_specs($post->ID);
            $vf7_spec_labels = [
                'seats' => 'Số chỗ ngồi',
                'eco_range_km' => 'Quãng đường Eco / Eco HUD (km, NEDC)',
                'plus_range_km' => 'Quãng đường Plus (km, NEDC)',
                'plus_awd_range_km' => 'Quãng đường Plus AWD (km, NEDC)',
                'eco_power_kw' => 'Công suất Eco / Eco HUD (kW)',
                'plus_power_kw' => 'Công suất Plus (kW)',
                'plus_awd_power_kw' => 'Công suất Plus AWD (kW)',
                'eco_usable_battery_kwh' => 'Pin khả dụng Eco / Eco HUD (kWh)',
                'plus_usable_battery_kwh' => 'Pin khả dụng Plus (kWh)',
                'plus_awd_usable_battery_kwh' => 'Pin khả dụng Plus AWD (kWh)',
            ];
            $vf7_charging_labels = [
                'eco_ac_charge_kw' => 'Sạc AC tối đa Eco / Eco HUD (kW)',
                'plus_ac_charge_kw' => 'Sạc AC tối đa Plus (kW)',
                'plus_awd_ac_charge_kw' => 'Sạc AC tối đa Plus AWD (kW)',
                'eco_dc_charge_kw' => 'Sạc DC tối đa Eco / Eco HUD (kW)',
                'plus_dc_charge_kw' => 'Sạc DC tối đa Plus (kW)',
                'plus_awd_dc_charge_kw' => 'Sạc DC tối đa Plus AWD (kW)',
                'eco_fast_charge_minutes' => 'Sạc 10–70% Eco / Eco HUD (phút)',
                'plus_fast_charge_minutes' => 'Sạc 10–70% Plus (phút)',
                'plus_awd_fast_charge_minutes' => 'Sạc 10–70% Plus AWD (phút)',
            ];
            ?>
            <div class="vf-admin-card">
                <h4>4. THÔNG SỐ DÙNG CHUNG VF 7</h4>
                <p id="vf7-shared-specs-help">Nhập số theo đơn vị của từng ô. Các giá trị thập phân nhận dấu phẩy hoặc dấu chấm, ví dụ 59,6 kWh nhập 59,6.</p>
                <?php foreach (['Vận hành' => $vf7_spec_labels, 'Sạc pin' => $vf7_charging_labels] as $heading => $labels) : ?>
                    <h5><?php echo esc_html($heading); ?></h5>
                    <div class="vf-admin-grid">
                        <?php foreach ($labels as $field => $label) : ?>
                            <div class="vf-admin-field">
                                <label for="vf7-spec-<?php echo esc_attr($field); ?>"><?php echo esc_html($label); ?></label>
                                <input type="text" id="vf7-spec-<?php echo esc_attr($field); ?>" name="vf7_specs[<?php echo esc_attr($field); ?>]"
                                    value="<?php echo esc_attr(str_replace('.', ',', (string) $vf7_specs[$field])); ?>"
                                    inputmode="<?php echo $field === 'seats' ? 'numeric' : 'decimal'; ?>"
                                    maxlength="6" aria-describedby="vf7-shared-specs-help" required>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </fieldset>
    </div>
    <script>
        (function () {
            const vehicle = document.getElementById('vf-catalogue-vehicle');
            const fields = document.getElementById('vf-catalogue-fields');
            if (vehicle) {
                vehicle.addEventListener('change', function () {
                    fields.hidden = !vehicle.checked;
                    fields.disabled = !vehicle.checked;
                });
            }

            const add = document.getElementById('vf-variant-add');
            if (!add) return;
            const rows = document.getElementById('vf-variant-rows');
            const template = document.getElementById('vf-variant-template');
            let nextIndex = rows.children.length;

            add.addEventListener('click', function () {
                const row = template.content.cloneNode(true);
                row.querySelectorAll('[name]').forEach(function (control) {
                    control.name = control.name.replace('__INDEX__', String(nextIndex));
                });
                nextIndex++;
                rows.appendChild(row);
                rows.lastElementChild.querySelector('input').focus();
            });
            rows.addEventListener('click', function (event) {
                const remove = event.target.closest('.vf-variant-remove');
                if (remove) {
                    remove.closest('tr').remove();
                    add.focus();
                }
            });
        })();
    </script>
    <?php
}

function vf_save_vf7_colors($post_id, $rows) {
    $colors = [];
    if (is_array($rows) && count($rows) <= 24) {
        ksort($rows, SORT_NUMERIC);
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['name'] ?? null) || !is_string($row['hex'] ?? null)
                || !is_string($row['image'] ?? null) || !in_array($row['available'] ?? null, ['0', '1'], true)) {
                $colors = [];
                break;
            }
            $name = sanitize_text_field(wp_unslash($row['name']));
            $hex = sanitize_hex_color(wp_unslash($row['hex']));
            $image = esc_url_raw(wp_unslash($row['image']), ['http', 'https']);
            $url = wp_parse_url($image);
            if ($name === '' || !$hex || empty($url['host']) || !in_array($url['scheme'] ?? '', ['http', 'https'], true)) {
                $colors = [];
                break;
            }
            $colors[] = ['name' => $name, 'hex' => $hex, 'border' => $hex, 'image' => $image, 'available' => $row['available'] === '1'];
        }
    }
    if ($colors) {
        update_post_meta($post_id, '_vf_car_colors', wp_slash($colors));
    } else {
        add_filter('redirect_post_location', static function ($location) {
            return add_query_arg('vf7_colors_invalid', '1', $location);
        });
    }
}

function vf_save_vf7_shared_specs($post_id, $posted) {
    $specs = vf_get_vf7_shared_specs($post_id);
    $posted = is_array($posted) ? array_intersect_key(wp_unslash($posted), $specs) : [];
    $valid = (bool) $posted;
    foreach ($posted as $field => $raw) {
        $value = vf_parse_vf7_spec($field, $raw);
        if ($value === null) {
            $valid = false;
            break;
        }
        $specs[$field] = $value;
    }
    if ($valid) {
        update_post_meta($post_id, VF_VF7_SHARED_SPECS_META, $specs);
    } else {
        add_filter('redirect_post_location', static function ($location) {
            return add_query_arg('vf7_specs_invalid', '1', $location);
        });
    }
}

add_action('admin_notices', static function () {
    if (isset($_GET['vf_car_deposit_invalid'])) {
        echo '<div class="notice notice-error"><p>Tiền cọc chưa được lưu. Nhập số nguyên dương hoặc để trống.</p></div>';
    }
    if (isset($_GET['vf_car_variants_invalid'])) {
        echo '<div class="notice notice-error"><p>Bảng phiên bản chưa được lưu. Kiểm tra tên, mã duy nhất và các mức giá là số nguyên không âm.</p></div>';
    }
    if (isset($_GET['vf7_colors_invalid'])) {
        echo '<div class="notice notice-error"><p>Bảng màu VF 7 chưa được lưu. Kiểm tra tên màu, mã HEX và URL ảnh HTTP hoặc HTTPS.</p></div>';
    }
    if (isset($_GET['vf7_specs_invalid'])) {
        echo '<div class="notice notice-error"><p>Thông số VF 7 chưa được lưu. Nhập số chỗ từ 1 đến 9. Các thông số còn lại lớn hơn 0, tối đa 2.000 và có tối đa một chữ số thập phân.</p></div>';
    }
    if (isset($_GET['vf_car_seats_invalid'])) {
        echo '<div class="notice notice-error"><p>Số chỗ ngồi chưa được lưu. Nhập số nguyên từ 1 đến 9 hoặc để trống.</p></div>';
    }
    if (isset($_GET['vf_car_range_invalid'])) {
        echo '<div class="notice notice-error"><p>Quãng đường chưa được lưu. Nhập số từ 0,1 đến 2.000 km, tối đa một chữ số thập phân, hoặc để trống.</p></div>';
    }
});

/**
 * Lưu dữ liệu khi Admin bấm Cập nhật bài viết
 */
add_action('save_post', 'vf_save_car_product_metabox');
function vf_save_car_product_metabox($post_id) {
    $nonce = $_POST['vf_car_product_nonce'] ?? null;
    if (!is_string($nonce) || !wp_verify_nonce($nonce, 'vf_car_product_save')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $post = get_post($post_id);
    if (!$post || !in_array($post->post_type, ['product', 'car_model'], true)) {
        return;
    }
    if ($post->post_type === 'product' && isset($_POST['vf_catalogue_marker_present'])) {
        if (($_POST['vf_catalogue_vehicle'] ?? '') === 'yes') {
            update_post_meta($post_id, '_vf_is_vinfast', 'yes');
        } else {
            delete_post_meta($post_id, '_vf_is_vinfast');
        }
    }
    if (!vf_is_catalogue_post($post, vf_get_all_car_catalogue())) {
        return;
    }

    if (vf_is_vf2_product($post) && isset($_POST['_vf_car_seats'])) {
        $raw_seats = $_POST['_vf_car_seats'];
        $seat_count = vf_catalogue_seat_count($raw_seats);
        if ($raw_seats === '') {
            delete_post_meta($post_id, '_vf_car_seats');
        } elseif ($seat_count !== null) {
            update_post_meta($post_id, '_vf_car_seats', $seat_count);
        } else {
            add_filter('redirect_post_location', static fn($location) => add_query_arg('vf_car_seats_invalid', '1', $location));
        }
    }

    if (vf_is_vf2_product($post) && isset($_POST['_vf_car_range_km'])) {
        $raw_range = $_POST['_vf_car_range_km'];
        $range = vf_catalogue_range_km($raw_range);
        if ($raw_range === '') {
            delete_post_meta($post_id, '_vf_car_range_km');
        } elseif ($range !== null) {
            update_post_meta($post_id, '_vf_car_range_km', $range);
        } else {
            add_filter('redirect_post_location', static fn($location) => add_query_arg('vf_car_range_invalid', '1', $location));
        }
    }

    if ((isset($_POST['vf7_colors']) || isset($_POST['vf7_specs'])) && vf_can_manage_vf7_details($post)) {
        if (isset($_POST['vf7_colors'])) {
            vf_save_vf7_colors($post_id, $_POST['vf7_colors']);
        }
        if (isset($_POST['vf7_specs'])) {
            vf_save_vf7_shared_specs($post_id, $_POST['vf7_specs']);
        }
    }

    if (isset($_POST['_vf_car_segment'])) {
        update_post_meta($post_id, '_vf_car_segment', sanitize_text_field($_POST['_vf_car_segment']));
    }
    if (isset($_POST['_vf_car_badge'])) {
        update_post_meta($post_id, '_vf_car_badge', sanitize_text_field($_POST['_vf_car_badge']));
    }
    if (isset($_POST['_vf_car_tagline'])) {
        update_post_meta($post_id, '_vf_car_tagline', sanitize_text_field($_POST['_vf_car_tagline']));
    }
    $admin_meta_updates = [];
    if (isset($_POST['_vf_car_status'])) {
        $admin_status = sanitize_text_field($_POST['_vf_car_status']);
        if (in_array($admin_status, ['ACTIVE', 'BLOCKED'], true)) {
            $admin_meta_updates['status'] = $admin_status;
        } else {
            update_post_meta($post_id, '_vf_car_status', $admin_status);
        }
    }
    if (isset($_POST['_vf_car_brochure_url'])) {
        update_post_meta($post_id, '_vf_car_brochure_url', esc_url_raw($_POST['_vf_car_brochure_url']));
    }

    foreach (vf_catalogue_group_choices() as $field => $choices) {
        $meta_key = '_vf_car_' . $field;
        $value = $_POST[$meta_key] ?? null;
        if ($value === '') {
            delete_post_meta($post_id, $meta_key);
        } elseif (is_string($value) && isset($choices[$value])) {
            update_post_meta($post_id, $meta_key, $value);
        }
    }

    $service_booking = $_POST['_vf_car_service_booking'] ?? null;
    if ($service_booking === '') {
        delete_post_meta($post_id, '_vf_car_service_booking');
    } elseif (in_array($service_booking, ['yes', 'no'], true)) {
        update_post_meta($post_id, '_vf_car_service_booking', $service_booking);
    }

    if (isset($_POST['_vf_car_deposit_amount'])) {
        $posted_amount = $_POST['_vf_car_deposit_amount'];
        $amount = vf_catalogue_deposit_amount($posted_amount);
        if ($posted_amount === '') {
            $admin_meta_updates['deposit_amount'] = null;
        } elseif ($amount !== null) {
            $admin_meta_updates['deposit_amount'] = $amount;
        } else {
            add_filter('redirect_post_location', static fn($location) => add_query_arg('vf_car_deposit_invalid', '1', $location));
        }
    }

    if (isset($_POST['vf_var_id'])) {
        if (!vf_save_car_variant_rows($post_id, $_POST, $admin_meta_updates)) {
            add_filter('redirect_post_location', static function ($location) {
                return add_query_arg('vf_car_variants_invalid', '1', $location);
            });
        }
    } elseif (!empty($admin_meta_updates) && class_exists('VF_Vehicle_Catalogue_Service')) {
        $actor = vf_resolve_admin_actor();
        VF_Vehicle_Catalogue_Service::apply_admin_update((int) $post_id, [], $actor, $admin_meta_updates);
    }
}

function vf_resolve_admin_actor(): string {
    if (function_exists('is_user_logged_in') && is_user_logged_in()) {
        $user = wp_get_current_user();
        return 'wp_user:' . (int) $user->ID . ':' . sanitize_user((string) $user->user_login, true);
    }
    return 'wp_admin:cli';
}

function vf_save_car_variant_rows($post_id, array $posted, array $meta_updates = []) {
    $price_fields = [
        'msrp' => 'vf_var_msrp',
        'battery_included_price' => 'vf_var_battery_price',
    ];
    if (current_user_can('manage_options')) {
        $price_fields['npp_regular_internal'] = 'vf_var_npp_regular';
        $price_fields['npp_caqd_internal'] = 'vf_var_npp_caqd';
    }

    $columns = [];
    foreach (array_merge(['vf_var_id', 'vf_var_name', 'vf_var_status', 'vf_var_public'], array_values($price_fields)) as $field) {
        $values = $posted[$field] ?? [];
        if (!is_array($values)) {
            return false;
        }
        $columns[$field] = wp_unslash($values);
    }

    $car = vf_get_car_data($post_id);
    $variants = [];
    foreach ($car['variants'] ?? [] as $variant) {
        if (is_array($variant)) {
            $variants[$variant['variant_id'] ?? 'default'] = $variant;
        }
    }

    $seen = [];
    $statuses = ['PENDING_APPROVAL', 'APPROVED', 'REJECTED'];
    foreach ($columns['vf_var_id'] as $index => $id) {
        if (!is_string($id) || !preg_match('/\A[a-z0-9][a-z0-9_-]*\z/', $id) || isset($seen[$id])) {
            return false;
        }
        $seen[$id] = true;
        $variant = $variants[$id] ?? [
            'npp_regular_internal' => 0,
            'npp_caqd_internal' => 0,
            'specs' => [],
        ];
        $name = $columns['vf_var_name'][$index] ?? ($variant['name'] ?? $id);
        if (!is_string($name) || ($name = sanitize_text_field($name)) === '') {
            return false;
        }
        foreach ($price_fields as $key => $field) {
            $value = $columns[$field][$index] ?? ($variant[$key] ?? 0);
            if ((!is_string($value) && !is_int($value)) || !ctype_digit((string) ($value === '' ? '0' : $value))) {
                return false;
            }
            $amount = filter_var(ltrim((string) $value, '0') ?: '0', FILTER_VALIDATE_INT);
            if ($amount === false) {
                return false;
            }
            $variant[$key] = $amount;
        }

        $status = $columns['vf_var_status'][$index] ?? '';
        $variant['variant_id'] = $id;
        $variant['name'] = $name;
        $variant['price_with_battery'] = $variant['battery_included_price'];
        $variant['approval_status'] = in_array($status, $statuses, true) ? $status : 'PENDING_APPROVAL';
        $variant['public_display_enabled'] = in_array($columns['vf_var_public'][$index] ?? false, [true, 1, '1', 'true'], true);
        $variants[$id] = $variant;
    }

    if ($seen) {
        if (class_exists('VF_Vehicle_Catalogue_Service')) {
            $res = VF_Vehicle_Catalogue_Service::apply_admin_update(
                (int) $post_id,
                array_values($variants),
                vf_resolve_admin_actor(),
                $meta_updates
            );
            return !is_wp_error($res);
        }
        update_post_meta($post_id, '_vf_car_variants', wp_slash(array_values($variants)));
    } elseif (!empty($meta_updates) && class_exists('VF_Vehicle_Catalogue_Service')) {
        $res = VF_Vehicle_Catalogue_Service::apply_admin_update(
            (int) $post_id,
            [],
            vf_resolve_admin_actor(),
            $meta_updates
        );
        return !is_wp_error($res);
    }
    return true;
}
