# Phase 0 — Khởi tạo khung dự án & CSDL

**Trạng thái: ✅ đã hoàn thành** (thực hiện cùng lúc với việc port từ ASP.NET Core sang PHP).
Ghi lại ở đây để các phiên sau không làm lại, và để biết chỗ nào còn nợ.

> Hướng dẫn cài đặt/chạy chi tiết đã có ở [`php/README.md`](../../php/README.md) — không chép lại.

## 0.1 Khung dự án — đã có

| Hạng mục | File | Ghi chú |
|---|---|---|
| Composer + PSR-4 `App\` → `src/` | `php/composer.json` | require: php>=8.1, ext-sqlsrv, ext-pdo_sqlsrv, phpoffice/phpspreadsheet ^3.4 |
| Front controller | `php/index.php` | router dạng `switch` trên path đã chuẩn hoá |
| Router cho PHP built-in server | `php/router.php` | trả `false` cho file tĩnh |
| Rewrite cho Apache/Laragon | `php/.htaccess` | mọi request không phải file → `index.php`; chặn `*.json`/`*.lock` |
| Tầng view | `php/views/layout.php` + `home` / `report` / `daily` | render bằng `ob_start()` trong `render()`/`view()` |
| Bỏ qua khi commit | `.gitignore` | đã loại `php/vendor/`, `.env`, `*.log`, `/php/storage/`, thư mục IDE |
| Bỏ qua khi quét ngữ cảnh | `.claudeignore` | xem [Phần token](../rules/coding-standards.md) |

## 0.2 CSDL — đã có

- Kết nối **PDO + sqlsrv** qua singleton `App\Database::connection()`
  (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `Encrypt=1`, `TrustServerCertificate=1`).
- Cấu hình ở `php/config.php`, **ưu tiên biến môi trường**:
  `ZK_DB_HOST`, `ZK_DB_NAME`, `ZK_DB_USER`, `ZK_DB_PASSWORD`.
- Không có migration, không có schema do dự án sở hữu: dự án chỉ **đọc** view
  `[Attendance Report]` của hệ thống ZKTeco. Chi tiết ràng buộc: [`database-safety.md`](../rules/database-safety.md).
- Múi giờ ứng dụng cố định `Asia/Ho_Chi_Minh`, encoding `UTF-8` (`php/index.php`).

## 0.3 Nợ còn lại của Phase 0

- [ ] **Credential mặc định hardcode** trong `php/config.php` (host, `sa`, mật khẩu).
      Cần chuyển hẳn sang `.env` / biến môi trường và để mặc định rỗng + báo lỗi rõ ràng khi thiếu.
- [ ] Chưa có `.env.example` mô tả các biến cần thiết.
- [ ] Chưa có thư mục tài sản tĩnh (`php/assets/js`, `php/assets/css`) — bắt buộc phải có trước
      khi làm Phase 3 (JS không reload trang).
- [ ] Chưa có smoke test kiểm tra kết nối DB và 3 route chính trả về HTTP 200.
