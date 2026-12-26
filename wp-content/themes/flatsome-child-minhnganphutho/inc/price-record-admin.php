<?php
defined('ABSPATH') || exit;

const VFVP_PRICE_RECORD_PAGE = 'vf-price-records';

add_action('admin_menu', static function () {
    add_submenu_page(
        'edit.php?post_type=product',
        'Hồ sơ giá',
        'Hồ sơ giá',
        VFVP_PRICE_RECORD_CAP,
        VFVP_PRICE_RECORD_PAGE,
        'vfvp_price_records_admin_page'
    );
});

function vfvp_price_record_admin_url(array $args = []) {
    return add_query_arg(
        ['post_type' => 'product', 'page' => VFVP_PRICE_RECORD_PAGE] + $args,
        admin_url('edit.php')
    );
}

function vfvp_price_record_param(array $input, $key) {
    $value = $input[$key] ?? '';
    return is_string($value) ? trim(wp_unslash($value)) : '';
}

function vfvp_price_record_need_permission() {
    if (!current_user_can(VFVP_PRICE_RECORD_CAP)) {
        wp_die('Tài khoản này chưa có quyền quản lý hồ sơ giá.', '', ['response' => 403]);
    }
}

function vfvp_price_record_post_fields($kind, $product_id, $offer_id) {
    ?>
    <input type="hidden" name="kind" value="<?php echo esc_attr($kind); ?>">
    <input type="hidden" name="product_id" value="<?php echo esc_attr($product_id); ?>">
    <?php if ($offer_id !== '') : ?>
        <input type="hidden" name="offer_id" value="<?php echo esc_attr($offer_id); ?>">
    <?php endif; ?>
    <?php
}

function vfvp_price_record_search_fields() {
    ?>
    <input type="hidden" name="post_type" value="product">
    <input type="hidden" name="page" value="<?php echo esc_attr(VFVP_PRICE_RECORD_PAGE); ?>">
    <?php
}

function vfvp_price_record_notice($message, $class = 'notice-error') {
    printf('<div class="notice %s"><p>%s</p></div>', esc_attr($class), esc_html($message));
}

function vfvp_price_records_admin_page() {
    vfvp_price_record_need_permission();
    $create = vfvp_price_record_param($_GET, 'view') === 'new';
    $code = strtoupper(vfvp_price_record_param($_GET, 'record'));
    ?>
    <div class="wrap" id="vf-price-records">
        <h1 class="wp-heading-inline">Hồ sơ giá</h1>
        <a class="page-title-action" href="<?php echo esc_url(vfvp_price_record_admin_url(['view' => 'new'])); ?>">Lập hồ sơ</a>
        <hr class="wp-header-end">
        <?php if ($create) : ?>
            <p><a href="<?php echo esc_url(vfvp_price_record_admin_url()); ?>">Về danh sách hồ sơ</a></p>
            <?php vfvp_price_record_create_form(); ?>
        <?php else : ?>
            <form method="get" action="<?php echo esc_url(admin_url('edit.php')); ?>">
                <?php vfvp_price_record_search_fields(); ?>
                <label for="vf-price-record-code">Mã hồ sơ</label>
                <input type="search" id="vf-price-record-code" name="record" value="<?php echo esc_attr($code); ?>" placeholder="BG-123 hoặc DC-123" required>
                <button type="submit" class="button">Tìm hồ sơ</button>
            </form>
            <?php
            if ($code !== '') {
                $record = vfvp_price_record_find($code);
                if ($record) {
                    vfvp_price_record_show($record);
                } else {
                    vfvp_price_record_notice('Không tìm thấy hồ sơ theo mã đã nhập.');
                }
            } else {
                vfvp_price_record_recent();
            }
            ?>
        <?php endif; ?>
    </div>
    <?php
}

