<?php

namespace App\Models;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Mzdová rekapitulace (DOCHAZKA) xlsx – Pizza Punk (HPP + DPP P) ar Vintage Pizza (DPP).
 * Layout ager July 2026 er file gulor moto hubohu.
 */
class AttendanceSheetExporter
{
    public const FIRST_ROW = 10;          // 1 tarikh er row
    public const YELLOW    = 'FFFFFF00';

    /** DPP limit: prottek employee mash e max 25 ghonta ar max 12000 Kč */
    public const DPP_MAX_HOURS = 25;
    public const DPP_MAX_PAY   = 12000;
    /** User er contract e hourly_rate na thakle */
    public const DEFAULT_RATE  = 400;

    /**
     * Restaurant onujayi setting.
     * dpp_rules (auto hours er jonno):
     *   days      'weekend' = shudhu weekend/holiday (type 2/3), 'open' = closedDow chara sob din
     *   closedDow ISO weekday (1 = Monday ... 7 = Sunday) je din bondho
     *   maxPerDay ekdine koto jon DPP (ideally)
     */
    public const RESTAURANTS = [
        'pizza-punk' => [
            'title'  => 'PIZZA PUNK',
            'file'   => 'PIZZA PUNK  - DOCHAZKA - %d -%d.xlsx',
            'sheets' => [
                'hpp' => ['title' => 'HPP',   'type' => 'hpp'],
                'dpp' => ['title' => 'DPP P', 'type' => 'dpp'],
            ],
            'dpp_rules' => ['days' => 'weekend', 'closedDow' => [], 'maxPerDay' => 2, 'shift' => [4, 5]],
        ],
        'vintage' => [ // Andel
            'title'  => 'VINTAGE PIZZA',
            'file'   => 'VINTAGE PIZZA  - DOCHAZKA - %d -%d.xlsx',
            'sheets' => [
                'dpp' => ['title' => 'DPP', 'type' => 'dpp'],
            ],
            'dpp_rules' => ['days' => 'open', 'closedDow' => [7], 'maxPerDay' => 1, 'shift' => [3, 5]],
        ],
    ];

    public const LEGEND = [
        ['Zaměstnanci  přítomni v práci', 'X (nebo počet hodin)'],
        ['Zaměstnanci na neschopence', 'N'],
        ['Zaměstnanci - neplacené volno', 'NP'],
        ['Zaměstnanci dovolená', 'D'],
    ];

    /* ------------------------------------------------------------------ */
    /*  Tarikh / chhutir din                                               */
    /* ------------------------------------------------------------------ */

