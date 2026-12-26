<?php
/**
 * Template Name: Dự toán chi phí lăn bánh
 */
defined('ABSPATH') || exit;
$dealer_profile = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/inc/dealer-profile.php';
$fee_policy = require __DIR__ . '/inc/cost-estimate-policy.php';
$fee_labels = [
    'giaxe'    => 'Giá niêm yết xe',
    'truocba'  => 'Lệ phí trước bạ lần đầu',
    'bienso'   => 'Lệ phí cấp đăng ký và biển số',
    'dangkiem' => 'Hồ sơ miễn kiểm định lần đầu và giấy chứng nhận',
    'duongbo'  => 'Phí sử dụng đường bộ (12 tháng)',
    'tnds'     => 'Bảo hiểm TNDS bắt buộc (12 tháng)',
];
$fee_note = 'Dự toán cho xe mới đăng ký lần đầu tại Việt Nam. Mức khu vực I áp dụng cho Hà Nội và TP. Hồ Chí Minh, trừ đặc khu. Bảo hiểm tính theo xe chở người không kinh doanh vận tải hoặc xe tải nhẹ theo mẫu đã chọn.';
$loan_note = 'Lịch trả góp mang tính tham khảo. Lãi suất và số tiền thực trả phụ thuộc chính sách của ngân hàng tại thời điểm vay.';

$collection_groups = vf_catalogue_group_choices()['collection_group'];
$estimate_cars = [];
foreach (VF_Vehicle_Repository::get_all_cars() as $slug => $car) {
    if (($car['status'] ?? '') === 'BLOCKED') {
        continue;
    }

    $key = $car['legacy_key'] ?? (empty($car['post_id']) ? $slug : 'product-' . $car['post_id']);
    $offers = VF_Vehicle_Repository::get_public_price_options_for_car($car);
    $estimate_cars[$key] = [
        'slug' => $slug,
        'name' => sanitize_text_field(wp_specialchars_decode($car['name'], ENT_QUOTES)),
        'image' => esc_url_raw($car['image'] ?? '', ['http', 'https']),
        'collection_group' => $car['collection_group'] ?? 'personal',
        'fee_group' => $car['fee_group'] ?? 'unassigned',
        'versions' => array_map(static function ($offer) {
            $offer['name'] = wp_specialchars_decode($offer['name'], ENT_QUOTES);
            return $offer;
        }, $offers),
    ];
}
$default_model = isset($estimate_cars['vf5']) ? 'vf5' : array_key_first($estimate_cars);

get_header();
?>

<style>
/* ============================================================
   DỰ TOÁN CHI PHÍ LĂN BÁNH & TRẢ GÓP VINFAST
   ============================================================ */
#vf-print-container,
#vf-print-unavailable {
  display: none;
}

#tra-gop {
  scroll-margin-top: 110px;
}

@media print {
  /* Ẩn toàn bộ giao diện Web, sticky bar, mobile bar khi in PDF */
  #wpadminbar, #menuFixed, .sticky-mobile-bar, .floating-hotline-zalo,
  #header, #footer, header, footer, .vf-calc-page, .vf-quick-action-bar, .vf-quick-bar, .vf-sticky-bar-mobile, .vf-mobile-bar, .vf-sticky-bar, .vf-sticky-item, .vf-footer-bottom, #modal-laythu, .floating-sidebar, .scroll-to-top, .vf-back-to-top, .vf-btn, div[class*="vf-mobile"], div[class*="sticky"] {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    height: 0 !important;
    width: 0 !important;
    position: absolute !important;
    overflow: hidden !important;
    top: -9999px !important;
  }

  html, body {
    background: #ffffff !important;
  }

  body {
    margin: 0 !important;
    padding: 0 !important;
    font-family: 'Plus Jakarta Sans', 'Inter', sans-serif !important;
    color: #1e293b !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  #vf-print-container:not([hidden]),
  #vf-print-unavailable:not([hidden]) {
    display: block !important;
    width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
  }

  .vf-print-header {
    text-align: center;
    border-bottom: 3px double #2563eb;
    padding-bottom: 12px;
    margin-bottom: 16px;
  }

  .vf-print-logo-title {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    font-size: 18px;
    font-weight: 800;
    color: #2563eb;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
  }

  .vf-print-doc-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    text-transform: uppercase;
    margin-bottom: 6px;
  }

  .vf-print-meta {
    font-size: 11px;
    color: #475569;
  }

  .vf-print-section-title {
    font-size: 12px;
    font-weight: 800;
    color: #0f172a;
    text-transform: uppercase;
    background: #f1f5f9;
    padding: 6px 10px;
    border-left: 4px solid #2563eb;
    margin: 14px 0 8px 0;
    page-break-after: avoid;
  }

  .vf-print-grid-2 {
    display: flex !important;
    gap: 20px;
    align-items: center;
    margin-bottom: 12px;
  }

  .vf-print-car-info {
    flex: 1;
  }

  .vf-print-car-img-box {
    width: 180px;
    text-align: center;
  }

  .vf-print-car-img-box img {
    max-width: 100%;
    max-height: 110px;
    object-fit: contain;
  }

  .vf-print-table-info {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
    margin-bottom: 8px;
  }

  .vf-print-table-info td {
    padding: 4px 8px;
    border-bottom: 1px solid #e2e8f0;
  }

  .vf-print-table-info td.label {
    font-weight: 700;
    color: #475569;
    width: 42%;
  }

  .vf-print-table-info td.val {
    font-weight: 700;
    color: #0f172a;
  }

  .vf-print-table-fees {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
    margin-bottom: 12px;
  }

  .vf-print-table-fees th, .vf-print-table-fees td {
    padding: 5px 8px;
    border: 1px solid #cbd5e1;
  }

  .vf-print-table-fees th {
    background: #f8fafc !important;
    font-weight: 800;
    text-transform: uppercase;
    font-size: 10px;
    color: #334155;
  }

  .vf-print-table-fees tr.total-row td {
    background: #eff6ff !important;
    font-weight: 800;
    color: #2563eb;
    font-size: 12px;
  }

  .vf-print-loan-summary {
    display: grid !important;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 12px;
    page-break-inside: avoid;
  }

  .vf-print-loan-box {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 8px 10px;
    background: #f8fafc !important;
    text-align: center;
  }

  .vf-print-loan-lbl {
    font-size: 10px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
  }

  .vf-print-loan-val {
    font-size: 12px;
    font-weight: 800;
    color: #2563eb;
    margin-top: 2px;
  }

  .vf-print-schedule-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
    margin-bottom: 12px;
  }

  .vf-print-schedule-table th, .vf-print-schedule-table td {
    padding: 4px 6px;
    border: 1px solid #cbd5e1;
    text-align: left;
  }

  .vf-print-schedule-table th {
    background: #f1f5f9 !important;
    font-weight: 700;
  }

  .vf-print-schedule-table thead {
    display: table-header-group;
  }

  .vf-print-schedule-table tr {
    break-inside: avoid;
  }

  .vf-print-signatures {
    display: flex !important;
    justify-content: space-between;
    margin-top: 24px;
    page-break-inside: avoid;
  }

  .vf-print-sig-box {
    text-align: center;
    width: 45%;
  }

  .vf-print-sig-title {
    font-weight: 800;
    font-size: 11px;
    color: #0f172a;
    text-transform: uppercase;
  }

  .vf-print-sig-sub {
    font-size: 9px;
    color: #64748b;
    font-style: italic;
    margin-top: 2px;
  }

  .vf-print-sig-space {
    height: 50px;
  }

  .vf-print-sec4-wrap {
    page-break-before: always !important;
    break-before: page !important;
  }

  .vf-print-note {
    font-size: 9px;
    color: #64748b;
    font-style: italic;
    margin-top: 12px;
    border-top: 1px dashed #cbd5e1;
    padding-top: 6px;
    page-break-inside: avoid;
  }

  @page {
    size: A4 portrait;
    margin: 8mm 10mm;
  }
}

