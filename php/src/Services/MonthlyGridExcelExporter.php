<?php
declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Xuất "Bảng công theo tháng" ra Excel, giữ đúng bố cục đang thấy trên web:
 * 4 cột thông tin, dải ngày của kỳ, 5 cột tổng kết, chú thích ký hiệu ở cuối.
 *
 * Nhận thẳng mảng do MonthlyGridPresenter trả về, nên file luôn khớp với màn hình:
 * cùng bộ lọc, cùng thứ tự sắp xếp, cùng ký hiệu.
 */
final class MonthlyGridExcelExporter
{
    /** Cột tổng kết: [nhãn, khoá trong dòng, tooltip]. Trùng với views/grid.php. */
    private const SUMMARY = [
        ['Công',  'daysPresent', 'Số ngày có ít nhất một lượt quẹt thẻ'],
        ['Giờ',   'hoursLabel',  'Tổng thời gian có mặt = lượt cuối trừ lượt đầu của mỗi ngày'],
        ['T7/CN', 'daysWeekend', 'Số ngày cuối tuần có đi làm'],
        ['TC',    'daysOt',      'Số ngày có lượt rơi vào khung Tăng ca'],
        ['Thiếu', 'daysPartial', 'Số ngày chỉ có 1 lượt quẹt'],
    ];

    private const INFO = ['#', 'SSN', 'Họ tên', 'Bộ phận'];

