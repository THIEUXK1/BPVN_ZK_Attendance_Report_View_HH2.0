<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Config;
use App\Database;
use App\Support\FileCache;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

/**
 * Toàn bộ SQL của ứng dụng sống ở đây (xem rules/database-safety.md).
 * CSDL ZKTime không thuộc sở hữu dự án: chỉ SELECT, luôn giới hạn theo khoảng ngày.
 *
 * Các truy vấn phục vụ màn hình (daily/range) đi qua một lớp đệm file để không quét lại
 * cùng một tháng nhiều lần: kỳ còn chạm hôm nay đệm ngắn (60 giây, số liệu vẫn coi như
 * thời gian thực), kỳ đã khép lại đệm dài vì dữ liệu quá khứ gần như không đổi.
 */
final class AttendanceRepository
{
    /** Chỉ lấy nhân viên có mã bắt đầu bằng "tv" — quy ước mã nhân viên hiện hành. */
    private const SSN_PREFIX = 'tv%';

    /** Trần số ngày cho một lần xuất báo cáo, tránh quét cả năm trên view chấm công. */
    public const MAX_REPORT_DAYS = 92;

    /** Đệm cho kỳ còn chạm ngày hôm nay: đủ ngắn để coi như số liệu thời gian thực. */
    private const TTL_LIVE = 60;

    /** Đệm cho kỳ đã khép lại: dữ liệu quá khứ gần như không còn thay đổi. */
    private const TTL_CLOSED = 604800;

    private readonly FileCache $cache;

    public function __construct(?FileCache $cache = null)
    {
        $this->cache = $cache ?? FileCache::default();
    }

