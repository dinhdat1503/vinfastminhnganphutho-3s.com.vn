<?php
/**
 * Dedicated Authentic Product Template for VinFast VF 7
 * Location: template-parts/product/single-vf7.php
 */

defined('ABSPATH') || exit;

// Remove WooCommerce & database post_content overlap
remove_all_actions('woocommerce_single_product_summary');
remove_all_actions('woocommerce_before_single_product');
remove_all_actions('woocommerce_after_single_product');
remove_all_actions('woocommerce_before_single_product_summary');
remove_all_actions('woocommerce_after_single_product_summary');
add_filter('the_content', '__return_empty_string', 9999);

if (!did_action('get_header')) {
  get_header();
}

$uploads_url = content_url('/uploads/official_cars/vf7');
$vf7_assets_url = get_stylesheet_directory_uri() . '/assets/images/vinfast-cars/vf7';
$estimate_url = home_url('/du-toan-chi-phi/?model=vf7');
$test_drive_url = home_url('/dang-ky-lai-thu/?model=vf%207');

// Data Layer: Nguon du lieu xe & bieu gia chinh thuc tu VF_Vehicle_Repository
$vf_product_id = (int) ($vf_product_context['post_id'] ?? 0);
$car_data    = class_exists('VF_Vehicle_Repository') ? VF_Vehicle_Repository::get_car($vf_product_id) : null;
$vf7_shared_specs = $car_data['vf7_shared_specs'] ?? vf_get_vf7_shared_specs($vf_product_id);
$vf7_awd_range = vf_format_vf7_number($vf7_shared_specs['plus_awd_range_km']);
$vf7_awd_power = vf_format_vf7_number($vf7_shared_specs['plus_awd_power_kw']);
$vf7_awd_battery = vf_format_vf7_number($vf7_shared_specs['plus_awd_usable_battery_kwh']);
$vf7_range_by_version = sprintf(
  '%s km (Eco và Eco HUD) / %s km (Plus) / %s km (Plus AWD)',
  vf_format_vf7_number($vf7_shared_specs['eco_range_km']),
  vf_format_vf7_number($vf7_shared_specs['plus_range_km']),
  $vf7_awd_range
);
$vf7_power_by_version = sprintf(
  '%s kW (Eco) / %s kW (Plus) / %s kW (Plus AWD), tương đương khoảng %d / %d / %d hp',
  vf_format_vf7_number($vf7_shared_specs['eco_power_kw']),
  vf_format_vf7_number($vf7_shared_specs['plus_power_kw']),
  $vf7_awd_power,
  vf_vf7_power_hp($vf7_shared_specs['eco_power_kw']),
  vf_vf7_power_hp($vf7_shared_specs['plus_power_kw']),
  vf_vf7_power_hp($vf7_shared_specs['plus_awd_power_kw'])
);
$vf7_plus_battery = vf_format_vf7_number($vf7_shared_specs['plus_usable_battery_kwh']);
$vf7_battery_by_version = vf_format_vf7_number($vf7_shared_specs['eco_usable_battery_kwh']) . ' kWh (Eco) / '
  . $vf7_plus_battery . ' kWh ' . ($vf7_plus_battery === $vf7_awd_battery
    ? '(Plus, Plus AWD)'
    : '(Plus) / ' . $vf7_awd_battery . ' kWh (Plus AWD)');
$vf7_ac_by_version = vf_format_vf7_spec_by_version(vf_vf7_spec_by_version($vf7_shared_specs, 'ac_charge_kw'), 'kW');
$vf7_dc_by_version = vf_format_vf7_spec_by_version(vf_vf7_spec_by_version($vf7_shared_specs, 'dc_charge_kw'), 'kW');
$vf7_fast_charge_by_version = vf_format_vf7_spec_by_version(vf_vf7_spec_by_version($vf7_shared_specs, 'fast_charge_minutes'), 'phút');
$brochure_url = esc_url($car_data['brochure_url'] ?? '', ['http', 'https']);
$vf_dyn_cfg = function_exists('vfvp_build_dynamic_product_config')
    ? vfvp_build_dynamic_product_config($vf_product_id, [
        'main_price_id'      => 'vf7DynamicPrice',
        'subnav_price_id'    => 'subnav-price-display-vf7',
        'battery_thue_label' => 'Thuê Pin Hàng Tháng',
        'model_param'        => 'vf7',
    ])
    : ['variants' => [], 'has_battery_purchase' => false, 'default_variant_id' => '', 'default_battery' => 'thue', 'initial_price' => 'Liên hệ nhận báo giá', 'main_price_id' => 'vf7DynamicPrice', 'subnav_price_id' => 'subnav-price-display-vf7', 'model_param' => 'vf7'];
$vf_tpl_ctx        = $vf_dyn_cfg;
$start_price       = $vf_dyn_cfg['initial_price'];
$vf2_initial_price = $vf_dyn_cfg['initial_price'];
$vf5_initial_price = $vf_dyn_cfg['initial_price'];
$vf6_initial_price = $vf_dyn_cfg['initial_price'];
$vf7_colors = [];
foreach ($car_data['colors'] ?? [] as $color) {
  if (!is_array($color) || (isset($color['available']) && !$color['available'])) {
    continue;
  }
  $name = $color['name'] ?? '';
  $hex = $color['hex'] ?? '';
  $image = $color['image'] ?? '';
  if (is_string($name) && trim($name) !== '' && is_string($hex) && sanitize_hex_color($hex)
      && is_string($image) && esc_url($image, ['http', 'https'])) {
    $vf7_colors[] = ['name' => $name, 'hex' => $hex, 'image' => $image];
  }
}
$first_color = $vf7_colors[0] ?? ['name' => '', 'image' => $vf7_assets_url . '/vf7_color_white.webp'];
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" />

