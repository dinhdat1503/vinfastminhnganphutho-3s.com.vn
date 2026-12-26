<?php
/**
 * Helper cung cấp ma trận giá công khai cho các template trang chi tiết xe.
 *
 * Nguồn duy nhất: VF_Vehicle_Repository (Products).
 */
defined('ABSPATH') || exit;

/**
 * Ánh xạ dữ liệu giá công khai từ kho xe sang cấu trúc JS của từng template chi tiết xe.
 *
 * @param int $post_id ID Product hoặc car_model đang xem.
 * @param array<string, array<int, string>> $key_aliases Map JS key => danh sách variant_id ưu tiên.
 * @param string $default_key JS key mặc định khi khởi tạo trang.
 * @return array{prices: array<string, array{thue: string, mua: string}>, initial_price: string}
 */
function vfvp_template_pricing_context($post_id, array $key_aliases, $default_key = 'eco') {
    $quote   = 'Liên hệ nhận báo giá';
    $empty   = ['thue' => $quote, 'mua' => $quote];
    $post_id = (int) $post_id;
    $pricing = ($post_id > 0 && class_exists('VF_Vehicle_Repository'))
        ? VF_Vehicle_Repository::get_public_variants_pricing($post_id)
        : [];

    $prices = [];
    foreach ($key_aliases as $js_key => $candidates) {
        $resolved = null;
        foreach ((array) $candidates as $candidate) {
            if (isset($pricing[$candidate]) && is_array($pricing[$candidate])) {
                $resolved = $pricing[$candidate];
                break;
            }
        }
        $prices[$js_key] = $resolved ?: $empty;
    }

    $initial = $prices[$default_key]['thue'] ?? $quote;
    if ($initial === $quote) {
        foreach ($prices as $row) {
            if (!empty($row['thue']) && $row['thue'] !== $quote) {
                $initial = $row['thue'];
                break;
            }
        }
    }

    return [
        'prices'        => $prices,
        'initial_price' => $initial,
    ];
}

/**
 * Lấy giá khởi điểm công khai (1 mức giá) cho mẫu xe một phiên bản.
 *
 * @param int $post_id ID Product hoặc car_model đang xem.
 * @return string
 */
function vfvp_template_starting_price($post_id) {
    $quote   = 'Liên hệ nhận báo giá';
    $post_id = (int) $post_id;
    if ($post_id <= 0 || !class_exists('VF_Vehicle_Repository')) {
        return $quote;
    }
    $offers = VF_Vehicle_Repository::get_public_price_options($post_id);
    if (!$offers) {
        return $quote;
    }
    $prices = array_map('intval', array_column($offers, 'price'));
    return VF_Vehicle_Repository::format_price(min($prices));
}

/**
 * Xây dựng cấu hình phiên bản & hình thức pin động từ kho xe cho template chi tiết xe (Slice A).
 *
 * Tuân thủ nghiêm ngặt Public Price Policy: không xuất giá chưa duyệt/ẩn hoặc trường nội bộ npp_*.
 *
 * @param int $post_id ID Product hoặc car_model đang xem.
 * @param array<string, mixed> $options Tùy chọn UI (main_price_id, subnav_price_id, battery_thue_label, model_param...).
 * @return array<string, mixed>
 */
