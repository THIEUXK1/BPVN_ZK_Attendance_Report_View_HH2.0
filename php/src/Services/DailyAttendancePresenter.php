<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AttendanceRepository;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Chuẩn bị sẵn mọi dữ liệu mà trang "Chấm công theo ngày" cần hiển thị.
 *
 * Mục đích: view chỉ việc in ra, không phải tính toán gì —
 * mọi phân loại ca, định dạng ngày giờ, thống kê đều làm ở đây.
 */
final class DailyAttendancePresenter
{
    /** Giá trị lọc đại diện cho các lượt chấm công không rơi vào ca nào. */
    public const SHIFT_NONE = '__none__';

    /**
     * Các cột sắp xếp được: khoá => [nhãn hiển thị, kiểu so sánh].
     * Kiểu: 'text' (so sánh theo tiếng Việt), 'num' (số), 'time' (chuỗi HH:MM:SS đã zero-pad).
     */
    private const SORTABLE = [
        'time'       => ['Giờ chấm công', 'time'],
        'ssn'        => ['SSN', 'text'],
        'name'       => ['Họ tên', 'text'],
        'dept'       => ['Bộ phận', 'text'],
        'shiftLabel' => ['Loại ca', 'text'],
        'sensor'     => ['Sensor', 'num'],
        'userId'     => ['User ID', 'num'],
    ];

    public const SORT_DEFAULT = 'time';
    public const DIR_DEFAULT  = 'asc';

    public function __construct(private readonly AttendanceRepository $repository)
    {
    }

    /**
     * @return array{
     *     date: string, dateLabel: string, prevDate: string, nextDate: string,
     *     keyword: string, rows: array<int, array<string, string|int>>,
     *     total: int, people: int, legend: array<int, array<string, string|int>>,
     *     error: string|null
     * }
     */
    public function present(DateTimeImmutable $date, string $keyword, array $filters = [], array $sort = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $sort    = $this->normalizeSort($sort);

        $error = null;
        $records = [];

        try {
            $records = $this->repository->daily($date, $keyword);
        } catch (\Throwable $e) {
            error_log('Daily view failed: ' . $e->getMessage());
            $error = 'Không đọc được dữ liệu: ' . $e->getMessage();
        }

        // Bước 1 — dựng toàn bộ dòng của ngày (đã phân loại ca).
        $all = [];
        foreach ($records as $record) {
            $ssn = (string) ($record['SSN'] ?? '');
            $checktime = $this->toDateTime($record['CHECKTIME']);
            $shift = ShiftClassifier::classify($ssn, $checktime);

            $all[] = [
                'index'      => 0, // đánh số lại sau khi lọc
                'ssn'        => $ssn,
                'name'       => (string) ($record['NAME'] ?? ''),
                'dept'       => (string) ($record['DEPTNAME'] ?? ''),
                'time'       => $checktime->format('H:i:s'),
                'shiftLabel' => $shift['label'],
                'shiftBg'    => $shift['css'],
                'shiftText'  => $shift['text'],
                'sensor'     => (string) ($record['SENSORID'] ?? ''),
                'userId'     => (int) ($record['USERID'] ?? 0),
            ];
        }

        // Bước 2 — danh sách lựa chọn cho dropdown, lấy từ toàn bộ dòng của ngày
        // (trước khi lọc) để người dùng luôn chuyển được sang bộ phận / sensor khác.
        $deptOptions   = $this->distinct($all, 'dept');
        $sensorOptions = $this->distinct($all, 'sensor');

        // Bước 3 — áp bộ lọc.
        $rows = [];
        $people = [];
        $counts = [];

        foreach ($all as $row) {
            if (!$this->matches($row, $filters)) {
                continue;
            }

            $rows[] = $row;

            $people[$row['ssn']] = true;
            if ($row['shiftLabel'] !== '') {
                $counts[$row['shiftLabel']] = ($counts[$row['shiftLabel']] ?? 0) + 1;
            }
        }

        // Bước 4 — sắp xếp rồi mới đánh số thứ tự, để cột "#" luôn chạy 1..n theo đúng
        // thứ tự đang nhìn thấy.
        $this->sortRows($rows, $sort);
        foreach ($rows as $i => $row) {
            $rows[$i]['index'] = $i + 1;
        }

        $legend = array_map(
            static fn (array $shift): array => $shift + ['count' => $counts[$shift['label']] ?? 0],
            ShiftClassifier::legend()
        );

        return [
            'date'          => $date->format('Y-m-d'),
            'dateLabel'     => $date->format('d/m/Y'),
            'prevDate'      => $date->modify('-1 day')->format('Y-m-d'),
            'nextDate'      => $date->modify('+1 day')->format('Y-m-d'),
            'keyword'       => $keyword,
            'filters'       => $filters,
            'activeFilters' => count(array_filter($filters, static fn (string $v): bool => $v !== '')),
            'deptOptions'   => $deptOptions,
            'sensorOptions' => $sensorOptions,
            'shiftOptions'  => $this->shiftOptions(),
            'sort'          => $sort,
            'sortOptions'   => $this->sortOptions(),
            'sortIsDefault' => $sort['by'] === self::SORT_DEFAULT && $sort['dir'] === self::DIR_DEFAULT,
            'rows'          => $rows,
            'total'         => count($rows),
            'dayTotal'      => count($all),
            'people'        => count($people),
            'legend'        => $legend,
            'error'         => $error,
        ];
    }

