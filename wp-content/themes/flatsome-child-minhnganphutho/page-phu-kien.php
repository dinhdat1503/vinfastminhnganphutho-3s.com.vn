<?php
/**
 * Template Name: Phụ kiện xe - VinFast Minh Ngân Phú Thọ
 * Description: Trang danh mục và chi tiết Phụ kiện xe ô tô điện VinFast chính hãng chuẩn Mobile-First
 */

defined('ABSPATH') || exit;
get_header();

$catalogue = vfvp_accessory_catalogue();
$accessories = $catalogue['items'];
$dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : require __DIR__ . '/inc/dealer-profile.php';
$dealer_phone = preg_replace('/\D+/', '', $dealer['phone']);
?>

<div class="vf-acc-page-wrapper">

  <!-- 1. BREADCRUMB & HERO BANNER -->
  <div class="vf-acc-hero">
    <div class="container">
      <nav class="vf-acc-breadcrumb">
        <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current">Phụ kiện xe</span>
      </nav>

      <div class="vf-acc-hero-card">
        <div class="vf-acc-hero-text">
          <span class="vf-acc-hero-badge">VINFAST OFFICIAL ACCESSORIES</span>
          <h1 class="vf-acc-hero-title">THÊM PHONG CÁCH — TĂNG TRẢI NGHIỆM</h1>
          <p class="vf-acc-hero-desc">
            Khám phá trọn bộ Phụ kiện & Thiết bị sạc chính hãng dành riêng cho các dòng ô tô điện VinFast. Tối ưu trải nghiệm lái, bảo vệ xe trọn vẹn và thể hiện cá tính riêng.
          </p>
          <div class="vf-acc-hero-tags">
            <span class="tag">⚡ Thiết bị sạc AC 3.5kW - 11kW</span>
            <span class="tag">🛡️ Tấm che pin cao áp</span>
            <span class="tag">🚘 Mô hình xe đúc 1:18</span>
            <span class="tag">✨ Thảm sàn TPE & Phụ kiện</span>
          </div>
        </div>
        <div class="vf-acc-hero-img-wrap">
          <img src="<?php echo esc_url(content_url('/uploads/official_cars/vf5/vf5_41_banner.webp')); ?>" 
               alt="Phụ kiện VinFast" 
               class="vf-acc-hero-img"
               onerror="this.src='<?php echo esc_url(content_url('/uploads/official_cars/common/official_vf3.webp')); ?>'">
        </div>
      </div>
    </div>
  </div>

  <!-- 2. MAIN CONTAINER WITH SIDEBAR & PRODUCTS GRID -->
  <div class="container vf-acc-main-container">

    <!-- MOBILE SCROLLABLE FILTER CHIPS -->
    <div class="vf-acc-mobile-chips show-for-medium">
      <button class="vf-chip active" onclick="vfFilterCat('all', event)">Tất cả (<?php echo count($accessories); ?>)</button>
      <button class="vf-chip" onclick="vfFilterCat('mo-hinh', event)">Phong cách sống</button>
      <button class="vf-chip" onclick="vfFilterCat('thiet-bi-sac', event)">Thiết bị sạc</button>
      <button class="vf-chip" onclick="vfFilterCat('tam-che-pin', event)">Tấm che pin gầm</button>
      <button class="vf-chip" onclick="vfFilterCat('noi-that', event)">Thảm sàn & Nội thất</button>
      <button class="vf-chip" onclick="vfFilterCat('ngoai-that', event)">Ngoại thất & Tiện ích</button>
    </div>

    <div class="vf-acc-layout">

      <!-- LEFT SIDEBAR FILTER (DESKTOP / LAPTOP) -->
      <aside class="vf-acc-sidebar hide-for-medium">
        
        <!-- BLOCK 1: DANH MỤC SẢN PHẨM (REMOVED Gasoline & 2-Wheelers) -->
        <div class="vf-acc-sidebar-box">
          <h3 class="vf-acc-sidebar-title">DANH MỤC SẢN PHẨM</h3>
          <ul class="vf-acc-cat-list">
            <li class="active">
              <a href="javascript:void(0)" onclick="vfFilterCat('all', event)" id="cat-btn-all">
                <span>Sản phẩm mới</span>
                <span class="count"><?php echo count($accessories); ?></span>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)" onclick="vfFilterCat('mo-hinh', event)" id="cat-btn-mo-hinh">
                <span>Phong cách sống</span>
              </a>
            </li>
            <li class="has-sub">
              <a href="javascript:void(0)" onclick="vfFilterCat('thiet-bi-sac', event)" id="cat-btn-thiet-bi-sac">
                <span>Thiết bị sạc & Năng lượng</span>
              </a>
            </li>
            <li class="has-sub">
              <a href="javascript:void(0)" onclick="vfFilterCat('tam-che-pin', event)" id="cat-btn-tam-che-pin">
                <span>Phụ kiện ô tô điện</span>
              </a>
              <ul class="vf-acc-sub-cat">
                <li><a href="javascript:void(0)" onclick="vfFilterCat('tam-che-pin', event)">Tấm che pin cao áp</a></li>
                <li><a href="javascript:void(0)" onclick="vfFilterCat('noi-that', event)">Thảm lót sàn TPE</a></li>
                <li><a href="javascript:void(0)" onclick="vfFilterCat('ngoai-that', event)">Giá nóc & Bơm lốp</a></li>
              </ul>
            </li>
          </ul>
        </div>

        <!-- TƯ VẤN HOTLINE -->
        <div class="vf-acc-sidebar-cta">
          <div class="cta-icon">📞</div>
          <h4>Cần tư vấn phụ kiện?</h4>
          <p>Liên hệ đại lý để xác nhận phụ kiện phù hợp với xe.</p>
          <a href="tel:<?php echo esc_attr($dealer_phone); ?>" class="vf-btn vf-btn-primary" style="width:100%;">
            <?php echo esc_html($dealer['phone']); ?>
          </a>
        </div>

      </aside>

      <!-- RIGHT PRODUCT LIST CONTENT -->
      <main class="vf-acc-content">

        <!-- SEARCH & CAR FILTER BAR -->
        <div class="vf-acc-topbar">
          <div class="vf-acc-search-box">
            <input type="text" 
                   id="vf-acc-search-input" 
                   aria-label="Tìm kiếm phụ kiện"
                   placeholder="Tìm kiếm phụ kiện (VD: Mô hình VF 3, Bộ sạc, Thảm sàn...)" 
                   oninput="vfApplyAccessoryFilters()">
            <span class="search-icon">🔍</span>
          </div>

          <div class="vf-acc-sort-box vf-acc-car-picker">
            <label for="vf-acc-model-filter">Dòng xe</label>
            <select id="vf-acc-model-filter" onchange="vfApplyAccessoryFilters()">
              <option value="">Tất cả xe</option>
              <?php foreach ($catalogue['vehicles'] as $key => $name) : ?>
                <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($name); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="vf-acc-sort-box hide-for-small">
            <label for="vf-acc-sort-select">Hiển thị</label>
            <select id="vf-acc-sort-select" onchange="vfSortAccessories()">
              <option value="default">Mặc định</option>
              <option value="price-asc">Giá: Thấp đến Cao</option>
              <option value="price-desc">Giá: Cao đến Thấp</option>
              <option value="name">Tên sản phẩm A-Z</option>
            </select>
          </div>
        </div>

        <!-- PRODUCT GRID SHOWCASE (2x2 on Mobile, 3 columns on Desktop) -->
        <div class="vf-acc-grid" id="vf-acc-grid-list">
          <?php foreach ($accessories as $acc): ?>
            <div class="vf-acc-card" 
                 data-id="<?php echo esc_attr($acc['id']); ?>"
                 data-cat="<?php echo esc_attr($acc['cat_slug'] ?? 'all'); ?>"
                 data-models="<?php echo esc_attr(implode(' ', $acc['model_keys'])); ?>"
                 data-name="<?php echo esc_attr(mb_strtolower($acc['name'])); ?>"
                 data-price="<?php echo esc_attr($acc['price_num'] ?? 0); ?>">
              
              <div class="vf-acc-card-badge">
                <?php echo esc_html($acc['car_model'] ?? 'VinFast EV'); ?>
              </div>

              <div class="vf-acc-img-wrap" data-item="<?php echo esc_attr($acc['request_key']); ?>" onclick="vfOpenAccModal(this.dataset.item)">
                <img src="<?php echo esc_url($acc['image']); ?>" 
                     alt="<?php echo esc_attr($acc['name']); ?>" 
                     loading="lazy" 
                     class="vf-acc-img">
                <div class="vf-acc-overlay-btn">
                  <span>🔍 XEM CHI TIẾT</span>
                </div>
              </div>

              <div class="vf-acc-info">
                <span class="vf-acc-cat"><?php echo esc_html($acc['category']); ?></span>
                <h3 class="vf-acc-title" data-item="<?php echo esc_attr($acc['request_key']); ?>" onclick="vfOpenAccModal(this.dataset.item)">
                  <?php echo esc_html($acc['name']); ?>
                </h3>

                <div class="vf-acc-price-row">
                  <span class="vf-acc-price"><?php echo esc_html($acc['price']); ?></span>
                  <span class="vf-acc-stock <?php echo ($acc['stock'] ?? '') === 'Tạm hết hàng' ? 'out-of-stock' : 'in-stock'; ?>">
                    <?php echo esc_html($acc['stock'] ?? 'Còn hàng'); ?>
                  </span>
                </div>

                <div class="vf-acc-actions">
                  <button class="vf-btn vf-btn-outline vf-acc-detail-btn" data-item="<?php echo esc_attr($acc['request_key']); ?>" onclick="vfOpenAccModal(this.dataset.item)">
                    XEM CHI TIẾT
                  </button>
                  <button class="vf-btn vf-btn-primary vf-acc-buy-btn" data-item="<?php echo esc_attr($acc['request_key']); ?>" onclick="vfOpenOrderModal(this.dataset.item, this)">
                    ĐẶT MUA
                  </button>
                </div>
              </div>

            </div>
          <?php endforeach; ?>
        </div>

        <div class="vf-acc-no-results" id="vf-acc-no-results" style="display:none;">
          <div class="no-res-icon">📦</div>
          <h3>Không tìm thấy phụ kiện phù hợp</h3>
          <p>Thử đổi dòng xe, danh mục hoặc từ khóa.</p>
          <button class="vf-btn vf-btn-outline" onclick="vfResetFilters()">XÓA BỘ LỌC</button>
        </div>

      </main>

    </div>

  </div>

