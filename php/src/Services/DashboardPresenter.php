<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\AttendanceRepository;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Trang chủ = bảng thống kê chấm công của một kỳ (tháng).
 *
 * Không tự tính lại quy tắc nghiệp vụ: cách xác định "ngày có công", "có tăng ca",
 * "thiếu lượt quẹt" lấy nguyên từ App\Services\MonthlyGridPresenter, phân loại ca lấy từ
 * App\Services\ShiftClassifier. Ở đây chỉ tổng hợp lại thành số liệu và dữ liệu vẽ biểu đồ.
 *
 * Chỉ đọc CSDL đúng MỘT lần cho mỗi kỳ (xem rules/database-safety.md).
 */
final class DashboardPresenter
{
    /** Số dòng tối đa của mỗi bảng xếp hạng. */
    private const TOP_LIMIT = 8;

    public function __construct(
        private readonly AttendanceRepository $repository,
        private readonly MonthlyGridPresenter $grid,
    ) {
    }

    /**
     * @param string $month yyyy-mm
     * @param array{dept?: string} $filters
     * @return array<string, mixed>
     */
    public function present(string $month, array $filters = []): array
    {
        $first = $this->monthStart($month);

        $error   = null;
        $records = [];

        try {
            $records = $this->repository->range($first, $first->modify('last day of this month'));
        } catch (\Throwable $e) {
            error_log('Dashboard failed: ' . $e->getMessage());
            $error = 'Không đọc được dữ liệu: ' . $e->getMessage();
        }

        return $this->presentFrom($records, $first->format('Y-m'), $filters, $error);
    }

    /**
     * Tổng hợp từ dữ liệu ĐÃ đọc sẵn — tách riêng để kiểm thử được mà không cần CSDL.
     *
     * @param array<int, array<string, mixed>> $records
     * @param array{dept?: string} $filters
     * @return array<string, mixed>
     */
    public function presentFrom(array $records, string $month, array $filters = [], ?string $error = null): array
    {
        $first = $this->monthStart($month);
        $dept  = trim((string) ($filters['dept'] ?? ''));

        // Cùng một tập dữ liệu, dựng lại bằng đúng cách tính của Bảng công theo tháng
        $grid = $this->grid->buildFrom($records, $first->format('Y-m'), '', ['dept' => $dept], [], $error);
        $rows = $grid['rows'];

        // Biểu đồ ca chỉ đếm lượt quẹt của những người còn lại sau bộ lọc bộ phận
        $scoped = $dept === ''
            ? $records
            : array_values(array_filter(
                $records,
                static fn (array $r): bool => trim((string) ($r['DEPTNAME'] ?? '')) === $dept
            ));

        return [
            'month'          => $first->format('Y-m'),
            'monthLabel'     => 'Tháng ' . $first->format('m/Y'),
            'prevMonth'      => $first->modify('-1 month')->format('Y-m'),
            'nextMonth'      => $first->modify('+1 month')->format('Y-m'),
            'isCurrentMonth' => $first->format('Y-m') === (new DateTimeImmutable('today'))->format('Y-m'),
            'filters'        => ['dept' => $dept],
            'deptOptions'    => $grid['deptOptions'],
            'kpis'           => $this->kpis($rows, count($scoped)),
            'chart'          => $this->chart($grid['days'], $rows),
            'shifts'         => $this->shifts($scoped),
            'depts'          => $this->depts($rows),
            'topPeople'      => $this->topPeople($rows),
            'partial'        => $this->partialPeople($rows),
            'hasData'        => $rows !== [],
            'error'          => $error,
        ];
    }

