# Backlog — việc để sau

Ghi lại các việc đã nhận ra nhưng chưa làm ngay (không chặn việc hiện tại,
không đủ quan trọng để làm luôn). Khi nhận việc mới, thêm vào đúng mục; khi
làm xong, xoá khỏi đây.

## Giao diện — để sau

1. **Tiêu đề tab cụt " -" ở trang module**: một số view module dựng
   `$seoTitle` kiểu `"{tên}".' - '.setting('site_name')` — khi `site_name`
   trống, tiêu đề tab còn dư " -" ở cuối. Sửa tập trung ở layout (hoặc helper
   dùng chung) thay vì sửa lặp lại từng view, và test lại mọi route public để
   bắt hết các chỗ bị ảnh hưởng.
2. **Trang chi tiết sản phẩm**: thêm nút "Liên hệ đặt hàng" dự phòng cho
   trường hợp không có hotline/Zalo (cả 2 đều trống) — không để core
   `Contact` biết đến module Products (giữ đúng nguyên tắc core không biết
   tên module).
3. **Lưới sản phẩm trên mobile**: đổi sang 2 cột thay vì 1 cột như hiện tại.
4. **Sản phẩm "Liên hệ"**: trang chi tiết đang hiện trùng nhãn tình trạng
   ("Liên hệ" ở cả giá và badge tình trạng kho) — bỏ nhãn tình trạng khi đã
   hiện giá "Liên hệ".
5. **Thẻ sản phẩm có khuyến mãi**: hiện thêm giá gốc gạch ngang bên cạnh giá
   khuyến mãi (hiện tại thẻ sản phẩm chỉ có badge "-x%", trang chi tiết đã có
   giá gốc gạch ngang).
6. **Ô "Chưa có ảnh"**: đổi chữ placeholder sang icon SVG cho đỡ thô.

## Kỹ thuật — để sau

- Xoá cache sitemap (`Cache::remember('sitemap.xml', ...)`) ngay khi đăng/sửa
  nội dung (Post, StaticPage, module nào có `registerSitemapUrls`) — hiện
  sitemap chỉ tự làm mới sau khi cache hết hạn (1 giờ), không invalidate chủ động.
- CSP nonce cho inline `<script>` (JSON-LD, v.v.) — hiện chưa có Content-Security-Policy.
- `starter:export` — lệnh Artisan xuất bản sạch gửi khách, tự loại
  `app/Modules/{module}` và `resources/themes/*/modules/{module}` của module
  đang tắt (đã nhắc tới trong `docs/STANDARDS.md`, chưa triển khai).
