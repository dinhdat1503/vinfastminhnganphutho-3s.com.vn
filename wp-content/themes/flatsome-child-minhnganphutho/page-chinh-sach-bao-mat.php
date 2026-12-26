<?php
/**
 * Template Name: Chính sách bảo mật - VinFast Minh Ngân Phú Thọ
 * Description: Trang chính sách bảo mật thông tin khách hàng VinFast chuẩn Mobile-First Responsive
 */

get_header();
$mn_dealer = function_exists('vfvp_get_dealer_profile') ? vfvp_get_dealer_profile() : ['name' => 'VinFast Minh Ngân Phú Thọ 3S', 'phone' => '0981 33 55 22', 'address' => 'Đường Nguyễn Tất Thành, Phường Thanh Miếu, TP. Việt Trì, Tỉnh Phú Thọ', 'contact_email' => 'kinhdoanh@vinfastminhnganphutho-3s.com.vn'];
$mn_dealer_name = (string) ($mn_dealer['name'] ?? 'VinFast Minh Ngân Phú Thọ 3S');
$mn_dealer_email = (string) ($mn_dealer['contact_email'] ?? 'kinhdoanh@vinfastminhnganphutho-3s.com.vn');
?>

<div class="vf-privacy-wrapper">
  
  <!-- HERO BANNER -->
  <section class="vf-privacy-hero">
    <div class="container vf-privacy-hero-inner">
      <span class="vf-privacy-badge">CHÍNH SÁCH PHÁP LÝ & BẢO MẬT</span>
      <h1 class="vf-privacy-hero-title">Chính Sách Bảo Mật Thông Tin</h1>
      <p class="vf-privacy-hero-subtitle">
        <?php echo esc_html($mn_dealer_name); ?> cam kết bảo vệ dữ liệu cá nhân và sự riêng tư của Quý khách theo tiêu chuẩn bảo mật cao nhất và các quy định pháp luật hiện hành của Việt Nam.
      </p>
      <div class="vf-privacy-meta">
        <span>🕒 Cập nhật lần cuối: Tháng 03/2026</span>
        <span>•</span>
        <span>🔒 Bảo mật chuẩn SSL 256-bit</span>
      </div>
    </div>
  </section>

  <!-- MAIN CONTENT CONTAINER -->
  <div class="container vf-privacy-container">
    <div class="vf-privacy-layout">
      
      <!-- STICKY TABLE OF CONTENTS -->
      <aside class="vf-privacy-sidebar">
        <div class="vf-privacy-toc-card">
          <h3 class="vf-privacy-toc-title">Mục lục nội dung</h3>
          <nav class="vf-privacy-toc-nav">
            <a href="#muc-dich" class="vf-privacy-toc-link">1. Mục đích thu thập dữ liệu</a>
            <a href="#pham-vi-thu-thap" class="vf-privacy-toc-link">2. Phạm vi thông tin thu thập</a>
            <a href="#pham-vi-su-dung" class="vf-privacy-toc-link">3. Phạm vi sử dụng thông tin</a>
            <a href="#thoi-gian-luu-tru" class="vf-privacy-toc-link">4. Thời gian lưu trữ dữ liệu</a>
            <a href="#chia-se-thong-tin" class="vf-privacy-toc-link">5. Cam kết chia sẻ thông tin</a>
            <a href="#quyen-khach-hang" class="vf-privacy-toc-link">6. Quyền của Quý khách hàng</a>
            <a href="#an-toan-bao-mat" class="vf-privacy-toc-link">7. Biện pháp an toàn & Bảo mật</a>
            <a href="#lien-he" class="vf-privacy-toc-link">8. Thông tin liên hệ giải đáp</a>
          </nav>
        </div>
      </aside>

      <!-- ARTICLE BODY -->
      <main class="vf-privacy-content">

        <!-- 1. MỤC ĐÍCH -->
        <section class="vf-privacy-section" id="muc-dich">
          <div class="vf-sec-header">
            <span class="vf-sec-num">01</span>
            <h2>Mục đích thu thập dữ liệu cá nhân</h2>
          </div>
          <p><?php echo esc_html($mn_dealer_name); ?> thu thập và xử lý thông tin cá nhân của Quý khách nhằm phục vụ các mục đích sau:</p>
          <ul class="vf-check-list">
            <li>Tư vấn chi tiết thông số kỹ thuật, bảng giá lăn bánh và chính sách ưu đãi xe ô tô điện VinFast.</li>
            <li>Sắp xếp lịch hẹn lái thử xe tại showroom hoặc lái thử tận nhà theo yêu cầu của Quý khách.</li>
            <li>Hỗ trợ thủ tục đặt cọc, ký hợp đồng mua bán, đăng ký biển số và bàn giao xe chính hãng.</li>
            <li>Hướng dẫn và thực hiện các dịch vụ hậu mãi, bảo dưỡng định kỳ, cứu hộ pin 24/7 và cập nhật phần mềm xe.</li>
            <li>Cung cấp thông tin về các trạm sạc V-GREEN mới nhất trên địa bàn Vĩnh Phúc và khu vực lân cận.</li>
          </ul>
        </section>

        <!-- 2. PHẠM VI THU THẬP -->
        <section class="vf-privacy-section" id="pham-vi-thu-thap">
          <div class="vf-sec-header">
            <span class="vf-sec-num">02</span>
            <h2>Phạm vi thông tin thu thập</h2>
          </div>
          <p>Tùy theo nhu cầu dịch vụ mà Quý khách thực hiện trên website, chúng tôi có thể thu thập các thông tin bao gồm:</p>
          <div class="vf-info-grid">
            <div class="vf-info-card">
              <h4>👤 Thông tin định danh</h4>
              <p>Họ và tên, số điện thoại liên lạc, địa chỉ email, địa chỉ cư trú hoặc nơi nhận xe.</p>
            </div>
            <div class="vf-info-card">
              <h4>🚗 Thông tin xe quan tâm</h4>
              <p>Mẫu xe mong muốn (VF 3, VF 5, VF 6, VF 7, VF 8, VF 9...), màu sắc lựa chọn, thời gian dự kiến nhận xe.</p>
            </div>
            <div class="vf-info-card">
              <h4>🌐 Dữ liệu kỹ thuật & Truy cập</h4>
              <p>Địa chỉ IP, loại trình duyệt, thiết bị truy cập, thời gian lưu lại trên trang nhằm tối ưu trải nghiệm duyệt web.</p>
            </div>
          </div>
        </section>

        <!-- 3. PHẠM VI SỬ DỤNG -->
        <section class="vf-privacy-section" id="pham-vi-su-dung">
          <div class="vf-sec-header">
            <span class="vf-sec-num">03</span>
            <h2>Phạm vi sử dụng thông tin</h2>
          </div>
          <p>
            Chúng tôi chỉ sử dụng thông tin của Quý khách cho mục đích nội bộ của đại lý <?php echo esc_html($mn_dealer_name); ?> và kết nối với hệ thống VinFast Auto Việt Nam. Chúng tôi cam kết <strong>không mua bán, cho thuê, trao đổi thông tin khách hàng</strong> cho bất kỳ bên thứ ba độc lập nào vì mục đích thương mại riêng của họ.
          </p>
        </section>

        <!-- 4. THỜI GIAN LƯU TRỮ -->
        <section class="vf-privacy-section" id="thoi-gian-luu-tru">
          <div class="vf-sec-header">
            <span class="vf-sec-num">04</span>
            <h2>Thời gian lưu trữ dữ liệu</h2>
          </div>
          <p>
            Dữ liệu cá nhân của Quý khách sẽ được lưu trữ an toàn trên máy chủ của VinFast cho đến khi có yêu cầu hủy bỏ từ chính Quý khách, hoặc theo thời hạn quy định bắt buộc của pháp luật về lưu trữ hồ sơ thương mại và hợp đồng.
          </p>
        </section>

        <!-- 5. CHIA SẺ THÔNG TIN -->
        <section class="vf-privacy-section" id="chia-se-thong-tin">
          <div class="vf-sec-header">
            <span class="vf-sec-num">05</span>
            <h2>Cam kết chia sẻ thông tin</h2>
          </div>
          <p>Thông tin chỉ được cung cấp cho bên thứ ba trong các trường hợp giới hạn sau:</p>
          <ul class="vf-check-list">
            <li>Các đối tác tài chính, ngân hàng liên kết khi Quý khách yêu cầu gói hỗ trợ trả góp lãi suất ưu đãi.</li>
            <li>Các đơn vị vận chuyển hoặc đối tác cứu hộ pin trong trường hợp hỗ trợ khẩn cấp.</li>
            <li>Khi có yêu cầu bằng văn bản từ cơ quan pháp luật có thẩm quyền của Nhà nước Việt Nam.</li>
          </ul>
        </section>

        <!-- 6. QUYỀN CỦA KHÁCH HÀNG -->
        <section class="vf-privacy-section" id="quyen-khach-hang">
          <div class="vf-sec-header">
            <span class="vf-sec-num">06</span>
            <h2>Quyền của Quý khách hàng đối với dữ liệu</h2>
          </div>
          <p>Quý khách có toàn quyền kiểm soát dữ liệu cá nhân của mình, bao gồm:</p>
          <div class="vf-rights-tags">
            <span class="vf-tag">✓ Quyền yêu cầu kiểm tra dữ liệu</span>
            <span class="vf-tag">✓ Quyền chỉnh sửa thông tin</span>
            <span class="vf-tag">✓ Quyền xóa hoặc hủy đăng ký</span>
            <span class="vf-tag">✓ Quyền từ chối nhận tin quảng cáo</span>
          </div>
        </section>

        <!-- 7. AN TOÀN & BẢO MẬT -->
        <section class="vf-privacy-section" id="an-toan-bao-mat">
          <div class="vf-sec-header">
            <span class="vf-sec-num">07</span>
            <h2>Biện pháp an toàn & Bảo mật công nghệ</h2>
          </div>
          <p>
            Website <?php echo esc_html($mn_dealer_name); ?> được áp dụng chứng chỉ mã hóa dữ liệu SSL (Secure Socket Layer) 256-bit chuẩn quốc tế, giúp bảo vệ toàn diện các thông tin gửi đi từ trình duyệt của Quý khách đến máy chủ, ngăn chặn mọi hình thức can thiệp trái phép.
          </p>
        </section>

        <!-- 8. LIÊN HỆ -->
        <section class="vf-privacy-section vf-contact-sec" id="lien-he">
          <div class="vf-sec-header">
            <span class="vf-sec-num">08</span>
            <h2>Thông tin liên hệ & Hỗ trợ bảo mật</h2>
          </div>
          <div class="vf-contact-box">
            <p>Nếu Quý khách có bất kỳ câu hỏi, khiếu nại hoặc yêu cầu nào liên quan đến chính sách bảo mật, vui lòng liên hệ:</p>
            <div class="vf-contact-grid">
              <div class="vf-contact-item">
                <span class="label">🏢 Đơn vị:</span>
                <strong><?php echo esc_html($mn_dealer['name']); ?></strong>
              </div>
              <div class="vf-contact-item">
                <span class="label">📍 Địa chỉ:</span>
                <strong><?php echo esc_html($mn_dealer['address']); ?></strong>
              </div>
              <div class="vf-contact-item">
                <span class="label">📞 Hotline bán hàng:</span>
                <strong><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9]/', '', $mn_dealer['phone'])); ?>"><?php echo esc_html($mn_dealer['phone']); ?></a></strong>
              </div>
              <div class="vf-contact-item">
                <span class="label">✉️ Email hỗ trợ:</span>
                <strong><a href="mailto:<?php echo esc_attr($mn_dealer_email); ?>"><?php echo esc_html($mn_dealer_email); ?></a></strong>
              </div>
            </div>
          </div>
        </section>

      </main>
    </div>
  </div>