<style>
  #wrapper,
  #main,
  .content-area,
  .page-header {
    padding: 0 !important;
    margin: 0 !important;
    max-width: 100% !important;
    width: 100% !important;
  }

  .page-title,
  .breadcrumbs {
    display: none !important;
  }

  /* Sticky Subnav Bar */
  .vf-subnav {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 60px;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid #E2E8F0;
    z-index: 9999999 !important; background: #ffffff !important;
    display: flex;
    align-items: center;
    transform: translateY(-100%);
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
  }

  .vf-subnav.active {
    transform: translateY(0);
  }

  .vf-subnav-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 24px;
  }

  .vf-subnav-title {
    font-size: 18px;
    font-weight: 800;
    font-style: italic;
    color: #0F172A;
  }

  .vf-subnav-links {
    display: flex;
    gap: 24px;
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .vf-subnav-links a {
    text-decoration: none;
    color: #64748B;
    font-size: 13.5px;
    font-weight: 600;
    padding: 6px 0;
    border-bottom: 2px solid transparent;
    transition: all 0.2s;
  }

  .vf-subnav-links a.active,
  .vf-subnav-links a:hover {
    color: #2563EB;
    border-bottom-color: #2563EB;
  }

  .vf-subnav-actions {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .vf-subnav-price-val {
    font-size: 16px;
    font-weight: 800;
    color: #2563EB;
  }

  /* Hero Banner */
  .vf9-hero {
    position: relative;
    width: 100%;
    height: 85vh;
    min-height: 550px;
    background: #000000;
    overflow: hidden;
    display: flex;
    align-items: flex-end;
  }

  .vf9-hero-bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0.88;
  }

  .vf9-hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.25) 0%, rgba(15, 23, 42, 0.75) 75%, rgba(15, 23, 42, 0.94) 100%);
  }

  .vf9-hero-content {
    position: relative;
    z-index: 10;
    padding-bottom: 60px;
    color: #ffffff;
    max-width: 1280px;
    margin: 0 auto;
    padding-left: 24px;
    padding-right: 24px;
    width: 100%;
  }

  .vf9-hero-badge {
    display: inline-block;
    background: #2563EB;
    color: #ffffff;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 6px 16px;
    border-radius: 4px;
    margin-bottom: 16px;
  }

  .vf9-hero-title {
    font-family: 'Mulish', 'Inter', sans-serif;
    font-size: clamp(2.5rem, 5vw, 4rem);
    font-weight: 900;
    line-height: 1.1;
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: -1px;
  }

  .vf9-hero-desc {
    font-size: 1.1rem;
    color: rgba(255, 255, 255, 0.9);
    max-width: 640px;
    margin-bottom: 28px;
  }

  /* Interactive Studio Configurator */
  .vf9-configurator {
    padding: 50px 0 70px;
    background: #ffffff;
  }

  .vf9-stage-wrap {
    position: relative;
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px 0 10px;
    overflow: hidden;
  }

  .vf9-stage-car-img {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 960px;
    height: auto;
    max-height: 460px;
    object-fit: contain;
    transform: scale(1.1);
    transition: opacity 0.35s ease, transform 0.4s ease;
    filter: drop-shadow(0 20px 36px rgba(15, 23, 42, 0.12));
  }

  .vf9-stage-car-img.changing {
    opacity: 0;
    transform: scale(1.05);
  }

  .vf9-controls-panel {
    position: relative;
    z-index: 10;
    max-width: 1050px;
    margin: 40px auto 0;
    background: #ffffff;
    border: 1px solid #E2E8F0;
    border-radius: 16px;
    padding: 40px 48px;
    box-shadow: 0 10px 36px rgba(15, 23, 42, 0.08);
  }

  .vf9-controls-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    align-items: center;
  }

  .vf9-option-group-title {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #64748B;
    margin-bottom: 12px;
  }

  .vf9-toggle-group {
    display: flex;
    background: #F8FAFC;
    padding: 4px;
    border-radius: 8px;
    border: 1px solid #E2E8F0;
  }

  .vf9-toggle-btn {
    flex: 1;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 700;
    border: none;
    background: transparent;
    color: #64748B;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
    text-align: center;
  }

  .vf9-toggle-btn.active {
    background: #ffffff;
    color: #2563EB;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  }

  .vf9-color-dots-row {
    display: flex;
    gap: 14px;
    align-items: center;
    flex-wrap: wrap;
  }

  .vf9-color-dot {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 3px solid #ffffff;
    box-shadow: 0 0 0 1px #E2E8F0, 0 4px 8px rgba(0, 0, 0, 0.12);
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  }

  .vf9-color-dot.active,
  .vf9-color-dot:hover {
    transform: scale(1.15);
    box-shadow: 0 0 0 3px #2563EB, 0 6px 14px rgba(37, 99, 235, 0.3);
  }

  .vf9-selected-color-label {
    font-size: 14px;
    font-weight: 600;
    color: #0F172A;
    margin-top: 8px;
  }

  .vf9-config-price-bar {
    margin-top: 28px;
    padding-top: 24px;
    border-top: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .vf9-price-amount {
    font-size: 2.2rem;
    font-weight: 900;
    color: #2563EB;
    line-height: 1.1;
  }

  .vf9-config-actions {
    display: flex;
    gap: 12px;
  }

  /* Buttons */
  .vf-btn {
    height: 44px;
    line-height: 44px;
    padding: 0 24px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
    border: none;
  }

  .vf-btn-primary {
    background: #2563EB;
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
  }

  .vf-btn-primary:hover {
    background: #1D4ED8;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
  }

  .vf-btn-outline {
    background: #ffffff;
    color: #2563EB;
    border: 1.5px solid #2563EB;
  }

  .vf-btn-outline:hover {
    background: #EFF6FF;
  }

  /* Sections & Cards */
  .vf9-section {
    padding: 90px 0;
  }

  .vf9-section-alt {
    background-color: #F8FAFC;
  }

  .vf9-sec-head {
    text-align: center;
    max-width: 760px;
    margin: 0 auto 56px;
  }

  .vf9-sec-label {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: #2563EB;
    margin-bottom: 12px;
    display: block;
  }

  .vf9-sec-title {
    font-family: 'Mulish', 'Inter', sans-serif;
    font-size: clamp(2rem, 4vw, 2.8rem);
    font-weight: 900;
    line-height: 1.2;
    margin-bottom: 16px;
  }

  .vf9-sec-desc {
    font-size: 16px;
    color: #64748B;
    line-height: 1.7;
  }

  .vf9-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
  }

  .vf9-card {
    background: #ffffff;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
    height: 100%;
  }

  .vf9-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 48px rgba(15, 23, 42, 0.12);
  }

  .vf9-card-img {
    width: 100%;
    height: 260px;
    object-fit: cover;
    flex-shrink: 0;
  }

  .vf9-card-body {
    padding: 24px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
  }

  .vf9-card-title {
    font-size: 1.2rem;
    font-weight: 800;
    margin-bottom: 8px;
  }

  .vf9-card-desc {
    font-size: 14px;
    color: #64748B;
    line-height: 1.6;
  }

  /* Interior Hero */
  .vf9-interior-hero {
    position: relative;
    width: 100%;
    height: 600px;
    border-radius: 16px;
    overflow: hidden;
    margin-top: 32px;
  }

  .vf9-interior-hero-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .vf9-interior-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.1) 0%, rgba(15, 23, 42, 0.85) 100%);
    display: flex;
    align-items: flex-end;
    padding: 48px;
    color: #ffffff;
  }

  /* Performance Stats */
  .vf9-perf-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    margin-top: 48px;
  }

  .vf9-stat-box {
    background: #ffffff;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 36px 24px;
    text-align: center;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
  }

  .vf9-stat-val {
    font-size: 3.5rem;
    font-weight: 900;
    color: #2563EB;
    line-height: 1;
    margin-bottom: 8px;
  }

  .vf9-stat-lbl {
    font-size: 13px;
    font-weight: 700;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  /* ADAS Grid */
  .vf9-tech-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    margin-top: 40px;
  }

  .vf9-tech-item {
    display: flex;
    gap: 20px;
    background: #ffffff;
    padding: 24px;
    border-radius: 12px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
  }

  .vf9-tech-icon {
    width: 48px;
    height: 48px;
    background: #EFF6FF;
    color: #2563EB;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }

  /* Privilege Banner */
  .vf9-privilege-banner {
    background: linear-gradient(135deg, #0F172A 0%, #1e293b 100%);
    color: #ffffff;
    border-radius: 20px;
    padding: 60px;
    margin-top: 40px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    align-items: center;
  }

  .vf9-privilege-list {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-top: 24px;
    padding: 0;
  }

  .vf9-privilege-list li {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 15px;
  }

  .vf9-privilege-list li::before {
    content: '✓';
    display: inline-block;
    width: 24px;
    height: 24px;
    background: #2563EB;
    color: #fff;
    border-radius: 50%;
    text-align: center;
    line-height: 24px;
    font-weight: 800;
    font-size: 12px;
  }

  /* Specs Table */
  .vf9-specs-tabs-nav {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-bottom: 36px;
  }

  .vf9-spec-tab-btn {
    padding: 12px 28px;
    font-size: 14px;
    font-weight: 700;
    border: 1px solid #E2E8F0;
    background: #ffffff;
    color: #64748B;
    border-radius: 30px;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .vf9-spec-tab-btn.active,
  .vf9-spec-tab-btn:hover {
    background: #2563EB;
    color: #ffffff;
    border-color: #2563EB;
  }

  .vf9-specs-table-wrap {
    background: #ffffff;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
    max-width: 1000px;
    margin: 0 auto;
  }

  .vf9-specs-table {
    width: 100%;
    border-collapse: collapse;
  }

  .vf9-specs-table tr:nth-child(even) {
    background-color: #F8FAFC;
  }

  .vf9-specs-table td {
    padding: 16px 24px;
    border-bottom: 1px solid #E2E8F0;
    font-size: 14px;
  }

  .vf9-specs-table td:first-child {
    width: 40%;
    color: #64748B;
    font-weight: 600;
  }

  .vf9-specs-table td:last-child {
    font-weight: 700;
    color: #0F172A;
  }

  /* Fuel Calculator Styles */
  .vf-calc-wrap {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 4px 32px rgba(0, 0, 0, 0.07);
    overflow: hidden;
  }

  .vf-calc-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .vf-calc-left {
    padding: 40px 48px;
    border-right: 1px solid #E2E8F0;
  }

  .vf-calc-right {
    padding: 40px 48px;
    background: #F8FAFC;
  }

  .vf-calc-subtitle {
    color: #64748B;
    font-size: 15px;
    margin-bottom: 28px;
  }

  .vf-field-label {
    font-size: 14px;
    font-weight: 700;
    color: #2563EB;
    margin-bottom: 10px;
    display: block;
  }

  .vf-field-group {
    margin-bottom: 24px;
  }

  .vf-field-note {
    font-size: 13px;
    color: #64748B;
    margin-bottom: 6px;
  }

  .vf-radio-group {
    display: flex;
    gap: 24px;
    align-items: center;
  }

  .vf-radio-group label {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    color: #1E293B;
  }

  .vf-radio-group input[type="radio"] {
    accent-color: #2563EB;
    width: 18px;
    height: 18px;
    cursor: pointer;
  }

  .vf-number-input {
    width: 100%;
    border: 1.5px solid #E2E8F0;
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 15px;
    font-weight: 600;
    color: #1E293B;
    background: #F8FAFC;
    text-align: right;
    transition: border-color 0.2s;
    outline: none;
  }

  .vf-number-input:focus {
    border-color: #2563EB;
    background: #fff;
  }

  .vf-input-unit {
    position: relative;
  }

  .vf-input-unit::after {
    content: attr(data-unit);
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 13px;
    color: #94A3B8;
    font-weight: 600;
    pointer-events: none;
  }

  .vf-input-unit input {
    padding-right: 40px;
  }

  .vf-hint {
    font-size: 12px;
    color: #94A3B8;
    margin-top: 20px;
    line-height: 1.6;
  }

  .vf-btn-compare {
    background: #2563EB;
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 0 36px;
    height: 48px;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
    cursor: pointer;
    margin-top: 28px;
    transition: background 0.2s, transform 0.1s;
    width: 100%;
  }

  .vf-btn-compare:hover {
    background: #1D4ED8;
    transform: translateY(-1px);
  }

  .vf-result-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 24px;
  }

  .vf-result-header img {
    width: 90px;
    object-fit: contain;
  }

  .vf-result-header-text h4 {
    font-size: 1rem;
    font-weight: 800;
    color: #1E293B;
    margin-bottom: 4px;
  }

  .vf-result-placeholder {
    color: #94A3B8;
    font-size: 14px;
  }

  .vf-result-icon {
    width: 44px;
    height: 44px;
    background: #EFF6FF;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
  }

  .vf-result-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 8px;
  }

  .vf-result-table tr td {
    padding: 12px 0;
    border-bottom: 1px solid #E2E8F0;
    font-size: 14px;
  }

  .vf-result-table tr:last-child td {
    border-bottom: none;
  }

  .vf-result-table .lbl {
    color: #64748B;
  }

  .vf-result-table .vf-val {
    font-weight: 800;
    color: #16A34A;
    text-align: right;
  }

  .vf-result-table .gas-val {
    font-weight: 800;
    color: #EF4444;
    text-align: right;
  }

  .vf-result-save {
    margin-top: 20px;
    background: linear-gradient(135deg, #2563EB, #1E40AF);
    border-radius: 14px;
    padding: 20px 24px;
    color: #fff;
    text-align: center;
  }

  .vf-result-save .save-label {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(255, 255, 255, 0.7);
    margin-bottom: 6px;
  }

  .vf-result-save .save-amount {
    font-size: 1.8rem;
    font-weight: 900;
    color: #FCD34D;
  }

  .vf-result-save .save-period {
    font-size: 13px;
    color: rgba(255, 255, 255, 0.8);
    margin-top: 4px;
  }

  .vf-result-cta {
    display: flex;
    gap: 12px;
    margin-top: 20px;
    flex-wrap: wrap;
  }

  .vf-result-cta a {
    flex: 1;
    min-width: 130px;
    text-align: center;
    height: 44px;
    line-height: 44px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    text-decoration: none;
    transition: opacity 0.2s;
  }

  .vf-result-cta .btn-laithu {
    background: #2563EB;
    color: #fff;
  }

  .vf-result-cta .btn-dutoan {
    background: #E0EDFF;
    color: #2563EB;
  }

  @media (max-width: 1100px) {
    /* The shared product CSS sets these declarations with !important. */
    #configurator .vf9-controls-panel {
      padding: clamp(16px, 4vw, 28px) !important;
    }

    #configurator .vf9-controls-grid {
      grid-template-columns: minmax(0, 1fr) !important;
      gap: 24px !important;
    }

    #configurator .vf9-toggle-group {
      align-items: stretch !important;
    }

    #configurator .vf9-toggle-btn {
      min-height: 44px !important;
      height: auto !important;
      line-height: 1.25 !important;
      padding: 8px 6px !important;
      letter-spacing: 0 !important;
      white-space: normal !important;
      overflow-wrap: anywhere;
    }

    #configurator .vf9-toggle-btn.active {
      background: #fff !important;
      color: #2563EB !important;
    }

    #configurator .vf9-config-price-bar {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 16px;
    }

    #configurator .vf9-price-amount {
      font-size: clamp(1.55rem, 6vw, 2.2rem);
      overflow-wrap: anywhere;
    }

    #configurator .vf9-config-actions {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 8px;
    }

    #configurator .vf9-config-actions .vf-btn {
      height: auto !important;
      min-height: 44px;
      padding: 8px 6px !important;
      font-size: 12px !important;
      line-height: 1.25 !important;
      text-align: center;
      white-space: normal !important;
    }
  }

  @media (max-width: 992px) {
    .vf9-grid-3,
    .vf9-tech-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 768px) {
    .vf-calc-grid {
      grid-template-columns: 1fr;
    }

    .vf-calc-left {
      border-right: none;
      border-bottom: 1px solid #E2E8F0;
      padding: 28px 20px;
    }

    .vf-calc-right {
      padding: 28px 20px;
    }
  }
