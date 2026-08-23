<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AttendanceRepository;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Lưới "Bảng công theo tháng": mỗi dòng một người, mỗi cột một ngày trong kỳ.
 *
 * Dự án này KHÔNG có bảng phân ca (ca đăng ký của từng người), chỉ có dữ liệu quẹt thẻ thô
 * từ máy ZKTime cộng với phân loại theo khung giờ của App\Services\ShiftClassifier. Vì vậy lưới chỉ
 * kết luận những gì đo được: có quẹt hay không, mấy lượt, giờ đầu/giờ cuối, có lượt tăng ca,
 * có làm cuối tuần. KHÔNG suy ra đi trễ / vắng / thiếu giờ — muốn có phải có ca đăng ký.
 */
final class MonthlyGridPresenter
{
    /** Ngưỡng tối thiểu để coi là đủ dữ liệu tính thời gian có mặt. */
    private const MIN_PUNCHES = 2;

    /**
     * Màu của từng trạng thái ô: [nền, chữ] dạng ARGB cho Excel.
     * Giữ trùng với các lớp `.grid-cell.is-*` trong assets/css/app.css —
     * đổi màu ở một nơi thì phải đổi cả nơi kia, nếu không bảng in ra sẽ khác màn hình.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const STATE_ARGB = [
        'ok'           => ['FFE8F6EE', 'FF147A4A'],
        'ot'           => ['FFF2E8FA', 'FF6B2D91'],
        'weekend-work' => ['FFFDF0DC', 'FF9A5B00'],
        'partial'      => ['FFFDEAE6', 'FFA8331F'],
        'weekend'      => ['FFF0F3F5', 'FF97A3AD'],
        'off'          => ['FFFFFFFF', 'FFC8CED4'],
    ];

    /** @var array<string, array{0: string, 1: string}> khoá => [nhãn, kiểu so sánh] */
    private const SORTABLE = [
        'ssn'          => ['SSN', 'text'],
        'name'         => ['Họ tên', 'text'],
        'dept'         => ['Bộ phận', 'text'],
        'daysPresent'  => ['Số ngày có công', 'num'],
        'minutesTotal' => ['Tổng giờ có mặt', 'num'],
        'daysOt'       => ['Ngày có tăng ca', 'num'],
        'daysPartial'  => ['Ngày thiếu lượt', 'num'],
    ];

    public const SORT_DEFAULT = 'ssn';
    public const DIR_DEFAULT  = 'asc';

    public function __construct(private readonly AttendanceRepository $repository)
    {
    }

    /**
     * @param string $month yyyy-mm
     * @return array<string, mixed>
     */
    public function present(string $month, string $keyword, array $filters = [], array $sort = []): array
    {
        $first = $this->monthStart($month);
        $last  = $first->modify('last day of this month');

        $error   = null;
        $records = [];

        try {
            $records = $this->repository->range($first, $last, $keyword);
        } catch (\Throwable $e) {
            error_log('Monthly grid failed: ' . $e->getMessage());
            $error = 'Không đọc được dữ liệu: ' . $e->getMessage();
        }

        return $this->buildFrom($records, $month, $keyword, $filters, $sort, $error);
    }