    /** Czech sorkari chhuti (YYYY-MM-DD => true) */
    public static function czechHolidays(int $year): array
    {
        // Easter Sunday (Anonymous Gregorian algorithm) – calendar extension lage na
        $a = $year % 19; $b = intdiv($year, 100); $c = $year % 100;
        $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31); $day = (($h + $l - 7 * $m + 114) % 31) + 1;
        $easter = new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));

        $list = [
            "$year-01-01", "$year-05-01", "$year-05-08", "$year-07-05", "$year-07-06",
            "$year-09-28", "$year-10-28", "$year-11-17", "$year-12-24", "$year-12-25", "$year-12-26",
            $easter->modify('-2 days')->format('Y-m-d'),   // Velký pátek
            $easter->modify('+1 day')->format('Y-m-d'),    // Velikonoční pondělí
        ];

        return array_fill_keys($list, true);
    }

    /**
     * Mash er prottek din: [day => ['date' => DateTimeImmutable, 'weekend' => bool, 'type' => 1|2|3]]
     * type: 1 = weekday, 2 = weekend, 3 = bank holiday (holiday weekend e porleo 3)
     */
    public static function monthDays(int $year, int $month): array
    {
        $holidays = self::czechHolidays($year);
        $first    = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $days     = [];

        for ($d = 1; $d <= (int) $first->format('t'); $d++) {
            $date    = $first->setDate($year, $month, $d);
            $weekend = (int) $date->format('N') >= 6;
            $days[$d] = [
                'date'    => $date,
                'weekend' => $weekend,
                'type'    => isset($holidays[$date->format('Y-m-d')]) ? 3 : ($weekend ? 2 : 1),
            ];
        }

        return $days;
    }

    /* ------------------------------------------------------------------ */
    /*  Workbook                                                           */
    /* ------------------------------------------------------------------ */

    /**
     * $input = [
     *   'hpp' => ['columns' => [['name' => 'GALLUCCI HPP', 'values' => [1 => 'X', ...]], ...]],
     *   'dpp' => ['columns' => [['name' => 'YASHCHENKO DPP', 'rate' => 400, 'values' => [4 => 5, ...]]],
     *             'types'   => [1 => 1, 2 => 1, ...]],
     * ]
     */
    public function build(string $restaurant, int $year, int $month, array $input): Spreadsheet
    {
        $config = self::RESTAURANTS[$restaurant];
        $days   = self::monthDays($year, $month);

        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $book->removeSheetByIndex(0);

        foreach ($config['sheets'] as $key => $sheetConfig) {
            $sheet = new Worksheet($book, $sheetConfig['title']);
            $book->addSheet($sheet);
            $this->pageSetup($sheet);

            $data = $input[$key] ?? [];
            $columns = array_values($data['columns'] ?? []);

            if ($sheetConfig['type'] === 'hpp') {
                $this->buildHpp($sheet, $config['title'], $year, $month, $days, $columns);
            } else {
                $types = $data['types'] ?? [];
                foreach ($days as $d => $info) {
                    $t = (int) ($types[$d] ?? $info['type']);
                    $days[$d]['type'] = in_array($t, [1, 2, 3], true) ? $t : $info['type'];
                }
                $this->buildDpp($sheet, $restaurant, $config['title'], $year, $month, $days, $columns);
            }
        }

        $book->setActiveSheetIndex(0);

        return $book;
    }

    public function fileName(string $restaurant, int $year, int $month): string
    {
        return sprintf(self::RESTAURANTS[$restaurant]['file'], $month, $year);
    }

    /* ------------------------------------------------------------------ */
    /*  HPP sheet (Pizza Punk)                                             */
    /* ------------------------------------------------------------------ */

    private function buildHpp(Worksheet $s, string $title, int $year, int $month, array $days, array $columns): void
    {
        $s->setCellValue('A1', "Mzdová rekapitulace za měsíc {$month}/{$year} {$title}");
        $s->getStyle('A1')->getFont()->setSize(14)->setBold(true);

        $this->legend($s, 'A', 'C', 'D', true, true);
        $s->mergeCells('B8:E8');

        $firstCol = 2; // B
        $lastCol  = $firstCol + max(count($columns), 1) - 1;
        $lastRow  = self::FIRST_ROW + count($days) - 1;

        // Naam (row 9)
        foreach ($columns as $i => $col) {
            $this->setText($s, Coordinate::stringFromColumnIndex($firstCol + $i) . '9', $col['name'] ?? '');
        }
        $this->styleRange($s, $firstCol, 9, $lastCol, 9, bold: true, border: Border::BORDER_THIN);
        $s->getStyle($this->range($firstCol, 9, $lastCol, 9))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        foreach ($days as $d => $info) {
            $row = self::FIRST_ROW + $d - 1;
            $this->dateCell($s, $row, $info['date']);

            foreach ($columns as $i => $col) {
                if ($info['weekend']) {
                    continue; // weekend faka thake
                }
                $this->setValue($s, $firstCol + $i, $row, $col['values'][$d] ?? null);
            }

            if ($info['weekend']) {
                $this->fill($s, $this->range(1, $row, $lastCol, $row));
            }
        }

        $this->styleRange($s, $firstCol, self::FIRST_ROW, $lastCol, $lastRow, bold: true, border: Border::BORDER_THIN);

        // Row height / column width
        foreach ([1 => 18, 2 => 8, 3 => 16.5, 4 => 14, 5 => 14, 6 => 14, 7 => 8, 8 => 8, 9 => 13] as $r => $h) {
            $s->getRowDimension($r)->setRowHeight($h);
        }
        for ($r = self::FIRST_ROW; $r <= $lastRow; $r++) {
            $s->getRowDimension($r)->setRowHeight(15);
        }
        $s->getColumnDimension('A')->setWidth(17.18);
        $s->getColumnDimension('B')->setWidth(21.82);
    }

    /* ------------------------------------------------------------------ */
    /*  DPP sheet (Pizza Punk "DPP P" / Vintage "DPP")                     */
    /* ------------------------------------------------------------------ */

    private function buildDpp(Worksheet $s, string $restaurant, string $title, int $year, int $month, array $days, array $columns): void
    {
        $vintage  = $restaurant === 'vintage';
        $firstCol = 3; // C
        $count    = max(count($columns), 1);
        $lastCol  = $firstCol + $count - 1;
        $firstRow = self::FIRST_ROW;
        $lastRow  = $firstRow + count($days) - 1;   // mash er sesh din er row (style er jonno)
        // Formula range sob somoy row 10-40 (31 din), choto mash eo; total row 41, salary row 43
        $formulaRow = $firstRow + 30;
        $sumRow     = $formulaRow + 1;
        $payRow     = $formulaRow + 3;

        // Vintage: employee er por hidden row-sum column, tarpor 1 faka, tarpor legend (K:L)
        // Pizza Punk: employee er por 1 faka, tarpor legend (G:H)
        $rowSumCol = $vintage ? $lastCol + 1 : null;
        $legendCol = $vintage ? $lastCol + 3 : $lastCol + 2;
        $legendLbl = $legendCol + 1;
        $L  = fn (int $c) => Coordinate::stringFromColumnIndex($c);

        // Title + legend
        if ($vintage) {
            $s->setCellValue('C1', "Mzdová rekapitulace za měsíc {$month}/{$year} {$title}");
            $s->getStyle('C1')->getFont()->setSize(14)->setBold(true);
            $this->legend($s, 'C', 'D', null, false, false);
        } else {
            $s->setCellValue('A1', "Mzdová rekapitulace za měsíc {$month}/{$year} {$title}");
            $s->getStyle('A1')->getFont()->setSize(14)->setBold(true);
            $this->legend($s, 'A', 'C', 'D', false, true);
            $s->mergeCells('C8:D8');
        }

        // Naam (row 9)
        foreach ($columns as $i => $col) {
            $this->setText($s, $L($firstCol + $i) . '9', $col['name'] ?? '');
        }
        $this->styleRange($s, $firstCol, 9, $lastCol, 9, bold: true, border: Border::BORDER_THIN);
        $s->getStyle($this->range($firstCol, 9, $lastCol, 9))->getAlignment()
            ->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);

        // Din er row
        foreach ($days as $d => $info) {
            $row = $firstRow + $d - 1;
            $this->dateCell($s, $row, $info['date']);

            $s->setCellValue("B{$row}", $info['type']);
            $b = $s->getStyle("B{$row}");
            $b->getFont()->setName('Calibri')->setSize(12)->setBold(false)->setItalic(true);
            $b->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $b->getBorders()->getLeft()->setBorderStyle(Border::BORDER_MEDIUM);
            $b->getBorders()->getRight()->setBorderStyle(Border::BORDER_MEDIUM);

            if ($info['weekend']) {
                $this->fill($s, "A{$row}:B{$row}");
            }

            foreach ($columns as $i => $col) {
                $this->setValue($s, $firstCol + $i, $row, $col['values'][$d] ?? null);
            }

            if ($rowSumCol) {
                $s->setCellValue($L($rowSumCol) . $row, "=SUM({$L($firstCol)}{$row}:{$L($lastCol)}{$row})");
            }
        }
        $this->styleRange($s, $firstCol, $firstRow, $lastCol, $lastRow, bold: true, border: Border::BORDER_THIN);

        // Hidden legend: 1 / 2 / 3
        $labels = $vintage ? ['Feriale', 'Fine settimana', 'Festivo'] : ['Weekday', 'Weekend', 'Bank-holiday'];
        foreach ($labels as $i => $label) {
            $s->setCellValue($L($legendCol) . ($firstRow + $i), $i + 1);
            $s->setCellValue($L($legendLbl) . ($firstRow + $i), $label);
        }
        $g1 = '$' . $L($legendCol) . '$' . $firstRow;
        $g2 = '$' . $L($legendCol) . '$' . ($firstRow + 1);
        $g3 = '$' . $L($legendCol) . '$' . ($firstRow + 2);
        $bRange = "\$B\${$firstRow}:\$B\${$formulaRow}";

        // SUM ar taka-r formula (rate = user er hourly_rate)
        foreach ($columns as $i => $col) {
            $c    = $L($firstCol + $i);
            $rate = $this->rate($col['rate'] ?? null);
            $rng  = "{$c}{$firstRow}:{$c}{$formulaRow}";

            $s->setCellValue("{$c}{$sumRow}", "=SUM({$rng})");
            $s->setCellValue("{$c}{$payRow}",
                "=(SUMIFS({$rng},{$bRange},{$g1})*{$rate})"
                . "+(SUMIFS({$rng},{$bRange},{$g2}))*1.1*{$rate}"
                . "+(SUMIFS({$rng},{$bRange},{$g3}))*2*{$rate}");
        }
        foreach ([$sumRow, $payRow] as $r) {
            $st = $s->getStyle($this->range($firstCol, $r, $lastCol, $r));
            $st->getFont()->setBold(true);
            $st->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        if ($rowSumCol) {
            $rs = $L($rowSumCol);
            $s->setCellValue("{$rs}{$sumRow}", "=SUM({$L($firstCol)}{$sumRow}:{$L($lastCol)}{$sumRow})");
            $s->setCellValue("{$rs}" . ($sumRow + 1), "=SUM({$rs}{$firstRow}:{$rs}{$formulaRow})");
            $s->getColumnDimension($rs)->setVisible(false);
            $s->getColumnDimension($rs)->setWidth(8.73);
        }
        $s->getColumnDimension($L($legendCol))->setVisible(false);
        $s->getColumnDimension($L($legendLbl))->setVisible(false);

        // Row height
        $top = $vintage
            ? [1 => 18, 2 => 8, 3 => 16.5, 4 => 13, 5 => 13, 6 => 13, 7 => 8, 8 => 8, 9 => 26]
            : [1 => 18, 2 => 8, 3 => 16.5, 4 => 14, 5 => 14, 6 => 14, 7 => 3.75, 8 => 7.5, 9 => 26];
        foreach ($top as $r => $h) {
            $s->getRowDimension($r)->setRowHeight($h);
        }
        for ($r = $firstRow; $r <= $formulaRow; $r++) {
            $h = [0 => 18, 1 => 16.5, 2 => 17.25][$r - $firstRow] ?? 20.5;
            $s->getRowDimension($r)->setRowHeight($h);
        }
        $s->getRowDimension($sumRow)->setRowHeight(13);
        $s->getRowDimension($payRow)->setRowHeight(13);

        // Column width
        if ($vintage) {
            $s->getColumnDimension('A')->setWidth(11.36);
            $s->getColumnDimension('B')->setWidth(10.27);
            $widths = [16.54, 16.45, null, 11.73, 11.54, 10.54];
            $extra  = 11.54;
        } else {
            $s->getColumnDimension('A')->setWidth(12.82);
            $s->getColumnDimension('B')->setWidth(13);
            $widths = [15.91, 12.18, 10.54];
            $extra  = 12.18;
        }
        for ($i = 0; $i < $count; $i++) {
            $w = array_key_exists($i, $widths) ? $widths[$i] : $extra;
            if ($w !== null) {
                $s->getColumnDimension($L($firstCol + $i))->setWidth($w);
            }
        }

        $s->freezePane('A10');
    }

    /* ------------------------------------------------------------------ */
    /*  Helper                                                             */
    /* ------------------------------------------------------------------ */

    private function pageSetup(Worksheet $s): void
    {
        $s->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4);
        $s->getPageMargins()->setLeft(0.236111)->setRight(0.236111)->setTop(0.461806)->setBottom(0.422917);
        $s->getSheetView()->setZoomScale(95);
    }

    /**
     * Row 3-6 er legend. $textFrom:$textTo merge kore lekha, $codeCol e code (X / N / NP / D).
     */
    private function legend(Worksheet $s, string $textFrom, string $textTo, ?string $codeCol, bool $mergeFirstCode, bool $withCodes): void
    {
        foreach (self::LEGEND as $i => [$text, $code]) {
            $r = 3 + $i;
            $s->mergeCells("{$textFrom}{$r}:{$textTo}{$r}");
            $s->setCellValue("{$textFrom}{$r}", $text);
            $st = $s->getStyle("{$textFrom}{$r}:{$textTo}{$r}");
            $st->getFont()->setBold(true);
            $st->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $st->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

            if ($withCodes && $codeCol) {
                $codeRange = $codeCol . $r;
                if ($mergeFirstCode && $r === 3) {
                    $next = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($codeCol) + 1);
                    $codeRange = "{$codeCol}3:{$next}3";
                    $s->mergeCells($codeRange);
                }
                $s->setCellValue("{$codeCol}{$r}", $code);
                $cs = $s->getStyle($codeRange);
                $cs->getFont()->setBold(true)->setSize(11);
                $cs->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $cs->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
            }
        }
    }

    private function dateCell(Worksheet $s, int $row, \DateTimeImmutable $date): void
    {
        $s->setCellValue("A{$row}", ExcelDate::PHPToExcel($date));
        $st = $s->getStyle("A{$row}");
        $st->getNumberFormat()->setFormatCode('d/m/yyyy');
        $st->getFont()->setBold(true);
        $st->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $st->getBorders()->getLeft()->setBorderStyle(Border::BORDER_THIN);
        $st->getBorders()->getRight()->setBorderStyle(Border::BORDER_THIN);
    }

    private function setValue(Worksheet $s, int $col, int $row, $value): void
    {
        $value = is_string($value) ? trim($value) : $value;
        if ($value === null || $value === '') {
            return;
        }
        $coord = Coordinate::stringFromColumnIndex($col) . $row;
        $num   = str_replace(',', '.', (string) $value);

        if (is_numeric($num)) {
            $s->setCellValue($coord, $num + 0);
        } else {
            $this->setText($s, $coord, mb_strtoupper((string) $value));
        }
    }

    private function styleRange(Worksheet $s, int $c1, int $r1, int $c2, int $r2, bool $bold, string $border): void
    {
        $st = $s->getStyle($this->range($c1, $r1, $c2, $r2));
        $st->getFont()->setBold($bold);
        $st->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $st->getBorders()->getAllBorders()->setBorderStyle($border);
    }

    private function fill(Worksheet $s, string $range): void
    {
        $s->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::YELLOW);
    }

    private function range(int $c1, int $r1, int $c2, int $r2): string
    {
        return Coordinate::stringFromColumnIndex($c1) . $r1 . ':' . Coordinate::stringFromColumnIndex($c2) . $r2;
    }

    /** Rate na thakle (faka / 0 / bhul) DEFAULT_RATE (400 Kč) */
    private function rate($rate): string
    {
        $n = is_numeric(str_replace(',', '.', (string) $rate)) ? (float) str_replace(',', '.', (string) $rate) : 0;
        if ($n <= 0) {
            $n = self::DEFAULT_RATE;
        }

        return rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') ?: '0';
    }

    private function clean($text): string
    {
        return trim((string) $text);
    }

    /** Lekha sob somoy text hisebe (= diye shuru holeo formula hobe na) */
    private function setText(Worksheet $s, string $coord, $text): void
    {
        $s->setCellValueExplicit($coord, $this->clean($text), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }
}
