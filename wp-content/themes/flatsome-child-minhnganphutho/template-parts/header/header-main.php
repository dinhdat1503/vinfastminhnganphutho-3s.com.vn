<?php
/**
 * Custom Header Main cho VinFast Minh Ngân Phú Thọ — Mobile-First Responsive
 */
defined('ABSPATH') || exit;
$uploads_url = content_url('/uploads/official_cars/common');
$vf_menu_groups = function_exists('vfvp_get_menu_vehicle_groups') ? vfvp_get_menu_vehicle_groups() : ['personal' => [], 'commercial' => []];
$vf_hdr_dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : ['name' => 'VinFast Minh Ngân Phú Thọ 3S'];
$vf_hdr_name = trim((string) ($vf_hdr_dealer['name'] ?? 'VinFast Minh Ngân Phú Thọ 3S'));
if ($vf_hdr_name === '') {
    $vf_hdr_name = 'VinFast Minh Ngân Phú Thọ 3S';
}
$vf_hdr_sub = preg_replace('/^vinfast\s+/iu', '', $vf_hdr_name);
$vf_hdr_sub = $vf_hdr_sub !== '' ? mb_strtoupper($vf_hdr_sub, 'UTF-8') : 'SHOWROOM ỦY QUYỀN';
?>
<div id="header-main" class="header-main">
  <div class="header-inner container">

    <!-- MOBILE MENU HAMBURGER BUTTON (LEFT SIDE ON MOBILE) -->
    <div class="vf-mobile-header-left show-for-medium">
      <button class="vf-mobile-toggle" onclick="vfToggleMobileMenu()" aria-label="Menu Mobile">
        <span></span><span></span><span></span>
      </button>
    </div>

    <!-- LOGO ĐẠI LÝ ĐỘNG THEO CATCHIE CRM -->
    <div id="logo" class="flex-col">
      <a href="<?php echo esc_url(home_url('/')); ?>" title="<?php echo esc_attr($vf_hdr_name); ?>" class="vf-official-img-logo-link brand-logo" style="display:flex; align-items:center; gap:10px; text-decoration:none;">
        <div class="brand-icon" style="width:36px; height:36px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
          <svg viewBox="0 0 40 40" fill="none" width="36" height="36">
            <path d="M20 4L4 12V28L20 36L36 28V12L20 4Z" stroke="#2563EB" stroke-width="2.5" fill="rgba(37,99,235,0.06)"/>
            <path d="M12 16L20 28L28 16L20 21L12 16Z" fill="#2563EB"/>
          </svg>
        </div>
        <div class="brand-text" style="display:flex; flex-direction:column; line-height:1.15; justify-content:center;">
          <span class="brand-title" style="font-size:16px; font-weight:800; letter-spacing:0.04em; color:#111827;">VINFAST</span>
          <span class="brand-subtitle" style="font-size:9.5px; font-weight:600; color:#64748B; letter-spacing:0.05em; white-space:nowrap;"><?php echo esc_html($vf_hdr_sub); ?></span>
        </div>
      </a>
    </div>

    <!-- DESKTOP MENU MAIN WITH MEGA MENU DROPDOWN -->
    <div class="header-nav hide-for-medium">
      <ul class="header-nav-main">
        <li class="menu-item"><a href="<?php echo esc_url(home_url('/#gioi-thieu')); ?>">Giới thiệu</a></li>

        <!-- MEGA MENU DROP DOWN DÒNG XE VINFAST -->
        <li class="menu-item menu-item-has-children vf-megamenu-item">
          <a href="<?php echo esc_url(home_url('/#xe-ca-nhan')); ?>">Ô tô <span class="vf-dropdown-arrow">▾</span></a>

          <div class="vf-megamenu-dropdown">
            <div class="vf-megamenu-inner">

              <!-- TAB HEADER CHÍNH THỨC -->
              <div class="vf-megamenu-tabs">
                <button class="vf-mm-tab-btn active" onclick="vfSwitchMegaTab('ev', event)">ĐỘNG CƠ ĐIỆN</button>
                <button class="vf-mm-tab-btn" onclick="vfSwitchMegaTab('service', event)">DÒNG XE DỊCH VỤ</button>
              </div>

              <!-- TAB 1: XE Ô TÔ ĐIỆN CÁ NHÂN -->
              <div class="vf-mm-tab-content active" id="vf-mm-tab-ev">
                <div class="vf-mm-cars-grid">
                  <?php foreach ($vf_menu_groups['personal'] as $vf_mcar) : ?>
                    <a href="<?php echo esc_url($vf_mcar['url']); ?>" class="vf-mm-car-card">
                      <div class="vf-mm-car-img-box">
                        <?php if ($vf_mcar['image'] !== '') : ?>
                          <img loading="lazy" decoding="async" src="<?php echo esc_url($vf_mcar['image']); ?>" alt="<?php echo esc_attr($vf_mcar['name']); ?>">
                        <?php endif; ?>
                      </div>
                      <span class="vf-mm-car-name"><?php echo esc_html($vf_mcar['short_name']); ?></span>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- TAB 2: XE DỊCH VỤ & THƯƠNG MẠI -->
              <div class="vf-mm-tab-content" id="vf-mm-tab-service">
                <div class="vf-mm-cars-grid vf-mm-cars-grid-5">
                  <?php foreach ($vf_menu_groups['commercial'] as $vf_mcar) : ?>
                    <a href="<?php echo esc_url($vf_mcar['url']); ?>" class="vf-mm-car-card">
                      <div class="vf-mm-car-img-box">
                        <?php if ($vf_mcar['image'] !== '') : ?>
                          <img loading="lazy" decoding="async" src="<?php echo esc_url($vf_mcar['image']); ?>" alt="<?php echo esc_attr($vf_mcar['name']); ?>">
                        <?php endif; ?>
                      </div>
                      <span class="vf-mm-car-name"><?php echo esc_html($vf_mcar['short_name']); ?></span>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>

            </div>
          </div>
        </li>

        <?php /* HIDDEN FOR MINH NGAN SCOPE: Phu kien xe
        <li class="menu-item"><a href="<?php echo esc_url(home_url('/phu-kien/')); ?>">Phụ kiện xe</a></li>
        */ ?>

        <!-- DỊCH VỤ HẬU MÃI (KÈM MEGA MENU DỊCH VỤ) -->
        <li class="menu-item menu-item-has-children vf-megamenu-item vf-megamenu-service-item">
          <a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>">Dịch vụ hậu mãi <span class="vf-dropdown-arrow">▾</span></a>

          <div class="vf-megamenu-dropdown vf-service-megamenu-dropdown">
            <div class="vf-megamenu-inner vf-service-megamenu-inner">

              <!-- CỘT 1: SIDEBAR TABS CHỌN LOẠI PHƯƠNG TIỆN -->
              <div class="vf-service-sidebar">
                <button class="vf-service-tab-btn active" title="Dịch vụ Ô tô điện">
                  <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/official_vf8.webp'); ?>" alt="Ô tô điện">
                </button>
                <button class="vf-service-tab-btn" title="Xe thương mại / Limo">
                  <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/cutout_limo.png'); ?>" alt="Xe thương mại">
                </button>
                <button class="vf-service-tab-btn" title="Xe Buýt điện">
                  <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/cutout_minio.png'); ?>" alt="Xe Buýt">
                </button>
              </div>

              <!-- CỘT 2: DANH SÁCH CÁC LIÊN KẾT DỊCH VỤ HẬU MÃI -->
              <div class="vf-service-links-col">
                <ul class="vf-service-links-list">
                  <li>
                    <a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>">
                      Chính sách bảo hành 10 năm
                    </a>
                  </li>
                  <li>
                    <a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>">
                      Đặt lịch bảo dưỡng 4 bước
                    </a>
                  </li>
                </ul>
              </div>

              <!-- CỘT 3: THẺ HÌNH ẢNH HÀNH ĐỘNG NỔI BẬT -->
              <div class="vf-service-cards-col">
                <a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>" class="vf-service-card">
                  <img loading="lazy" decoding="async" src="<?php echo esc_url($uploads_url . '/service_booking_banner.png'); ?>" alt="ĐẶT LỊCH DỊCH VỤ">
                  <div class="vf-service-card-overlay">
                    <span>ĐẶT LỊCH DỊCH VỤ</span>
                  </div>
                </a>
              </div>

            </div>
          </div>
        </li>

        <?php /* HIDDEN FOR MINH NGAN SCOPE: Pin va tram sac
        <li class="menu-item"><a href="<?php echo esc_url(home_url('/pin-va-tram-sac/')); ?>">Pin và trạm sạc</a></li>
        */ ?>

        <!-- DỰ TOÁN & TRẢ GÓP -->
        <li class="menu-item"><a href="<?php echo esc_url(home_url('/du-toan-chi-phi/')); ?>">Dự toán & Trả góp</a></li>

        <?php /* HIDDEN FOR MINH NGAN SCOPE: So sanh xe
        <!-- SO SÁNH XE -->
        <li class="menu-item"><a href="<?php echo esc_url(home_url('/so-sanh-xe/')); ?>">So sánh xe</a></li>
        */ ?>

        <!-- BÁO GIÁ LĂN BÁNH -->
        <li class="menu-item"><a href="<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>">Báo giá lăn bánh</a></li>
      </ul>
    </div>

    <!-- RIGHT ACTION BUTTONS -->
    <div class="header-right">
      <a href="<?php echo esc_url(home_url('/dang-ky-lai-thu/')); ?>" class="vf-btn vf-btn-primary vf-header-btn"
        title="Đăng ký lái thử">
        <span class="vf-header-btn-text-desktop">ĐĂNG KÝ LÁI THỬ</span>
        <span class="vf-header-btn-text-mobile">LÁI THỬ</span>
      </a>
    </div>

  </div>

  <style>
    /* Desktop: hiện full text, ẩn mobile text */
    .vf-header-btn-text-desktop {
      display: inline;
    }

    .vf-header-btn-text-mobile {
      display: none;
    }

    /* Mobile/Tablet: hiện text ngắn gọn, button chuẩn touch target */
    @media (max-width: 849px) {
      .vf-header-btn-text-desktop {
        display: none !important;
      }

      .vf-header-btn-text-mobile {
        display: inline !important;
      }
    }
  </style>