function vfvp_build_dynamic_product_config($post_id, array $options = []): array {
    $quote   = 'Liên hệ nhận báo giá';
    $post_id = (int) $post_id;
    $car     = ($post_id > 0 && class_exists('VF_Vehicle_Repository'))
        ? VF_Vehicle_Repository::get_car($post_id)
        : null;

    $is_car_blocked       = !$car || (($car['status'] ?? 'ACTIVE') === 'BLOCKED');
    $variants_out         = [];
    $has_battery_purchase = false;
    $default_variant_id   = '';
    $first_variant_id     = '';

    if ($car && is_array($car['variants'] ?? null)) {
        foreach ($car['variants'] as $raw_v) {
            if (!is_array($raw_v) || !VF_Vehicle_Repository::is_variant_active($raw_v)) {
                continue;
            }
            $vid = trim((string) ($raw_v['variant_id'] ?? ''));
            if ($vid === '') {
                continue;
            }
            $vname = wp_specialchars_decode(trim((string) ($raw_v['name'] ?? $vid)), ENT_QUOTES);
            if ($vname === '') {
                $vname = $vid;
            }

            $is_public = !$is_car_blocked && VF_Vehicle_Repository::can_publish_price($raw_v);
            $msrp      = $is_public ? max(0, (int) ($raw_v['msrp'] ?? 0)) : 0;
            $batt      = $is_public
                ? max(0, (int) ($raw_v['battery_included_price'] ?? ($raw_v['price_with_battery'] ?? 0)))
                : 0;

            if ($batt > 0) {
                $has_battery_purchase = true;
            }

            $thue_text = $msrp > 0 ? VF_Vehicle_Repository::format_price($msrp) : $quote;
            $mua_text  = $batt > 0 ? VF_Vehicle_Repository::format_price($batt) : $quote;

            if ($first_variant_id === '') {
                $first_variant_id = $vid;
            }
            if ($default_variant_id === '' && ($msrp > 0 || $batt > 0)) {
                $default_variant_id = $vid;
            }

            $variants_out[] = [
                'id'                     => $vid,
                'name'                   => $vname,
                'msrp'                   => $msrp,
                'battery_included_price' => $batt,
                'thue'                   => $thue_text,
                'mua'                    => $mua_text,
                'is_public'              => $is_public,
            ];
        }
    }

    if ($default_variant_id === '') {
        $default_variant_id = $first_variant_id;
    }

    $initial_price = $quote;
    $default_bat   = 'thue';
    foreach ($variants_out as $v_row) {
        if ($v_row['id'] === $default_variant_id) {
            if ($v_row['thue'] !== $quote) {
                $initial_price = $v_row['thue'];
                $default_bat   = 'thue';
            } elseif ($v_row['mua'] !== $quote) {
                $initial_price = $v_row['mua'];
                $default_bat   = 'mua';
            }
            break;
        }
    }

    $legacy_model = $car ? (string) ($car['legacy_key'] ?? ($car['slug'] ?? ($car['id'] ?? ''))) : '';
    $model_param  = trim((string) ($options['model_param'] ?? $legacy_model));

    return [
        'post_id'              => $post_id,
        'slug'                 => $car ? (string) ($car['slug'] ?? ($car['id'] ?? '')) : '',
        'model_param'          => $model_param,
        'variants'             => $variants_out,
        'has_battery_purchase' => $has_battery_purchase,
        'default_variant_id'   => $default_variant_id,
        'default_battery'      => $default_bat,
        'initial_price'        => $initial_price,
        'quote_label'          => $quote,
        'main_price_id'        => (string) ($options['main_price_id'] ?? 'vfDynamicPrice'),
        'subnav_price_id'      => (string) ($options['subnav_price_id'] ?? 'subnav-price-display'),
        'variant_heading'      => (string) ($options['variant_heading'] ?? 'Chọn phiên bản trang bị:'),
        'battery_heading'      => (string) ($options['battery_heading'] ?? 'Hình thức sở hữu Pin:'),
        'battery_thue_label'   => (string) ($options['battery_thue_label'] ?? 'Thuê Pin Hàng Tháng'),
        'battery_mua_label'    => (string) ($options['battery_mua_label'] ?? 'Mua Đứt Pin'),
        'heading_class'        => (string) ($options['heading_class'] ?? 'vf9-option-group-title'),
    ];
}

/**
 * Render cụm nút chọn phiên bản & hình thức sở hữu pin động + JS cập nhật giá dùng chung.
 *
 * @param array<string, mixed> $config Kết quả từ vfvp_build_dynamic_product_config().
 */