</style>
<?php wp_print_styles('vf-vehicle-detail-responsive'); ?>

<!-- Sticky Subnav Bar -->
<div class="vf-subnav vf-subnav-in-flow" id="vf7StickySubnav">
  <div class="vf-subnav-inner">
    <div class="vf-subnav-title"><?php echo esc_html($vf_product_context['name'] ?? 'VinFast VF 7'); ?></div>
    <ul class="vf-subnav-links">
      <li><a href="#tong-quan" class="active">Tổng quan</a></li>
      <li><a href="#ngoai-that">Ngoại thất</a></li>
      <li><a href="#noi-that">Nội thất</a></li>
      <li><a href="#van-hanh">Vận hành</a></li>
      <li><a href="#an-toan">An toàn & ADAS</a></li>
      <li><a href="#so-sanh-chi-phi">So sánh chi phí</a></li>
      <li><a href="#thong-so">Thông số kỹ thuật</a></li>
    </ul>
    <div class="vf-subnav-actions">
      <div class="vf-subnav-price-wrap">
        <span class="vf-subnav-price-label" style="font-size:11px; color:#64748B;">Giá niêm yết từ</span>
        <span class="vf-subnav-price-val" id="subnav-price-display-vf7"><?php echo esc_html($start_price); ?></span>
      </div>
      <a href="<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>" class="vf-btn vf-btn-primary" onclick="if(typeof vfOpenQuoteModal==='function'){vfOpenQuoteModal('VinFast VF 7');return false;}">NHẬN BÁO GIÁ</a>
    </div>
  </div>