function vfvp_price_record_create_form() {
    $types = vfvp_price_record_types();
    $vehicles = vfvp_price_record_vehicles();
    $kind = vfvp_price_record_param($_GET, 'kind');
    $product_id = (int) vfvp_price_record_param($_GET, 'product_id');
    $offer_id = vfvp_price_record_param($_GET, 'offer_id');
    $car = $vehicles[$product_id] ?? null;
    $pin_labels = vfvp_price_record_pin_labels();
    ?>
    <h2>Chọn loại hồ sơ và xe</h2>
    <?php if (!$vehicles) : ?>
        <p>Danh mục cần có Product xe đã đăng.</p>
        <?php return; ?>
    <?php endif; ?>
    <form method="get" action="<?php echo esc_url(admin_url('edit.php')); ?>">
        <?php vfvp_price_record_search_fields(); ?>
        <input type="hidden" name="view" value="new">
        <p>
            <label for="vf-price-kind">Loại hồ sơ</label>
            <select id="vf-price-kind" name="kind" required>
                <?php foreach ($types as $key => $type) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($kind, $key); ?>><?php echo esc_html($type['label']); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="vf-price-product">Dòng xe</label>
            <select id="vf-price-product" name="product_id" required>
                <option value="">Chọn Product</option>
                <?php foreach ($vehicles as $id => $vehicle) : ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($product_id, $id); ?>><?php echo esc_html(wp_specialchars_decode($vehicle['name'], ENT_QUOTES)); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><button type="submit" class="button">Chọn phiên bản</button></p>
    </form>
    <?php if (!$car || !isset($types[$kind])) { return; } ?>
    <?php $offers = vfvp_price_record_offers($car); ?>
    <?php if (!$offers) : ?>
        <p>Mẫu này chưa có phiên bản và hình thức pin với giá đã duyệt, đang hiển thị công khai.</p>
        <?php return; ?>
    <?php endif; ?>
    <h2>Chọn phiên bản và hình thức pin</h2>
    <form method="get" action="<?php echo esc_url(admin_url('edit.php')); ?>">
        <?php vfvp_price_record_search_fields(); ?>
        <input type="hidden" name="view" value="new">
        <?php vfvp_price_record_post_fields($kind, $product_id, ''); ?>
        <p>
            <label for="vf-price-offer">Phiên bản và pin</label>
            <select id="vf-price-offer" name="offer_id" required>
                <option value="">Chọn phiên bản và hình thức pin</option>
                <?php foreach ($offers as $key => $offer) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($offer_id, $key); ?>><?php echo esc_html($offer['variant_name'] . ' · ' . $pin_labels[$offer['pin']]); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><button type="submit" class="button">Xem trước giá</button></p>
    </form>
    <?php
    if ($offer_id === '') {
        return;
    }
    $preview = vfvp_price_record_snapshot($kind, $product_id, $offer_id);
    if (is_wp_error($preview)) {
        vfvp_price_record_notice($preview->get_error_message());
        return;
    }
    $token = wp_generate_uuid4();
    ?>
    <section id="vf-price-preview" aria-labelledby="vf-price-preview-heading">
        <h2 id="vf-price-preview-heading">Xem trước <?php echo esc_html(mb_strtolower($types[$kind]['label'])); ?></h2>
        <?php vfvp_price_record_table($preview); ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="vf_create_price_record">
            <?php vfvp_price_record_post_fields($kind, $product_id, $offer_id); ?>
            <input type="hidden" name="request_token" value="<?php echo esc_attr($token); ?>">
            <input type="hidden" name="preview_hash" value="<?php echo esc_attr(vfvp_price_record_fingerprint($preview)); ?>">
            <?php wp_nonce_field('vf_create_price_record_' . $token, '_vf_price_nonce', false); ?>
            <p><button type="submit" class="button button-primary">Xác nhận lập hồ sơ</button></p>
        </form>
    </section>
    <?php
}

function vfvp_price_record_recent() {
    $posts = get_posts(['post_type' => VFVP_PRICE_RECORD_TYPE, 'post_status' => 'private',
        'numberposts' => 20, 'orderby' => 'ID', 'order' => 'DESC']);
    ?>
    <h2>Hồ sơ gần đây</h2>
    <?php if (!$posts) : ?>
        <p>Chưa có hồ sơ giá.</p>
        <?php return; ?>
    <?php endif; ?>
    <ul>
        <?php foreach ($posts as $post) : ?>
            <?php $record = vfvp_price_record_read($post->ID); ?>
            <?php if ($record) : ?>
                <li>
                    <a href="<?php echo esc_url(vfvp_price_record_admin_url(['record' => $record['code']])); ?>"><?php echo esc_html($record['code']); ?></a>
                    <?php echo esc_html(' — ' . $record['model_name'] . ' · ' . vfvp_price_record_display_time($record)); ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
    <?php
}

function vfvp_price_record_display_time(array $record) {
    $time = strtotime($record['created_at']);
    return wp_date('d/m/Y H:i:s', $time, new DateTimeZone('Asia/Ho_Chi_Minh')) . ' (giờ Việt Nam)';
}

function vfvp_price_record_values(array $record, $for_csv = false) {
    $amount = static fn($value) => $for_csv ? $value : number_format($value, 0, ',', '.') . ' VNĐ';
    $rows = [
        'Loại hồ sơ' => vfvp_price_record_types()[$record['kind']]['label'],
        'Product ID' => $record['product_id'],
        'Dòng xe' => $record['model_name'],
        'Mã phiên bản' => $record['variant_id'],
        'Phiên bản' => $record['variant_name'],
        'Hình thức pin' => vfvp_price_record_pin_labels()[$record['pin']],
        'Giá xe' => $amount($record['vehicle_price']),
    ];
    if ($record['kind'] === 'deposit') {
        $rows['Tiền cọc'] = $amount($record['deposit_amount']);
    }
    $rows['Tiền tệ'] = $record['currency'];
    if (isset($record['code'])) {
        $rows = ['Mã hồ sơ' => $record['code']] + $rows;
        $rows['Thời điểm lập'] = $for_csv ? $record['created_at'] : vfvp_price_record_display_time($record);
    }
    return $rows;
}