    /**
     * Danh sách người đi làm của MỘT ngày — dùng cho hộp thoại khi bấm vào cột biểu đồ.
     *
     * Ký hiệu, số giờ có mặt và cờ tăng ca lấy nguyên từ MonthlyGridPresenter::buildCell()
     * nên khớp từng ô với trang Bảng công theo tháng.
     *
     * @param array{dept?: string} $filters
     * @return array<string, mixed>
     */
    public function day(string $date, array $filters = []): array
    {
        $day  = $this->dayStart($date);
        $dept = trim((string) ($filters['dept'] ?? ''));

        $error   = null;
        $records = [];

        try {
            $records = $this->repository->daily($day);
        } catch (\Throwable $e) {
            error_log('Dashboard day failed: ' . $e->getMessage());
            $error = 'Không đọc được dữ liệu: ' . $e->getMessage();
        }

        $isWeekend = (int) $day->format('N') >= 6;
        $people    = [];

        foreach ($records as $record) {
            $ssn = (string) ($record['SSN'] ?? '');
            if ($ssn === '') {
                continue;
            }

            $recordDept = trim((string) ($record['DEPTNAME'] ?? ''));
            if ($dept !== '' && $recordDept !== $dept) {
                continue;
            }

            $people[$ssn] ??= [
                'ssn'     => $ssn,
                'name'    => (string) ($record['NAME'] ?? ''),
                'dept'    => $recordDept,
                'punches' => [],
            ];
            $people[$ssn]['punches'][] = $this->toDateTime($record['CHECKTIME']);
        }

        $rows = [];
        foreach ($people as $person) {
            $punches = $person['punches'];
            sort($punches);
            $cell = $this->grid->buildCell($punches, $person['ssn'], $isWeekend);

            $rows[] = [
                'ssn'        => $person['ssn'],
                'name'       => $person['name'],
                'dept'       => $person['dept'],
                'first'      => $punches[0]->format('H:i'),
                'last'       => $punches[count($punches) - 1]->format('H:i'),
                'punches'    => count($punches),
                'hoursLabel' => MonthlyGridPresenter::hoursShort((int) $cell['minutes']),
                'sym'        => $cell['sym'],
                'state'      => $cell['state'],
                'title'      => $cell['title'],
                'hasOt'      => $cell['hasOt'],
            ];
        }

        // Ai vào ca sớm nhất đứng trước; cùng giờ thì theo SSN cho ổn định
        usort($rows, static fn (array $a, array $b): int
            => [$a['first'], $a['ssn']] <=> [$b['first'], $b['ssn']]);

        return [
            'date'      => $day->format('Y-m-d'),
            'dateLabel' => $this->dayLabel($day),
            'legend'    => $this->legendFor($rows),
            'dept'      => $dept,
            'isWeekend' => $isWeekend,
            'total'     => count($rows),
            'punches'   => array_sum(array_column($rows, 'punches')),
            'ot'        => count(array_filter($rows, static fn (array $r): bool => $r['hasOt'])),
            'partial'   => count(array_filter($rows, static fn (array $r): bool => $r['state'] === 'partial')),
            'rows'      => $rows,
            'error'     => $error,
        ];
    }

    /**
     * Sáu con số tổng quan của kỳ.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array{key: string, label: string, value: string, hint: string}>
     */
    private function kpis(array $rows, int $punches): array
    {
        $sum = static fn (string $field): int => (int) array_sum(array_column($rows, $field));

        $minutes     = $sum('minutesTotal');
        $daysPresent = $sum('daysPresent');

        return [
            ['key' => 'people',  'label' => 'Người có chấm công', 'value' => (string) count($rows),
             'hint' => 'Có ít nhất một lượt quẹt trong kỳ'],
            ['key' => 'punches', 'label' => 'Lượt quẹt thẻ',      'value' => number_format($punches, 0, ',', '.'),
             'hint' => 'Tổng số bản ghi đọc từ máy chấm công'],
            ['key' => 'days',    'label' => 'Ngày công',          'value' => number_format($daysPresent, 0, ',', '.'),
             'hint' => 'Tổng số ngày có chấm công của mọi người'],
            ['key' => 'hours',   'label' => 'Tổng giờ có mặt',    'value' => MonthlyGridPresenter::hoursShort($minutes),
             'hint' => 'Tính từ lượt đầu đến lượt cuối của mỗi ngày'],
            ['key' => 'ot',      'label' => 'Ngày có tăng ca',    'value' => number_format($sum('daysOt'), 0, ',', '.'),
             'hint' => 'Có lượt quẹt rơi vào khung Tăng ca'],
            ['key' => 'partial', 'label' => 'Ngày thiếu lượt',    'value' => number_format($sum('daysPartial'), 0, ',', '.'),
             'hint' => 'Chỉ 1 lượt quẹt — không tính được giờ'],
        ];
    }