</div>

<!-- 1. HERO BANNER CHÍNH HÃNG VF 7 -->
<section class="vf9-hero" id="tong-quan">
  <img loading="eager" fetchpriority="high" src="<?php echo esc_url($uploads_url . '/vf7_41_vf7-hero-car.webp'); ?>" alt="VinFast VF 7 Banner"
    class="vf9-hero-bg" onerror="this.src='<?php echo esc_url($uploads_url . '/official_vf7.webp'); ?>'">
  <div class="vf9-hero-overlay"></div>
  <div class="vf9-hero-content" data-aos="fade-up">
    <span class="vf9-hero-badge">C-SUV THỜI THƯỜNG — ĐẢM BẢO CÁ TÍNH</span>
    <h1 class="vf9-hero-title">ĐAM MÊ DẪN LỐI<br>BỨT PHÁ GIỚI HẠN</h1>
    <p class="vf9-hero-desc">VinFast VF 7 có thiết kế crossover thể thao. Bản Plus có hệ thống trợ lái nâng cao và tùy chọn dẫn động 2 cầu AWD với công suất tối đa <?php echo esc_html($vf7_awd_power); ?> kW.</p>
    <div class="vf9-hero-actions">
      <a href="#configurator" class="vf-btn vf-btn-primary">TÙY CHỈNH CẤU HÌNH XE</a>
      <a href="<?php echo esc_url($estimate_url); ?>" class="vf-btn vf-btn-outline"
        style="color:#fff; border-color:#fff;">DỰ TOÁN TRẢ GÓP</a>
    </div>
  </div>
</section>

<!-- 2. TRÌNH CẤU HÌNH VÀ ĐỔI MÀU XE VF 7 STUDIO -->
<section class="vf9-configurator" id="configurator">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">Trình tùy chỉnh trực quan</span>
      <h2 class="vf9-sec-title">Khám Phá Cấu Hình VinFast VF 7</h2>
      <p class="vf9-sec-desc">Tùy chọn màu sắc ngoại thất chính hãng, phiên bản trang bị và hình thức sở hữu pin</p>
    </div>

    <!-- Canvas Xe Studio VF 7 -->
    <div class="vf9-stage-wrap">
      <img loading="lazy" decoding="async" id="vf7CarStageImg" src="<?php echo esc_url($first_color['image'], ['http', 'https']); ?>"
        alt="<?php echo esc_attr(trim('VinFast VF 7 ' . $first_color['name'])); ?>" class="vf9-stage-car-img">
    </div>

    <!-- Bảng Điều Khiển Cấu Hình -->
    <div class="vf9-controls-panel" data-aos="fade-up">
      <div class="vf9-controls-grid">

        <!-- Chọn Màu Ngoại Thất Chính Hãng VF 7 -->
        <div>
          <div class="vf9-option-group-title">Chọn màu ngoại thất chính hãng:</div>
          <div class="vf9-color-dots-row">
            <?php foreach ($vf7_colors as $index => $color) : ?>
              <button type="button" class="vf9-color-dot<?php echo $index === 0 ? ' active' : ''; ?>"
                style="background: <?php echo esc_attr($color['hex']); ?>;"
                aria-label="<?php echo esc_attr($color['name']); ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                data-img="<?php echo esc_url($color['image'], ['http', 'https']); ?>"
                data-color="<?php echo esc_attr($color['name']); ?>"></button>
            <?php endforeach; ?>
          </div>
          <div class="vf9-selected-color-label" id="vf7ColorLabel"><?php echo esc_html($first_color['name'] !== '' ? 'Màu đang chọn: ' . $first_color['name'] : 'Chưa có màu để chọn.'); ?></div>
        </div>

        <!-- Chọn Phiên Bản & Pin -->
        <div>
          <?php if (function_exists('vfvp_render_dynamic_variant_controls')) { vfvp_render_dynamic_variant_controls($vf_dyn_cfg); } ?>
        </div>

      </div>

      <!-- Tính Giá Động Real-time -->
      <div class="vf9-config-price-bar">
        <div>
          <div class="vf9-sec-label" style="margin: 0;">Giá niêm yết xe (Đã bao gồm VAT):</div>
          <div class="vf9-price-amount" id="vf7DynamicPrice"><?php echo esc_html($start_price); ?></div>
        </div>
        <div class="vf9-config-actions">
          <a href="<?php echo esc_url($estimate_url); ?>" class="vf-btn vf-btn-outline">DỰ TOÁN CHI PHÍ</a>
          <a href="<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>" class="vf-btn vf-btn-primary" onclick="if(typeof vfOpenQuoteModal==='function'){vfOpenQuoteModal('VinFast VF 7');return false;}">NHẬN BÁO GIÁ</a>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- 3. NGOẠI THẤT CHÍNH HÃNG VF 7 -->