</div>

<!-- OFF-CANVAS MOBILE MENU SLIDE-OUT (EXACT DESIGN MATCHING SAMPLE) -->
<div class="vf-mobile-drawer" id="vf-mobile-drawer">
  <!-- Dimmed Backdrop with top-right Floating Close '✕' Button -->
  <div class="vf-mobile-drawer-overlay" onclick="vfToggleMobileMenu()">
    <button class="vf-mobile-drawer-close-floating" onclick="event.stopPropagation(); vfToggleMobileMenu();" aria-label="Đóng menu">✕</button>
  </div>

  <div class="vf-mobile-drawer-content">

    <!-- SEARCH BAR BOX AT TOP OF DRAWER -->
    <div class="vf-drawer-search-box">
      <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="vf-drawer-search-form">
        <input type="search" name="s" placeholder="Tìm kiếm xe, phụ kiện, dịch vụ..." required class="vf-drawer-search-input">
        <button type="submit" class="vf-drawer-search-btn" aria-label="Search">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"
            stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
        </button>
      </form>
    </div>

    <!-- MENU ITEMS matching desktop menu structure -->
    <ul class="vf-mobile-menu-list">
      <li>
        <a href="<?php echo esc_url(home_url('/#gioi-thieu')); ?>">GIỚI THIỆU</a>
      </li>

      <!-- Ô TÔ (XE CÁ NHÂN & XE DỊCH VỤ) -->
      <li class="vf-has-child">
        <div class="vf-menu-item-head">
          <a href="<?php echo esc_url(home_url('/#xe-ca-nhan')); ?>">Ô TÔ</a>
          <button class="vf-submenu-toggle" onclick="vfToggleSubmenu(this)" aria-label="Mở danh mục ô tô">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
        </div>
        <ul class="vf-submenu">
          <li class="vf-has-child-level2">
            <div class="vf-menu-item-head-sub">
              <span>Động cơ điện</span>
              <button class="vf-submenu-toggle-sub" onclick="vfToggleSubmenu(this)"
                aria-label="Mở danh mục động cơ điện">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
            </div>
            <ul class="vf-submenu-sub">
              <?php foreach ($vf_menu_groups['personal'] as $vf_mcar) : ?>
                <li><a href="<?php echo esc_url($vf_mcar['url']); ?>"><?php echo esc_html($vf_mcar['name']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
          <li class="vf-has-child-level2">
            <div class="vf-menu-item-head-sub">
              <span>Xe dịch vụ & Thương mại</span>
              <button class="vf-submenu-toggle-sub" onclick="vfToggleSubmenu(this)" aria-label="Mở danh mục xe dịch vụ">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
            </div>
            <ul class="vf-submenu-sub">
              <?php foreach ($vf_menu_groups['commercial'] as $vf_mcar) : ?>
                <li><a href="<?php echo esc_url($vf_mcar['url']); ?>"><?php echo esc_html($vf_mcar['name']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
        </ul>
      </li>

      <?php /* HIDDEN FOR MINH NGAN SCOPE: Phu kien xe
      <li>
        <a href="<?php echo esc_url(home_url('/phu-kien/')); ?>">PHỤ KIỆN XE</a>
      </li>
      */ ?>

      <!-- DỊCH VỤ HẬU MÃI -->
      <li class="vf-has-child">
        <div class="vf-menu-item-head">
          <a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>">DỊCH VỤ HẬU MÃI</a>
          <button class="vf-submenu-toggle" onclick="vfToggleSubmenu(this)" aria-label="Mở dịch vụ hậu mãi">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
        </div>
        <ul class="vf-submenu">
          <li><a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>">Chính sách bảo hành 10 năm</a></li>
          <li><a href="<?php echo esc_url(home_url('/dat-lich-dich-vu/')); ?>">Đặt lịch bảo dưỡng 4 bước</a></li>
        </ul>
      </li>

      <?php /* HIDDEN FOR MINH NGAN SCOPE: Pin va tram sac
      <li>
        <a href="<?php echo esc_url(home_url('/pin-va-tram-sac/')); ?>">PIN VÀ TRẠM SẠC</a>
      </li>
      */ ?>

      <!-- DỰ TOÁN & TRẢ GÓP -->
      <li>
        <a href="<?php echo esc_url(home_url('/du-toan-chi-phi/')); ?>">DỰ TOÁN & TRẢ GÓP</a>
      </li>

      <?php /* HIDDEN FOR MINH NGAN SCOPE: So sanh xe
      <li>
        <a href="<?php echo esc_url(home_url('/so-sanh-xe/')); ?>">SO SÁNH XE</a>
      </li>
      */ ?>

      <!-- BÁO GIÁ LĂN BÁNH -->
      <li>
        <a href="<?php echo esc_url(home_url('/bao-gia-lan-banh/')); ?>">BÁO GIÁ LĂN BÁNH</a>
      </li>

      <!-- CHÍNH SÁCH BẢO MẬT -->
      <li>
        <a href="<?php echo esc_url(home_url('/chinh-sach-bao-mat/')); ?>">CHÍNH SÁCH BẢO MẬT</a>
      </li>
    </ul>

    <!-- MOBILE DRAWER FOOTER CTA -->
    <div class="vf-mobile-drawer-footer">
      <a href="<?php echo esc_url(home_url('/dang-ky-lai-thu/')); ?>" class="vf-btn vf-btn-primary vf-mobile-drawer-cta"
        onclick="vfToggleMobileMenu();">
        <span>ĐĂNG KÝ LÁI THỬ</span>
      </a>
    </div>

  </div>
</div>

<script>
  function vfToggleMobileMenu() {
    var drawer = document.getElementById('vf-mobile-drawer');
    if (drawer) {
      drawer.classList.toggle('open');
      document.body.style.overflow = drawer.classList.contains('open') ? 'hidden' : '';
    }
  }

  function vfToggleSubmenu(btn) {
    if (!btn) return;
    var parentLi = btn.closest('li');
    if (parentLi) {
      parentLi.classList.toggle('active');
    }
  }

  function vfSwitchMegaTab(tabName, evt) {
    if (evt) {
      evt.preventDefault();
      evt.stopPropagation();
    }
    var btn = evt ? (evt.currentTarget || evt.target) : null;
    if (!btn) return;
    var parent = btn.closest('.vf-megamenu-dropdown');
    if (!parent) return;

    var btns = parent.querySelectorAll('.vf-mm-tab-btn');
    for (var i = 0; i < btns.length; i++) {
      btns[i].classList.remove('active');
    }

    var contents = parent.querySelectorAll('.vf-mm-tab-content');
    for (var j = 0; j < contents.length; j++) {
      contents[j].classList.remove('active');
    }

    btn.classList.add('active');
    var targetContent = parent.querySelector('#vf-mm-tab-' + tabName);
    if (targetContent) {
      targetContent.classList.add('active');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var megaItems = document.querySelectorAll('.vf-megamenu-item');
    megaItems.forEach(function (item) {
      item.addEventListener('mouseenter', function () {
        this.classList.add('is-hover');
      });
      item.addEventListener('mouseleave', function () {
        this.classList.remove('is-hover');
      });
    });
  });
</script>
