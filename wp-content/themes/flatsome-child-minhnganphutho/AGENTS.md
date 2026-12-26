# AGENTS.md — Flatsome Child Minh Ngân Phú Thọ

Phạm vi gồm child theme này. Đọc [quy tắc gốc](../../../AGENTS.md) và [bảng hướng dẫn theo phần](../../../docs/CODE_STANDARDS.md).

- Xác minh template router, hook thực và endpoint trước khi chọn file. Logic dùng chung của các form, phí và hồ sơ giá nằm trong `inc/`. Template nhận giá trị đã được repository hoặc module nghiệp vụ chọn.
- Lượt backend giới hạn template ở điểm đọc dữ liệu cần thiết. Dùng chính sách giá từ plugin catalogue. Với code giá lịch sử hoặc form, đọc hướng dẫn module tương ứng trong bảng tra.
- Lượt giao diện theo [chuẩn UI/UX](../../../docs/UI_UX_STANDARDS.md). Giữ convention selector, CSS và enqueue. Kiểm đường dẫn media hiện có, số lần nạp tài nguyên và hành vi khi đổi viewport ở phần thực sự bị tác động.
- Trước bàn giao, chạy ca ở route thực, kiểm console hoặc mã HTTP liên quan và lưu kết quả vào handoff. Với lỗi cũ, gắn diff với ca tái hiện đã ghi.