</div>

<style>
/* PRIVACY POLICY PAGE CSS STYLING */
.vf-privacy-wrapper {
  background: #F8FAFC;
  font-family: 'VinFast Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  color: #1E293B;
  padding-bottom: 70px;
}

.vf-privacy-hero {
  background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 60%, #2563EB 100%);
  color: #ffffff;
  padding: 60px 20px 70px;
  text-align: center;
}

.vf-privacy-hero-inner {
  max-width: 820px;
  margin: 0 auto;
}

.vf-privacy-badge {
  display: inline-block;
  background: rgba(255, 255, 255, 0.15);
  color: #93C5FD;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 1px;
  padding: 6px 14px;
  border-radius: 99px;
  margin-bottom: 16px;
  text-transform: uppercase;
}

.vf-privacy-hero-title {
  color: #ffffff !important;
  font-size: 36px;
  font-weight: 800;
  margin-bottom: 16px;
  line-height: 1.25;
}

.vf-privacy-hero-subtitle {
  color: #E2E8F0;
  font-size: 16px;
  line-height: 1.6;
  margin-bottom: 24px;
}

.vf-privacy-meta {
  display: flex;
  justify-content: center;
  gap: 12px;
  font-size: 13px;
  color: #93C5FD;
  font-weight: 500;
}

