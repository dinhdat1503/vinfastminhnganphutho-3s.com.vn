<?php
/* Template Name: Đặt cọc xe VinFast */
defined('ABSPATH') || exit;

$deposit_cars = vfvp_deposit_catalogue();
$deposit_labels = vfvp_deposit_labels();
$default_key = isset($deposit_cars['vf5']) ? 'vf5' : array_key_first($deposit_cars);
$default_car = $deposit_cars[$default_key] ?? [];

get_header();
?>

<style>
/* ============================================================
   VINFAST LUXURY DEPOSIT PAGE STYLES & MOBILE OPTIMIZATIONS
   ============================================================ */
.vf-deposit-wrapper {
  background: #F8FAFC !important;
  font-family: 'Mulish', 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
  min-height: 100vh !important;
  padding-bottom: 80px !important;
  margin: 0 !important;
  width: 100% !important;
  position: relative;
  overflow-x: hidden;
}

/* 1. HERO BANNER */
.vf-dep-hero {
  background: linear-gradient(135deg, #060B1A 0%, #0F2256 50%, #1E40AF 100%) !important;
  color: #ffffff !important;
  padding: 55px 20px 75px 20px !important;
  text-align: center !important;
  position: relative !important;
  overflow: hidden !important;
}
.vf-dep-hero::before {
  content: '';
  position: absolute;
  top: -40%;
  left: -20%;
  width: 140%;
  height: 200%;
  background: radial-gradient(circle, rgba(37, 99, 235, 0.22) 0%, rgba(96, 165, 250, 0.08) 40%, transparent 70%);
  pointer-events: none;
  animation: vfHeroAura 12s ease-in-out infinite alternate;
}
@keyframes vfHeroAura {
  0% { transform: scale(1) translate(0, 0); }
  100% { transform: scale(1.1) translate(30px, 15px); }
}
.vf-dep-hero-inner {
  max-width: 860px !important;
  margin: 0 auto !important;
  position: relative !important;
  z-index: 2 !important;
}
.vf-dep-badge {
  display: inline-flex !important;
  align-items: center !important;
  gap: 8px !important;
  background: rgba(255, 255, 255, 0.12) !important;
  color: #93C5FD !important;
  font-size: 12px !important;
  font-weight: 800 !important;
  letter-spacing: 1.2px !important;
  padding: 7px 18px !important;
  border-radius: 30px !important;
  margin-bottom: 16px !important;
  border: 1px solid rgba(255, 255, 255, 0.25) !important;
  backdrop-filter: blur(10px) !important;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}
.vf-dep-title {
  font-size: 34px !important;
  font-weight: 900 !important;
  color: #ffffff !important;
  margin: 0 0 14px 0 !important;
  letter-spacing: 0.5px !important;
  text-transform: uppercase !important;
  line-height: 1.25 !important;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}
.vf-dep-subtitle {
  font-size: 15.5px !important;
  color: #CBD5E1 !important;
  margin: 0 auto !important;
  max-width: 680px !important;
  line-height: 1.6 !important;
}

/* 3. MAIN CONTAINER & DESKTOP GRID */
.vf-dep-container {
  max-width: 1200px !important;
  margin: -40px auto 0 auto !important;
  padding: 0 20px !important;
  position: relative !important;
  z-index: 10 !important;
}
.vf-dep-grid {
  display: grid !important;
  grid-template-columns: 1.05fr 1.15fr !important;
  gap: 32px !important;
  align-items: start !important;
}

/* 4. PREVIEW CARD */
.vf-dep-preview-card {
  background: #ffffff !important;
  border-radius: 20px !important;
  padding: 30px !important;
  box-shadow: 0 12px 36px rgba(15, 23, 42, 0.08) !important;
  border: 1px solid #E2E8F0 !important;
  margin-bottom: 24px !important;
  position: relative !important;
  overflow: hidden !important;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.vf-dep-preview-card:hover {
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.12) !important;
}
.vf-dep-preview-card::after {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #2563EB, #60A5FA, #2563EB);
  background-size: 200% 100%;
  animation: vfGradientSlide 4s linear infinite;
}
@keyframes vfGradientSlide {
  0% { background-position: 0% 50%; }
  100% { background-position: 200% 50%; }
}
.vf-dep-preview-header {
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  margin-bottom: 16px !important;
  border-bottom: 1px solid #F1F5F9 !important;
  padding-bottom: 12px !important;
}
.vf-dep-preview-tag {
  font-size: 11.5px !important;
  font-weight: 800 !important;
  color: #2563EB !important;
  letter-spacing: 1px !important;
  text-transform: uppercase !important;
}
.vf-dep-badge-status {
  background: #DCFCE7 !important;
  color: #15803D !important;
  font-size: 11px !important;
  font-weight: 700 !important;
  padding: 4px 12px !important;
  border-radius: 12px !important;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.vf-dep-badge-status::before {
  content: '';
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #16A34A;
  animation: vfPulseDot 1.6s infinite ease-in-out;
}
@keyframes vfPulseDot {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.6); opacity: 0.5; }
}

