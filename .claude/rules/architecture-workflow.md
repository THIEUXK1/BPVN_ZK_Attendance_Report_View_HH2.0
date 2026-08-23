# Quy trình làm việc & Kiến trúc

## 1. Kiến trúc tổng thể

Request → `php/.htaccess` (hoặc `php/router.php`) → **front controller `php/index.php`**
→ Controller/Service → Repository → PDO/SQL Server → View (HTML) **hoặc** JSON (cho JS).

Không framework, không DI container, không ORM. Autoload PSR-4: `App\` → `php/src/`.

## 2. QUY TẮC PHÂN BỔ FILE / CODEBASE

**Mỗi loại code có đúng một chỗ để ở. Không tạo file tự do ngoài cấu trúc chuẩn dưới đây.**

| Loại code | Thư mục | Namespace | Ví dụ |
|---|---|---|---|
| Định tuyến (chỉ điều phối) | `php/index.php` | — | map path → controller |
| Business logic / điều phối request | `php/src/Controllers/` | `App\Controllers` | `AttendanceController.php` |
| Nghiệp vụ tái sử dụng, tính toán | `php/src/Services/` | `App\Services` | `ShiftClassifier`, `AttendanceExcelExporter`, `AttendanceSummarizer` |
| Truy vấn CSDL | `php/src/Repositories/` | `App\Repositories` | `AttendanceRepository.php` |
| Hạ tầng (kết nối, cấu hình) | `php/src/Database.php`, `php/config.php` | `App` | |
| Helper / Utils dùng chung | `php/src/Support/` | `App\Support` | `url()`, `base_path()`, `date_param()`, escape helper |
| View / UI (presentational thuần) | `php/views/` | — | `layout.php`, `daily.php` |
| Mảnh UI dùng lại | `php/views/components/` | — | `table-daily.php`, `filter-bar.php` |
| JavaScript client | `php/assets/js/` | — | `daily.js`, `home.js` |
| CSS | `php/assets/css/` | — | `app.css` |

**Cấm:**
- Viết trộn UI và business logic trong cùng một file.
- Đặt truy vấn SQL ngoài `Repositories/`.
- Đặt file PHP nghiệp vụ ngoài `php/src/`, hoặc file view ngoài `php/views/`.
- Tạo thư mục mới ở gốc dự án mà không cập nhật bảng này trước.

> **Hiện trạng (2026-08-23):** đã tách xong theo bảng trên. `src/Controllers/` (5 controller),
> `src/Repositories/AttendanceRepository.php`, `src/Services/` (các Presenter, `ShiftClassifier`,
> 2 Exporter, `AuthService`), `src/Support/` (`helpers.php` nạp qua Composer `autoload.files`,
> `FileCache.php`), hạ tầng ở `src/Config.php` + `src/Database.php`. `index.php` chỉ còn bảng
> `$routes` (path => closure) và lớp chặn xác thực.

## 3. Quy tắc View & Tương tác Web

### 3.1 View chỉ là View

File trong `php/views/` là **Dumb / Presentational UI**:

- ✅ Được: `foreach` trên dữ liệu đã dọn sẵn, `if/else` hiển thị, escape output, format chuỗi để in ra.
- ❌ **Không** business logic, không quy tắc nghiệp vụ (vd: phân loại ca, tính công).
- ❌ **Không** tính toán dữ liệu nặng (gộp nhóm, tổng hợp, sắp xếp lại tập lớn) — làm ở Service.
- ❌ **Không** gọi API / query / repository trực tiếp trong file View.
- ❌ Không `<script>` inline — mọi JS nằm ở `php/assets/js/`.

Controller chuẩn bị **đúng và đủ** dữ liệu, view chỉ in ra.

### 3.2 Tương tác web — 100% JavaScript, KHÔNG reload trang

Ràng buộc cứng, không có ngoại lệ:

- Mọi thao tác (lọc, tìm kiếm, chuyển ngày, phân trang, sắp xếp) đi qua `fetch` bất đồng bộ
  tới endpoint JSON, rồi cập nhật **cục bộ** phần DOM liên quan.
- **Luôn chặn hành vi mặc định của trình duyệt:** `event.preventDefault()` trên `submit` của form
  và `click` của thẻ `<a>` điều hướng.
- Không `location.href = ...`, không `form.submit()`, không `location.reload()`.
- Đồng bộ trạng thái lên URL bằng `history.pushState()` / `replaceState()` để F5 và nút Back vẫn đúng.
- Server vẫn phải trả được HTML đầy đủ khi truy cập trực tiếp URL (F5, bookmark, chia sẻ link).
- Trong lúc chờ: hiện trạng thái loading; khi lỗi: hiện thông báo trong UI, **không** để trang trắng.
- **Ngoại lệ duy nhất:** tải file Excel — đây là điều hướng tải file, không phải render lại trang.

## 4. Git Flow

| Nhánh | Vai trò |
|---|---|
| `master` | Nhánh chính, luôn chạy được |
| `feature/<mô-tả-ngắn>` | Tính năng mới |
| `fix/<mô-tả-ngắn>` | Sửa lỗi |
| `refactor/<mô-tả-ngắn>` | Tái cấu trúc, không đổi hành vi |

- Không commit thẳng lên `master` cho thay đổi lớn — tách nhánh rồi merge.
- Không commit `php/vendor/`, `.env`, file log, file tạm (đã có trong `.gitignore`).
- Commit message: tiếng Việt hoặc tiếng Anh, mô tả **việc gì đã thay đổi**, một chủ đề mỗi commit.
- Chỉ commit/push khi được yêu cầu tường minh.

## 5. Quy trình cho mỗi thay đổi

1. Đọc [`00-context-memory.md`](../plans/00-context-memory.md) — biết đang ở sprint nào, blocker gì.
2. Đọc file rules liên quan (`coding-standards`, `database-safety`, `project-scope`).
3. Kiểm tra thay đổi có nằm trong phạm vi ở [`project-scope.md`](project-scope.md) không.
4. Đặt file đúng vị trí theo bảng ở mục 2.
5. Sửa xong → tự kiểm theo checklist mục 3 (view thuần? không reload? không SQL ngoài repository?).
6. Ghi lại quyết định đáng nhớ vào **Decision Log** của `00-context-memory.md`.

## 6. Đổi stack / đổi kiến trúc

Stack đã chốt ở [`00-master-plan.md`](../plans/00-master-plan.md) mục 2.
Muốn thêm framework, bundler, ORM, thư viện JS lớn, hay đổi CSDL:
**nêu trade-off và hỏi người dùng trước**, không tự ý làm. Quyết định (kể cả bị từ chối) ghi vào Decision Log.