    /**
     * Cột "số người đi làm" của từng ngày trong kỳ. Chiều cao tính sẵn theo %
     * để view chỉ việc in ra, không phải tính toán.
     *
     * @param array<int, array{date: string, day: int, dow: string, isWeekend: bool}> $days
     * @param array<int, array<string, mixed>> $rows
     * @return array{max: int, bars: array<int, array<string, mixed>>}
     */
    private function chart(array $days, array $rows): array
    {
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $bars  = [];
        $max   = 0;

        foreach ($days as $day) {
            $people = 0;
            $ot     = 0;

            foreach ($rows as $row) {
                $cell = $row['cells'][$day['date']] ?? null;
                if ($cell === null || (int) ($cell['punches'] ?? 0) === 0) {
                    continue;
                }

                $people++;
                if ($cell['hasOt']) {
                    $ot++;
                }
            }

            $max = max($max, $people);
            $bars[] = [
                'date'      => $day['date'],
                'day'       => $day['day'],
                'dow'       => $day['dow'],
                'isWeekend' => $day['isWeekend'],
                'isToday'   => $day['date'] === $today,
                'people'    => $people,
                'ot'        => $ot,
            ];
        }

        foreach ($bars as $i => $bar) {
            $bars[$i]['heightPct'] = $max > 0 ? (int) round($bar['people'] / $max * 100) : 0;
            $bars[$i]['title'] = sprintf(
                '%s (%s): %d người đi làm%s',
                $this->dateLabel($bar['date']),
                $bar['dow'],
                $bar['people'],
                $bar['ot'] > 0 ? ' · ' . $bar['ot'] . ' người có tăng ca' : ''
            );
        }

        return ['max' => $max, 'bars' => $bars];
    }

    /**
     * Số lượt quẹt theo từng khung ca, dùng đúng App\Services\ShiftClassifier.
     *
     * @param array<int, array<string, mixed>> $records
     * @return array<int, array{label: string, css: string, text: string, count: int, pct: int}>
     */
    private function shifts(array $records): array
    {
        $counts = [];
        $colors = [];

        foreach (ShiftClassifier::legend() as $shift) {
            $counts[$shift['label']] = 0;
            $colors[$shift['label']] = $shift;
        }
        $counts['Không thuộc khung nào'] = 0;

        foreach ($records as $record) {
            $shift = ShiftClassifier::classify(
                (string) ($record['SSN'] ?? ''),
                $this->toDateTime($record['CHECKTIME'])
            );

            $label = $shift['label'] !== '' ? $shift['label'] : 'Không thuộc khung nào';
            $counts[$label]++;
        }

        $total = array_sum($counts);
        $out   = [];

        foreach ($counts as $label => $count) {
            $out[] = [
                'label' => (string) $label,
                'css'   => $colors[$label]['css']  ?? '#c3ccd4',
                'text'  => $colors[$label]['text'] ?? '#1a1a1a',
                'count' => $count,
                'pct'   => $total > 0 ? (int) round($count / $total * 100) : 0,
            ];
        }

        return $out;
    }