.vf-calc-page {
  font-family: var(--vf-font, 'Plus Jakarta Sans', 'Inter', sans-serif) !important;
  background-color: #F8FAFC !important;
  padding: 40px 0 80px !important;
  color: #1E293B !important;
}

.vf-calc-page * {
  box-sizing: border-box;
  font-family: inherit;
}

/* Header Section */
.vf-calc-header {
  text-align: center;
  max-width: 800px;
  margin: 0 auto 40px;
  padding: 0 20px;
}

.vf-calc-title {
  font-size: 2.4rem;
  font-weight: 800;
  color: #0F172A;
  margin: 0 0 16px;
  line-height: 1.25;
  letter-spacing: -0.5px;
}

/* Main Layout Grid */
.vf-calc-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 32px;
  align-items: start;
}

@media (max-width: 991px) {
  .vf-calc-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

/* Form Card */
.vf-calc-card {
  background: #FFFFFF;
  border-radius: 16px;
  padding: 32px;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
  border: 1px solid #E2E8F0;
}

.vf-calc-step-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #0F172A;
  margin: 0 0 20px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding-bottom: 12px;
  border-bottom: 2px solid #F1F5F9;
}

.vf-calc-step-num {
  background: #2563EB;
  color: #FFFFFF;
  flex: 0 0 28px;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  font-weight: 800;
}

/* Form Controls */
.vf-calc-form-group {
  min-width: 0;
  margin-bottom: 24px;
}

fieldset.vf-calc-form-group {
  margin-inline: 0;
  padding: 0;
  border: 0;
}

.vf-calc-label {
  display: block;
  font-size: 14px;
  font-weight: 700;
  color: #334155;
  margin-bottom: 8px;
}

.vf-calc-select,
.vf-calc-input {
  width: 100%;
  min-width: 0;
  max-width: 100%;
  height: 48px;
  padding: 0 16px;
  font-size: 15px;
  font-weight: 600;
  color: #0F172A;
  background-color: #F8FAFC;
  border: 1.5px solid #CBD5E1;
  border-radius: 8px;
  outline: none;
  transition: all 0.2s ease;
}

.vf-calc-select {
  padding-right: 32px;
  text-overflow: ellipsis;
}

.vf-calc-select:focus,
.vf-calc-input:focus {
  border-color: #2563EB;
  background-color: #FFFFFF;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

#vf-downpayment {
  width: 100%;
  min-height: 36px;
  margin: 0;
  accent-color: #2563eb;
}

.vf-calc-range-heading {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 8px;
}

#vf-downpayment-value {
  flex-shrink: 0;
  color: #2563eb;
  font-weight: 800;
}

.vf-calc-help {
  font-size: 13px;
  color: #475569;
  margin-bottom: 12px;
}

.vf-calc-pill input:focus-visible + label {
  outline: 2px solid #2563eb;
  outline-offset: 2px;
}

