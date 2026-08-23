<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeInterface;

/**
 * Phân loại ca làm việc theo giờ chấm công.
 * Dùng chung cho cả bảng hiển thị trên web và file Excel xuất ra,
 * để hai nơi luôn cho cùng kết quả.
 */
final class ShiftClassifier
{
    // [nhãn, màu ARGB cho Excel, màu nền CSS, màu chữ CSS]
    private const SHIFTS = [
        'in'      => ['Giờ vào ca',           'FFFF0000', '#FF0000', '#FFFFFF'],
        'office'  => ['Giờ hành chính',       'FFADD8E6', '#ADD8E6', '#1a1a1a'],
        'after'   => ['Ngoài giờ hành chính', 'FFD3D3D3', '#D3D3D3', '#1a1a1a'],
        'out'     => ['Giờ về ca',            'FF008000', '#008000', '#FFFFFF'],
        'ot'      => ['Tăng ca',              'FF800080', '#800080', '#FFFFFF'],
        'none'    => ['',                     'FFFFFFFF', 'transparent', 'inherit'],
    ];

    /**
     * @return array{label: string, argb: string, css: string, text: string}
     */
    public static function classify(string $ssn, DateTimeInterface $checktime): array
    {
        return self::shift(self::key($ssn, $checktime));
    }

    /** Danh sách chú thích màu để hiển thị trên web. */
    public static function legend(): array
    {
        return array_map(
            static fn (string $key): array => self::shift($key),
            ['in', 'office', 'after', 'out', 'ot']
        );
    }

    private static function key(string $ssn, DateTimeInterface $checktime): string
    {
        $timeOfDay = (int) $checktime->format('H') * 3600
            + (int) $checktime->format('i') * 60
            + (int) $checktime->format('s');

        $at = static fn (int $h, int $m, int $s = 0): int => $h * 3600 + $m * 60 + $s;

        // TV0295 làm giờ hành chính nên có khung giờ riêng
        if (strcasecmp($ssn, 'TV0295') === 0) {
            if ($timeOfDay >= $at(0, 1) && $timeOfDay < $at(7, 55)) {
                return 'in';
            }
            if ($timeOfDay >= $at(7, 55) && $timeOfDay <= $at(17, 5)) {
                return 'office';
            }
            if ($timeOfDay > $at(17, 5) && $timeOfDay <= $at(23, 59, 59)) {
                return 'after';
            }

            return 'none';
        }

        if ($timeOfDay >= $at(0, 1) && $timeOfDay < $at(6, 55)) {
            return 'in';
        }
        if ($timeOfDay >= $at(16, 5) && $timeOfDay < $at(20, 5)) {
            return 'out';
        }
        if ($timeOfDay >= $at(20, 5)) {
            return 'ot';
        }

        return 'none';
    }

    /** @return array{label: string, argb: string, css: string, text: string} */
    private static function shift(string $key): array
    {
        [$label, $argb, $css, $text] = self::SHIFTS[$key];

        return ['label' => $label, 'argb' => $argb, 'css' => $css, 'text' => $text];
    }
}
