# An toàn dữ liệu & Migration

## 1. Sự thật quan trọng nhất về dự án này

CSDL `ZKTime` trên SQL Server (`10.0.60.33`) **KHÔNG thuộc sở hữu của dự án này**.
Nó là CSDL vận hành của hệ thống máy chấm công ZKTeco — dữ liệu chấm công thật của nhân sự.

**Ứng dụng này chỉ ĐỌC. Không bao giờ ghi.**

- ✅ Được phép: `SELECT`, đọc schema, `EXPLAIN`/execution plan.
- ⛔ **Cấm tuyệt đối** trong mã ứng dụng: `INSERT`, `UPDATE`, `DELETE`, `MERGE`, `TRUNCATE`,
  `ALTER`, `DROP`, `CREATE`, stored procedure có ghi.
- ⛔ Không viết migration nào tác động lên `ZKTime`. Dự án **không có** thư mục migration, và
  điều đó là **cố ý** — đừng "bổ sung cho đủ chuẩn".

Nếu một yêu cầu bắt buộc phải ghi vào CSDL → **dừng lại và hỏi người dùng**, kèm mô tả chính xác
lệnh sẽ chạy, bảng/hàng bị tác động, và cách rollback.

## 2. Coi mọi kết nối là production

Chỉ có một cấu hình DB (`php/config.php`), trỏ vào máy chủ thật trong mạng nội bộ.
**Không có môi trường staging.** Vì vậy:

- Mọi kết nối mặc định được coi là **production**.
- Không chạy lệnh thăm dò nặng (quét toàn bảng không giới hạn, `SELECT *` không `WHERE`) trên giờ làm việc.
- Truy vấn khám phá phải có `TOP n` hoặc điều kiện ngày hẹp.
- Không tự ý kết nối và chạy lệnh khi người dùng chưa yêu cầu.

## 3. Quy tắc viết truy vấn

- Toàn bộ SQL sống trong `php/src/Repositories/` (hiện tại: `src/AttendanceRepository.php`).
  Không SQL ở controller, service hay view.
- Luôn prepared statement, tham số đặt tên. Không nối chuỗi giá trị người dùng.
- Driver `sqlsrv` không tái sử dụng được placeholder → mỗi vị trí một tham số.
- Escape wildcard `LIKE` theo T-SQL: `[` → `[[]`, `%` → `[%]`, `_` → `[_]`.
- Tên đối tượng lấy từ config phải escape `]` → `]]` trước khi bọc `[...]`.
- Luôn giới hạn theo khoảng ngày. Không truy vấn mở vô hạn trên view chấm công (dữ liệu rất lớn).
- Liệt kê cột tường minh — schema view do bên thứ ba sở hữu, `SELECT *` sẽ gãy âm thầm khi họ đổi cột.

## 4. Nếu về sau dự án có CSDL riêng

Chỉ áp dụng khi dự án tự sở hữu một CSDL/bảng mới (vd: bảng cấu hình ca, bảng người dùng, audit log).
Khi đó bắt buộc:

1. **Thư mục migration có phiên bản**, đặt tên `YYYYMMDDHHMM_mô_ta.sql`, chỉ tiến về phía trước.
2. Mỗi migration phải **idempotent**: `IF NOT EXISTS ... CREATE`, `MERGE` thay vì `INSERT` trần —
   chạy lại lần hai không được làm hỏng dữ liệu.
3. Mỗi migration có **script rollback** kèm theo, hoặc ghi rõ "không thể rollback" và lý do.
4. **Soft delete** cho dữ liệu nghiệp vụ (`deleted_at`): mọi truy vấn phải loại trừ bản ghi đã xoá mềm;
   ràng buộc UNIQUE phải tính đến bản ghi đã xoá mềm.
5. **Audit log append-only**: chỉ `INSERT`, không có đường `UPDATE`/`DELETE` trong mã ứng dụng;
   ghi đủ *ai · lúc nào · giá trị trước · giá trị sau*.
6. **Đối soát sau migration**: so số dòng / checksum trước–sau, có bước verify tường minh.
7. Ràng buộc (FK, UNIQUE, CHECK) phải được enforce ở **tầng DB**, không chỉ validate ở tầng ứng dụng.

## 5. Bí mật & cấu hình

- Credential **chỉ** đọc từ biến môi trường: `ZK_DB_HOST`, `ZK_DB_NAME`, `ZK_DB_USER`, `ZK_DB_PASSWORD`.
- ⚠️ **Nợ kỹ thuật đang mở:** `php/config.php` hiện có giá trị mặc định hardcode (kể cả mật khẩu
  tài khoản `sa`). Phải gỡ — xem Phase 4 trong [`00-master-plan.md`](../plans/00-master-plan.md).
- Không commit `.env`, không đưa credential vào log, không in chuỗi kết nối ra trình duyệt.
- Thông báo lỗi cho người dùng cuối phải **đã lọc sạch**; chi tiết chỉ ghi vào `error_log()`.

## 6. Trước mọi hành động nguy hiểm

Luôn hỏi xác nhận, và trong câu hỏi phải nêu đủ:
**lệnh chính xác sẽ chạy · bảng và số hàng bị tác động · có rollback được không · môi trường nào.**
Không chắc là môi trường nào → coi như production.