</div><!-- /vf-acc-page-wrapper -->

<!-- ============================================================
     3. PRODUCT DETAIL MODAL VIEWER (Matching Screenshot 2 & 3)
     ============================================================ -->
<div class="vf-modal-backdrop" id="vf-acc-modal-backdrop" onclick="vfCloseAccModal()">
  <div class="vf-modal-container vf-acc-modal-box" onclick="event.stopPropagation()">
    <button class="vf-modal-close" onclick="vfCloseAccModal()">×</button>
    
    <div class="vf-acc-detail-body" id="vf-acc-modal-content">
      <!-- Loaded dynamically via JavaScript -->
    </div>
  </div>
</div>

<!-- ============================================================
     4. QUICK ORDER / CONSULTATION MODAL
     ============================================================ -->
<div class="vf-modal-backdrop" id="vf-order-modal-backdrop" onclick="vfCloseOrderModal()">
  <div class="vf-modal-container vf-order-modal-box" role="dialog" aria-modal="true" aria-labelledby="vf-accessory-order-title" onclick="event.stopPropagation()">
    <button type="button" class="vf-modal-close" aria-label="Đóng biểu mẫu phụ kiện" onclick="vfCloseOrderModal()">×</button>
    
    <div class="vf-order-modal-head">
      <h3 id="vf-accessory-order-title">Gửi yêu cầu phụ kiện</h3>
      <p>Đại lý sẽ liên hệ để xác nhận phụ kiện và báo giá.</p>
    </div>

    <div class="vf-order-modal-body">
      <?php echo vfvp_render_acc_form(); ?>
    </div>
  </div>
