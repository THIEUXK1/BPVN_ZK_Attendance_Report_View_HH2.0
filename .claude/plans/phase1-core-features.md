# Phase 1 — Tính năng cốt lõi

**Trạng thái: 🔄 đang làm.**

## 1.1 Xuất báo cáo Excel — ✅ đã chạy được

Route `GET /ZK_Attendance_Report_View/Attendance/ExportExcel?fromDate=&toDate=`

- `App\AttendanceRepository::report()` — lọc `LOWER([SSN]) LIKE 'tv%'`, khoảng ngày
  (`toDate` cộng thêm 1 ngày để bao trọn ngày cuối), sắp xếp theo ngày rồi SSN.
- `App\AttendanceExcelExporter::export()` — sheet `Attendance Report Detailed`,
  10 cột: SSN · Name · Check Time · Dept Name · Sensor ID · User ID · Date · Month/Year · Hour · Shift Type.
- Lỗi → log qua `error_log()` + redirect về `IndexA` kèm `?error=`.

**Ràng buộc:** mọi thay đổi ở exporter phải giữ file khớp bản .NET gốc (thứ tự cột, màu ARGB, format ngày/giờ).

## 1.2 Xem chấm công theo ngày — ✅ chạy được, ❌ chưa đạt chuẩn kiến trúc

Route `GET /ZK_Attendance_Report_View/Daily?date=&q=`

- `App\AttendanceRepository::daily()` — 1 ngày, lọc thêm theo SSN / tên / bộ phận;
  ký tự đại diện của `LIKE` đã được escape theo cú pháp T-SQL.
- `summarize()` trong `php/index.php` đếm số người + số lượt theo từng loại ca.
- `php/views/daily.php` hiển thị bộ lọc, thẻ thống kê, chú thích màu và bảng dữ liệu.

**Việc phải làm để đạt chuẩn:**

| # | Việc | Vi phạm đang có |
|---|---|---|
| 1 | Bỏ gọi `App\ShiftClassifier::classify()` trực tiếp trong vòng lặp render của `views/daily.php` — chuyển sang chuẩn bị sẵn mảng `$rows` đã kèm `shift` ở tầng controller/service | View chứa nghiệp vụ |
| 2 | Chuyển `summarize()` ra khỏi `php/index.php`, đưa vào một service (vd `src/Services/AttendanceSummarizer.php`) | Logic nằm trong front controller |
| 3 | Thêm endpoint JSON (vd `/ZK_Attendance_Report_View/Api/Daily`) trả dữ liệu ngày + tóm tắt | Chưa có |
| 4 | Thêm `php/assets/js/daily.js`: bắt `submit` của form lọc, click "Hôm trước/Hôm sau", ô tìm kiếm (có debounce) → `event.preventDefault()` → `fetch` endpoint JSON → render lại bảng + thẻ thống kê bằng DOM, cập nhật URL bằng `history.pushState` | Hiện đang **submit form GET → reload cả trang**, vi phạm ràng buộc bất biến |
| 5 | Giữ đường dẫn HTML hiện tại hoạt động (truy cập trực tiếp / F5 vẫn ra đúng trang) | — |

## 1.3 Trang chủ — ✅ chạy được, ❌ có nợ nhỏ

Route `GET /ZK_Attendance_Report_View/HoaiHoai` → `php/views/home.php`.

- [ ] Gỡ `<script>` hiệu ứng logo inline ra `php/assets/js/home.js`.
- [ ] `views/home.php` đang tự vẽ lại sidebar riêng, trùng với sidebar trong `views/layout.php` — gộp về một chỗ.

## 1.4 Tiêu chí hoàn thành Phase 1

- [ ] Trang `Daily` lọc / tìm / chuyển ngày **không có bất kỳ lần tải lại trang nào** (kiểm bằng tab Network của DevTools: chỉ thấy request XHR/fetch).
- [ ] Không còn file trong `php/views/` gọi repository, service hay tính toán nghiệp vụ.
- [ ] Không còn `<script>` viết inline trong view.
- [ ] Excel xuất ra vẫn khớp bản .NET.
- [ ] Mọi lỗi DB đều hiện thông báo thân thiện, **không lộ chuỗi kết nối hay stack trace** ra người dùng.