    /**
     * Làm sạch tham số lọc từ query string. Giá trị không hợp lệ bị bỏ qua
     * thay vì báo lỗi, để một URL cũ/gõ tay không làm gãy trang.
     *
     * @return array{dept: string, shift: string, sensor: string, timeFrom: string, timeTo: string}
     */
    private function normalizeFilters(array $filters): array
    {
        $text = static fn (string $key): string => trim((string) ($filters[$key] ?? ''));

        $time = static function (string $key) use ($filters): string {
            $raw = trim((string) ($filters[$key] ?? ''));

            return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $raw) === 1 ? $raw : '';
        };

        $shift = $text('shift');
        $allowed = array_column($this->shiftOptions(), 'value');

        return [
            'dept'     => $text('dept'),
            'shift'    => in_array($shift, $allowed, true) ? $shift : '',
            'sensor'   => $text('sensor'),
            'timeFrom' => $time('timeFrom'),
            'timeTo'   => $time('timeTo'),
        ];
    }

    /**
     * Làm sạch tham số sắp xếp. Giá trị lạ thì quay về mặc định (Giờ, tăng dần)
     * đúng như thứ tự bản .NET vẫn dùng.
     *
     * @return array{by: string, dir: string}
     */
    private function normalizeSort(array $sort): array
    {
        $by  = trim((string) ($sort['by'] ?? ''));
        $dir = strtolower(trim((string) ($sort['dir'] ?? '')));

        return [
            'by'  => isset(self::SORTABLE[$by]) ? $by : self::SORT_DEFAULT,
            'dir' => $dir === 'desc' ? 'desc' : self::DIR_DEFAULT,
        ];
    }

    /**
     * Danh sách cột sắp xếp được, để đổ vào dropdown.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function sortOptions(): array
    {
        $options = [];
        foreach (self::SORTABLE as $key => [$label, ]) {
            $options[] = ['value' => $key, 'label' => $label];
        }

        return $options;
    }

    /**
     * Sắp xếp tại chỗ. Luôn có tiêu chí phụ (giờ, rồi SSN) để hai dòng bằng nhau
     * không đổi chỗ ngẫu nhiên giữa các lần tải.
     *
     * @param array<int, array<string, string|int>> $rows
     * @param array{by: string, dir: string} $sort
     */
    private function sortRows(array &$rows, array $sort): void
    {
        [, $type] = self::SORTABLE[$sort['by']];
        $sign = $sort['dir'] === 'desc' ? -1 : 1;
        $key = $sort['by'];

        usort($rows, function (array $a, array $b) use ($key, $type, $sign): int {
            $result = $this->compareValues($a[$key], $b[$key], $type);
            if ($result !== 0) {
                return $sign * $result;
            }

            // Tiêu chí phụ: giữ nguyên trật tự tự nhiên của bảng chấm công.
            return ((string) $a['time'] <=> (string) $b['time'])
                ?: strnatcasecmp((string) $a['ssn'], (string) $b['ssn']);
        });
    }

    /** So sánh hai giá trị theo kiểu cột. */
    private function compareValues(mixed $a, mixed $b, string $type): int
    {
        if ($type === 'num') {
            return (float) $a <=> (float) $b;
        }

        if ($type === 'time') {
            return (string) $a <=> (string) $b;
        }

        // Chuỗi: dùng Collator để "Đ" đứng sau "D", "Ă" cạnh "A" theo đúng tiếng Việt.
        $collator = $this->collator();
        if ($collator !== null) {
            return (int) $collator->compare((string) $a, (string) $b);
        }

        return strnatcasecmp((string) $a, (string) $b);
    }

    /** Collator tiếng Việt, dùng lại cho mọi lần so sánh. Null nếu thiếu ext-intl. */
    private function collator(): ?\Collator
    {
        static $collator = false;

        if ($collator === false) {
            $collator = class_exists(\Collator::class) ? new \Collator('vi_VN') : null;
        }

        return $collator;
    }

    /**
     * Một dòng có lọt qua toàn bộ bộ lọc không.
     *
     * @param array<string, string|int> $row
     * @param array{dept: string, shift: string, sensor: string, timeFrom: string, timeTo: string} $filters
     */
    private function matches(array $row, array $filters): bool
    {
        if ($filters['dept'] !== '' && $row['dept'] !== $filters['dept']) {
            return false;
        }

        if ($filters['sensor'] !== '' && $row['sensor'] !== $filters['sensor']) {
            return false;
        }

        if ($filters['shift'] !== '') {
            $label = (string) $row['shiftLabel'];
            $wanted = $filters['shift'] === self::SHIFT_NONE ? '' : $filters['shift'];
            if ($label !== $wanted) {
                return false;
            }
        }

        return $this->inTimeRange(substr((string) $row['time'], 0, 5), $filters['timeFrom'], $filters['timeTo']);
    }

    /**
     * So sánh giờ dạng "HH:MM" (chuỗi đã zero-pad nên so sánh chuỗi là đủ).
     * Nếu giờ bắt đầu lớn hơn giờ kết thúc thì hiểu là khoảng vắt qua nửa đêm
     * (vd 22:00 → 06:00), phục vụ ca đêm / tăng ca.
     */
    private function inTimeRange(string $time, string $from, string $to): bool
    {
        if ($from === '' && $to === '') {
            return true;
        }

        if ($from !== '' && $to !== '') {
            return $from <= $to
                ? ($time >= $from && $time <= $to)
                : ($time >= $from || $time <= $to);
        }

        return $from !== '' ? $time >= $from : $time <= $to;
    }

    /**
     * Giá trị khác nhau của một cột, đã sắp xếp — dùng đổ vào dropdown.
     *
     * @param array<int, array<string, string|int>> $rows
     * @return array<int, string>
     */
    private function distinct(array $rows, string $key): array
    {
        $values = array_filter(
            array_unique(array_map(static fn (array $row): string => (string) $row[$key], $rows)),
            static fn (string $value): bool => $value !== ''
        );

        sort($values, SORT_NATURAL | SORT_FLAG_CASE);

        return array_values($values);
    }

    /**
     * Các loại ca chọn được, gồm cả nhóm "chưa phân loại".
     *
     * @return array<int, array{value: string, label: string, css: string}>
     */
    private function shiftOptions(): array
    {
        $options = array_map(
            static fn (array $shift): array => [
                'value' => $shift['label'],
                'label' => $shift['label'],
                'css'   => $shift['css'],
            ],
            ShiftClassifier::legend()
        );

        $options[] = ['value' => self::SHIFT_NONE, 'label' => 'Chưa phân loại', 'css' => 'transparent'];

        return $options;
    }

    private function toDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        return new DateTimeImmutable((string) $value);
    }
}