</div>

<!-- ============================================================
     5. STICKY QUICK ACTION BAR (MOBILE ONLY)
     ============================================================ -->
<div class="vf-acc-sticky-bar show-for-small">
  <a href="tel:<?php echo esc_attr($dealer_phone); ?>" class="bar-btn call">
    <span class="icon">📞</span>
    <span>GỌI NGAY</span>
  </a>
  <a href="<?php echo esc_url(home_url('/du-toan-chi-phi/')); ?>" class="bar-btn calc">
    <span class="icon">📊</span>
    <span>DỰ TOÁN</span>
  </a>
  <button class="bar-btn order" onclick="vfOpenModal('modal-laythu')">
    <span class="icon">🚗</span>
    <span>LÁI THỬ NGAY</span>
  </button>
</div>

<script>
const vfAccData = <?php echo wp_json_encode((object) $accessories, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const vfAccVehicles = <?php echo wp_json_encode((object) $catalogue['vehicles'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const vfAccPhone = <?php echo wp_json_encode(['tel' => $dealer_phone, 'label' => $dealer['phone']], JSON_HEX_TAG); ?>;
let vfAccCategory = 'all';

function vfFilterCat(catSlug, evt) {
  if (evt) evt.preventDefault();
  vfAccCategory = catSlug;
  document.querySelectorAll('.vf-acc-cat-list a, .vf-chip').forEach(el => el.classList.remove('active'));
  const active = evt?.currentTarget || document.querySelector('#cat-btn-all');
  active?.classList.add('active');
  vfApplyAccessoryFilters();
}

function vfApplyAccessoryFilters() {
  const query = document.getElementById('vf-acc-search-input').value.toLowerCase().trim();
  const model = document.getElementById('vf-acc-model-filter').value;
  let count = 0;
  document.querySelectorAll('.vf-acc-card').forEach(card => {
    const matches = (vfAccCategory === 'all' || card.dataset.cat === vfAccCategory)
      && (!model || card.dataset.models.split(' ').includes(model))
      && card.dataset.name.includes(query);
    card.style.display = matches ? '' : 'none';
    if (matches) count++;
  });
  document.getElementById('vf-acc-no-results').style.display = count ? 'none' : 'block';
}

function vfSortAccessories() {
  var mode = document.getElementById('vf-acc-sort-select').value;
  var grid = document.getElementById('vf-acc-grid-list');
  var cards = Array.from(grid.children);

  cards.sort(function(a, b) {
    var priceA = parseInt(a.getAttribute('data-price')) || 0;
    var priceB = parseInt(b.getAttribute('data-price')) || 0;
    var nameA = a.getAttribute('data-name') || '';
    var nameB = b.getAttribute('data-name') || '';

    if (mode === 'price-asc') return priceA - priceB;
    if (mode === 'price-desc') return priceB - priceA;
    if (mode === 'name') return nameA.localeCompare(nameB);
    return parseInt(a.getAttribute('data-id')) - parseInt(b.getAttribute('data-id'));
  });

  cards.forEach(function(card) { grid.appendChild(card); });
}

function vfResetFilters() {
  document.getElementById('vf-acc-search-input').value = '';
  document.getElementById('vf-acc-model-filter').value = '';
  vfFilterCat('all');
  document.querySelector('.vf-acc-mobile-chips .vf-chip')?.classList.add('active');
}

function vfAccText(value) {
  const escapes = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(value ?? '').replace(/[&<>"']/g, character => escapes[character]);
}

function vfOpenAccModal(accId) {
  const item = vfAccData[accId];
  if (!item) return;

  var modalContent = document.getElementById('vf-acc-modal-content');
  
  // Render Colors swatches if available
  var colorsHtml = '';
  if (item.colors && item.colors.length > 0) {
    colorsHtml += '<div class="vf-modal-colors"><label>Chọn màu sắc:</label><div class="swatch-group">';
    item.colors.forEach(function(c, idx) {
      if (!/^#[a-f0-9]{6}$/i.test(c.code)) return;
      colorsHtml += '<button type="button" class="swatch-btn ' + (idx === 0 ? 'active' : '') + '" style="background-color:' + c.code + ';" aria-label="' + vfAccText(c.name) + '" data-image="' + vfAccText(c.img) + '" onclick="vfSelectSwatch(this, this.dataset.image)"></button>';
    });
    colorsHtml += '</div></div>';
  }

  // Render Specifications table
  var specsHtml = '';
  if (item.specs) {
    specsHtml += '<div class="vf-modal-specs-box"><h4>Thông số kỹ thuật sản phẩm</h4><table class="vf-modal-specs-table"><tbody>';
    for (var key in item.specs) {
      specsHtml += '<tr><th>' + vfAccText(key) + '</th><td>' + vfAccText(item.specs[key]) + '</td></tr>';
    }
    specsHtml += '</tbody></table></div>';
  }

  // Related products (Sản phẩm tương tự - Matching screenshot 3)
  var related = Object.values(vfAccData).filter(x => x.request_key !== accId).slice(0, 3);
  var relatedHtml = '<div class="vf-modal-related"><h4>Sản phẩm tương tự</h4><div class="vf-related-grid">';
  related.forEach(function(rel) {
    relatedHtml += '<div class="vf-related-card" data-item="' + vfAccText(rel.request_key) + '" onclick="vfOpenAccModal(this.dataset.item)">' +
      '<div class="img-box"><img src="' + vfAccText(rel.image) + '" alt="' + vfAccText(rel.name) + '"></div>' +
      '<div class="title">' + vfAccText(rel.name) + '</div>' +
      '<div class="price">' + vfAccText(rel.price) + '</div>' +
    '</div>';
  });
  relatedHtml += '</div></div>';

  var html = 
    '<div class="vf-acc-modal-inner">' +
      '<!-- LEFT GALLERY -->' +
      '<div class="vf-modal-left">' +
        '<div class="vf-modal-main-img-box">' +
          '<img src="' + vfAccText(item.image) + '" id="vf-modal-target-img" alt="' + vfAccText(item.name) + '">' +
        '</div>' +
      '</div>' +

      '<!-- RIGHT DETAIL INFO -->' +
      '<div class="vf-modal-right">' +
        '<div class="vf-modal-breadcrumb">' + vfAccText(item.category) + ' / Chi tiết sản phẩm</div>' +
        '<h2 class="vf-modal-title">' + vfAccText(item.name) + '</h2>' +
        '<div class="vf-modal-price">' + vfAccText(item.price) + '</div>' +
        
        colorsHtml +

        '<div class="vf-modal-desc-box">' +
          '<h4>Mô tả sản phẩm</h4>' +
          '<p>' + vfAccText(item.desc) + '</p>' +
        '</div>' +

        '<div class="vf-modal-buy-box">' +
          '<div class="buy-head">Đặt sản phẩm</div>' +
          '<div class="buy-summary">' +
            '<img src="' + vfAccText(item.image) + '" class="thumb" alt="">' +
            '<div class="buy-price-text">Giá tham khảo <strong>' + vfAccText(item.price) + '</strong></div>' +
          '</div>' +
          '<div class="buy-actions">' +
            '<button type="button" class="vf-btn vf-btn-primary" style="width:100%; height:44px;" data-item="' + vfAccText(item.request_key) + '" onclick="vfCloseAccModal(); vfOpenOrderModal(this.dataset.item);">' +
              'MUA NGAY' +
            '</button>' +
            '<a href="tel:' + vfAccText(vfAccPhone.tel) + '" class="vf-btn vf-btn-outline" style="width:100%; height:44px; text-align:center; display:block; line-height:42px; text-decoration:none;">' +
              'TƯ VẤN HOTLINE ' + vfAccText(vfAccPhone.label) +
            '</a>' +
          '</div>' +
        '</div>' +

      '</div>' +
    '</div>' +

    specsHtml +
    relatedHtml;

  modalContent.innerHTML = html;
  document.getElementById('vf-acc-modal-backdrop').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function vfSelectSwatch(btn, imgUrl) {
  var btns = btn.parentElement.querySelectorAll('.swatch-btn');
  btns.forEach(function(b) { b.classList.remove('active'); });
  btn.classList.add('active');
  
  var targetImg = document.getElementById('vf-modal-target-img');
  if (targetImg && imgUrl) {
    targetImg.src = imgUrl;
  }
}

function vfCloseAccModal() {
  document.getElementById('vf-acc-modal-backdrop').classList.remove('active');
  document.body.style.overflow = '';
}

const vfOrderModal = document.getElementById('vf-order-modal-backdrop');
const vfOrderForm = vfOrderModal.querySelector('form');
const vfOrderModel = vfOrderForm?.querySelector('#vf-accessory-model');
const vfFallbackForm = vfOrderModal.querySelector('[data-vf-accessory-fallback]');
let vfOrderTrigger;

function vfOpenOrderModal(key, trigger = document.activeElement) {
  const item = vfAccData[key];
  if (!item || !vfOrderForm || !vfOrderModel) return;

  vfOrderTrigger = trigger;
  vfOrderForm.querySelector('[name="accessory-id"], [name="accessory_id"]').value = key;
  vfOrderForm.querySelector('#vf-cf7-acc-name').value = item.name;
  vfOrderForm.querySelector('#vf-cf7-acc-price').value = item.price;
  const model = document.getElementById('vf-acc-model-filter').value;
  const options = item.model_keys.map(code => new Option(vfAccVehicles[code], code));
  if (item.consultation) options.push(new Option(item.consultation, 'other'));
  vfOrderModel.replaceChildren(new Option('Chọn dòng xe', ''), ...options);
  vfOrderModel.value = item.model_keys.includes(model) ? model : '';

  const status = vfOrderForm.querySelector('[data-vf-accessory-status]');
  if (status) status.hidden = true;
  vfOrderModal.classList.add('active');
  document.body.style.overflow = 'hidden';
  vfOrderModal.querySelector('.vf-modal-close').focus({ preventScroll: true });
}

function vfCloseOrderModal() {
  vfOrderModal.classList.remove('active');
  document.body.style.overflow = '';
  if (vfOrderTrigger?.getClientRects().length) vfOrderTrigger.focus();
}

vfOrderModal.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    event.preventDefault();
    vfCloseOrderModal();
  }
  if (event.key !== 'Tab') return;
  const controls = Array.from(vfOrderModal.querySelectorAll('button, input, select, textarea, a[href]'))
    .filter(control => !control.disabled && control.tabIndex >= 0 && control.getClientRects().length);
  const first = controls[0];
  const last = controls.at(-1);
  if ((event.shiftKey && event.target === first) || (!event.shiftKey && event.target === last)) {
    event.preventDefault();
    (event.shiftKey ? last : first).focus();
  }
});

vfFallbackForm?.addEventListener('submit', async event => {
  event.preventDefault();
  const submit = vfFallbackForm.querySelector('button[type="submit"]');
  if (submit.disabled) return;
  const feedback = vfFallbackForm.querySelector('[data-vf-accessory-status]');
  const failure = 'Chưa gửi được yêu cầu phụ kiện. Vui lòng thử lại sau.';
  submit.disabled = true;
  feedback.hidden = true;
  try {
    const result = await fetch(vfFallbackForm.getAttribute('action'), { method: 'POST', body: new FormData(vfFallbackForm) });
    const payload = await result.json();
    if (result.ok && payload.success === true) {
      vfFallbackForm.querySelectorAll('[name="name"], [name="phone"], [name="note"]').forEach(input => { input.value = ''; });
    }
    feedback.textContent = payload.data?.message || failure;
  } catch {
    feedback.textContent = failure;
  } finally {
    feedback.hidden = false;
    submit.disabled = false;
  }
});
</script>

<?php get_footer(); ?>