.vf-dep-preview-title {
  font-size: 26px !important;
  font-weight: 900 !important;
  color: #0F172A !important;
  margin: 0 0 6px 0 !important;
  letter-spacing: -0.4px !important;
}
.vf-dep-preview-sub {
  font-size: 13.5px !important;
  color: #64748B !important;
  margin: 0 !important;
  line-height: 1.5 !important;
}

/* Car Stage */
.vf-dep-preview-img-wrap {
  min-height: 230px !important;
  max-height: 280px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  padding: 24px 0 18px !important;
  position: relative !important;
  perspective: 1000px;
}
.vf-dep-car-img {
  max-width: 100% !important;
  max-height: 240px !important;
  width: auto !important;
  height: auto !important;
  object-fit: contain !important;
  filter: drop-shadow(0 18px 30px rgba(15, 23, 42, 0.18)) !important;
  transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), transform 0.4s cubic-bezier(0.16, 1, 0.3, 1) !important;
  will-change: transform, opacity;
}
.vf-dep-car-img:hover {
  transform: translateY(-5px) scale(1.02);
}
.vf-dep-car-img.fade-out {
  opacity: 0 !important;
  transform: scale(0.96) translateY(8px) !important;
}

/* Config Chips */
.vf-dep-chips {
  display: flex !important;
  gap: 8px !important;
  flex-wrap: wrap !important;
  margin: 16px 0 !important;
}
.vf-dep-chip {
  background: #F1F5F9 !important;
  color: #334155 !important;
  font-size: 12px !important;
  font-weight: 600 !important;
  padding: 6px 14px !important;
  border-radius: 8px !important;
  border: 1px solid #E2E8F0 !important;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.vf-dep-chip strong {
  color: #0F172A !important;
  font-weight: 800;
}

/* Deposit Amount Box */
.vf-dep-amount-box {
  background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%) !important;
  border: 1.5px solid #93C5FD !important;
  border-radius: 16px !important;
  padding: 18px 22px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  margin-top: 16px !important;
  box-shadow: 0 6px 20px rgba(37, 99, 235, 0.12) !important;
  position: relative;
  overflow: hidden;
  transition: all 0.3s ease;
}
.vf-dep-amount-box.pulse {
  animation: vfBoxGlow 0.6s ease;
}
@keyframes vfBoxGlow {
  0% { transform: scale(1); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.12); }
  50% { transform: scale(1.02); box-shadow: 0 0 25px rgba(37, 99, 235, 0.4); border-color: #2563EB; }
  100% { transform: scale(1); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.12); }
}
.vf-dep-amount-label {
  display: flex !important;
  flex-direction: column !important;
}
.vf-dep-amount-label span:first-child {
  font-size: 12px !important;
  font-weight: 800 !important;
  text-transform: uppercase !important;
  color: #1E40AF !important;
  letter-spacing: 0.6px !important;
}
.vf-dep-amount-label span:last-child {
  font-size: 11px !important;
  color: #64748B !important;
  margin-top: 2px;
}
.vf-dep-amount-val {
  font-size: 24px !important;
  font-weight: 900 !important;
  color: #2563EB !important;
  letter-spacing: -0.6px !important;
  font-feature-settings: "tnum";
  font-variant-numeric: tabular-nums;
  transition: transform 0.2s ease, color 0.2s ease !important;
}