    /**
     * Dựng lưới từ dữ liệu ĐÃ đọc sẵn.
     * Trang Thống kê dùng lại đúng cách tính này mà không phải truy vấn lần hai.
     *
     * @param array<int, array<string, mixed>> $records
     * @return array<string, mixed>
     */
    public function buildFrom(
        array $records,
        string $month,
        string $keyword = '',
        array $filters = [],
        array $sort = [],
        ?string $error = null
    ): array {
        $first = $this->monthStart($month);
        $last  = $first->modify('last day of this month');
        $sort  = $this->normalizeSort($sort);
        $dept  = trim((string) ($filters['dept'] ?? ''));

        $days   = $this->buildDays($first, $last);
        $people = $this->groupByPerson($records);

        $deptOptions = $this->distinctDepts($people);

        if ($dept !== '') {
            $people = array_filter($people, static fn (array $p): bool => $p['dept'] === $dept);
        }

        $rows = [];
        foreach ($people as $person) {
            $rows[] = $this->buildRow($person, $days);
        }

        $this->sortRows($rows, $sort);
        foreach ($rows as $i => $row) {
            $rows[$i]['index'] = $i + 1;
        }

        return [
            'month'         => $first->format('Y-m'),
            'monthLabel'    => 'Tháng ' . $first->format('m/Y'),
            'prevMonth'     => $first->modify('-1 month')->format('Y-m'),
            'nextMonth'     => $first->modify('+1 month')->format('Y-m'),
            'keyword'       => $keyword,
            'filters'       => ['dept' => $dept],
            'activeFilters' => $dept !== '' ? 1 : 0,
            'deptOptions'   => $deptOptions,
            'sort'          => $sort,
            'sortOptions'   => $this->sortOptions(),
            'sortIsDefault' => $sort['by'] === self::SORT_DEFAULT && $sort['dir'] === self::DIR_DEFAULT,
            'days'          => $days,
            'rows'          => $rows,
            'people'        => count($rows),
            'totalPunches'  => count($records),
            'legend'        => self::legend(),
            'error'         => $error,
        ];
    }

    /** Ngày đầu kỳ; tham số hỏng thì quay về tháng hiện tại. */
    private function monthStart(string $month): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');