/* Radio Toggle Pills */
.vf-calc-pill-group {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.vf-calc-pill-3 {
  grid-template-columns: repeat(3, 1fr);
}

.vf-calc-pill {
  display: grid;
  min-width: 0;
  position: relative;
}

.vf-calc-pill input[type="radio"] {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
  margin: 0;
}

.vf-calc-pill input[type="radio"] + label {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 44px;
  margin: 0;
  background-color: #F1F5F9;
  color: #475569;
  border: 1.5px solid #E2E8F0;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
  text-align: center;
  padding: 8px;
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.vf-calc-pill input[type="radio"]:checked + label {
  background-color: #EFF6FF;
  color: #2563EB;
  border-color: #2563EB;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
}

/* Car Preview Box */
.vf-calc-car-preview {
  text-align: center;
  padding: 20px;
  background: #F8FAFC;
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px dashed #CBD5E1;
}

.vf-calc-car-img {
  max-height: 180px;
  max-width: 100%;
  width: auto;
  object-fit: contain;
  margin: 0 auto 12px;
  filter: drop-shadow(0 10px 15px rgba(0,0,0,0.1));
  transition: transform 0.3s ease;
}

.vf-calc-car-img:hover {
  transform: scale(1.03);
}

.vf-calc-car-name {
  font-size: 1.25rem;
  font-weight: 800;
  color: #0F172A;
  margin: 0 0 4px;
}

.vf-calc-car-price-tag {
  font-size: 1.35rem;
  font-weight: 800;
  color: #2563EB;
}

/* Result Box Sticky Right */
.vf-calc-result-card {
  position: sticky;
  top: 100px;
  background: #FFFFFF;
  border-radius: 16px;
  padding: 32px;
  box-shadow: 0 12px 36px rgba(15, 23, 42, 0.08);
  border: 2px solid #2563EB;
}

.vf-calc-total-banner {
  background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
  border-radius: 12px;
  padding: 24px;
  color: #FFFFFF;
  text-align: center;
  margin-bottom: 24px;
  box-shadow: 0 8px 24px rgba(37, 99, 235, 0.3);
}

.vf-calc-total-label {
  font-size: 13px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  opacity: 0.9;
  margin-bottom: 4px;
}

.vf-calc-total-val {
  font-size: 2.2rem;
  font-weight: 800;
  letter-spacing: -0.5px;
}

/* Summary Grid Breakdown */
.vf-calc-summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 24px;
}

.vf-calc-sum-box {
  background: #F8FAFC;
  padding: 14px 16px;
  border-radius: 10px;
  border: 1px solid #E2E8F0;
}

.vf-calc-sum-lbl {
  font-size: 12px;
  font-weight: 700;
  color: #64748B;
  text-transform: uppercase;
  margin-bottom: 4px;
}

.vf-calc-sum-num {
  font-size: 1.1rem;
  font-weight: 800;
  color: #0F172A;
}

.vf-calc-sum-num.highlight {
  color: #2563EB;
}

/* Fee Breakdown List */
.vf-calc-fee-list {
  list-style: none;
  padding: 0;
  margin: 0 0 28px;
}

.vf-calc-fee-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 0;
  border-bottom: 1px dashed #E2E8F0;
  font-size: 14px;
}

.vf-calc-fee-item:last-child {
  border-bottom: none;
}

.vf-calc-fee-name {
  color: #475569;
  font-weight: 600;
}

.vf-calc-fee-val {
  font-weight: 700;
  color: #0F172A;
  text-align: right;
}

.vf-calc-fee-val.free {
  color: #16A34A;
  background: #DCFCE7;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 12px;
}

/* CTA Buttons */
.vf-calc-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.vf-calc-actions .vf-btn {
  width: 100% !important;
}

/* Schedule Table Section */
.vf-calc-table-wrap {
  margin-top: 40px;
  background: #FFFFFF;
  border-radius: 16px;
  padding: 32px;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
  border: 1px solid #E2E8F0;
}

.vf-calc-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
  font-size: 14px;
}

.vf-calc-table th {
  background-color: #F8FAFC;
  color: #475569;
  font-weight: 700;
  text-transform: uppercase;
  font-size: 12px;
  letter-spacing: 0.5px;
  padding: 14px;
  text-align: left;
  border-bottom: 2px solid #E2E8F0;
}

.vf-calc-table td {
  padding: 14px;
  border-bottom: 1px solid #F1F5F9;
  color: #1E293B;
  font-weight: 600;
}

.vf-calc-table tr:hover td {
  background-color: #F8FAFC;
}

.vf-calc-table-hint {
  display: none;
}

