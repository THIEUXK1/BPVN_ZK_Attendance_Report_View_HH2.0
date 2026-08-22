# Master Plan — BPVN ZK Attendance Report View HH

> Nguồn tham chiếu đã có sẵn, **không chép lại ở đây**: [`php/README.md`](../../php/README.md)
> (yêu cầu môi trường, cách chạy, bảng URL, bảng ánh xạ .NET → PHP).
> File này chỉ ghi **mục tiêu, lộ trình và ràng buộc** chưa nằm trong README.

## 1. Bối cảnh

Ứng dụng nội bộ đọc dữ liệu chấm công từ máy chấm công ZKTeco (SQL Server `ZKTime`)
và phục vụ 2 việc: **xem chấm công theo ngày trên web** và **xuất báo cáo Excel theo khoảng ngày**.

Đây là bản **port 1:1 từ ASP.NET Core (net9.0) sang PHP thuần**. Ràng buộc gốc của việc port:
giữ nguyên URL, giao diện và **file Excel xuất ra phải trùng khớp 100% với bản .NET**.

## 2. Stack thực tế (đã chốt — không đổi nếu chưa có quyết định mới)

| Lớp | Công nghệ | Ghi chú |
|---|---|---|
| Ngôn ngữ | PHP >= 8.1, `declare(strict_types=1)` | không framework, không MVC framework |
| Autoload | Composer PSR-4 `App\` → `php/src/` | |
| CSDL | SQL Server qua `pdo_sqlsrv` | đọc view `[Attendance Report]`, **read-only** |
| Excel | `phpoffice/phpspreadsheet` ^3.4 | thay cho ClosedXML bên .NET |
| Web server | Laragon/Apache + `.htaccess`, hoặc `php -S ... router.php` | |
| Front-end | HTML + Bootstrap 5 (CDN) + JavaScript thuần | **không** build step, **không** npm |

> Không tự ý thêm framework (Laravel/Symfony/Slim), không thêm bundler, không thêm ORM.
> Muốn đổi → xem quy trình ở [`architecture-workflow.md`](../rules/architecture-workflow.md).

## 3. Mục tiêu sản phẩm

1. **Đúng dữ liệu** — con số trên web và trong file Excel luôn khớp nhau (dùng chung
   `App\ShiftClassifier` để phân loại ca, không nhân bản logic).
2. **Không reload trang** — mọi thao tác lọc / tìm / chuyển ngày trên web chạy 100% bằng
   JavaScript bất đồng bộ. Đây là ràng buộc cứng, xem
   [`00-context-memory.md`](00-context-memory.md) và [`architecture-workflow.md`](../rules/architecture-workflow.md).
3. **View thuần** — file trong `php/views/` chỉ trình bày, không chứa nghiệp vụ.
4. **An toàn dữ liệu** — ứng dụng không bao giờ ghi vào CSDL ZKTime.

## 4. Lộ trình

| Phase | Nội dung | Trạng thái |
|---|---|---|
| **Phase 0** | Khung dự án + kết nối DB — xem [`phase0-setup.md`](phase0-setup.md) | ✅ Xong (port từ .NET) |
| **Phase 1** | Tính năng cốt lõi: xem theo ngày, xuất Excel — xem [`phase1-core-features.md`](phase1-core-features.md) | 🔄 Đang làm |
| **Phase 2** | Tách lớp: `Controllers/` · `Repositories/` · `Services/` · `Support/`; view thành presentational thuần | ⏳ Chưa bắt đầu |
| **Phase 3** | Lớp API JSON + JS module → bỏ hoàn toàn reload trang | ⏳ Chưa bắt đầu |
| **Phase 4** | Bảo mật cấu hình: đưa credential ra biến môi trường / `.env`, bỏ giá trị mặc định hardcode trong `php/config.php` | ⏳ Chưa bắt đầu — **rủi ro đang mở** |
| **Phase 5** | Mục "Quản lý nhân sự" hiện đang là link chết trong sidebar — quyết định làm hay gỡ | ⏳ Chưa quyết |

## 5. Rủi ro đang mở

| Rủi ro | Ảnh hưởng | Hướng xử lý |
|---|---|---|
| Credential SQL Server hardcode làm giá trị mặc định trong `php/config.php` | Lộ tài khoản `sa` nếu repo bị chia sẻ | Phase 4 |
| View `[Attendance Report]` do hệ thống ZKTeco sở hữu, có thể đổi mà không báo trước | Query gãy | Bọc lỗi + thông báo rõ ràng cho người dùng (đã có `try/catch` ở `php/index.php`) |
| Quy tắc phân ca hardcode theo mã nhân viên (`TV0295`) | Thêm ca mới phải sửa code | Cân nhắc đưa cấu hình ca ra `config.php` |
| Toàn bộ CSS viết inline trong view | Khó bảo trì, view phình to | Phase 2 tách ra file CSS riêng |