.vf-privacy-container {
  max-width: 1200px;
  margin: -30px auto 0;
  padding: 0 20px;
}

.vf-privacy-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 32px;
  align-items: start;
}

/* SIDEBAR TOC */
.vf-privacy-toc-card {
  background: #ffffff;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
  border: 1px solid #E2E8F0;
  position: sticky;
  top: 90px;
}

.vf-privacy-toc-title {
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 2px solid #2563EB;
  color: #0F172A;
}

.vf-privacy-toc-nav {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vf-privacy-toc-link {
  color: #475569;
  font-size: 13.5px;
  line-height: 1.4;
  padding: 8px 10px;
  border-radius: 6px;
  text-decoration: none !important;
  transition: all 0.2s ease;
}

.vf-privacy-toc-link:hover {
  background: #EFF6FF;
  color: #2563EB;
  font-weight: 600;
  transform: translateX(3px);
}

/* CONTENT STYLES */
.vf-privacy-content {
  background: #ffffff;
  border-radius: 12px;
  padding: 40px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
  border: 1px solid #E2E8F0;
}

.vf-privacy-section {
  margin-bottom: 40px;
  padding-bottom: 30px;
  border-bottom: 1px solid #F1F5F9;
}

.vf-privacy-section:last-child {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.vf-sec-header {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
}

.vf-sec-num {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  background: #EFF6FF;
  color: #2563EB;
  font-weight: 800;
  font-size: 14px;
  border-radius: 8px;
}

.vf-sec-header h2 {
  font-size: 20px;
  font-weight: 700;
  color: #0F172A;
  margin: 0;
}

.vf-privacy-section p {
  color: #475569;
  font-size: 15px;
  line-height: 1.7;
  margin-bottom: 14px;
}

.vf-check-list {
  list-style: none;
  padding: 0;
  margin: 12px 0;
}

.vf-check-list li {
  position: relative;
  padding-left: 26px;
  font-size: 14.5px;
  color: #334155;
  line-height: 1.6;
  margin-bottom: 10px;
}

.vf-check-list li::before {
  content: "✓";
  position: absolute;
  left: 0;
  top: 0;
  color: #2563EB;
  font-weight: 800;
}

.vf-info-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-top: 18px;
}

.vf-info-card {
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  padding: 18px;
}

.vf-info-card h4 {
  font-size: 15px;
  font-weight: 700;
  color: #1E293B;
  margin-bottom: 8px;
}

.vf-info-card p {
  font-size: 13.5px;
  color: #64748B;
  line-height: 1.5;
  margin-bottom: 0;
}

.vf-rights-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 14px;
}