    /** @param array<string, mixed> $data kết quả của MonthlyGridPresenter::present() */
    public function export(array $data): void
    {
        $days = $data['days'];
        $rows = $data['rows'];

        $dayCount  = count($days);
        $infoCount = count(self::INFO);
        $sumCount  = count(self::SUMMARY);
        $lastCol   = $infoCount + $dayCount + $sumCount;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Bang cong ' . str_replace('-', '_', $data['month']));

        // ================= Dòng 1: tiêu đề =================
        $sheet->setCellValue([1, 1], mb_strtoupper('Bảng công ' . $data['monthLabel'], 'UTF-8'));
        $sheet->mergeCells([1, 1, $lastCol, 1]);
        $sheet->getStyle([1, 1])->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle([1, 1])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // ================= Dòng 2: chú thích nguồn =================
        $note = $data['people'] . ' người · ' . $data['totalPunches'] . ' lượt quẹt'
            . ($data['keyword'] !== '' ? ' · tìm "' . $data['keyword'] . '"' : '')
            . ($data['filters']['dept'] !== '' ? ' · bộ phận ' . $data['filters']['dept'] : '')
            . ' — nguồn: máy chấm công ZKTime. Không kết luận đi trễ / vắng / thiếu giờ'
            . ' vì dự án không có bảng phân ca.';
        $sheet->setCellValue([1, 2], $note);
        $sheet->mergeCells([1, 2, $lastCol, 2]);
        $sheet->getStyle([1, 2])->getFont()->setItalic(true)->setSize(9)
            ->getColor()->setARGB('FF6B7885');

        // ================= Dòng 3-4: header hai tầng =================
        $headTop = 3;
        $headSub = 4;

        foreach (self::INFO as $i => $label) {
            $col = $i + 1;
            $sheet->setCellValue([$col, $headTop], $label);
            $sheet->mergeCells([$col, $headTop, $col, $headSub]);
        }

        $firstDayCol = $infoCount + 1;
        $lastDayCol  = $infoCount + $dayCount;
        $sheet->setCellValue([$firstDayCol, $headTop], mb_strtoupper('Lịch ' . $data['monthLabel'], 'UTF-8'));
        $sheet->mergeCells([$firstDayCol, $headTop, $lastDayCol, $headTop]);

        foreach ($days as $i => $day) {
            $col = $firstDayCol + $i;
            $sheet->setCellValue([$col, $headSub], $day['day'] . "\n" . $day['dow']);
            if ($day['isWeekend']) {
                $sheet->getStyle([$col, $headSub])->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE9EDF1');
            }
        }

        foreach (self::SUMMARY as $i => [$label, , $tip]) {
            $col = $lastDayCol + $i + 1;
            $sheet->setCellValue([$col, $headTop], $label);
            $sheet->mergeCells([$col, $headTop, $col, $headSub]);
            $sheet->getComment([$col, $headTop])->getText()->createTextRun($tip);
        }

        $headRange = $this->range($sheet, 1, $headTop, $lastCol, $headSub);
        $headStyle = $sheet->getStyle($headRange);
        $headStyle->getFont()->setBold(true)->setSize(9)->getColor()->setARGB('FF46535F');
        $headStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEDF1F4');
        $headStyle->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $headStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // ================= Dữ liệu =================
        $row = $headSub + 1;

        foreach ($rows as $item) {
            $sheet->setCellValue([1, $row], $item['index']);
            $sheet->setCellValueExplicit([2, $row], (string) $item['ssn'], DataType::TYPE_STRING);
            $sheet->setCellValue([3, $row], $item['name']);
            $sheet->setCellValue([4, $row], $item['dept'] !== '' ? $item['dept'] : '—');

            foreach ($days as $i => $day) {
                $col  = $firstDayCol + $i;
                $cell = $item['cells'][$day['date']];

                $sheet->setCellValueExplicit([$col, $row], (string) $cell['sym'], DataType::TYPE_STRING);

                [$bg, $fg] = MonthlyGridPresenter::STATE_ARGB[$cell['state']] ?? ['FFFFFFFF', 'FF1C2530'];
                $style = $sheet->getStyle([$col, $row]);
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($bg);
                $style->getFont()->setBold(true)->getColor()->setARGB($fg);

                // Chi tiết ngày đó nằm trong ghi chú ô, giống tooltip trên web.
                if ($cell['punches'] > 0) {
                    $sheet->getComment([$col, $row])->getText()->createTextRun(
                        $day['day'] . '/' . substr($data['month'], 5, 2) . ' (' . $day['dow'] . ')' . "\n" . $cell['title']
                    );
                }
            }

            foreach (self::SUMMARY as $i => [, $key, ]) {
                $col = $lastDayCol + $i + 1;
                $value = $item[$key];
                if ($value === 0 || $value === '—') {
                    $sheet->setCellValueExplicit([$col, $row], '—', DataType::TYPE_STRING);
                } elseif (is_int($value)) {
                    $sheet->setCellValue([$col, $row], $value);
                } else {
                    $sheet->setCellValueExplicit([$col, $row], (string) $value, DataType::TYPE_STRING);
                }
                $sheet->getStyle([$col, $row])->getFont()->setBold(true);
                $sheet->getStyle([$col, $row])->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFB');
            }

            $row++;
        }

        $lastRow = max($row - 1, $headSub);

        // ================= Kẻ bảng & căn lề =================
        $bodyRange = $this->range($sheet, 1, $headSub + 1, $lastCol, $lastRow);
        if ($rows !== []) {
            $body = $sheet->getStyle($bodyRange);
            $body->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFDDE3E8');
            $body->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            // Cột ngày + cột tổng kết căn giữa; 4 cột thông tin để căn trái cho dễ đọc.
            $sheet->getStyle($this->range($sheet, $firstDayCol, $headSub + 1, $lastCol, $lastRow))
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($this->range($sheet, 1, $headSub + 1, 1, $lastRow))
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // ================= Chú thích ký hiệu =================
        $legendRow = $lastRow + 2;
        $sheet->setCellValue([1, $legendRow], 'Chú thích:');
        $sheet->getStyle([1, $legendRow])->getFont()->setBold(true);

        $legend = $data['legend'];
        $legend[] = ['sym' => 'TC+', 'state' => 'ot', 'text' => 'Tăng ca vào cuối tuần'];

        foreach ($legend as $i => $item) {
            $line = $legendRow + $i + 1;

            $sheet->setCellValueExplicit([2, $line], (string) $item['sym'], DataType::TYPE_STRING);
            [$bg, $fg] = MonthlyGridPresenter::STATE_ARGB[$item['state']] ?? ['FFFFFFFF', 'FF1C2530'];
            $keyStyle = $sheet->getStyle([2, $line]);
            $keyStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($bg);
            $keyStyle->getFont()->setBold(true)->getColor()->setARGB($fg);
            $keyStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $keyStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFDDE3E8');

            $sheet->setCellValue([3, $line], $item['text']);
            $sheet->mergeCells([3, $line, min(8, $lastCol), $line]);
        }

        // ================= Định dạng chung =================
        $sheet->getColumnDimensionByColumn(1)->setWidth(5);    // #
        $sheet->getColumnDimensionByColumn(2)->setWidth(11);   // SSN
        $sheet->getColumnDimensionByColumn(3)->setWidth(24);   // Họ tên
        $sheet->getColumnDimensionByColumn(4)->setWidth(11);   // Bộ phận

        for ($col = $firstDayCol; $col <= $lastDayCol; $col++) {
            $sheet->getColumnDimensionByColumn($col)->setWidth(4.6);
        }
        for ($col = $lastDayCol + 1; $col <= $lastCol; $col++) {
            $sheet->getColumnDimensionByColumn($col)->setWidth(8);
        }

        $sheet->getRowDimension($headSub)->setRowHeight(30);
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        // Khoá 4 cột thông tin và 2 dòng header khi cuộn
        $sheet->freezePane($sheet->getCell([$firstDayCol, $headSub + 1])->getCoordinate());

        // In ra: ngang khổ A4, lặp lại header ở mỗi trang
        $setup = $sheet->getPageSetup();
        $setup->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(0);
        $setup->setRowsToRepeatAtTopByStartAndEnd($headTop, $headSub);

        // ================= Xuất file =================
        $filename = 'BangCongThang_' . str_replace('-', '', $data['month']) . '_' . date('Ymd_Hi') . '.xlsx';

        if (!headers_sent()) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
        }

        // Đẩy hết buffer đang mở rồi mới ghi: file đi thẳng ra client, không giữ trong RAM
        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        $writer = new Xlsx($spreadsheet);
        // Lưới chỉ chứa dữ liệu thô, không công thức — bỏ bước tính lại cho nhẹ
        $writer->setPreCalculateFormulas(false);
        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $writer);
    }

    /** Chuỗi vùng kiểu "A1:AZ40" từ toạ độ cột/dòng. */
    private function range(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        int $fromCol,
        int $fromRow,
        int $toCol,
        int $toRow
    ): string {
        return $sheet->getCell([$fromCol, $fromRow])->getCoordinate()
            . ':' . $sheet->getCell([$toCol, $toRow])->getCoordinate();
    }
}