function vfvp_price_record_table(array $record) {
    ?>
    <table class="widefat striped" style="max-width:740px; overflow-wrap:anywhere">
        <tbody>
        <?php foreach (vfvp_price_record_values($record) as $label => $value) : ?>
            <tr>
                <th scope="row"><?php echo esc_html($label); ?></th>
                <td><?php echo esc_html($value); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

function vfvp_price_record_show(array $record) {
    $base = ['action' => 'vf_price_record_output', 'record' => $record['code'],
        '_wpnonce' => wp_create_nonce('vf_price_record_output_' . $record['code'])];
    ?>
    <section id="vf-price-record-detail" aria-labelledby="vf-price-record-heading">
        <h2 id="vf-price-record-heading"><?php echo esc_html($record['code']); ?></h2>
        <?php vfvp_price_record_table($record); ?>
        <p>
            <a class="button" href="<?php echo esc_url(add_query_arg($base + ['format' => 'csv'], admin_url('admin-post.php'))); ?>">Tải CSV</a>
            <a class="button" href="<?php echo esc_url(add_query_arg($base + ['format' => 'print'], admin_url('admin-post.php'))); ?>">Mở bản in PDF</a>
        </p>
    </section>
    <?php
}

add_action('admin_post_vf_create_price_record', static function () {
    vfvp_price_record_need_permission();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_die('Dùng nút xác nhận để lập hồ sơ.', '', ['response' => 405]);
    }
    $token = vfvp_price_record_param($_POST, 'request_token');
    if (!wp_is_uuid($token, 4) || !wp_verify_nonce(vfvp_price_record_param($_POST, '_vf_price_nonce'), 'vf_create_price_record_' . $token)) {
        wp_die('Phiên xác nhận đã hết hạn. Vui lòng mở lại bản xem trước.', '', ['response' => 403, 'back_link' => true]);
    }

    $id = filter_var(vfvp_price_record_param($_POST, 'product_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $record = vfvp_price_record_create(
        vfvp_price_record_param($_POST, 'kind'),
        $id ?: 0,
        vfvp_price_record_param($_POST, 'offer_id'),
        $token,
        vfvp_price_record_param($_POST, 'preview_hash')
    );
    if (is_wp_error($record)) {
        wp_die(esc_html($record->get_error_message()), 'Chưa lập hồ sơ', [
            'response' => $record->get_error_data()['status'] ?? 500, 'back_link' => true,
        ]);
    }
    wp_safe_redirect(vfvp_price_record_admin_url(['record' => $record['code']]), 303);
    exit;
});

add_action('admin_post_vf_price_record_output', static function () {
    vfvp_price_record_need_permission();
    $code = vfvp_price_record_param($_GET, 'record');
    if (!wp_verify_nonce(vfvp_price_record_param($_GET, '_wpnonce'), 'vf_price_record_output_' . $code)) {
        wp_die('Mở lại hồ sơ để tạo bản xuất.', '', ['response' => 403]);
    }
    $record = vfvp_price_record_find($code);
    $format = vfvp_price_record_param($_GET, 'format');
    if (!$record || !in_array($format, ['csv', 'print'], true)) {
        wp_die('Không tìm thấy bản xuất.', '', ['response' => 404]);
    }

    if ($format === 'print') {
        vfvp_price_record_print($record);
        exit;
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $record['code'] . '.csv"');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    foreach (vfvp_price_record_values($record, true) as $label => $value) {
        // CSV cells remain text even when a Product title begins with a spreadsheet operator.
        if (is_string($value) && preg_match('/\A[=+@\-\t\r\n]/', $value)) {
            $value = "'" . $value;
        }
        fputcsv($output, [$label, $value], ',', '"', '');
    }
    fclose($output);
    exit;
});

function vfvp_price_record_print(array $record) {
    header('Content-Type: text/html; charset=UTF-8');
    $dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/dealer-profile.php';
    $title = vfvp_price_record_types()[$record['kind']]['label'] . ' ' . $record['code'];
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo esc_html($title); ?></title>
        <style>
            body { max-width: 740px; margin: 32px auto; padding: 0 16px; font: 16px/1.45 system-ui, sans-serif; color: #172238; }
            h1 { margin-block: 8px 20px; }
            table { width: 100%; border-collapse: collapse; overflow-wrap: anywhere; }
            th, td { text-align: left; padding: 9px; border: 1px solid #cbd5e1; }
            th { width: 38%; background: #f1f5f9; }
            .vf-print-controls { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; margin-top: 20px; }
            @page { margin: 15mm; }
            @media print { .vf-print-controls { display: none; } body { margin: 0; padding: 0; } }
        </style>
    </head>
    <body>
        <header><?php echo esc_html($dealer['name']); ?></header>
        <main>
            <h1><?php echo esc_html($title); ?></h1>
            <?php vfvp_price_record_table($record); ?>
        </main>
        <div class="vf-print-controls">
            <button type="button" onclick="window.print()">In hoặc lưu PDF</button>
            <a href="<?php echo esc_url(vfvp_price_record_admin_url(['record' => $record['code']])); ?>">Về hồ sơ</a>
        </div>
    </body>
    </html>
    <?php
}
