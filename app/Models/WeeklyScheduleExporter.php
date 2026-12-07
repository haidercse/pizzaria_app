<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Manager page er "Download Excel": select kora mash er prottek week er jonno ekta tab.
 * Prottek tab "All locations" schedule modal er moto: branch onujayi ghonta-grid (11:00–22:00),
 * HOURS PER WEEK, ar shesh e sob branch mile hours per week total.
 */
class WeeklyScheduleExporter
{
    private const SLOT_START = 11;   // 11:00
    private const SLOT_END = 22;     // 22:00 (shesh row; shift 22:00 e shesh holeo rong hoy)
    private const PLACE_ORDER = ['nusle', 'andel', 'event'];
    private const DEFAULT_COLOR = '4A90D9';

    /** Mash er week gula (Monday–Sunday), manager page er Week 1, Week 2 ... button er motoi */
    public static function weeksForMonth(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth();
        $weeks = [];
        while ($start->lte($end)) {
            $weeks[] = [$start->copy(), $start->copy()->addDays(6)];
            $start->addWeek();
        }

        return $weeks;
    }

    public function fileName(Carbon $month): string
    {
        return 'Shift schedule - ' . $month->format('F Y') . '.xlsx';
    }

    public function build(Carbon $month): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);
        $book->removeSheetByIndex(0);

        foreach (self::weeksForMonth($month) as $i => [$from, $to]) {
            $title = sprintf('Week %d (%s-%s)', $i + 1, $from->format('d M'), $to->format('d M'));
            $sheet = new Worksheet($book, mb_substr($title, 0, 31));
            $book->addSheet($sheet);
            $this->buildWeek($sheet, $i + 1, $from, $to);
        }

        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function shiftsFor(Carbon $from, Carbon $to): Collection
    {
        // Manager page er schedule() er same query (place / time ache emon shift)
        return EmployeeAvailability::with('employee')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('place')->where('place', '<>', '')
            ->whereNotNull('start_time')->whereNotNull('end_time')
            ->where('start_time', '<>', '00:00:00')->where('end_time', '<>', '00:00:00')
            ->orderBy('date')->orderBy('start_time')
            ->get()
            ->filter(fn ($s) => $s->employee && $this->hoursOf($s) > 0)
            ->values();
    }

    private function hoursOf($shift): float
    {
        return (float) ($shift->hours ?? 0) > 0 ? (float) $shift->hours : (float) ($shift->calculated_hours ?? 0);
    }

    private function placeKey($value): string
    {
        return str_replace('anděl', 'andel', mb_strtolower(trim((string) $value)));
    }

    private function color($employee): string
    {
        $c = ltrim(trim((string) ($employee->color ?? '')), '#');
        if (preg_match('/^[0-9A-Fa-f]{3}$/', $c)) {
            $c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }

        return preg_match('/^[0-9A-Fa-f]{6}$/', $c) ? strtoupper($c) : self::DEFAULT_COLOR;
    }

    /** Ei ghonta-slot e employee kaj korche kina (shesh row e end time o dhora hoy) */
    private function worksAt(Collection $dayShifts, $employeeId, Carbon $slot, bool $inclusiveEnd): bool
    {
        return $dayShifts->contains(function ($s) use ($employeeId, $slot, $inclusiveEnd) {
            if ((string) $s->employee_id !== (string) $employeeId) {
                return false;
            }
            $date = Carbon::parse($s->date)->format('Y-m-d');
            $start = Carbon::parse($date . ' ' . $s->start_time);
            $end = Carbon::parse($date . ' ' . $s->end_time);
            if ($end->lte($start)) {
                $end->addDay();
            }

            return $slot->gte($start) && ($inclusiveEnd ? $slot->lte($end) : $slot->lt($end));
        });
    }

    private function buildWeek(Worksheet $sheet, int $weekNo, Carbon $from, Carbon $to): void
    {
        $shifts = $this->shiftsFor($from, $to);
        $days = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $days[] = $d->copy();
        }

        $sheet->setCellValue('A1', sprintf('All locations schedule — Week %d (%s – %s)', $weekNo, $from->format('d M'), $to->format('d M Y')));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->getColumnDimension('A')->setWidth(7);
        $row = 3;

        if ($shifts->isEmpty()) {
            $sheet->setCellValue('A3', 'No shifts scheduled this week.');
            $sheet->getStyle('A3')->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

            return;
        }

        // Branch gula: Nusle, Andel, Event age, baki gula pore
        $places = $shifts->map(fn ($s) => trim((string) $s->place))->filter()
            ->unique(fn ($p) => $this->placeKey($p))
            ->sortBy(function ($p) {
                $i = array_search($this->placeKey($p), self::PLACE_ORDER, true);

                return $i === false ? 100 : $i;
            })->values();

        // Sob branch er HOURS PER WEEK ek-i column e, sobcheye chowra grid er pore —
        // na hole chhoto branch er table ta boro branch er Sunday column gulo chowra kore dey.
        $widest = $places->map(function ($p) use ($shifts) {
            $k = $this->placeKey($p);

            return $shifts->filter(fn ($s) => $this->placeKey($s->place) === $k)->pluck('employee_id')->unique()->count();
        })->max();
        $hoursCol = 1 + count($days) * max($widest, 1) + 2;

        foreach ($places as $place) {
            $key = $this->placeKey($place);
            $locShifts = $shifts->filter(fn ($s) => $this->placeKey($s->place) === $key)->values();
            $row = $this->buildLocation($sheet, $row, ucfirst($place), $locShifts, $days, $from, $to, $hoursCol);
            $row += 2;
        }

        $this->buildWeekTotal($sheet, $row, $shifts, $places, $from, $to);

        $sheet->freezePane('B3');
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)->setFitToHeight(0);
    }

    /** Ek branch er grid + HOURS PER WEEK. Return: porer row */
    private function buildLocation(Worksheet $sheet, int $row, string $label, Collection $locShifts, array $days, Carbon $from, Carbon $to, int $hoursCol): int
    {
        $employees = $locShifts->mapWithKeys(fn ($s) => [$s->employee_id => $s->employee])
            ->sortBy(fn ($e) => mb_strtolower($e->name ?? ''));
        $perDay = max($employees->count(), 1);
        $byDay = $locShifts->groupBy(fn ($s) => Carbon::parse($s->date)->toDateString());
        $lastCol = 1 + count($days) * $perDay;
        $L = fn ($c) => Coordinate::stringFromColumnIndex($c);

        // Branch title
        $sheet->setCellValue("A{$row}", $label);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('263238');
        $row++;

        // Date range
        $sheet->setCellValue("A{$row}", $from->format('d') . '-' . $to->format('d M'));
        $sheet->mergeCells("A{$row}:{$L($lastCol)}{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setUnderline(true)->setSize(11);
        $row++;
        $gridTop = $row;

        // Din er naam + tarikh (protita din er sob employee column merge)
        foreach ($days as $i => $day) {
            $c1 = 2 + $i * $perDay;
            $c2 = $c1 + $perDay - 1;
            $sheet->setCellValue($L($c1) . $row, $day->format('l') . ' ' . $day->format('d.m.'));
            if ($c2 > $c1) {
                $sheet->mergeCells($L($c1) . $row . ':' . $L($c2) . $row);
            }
        }
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getFont()->setBold(true);
        $row++;

        // Employee er prothom okkhor, nijer rong e
        foreach ($days as $i => $day) {
            $c = 2 + $i * $perDay;
            foreach ($employees as $emp) {
                $cell = $L($c++) . $row;
                $sheet->setCellValue($cell, mb_strtoupper(mb_substr(trim($emp->name ?? '?'), 0, 1)));
                $this->fill($sheet, $cell, $this->color($emp));
            }
        }
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getFont()->setBold(true);
        $row++;

        // Ghonta-grid
        for ($h = self::SLOT_START; $h <= self::SLOT_END; $h++) {
            $time = sprintf('%02d:00', $h);
            $sheet->setCellValue("A{$row}", $time);
            foreach ($days as $i => $day) {
                $c = 2 + $i * $perDay;
                $dayShifts = $byDay->get($day->toDateString(), collect());
                $slot = Carbon::parse($day->toDateString() . ' ' . $time);
                foreach ($employees as $empId => $emp) {
                    $cell = $L($c++) . $row;
                    if ($this->worksAt($dayShifts, $empId, $slot, $h === self::SLOT_END)) {
                        $sheet->setCellValue($cell, 1);
                        $this->fill($sheet, $cell, $this->color($emp));
                    }
                }
            }
            $row++;
        }

        // Total row: din e koto ghonta-slot
        foreach ($days as $i => $day) {
            $c = 2 + $i * $perDay;
            $dayShifts = $byDay->get($day->toDateString(), collect());
            foreach ($employees as $empId => $emp) {
                $count = 0;
                for ($h = self::SLOT_START; $h <= self::SLOT_END; $h++) {
                    $slot = Carbon::parse($day->toDateString() . sprintf(' %02d:00', $h));
                    $count += $this->worksAt($dayShifts, $empId, $slot, false) ? 1 : 0;
                }
                $cell = $L($c++) . $row;
                $sheet->setCellValue($cell, $count);
                $this->fill($sheet, $cell, $this->color($emp));
            }
        }
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
        $gridBottom = $row;

        $range = "A{$gridTop}:{$L($lastCol)}{$gridBottom}";
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('555555');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$gridTop}:A{$gridBottom}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        // Din er majhe mota line
        foreach ($days as $i => $day) {
            $c = 2 + $i * $perDay;
            $sheet->getStyle($L($c) . $gridTop . ':' . $L($c) . $gridBottom)->getBorders()->getLeft()->setBorderStyle(Border::BORDER_MEDIUM);
        }
        // Puro grid er chardike mota border (Sunday er dan dik o baki din er moto)
        $sheet->getStyle($range)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
        for ($c = 2; $c <= $lastCol; $c++) {
            $sheet->getColumnDimension($L($c))->setWidth(3.6);
        }

        // HOURS PER WEEK (grid er dane)
        $hc = $hoursCol;
        $hr = $gridTop;
        $sheet->setCellValue($L($hc + 1) . $hr, 'HOURS PER WEEK');
        $sheet->getStyle($L($hc) . $hr . ':' . $L($hc + 1) . $hr)->getFont()->setBold(true);
        foreach ($employees as $empId => $emp) {
            $hr++;
            $hours = $locShifts->filter(fn ($s) => (string) $s->employee_id === (string) $empId)->sum(fn ($s) => $this->hoursOf($s));
            $sheet->setCellValue($L($hc) . $hr, $emp->name);
            $sheet->setCellValue($L($hc + 1) . $hr, round($hours, 2));
            $this->fill($sheet, $L($hc) . $hr, $this->color($emp));
            $sheet->getStyle($L($hc) . $hr)->getFont()->setBold(true);
        }
        $hRange = $L($hc) . $gridTop . ':' . $L($hc + 1) . $hr;
        $sheet->getStyle($hRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($L($hc + 1) . $gridTop . ':' . $L($hc + 1) . $hr)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($L($hc + 1) . ($gridTop + 1) . ':' . $L($hc + 1) . $hr)->getFont()->setBold(true);
        $sheet->getColumnDimension($L($hc))->setWidth(20);
        $sheet->getColumnDimension($L($hc + 1))->setWidth(16);

        return $gridBottom + 1;
    }

    /** Sob branch mile: Employee | Nusle | Andel | Event | Shifts | Total */
    private function buildWeekTotal(Worksheet $sheet, int $row, Collection $shifts, Collection $places, Carbon $from, Carbon $to): void
    {
        $L = fn ($c) => Coordinate::stringFromColumnIndex($c);
        $sheet->setCellValue("A{$row}", sprintf('All Locations · Hours per Week Total (%s – %s)', $from->format('d M'), $to->format('d M')));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row++;

        // Naam column ta lomba: B..H merge kore naam rakhi (grid er column chhoto)
        $nameTo = 8;
        $col = fn ($i) => $nameTo + 1 + $i * 2;   // protita value 2 column merge
        $headers = array_merge($places->map(fn ($p) => ucfirst($p))->all(), ['Shifts', 'Total']);
        $top = $row;

        $sheet->setCellValue("A{$row}", 'Employee');
        $sheet->mergeCells("A{$row}:{$L($nameTo)}{$row}");
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($L($col($i)) . $row, $h);
            $sheet->mergeCells($L($col($i)) . $row . ':' . $L($col($i) + 1) . $row);
        }
        $lastCol = $col(count($headers) - 1) + 1;
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getFont()->setBold(true);
        $this->fill($sheet, "A{$row}:{$L($lastCol)}{$row}", 'F1F3F5');

        $rows = $shifts->groupBy('employee_id')->map(function ($mine) use ($places) {
            $per = [];
            foreach ($places as $p) {
                $k = $this->placeKey($p);
                $per[] = $mine->filter(fn ($s) => $this->placeKey($s->place) === $k)->sum(fn ($s) => $this->hoursOf($s));
            }

            return ['employee' => $mine->first()->employee, 'places' => $per, 'shifts' => $mine->count(), 'total' => $mine->sum(fn ($s) => $this->hoursOf($s))];
        })->sortByDesc('total')->values();

        foreach ($rows as $r) {
            $row++;
            $sheet->setCellValue("A{$row}", $r['employee']->name);
            $sheet->mergeCells("A{$row}:{$L($nameTo)}{$row}");
            $this->fill($sheet, "A{$row}:{$L($nameTo)}{$row}", $this->color($r['employee']));
            $vals = array_merge($r['places'], [$r['shifts'], $r['total']]);
            foreach ($vals as $i => $v) {
                $cell = $L($col($i)) . $row;
                $sheet->setCellValue($cell, $v > 0 ? round($v, 2) : '–');
                $sheet->mergeCells($cell . ':' . $L($col($i) + 1) . $row);
            }
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle($L($col(count($vals) - 1)) . $row)->getFont()->setBold(true);
        }

        // Total row
        $row++;
        $sheet->setCellValue("A{$row}", 'Total');
        $sheet->mergeCells("A{$row}:{$L($nameTo)}{$row}");
        $totals = [];
        foreach ($places as $i => $p) {
            $totals[] = $rows->sum(fn ($r) => $r['places'][$i]);
        }
        $totals[] = $rows->sum('shifts');
        $totals[] = $rows->sum('total');
        foreach ($totals as $i => $v) {
            $cell = $L($col($i)) . $row;
            $sheet->setCellValue($cell, round($v, 2));
            $sheet->mergeCells($cell . ':' . $L($col($i) + 1) . $row);
        }
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getFont()->setBold(true);
        $this->fill($sheet, "A{$row}:{$L($lastCol)}{$row}", 'EEEEEE');
        $sheet->getStyle("A{$row}:{$L($lastCol)}{$row}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);

        $range = "A{$top}:{$L($lastCol)}{$row}";
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($L($nameTo + 1) . $top . ':' . $L($lastCol) . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        for ($r = $top; $r <= $row; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }
    }

    private function fill(Worksheet $sheet, string $range, string $rgb): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
    }
}
