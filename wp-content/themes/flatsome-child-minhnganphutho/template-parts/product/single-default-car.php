<?php
/**
 * Trình bày xe chưa có template chuyên biệt từ Product Context của router.
 */

defined('ABSPATH') || exit;

if (empty($vf_product_context['post_id'])) {
    return;
}

$post_id = $vf_product_context['post_id'];
$name = $vf_product_context['name'];
$can_trade = $vf_product_context['can_trade'];
$read_text = static fn($value): string => is_string($value) ? trim($value) : '';
$media_url = static function ($value): string {
    if (is_int($value) || (is_string($value) && ctype_digit($value))) {
        $value = wp_get_attachment_image_url((int) $value, 'full');
    }

    return is_string($value) ? esc_url_raw($value, ['http', 'https']) : '';
};

$image = $media_url($vehicle['image'] ?? '');
$hero = $media_url(get_post_meta($post_id, 'car_hero_image', true)) ?: $image;
$tagline = $read_text($vehicle['tagline'] ?? '');
$badge = $read_text($vehicle['badge'] ?? '');
$colors = [];
foreach ($vehicle['colors'] ?? [] as $color) {
    if (!is_array($color) || !in_array($color['available'] ?? true, [true, 1, '1', 'true'], true)) {
        continue;
    }
    $color_name = $read_text($color['name'] ?? '');
    $hex = sanitize_hex_color($read_text($color['hex'] ?? ''));
    $color_image = $media_url($color['image'] ?? '');
    if ($color_name && $hex && $color_image) {
        $colors[] = ['name' => $color_name, 'hex' => $hex, 'image' => $color_image];
    }
}
$stage = $colors[0]['image'] ?? $image;

$sections = [];
foreach ([
    'ngoai-that' => ['Ngoại thất', 'car_design', 'car_gallery_exterior'],
    'noi-that' => ['Nội thất', 'car_interior', 'car_gallery_interior'],
] as $anchor => [$label, $prefix, $gallery_key]) {
    $title = $read_text(get_post_meta($post_id, $prefix . '_title', true));
    $description = $read_text(get_post_meta($post_id, $prefix . '_desc', true));
    $gallery = array_filter(array_map($media_url, (array) get_post_meta($post_id, $gallery_key, true)));
    $banner = $anchor === 'noi-that' ? $media_url(get_post_meta($post_id, 'car_interior_image', true)) : '';
    if ($title || $description || $gallery || $banner) {
        $sections[$anchor] = compact('label', 'title', 'description', 'gallery', 'banner');
    }
}

$offers = $can_trade ? VF_Vehicle_Repository::get_public_price_options_for_car($vehicle) : [];
$public_choices = [];
$battery_labels = ['thue' => 'Thuê Pin Hàng Tháng', 'mua' => 'Mua Đứt Pin'];
$starting_amount = 0;
$selected_variant = '';
$selected_pin = '';
foreach ($offers as $offer) {
    $separator = strrpos($offer['id'], '-');
    $variant_id = substr($offer['id'], 0, $separator);
    $pin = substr($offer['id'], $separator + 1);
    $offer_suffix = $pin === 'mua' ? ' (Mua pin)' : ' (Thuê pin)';
    $public_choices[$variant_id]['name'] = $read_text(substr($offer['name'], 0, -strlen($offer_suffix))) ?: $variant_id;
    $public_choices[$variant_id][$pin] = VF_Vehicle_Repository::format_price($offer['price']);
    if (!$starting_amount || $offer['price'] < $starting_amount) {
        $starting_amount = $offer['price'];
        $selected_variant = $variant_id;
        $selected_pin = $pin;
    }
}
$starting_price = VF_Vehicle_Repository::format_price($starting_amount);
$estimate_url = $offers ? add_query_arg('model', $vf_product_context['slug'], home_url('/du-toan-chi-phi/')) . '#tra-gop' : '';
$config_anchor = $can_trade ? 'configurator' : 'color-studio';
$show_studio = $can_trade || $colors;

