# Context Memory — trạng thái hiện tại

> File này là **bộ nhớ bối cảnh giữa các phiên làm việc**. Cập nhật khi trạng thái đổi,
> không dùng để chép lại kế hoạch dài (xem [`00-master-plan.md`](00-master-plan.md)).
> Ngày ghi ở dạng tuyệt đối (YYYY-MM-DD).

---

## ⛔ RÀNG BUỘC BẤT BIẾN — luôn nhớ trong mọi phiên

1. **View chỉ là View thuần tuý.**
   File trong `php/views/` là presentational/dumb UI: chỉ nhận biến đã được chuẩn bị sẵn và in ra HTML.
   **Không** business logic, **không** tính toán dữ liệu nặng, **không** gọi API/query trực tiếp trong file View.

2. **Thao tác trên web TUYỆT ĐỐI không load lại trang.**
   100% xử lý bằng JavaScript: `fetch`/AJAX để lấy dữ liệu, thao tác DOM để cập nhật UI cục bộ.
   Mọi `submit`/`click` điều hướng phải `event.preventDefault()` để chặn hành vi tải lại mặc định của trình duyệt.

3. **Không ghi vào CSDL ZKTime.** Ứng dụng chỉ `SELECT`. Xem [`database-safety.md`](../rules/database-safety.md).

4. **File Excel xuất ra phải giữ trùng khớp với bản .NET gốc** (header, thứ tự cột, màu, định dạng ngày/giờ).

---

## Sprint / Task đang làm

- **Sprint hiện tại:** Phase 1 — hoàn thiện tính năng cốt lõi (xem theo ngày + xuất Excel).
- **Task đang mở:**
  - [ ] Chuyển trang `Daily` sang mô hình không-reload: thêm endpoint JSON + file JS riêng.
  - [ ] Gỡ logic khỏi `php/views/daily.php` (đang gọi trực tiếp `App\ShiftClassifier` trong vòng lặp render).
  - [ ] Gỡ `<script>` inline khỏi `php/views/home.php` (hiệu ứng logo) ra file JS riêng.

## Blockers

| Blocker | Chi tiết | Ai/điều gì gỡ được |
|---|---|---|
| Không kiểm chứng được dữ liệu thật khi ngoài mạng nội bộ | SQL Server `10.0.60.33` chỉ truy cập được trong LAN công ty | Cần chạy/test trong mạng nội bộ |
| Chưa có bộ test | Không có PHPUnit, không có fixture | Cần quyết định có đưa test vào Phase 2 không |

## Decision Log

| Ngày | Quyết định | Lý do | Hệ quả |
|---|---|---|---|
| — (trước khi có file này) | Port ASP.NET Core → **PHP thuần**, không dùng framework | Chạy trực tiếp trên Laragon/Apache sẵn có, không cần runtime .NET | Phải tự viết router, render view, không có DI/ORM |
| — | Dùng **PhpSpreadsheet** thay ClosedXML | Tương đương gần nhất trong hệ sinh thái PHP | Cần map thủ công style/màu để khớp file .NET |
| — | Truy vấn **thẳng view `[Attendance Report]`**, không map entity | View đã tổng hợp sẵn, không cần ORM | Phụ thuộc vào schema do hệ thống ZKTeco sở hữu |
| — | Logic phân ca gom vào **một** class `App\ShiftClassifier` | Web và Excel phải cho cùng kết quả | Mọi thay đổi quy tắc ca chỉ sửa ở một nơi |
| 2026-08-22 | Khởi tạo `.claude/plans` + `.claude/rules` + `.claudeignore` | Chuẩn hoá quy trình và tiết kiệm token khi quét dự án | Các phiên sau đọc rules trước khi sửa code |