function vfvp_render_dynamic_variant_controls(array $config): void {
    static $assets_rendered = false;

    $variants        = is_array($config['variants'] ?? null) ? $config['variants'] : [];
    $default_vid     = (string) ($config['default_variant_id'] ?? '');
    $default_bat     = (string) ($config['default_battery'] ?? 'thue');
    $has_bat         = !empty($config['has_battery_purchase']);
    $heading_class   = (string) ($config['heading_class'] ?? 'vf9-option-group-title');
    $variant_heading = (string) ($config['variant_heading'] ?? 'Chọn phiên bản trang bị:');
    $battery_heading = (string) ($config['battery_heading'] ?? 'Hình thức sở hữu Pin:');

    $client_prices = [];
    foreach ($variants as $v) {
        $client_prices[$v['id']] = [
            'thue' => $v['thue'],
            'mua'  => $v['mua'],
        ];
    }

    $client_payload = [
        'prices'            => (object) $client_prices,
        'defaultVariantId'  => $default_vid,
        'defaultBattery'    => $default_bat,
        'hasBatteryGroup'   => $has_bat,
        'quoteLabel'        => (string) ($config['quote_label'] ?? 'Liên hệ nhận báo giá'),
        'mainPriceId'       => (string) ($config['main_price_id'] ?? ''),
        'subnavPriceId'     => (string) ($config['subnav_price_id'] ?? ''),
        'modelParam'        => (string) ($config['model_param'] ?? ''),
    ];
    ?>
    <div class="vf-dynamic-configurator" data-vf-config="<?php echo esc_attr(wp_json_encode($client_payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)); ?>">
      <div class="<?php echo esc_attr($heading_class); ?>"><?php echo esc_html($variant_heading); ?></div>
      <div class="vf9-toggle-group" style="margin-bottom: <?php echo $has_bat ? '16px' : '0'; ?>;">
        <?php if (!empty($variants)) : ?>
          <?php foreach ($variants as $v) : ?>
            <?php $is_active = ($v['id'] === $default_vid); ?>
            <button
              type="button"
              class="vf9-toggle-btn<?php echo $is_active ? ' active' : ''; ?>"
              data-vf-variant-btn
              data-variant-id="<?php echo esc_attr($v['id']); ?>"
            ><?php echo esc_html($v['name']); ?></button>
          <?php endforeach; ?>
        <?php else : ?>
          <button type="button" class="vf9-toggle-btn active" data-vf-variant-btn data-variant-id="">Phiên bản tiêu chuẩn</button>
        <?php endif; ?>
      </div>

      <?php if ($has_bat) : ?>
        <div class="<?php echo esc_attr($heading_class); ?>"><?php echo esc_html($battery_heading); ?></div>
        <div class="vf9-toggle-group">
          <button
            type="button"
            class="vf9-toggle-btn<?php echo $default_bat === 'thue' ? ' active' : ''; ?>"
            data-vf-battery-btn
            data-battery="thue"
          ><?php echo esc_html((string) ($config['battery_thue_label'] ?? 'Thuê Pin Hàng Tháng')); ?></button>
          <button
            type="button"
            class="vf9-toggle-btn<?php echo $default_bat === 'mua' ? ' active' : ''; ?>"
            data-vf-battery-btn
            data-battery="mua"
          ><?php echo esc_html((string) ($config['battery_mua_label'] ?? 'Mua Đứt Pin')); ?></button>
        </div>
      <?php endif; ?>
    </div>
    <?php
    if ($assets_rendered) {
        return;
    }
    $assets_rendered = true;
    ?>
    <style>
      body .vf-dynamic-configurator .vf9-toggle-group {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: stretch !important;
        width: 100% !important;
        background: #F1F5F9 !important;
        padding: 4px !important;
        border-radius: 10px !important;
        border: 1px solid #E2E8F0 !important;
        gap: 6px !important;
        box-sizing: border-box !important;
      }
      body .vf-dynamic-configurator .vf9-toggle-btn {
        flex: 1 1 160px !important;
        width: auto !important;
        min-width: 140px !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 44px !important;
        margin: 0 !important;
        padding: 9px 14px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        letter-spacing: 0.2px !important;
        text-transform: uppercase !important;
        white-space: normal !important;
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        border: none !important;
        background: transparent !important;
        color: #475569 !important;
        border-radius: 7px !important;
        cursor: pointer !important;
        transition: box-shadow 0.15s ease !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        box-sizing: border-box !important;
      }
      body .vf-dynamic-configurator .vf9-toggle-btn:hover {
        color: #1E293B !important;
      }
      body .vf-dynamic-configurator .vf9-toggle-btn.active {
        background: #ffffff !important;
        color: #2563EB !important;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
      }
      @media (max-width: 600px) {
        body .vf-dynamic-configurator .vf9-toggle-btn {
          flex: 1 1 125px !important;
          min-width: 120px !important;
          font-size: 12px !important;
          padding: 8px 10px !important;
        }
      }
    </style>
    <script>
      (function () {
        if (window.__vfDynamicVariantInit) return;
        window.__vfDynamicVariantInit = true;

        function initBox(box) {
          if (!box || box.__vfReady) return;
          box.__vfReady = true;
          var cfg = {};
          try {
            cfg = JSON.parse(box.getAttribute('data-vf-config') || '{}');
          } catch (e) {
            cfg = {};
          }
          var state = {
            variantId: cfg.defaultVariantId || '',
            battery: cfg.defaultBattery || 'thue'
          };

          function syncCtas() {
            var scope = box.closest('.vf9-controls-panel, .vfwild-controls-panel, section') || document;
            var links = scope.querySelectorAll('a[href*="/du-toan-chi-phi"], a[href*="/dat-coc"]');
            links.forEach(function (a) {
              var rawHref = a.getAttribute('href') || '';
              if (!rawHref || rawHref.charAt(0) === '#') return;
              try {
                var u = new URL(rawHref, window.location.origin);
                if (cfg.modelParam) {
                  u.searchParams.set('model', cfg.modelParam);
                }
                if (state.variantId) {
                  u.searchParams.set('variant', state.variantId);
                }
                a.setAttribute('href', u.pathname + u.search + u.hash);
              } catch (err) {}
            });
          }

          function renderPrice() {
            var row = (cfg.prices && state.variantId && cfg.prices[state.variantId]) ? cfg.prices[state.variantId] : null;
            var quote = cfg.quoteLabel || 'Liên hệ nhận báo giá';
            var priceText = quote;
            if (row) {
              priceText = row[state.battery] || quote;
            }
            if (cfg.mainPriceId) {
              var mainEl = document.getElementById(cfg.mainPriceId);
              if (mainEl) mainEl.textContent = priceText;
            }
            if (cfg.subnavPriceId) {
              var subEl = document.getElementById(cfg.subnavPriceId);
              if (subEl) subEl.textContent = priceText;
            }
            syncCtas();
          }

          box.addEventListener('click', function (e) {
            var vBtn = e.target.closest('[data-vf-variant-btn]');
            if (vBtn && box.contains(vBtn)) {
              state.variantId = vBtn.getAttribute('data-variant-id') || '';
              box.querySelectorAll('[data-vf-variant-btn]').forEach(function (b) {
                b.classList.toggle('active', b === vBtn);
              });
              renderPrice();
              return;
            }
            var bBtn = e.target.closest('[data-vf-battery-btn]');
            if (bBtn && box.contains(bBtn)) {
              state.battery = bBtn.getAttribute('data-battery') || 'thue';
              box.querySelectorAll('[data-vf-battery-btn]').forEach(function (b) {
                b.classList.toggle('active', b === bBtn);
              });
              renderPrice();
            }
          });

          syncCtas();
        }

        function bootAll() {
          document.querySelectorAll('.vf-dynamic-configurator').forEach(initBox);
        }

        if (document.readyState === 'loading') {
          document.addEventListener('DOMContentLoaded', bootAll);
        } else {
          bootAll();
        }
      })();
    </script>
    <?php
}