    /**
     * Dữ liệu chi tiết cho file Excel xuất theo khoảng ngày.
     * Tương đương phần LINQ trong AttendanceController.ExportExcel của bản .NET:
     *  - chỉ lấy SSN bắt đầu bằng "tv"
     *  - lọc theo khoảng ngày (toDate tính hết cả ngày)
     *  - sắp xếp theo ngày tăng dần, rồi tới SSN
     *
     * Bắt buộc có cả hai mốc ngày và không vượt quá MAX_REPORT_DAYS: đây là chốt chặn
     * cuối cùng bảo vệ máy chủ ZKTime, kể cả khi người gọi quên kiểm tra.
     *
     * @return array<int, array<string, mixed>>
     */
    public function report(?DateTimeImmutable $fromDate, ?DateTimeImmutable $toDate): array
    {
        [$from, $to] = $this->assertReportRange($fromDate, $toDate);

        $sql = $this->selectFrom()
            . ' WHERE LOWER([SSN]) LIKE :prefix
                  AND [CHECKTIME] >= :fromDate
                  AND [CHECKTIME] < :toDate
                ORDER BY CAST([CHECKTIME] AS DATE) ASC, [SSN] ASC';

        return $this->fetch($sql, [
            'prefix'   => self::SSN_PREFIX,
            'fromDate' => $from->setTime(0, 0)->format('Y-m-d H:i:s'),
            // < toDate + 1 ngày => bao trọn ngày kết thúc
            'toDate'   => $to->setTime(0, 0)->modify('+1 day')->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Kiểm tra khoảng ngày xuất báo cáo; ném lỗi có thông điệp đọc được cho người dùng.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    public function assertReportRange(?DateTimeImmutable $fromDate, ?DateTimeImmutable $toDate): array
    {
        if ($fromDate === null || $toDate === null) {
            throw new InvalidArgumentException('Vui lòng chọn đủ ngày bắt đầu và ngày kết thúc.');
        }

        $from = $fromDate->setTime(0, 0);
        $to   = $toDate->setTime(0, 0);

        if ($to < $from) {
            throw new InvalidArgumentException('Ngày kết thúc phải nằm sau ngày bắt đầu.');
        }

        $days = (int) $from->diff($to)->days + 1;
        if ($days > self::MAX_REPORT_DAYS) {
            throw new InvalidArgumentException(sprintf(
                'Khoảng ngày quá rộng (%d ngày). Mỗi lần xuất tối đa %d ngày — hãy chia nhỏ khoảng ngày.',
                $days,
                self::MAX_REPORT_DAYS
            ));
        }

        return [$from, $to];
    }

    /**
     * Dữ liệu chấm công của một khoảng ngày, dùng cho lưới người × ngày.
     * Cùng quy ước với daily(): chỉ SSN bắt đầu bằng "tv", $to tính trọn cả ngày.
     *
     * @return array<int, array<string, mixed>>
     */
    public function range(DateTimeImmutable $from, DateTimeImmutable $to, string $keyword = ''): array
    {
        $start = $from->setTime(0, 0);
        $end   = $to->setTime(0, 0);

        $sql = $this->selectFrom()
            . ' WHERE LOWER([SSN]) LIKE :prefix
                  AND [CHECKTIME] >= :rangeStart
                  AND [CHECKTIME] < :rangeEnd';

        $params = [
            'prefix'     => self::SSN_PREFIX,
            'rangeStart' => $start->format('Y-m-d H:i:s'),
            'rangeEnd'   => $end->modify('+1 day')->format('Y-m-d H:i:s'),
        ];

        $sql .= $this->keywordClause($keyword, $params);
        $sql .= ' ORDER BY [SSN] ASC, [CHECKTIME] ASC';

        return $this->cache->remember(
            $this->cacheKey('range', [$start->format('Y-m-d'), $end->format('Y-m-d'), trim($keyword)]),
            $this->ttlFor($end),
            fn (): array => $this->fetch($sql, $params)
        );
    }

    /**
     * Dữ liệu chấm công của đúng một ngày, để hiển thị trực tiếp trên web.
     * $keyword lọc thêm theo SSN / họ tên / bộ phận (không bắt buộc).
     *
     * @return array<int, array<string, mixed>>
     */
    public function daily(DateTimeImmutable $date, string $keyword = ''): array
    {
        $day = $date->setTime(0, 0);

        $sql = $this->selectFrom()
            . ' WHERE LOWER([SSN]) LIKE :prefix
                  AND [CHECKTIME] >= :dayStart
                  AND [CHECKTIME] < :dayEnd';

        $params = [
            'prefix'   => self::SSN_PREFIX,
            'dayStart' => $day->format('Y-m-d H:i:s'),
            'dayEnd'   => $day->modify('+1 day')->format('Y-m-d H:i:s'),
        ];

        $sql .= $this->keywordClause($keyword, $params);
        $sql .= ' ORDER BY [CHECKTIME] ASC, [SSN] ASC';

        return $this->cache->remember(
            $this->cacheKey('daily', [$day->format('Y-m-d'), trim($keyword)]),
            $this->ttlFor($day),
            fn (): array => $this->fetch($sql, $params)
        );
    }

    /** Cột liệt kê tường minh: schema view do bên thứ ba sở hữu, SELECT * sẽ gãy âm thầm. */
    private function selectFrom(): string
    {
        return 'SELECT [SSN], [NAME], [CHECKTIME], [DEPTNAME], [SENSORID], [USERID]
                FROM [' . str_replace(']', ']]', Config::view()) . ']';
    }

    /**
     * Mệnh đề lọc theo từ khoá. Driver sqlsrv không cho dùng lại cùng một placeholder,
     * nên mỗi vị trí phải là một tham số riêng.
     *
     * @param array<string, string> $params
     */
    private function keywordClause(string $keyword, array &$params): string
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return '';
        }

        // Escape ký tự đại diện của LIKE theo cú pháp T-SQL ([ ] bọc quanh ký tự)
        $escaped = '%' . strtr($keyword, ['[' => '[[]', '%' => '[%]', '_' => '[_]']) . '%';

        $params['kwSsn']  = $escaped;
        $params['kwName'] = $escaped;
        $params['kwDept'] = $escaped;

        return ' AND ([SSN] LIKE :kwSsn OR [NAME] LIKE :kwName OR [DEPTNAME] LIKE :kwDept)';
    }

    /**
     * @param array<string, string> $params
     * @return array<int, array<string, mixed>>
     */
    private function fetch(string $sql, array $params): array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Kỳ còn chạm hôm nay (hoặc tương lai) thì đệm ngắn, kỳ đã khép lại thì đệm dài. */
    private function ttlFor(DateTimeImmutable $rangeEnd): int
    {
        $today = new DateTimeImmutable('today');

        return $rangeEnd >= $today ? self::TTL_LIVE : self::TTL_CLOSED;
    }

    /** @param array<int, string> $parts */
    private function cacheKey(string $prefix, array $parts): string
    {
        return 'zk|' . Config::view() . '|' . $prefix . '|' . implode('|', $parts);
    }
}