<section class="vf9-section vf9-section-alt" id="ngoai-that">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">Triết lý Vũ Trụ Phi Thuyền</span>
      <h2 class="vf9-sec-title">Thiết Kế Crossover Vuốt Coupe Đột Phá</h2>
      <p class="vf9-sec-desc">Đường nét góc cạnh mui xe vuốt dốc phong cách Coupe, tay nắm cửa ẩn phẳng thân xe và cụm
        đèn cánh chim ấn tượng.</p>
    </div>

    <div class="vf9-grid-3">
      <div class="vf9-card" data-aos="fade-up">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7-exterior-led.jpg'); ?>" alt="Cụm đèn LED VF 7"
          class="vf9-card-img" onerror="this.src='<?php echo esc_url($uploads_url . '/official_vf7.webp'); ?>'">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Dải LED Cánh Chim Độc Bản</h3>
          <p class="vf9-card-desc">Cụm đèn nhận diện hình cánh chim VinFast sắc sảo kết hợp projector LED hiệu suất cao.
          </p>
        </div>
      </div>

      <div class="vf9-card" data-aos="fade-up" data-aos-delay="100">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7-alloy-wheel.webp'); ?>" alt="Mâm 20 inch VF 7 Plus"
          class="vf9-card-img" onerror="this.src='<?php echo esc_url($uploads_url . '/official_vf7.webp'); ?>'">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Bộ Mâm Hợp Kim 20 Inch Hầm Hố</h3>
          <p class="vf9-card-desc">Thiết kế mâm phay hai màu thể thao 20 inch khẳng định nét cá tính mạnh mẽ cho bản
            Plus.</p>
        </div>
      </div>

      <div class="vf9-card" data-aos="fade-up" data-aos-delay="200">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7_58_vf7-slide-in-croped.webp'); ?>" alt="Thân xe VF 7 nhìn ngang"
          class="vf9-card-img" onerror="this.src='<?php echo esc_url($uploads_url . '/official_vf7.webp'); ?>'">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Tay Nắm Cửa Ẩn Ẩn Thân Xe</h3>
          <p class="vf9-card-desc">Tay nắm cửa thụt thò tự động tối ưu hệ số lực cản không khí và gia tăng vẻ tinh tế
            hiện đại.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 4. NỘI THẤT KHOANG LÁI VF 7 -->
<section class="vf9-section" id="noi-that">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">Nội thất tương lai</span>
      <h2 class="vf9-sec-title">Khoang Lái Hướng Về Người Lái & Cửa Sổ Trời Toàn Cảnh</h2>
      <p class="vf9-sec-desc">Màn hình cảm ứng trung tâm 12.9-inch quay nhẹ hướng về người lái, không gian rộng rãi nhờ
        chiều dài cơ sở 2.840 mm.</p>
    </div>

    <!-- Interior Hero Photo -->
    <div class="vf9-interior-hero" data-aos="fade-up">
      <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/vf7_65_vf7-noi-that-overview.webp'); ?>"
        alt="Nội thất khoang lái VinFast VF 7" class="vf9-interior-hero-img"
        onerror="this.src='<?php echo esc_url($uploads_url . '/official_vf7.webp'); ?>'">
      <div class="vf9-interior-overlay">
        <div>
          <h3 style="font-size: 2rem; font-weight: 900; margin-bottom: 12px;">Cửa Sổ Trời Toàn Cảnh Panorama</h3>
          <p style="max-width: 640px;">Cửa sổ trời kính cường lực chống tia UV mang lại khoang cabin thoáng đãng cùng
            dàn âm thanh 8 loa sống động.</p>
        </div>
      </div>
    </div>

    <!-- 3 Interior Detail Cards -->
    <div class="vf9-grid-3" style="margin-top: 36px;">
      <div class="vf9-card" data-aos="fade-up">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7-camera-360.png'); ?>" alt="Màn hình trung tâm hiển thị góc nhìn 360 độ"
          class="vf9-card-img">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Màn Hình Giải Trí 12.9 Inch</h3>
          <p class="vf9-card-desc">Giao diện tùy biến cao, tích hợp hiển thị góc nhìn 360 độ và trợ lý giọng nói thông
            minh ViVi.</p>
        </div>
      </div>

      <div class="vf9-card" data-aos="fade-up" data-aos-delay="100">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7-interior-cockpit.jpg'); ?>" alt="Ghế trước hai tông màu trong khoang lái VF 7"
          class="vf9-card-img">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Ghế Thể Thao Bọc Da 2 Tông Màu</h3>
          <p class="vf9-card-desc">Ghế lái chỉnh điện 8 hướng nhớ vị trí, tích hợp làm mát ghế nâng niu mọi chuyến đi
            xa.</p>
        </div>
      </div>

      <div class="vf9-card" data-aos="fade-up" data-aos-delay="200">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7-interior-dashboard.webp'); ?>"
          alt="Vô lăng, bảng táp-lô và kính lái VF 7" class="vf9-card-img">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Màn Hình Hiển Thị HUD Kính Lái</h3>
          <p class="vf9-card-desc">Chiếu trực tiếp tốc độ, biển báo và cảnh báo lái xe lên kính chắn gió giúp tập trung
            tối đa.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 5. HIỆU NĂNG VẬN HÀNH & TRẠM SẠC CHÍNH HÃNG -->