/* 5. FORM CARD */
.vf-dep-form-card {
  background: #ffffff !important;
  border-radius: 20px !important;
  padding: 36px !important;
  box-shadow: 0 12px 36px rgba(15, 23, 42, 0.08) !important;
  border: 1px solid #E2E8F0 !important;
  position: relative;
}
.vf-dep-form-head {
  margin-bottom: 24px !important;
  border-bottom: 1px solid #F1F5F9 !important;
  padding-bottom: 18px !important;
}
.vf-dep-form-head h2 {
  font-size: 22px !important;
  font-weight: 900 !important;
  color: #0F172A !important;
  margin: 0 0 6px 0 !important;
  text-transform: uppercase !important;
  letter-spacing: -0.3px !important;
}
.vf-dep-form-head p {
  font-size: 13.5px !important;
  color: #64748B !important;
  margin: 0 !important;
  line-height: 1.5 !important;
}

/* Form Fields */
.vf-dep-form-grid {
  display: grid !important;
  grid-template-columns: 1fr 1fr !important;
  gap: 16px 18px !important;
}
.vf-dep-form-group {
  display: flex !important;
  flex-direction: column !important;
}
.vf-dep-form-group.full-width {
  grid-column: 1 / -1 !important;
}
.vf-dep-form-group label {
  font-size: 12.5px !important;
  font-weight: 700 !important;
  color: #1E293B !important;
  margin-bottom: 6px !important;
}
.vf-dep-form-group label .req {
  color: #E11D48 !important;
}
.vf-dep-form-group input[type="text"],
.vf-dep-form-group input[type="tel"],
.vf-dep-form-group input[type="email"],
.vf-dep-form-group select,
.vf-dep-form-group textarea {
  width: 100% !important;
  padding: 11px 15px !important;
  height: 44px !important;
  border: 1.5px solid #CBD5E1 !important;
  border-radius: 9px !important;
  font-size: 13.5px !important;
  color: #0F172A !important;
  background: #F8FAFC !important;
  transition: all 0.2s ease !important;
  box-sizing: border-box !important;
  box-shadow: none !important;
  font-family: inherit !important;
}
.vf-dep-form-group textarea {
  height: 74px !important;
  min-height: 74px !important;
  resize: vertical !important;
}
.vf-dep-form-group input:focus,
.vf-dep-form-group select:focus,
.vf-dep-form-group textarea:focus {
  outline: none !important;
  background: #ffffff !important;
  border-color: #2563EB !important;
  box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.16) !important;
}

