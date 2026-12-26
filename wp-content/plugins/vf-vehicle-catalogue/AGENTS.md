# AGENTS.md — VF Vehicle Catalogue

Phạm vi gồm plugin này và `includes/`. Đọc [quy tắc gốc](../../../AGENTS.md), [Catalogue và Admin](../../../docs/code/CATALOGUE_ADMIN.md) cùng [REST và AJAX](../../../docs/code/REST_AJAX.md) khi tác động đầu ra công khai.

- So khớp `vf-vehicle-catalogue.php` với bridge `inc/car-product/catalogue-bootstrap.php` của child theme để xác định thứ tự nạp. Kiểm callback, CPT, taxonomy và route có bị đăng ký trùng qua hai đường nạp.
- Thay đổi field đi từ metabox và validation qua repository tới caller đã xác nhận. Giữ Product chủ quản, slug và mã phiên bản hiện có. Seed hỗ trợ dữ liệu cũ và fallback có kiểm chứng.
- Dùng chính sách giá của `VF_Vehicle_Repository` và DTO của REST. Kiểm Product nháp, `BLOCKED`, field trống và cấu hình giá thiếu duyệt trước khi kết luận.
- Chạy PHP lint cho file đổi, hồi quy danh mục hoặc API phù hợp và lưu kết quả theo [test strategy](../../../docs/TEST_STRATEGY.md).