<section class="vf9-section vf9-section-alt" id="van-hanh">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">Hiệu năng xe thể thao</span>
      <h2 class="vf9-sec-title">Hiệu năng VF 7 Plus AWD</h2>
      <p class="vf9-sec-desc">Hai mô-tơ điện dẫn động 2 cầu, cho mô-men xoắn cực đại 500 Nm.</p>
    </div>

    <!-- Stats Box -->
    <div class="vf9-perf-stats-grid" data-aos="zoom-in">
      <div class="vf9-stat-box">
        <div class="vf9-stat-val"><?php echo esc_html($vf7_awd_power); ?></div>
        <div class="vf9-stat-lbl">Công suất tối đa (kW)</div>
      </div>
      <div class="vf9-stat-box">
        <div class="vf9-stat-val">500</div>
        <div class="vf9-stat-lbl">Mô-men xoắn (Nm)</div>
      </div>
      <div class="vf9-stat-box">
        <div class="vf9-stat-val"><?php echo esc_html($vf7_awd_battery); ?></div>
        <div class="vf9-stat-lbl">Dung lượng pin khả dụng (kWh)</div>
      </div>
      <div class="vf9-stat-box">
        <div class="vf9-stat-val"><?php echo esc_html($vf7_awd_range); ?></div>
        <div class="vf9-stat-lbl">Quãng đường (km, NEDC)</div>
      </div>
    </div>

    <!-- Charging Solutions Grid -->
    <div class="vf9-grid-3" style="margin-top: 48px;">
      <div class="vf9-card" data-aos="fade-up">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/vf7_69_vf7-lead-banner.webp'); ?>" alt="Trạm sạc V-GREEN VF 7"
          class="vf9-card-img">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Sạc nhanh DC</h3>
          <p class="vf9-card-desc">Công suất sạc DC tối đa <?php echo esc_html($vf7_dc_by_version); ?>.</p>
        </div>
      </div>

      <div class="vf9-card" data-aos="fade-up" data-aos-delay="100">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($vf7_assets_url . '/vf7_44_vf7-uu-diem-3.webp'); ?>" alt="VinFast VF 7 đang vận hành"
          class="vf9-card-img">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Hệ Dẫn Động 2 Cầu AWD</h3>
          <p class="vf9-card-desc">Bản Plus AWD dùng hai mô-tơ điện, truyền lực tới cả cầu trước và cầu sau.</p>
        </div>
      </div>

      <div class="vf9-card" data-aos="fade-up" data-aos-delay="200">
        <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/quang-duong.jpg'); ?>" alt="Tiết kiệm chi phí VF 7"
          class="vf9-card-img">
        <div class="vf9-card-body">
          <h3 class="vf9-card-title">Quãng đường mỗi lần sạc</h3>
          <p class="vf9-card-desc"><?php echo esc_html($vf7_range_by_version); ?>. Các giá trị đo theo NEDC.</p>
        </div>
      </div>
    </div>

  </div>
</section>

<!-- 6. AN TOÀN & TIỆN NGHI THÔNG MINH -->
<section class="vf9-section" id="an-toan">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">An toàn và tiện nghi</span>
      <h2 class="vf9-sec-title">Hệ thống trợ lái ADAS & trợ lý ViVi</h2>
      <p class="vf9-sec-desc">Các tính năng hỗ trợ người lái nâng cao bên dưới áp dụng cho VF 7 Plus. Trang bị và tính năng kích hoạt tùy phiên bản và phần mềm.</p>
    </div>

    <div class="vf9-tech-grid" data-aos="fade-up">
      <div class="vf9-tech-item">
        <div class="vf9-tech-icon">🚗</div>
        <div>
          <h4 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 6px;">Kiểm Soát Hành Trình Thích Ứng (ACC)</h4>
          <p style="font-size: 14px; color: #64748B;">Tự động điều chỉnh tốc độ duy trì khoảng cách an toàn với xe phía
            trước trên đường cao tốc.</p>
        </div>
      </div>

      <div class="vf9-tech-item">
        <div class="vf9-tech-icon">🔄</div>
        <div>
          <h4 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 6px;">Hỗ Trợ Chuyển Làn Đường Tự Động</h4>
          <p style="font-size: 14px; color: #64748B;">Hỗ trợ thao tác chuyển làn trong điều kiện hệ thống cho phép.</p>
        </div>
      </div>

      <div class="vf9-tech-item">
        <div class="vf9-tech-icon">🛑</div>
        <div>
          <h4 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 6px;">Cảnh Báo & Phanh Tự Động Khẩn Cấp</h4>
          <p style="font-size: 14px; color: #64748B;">Hỗ trợ cảnh báo va chạm và phanh khẩn cấp trong các tình huống hệ thống nhận diện được.</p>
        </div>
      </div>

      <div class="vf9-tech-item">
        <div class="vf9-tech-icon">🗣️</div>
        <div>
          <h4 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 6px;">Trợ lý ảo tiếng Việt ViVi</h4>
          <p style="font-size: 14px; color: #64748B;">Dùng giọng nói để điều khiển các chức năng được hỗ trợ trên xe.</p>
        </div>
      </div>
    </div>

    <!-- Banner Đặc Quyền Bảo Hành -->
    <div class="vf9-privilege-banner" data-aos="fade-up">
      <div>
        <span
          style="font-size: 12px; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; color: #60a5fa;">Đặc
          quyền sở hữu VinFast VF 7</span>
        <h3 class="vf9-privilege-title">Bảo Hành Chính Hãng 10 Năm</h3>
        <p style="color: rgba(255,255,255,0.8); margin-top: 12px; font-size: 15px;">Bảo hành xe mới và pin cao áp mua theo xe: 10 năm hoặc 200.000 km, tùy điều kiện nào đến trước, với mục đích sử dụng tiêu chuẩn.</p>
      </div>
      <div>
        <ul class="vf9-privilege-list">
          <li>Xe chạy dịch vụ thương mại: 3 năm hoặc 100.000 km</li>
          <li><a href="https://vinfastauto.com/vn_vi/cau-hoi-thuong-gap/cau-hoi-xe-o-to/san-pham/vf-7" style="color: inherit; text-decoration: underline;">Điều kiện bảo hành VinFast VF 7</a></li>
        </ul>
      </div>
    </div>

  </div>
</section>