/* Color Swatches Interaction */
.vf-color-swatches-wrap {
  margin-top: 10px;
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.vf-swatch-title {
  font-size: 11.5px;
  color: #64748B;
  font-weight: 700;
  width: 100%;
}
.vf-swatch-btn {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  cursor: pointer;
  border: 2px solid #ffffff;
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  transition: transform 0.2s ease, box-shadow 0.2s ease, outline 0.2s ease;
  position: relative;
  outline: 1.5px solid #CBD5E1;
}
.vf-swatch-btn:hover {
  transform: scale(1.15);
}
.vf-swatch-btn.active {
  transform: scale(1.2);
  outline: 2.5px solid #2563EB;
  box-shadow: 0 0 12px rgba(37, 99, 235, 0.5);
}

/* Submit Button */
.vf-dep-submit-btn {
  height: 52px !important;
  line-height: 52px !important;
  padding: 0 28px !important;
  font-size: 14.5px !important;
  font-weight: 800 !important;
  letter-spacing: 0.8px !important;
  text-transform: uppercase !important;
  background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
  color: #ffffff !important;
  border: none !important;
  border-radius: 12px !important;
  width: 100% !important;
  cursor: pointer !important;
  transition: all 0.25s ease !important;
  box-shadow: 0 8px 24px rgba(37, 99, 235, 0.38) !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  gap: 10px !important;
  position: relative !important;
  overflow: hidden !important;
  margin-top: 10px !important;
}
.vf-dep-submit-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
  animation: vfShimmer 3.2s infinite;
}
@keyframes vfShimmer {
  0% { left: -100%; }
  35% { left: 100%; }
  100% { left: 100%; }
}
.vf-dep-submit-btn:hover {
  background: linear-gradient(135deg, #1D4ED8 0%, #1E40AF 100%) !important;
  box-shadow: 0 10px 30px rgba(37, 99, 235, 0.55) !important;
  transform: translateY(-2px) !important;
}
.vf-dep-submit-btn:active {
  transform: translateY(0) !important;
}

/* 7. FLOATING MOBILE STICKY BAR */
.vf-mobile-sticky-bar {
  display: none;
}

/* ============================================================
   8. COMPREHENSIVE RESPONSIVE MOBILE OPTIMIZATIONS (<= 900px)
   ============================================================ */
@media (max-width: 900px) {
  /* Hero Section */
  .vf-dep-hero {
    padding: 38px 16px 54px 16px !important;
  }
  .vf-dep-badge {
    font-size: 11px !important;
    padding: 5px 14px !important;
    margin-bottom: 12px !important;
  }
  .vf-dep-title {
    font-size: 22px !important;
    line-height: 1.3 !important;
    margin-bottom: 8px !important;
  }
  .vf-dep-subtitle {
    font-size: 13.5px !important;
    line-height: 1.5 !important;
  }

  /* Container */
  .vf-dep-container {
    margin: -28px auto 0 auto !important;
    padding: 0 14px !important;
  }

  .vf-dep-grid {
    grid-template-columns: minmax(0, 1fr) !important;
    gap: 20px !important;
  }

  .vf-dep-preview-card {
    margin-bottom: 0 !important;
    padding: 20px 16px !important;
    border-radius: 18px !important;
  }
  .vf-dep-form-card {
    padding: 24px 18px !important;
    border-radius: 18px !important;
  }

  /* Preview Card Polish on Mobile */
  .vf-dep-preview-title {
    font-size: 22px !important;
  }
  .vf-dep-preview-sub {
    font-size: 12.5px !important;
  }
  .vf-dep-preview-img-wrap {
    min-height: 180px !important;
    max-height: 210px !important;
    padding: 16px 0 !important;
  }
  .vf-dep-car-img {
    max-height: 190px !important;
  }
  .vf-dep-chips {
    gap: 6px !important;
    margin: 12px 0 !important;
  }
  .vf-dep-chip {
    font-size: 11.5px !important;
    padding: 4px 10px !important;
    border-radius: 6px !important;
  }
  .vf-dep-amount-box {
    padding: 14px 16px !important;
    border-radius: 14px !important;
    flex-direction: column;
    align-items: flex-start !important;
    gap: 6px;
  }
  .vf-dep-amount-label span:first-child {
    font-size: 11px !important;
  }
  .vf-dep-amount-val {
    font-size: 20px !important;
    overflow-wrap: anywhere;
  }

  /* Form Inputs on Mobile (16px to prevent iOS Safari auto-zoom!) */
  .vf-dep-form-head h2 {
    font-size: 19px !important;
  }
  .vf-dep-form-head p {
    font-size: 12.5px !important;
  }
  .vf-dep-form-grid {
    grid-template-columns: 1fr !important;
    gap: 14px !important;
  }
  .vf-dep-form-group label {
    font-size: 13px !important;
    margin-bottom: 5px !important;
  }
  .vf-dep-form-group input[type="text"],
  .vf-dep-form-group input[type="tel"],
  .vf-dep-form-group input[type="email"],
  .vf-dep-form-group select,
  .vf-dep-form-group textarea {
    font-size: 16px !important; /* Critical for iOS Safari */
    height: 48px !important;
    border-radius: 8px !important;
    padding: 10px 14px !important;
  }
  .vf-dep-form-group textarea {
    height: 82px !important;
    min-height: 82px !important;
  }

  /* Touch-friendly Swatch Buttons */
  .vf-swatch-btn {
    width: 36px !important;
    height: 36px !important;
  }

  .vf-dep-submit-btn {
    height: 52px !important;
    line-height: 52px !important;
    font-size: 14px !important;
    border-radius: 10px !important;
  }

  /* Mobile Sticky Bottom Bar */
  .vf-mobile-sticky-bar {
    display: flex !important;
    position: fixed !important;
    bottom: 0 !important;
    left: 0 !important;
    right: 0 !important;
    background: rgba(15, 23, 42, 0.95) !important;
    backdrop-filter: blur(12px) !important;
    -webkit-backdrop-filter: blur(12px) !important;
    padding: 11px 16px !important;
    border-top: 1px solid rgba(255, 255, 255, 0.15) !important;
    z-index: 999999 !important;
    align-items: center !important;
    justify-content: space-between !important;
    box-shadow: 0 -6px 24px rgba(0, 0, 0, 0.3) !important;
    transform: translateY(110%);
    transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
  }
  .vf-mobile-sticky-bar.visible {
    transform: translateY(0) !important;
  }
  .vf-msb-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }
  .vf-msb-car {
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 800;
  }
  .vf-msb-amount {
    color: #93C5FD;
    font-size: 12px;
    font-weight: 700;
  }
  .vf-msb-btn {
    background: linear-gradient(135deg, #2563EB, #1D4ED8);
    color: #ffffff !important;
    font-size: 12.5px;
    font-weight: 800;
    padding: 9px 18px;
    border-radius: 8px;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.45);
    white-space: nowrap;
    border: none;
    cursor: pointer;
  }
}