    /**
     * Xếp hạng bộ phận theo tổng giờ có mặt.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function depts(array $rows): array
    {
        $depts = [];

        foreach ($rows as $row) {
            $name = (string) $row['dept'] !== '' ? (string) $row['dept'] : '(không có bộ phận)';

            $depts[$name] ??= ['name' => $name, 'people' => 0, 'minutes' => 0, 'daysPresent' => 0, 'daysOt' => 0];
            $depts[$name]['people']++;
            $depts[$name]['minutes']     += (int) $row['minutesTotal'];
            $depts[$name]['daysPresent'] += (int) $row['daysPresent'];
            $depts[$name]['daysOt']      += (int) $row['daysOt'];
        }

        $depts = array_values($depts);
        usort($depts, static fn (array $a, array $b): int => $b['minutes'] <=> $a['minutes']);

        $max   = $depts !== [] ? (int) $depts[0]['minutes'] : 0;
        $depts = array_slice($depts, 0, self::TOP_LIMIT);

        foreach ($depts as $i => $dept) {
            $depts[$i]['hoursLabel'] = MonthlyGridPresenter::hoursShort((int) $dept['minutes']);
            $depts[$i]['pct'] = $max > 0 ? (int) round($dept['minutes'] / $max * 100) : 0;
        }

        return $depts;
    }

    /**
     * Người có nhiều ngày công nhất; hoà thì xếp theo tổng giờ.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function topPeople(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int
            => [$b['daysPresent'], $b['minutesTotal']] <=> [$a['daysPresent'], $a['minutesTotal']]);

        return array_map(
            static fn (array $r): array => [
                'ssn'         => $r['ssn'],
                'name'        => $r['name'],
                'dept'        => $r['dept'],
                'daysPresent' => $r['daysPresent'],
                'daysOt'      => $r['daysOt'],
                'hoursLabel'  => $r['hoursLabel'],
            ],
            array_slice($rows, 0, self::TOP_LIMIT)
        );
    }

    /**
     * Người có ngày chỉ quẹt một lượt — chỗ dữ liệu cần rà lại.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array{total: int, rows: array<int, array<string, mixed>>}
     */
    private function partialPeople(array $rows): array
    {
        $flagged = array_values(array_filter($rows, static fn (array $r): bool => (int) $r['daysPartial'] > 0));

        usort($flagged, static fn (array $a, array $b): int => $b['daysPartial'] <=> $a['daysPartial']);

        return [
            'total' => count($flagged),
            'rows'  => array_map(
                static fn (array $r): array => [
                    'ssn'         => $r['ssn'],
                    'name'        => $r['name'],
                    'dept'        => $r['dept'],
                    'daysPartial' => $r['daysPartial'],
                    'daysPresent' => $r['daysPresent'],
                ],
                array_slice($flagged, 0, self::TOP_LIMIT)
            ),
        ];
    }

    private function dateLabel(string $date): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $d instanceof DateTimeImmutable ? $d->format('d/m') : $date;
    }

    /**
     * Chú thích ký hiệu — chỉ giữ những trạng thái thực sự xuất hiện trong bảng,
     * để người đọc không phải dò qua các ký hiệu không có ở đây.
     * Nội dung lấy từ MonthlyGridPresenter::legend() nên trùng với trang Bảng công.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array{sym: string, state: string, text: string}>
     */
    private function legendFor(array $rows): array
    {
        $used = array_unique(array_column($rows, 'state'));
        if ($used === []) {
            return [];
        }

        $legend = array_values(array_filter(
            MonthlyGridPresenter::legend(),
            static fn (array $item): bool => in_array($item['state'], $used, true)
        ));

        // Ký hiệu "TC+" không có trong legend gốc: đó là tăng ca rơi vào cuối tuần
        if (in_array('TC+', array_column($rows, 'sym'), true)) {
            $legend[] = ['sym' => 'TC+', 'state' => 'ot', 'text' => 'Tăng ca vào cuối tuần'];
        }

        return $legend;
    }

    /** Ngày dạng yyyy-mm-dd; sai định dạng thì quay về hôm nay. */
    private function dayStart(string $date): DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $d instanceof DateTimeImmutable ? $d : new DateTimeImmutable('today');
    }

    /** "Thứ Bảy, 23/08/2026" */
    private function dayLabel(DateTimeImmutable $day): string
    {
        $names = [1 => 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'];

        return $names[(int) $day->format('N')] . ', ' . $day->format('d/m/Y');
    }

    private function monthStart(string $month): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');

        return $date instanceof DateTimeImmutable
            ? $date
            : new DateTimeImmutable('first day of this month');
    }

    private function toDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        return new DateTimeImmutable((string) $value);
    }
}
