<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

final class AttendanceRepository
{
    /**
     * Lấy dữ liệu chấm công từ view "Attendance Report".
     * Tương đương phần LINQ trong AttendanceController.ExportExcel:
     *  - chỉ lấy SSN bắt đầu bằng "tv"
     *  - lọc theo khoảng ngày (toDate tính hết cả ngày)
     *  - sắp xếp theo ngày tăng dần, rồi tới SSN
     *
     * @return array<int, array<string, mixed>>
     */
    public function report(?DateTimeImmutable $fromDate, ?DateTimeImmutable $toDate): array
    {
        $view = (require __DIR__ . '/../config.php')['view'];

        $sql = 'SELECT [SSN], [NAME], [CHECKTIME], [DEPTNAME], [SENSORID], [USERID]
                FROM [' . str_replace(']', ']]', $view) . ']
                WHERE LOWER([SSN]) LIKE :prefix';
        $params = ['prefix' => 'tv%'];

        if ($fromDate !== null) {
            $sql .= ' AND [CHECKTIME] >= :fromDate';
            $params['fromDate'] = $fromDate->format('Y-m-d H:i:s');
        }

        if ($toDate !== null) {
            // < toDate + 1 ngày => bao trọn ngày kết thúc
            $sql .= ' AND [CHECKTIME] < :toDate';
            $params['toDate'] = $toDate->modify('+1 day')->format('Y-m-d H:i:s');
        }

        $sql .= ' ORDER BY CAST([CHECKTIME] AS DATE) ASC, [SSN] ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Dữ liệu chấm công của đúng một ngày, để hiển thị trực tiếp trên web.
     * $keyword lọc thêm theo SSN / họ tên / bộ phận (không bắt buộc).
     *
     * @return array<int, array<string, mixed>>
     */
    public function daily(DateTimeImmutable $date, string $keyword = ''): array
    {
        $view = (require __DIR__ . '/../config.php')['view'];

        $sql = 'SELECT [SSN], [NAME], [CHECKTIME], [DEPTNAME], [SENSORID], [USERID]
                FROM [' . str_replace(']', ']]', $view) . ']
                WHERE LOWER([SSN]) LIKE :prefix
                  AND [CHECKTIME] >= :dayStart
                  AND [CHECKTIME] < :dayEnd';

        $params = [
            'prefix'   => 'tv%',
            'dayStart' => $date->setTime(0, 0)->format('Y-m-d H:i:s'),
            'dayEnd'   => $date->setTime(0, 0)->modify('+1 day')->format('Y-m-d H:i:s'),
        ];

        $keyword = trim($keyword);
        if ($keyword !== '') {
            // Driver sqlsrv không cho dùng lại cùng một placeholder, nên phải tách ra 3 tham số
            $sql .= ' AND ([SSN] LIKE :kwSsn OR [NAME] LIKE :kwName OR [DEPTNAME] LIKE :kwDept)';
            // Escape ký tự đại diện của LIKE theo cú pháp T-SQL ([ ] bọc quanh ký tự)
            $escaped = '%' . strtr($keyword, ['[' => '[[]', '%' => '[%]', '_' => '[_]']) . '%';
            $params['kwSsn']  = $escaped;
            $params['kwName'] = $escaped;
            $params['kwDept'] = $escaped;
        }

        $sql .= ' ORDER BY [CHECKTIME] ASC, [SSN] ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