        return $date instanceof DateTimeImmutable
            ? $date
            : new DateTimeImmutable('first day of this month');
    }

    /**
     * Các cột ngày của kỳ.
     *
     * @return array<int, array{date: string, day: int, dow: string, isWeekend: bool}>
     */
    private function buildDays(DateTimeImmutable $first, DateTimeImmutable $last): array
    {
        $names = [1 => 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
        $days  = [];

        for ($d = $first; $d <= $last; $d = $d->modify('+1 day')) {
            $dow = (int) $d->format('N');
            $days[] = [
                'date'      => $d->format('Y-m-d'),
                'day'       => (int) $d->format('j'),
                'dow'       => $names[$dow],
                'isWeekend' => $dow >= 6,
            ];
        }

        return $days;
    }

    /**
     * Gom lượt quẹt theo người, rồi theo ngày.
     *
     * @param array<int, array<string, mixed>> $records
     * @return array<string, array{ssn: string, name: string, dept: string, byDate: array<string, array<int, DateTimeImmutable>>}>
     */
    private function groupByPerson(array $records): array
    {
        $people = [];

        foreach ($records as $record) {
            $ssn = (string) ($record['SSN'] ?? '');
            if ($ssn === '') {
                continue;
            }

            $checktime = $this->toDateTime($record['CHECKTIME']);
            $date = $checktime->format('Y-m-d');

            if (!isset($people[$ssn])) {
                $people[$ssn] = [
                    'ssn'    => $ssn,
                    'name'   => (string) ($record['NAME'] ?? ''),
                    'dept'   => (string) ($record['DEPTNAME'] ?? ''),
                    'byDate' => [],
                ];
            }

            $people[$ssn]['byDate'][$date][] = $checktime;
        }

        return $people;
    }

    /**
     * Dựng một dòng: các ô theo ngày + cột tổng kết bên phải.
     *
     * @param array{ssn: string, name: string, dept: string, byDate: array<string, array<int, DateTimeImmutable>>} $person
     * @param array<int, array{date: string, day: int, dow: string, isWeekend: bool}> $days
     * @return array<string, mixed>
     */
    private function buildRow(array $person, array $days): array
    {
        $cells = [];
        $daysPresent = 0;
        $daysPartial = 0;
        $daysWeekend = 0;
        $daysOt = 0;
        $minutesTotal = 0;

        foreach ($days as $day) {
            $punches = $person['byDate'][$day['date']] ?? [];
            $cell = $this->buildCell($punches, $person['ssn'], $day['isWeekend']);
            $cells[$day['date']] = $cell;

            if ($punches === []) {
                continue;
            }

            $daysPresent++;
            $minutesTotal += $cell['minutes'];

            if ($cell['state'] === 'partial') {
                $daysPartial++;
            }
            if ($day['isWeekend']) {
                $daysWeekend++;
            }
            if ($cell['hasOt']) {
                $daysOt++;
            }
        }

        return [
            'index'        => 0,
            'ssn'          => $person['ssn'],
            'name'         => $person['name'],
            'dept'         => $person['dept'],
            'cells'        => $cells,
            'daysPresent'  => $daysPresent,
            'daysPartial'  => $daysPartial,
            'daysWeekend'  => $daysWeekend,
            'daysOt'       => $daysOt,
            'minutesTotal' => $minutesTotal,
            'hoursLabel'   => self::hoursShort($minutesTotal),
        ];
    }

    /**
     * Ký hiệu + trạng thái của một ô.
     *
     * Mỗi trạng thái có ký hiệu RIÊNG chứ không chỉ khác màu — người mù màu và bản in
     * đen trắng vẫn phải đọc được. Ký hiệu không phải chữ cái để không đụng mã nhân viên.
     *
     * Public vì trang Thống kê (danh sách người đi làm trong ngày) phải cho ra
     * đúng ký hiệu / số giờ / cờ tăng ca như lưới này — không được tính lại kiểu khác.
     *
     * @param array<int, DateTimeImmutable> $punches
     * @return array{sym: string, state: string, title: string, minutes: int, hasOt: bool}
     */
    public function buildCell(array $punches, string $ssn, bool $isWeekend): array
    {
        if ($punches === []) {
            return $isWeekend
                ? ['sym' => 'CN', 'state' => 'weekend', 'title' => 'Cuối tuần — không có chấm công', 'minutes' => 0, 'hasOt' => false, 'punches' => 0]
                : ['sym' => '—',  'state' => 'off',     'title' => 'Không có chấm công',            'minutes' => 0, 'hasOt' => false, 'punches' => 0];
        }

        sort($punches);
        $firstIn = $punches[0];
        $lastOut = $punches[count($punches) - 1];
        $count   = count($punches);

        // Có lượt nào rơi vào khung "Tăng ca" không — dùng đúng quy tắc của trang Daily.
        $hasOt = false;
        $labels = [];
        foreach ($punches as $punch) {
            $label = ShiftClassifier::classify($ssn, $punch)['label'];
            if ($label !== '') {
                $labels[$label] = true;
            }
            if ($label === 'Tăng ca') {
                $hasOt = true;
            }
        }

        $note = $count . ' lượt · đầu ' . $firstIn->format('H:i');

        if ($count < self::MIN_PUNCHES) {
            return [
                'sym'     => '!',
                'state'   => 'partial',
                'title'   => $note . ' — chỉ 1 lượt quẹt, không đủ để tính thời gian có mặt',
                'minutes' => 0,
                'hasOt'   => $hasOt,
                'punches' => $count,
            ];
        }

        $minutes = (int) round(($lastOut->getTimestamp() - $firstIn->getTimestamp()) / 60);
        $note .= ' · cuối ' . $lastOut->format('H:i') . ' · có mặt ' . self::hoursShort($minutes);

        if ($labels !== []) {
            $note .= ' · ' . implode(', ', array_keys($labels));
        }

        if ($hasOt) {
            // Hậu tố "+" giữ lại thông tin làm cuối tuần, nếu không ô TC sẽ nuốt mất dấu hiệu đó.
            return [
                'sym'     => $isWeekend ? 'TC+' : 'TC',
                'state'   => 'ot',
                'title'   => $note . ($isWeekend ? ' · LÀM CUỐI TUẦN' : ''),
                'minutes' => $minutes,
                'hasOt'   => true,
                'punches' => $count,
            ];
        }

        if ($isWeekend) {
            return ['sym' => '✓+', 'state' => 'weekend-work', 'title' => $note . ' · LÀM CUỐI TUẦN',
                    'minutes' => $minutes, 'hasOt' => false, 'punches' => $count];
        }

        return ['sym' => '✓', 'state' => 'ok', 'title' => $note,
                'minutes' => $minutes, 'hasOt' => false, 'punches' => $count];
    }

    /** Phút -> "7h30" / "45p". */
    public static function hoursShort(int $minutes): string
    {
        if ($minutes <= 0) {
            return '—';
        }
        if ($minutes < 60) {
            return $minutes . 'p';
        }

        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $m === 0 ? $h . 'h' : $h . 'h' . str_pad((string) $m, 2, '0', STR_PAD_LEFT);
    }

    /** @return array<int, array{sym: string, state: string, text: string}> */
    public static function legend(): array
    {
        return [
            ['sym' => '✓',  'state' => 'ok',           'text' => 'Có chấm công (từ 2 lượt quẹt)'],
            ['sym' => 'TC', 'state' => 'ot',           'text' => 'Có lượt rơi vào khung Tăng ca'],
            ['sym' => '✓+', 'state' => 'weekend-work', 'text' => 'Đi làm cuối tuần'],
            ['sym' => '!',  'state' => 'partial',      'text' => 'Chỉ 1 lượt quẹt — không tính được giờ'],
            ['sym' => 'CN', 'state' => 'weekend',      'text' => 'Cuối tuần, không có chấm công'],
            ['sym' => '—',  'state' => 'off',          'text' => 'Không có chấm công'],
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $people
     * @return array<int, string>
     */
    private function distinctDepts(array $people): array
    {
        $values = array_filter(
            array_unique(array_map(static fn (array $p): string => (string) $p['dept'], $people)),
            static fn (string $v): bool => $v !== ''
        );

        sort($values, SORT_NATURAL | SORT_FLAG_CASE);

        return array_values($values);
    }

    /** @return array{by: string, dir: string} */
    private function normalizeSort(array $sort): array
    {
        $by  = trim((string) ($sort['by'] ?? ''));
        $dir = strtolower(trim((string) ($sort['dir'] ?? '')));

        return [
            'by'  => isset(self::SORTABLE[$by]) ? $by : self::SORT_DEFAULT,
            'dir' => $dir === 'desc' ? 'desc' : self::DIR_DEFAULT,
        ];
    }

    /** @return array<int, array{value: string, label: string}> */
    private function sortOptions(): array
    {
        $options = [];
        foreach (self::SORTABLE as $key => [$label, ]) {
            $options[] = ['value' => $key, 'label' => $label];
        }

        return $options;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array{by: string, dir: string} $sort
     */
    private function sortRows(array &$rows, array $sort): void
    {
        [, $type] = self::SORTABLE[$sort['by']];
        $sign = $sort['dir'] === 'desc' ? -1 : 1;
        $key = $sort['by'];

        usort($rows, function (array $a, array $b) use ($key, $type, $sign): int {
            $result = $type === 'num'
                ? ((float) $a[$key] <=> (float) $b[$key])
                : $this->compareText((string) $a[$key], (string) $b[$key]);

            // Tiêu chí phụ: SSN, để hai dòng bằng nhau không đổi chỗ giữa các lần tải.
            return $result !== 0
                ? $sign * $result
                : strnatcasecmp((string) $a['ssn'], (string) $b['ssn']);
        });
    }

    /** So sánh chuỗi theo tiếng Việt nếu có ext-intl. */
    private function compareText(string $a, string $b): int
    {
        static $collator = false;

        if ($collator === false) {
            $collator = class_exists(\Collator::class) ? new \Collator('vi_VN') : null;
        }

        return $collator !== null ? (int) $collator->compare($a, $b) : strnatcasecmp($a, $b);
    }

    private function toDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        return new DateTimeImmutable((string) $value);
    }
}