$spec_labels = [
    'seats' => 'Số chỗ ngồi',
    'range' => 'Quãng đường',
    'nedc_range_km' => 'Quãng đường NEDC (km)',
    'power' => 'Công suất',
    'power_kw' => 'Công suất (kW)',
    'torque' => 'Mô-men xoắn',
    'drive' => 'Hệ dẫn động',
    'dimensions' => 'Kích thước',
    'wheelbase' => 'Chiều dài cơ sở',
    'payload' => 'Tải trọng',
    'wheels' => 'Mâm và lốp',
    'battery' => 'Dung lượng pin',
    'usable_battery' => 'Dung lượng pin khả dụng',
    'usable_battery_kwh' => 'Dung lượng pin khả dụng (kWh)',
    'acceleration' => 'Tăng tốc',
    'charging' => 'Thời gian sạc',
    'ac_charging' => 'Sạc AC',
    'dc_charging' => 'Sạc DC',
];
$select_specs = static function ($specs) use ($spec_labels): array {
    if (!is_array($specs)) {
        return [];
    }

    $display = [];
    foreach ($spec_labels as $key => $label) {
        $value = $specs[$key] ?? null;
        if ((is_string($value) || is_int($value) || is_float($value)) && trim((string) $value) !== '') {
            $display[$label] = (string) $value;
        }
    }
    return $display;
};
$summary = $select_specs($vehicle['specs_summary'] ?? []);
$variant_specs = [];
foreach ($vehicle['variants'] ?? [] as $variant) {
    if (!is_array($variant) || (class_exists('VF_Vehicle_Repository') && !VF_Vehicle_Repository::is_variant_active($variant))) {
        continue;
    }

    $specs = $select_specs($variant['specs'] ?? []);
    if ($specs && is_string($variant['name'] ?? null) && trim($variant['name']) !== '') {
        $variant_specs[] = ['name' => $variant['name'], 'specs' => $specs];
    }
}

