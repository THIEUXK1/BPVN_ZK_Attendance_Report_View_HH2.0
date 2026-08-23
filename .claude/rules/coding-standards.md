# Coding Standards

Định dạng ngắn gọn có chủ đích — tiết kiệm token khi nạp vào ngữ cảnh.

## 1. PHP — bắt buộc

- `<?php` + `declare(strict_types=1);` ở đầu **mọi** file trong `php/src/`.
- PSR-12, thụt lề 4 space, UTF-8 không BOM, LF.
- Khai báo kiểu đầy đủ: tham số, kiểu trả về, property.
- Class không dự định kế thừa → `final`.
- Ngày giờ: `DateTimeImmutable` (không dùng `DateTime` mutable). Timezone `Asia/Ho_Chi_Minh`.
- Lỗi: ném exception, **không** trả `false`/`null` ngầm. Bắt ở tầng ngoài (`index.php`),
  `error_log()` chi tiết, hiện cho người dùng thông báo **đã lọc sạch** (không lộ chuỗi kết nối/stack trace).
- PHPDoc chỉ viết khi kiểu native không diễn tả được (vd `@return array<int, array<string, mixed>>`).
- Mật độ comment bám theo code xung quanh — comment giải thích **vì sao**, không mô tả lại code.

## 2. Naming conventions

| Đối tượng | Quy ước | Ví dụ |
|---|---|---|
| Class / Interface | PascalCase | `AttendanceRepository` |
| Method / biến / hàm | camelCase | `daily()`, `$checktime` |
| Hằng số | UPPER_SNAKE | `SHIFTS`, `HEADERS` |
| File PHP class | trùng tên class | `ShiftClassifier.php` |
| File view | kebab/lowercase | `daily.php`, `filter-bar.php` |
| File JS/CSS | kebab-case | `daily.js`, `app.css` |
| Biến JS | camelCase; hằng `const` | `dailyTable` |
| `id`/`class` HTML | kebab-case | `daily-table`, `filter-form` |
| `data-*` hook cho JS | `data-js-*` | `data-js-filter-form` |
| Cột DB | giữ nguyên tên gốc của view ZK | `SSN`, `CHECKTIME`, `DEPTNAME` |
| Route | giữ nguyên đường dẫn kiểu .NET | `/ZK_Attendance_Report_View/...` |

## 3. Design patterns đang dùng

| Pattern | Nơi dùng | Ghi chú |
|---|---|---|
| Front Controller | `php/index.php` | mọi request vào một cửa |
| Repository | `App\Repositories\AttendanceRepository` | **toàn bộ** SQL sống ở đây |
| Singleton (kết nối) | `App\Database::connection()` | một PDO cho mỗi request |
| Singleton (cấu hình) | `App\Config` | `config.php` nạp đúng một lần cho mỗi request |
| Cache-aside | `App\Support\FileCache` | đệm file cho `range()`/`daily()`: kỳ đang chạy 60s, kỳ đã khép 7 ngày |
| Strategy tĩnh | `App\Services\ShiftClassifier` | nguồn sự thật duy nhất về phân loại ca — web và Excel dùng chung |
| Template / render buffer | `render()` + `view()` | `ob_start()` bọc file view |

**Chống lặp:** một quy tắc nghiệp vụ chỉ được viết ở **một** nơi. Nếu web và Excel cần cùng kết quả,
cả hai gọi cùng một service. Không copy logic.

## 4. SQL

- **Luôn** dùng prepared statement với tham số đặt tên. Không nối chuỗi giá trị người dùng vào SQL.
- Driver `sqlsrv` **không cho tái sử dụng cùng một placeholder** → mỗi vị trí một tham số riêng
  (xem `AttendanceRepository::daily()`).
- Với `LIKE`, escape ký tự đại diện theo T-SQL: `[` → `[[]`, `%` → `[%]`, `_` → `[_]`.
- Phần không tham số hoá được (tên bảng/cột, `ORDER BY`) → whitelist hoặc escape `]` → `]]`.
- Liệt kê cột tường minh, không `SELECT *`.

## 5. View (PHP templates)

- Escape **mọi** biến in ra: `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`.
- Cú pháp thay thế cho khối điều khiển: `<?php foreach (...): ?> ... <?php endforeach; ?>`.
- Không `<script>` inline, không `onclick=""`. JS gắn qua `data-js-*` + `addEventListener`.
- Chi tiết ranh giới View: [`architecture-workflow.md`](architecture-workflow.md) mục 3.

## 6. JavaScript — file độc lập, 100% không reload trang

- **Mỗi trang một file JS riêng** trong `php/assets/js/` (`daily.js`, `home.js`), nạp bằng
  `<script src="..." defer>`. Dùng chung → `php/assets/js/lib/`. **Không bao giờ viết JS trong file View.**
- Toàn bộ tương tác client (lọc, tìm, chuyển ngày, phân trang, sắp xếp) xử lý bằng JS,
  **không có lần tải lại trang nào**.
- Bắt buộc `event.preventDefault()` trên `submit` form và `click` thẻ `<a>` điều hướng.
- Cấm: `location.reload()`, `location.href = ...`, `form.submit()`, `document.write`.
- Lấy dữ liệu bằng `fetch` → endpoint JSON; cập nhật DOM cục bộ; đồng bộ URL bằng `history.pushState`.
- Dựng DOM bằng `textContent` / `createElement`. Dùng `innerHTML` chỉ với chuỗi do chính mình tạo,
  **không bao giờ** với dữ liệu từ server chưa escape (chống XSS).
- Ô tìm kiếm: debounce ~300ms. Request cũ chồng lấn: huỷ bằng `AbortController`.
- Luôn xử lý 3 trạng thái: loading · thành công · lỗi (hiện thông báo trong UI).
- ES modules + `const`/`let`, không `var`. Không thêm thư viện JS ngoài Bootstrap đã có.

## 7. Terminal output — tiết kiệm token

Khi chạy lệnh (test, build, lint, composer, php), **luôn ưu tiên flag thu gọn output**:

| Việc | Nên chạy |
|---|---|
| Composer | `composer install --quiet` · `composer dump-autoload -o --quiet` |
| Kiểm cú pháp PHP | `php -l <file>` (chỉ 1 dòng kết quả) |
| PHPUnit (nếu có) | `--no-progress --no-output` hoặc `--testdox` |
| Lint / static analysis | `--quiet`, `--no-progress`, `--error-format=raw` |
| Lệnh dài bất kỳ | lọc qua `grep -Ei "fail|error|warning"` hoặc `tail -n 30` |

Nguyên tắc:
- **Chỉ in dòng FAILED / ERROR**, không in log thành công dài dòng.
- Không `cat` file lớn hay thư mục `php/vendor/` — dùng `sed -n 'x,yp'` để đọc đoạn cần.
- Không chạy lệnh quét toàn dự án mà không loại trừ `php/vendor/` (xem `.claudeignore`).
- Đầu ra dài quá 30 dòng → thu gọn trước, đừng đổ nguyên vào ngữ cảnh.