/* Mobile Responsive */
@media screen and (max-width: 768px) {
  .vf-calc-title {
    font-size: clamp(1.45rem, 6vw, 1.75rem);
    text-wrap: balance;
  }
  .vf-calc-total-val {
    font-size: clamp(1.4rem, 6.5vw, 2rem);
    overflow-wrap: anywhere;
  }
  .vf-calc-card,
  .vf-calc-result-card,
  .vf-calc-table-wrap {
    padding: clamp(16px, 5vw, 20px);
    border-radius: 12px;
  }
  .vf-calc-step-title {
    font-size: 1.0625rem;
    line-height: 1.35;
  }
  .vf-calc-select,
  .vf-calc-input {
    font-size: 16px;
  }
  .vf-calc-result-card {
    position: static;
  }
  .vf-calc-pill-3 {
    grid-template-columns: 1fr;
  }
  .vf-calc-summary-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .vf-calc-fee-item {
    align-items: flex-start;
  }
  .vf-calc-fee-name,
  .vf-calc-fee-val {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  .vf-calc-fee-val {
    flex: 0 0 44%;
  }
  .vf-calc-actions .vf-btn {
    /* The theme fixes button height and prevents wrapping. */
    height: auto !important;
    min-height: 44px;
    padding: 8px 10px !important;
    line-height: 1.35 !important;
    white-space: normal !important;
    text-align: center;
  }
  .vf-calc-table-scroll {
    overflow-x: auto;
  }
  .vf-calc-table {
    min-width: 600px;
  }
}

@media screen and (max-width: 640px) {
  .vf-calc-table-hint {
    display: block;
    margin-bottom: 0;
  }
}
</style>

<div class="vf-calc-page">
  <div class="container">
    
    <!-- Header -->
    <div class="vf-calc-header">
      <h1 class="vf-calc-title">Dự Toán Chi Phí Lăn Bánh & Trả Góp Xe VinFast</h1>
    </div>

    <!-- Calculator Grid -->
    <div class="vf-calc-grid">
      
      <!-- Left Column: Options Form -->
      <div class="vf-calc-card">
        
        <!-- Step 1 -->
        <div class="vf-calc-step-title">
          <span class="vf-calc-step-num">1</span>
          <span>Chọn Dòng Xe & Phiên Bản VinFast</span>
        </div>

        <div class="vf-calc-form-group">
          <label class="vf-calc-label" for="vf-select-model">Dòng xe VinFast:</label>
          <select id="vf-select-model" class="vf-calc-select" <?php disabled(!$estimate_cars); ?>>
            <?php foreach ($collection_groups as $group => $label) :
                $group_cars = array_filter($estimate_cars, static fn($car) => $car['collection_group'] === $group);
                if (!$group_cars) {
                    continue;
                }
                ?>
                <optgroup label="<?php echo esc_attr($label); ?>">
                  <?php foreach ($group_cars as $key => $car) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($key, $default_model); ?>><?php echo esc_html($car['name']); ?></option>
                  <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
            <?php if (!$estimate_cars) : ?>
              <option value="">Danh mục xe đang cập nhật</option>
            <?php endif; ?>
          </select>
        </div>

        <div class="vf-calc-form-group">
          <label class="vf-calc-label" for="vf-select-version">Phiên bản xe:</label>
          <select id="vf-select-version" class="vf-calc-select">
            <!-- Dynamically populated -->
          </select>
        </div>

        <!-- Car Live Preview -->
        <div class="vf-calc-car-preview">
          <img id="vf-preview-img" alt="" class="vf-calc-car-img" hidden>
          <div id="vf-preview-name" class="vf-calc-car-name"><?php echo esc_html($estimate_cars[$default_model]['name'] ?? 'Danh mục xe đang cập nhật'); ?></div>
          <div id="vf-preview-price" class="vf-calc-car-price-tag">—</div>
        </div>

        <!-- Step 2 -->
        <div class="vf-calc-step-title">
          <span class="vf-calc-step-num">2</span>
          <span>Địa Phương Đăng Ký & Chủ Xe</span>
        </div>

        <fieldset class="vf-calc-form-group">
          <legend class="vf-calc-label">Tỉnh / Thành phố đăng ký biển số</legend>
          <div class="vf-calc-pill-group">
            <div class="vf-calc-pill">
              <input type="radio" id="province-phutho" name="province" value="tinh" checked>
              <label for="province-phutho">Phú Thọ / Khu vực II</label>
            </div>
            <div class="vf-calc-pill">
              <input type="radio" id="province-hanoi" name="province" value="hanoi">
              <label for="province-hanoi">Hà Nội / TP.HCM (Khu vực I)</label>
            </div>
          </div>
        </fieldset>

        <fieldset class="vf-calc-form-group">
          <legend class="vf-calc-label">Đối tượng đứng tên xe</legend>
          <div class="vf-calc-pill-group">
            <div class="vf-calc-pill">
              <input type="radio" id="owner-personal" name="owner" value="canhan" checked>
              <label for="owner-personal">Cá nhân / Hộ kinh doanh</label>
            </div>
            <div class="vf-calc-pill">
              <input type="radio" id="owner-company" name="owner" value="doanhnghiep">
              <label for="owner-company">Tổ chức / Doanh nghiệp</label>
            </div>
          </div>
        </fieldset>

        <!-- Step 3 -->
        <div class="vf-calc-step-title" id="tra-gop">
          <span class="vf-calc-step-num">3</span>
          <span>Cấu Hình Vay Trả Góp Ngân Hàng</span>
        </div>

        <div class="vf-calc-form-group">
          <div class="vf-calc-range-heading">
            <label class="vf-calc-label" for="vf-downpayment">Trả trước (% giá xe)</label>
            <output id="vf-downpayment-value" for="vf-downpayment">20%</output>
          </div>
          <input type="range" id="vf-downpayment" name="downpayment" min="20" max="80" step="1" value="20">
        </div>

        <div class="vf-calc-form-group">
          <label class="vf-calc-label" for="vf-select-tenure">Thời gian vay ngân hàng:</label>
          <select id="vf-select-tenure" class="vf-calc-select">
            <option value="12">1 năm (12 tháng)</option>
            <option value="24">2 năm (24 tháng)</option>
            <option value="36">3 năm (36 tháng)</option>
            <option value="48">4 năm (48 tháng)</option>
            <option value="60" selected>5 năm (60 tháng)</option>
            <option value="72">6 năm (72 tháng)</option>
            <option value="84">7 năm (84 tháng)</option>
            <option value="96">8 năm (96 tháng)</option>
          </select>
        </div>

        <div class="vf-calc-form-group">
          <label class="vf-calc-label" for="vf-input-interest">Lãi suất giả định (%/năm)</label>
          <input type="number" id="vf-input-interest" class="vf-calc-input" value="7.5" step="0.1" min="0" max="20" required aria-describedby="vf-interest-help">
          <p id="vf-interest-help" class="vf-calc-help" aria-live="polite">Nhập từ 0% đến 20%/năm, theo bước 0,1%.</p>
        </div>

      </div>

      <!-- Right Column: Results sticky -->
      <div>
        <div class="vf-calc-result-card">

          <!-- Banner Total -->
          <div class="vf-calc-total-banner">
            <div class="vf-calc-total-label">Tổng Chi Phí Lăn Bánh Tạm Tính</div>
            <div id="vf-res-lanbanh" class="vf-calc-total-val">—</div>
          </div>

          <!-- Quick Summary Grid -->
          <div class="vf-calc-summary-grid">
            <div class="vf-calc-sum-box">
              <div class="vf-calc-sum-lbl">Trả trước lăn bánh</div>
              <div id="vf-res-tratruoc" class="vf-calc-sum-num highlight">—</div>
            </div>
            <div class="vf-calc-sum-box">
              <div class="vf-calc-sum-lbl">Vay ngân hàng</div>
              <div id="vf-res-sotienvay" class="vf-calc-sum-num">—</div>
            </div>
            <div class="vf-calc-sum-box" style="grid-column: 1 / -1;">
              <div class="vf-calc-sum-lbl">Trả góp tháng đầu tiên (Gốc + Lãi)</div>
              <div id="vf-res-thangdau" class="vf-calc-sum-num highlight" style="font-size: 1.35rem; color: #2563EB;">—</div>
            </div>
          </div>

          <!-- Detailed Fee Table -->
          <div style="font-weight: 800; font-size: 1rem; color: #0F172A; margin-bottom: 12px;">Chi Tiết Các Khoản Phí Lăn Bánh:</div>
          <ul class="vf-calc-fee-list">
            <?php foreach ($fee_labels as $field => $label) : ?>
              <li class="vf-calc-fee-item">
                <span class="vf-calc-fee-name"><?php echo esc_html($label); ?></span>
                <span id="vf-fee-<?php echo esc_attr($field); ?>" class="vf-calc-fee-val">—</span>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="vf-calc-help"><?php echo esc_html($fee_note); ?></p>

          <!-- Action Buttons -->
          <div class="vf-calc-actions">
            <button type="button" class="vf-btn vf-btn-primary" onclick="vfOpenModal('tu-van')" style="grid-column: span 2;">
              NHẬN BÁO GIÁ LĂN BÁNH CHI TIẾT
            </button>
            <button type="button" id="vf-export-csv" class="vf-btn vf-btn-outline" onclick="vfExportExcel()" style="display:none !important; background:#16a34a; color:#fff; border-color:#16a34a;" disabled aria-hidden="true" hidden>
              TẢI CSV
            </button>
            <button type="button" id="vf-export-pdf" class="vf-btn vf-btn-outline" onclick="vfExportPDF()" style="grid-column: span 2; background:#0284c7; color:#fff; border-color:#0284c7;" disabled>
              TẢI PDF
            </button>
            <button type="button" class="vf-btn vf-btn-outline" onclick="vfOpenModal('lai-thu')" style="grid-column: span 2;">
              ĐĂNG KÝ LÁI THỬ
            </button>
          </div>

        </div>
      </div>

    </div>

    <!-- Monthly Payment Schedule Table -->
    <div id="vf-schedule" class="vf-calc-table-wrap" hidden>
      <h2 id="vf-schedule-title" style="font-size: 1.3rem; font-weight: 800; color: #0F172A; margin: 0 0 8px;">
        Bảng Lịch Trả Góp Dự Kiến (Dư Nợ Giảm Dần)
      </h2>
      <p style="color: #64748B; font-size: 0.95rem; margin: 0 0 20px;">
        <?php echo esc_html($loan_note); ?>
      </p>

      <p id="vf-schedule-hint" class="vf-calc-help vf-calc-table-hint">Cuộn ngang để xem các cột còn lại.</p>
      <div class="vf-calc-table-scroll" tabindex="0" role="region" aria-labelledby="vf-schedule-title" aria-describedby="vf-schedule-hint">
        <table class="vf-calc-table">
          <thead>
            <tr>
              <th scope="col">Kỳ vay</th>
              <th scope="col">Tiền gốc</th>
              <th scope="col">Tiền lãi</th>
              <th scope="col">Tổng trả</th>
              <th scope="col">Dư nợ còn lại</th>
            </tr>
          </thead>
          <tbody id="vf-schedule-tbody">
            <!-- Dynamically generated rows -->
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- ============================================================
     BẢNG DỰ TOÁN IN PDF DÀNH CHO KHÁCH HÀNG
     ============================================================ -->
<div id="vf-print-container" hidden>
  <!-- Header Banner -->
  <div class="vf-print-header">
    <div class="vf-print-logo-title">
      <?php get_template_part('template-parts/dealer-mark'); ?>
      <span><?php echo esc_html($dealer_profile['name']); ?></span>
    </div>
    <div class="vf-print-doc-title">BẢNG DỰ TOÁN CHI PHÍ LĂN BÁNH & VAY TRẢ GÓP KHÁCH HÀNG</div>
    <div class="vf-print-meta">
      Hotline <strong><?php echo esc_html($dealer_profile['phone']); ?></strong> · <?php echo esc_html($dealer_profile['address']); ?> · Ngày lập <span id="vf-print-date"><?php echo esc_html(wp_date('d/m/Y', null, new DateTimeZone('Asia/Ho_Chi_Minh'))); ?></span>
    </div>
  </div>

  <!-- Section 1: Thông tin xe & Cấu hình -->
  <div class="vf-print-section-title">1. THÔNG TIN XE & CẤU HÌNH DỰ TOÁN</div>
  <div class="vf-print-grid-2">
    <div class="vf-print-car-info">
      <table class="vf-print-table-info">
        <tr>
          <td class="label">Dòng xe chọn:</td>
          <td class="val" id="vf-print-car-name"></td>
        </tr>
        <tr>
          <td class="label">Phiên bản xe:</td>
          <td class="val" id="vf-print-version-name"></td>
        </tr>
        <tr>
          <td class="label">Giá niêm yết:</td>
          <td class="val" id="vf-print-car-price" style="color:#2563eb;"></td>
        </tr>
        <tr>
          <td class="label">Khu vực đăng ký:</td>
          <td class="val" id="vf-print-province"></td>
        </tr>
        <tr>
          <td class="label">Chủ xe đứng tên:</td>
          <td class="val" id="vf-print-owner"></td>
        </tr>
        <tr>
          <td class="label">Tỷ lệ trả trước xe:</td>
          <td class="val" id="vf-print-downpayment-pct"></td>
        </tr>
        <tr>
          <td class="label">Thời hạn vay:</td>
          <td class="val" id="vf-print-tenure"></td>
        </tr>
        <tr>
          <td class="label">Lãi suất giả định:</td>
          <td class="val" id="vf-print-interest"></td>
        </tr>
      </table>
    </div>
    <div class="vf-print-car-img-box">
      <img id="vf-print-car-img" alt="VinFast Car">
      <div style="font-weight:700; font-size:10px; color:#334155; margin-top:4px;" id="vf-print-car-badge"></div>
    </div>
  </div>

  <!-- Section 2: Chi tiết phí lăn bánh -->
  <div class="vf-print-section-title">2. CHI TIẾT CÁC KHOẢN PHÍ LĂN BÁNH TẠM TÍNH</div>
  <table class="vf-print-table-fees">
    <thead>
      <tr>
        <th style="width: 60%;">Khoản Phí / Chi Phí</th>
        <th style="width: 40%; text-align: right;">Số Tiền (VNĐ)</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($fee_labels as $field => $label) : ?>
        <tr>
          <td><?php echo esc_html($label); ?></td>
          <td style="text-align: right; font-weight: 700;" id="vf-print-fee-<?php echo esc_attr($field); ?>"></td>
        </tr>
      <?php endforeach; ?>
      <tr class="total-row">
        <td>TỔNG CHI PHÍ LĂN BÁNH TẠM TÍNH:</td>
        <td style="text-align: right; font-size: 13px;" id="vf-print-total-lanbanh"></td>
      </tr>
    </tbody>
  </table>
  <p class="vf-print-note"><?php echo esc_html($fee_note); ?></p>

  <!-- Section 3: Phương án tài chính trả góp -->
  <div class="vf-print-section-title">3. PHƯƠNG ÁN TÀI CHÍNH & VAY NGÂN HÀNG</div>
  <div class="vf-print-loan-summary">
    <div class="vf-print-loan-box">
      <div class="vf-print-loan-lbl">Tổng trả trước nhận xe</div>
      <div class="vf-print-loan-val" id="vf-print-tratruoc"></div>
      <div style="font-size:9px; color:#64748b; margin-top:2px;">(Trả trước xe + Phí lăn bánh)</div>
    </div>
    <div class="vf-print-loan-box">
      <div class="vf-print-loan-lbl">Số tiền vay ngân hàng</div>
      <div class="vf-print-loan-val" style="color:#0f172a;" id="vf-print-sotienvay"></div>
      <div style="font-size:9px; color:#64748b; margin-top:2px;" id="vf-print-vay-pct-sub"></div>
    </div>
    <div class="vf-print-loan-box">
      <div class="vf-print-loan-lbl">Trả góp tháng 1 (Gốc + Lãi)</div>
      <div class="vf-print-loan-val" style="color:#16a34a;" id="vf-print-thangdau"></div>
      <div style="font-size:9px; color:#64748b; margin-top:2px;">(Dư nợ giảm dần)</div>
    </div>
  </div>

  <p class="vf-print-note"><?php echo esc_html($loan_note); ?></p>
  <div class="vf-print-signatures">
    <div class="vf-print-sig-box">
      <div class="vf-print-sig-title">KHÁCH HÀNG</div>
      <div class="vf-print-sig-sub">(Ký & ghi rõ họ tên)</div>
      <div class="vf-print-sig-space"></div>
    </div>
    <div class="vf-print-sig-box">
      <div class="vf-print-sig-title"><?php echo esc_html($dealer_profile['name']); ?></div>
      <div class="vf-print-sig-sub">(Tư vấn bán hàng ký xác nhận)</div>
      <div class="vf-print-sig-space"></div>
    </div>
  </div>

  <!-- Lịch trả góp bắt đầu ở trang 2 và tiếp tục theo số kỳ vay. -->
  <div class="vf-print-sec4-wrap">
    <div class="vf-print-section-title">4. LỊCH TRẢ GÓP DỰ KIẾN (DƯ NỢ GIẢM DẦN)</div>
    <table class="vf-print-schedule-table">
      <thead>
        <tr>
          <th scope="col">Kỳ vay</th>
          <th scope="col">Tiền gốc</th>
          <th scope="col">Tiền lãi</th>
          <th scope="col">Tổng trả</th>
          <th scope="col">Dư nợ còn lại</th>
        </tr>
      </thead>
      <tbody id="vf-print-schedule-tbody">
        <!-- Dynamically generated -->
      </tbody>
    </table>

  </div>
</div>

<div id="vf-print-unavailable">
  <p class="vf-print-doc-title" id="vf-print-unavailable-model"></p>
  <p id="vf-print-status">Liên hệ nhận báo giá</p>
</div>

<script src="<?php echo esc_url(add_query_arg('ver', filemtime(__DIR__ . '/assets/js/cost-estimate.js'), get_stylesheet_directory_uri() . '/assets/js/cost-estimate.js')); ?>"></script>
<script>
(function() {
  const carsData = <?php echo wp_json_encode((object) $estimate_cars, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  const feePolicy = <?php echo wp_json_encode($fee_policy); ?>;
  const feeLabels = <?php echo wp_json_encode($fee_labels); ?>;
  const dealer = <?php echo wp_json_encode($dealer_profile); ?>;
  const notes = <?php echo wp_json_encode([$fee_note, $loan_note]); ?>;

  const modelSelect = document.getElementById('vf-select-model');
  const versionSelect = document.getElementById('vf-select-version');
  const downInput = document.getElementById('vf-downpayment');
  const tenureSelect = document.getElementById('vf-select-tenure');
  const interestInput = document.getElementById('vf-input-interest');
  const scheduleSection = document.getElementById('vf-schedule');
  const scheduleTable = document.getElementById('vf-schedule-tbody');
  const printSchedule = document.getElementById('vf-print-schedule-tbody');
  const printSummary = document.getElementById('vf-print-container');
  const printUnavailable = document.getElementById('vf-print-unavailable');
  const printImage = document.getElementById('vf-print-car-img');
  const exportCsv = document.getElementById('vf-export-csv');
  const exportPdf = document.getElementById('vf-export-pdf');
  const quote = 'Liên hệ nhận báo giá';
  const noFeeEstimate = 'Liên hệ nhận dự toán';
  const invalidInterest = 'Nhập lãi suất hợp lệ';
  const currency = new Intl.NumberFormat('vi-VN');
  const formatVND = value => currency.format(value) + ' VNĐ';

  function setText(id, text) {
    document.getElementById(id).textContent = text;
  }

  function selectedLabel(name) {
    return document.querySelector('input[name="' + name + '"]:checked + label').textContent.trim();
  }

  function populateVersions() {
    const car = carsData[modelSelect.value];
    const versions = car?.versions ?? [];
    versionSelect.replaceChildren();
    versionSelect.disabled = versions.length === 0;
    if (versionSelect.disabled) {
      versionSelect.add(new Option(quote, ''));
    }
    for (const version of versions) {
      const option = new Option(version.name + ' - ' + formatVND(version.price), version.id);
      option.dataset.price = version.price;
      option.dataset.name = version.name;
      versionSelect.add(option);
    }

    const preview = document.getElementById('vf-preview-img');
    preview.hidden = !car?.image;
    preview.alt = car?.name || '';
    if (car?.image) {
      preview.src = car.image;
    } else {
      preview.removeAttribute('src');
    }
    setText('vf-preview-name', car?.name || modelSelect.selectedOptions[0]?.textContent || '');
  }

  function clearPrintVehicle() {
    for (const id of ['vf-print-car-name', 'vf-print-version-name', 'vf-print-car-badge']) {
      setText(id, '');
    }
    printImage.removeAttribute('src');
    printImage.hidden = true;
  }

  function calculate() {
    const model = modelSelect.value;
    const car = carsData[model];
    const version = versionSelect.selectedOptions[0];
    const price = Number(version?.dataset.price);
    const available = Number.isSafeInteger(price) && price > 0;
    const rateValid = interestInput.validity.valid && Number.isFinite(interestInput.valueAsNumber);
    const metro = document.getElementById('province-hanoi').checked;
    const organization = document.getElementById('owner-company').checked;
    const fees = available ? VFCostEstimate.registrationFees(feePolicy, car?.fee_group, metro, organization) : null;
    const canExport = Boolean(fees) && rateValid;
    const unavailableMessage = available ? (fees ? invalidInterest : noFeeEstimate) : quote;
    const downPercent = downInput.valueAsNumber;
    const term = Number(tenureSelect.value);
    const annualRate = interestInput.valueAsNumber;
    const modelName = document.getElementById('vf-preview-name').textContent;

    const downLabel = downPercent + '%';
    setText('vf-downpayment-value', downLabel);
    downInput.setAttribute('aria-valuetext', downLabel);
    if (rateValid) {
      interestInput.removeAttribute('aria-invalid');
    } else {
      interestInput.setAttribute('aria-invalid', 'true');
    }
    exportPdf.disabled = exportCsv.disabled = !canExport;
    scheduleSection.hidden = printSummary.hidden = !canExport;
    printUnavailable.hidden = canExport;
    setText('vf-print-unavailable-model', modelName);
    setText('vf-print-status', unavailableMessage);

    const feeAmounts = fees ? { ...fees, giaxe: price } : { giaxe: available ? price : null };
    for (const field of Object.keys(feeLabels)) {
      const amount = feeAmounts[field];
      const value = amount == null ? (available ? noFeeEstimate : quote) : formatVND(amount);
      setText('vf-fee-' + field, value);
      setText('vf-print-fee-' + field, value);
    }

    const feesTotal = fees && Object.values(fees).reduce((sum, fee) => sum + fee, 0);
    const total = fees ? formatVND(price + feesTotal) : (available ? noFeeEstimate : quote);
    const priceText = available ? formatVND(price) : quote;
    setText('vf-preview-price', priceText);
    setText('vf-print-car-price', priceText);
    setText('vf-res-lanbanh', total);
    setText('vf-print-total-lanbanh', total);

    const loan = canExport ? VFCostEstimate.calculateLoan(price, downPercent, term, annualRate) : null;
    const loanResults = {
      tratruoc: loan ? formatVND(loan.downPayment + feesTotal) : unavailableMessage,
      sotienvay: loan ? formatVND(loan.loanAmount) : unavailableMessage,
      thangdau: loan ? formatVND(loan.schedule[0].total) + '/tháng' : unavailableMessage,
    };
    for (const [field, value] of Object.entries(loanResults)) {
      setText('vf-res-' + field, value);
      setText('vf-print-' + field, value);
    }

    // The same whole-đồng schedule is displayed on screen and on paper.
    const rows = loan ? loan.schedule.map(row =>
      '<tr><td>Tháng ' + row.month + '</td><td>' + formatVND(row.principal) + '</td><td>' +
      formatVND(row.interest) + '</td><td><strong>' + formatVND(row.total) + '</strong></td><td>' +
      formatVND(row.balance) + '</td></tr>'
    ).join('') : '';
    scheduleTable.innerHTML = printSchedule.innerHTML = rows;

    if (!canExport) {
      clearPrintVehicle();
      return;
    }

    setText('vf-print-car-name', modelName);
    setText('vf-print-version-name', version.dataset.name);
    setText('vf-print-province', selectedLabel('province'));
    setText('vf-print-owner', selectedLabel('owner'));
    setText('vf-print-downpayment-pct', downLabel + ' giá trị xe');
    setText('vf-print-tenure', tenureSelect.selectedOptions[0].textContent);
    setText('vf-print-interest', currency.format(annualRate) + '%/năm');
    setText('vf-print-vay-pct-sub', (100 - downPercent) + '% giá trị xe');
    setText('vf-print-car-badge', modelName);
    printImage.hidden = !car?.image;
    if (car?.image) {
      printImage.src = car.image;
    } else {
      printImage.removeAttribute('src');
    }
  }

  function csvCell(value) {
    const plain = String(value);
    // Prevent spreadsheet applications from interpreting free-text names as formulas.
    const safe = /^[\s]*[=+\-@]/.test(plain) || /^[\t\r\n]/.test(plain) ? "'" + plain : plain;
    return '"' + safe.replace(/"/g, '""') + '"';
  }

  window.vfExportExcel = function() {
    if (exportCsv.disabled || printSummary.hidden) return;
    const read = id => document.getElementById(id).textContent;
    const lines = [
      [dealer.name], [dealer.phone], [dealer.address], ['Ngày lập', read('vf-print-date')], [],
      ['Dòng xe', read('vf-print-car-name')], ['Phiên bản', read('vf-print-version-name')],
      ['Nơi đăng ký', read('vf-print-province')], ['Đứng tên', read('vf-print-owner')],
      ['Trả trước', read('vf-print-downpayment-pct')], ['Thời hạn vay', read('vf-print-tenure')],
      ['Lãi suất giả định', read('vf-print-interest')], [],
      ...Object.entries(feeLabels).map(([field, label]) => [label, read('vf-fee-' + field)]),
      ['Tổng chi phí lăn bánh tạm tính', read('vf-res-lanbanh')],
      ['Tổng trả trước nhận xe', read('vf-res-tratruoc')],
      ['Số tiền vay ngân hàng', read('vf-res-sotienvay')],
      ['Trả góp tháng đầu tiên', read('vf-res-thangdau')], [],
      ['Kỳ vay', 'Tiền gốc', 'Tiền lãi', 'Tổng trả', 'Dư nợ còn lại'],
      ...Array.from(scheduleTable.rows, row => Array.from(row.cells, cell => cell.textContent)),
      [], ...notes.map(note => [note]),
    ];
    const csv = '\uFEFF' + lines.map(line => line.map(csvCell).join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'Du_Toan_VinFast_' + modelSelect.value + '.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  };

  window.vfExportPDF = function() {
    if (!exportPdf.disabled && !printSummary.hidden) window.print();
  };

  const urlParams = new URLSearchParams(window.location.search);
  const normalizeModel = reference => reference.toLowerCase().replace(/[\s_-]+/g, '');
  const requested = normalizeModel(urlParams.get('model') || urlParams.get('car') || '');
  const requestedKey = Object.keys(carsData).find(key =>
    normalizeModel(key) === requested || normalizeModel(carsData[key].slug) === requested
      || (requested === 'wild' && key === 'vfwild')
  );
  if (requestedKey) modelSelect.value = requestedKey;

  populateVersions();
  calculate();

  modelSelect.addEventListener('change', () => {
    populateVersions();
    calculate();
  });
  versionSelect.addEventListener('change', calculate);
  tenureSelect.addEventListener('change', calculate);
  interestInput.addEventListener('input', calculate);
  downInput.addEventListener('input', calculate);
  document.querySelectorAll('input[name="province"], input[name="owner"]').forEach(radio => {
    radio.addEventListener('change', calculate);
  });
})();
</script>

<?php get_footer(); ?>
