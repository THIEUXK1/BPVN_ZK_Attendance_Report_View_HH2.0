# BPVN ZK Attendance Report View HH — bản PHP

Bản chuyển từ ASP.NET Core (net9.0) sang PHP thuần, giữ nguyên URL, giao diện và
file Excel xuất ra (đã đối chiếu trùng khớp 100% với bản .NET).

## Yêu cầu
- PHP >= 8.1 với extension `sqlsrv` / `pdo_sqlsrv`, `zip`, `mbstring`, `gd`
- Composer

## Cài đặt
```
composer install
```

## Chạy
**Cách 1 — PHP built-in server:**
```
php -S localhost:8080 -t . router.php
```
Mở http://localhost:8080

**Cách 2 — Laragon (Apache/Nginx):**
Trỏ document root của site vào thư mục `php/` này. File `.htaccess` đã sẵn rewrite
mọi request về `index.php`.

## Đường dẫn
| URL | Chức năng |
|---|---|
| `/` | Redirect sang trang chủ |
| `/ZK_Attendance_Report_View/HoaiHoai` | Trang chủ |
| `/ZK_Attendance_Report_View/IndexA` | Form lọc ngày |
| `/ZK_Attendance_Report_View/Attendance/ExportExcel?fromDate=&toDate=` | Xuất Excel |

## Cấu hình DB
Sửa `config.php`, hoặc đặt biến môi trường (được ưu tiên):
`ZK_DB_HOST`, `ZK_DB_NAME`, `ZK_DB_USER`, `ZK_DB_PASSWORD`

## Bản đồ chuyển đổi
| .NET | PHP |
|---|---|
| `Program.cs` (routing) | `index.php` |
| `AttendanceController.cs` | `index.php` + `src/AttendanceExcelExporter.php` |
| `DBZKTimeAttendanceBPContext.cs` (EF Core) | `src/Database.php` + `src/AttendanceRepository.php` (PDO) |
| `AttendanceReport.cs` (model) | truy vấn trực tiếp view `[Attendance Report]` |
| `_Layout.cshtml` | `views/layout.php` |
| `Index.cshtml` | `views/home.php` |
| `IndexA.cshtml` | `views/report.php` |
| ClosedXML | PhpSpreadsheet |