wp_enqueue_style('vf-default-car-aos', 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css', [], '2.3.4');
wp_enqueue_script('vf-default-car-aos', 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js', [], '2.3.4', true);
if (!did_action('get_header')) {
    get_header();
}
?>

<style>
  /* Fullwidth Reset for Flatsome Container */
  #wrapper, #main, .content-area, .page-header {
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
  }
  .page-title, .breadcrumbs { display: none !important; }

  /* Smooth Header Hide & Sticky Subnav Toggle */
  #header, .header-wrapper {
    transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
  }
  #header.vf-header-hidden, .header-wrapper.vf-header-hidden {
    transform: translateY(-100%) !important;
  }

  /* Sticky Subnav Bar */
  .vf-subnav {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: 60px;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid #E2E8F0;
    z-index: 999999;
    display: flex; align-items: center;
    transform: translateY(-100%);
    transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 4px 18px rgba(15,23,42,0.1);
  }
  .vf-subnav.active { transform: translateY(0); }
  .vf-subnav-inner {
    display: flex; align-items: center; justify-content: space-between;
    width: 100%; max-width: 1280px; margin: 0 auto; padding: 0 24px;
  }
  .vf-subnav-title { font-size: 18px; font-weight: 800; font-style: italic; color: #0F172A; }
  .vf-subnav-links { display: flex; gap: 24px; list-style: none; margin: 0; padding: 0; }
  .vf-subnav-links a { text-decoration: none; color: #64748B; font-size: 13.5px; font-weight: 600; padding: 6px 0; border-bottom: 2px solid transparent; transition: all 0.2s; }
  .vf-subnav-links a.active, .vf-subnav-links a:hover { color: #2563EB; border-bottom-color: #2563EB; }
  .vf-subnav-actions { display: flex; align-items: center; gap: 16px; }
  .vf-subnav-price-val { font-size: 16px; font-weight: 800; color: #2563EB; }

  /* Hero Banner */
  .vf-car-hero {
    position: relative; width: 100%; height: 82vh; min-height: 520px; background: #0F172A; overflow: hidden; display: flex; align-items: flex-end;
  }
  .vf-car-hero-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: 0.88; }
  .vf-car-hero-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15, 23, 42, 0.25) 0%, rgba(15, 23, 42, 0.75) 75%, rgba(15, 23, 42, 0.94) 100%); }
  .vf-car-hero-content { position: relative; z-index: 10; padding-bottom: 60px; color: #ffffff; max-width: 1280px; margin: 0 auto; padding-left: 24px; padding-right: 24px; width: 100%; }
  .vf-car-hero-badge { display: inline-block; background: #2563EB; color: #ffffff; font-size: 12px; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; padding: 6px 16px; border-radius: 4px; margin-bottom: 16px; }
  .vf-car-hero-title { font-family: 'Mulish', 'Inter', sans-serif; font-size: clamp(2.5rem, 5vw, 3.8rem); font-weight: 900; line-height: 1.1; margin-bottom: 12px; text-transform: uppercase; letter-spacing: -1px; }
  .vf-car-hero-desc { font-size: 1.1rem; color: rgba(255,255,255,0.9); max-width: 640px; margin-bottom: 28px; }

  /* Buttons */
  .vf-btn {
    height: 44px; line-height: 44px; padding: 0 24px; font-size: 13px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; text-decoration: none; transition: all 0.2s ease; white-space: nowrap; border: none;
  }
  .vf-btn-primary { background: #2563EB; color: #ffffff; box-shadow: 0 4px 14px rgba(37,99,235,0.25); }
  .vf-btn-primary:hover { background: #1D4ED8; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(37,99,235,0.35); }
  .vf-btn-outline { background: #ffffff; color: #2563EB; border: 1.5px solid #2563EB; }
  .vf-btn-outline:hover { background: #EFF6FF; }

  /* Studio Configurator */
  .vf-car-configurator { padding: 50px 0 70px; background: #ffffff; }
  .vf-stage-wrap { position: relative; width: 100%; max-width: 1100px; margin: 0 auto; display: flex; align-items: center; justify-content: center; padding: 20px 0 10px; overflow: hidden; }
  .vf-stage-car-img { position: relative; z-index: 2; width: 100%; max-width: 960px; height: auto; max-height: 460px; object-fit: contain; transform: scale(1.15); transition: opacity 0.35s ease, transform 0.4s ease; filter: drop-shadow(0 20px 36px rgba(15,23,42,0.12)); }
  .vf-controls-panel { position: relative; z-index: 10; max-width: 1050px; margin: 40px auto 0; background: #ffffff; border: 1px solid #E2E8F0; border-radius: 16px; padding: 40px 48px; box-shadow: 0 10px 36px rgba(15,23,42,0.08); }
  .vf-controls-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center; }
  .vf-option-group-title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #64748B; margin-bottom: 12px; }
  .vf-toggle-group { display: flex; background: #F8FAFC; padding: 4px; border-radius: 8px; border: 1px solid #E2E8F0; }
  .vf-toggle-btn { flex: 1; padding: 10px 16px; font-size: 14px; font-weight: 700; border: none; background: transparent; color: #64748B; border-radius: 6px; cursor: pointer; transition: all 0.2s ease; text-align: center; }
  .vf-toggle-btn.active { background: #ffffff; color: #2563EB; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
  .vf-color-dots-row { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
  .vf-color-dot { width: 38px; height: 38px; border-radius: 50%; border: 3px solid #ffffff; box-shadow: 0 0 0 1px #E2E8F0, 0 4px 8px rgba(0,0,0,0.12); cursor: pointer; transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); }
  .vf-color-dot.active, .vf-color-dot:hover { transform: scale(1.15); box-shadow: 0 0 0 3px #2563EB, 0 6px 14px rgba(37,99,235,0.3); }
  .vf-selected-color-label { font-size: 14px; font-weight: 600; color: #0F172A; margin-top: 8px; }
  .vf-config-price-bar { margin-top: 28px; padding-top: 24px; border-top: 1px solid #E2E8F0; display: flex; align-items: center; justify-content: space-between; }
  .vf-price-amount { font-size: 2.2rem; font-weight: 900; color: #2563EB; line-height: 1.1; }

  /* Section & Cards */
  .vf-car-section { padding: 80px 0; }
  .vf-car-section-alt { background-color: #F8FAFC; }
  .vf-sec-head { text-align: center; max-width: 760px; margin: 0 auto 50px; }
  .vf-sec-label { font-size: 12px; font-weight: 800; letter-spacing: 3px; text-transform: uppercase; color: #2563EB; margin-bottom: 12px; display: block; }
  .vf-sec-title { font-family: 'Mulish', 'Inter', sans-serif; font-size: clamp(2rem, 4vw, 2.6rem); font-weight: 900; line-height: 1.2; margin-bottom: 16px; }
  .vf-sec-desc { font-size: 16px; color: #64748B; line-height: 1.7; }
  .vf-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; }
  .vf-card { background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,0.05); transition: transform 0.3s ease, box-shadow 0.3s ease; display: flex; flex-direction: column; height: 100%; }
  .vf-card:hover { transform: translateY(-6px); box-shadow: 0 20px 48px rgba(15,23,42,0.12); }
  .vf-card-img { width: 100%; height: 240px; object-fit: cover; flex-shrink: 0; }
  .vf-card-body { padding: 24px; display: flex; flex-direction: column; flex-grow: 1; }
  .vf-card-title { font-size: 1.15rem; font-weight: 800; margin-bottom: 8px; }
  .vf-card-desc { font-size: 14px; color: #64748B; line-height: 1.6; }

  /* Interior Hero */
  .vf-interior-hero { position: relative; width: 100%; height: 540px; border-radius: 16px; overflow: hidden; margin-top: 32px; }
  .vf-interior-hero-img { width: 100%; height: 100%; object-fit: cover; }
  .vf-interior-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15,23,42,0.1) 0%, rgba(15,23,42,0.85) 100%); display: flex; align-items: flex-end; padding: 48px; color: #ffffff; }

  /* Performance Stats */
  .vf-perf-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-top: 40px; }
  .vf-stat-box { background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px; padding: 32px 20px; text-align: center; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
  .vf-stat-val { font-size: 3.2rem; font-weight: 900; color: #2563EB; line-height: 1; margin-bottom: 8px; }
  .vf-stat-lbl { font-size: 13px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; }

  @media (max-width: 992px) {
    .vf-controls-grid, .vf-grid-3 { grid-template-columns: 1fr; }
    .vf-perf-stats-grid { grid-template-columns: 1fr 1fr; }
  }

  .vf-default-car section[id] { scroll-margin-top: 68px; }
  .vf-default-car [data-aos]:not(.aos-init) { opacity: 1; transform: none; }
  .vf-default-car-actions { display: flex; flex-wrap: wrap; gap: 12px; }
  .vf-car-hero .vf-default-car-actions { gap: 16px; }
  .vf-car-hero .vf-hero-estimate { background: transparent; color: #fff; border-color: #fff; }
  .vf-controls-single { grid-template-columns: minmax(0, 1fr); }
  .vf-toggle-btn:disabled { opacity: 0.45; cursor: default; }
  .vf-config-price-bar { flex-wrap: wrap; gap: 12px; }
  .vf-stat-val { font-size: clamp(1.15rem, 3.4vw, 3.2rem); overflow-wrap: anywhere; }

  @media (max-width: 992px) {
    .vf-subnav-inner { justify-content: space-between; gap: 12px; }
    .vf-subnav-title { flex: 0 1 22%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .vf-subnav-links { flex: 1 1 auto; min-width: 0; overflow-x: auto; white-space: nowrap; gap: 14px; }
    .vf-subnav-actions { flex: 0 0 auto; }
    .vf-controls-panel { padding: 24px; }
    .vf-toggle-group { flex-wrap: wrap; }
  }
  @media (max-width: 600px) {
    .vf-subnav-inner { padding: 0 12px; gap: 8px; }
    .vf-subnav-title, .vf-subnav-price-val { font-size: 13px; }
    .vf-subnav-actions .vf-btn { display: none; }
    .vf-default-car .vf-btn { padding-right: 14px; padding-left: 14px; }
    .vf-interior-hero { height: auto; }
  }

</style>


<div class="vf-default-car">
  <nav class="vf-subnav" id="carStickySubnav" aria-label="Điều hướng trang xe" inert>
    <div class="vf-subnav-inner">
      <div class="vf-subnav-title"><?php echo esc_html($name); ?></div>
      <ul class="vf-subnav-links">
        <li><a href="#tong-quan" class="active">Tổng quan</a></li>
        <?php if ($show_studio) : ?>
          <li><a href="#<?php echo esc_attr($config_anchor); ?>"><?php echo $colors && $can_trade ? 'Màu sắc &amp; Giá' : ($colors ? 'Màu sắc' : 'Cấu hình'); ?></a></li>
        <?php endif; ?>
        <?php foreach ($sections as $anchor => $section) : ?>
          <li><a href="#<?php echo esc_attr($anchor); ?>"><?php echo esc_html($section['label']); ?></a></li>
        <?php endforeach; ?>
        <?php if ($summary || $variant_specs) : ?>
          <li><a href="#van-hanh">Vận hành</a></li>
        <?php endif; ?>
      </ul>
      <?php if ($can_trade) : ?>
        <div class="vf-subnav-actions">
          <div class="vf-subnav-price-wrap">
            <?php if ($offers) : ?><span style="font-size:11px;color:#64748B;">Giá niêm yết từ</span><?php endif; ?>
            <span class="vf-subnav-price-val" id="subnav-price-display"><?php echo esc_html($starting_price); ?></span>
          </div>
          <?php if ($offers) : ?>
            <a href="<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>" class="vf-btn vf-btn-primary" onclick="if(typeof vfOpenQuoteModal==='function'){vfOpenQuoteModal('Ô tô VinFast');return false;}">NHẬN BÁO GIÁ</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </nav>

  <section class="vf-car-hero" id="tong-quan">
    <?php if ($hero) : ?>
      <img src="<?php echo esc_url($hero); ?>" alt="<?php echo esc_attr($name); ?>" class="vf-car-hero-bg">
    <?php endif; ?>
    <div class="vf-car-hero-overlay"></div>
    <div class="vf-car-hero-content" data-aos="fade-up">
      <?php if ($badge !== '') : ?><span class="vf-car-hero-badge"><?php echo esc_html($badge); ?></span><?php endif; ?>
      <h1 class="vf-car-hero-title"><?php echo esc_html($name); ?></h1>
      <?php if ($tagline !== '') : ?><p class="vf-car-hero-desc"><?php echo esc_html($tagline); ?></p><?php endif; ?>
      <?php if ($show_studio) : ?>
        <div class="vf-default-car-actions">
          <a href="#<?php echo esc_attr($config_anchor); ?>" class="vf-btn vf-btn-primary"><?php echo $can_trade ? 'TÙY CHỈNH CẤU HÌNH XE' : 'XEM MÀU NGOẠI THẤT'; ?></a>
          <?php if ($offers) : ?>
            <a href="<?php echo esc_url($estimate_url); ?>" class="vf-btn vf-btn-outline vf-hero-estimate">DỰ TOÁN TRẢ GÓP</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($show_studio) : ?>
    <section class="vf-car-configurator" id="<?php echo esc_attr($config_anchor); ?>">
      <div class="container">
        <div class="vf-sec-head" data-aos="fade-up">
          <span class="vf-sec-label"><?php echo $can_trade ? 'Trình tùy chỉnh trực quan' : 'Ngoại thất'; ?></span>
          <h2 class="vf-sec-title"><?php echo $can_trade ? 'Khám Phá Cấu Hình' : 'Màu Ngoại Thất'; ?> <?php echo esc_html($name); ?></h2>
        </div>
        <?php if ($stage) : ?>
          <div class="vf-stage-wrap">
            <img id="carStageImg" src="<?php echo esc_url($stage); ?>" alt="<?php echo esc_attr($name); ?>" class="vf-stage-car-img">
          </div>
        <?php endif; ?>
        <div class="vf-controls-panel" data-aos="fade-up">
          <?php if ($colors || $public_choices) : ?>
            <div class="vf-controls-grid<?php echo $colors && $public_choices ? '' : ' vf-controls-single'; ?>">
              <?php if ($colors) : ?>
                <div>
                  <div class="vf-option-group-title">Chọn màu ngoại thất</div>
                  <div class="vf-color-dots-row">
                    <?php foreach ($colors as $idx => $color) : ?>
                      <button type="button" class="vf-color-dot<?php echo $idx === 0 ? ' active' : ''; ?>"
                              style="background:<?php echo esc_attr($color['hex']); ?>;"
                              data-img="<?php echo esc_url($color['image']); ?>"
                              data-color="<?php echo esc_attr($color['name']); ?>"
                              aria-label="<?php echo esc_attr($color['name']); ?>"
                              aria-pressed="<?php echo $idx === 0 ? 'true' : 'false'; ?>"></button>
                    <?php endforeach; ?>
                  </div>
                  <div class="vf-selected-color-label" id="carColorLabel" aria-live="polite">Màu đang chọn: <?php echo esc_html($colors[0]['name']); ?></div>
                </div>
              <?php endif; ?>

              <?php if ($public_choices) : ?>
                <div>
                  <div class="vf-option-group-title">Chọn phiên bản trang bị</div>
                  <div class="vf-toggle-group" style="margin-bottom:16px;">
                    <?php foreach ($public_choices as $id => $choice) :
                        $selected = (string) $id === $selected_variant;
                        ?>
                      <button type="button" class="vf-toggle-btn<?php echo $selected ? ' active' : ''; ?>"
                              data-vf-variant="<?php echo esc_attr($id); ?>"
                              data-thue="<?php echo esc_attr($choice['thue'] ?? ''); ?>"
                              data-mua="<?php echo esc_attr($choice['mua'] ?? ''); ?>"
                              aria-pressed="<?php echo $selected ? 'true' : 'false'; ?>"><?php echo esc_html($choice['name']); ?></button>
                    <?php endforeach; ?>
                  </div>
                  <div class="vf-option-group-title">Hình thức sở hữu pin</div>
                  <div class="vf-toggle-group">
                    <?php foreach ($battery_labels as $pin => $label) :
                        $selected = $pin === $selected_pin;
                        $available = isset($public_choices[$selected_variant][$pin]);
                        ?>
                      <button type="button" class="vf-toggle-btn<?php echo $selected ? ' active' : ''; ?>"
                              data-vf-battery="<?php echo esc_attr($pin); ?>"
                              aria-pressed="<?php echo $selected ? 'true' : 'false'; ?>"
                              <?php disabled(!$available); ?>><?php echo esc_html($label); ?></button>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($can_trade) : ?>
            <div class="vf-config-price-bar">
              <div>
                <div class="vf-sec-label" style="margin:0;">Giá niêm yết xe</div>
                <div class="vf-price-amount" id="carDynamicPrice" aria-live="polite"><?php echo esc_html($starting_price); ?></div>
              </div>
              <?php if ($offers) : ?>
                <div class="vf-default-car-actions">
                  <a href="<?php echo esc_url($estimate_url); ?>" class="vf-btn vf-btn-outline">DỰ TOÁN TRẢ GÓP</a>
                  <a href="<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>" class="vf-btn vf-btn-primary" onclick="if(typeof vfOpenQuoteModal==='function'){vfOpenQuoteModal('Ô tô VinFast');return false;}">NHẬN BÁO GIÁ</a>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php foreach ($sections as $anchor => $section) : ?>
    <section class="vf-car-section<?php echo $anchor === 'ngoai-that' ? ' vf-car-section-alt' : ''; ?>" id="<?php echo esc_attr($anchor); ?>">
      <div class="container">
        <div class="vf-sec-head" data-aos="fade-up">
          <span class="vf-sec-label"><?php echo esc_html($section['label']); ?></span>
          <h2 class="vf-sec-title"><?php echo esc_html($section['title'] ?: $section['label']); ?></h2>
          <?php if ($section['description']) : ?>
            <p class="vf-sec-desc"><?php echo esc_html($section['description']); ?></p>
          <?php endif; ?>
        </div>
        <?php if ($section['banner']) : ?>
          <div class="vf-interior-hero" data-aos="fade-up">
            <img src="<?php echo esc_url($section['banner']); ?>" alt="<?php echo esc_attr($section['label']); ?>" class="vf-interior-hero-img" loading="lazy">
          </div>
        <?php endif; ?>
        <?php if ($section['gallery']) : ?>
          <div class="vf-grid-3">
            <?php foreach (array_values($section['gallery']) as $index => $media) : ?>
              <div class="vf-card" data-aos="fade-up" data-aos-delay="<?php echo ($index % 3) * 100; ?>">
                <img src="<?php echo esc_url($media); ?>" alt="<?php echo esc_attr($section['label'] . ' ' . ($index + 1)); ?>" class="vf-card-img" loading="lazy">
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <?php if ($summary || $variant_specs) : ?>
    <section class="vf-car-section vf-car-section-alt" id="van-hanh">
      <div class="container">
        <div class="vf-sec-head" data-aos="fade-up">
          <span class="vf-sec-label">Vận hành</span>
          <h2 class="vf-sec-title">Thông số kỹ thuật</h2>
        </div>
        <?php if ($summary) : ?>
          <dl class="vf-perf-stats-grid" data-aos="zoom-in">
            <?php foreach ($summary as $label => $value) : ?>
              <div class="vf-stat-box">
                <dt class="vf-stat-lbl"><?php echo esc_html($label); ?></dt>
                <dd class="vf-stat-val"><?php echo esc_html($value); ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        <?php endif; ?>
        <?php foreach ($variant_specs as $variant) : ?>
          <h3><?php echo esc_html($variant['name']); ?></h3>
          <dl>
            <?php foreach ($variant['specs'] as $label => $value) : ?>
              <dt><?php echo esc_html($label); ?></dt>
              <dd><?php echo esc_html($value); ?></dd>
            <?php endforeach; ?>
          </dl>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<script>
(() => {
    const carPage = document.querySelector('.vf-default-car');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.addEventListener('DOMContentLoaded', () => {
        if (window.AOS && !reduceMotion) {
            window.AOS.init({ duration: 800, once: true });
        }
    }, { once: true });

    const nav = carPage.querySelector('#carStickySubnav');
    const hero = carPage.querySelector('#tong-quan');
    const header = document.getElementById('header');
    const links = Array.from(nav.querySelectorAll('.vf-subnav-links a'), link => ({
        link,
        section: document.querySelector(link.hash)
    }));
    const updateNav = () => {
        const offset = nav.offsetHeight + 16;
        const active = hero.getBoundingClientRect().bottom <= offset;
        nav.classList.toggle('active', active);
        nav.inert = !active;
        header?.classList.toggle('vf-header-hidden', active);
        const current = links.filter(({ section }) => section.getBoundingClientRect().top <= offset).pop() || links[0];
        links.forEach(({ link }) => link.classList.toggle('active', link === current.link));
    };
    window.addEventListener('scroll', updateNav, { passive: true });
    window.addEventListener('resize', updateNav);
    updateNav();

    const select = (buttons, current) => {
        buttons.forEach(button => {
            button.classList.toggle('active', button === current);
            button.setAttribute('aria-pressed', button === current ? 'true' : 'false');
        });
    };
    const colors = carPage.querySelectorAll('.vf-color-dot');
    const stage = carPage.querySelector('#carStageImg');
    const colorLabel = carPage.querySelector('#carColorLabel');
    let colorTimer;
    colors.forEach(button => button.addEventListener('click', () => {
        select(colors, button);
        colorLabel.textContent = 'Màu đang chọn: ' + button.dataset.color;
        clearTimeout(colorTimer);
        stage.style.opacity = reduceMotion ? '1' : '0';
        colorTimer = setTimeout(() => {
            stage.src = button.dataset.img;
            stage.style.opacity = '1';
        }, reduceMotion ? 0 : 200);
    }));

    const variants = carPage.querySelectorAll('[data-vf-variant]');
    if (!variants.length) {
        return;
    }
    const batteries = Array.from(carPage.querySelectorAll('[data-vf-battery]'));
    let variant = carPage.querySelector('[data-vf-variant].active');
    let battery = batteries.find(button => button.classList.contains('active'));
    const amount = carPage.querySelector('#carDynamicPrice');
    const navAmount = carPage.querySelector('#subnav-price-display');
    const updatePrice = () => {
        batteries.forEach(button => {
            button.disabled = !variant.dataset[button.dataset.vfBattery];
        });
        if (battery.disabled) {
            battery = batteries.find(button => !button.disabled);
        }
        select(variants, variant);
        select(batteries, battery);
        const price = variant.dataset[battery.dataset.vfBattery];
        amount.textContent = price;
        navAmount.textContent = price;
    };
    variants.forEach(button => button.addEventListener('click', () => {
        variant = button;
        updatePrice();
    }));
    batteries.forEach(button => button.addEventListener('click', () => {
        battery = button;
        updatePrice();
    }));
})();
</script>

<?php get_footer(); ?>