<!-- 7. SO SÁNH CHI PHÍ NHIÊN LIỆU VF 7 VS XE ĐỘNG CƠ ĐỐT TRONG -->
<section id="so-sanh-chi-phi" style="background: #F8FAFC; padding: 80px 0;">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">Tiết kiệm vượt trội</span>
      <h2 class="vf9-sec-title">So Sánh Giữa Xe VinFast VF 7 Và Xe Động Cơ Đốt Trong</h2>
    </div>

    <div class="vf-calc-wrap" data-aos="fade-up" style="margin-top: 40px;">
      <div class="vf-calc-grid">

        <!-- LEFT: Input Form -->
        <div class="vf-calc-left">
          <p class="vf-calc-subtitle">Vui lòng nhập thông tin xe động cơ đốt trong cần so sánh:</p>

          <div class="vf-field-group">
            <span class="vf-field-label">Loại nhiên liệu sử dụng</span>
            <div class="vf-radio-group">
              <label>
                <input type="radio" name="vf7_fuel_type" id="vf7_fuel_xang" value="xang" checked>
                Xăng
              </label>
              <label>
                <input type="radio" name="vf7_fuel_type" id="vf7_fuel_dau" value="dau">
                Dầu
              </label>
            </div>
          </div>

          <p class="vf-field-note">Vui lòng nhập mức tiêu thụ nhiên liệu:</p>
          <div class="vf-field-group">
            <span class="vf-field-label">Mức tiêu thụ nhiên liệu/100km *</span>
            <div class="vf-input-unit" data-unit="lít">
              <input type="number" id="vf7_fuel_consumption" class="vf-number-input" value="9.5" min="1" max="30"
                step="0.1" placeholder="9.5">
            </div>
          </div>

          <p class="vf-field-note">Vui lòng nhập quãng đường di chuyển mỗi tháng:</p>
          <div class="vf-field-group">
            <span class="vf-field-label">Quãng đường di chuyển/tháng *</span>
            <div class="vf-input-unit" data-unit="km">
              <input type="number" id="vf7_distance_month" class="vf-number-input" value="1500" min="100" max="10000"
                step="50" placeholder="1500">
            </div>
          </div>

          <p class="vf-hint">(*) Nhập số, dùng dấu chấm "." cho phần thập phân (không dùng dấu phân cách hàng nghìn). Ví
            dụ: 9.5 lít; 1500 km.</p>

          <button class="vf-btn-compare" onclick="calcVF7Compare()">SO SÁNH</button>
        </div>

        <!-- RIGHT: Result Panel -->
        <div class="vf-calc-right">
          <div class="vf-result-header">
            <div class="vf-result-icon">🌿</div>
            <div class="vf-result-header-text">
              <h4>Lợi thế chi phí nhiên liệu của VF 7</h4>
              <p class="vf-result-placeholder" id="vf7_result_placeholder">(*) Chưa có dữ liệu so sánh. Vui lòng nhập
                thông tin!</p>
            </div>
            <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/cutout_vf7.png'); ?>" alt="VinFast VF 7"
              onerror="this.style.display='none'">
          </div>

          <div id="vf7_result_body" style="display:none;">
            <table class="vf-result-table">
              <tr>
                <td class="lbl">⚡ Chi phí điện VF 7 / tháng</td>
                <td class="vf-val" id="vf7_cost_month"></td>
              </tr>
              <tr>
                <td class="lbl" id="vf7_fuel_label_month">⛽ Chi phí xăng / tháng</td>
                <td class="gas-val" id="vf7_gas_cost_month"></td>
              </tr>
              <tr>
                <td class="lbl">⚡ Chi phí điện VF 7 / năm</td>
                <td class="vf-val" id="vf7_cost_year"></td>
              </tr>
              <tr>
                <td class="lbl" id="vf7_fuel_label_year">⛽ Chi phí xăng / năm</td>
                <td class="gas-val" id="vf7_gas_cost_year"></td>
              </tr>
            </table>

            <div class="vf-result-save">
              <div class="save-label">Bạn tiết kiệm được mỗi năm</div>
              <div class="save-amount" id="vf7_save_year"></div>
              <div class="save-period" id="vf7_save_note"></div>
            </div>

            <div class="vf-result-cta">
              <a href="<?php echo esc_url($test_drive_url); ?>" class="btn-laithu">Đăng ký lái thử</a>
              <a href="<?php echo esc_url($estimate_url); ?>" class="btn-dutoan">Dự toán trả góp</a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- 8. BẢNG THÔNG SỐ KỸ THUẬT VF 7 CHÍNH HÃNG -->