#vfDepositFormCard {
  scroll-margin-top: 100px;
}
.vf-dep-form-group {
  min-width: 0;
}
.vf-dep-submit-btn:disabled {
  cursor: default;
  opacity: .65;
}
.vf-dep-field-help, .vf-dep-feedback {
  margin: 8px 0 0;
  font-size: 14px;
}
.vf-dep-feedback {
  padding: 12px;
  border-radius: 8px;
  background: #f0fdf4;
  color: #166534;
  scroll-margin-top: 100px;
}
.vf-dep-feedback[data-state="error"] {
  background: #fef2f2;
  color: #991b1b;
}
.vf-deposit-wrapper [hidden] {
  display: none !important;
}
</style>

<div id="vfMobileStickyBar" class="vf-mobile-sticky-bar">
  <div class="vf-msb-info">
    <div class="vf-msb-car" id="msbCarName"></div>
    <div class="vf-msb-amount" id="msbDepositAmount"></div>
  </div>
  <a class="vf-msb-btn" href="#vfDepositFormCard">Gửi yêu cầu</a>
</div>

<div class="vf-deposit-wrapper">
  <div class="vf-dep-hero">
    <div class="vf-dep-hero-inner">
      <?php $dep_dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : []; ?>
      <span class="vf-dep-badge"><?php echo esc_html(mb_strtoupper((string) ($dep_dealer['name'] ?? 'VINFAST MINH NGÂN PHÚ THỌ 3S'), 'UTF-8')); ?></span>
      <h1 class="vf-dep-title">GỬI YÊU CẦU ĐẶT CỌC XE VINFAST</h1>
      <p class="vf-dep-subtitle">Chọn xe và phiên bản. Đại lý sẽ liên hệ để xác nhận thông tin.</p>
    </div>
  </div>

  <div class="vf-dep-container">
    <div class="vf-dep-grid">
      <div class="vf-dep-left">
        <div class="vf-dep-preview-card" id="vfDepPreviewCard">
          <div class="vf-dep-preview-header">
            <span class="vf-dep-preview-tag">DÒNG XE ĐANG CHỌN</span>
            <span class="vf-dep-badge-status" id="vfDepCarStatus"><?php echo esc_html($default_car['status'] ?? ''); ?></span>
          </div>
          <h2 id="vfDepCarName" class="vf-dep-preview-title"><?php echo esc_html($default_car['name'] ?? 'Danh mục xe đang cập nhật'); ?></h2>
          <p id="vfDepCarSub" class="vf-dep-preview-sub"><?php echo esc_html($default_car['description'] ?? ''); ?></p>

          <div class="vf-dep-preview-img-wrap" id="vfDepImageWrap" <?php if (empty($default_car['image'])) echo 'hidden'; ?>>
            <img id="vfDepCarImg" class="vf-dep-car-img"
                 <?php if (!empty($default_car['image'])) : ?>src="<?php echo esc_url($default_car['image']); ?>"<?php endif; ?>
                 alt="<?php echo esc_attr($default_car['name'] ?? ''); ?>">
          </div>

          <div class="vf-dep-chips">
            <span class="vf-dep-chip">Phiên bản <strong id="chipVersion">Chưa chọn</strong></span>
            <span class="vf-dep-chip">Pin <strong id="chipBattery">Thuê pin hàng tháng</strong></span>
            <span class="vf-dep-chip">Màu <strong id="chipColor">Chưa chọn</strong></span>
          </div>

          <div class="vf-dep-amount-box" id="vfDepAmountBox">
            <div class="vf-dep-amount-label"><span>TIỀN CỌC THAM CHIẾU</span></div>
            <div class="vf-dep-amount-val" id="vfDepAmountDisplay"><?php echo esc_html($default_car['deposit'] ?? 'Liên hệ xác nhận'); ?></div>
          </div>
        </div>
      </div>

      <div class="vf-dep-right">
        <div class="vf-dep-form-card" id="vfDepositFormCard">
          <div class="vf-dep-form-head">
            <h2>THÔNG TIN YÊU CẦU</h2>
            <p>Điền thông tin để đại lý liên hệ về xe anh/chị quan tâm.</p>
          </div>
          <form id="vfDepositForm" class="vf-dep-form-body" method="post" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
            <input type="hidden" name="action" value="vf_submit_deposit_form">
            <?php wp_nonce_field('vf_deposit_nonce', 'vf_deposit_nonce_field'); ?>
            <div class="vf-dep-form-grid">
              <div class="vf-dep-form-group">
                <label for="custName">Họ và tên <span class="req">*</span></label>
                <input type="text" name="customer_name" id="custName" autocomplete="name" maxlength="100" required>
              </div>
              <div class="vf-dep-form-group">
                <label for="custPhone">Số điện thoại liên hệ <span class="req">*</span></label>
                <input type="tel" name="customer_phone" id="custPhone" autocomplete="tel" maxlength="24" required>
              </div>
              <div class="vf-dep-form-group full-width">
                <label for="custEmail">Email liên hệ (nếu có)</label>
                <input type="email" name="customer_email" id="custEmail" autocomplete="email" maxlength="254">
              </div>
              <div class="vf-dep-form-group">
                <label for="selectCarModel">Dòng xe <span class="req">*</span></label>
                <select name="car_model" id="selectCarModel" required <?php disabled(!$deposit_cars); ?>>
                  <?php foreach ($deposit_cars as $key => $car) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($key, $default_key); ?>><?php echo esc_html($car['name'] . ($car['segment'] ? ' (' . $car['segment'] . ')' : '')); ?></option>
                  <?php endforeach; ?>
                  <?php if (!$deposit_cars) : ?><option value="">Danh mục xe đang cập nhật</option><?php endif; ?>
                </select>
              </div>
              <div class="vf-dep-form-group">
                <label for="selectCarVariant">Phiên bản <span class="req">*</span></label>
                <select name="car_variant" id="selectCarVariant" aria-describedby="vfDepositVariantHelp" required disabled>
                  <option value="">Chọn phiên bản</option>
                </select>
                <p class="vf-dep-field-help" id="vfDepositVariantHelp" hidden>Vui lòng liên hệ đại lý để xác nhận phiên bản cho mẫu xe này.</p>
              </div>
              <div class="vf-dep-form-group">
                <label for="selectBattery">Hình thức pin quan tâm</label>
                <select name="battery_type" id="selectBattery" required>
                  <?php foreach ($deposit_labels['battery'] as $key => $label) : ?>
                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="vf-dep-form-group">
                <label for="selectPayment">Nhu cầu tư vấn</label>
                <select name="payment_type" id="selectPayment" required>
                  <?php foreach ($deposit_labels['payment'] as $key => $label) : ?>
                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="vf-dep-form-group full-width">
                <label for="selectCarColor">Màu ngoại thất</label>
                <select name="car_color" id="selectCarColor" disabled><option value="">Chưa chọn màu</option></select>
                <div class="vf-color-swatches-wrap" id="vfDepositSwatches" role="group" aria-label="Chọn nhanh màu ngoại thất" hidden></div>
              </div>
              <div class="vf-dep-form-group full-width">
                <label for="inputLocation">Khu vực nhận xe</label>
                <input type="text" name="delivery_location" id="inputLocation" maxlength="150">
              </div>
              <div class="vf-dep-form-group full-width">
                <label for="custNote">Ghi chú</label>
                <textarea name="customer_note" id="custNote" maxlength="500"></textarea>
              </div>
              <div class="vf-dep-form-group full-width">
                <button type="submit" id="btnSubmitDeposit" class="vf-dep-submit-btn" disabled><span>Gửi yêu cầu đặt cọc</span></button>
                <p id="vfDepositFeedback" class="vf-dep-feedback" role="status" tabindex="-1" hidden></p>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="application/json" id="vfDepositData"><?php echo wp_json_encode((object) $deposit_cars, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
<script src="<?php echo esc_url(add_query_arg('ver', filemtime(__DIR__ . '/assets/js/deposit-request.js'), get_stylesheet_directory_uri() . '/assets/js/deposit-request.js')); ?>"></script>
<?php get_footer(); ?>
