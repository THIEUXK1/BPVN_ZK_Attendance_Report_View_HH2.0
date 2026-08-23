# Phạm vi dự án — Do's & Don'ts

## 1. Dự án này là gì

Công cụ nội bộ (BPVN / HoaiHoaiHR) **đọc** dữ liệu chấm công từ hệ thống ZKTeco và phục vụ đúng 2 việc:

1. **Xem chấm công theo ngày** trên web, có lọc theo SSN / họ tên / bộ phận, kèm thống kê nhanh theo loại ca.
2. **Xuất báo cáo Excel** theo khoảng ngày, khớp 100% với file của bản .NET cũ.

Đối tượng dùng: nhân sự HR nội bộ, trong mạng công ty. Không public ra Internet.

## 2. Ranh giới dữ liệu

- Chỉ lấy nhân viên có `SSN` bắt đầu bằng `tv` (quy ước mã nhân viên hiện hành).
- Chỉ đọc view `[Attendance Report]`. Không đụng bảng gốc của ZKTeco.
- Quy tắc phân ca là nguồn sự thật nghiệp vụ, nằm ở `App\ShiftClassifier` — muốn đổi khung giờ
  hay thêm trường hợp đặc biệt (như `TV0295`) phải hỏi người dùng, không tự suy diễn.

## 3. ✅ Do's

- Giữ URL hiện có: `/ZK_Attendance_Report_View/HoaiHoai`, `/IndexA`, `/Daily`, `/Attendance/ExportExcel`.
- Giữ file Excel xuất ra trùng khớp bản .NET (cột, thứ tự, màu, định dạng).
- Đặt file đúng thư mục theo [`architecture-workflow.md`](architecture-workflow.md) mục 2.
- Giữ View thuần tuý; giữ mọi tương tác web **không reload trang**, 100% JavaScript.
- Dùng chung một logic phân ca cho cả web và Excel.
- Escape mọi output HTML; tham số hoá mọi truy vấn.
- Xử lý lỗi thành thông báo thân thiện + `error_log()` chi tiết.
- Cập nhật [`00-context-memory.md`](../plans/00-context-memory.md) khi có quyết định mới.

## 4. ⛔ Don'ts

- **Không ghi vào CSDL ZKTime** dưới bất kỳ hình thức nào (xem [`database-safety.md`](database-safety.md)).
- **Không** thêm framework PHP (Laravel/Symfony/Slim), ORM, DI container, bundler, npm/build step.
- **Không** thêm thư viện JS ngoài Bootstrap 5 đã có, trừ khi được duyệt.
- **Không** làm trang reload lại khi thao tác; không `location.reload()` / `form.submit()`.
- **Không** viết business logic trong `php/views/`; không viết `<script>` inline trong view.
- **Không** đặt SQL ngoài `Repositories/`.
- **Không** đổi cấu trúc/định dạng file Excel nếu chưa được yêu cầu tường minh.
- **Không** commit `php/vendor/`, `.env`, credential, file log.
- **Không** mở ứng dụng ra Internet, không thêm cổng truy cập từ ngoài.
- **Không** thu thập/hiển thị thêm dữ liệu cá nhân ngoài các cột đang dùng
  (SSN, NAME, CHECKTIME, DEPTNAME, SENSORID, USERID).

## 5. Ngoài phạm vi hiện tại (cần quyết định trước khi làm)

| Hạng mục | Trạng thái |
|---|---|
| "Tiện ích" (trước là "Quản lý nhân sự") | Đã dựng khung menu con (2026-08-23) — **4 mục con chưa có route**, cần quyết làm mục nào trước. Tiện ích phim đã thử rồi gỡ bỏ |
| Đăng nhập / phân quyền người dùng | Chưa có, chưa được yêu cầu |
| Sửa/nhập dữ liệu chấm công thủ công | **Ngoài phạm vi** — ứng dụng là read-only |
| Tính lương, tính công, tính OT thành tiền | Ngoài phạm vi |
| Báo cáo tổng hợp theo tháng/quý, biểu đồ | Chưa được yêu cầu |
| Xuất PDF / CSV | Chưa được yêu cầu |
| Bộ test tự động (PHPUnit) | Đang cân nhắc cho Phase 2 |

Gặp yêu cầu nằm ngoài bảng phạm vi → **hỏi trước khi làm**, và ghi kết quả vào Decision Log.
