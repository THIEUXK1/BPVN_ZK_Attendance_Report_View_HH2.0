<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class AttendanceExcelExporter
{
    private const HEADERS = [
        'SSN', 'Name', 'Check Time', 'Dept Name', 'Sensor ID',
        'User ID', 'Date', 'Month/Year', 'Hour', 'Shift Type',
    ];

    /** @param array<int, array<string, mixed>> $rows */
    public function export(array $rows, ?DateTimeImmutable $fromDate, ?DateTimeImmutable $toDate): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Attendance Report Detailed');

        // ================= Header =================
        foreach (self::HEADERS as $index => $header) {
            $sheet->setCellValue([$index + 1, 1], $header);
        }

        $lastColumn = count(self::HEADERS);
        $headerRange = 'A1:' . $sheet->getCell([$lastColumn, 1])->getColumn() . '1';
        $headerStyle = $sheet->getStyle($headerRange);
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0078D7');
        $headerStyle->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // ================= Dữ liệu =================
        $row = 2;
        foreach ($rows as $item) {
            $ssn       = (string) ($item['SSN'] ?? '');
            $checktime = $this->toDateTime($item['CHECKTIME']);

            $sheet->setCellValueExplicit([1, $row], $ssn, DataType::TYPE_STRING);
            $sheet->setCellValue([2, $row], $item['NAME']);

            $sheet->setCellValue([3, $row], ExcelDate::PHPToExcel($checktime));

            $sheet->setCellValue([4, $row], $item['DEPTNAME']);
            $sheet->setCellValueExplicit([5, $row], (string) ($item['SENSORID'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue([6, $row], $item['USERID']);

            $sheet->setCellValueExplicit([7, $row], $checktime->format('d/m/Y'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([8, $row], $checktime->format('m/Y'), DataType::TYPE_STRING);

            // ================= Xác định loại ca và màu =================
            $shift = ShiftClassifier::classify($ssn, $checktime);

            $sheet->setCellValueExplicit([9, $row], $checktime->format('H:i'), DataType::TYPE_STRING);
            $sheet->getStyle([9, $row])->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB($shift['argb']);

            $sheet->setCellValue([10, $row], $shift['label']);

            $row++;
        }

        // ================= Định dạng sheet chung =================
        $lastRow = max($row - 1, 1);
        $lastColumnLetter = $sheet->getCell([$lastColumn, 1])->getColumn();

        // Kẻ bảng và căn lề một lần cho cả vùng dữ liệu. Trước đây làm theo từng dòng,
        // với báo cáo vài chục nghìn lượt quẹt thì số đối tượng style tạo ra là nguyên nhân
        // chính làm chạm giới hạn RAM.
        if ($lastRow > 1) {
            $bodyStyle = $sheet->getStyle('A2:' . $lastColumnLetter . $lastRow);
            $bodyStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $bodyStyle->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->getStyle('C2:C' . $lastRow)
                ->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm:ss');
        }
        $sheet->setAutoFilter('A1:' . $sheet->getCell([$lastColumn, $lastRow])->getColumn() . $lastRow);

        for ($col = 1; $col <= $lastColumn; $col++) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet->freezePane('A2');

        // ================= Xuất Excel =================
        $filename = 'AttendanceReport_' . date('Ymd_Hi') . '.xlsx';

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
        // File chỉ có dữ liệu thô, không công thức — bỏ bước tính lại cho nhẹ
        $writer->setPreCalculateFormulas(false);
        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $writer);
    }

    private function toDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        return new DateTimeImmutable((string) $value);
    }
}