.vf-tag {
  background: #F0FDF4;
  color: #166534;
  border: 1px solid #BBF7D0;
  font-size: 13px;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 6px;
}

.vf-contact-box {
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 10px;
  padding: 24px;
  margin-top: 14px;
}

.vf-contact-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
  margin-top: 16px;
}

.vf-contact-item {
  font-size: 14px;
}

.vf-contact-item .label {
  display: block;
  font-size: 12px;
  color: #64748B;
  margin-bottom: 4px;
}

.vf-contact-item strong {
  color: #0F172A;
}

.vf-contact-item strong a {
  color: #2563EB;
  text-decoration: none;
}

/* RESPONSIVE MOBILE-FIRST */
@media (max-width: 768px) {
  .vf-privacy-hero {
    padding: 40px 16px 50px;
  }
  .vf-privacy-hero-title {
    font-size: 26px;
  }
  .vf-privacy-hero-subtitle {
    font-size: 14px;
  }
  .vf-privacy-meta {
    flex-direction: column;
    gap: 4px;
  }
  .vf-privacy-meta span:nth-child(2) {
    display: none;
  }
  .vf-privacy-layout {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  .vf-privacy-sidebar {
    display: none; /* Hide sidebar TOC on small mobile for clean readability */
  }
  .vf-privacy-content {
    padding: 24px 18px;
  }
  .vf-info-grid {
    grid-template-columns: 1fr;
  }
  .vf-contact-grid {
    grid-template-columns: 1fr;
  }
}
</style>

<?php get_footer(); ?>