<section class="vf9-section vf9-section-alt" id="thong-so">
  <div class="container">
    <div class="vf9-sec-head" data-aos="fade-up">
      <span class="vf9-sec-label">Thông số chi tiết</span>
      <h2 class="vf9-sec-title">Thông Số Kỹ Thuật <span class="vf9-specs-model">VinFast VF 7</span></h2>
    </div>

    <div class="vf9-specs-tabs-nav">
      <button type="button" class="vf9-spec-tab-btn active" aria-pressed="true" aria-controls="vf7SpecTabKichThuoc" onclick="switchVF7SpecTab('kich-thuoc', this)">Kích Thước & Động Cơ</button>
      <button type="button" class="vf9-spec-tab-btn" aria-pressed="false" aria-controls="vf7SpecTabPinSac" onclick="switchVF7SpecTab('pin-sac', this)">Pin & Trạm Sạc</button>
      <button type="button" class="vf9-spec-tab-btn" aria-pressed="false" aria-controls="vf7SpecTabAnToan" onclick="switchVF7SpecTab('an-toan-tab', this)">An Toàn & Công Nghệ ADAS</button>
    </div>

    <div class="vf9-specs-table-wrap" data-aos="fade-up">
      <table class="vf9-specs-table" id="vf7SpecTabKichThuoc">
        <tr>
          <td>Dài × Rộng × Cao (mm)</td>
          <td>4.545 × 1.890 × 1.635,75</td>
        </tr>
        <tr>
          <td>Chiều dài cơ sở (mm)</td>
          <td>2.840 mm</td>
        </tr>
        <tr>
          <td>Số chỗ ngồi</td>
          <td><?php $vf7_seats_val = isset($vf7_shared_specs['seats']) ? trim((string) $vf7_shared_specs['seats']) : ''; echo esc_html($vf7_seats_val !== '' ? ($vf7_seats_val . ' chỗ') : ''); ?></td>
        </tr>
        <tr>
          <td>Động cơ điện</td>
          <td>1 mô-tơ (Eco, Plus) / 2 mô-tơ (Plus AWD)</td>
        </tr>
        <tr>
          <td>Công suất tối đa</td>
          <td><?php echo esc_html($vf7_power_by_version); ?></td>
        </tr>
        <tr>
          <td>Mô-men xoắn cực đại</td>
          <td>250 Nm (Eco) / 310 Nm (Plus) / 500 Nm (Plus AWD)</td>
        </tr>
      </table>

      <table class="vf9-specs-table" id="vf7SpecTabPinSac" style="display: none;">
        <tr>
          <td>Dung lượng pin khả dụng</td>
          <td><?php echo esc_html($vf7_battery_by_version); ?></td>
        </tr>
        <tr>
          <td>Quãng đường di chuyển (NEDC)</td>
          <td><?php echo esc_html($vf7_range_by_version); ?></td>
        </tr>
        <tr>
          <td>Thời gian sạc nhanh (10–70%)</td>
          <td><?php echo esc_html($vf7_fast_charge_by_version); ?></td>
        </tr>
        <tr>
          <td>Công suất sạc AC tối đa</td>
          <td><?php echo esc_html($vf7_ac_by_version); ?></td>
        </tr>
        <tr>
          <td>Công suất sạc DC tối đa</td>
          <td><?php echo esc_html($vf7_dc_by_version); ?></td>
        </tr>
      </table>

      <table class="vf9-specs-table" id="vf7SpecTabAnToan" style="display: none;">
        <tr>
          <td>Số túi khí</td>
          <td>4 (Eco) / 7 (Plus, Plus AWD) theo cấu hình công bố hiện hành</td>
        </tr>
        <tr>
          <td>Hệ thống trợ lái nâng cao ADAS</td>
          <td>Plus và Plus AWD: hỗ trợ chuyển làn, kiểm soát hành trình thích ứng và cảnh báo va chạm</td>
        </tr>
        <tr>
          <td>Hiển thị HUD kính lái</td>
          <td>Tùy chọn theo phiên bản</td>
        </tr>
        <tr>
          <td>Trợ lý ảo tiếng Việt ViVi</td>
          <td>Tính năng giọng nói tùy cấu hình</td>
        </tr>
      </table>
    </div>
    <p style="margin: 16px auto; max-width: 1000px;">Quãng đường và thời gian sạc thực tế phụ thuộc điều kiện sử dụng. Xem <a href="https://vinfastauto.com/vn_vi/dat-coc-xe-dien-vf7">thông số từng phiên bản do VinFast công bố</a>.</p>
    <div class="vf9-config-actions" style="flex-wrap: wrap; justify-content: center; margin-top: 24px;">
      <a href="<?php echo esc_url($estimate_url); ?>" class="vf-btn vf-btn-outline">Dự toán lăn bánh</a>
      <a href="<?php echo esc_url($test_drive_url); ?>" class="vf-btn vf-btn-primary">Đăng ký lái thử</a>
      <?php if ($brochure_url !== '') : ?>
        <a href="<?php echo $brochure_url; ?>" class="vf-btn vf-btn-outline">Tải brochure PDF</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Scripts cho VF 7 Template -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
  if (window.AOS) AOS.init({ duration: 800, once: true });

  // Giá & phiên bản được điều khiển động bởi vfvp_render_dynamic_variant_controls()

  // Đổi màu xe VF 7 Real-time Cutouts
  document.querySelectorAll('.vf9-color-dot').forEach(dot => {
    dot.addEventListener('click', function () {
      document.querySelectorAll('.vf9-color-dot').forEach(d => {
        d.classList.remove('active');
        d.setAttribute('aria-pressed', 'false');
      });
      this.classList.add('active');
      this.setAttribute('aria-pressed', 'true');

      const imgSrc = this.getAttribute('data-img');
      const colorName = this.getAttribute('data-color');
      const stageImg = document.getElementById('vf7CarStageImg');

      stageImg.classList.add('changing');
      setTimeout(() => {
        stageImg.src = imgSrc;
        stageImg.alt = 'VinFast VF 7 ' + colorName;
        stageImg.classList.remove('changing');
      }, 200);

      document.getElementById('vf7ColorLabel').textContent = 'Màu đang chọn: ' + colorName;
    });
  });


  // Tabs Thông số VF 7
  function switchVF7SpecTab(tabKey, btn) {
    btn.parentElement.querySelectorAll('.vf9-spec-tab-btn').forEach(button => {
      const selected = button === btn;
      button.classList.toggle('active', selected);
      button.setAttribute('aria-pressed', String(selected));
    });

    document.getElementById('vf7SpecTabKichThuoc').style.display = 'none';
    document.getElementById('vf7SpecTabPinSac').style.display = 'none';
    document.getElementById('vf7SpecTabAnToan').style.display = 'none';

    if (tabKey === 'kich-thuoc') document.getElementById('vf7SpecTabKichThuoc').style.display = 'table';
    if (tabKey === 'pin-sac') document.getElementById('vf7SpecTabPinSac').style.display = 'table';
    if (tabKey === 'an-toan-tab') document.getElementById('vf7SpecTabAnToan').style.display = 'table';
  }

  // So sánh chi phí nhiên liệu VF 7
  (function () {
    // VF 7: điện tiêu thụ 17.5 kWh/100km, giá điện 3.000 VNĐ/kWh
    var VF7_KWH_PER_100KM = 17.5;
    var VF7_ELEC_PRICE_PER_KWH = 3000;
    var VF7_XANG_PRICE = 24000;
    var VF7_DAU_PRICE = 21000;

    window.calcVF7Compare = function () {
      var fuelType = document.querySelector('input[name="vf7_fuel_type"]:checked').value;
      var consumption = parseFloat(document.getElementById('vf7_fuel_consumption').value);
      var distance = parseFloat(document.getElementById('vf7_distance_month').value);

      if (isNaN(consumption) || consumption <= 0 || isNaN(distance) || distance <= 0) {
        alert('Vui lòng nhập đầy đủ và hợp lệ mức tiêu thụ và quãng đường!');
        return;
      }

      var fuelPrice = fuelType === 'dau' ? VF7_DAU_PRICE : VF7_XANG_PRICE;
      var fuelLabel = fuelType === 'dau' ? 'Dầu' : 'Xăng';

      var elecCostMonth = (distance / 100) * VF7_KWH_PER_100KM * VF7_ELEC_PRICE_PER_KWH;
      var elecCostYear = elecCostMonth * 12;
      var gasCostMonth = (distance / 100) * consumption * fuelPrice;
      var gasCostYear = gasCostMonth * 12;
      var saveYear = gasCostYear - elecCostYear;

      document.getElementById('vf7_result_placeholder').style.display = 'none';
      document.getElementById('vf7_result_body').style.display = 'block';

      document.getElementById('vf7_cost_month').textContent = formatVND(elecCostMonth) + ' VNĐ';
      document.getElementById('vf7_gas_cost_month').textContent = formatVND(gasCostMonth) + ' VNĐ';
      document.getElementById('vf7_cost_year').textContent = formatVND(elecCostYear) + ' VNĐ';
      document.getElementById('vf7_gas_cost_year').textContent = formatVND(gasCostYear) + ' VNĐ';
      document.getElementById('vf7_fuel_label_month').textContent = '⛽ Chi phí ' + fuelLabel.toLowerCase() + ' / tháng';
      document.getElementById('vf7_fuel_label_year').textContent = '⛽ Chi phí ' + fuelLabel.toLowerCase() + ' / năm';
      document.getElementById('vf7_save_year').textContent = formatVND(saveYear) + ' VNĐ';
      document.getElementById('vf7_save_note').textContent = 'Dựa trên ' + Math.round(distance).toLocaleString('vi-VN') + ' km/tháng với ' + consumption + ' lít ' + fuelLabel.toLowerCase() + '/100km';
    };

    function formatVND(num) {
      return Math.round(num).toLocaleString('vi-VN');
    }
  })();

  function goToDepositPage(slug) {
    var colorEl = document.querySelector('[id$="ColorLabel"], [id$="color-label"], .vf-selected-color, .vf9-selected-color-label');
    var color = '';
    if (colorEl) {
      color = colorEl.textContent.replace(/^[^:]*:\s*/, '').trim();
    }
    if (typeof vfOpenQuoteModal === 'function') { vfOpenQuoteModal('VinFast VF 7'); return; }
    var url = '<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>?car=' + encodeURIComponent(slug);
    if (color) url += '&color=' + encodeURIComponent(color);
    window.location.href = url;
  }
</script>

<?php get_footer(); ?>
