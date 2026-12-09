<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendShiftChangedMail;
use App\Models\EmployeeAvailability;
use App\Models\EmployeeCheckout;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Models\WeeklyScheduleExporter;
use App\Services\ShiftNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftManagerController extends Controller
{
    /** Manager page er "Predefined Shift" dropdown er shift gulo (pattern hisaber jonno) */
    public const PREDEFINED_SHIFTS = ['11:00-16:00', '15:00-22:00', '16:00-22:00', '11:00-22:00', '11:30-22:00'];

    /**
     * Prottek active employee kon predefined shift koto % koreche:
     * period=last -> selected month er AGER mash, period=current -> selected month.
     * Ek request e sob employee (hover tooltip + modal duto-i eta use kore, browser e cache thake).
     */
    public function shiftPattern(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            // 'last' = selected month er ager mash (default), 'current' = selected month nijei
            'period' => ['nullable', 'in:last,current'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d', $validated['month'] . '-01')->startOfMonth();
        if (($validated['period'] ?? 'last') === 'last') {
            $start->subMonthNoOverflow();
        }
        $end = $start->copy()->endOfMonth();
        $keys = [...self::PREDEFINED_SHIFTS, 'Other'];

        $users = User::where('status', 1)->orderBy('name')->get(['id', 'name', 'color']);

        // Sudhu manager er assign kora shift (place ache, time 00:00 na)
        $shiftsByEmployee = EmployeeAvailability::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('employee_id', $users->pluck('id'))
            ->whereNotNull('place')
            ->where('place', '<>', '')
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<>', '00:00:00')
            ->where('end_time', '<>', '00:00:00')
            ->get(['employee_id', 'start_time', 'end_time', 'hours'])
            ->groupBy('employee_id');

        $employees = $users->map(function ($user) use ($shiftsByEmployee, $keys) {
            $shifts = $shiftsByEmployee->get($user->id, collect());
            $counts = array_fill_keys($keys, 0);

            foreach ($shifts as $shift) {
                $key = substr((string) $shift->start_time, 0, 5) . '-' . substr((string) $shift->end_time, 0, 5);
                in_array($key, self::PREDEFINED_SHIFTS, true) ? $counts[$key]++ : $counts['Other']++;
            }

            $total = $shifts->count();

            return [
                'id' => $user->id,
                'name' => $user->name,
                'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $user->color) ? $user->color : '#4a90d9',
                'total' => $total,
                'hours' => round((float) $shifts->sum('hours'), 2),
                'counts' => $counts,
                'percents' => array_map(fn ($count) => $total ? (int) round($count * 100 / $total) : 0, $counts),
            ];
        })->values();

        return response()->json([
            'month' => $start->format('Y-m'),
            'label' => $start->format('F Y'),
            'shifts' => $keys,
            'employees' => $employees,
        ]);
    }

    public function index(Request $request)
    {

        $selectedMonth = $request->get('month', now()->format('Y-m'));
        $selectedDate = $request->get('date', $selectedMonth . '-01');

        // Users & total_hours load
        $users = User::with([
            'availabilities' => function ($q) use ($selectedDate) {
                $q->where('date', $selectedDate);
            }
        ])
            ->where('status', 1)
            ->orderBy('name', 'asc')
            ->get();

        foreach ($users as $user) {
            $user->total_hours = $this->calculateTotalHours($user->id, $selectedDate);
        }

        return view('backend.pages.shift.calendar', compact('users', 'selectedDate', 'selectedMonth'));
    }

    private function calculateTotalHours($employeeId, $selectedDate)
    {
        $total_hours = EmployeeAvailability::where('employee_id', $employeeId)
            ->whereMonth('date', Carbon::parse($selectedDate)->month)
            ->whereYear('date', Carbon::parse($selectedDate)->year)
            ->select(DB::raw('SUM(hours) as total'))
            ->first()
            ->total;

        // শুধু DB থেকে sum of saved hours
        return $total_hours ?? 0;
    }



    public function save(Request $request)
    {
        $employeeId = $request->input('employee_id');
        $date = $request->input('date');
        $startTime = $request->input('start_time');
        $endTime = $request->input('end_time');
        $hours = $request->input('hours', 0);
        $preferredTime = $request->input('preferred_time', 'Any');
        $place = $request->input('place', null);
        $selectedMonth = $request->selected_month; // ✅ YYYY-MM ফরম্যাটে

        // year & month বের করা
        $year = Carbon::createFromFormat('Y-m', $selectedMonth)->year;
        $month = Carbon::createFromFormat('Y-m', $selectedMonth)->month;

        // Save er age database e ja chilo (time column) — mail er jonno tulona korbo
        $before = EmployeeAvailability::where('employee_id', $employeeId)->where('date', $date)
            ->first(['start_time', 'end_time', 'place'])?->toArray();

        // Save or update
        $availability = DB::transaction(function () use (
            $employeeId,
            $date,
            $startTime,
            $endTime,
            $preferredTime,
            $hours,
            $place,
            $year,
            $month
        ) {
            $availability = EmployeeAvailability::updateOrCreate(
                [
                    'employee_id' => $employeeId,
                    'date' => $date,
                ],
                [
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'preferred_time' => $preferredTime,
                    'hours' => $hours,
                    'place' => $place,
                    'year' => $year,
                    'month' => $month,
                ]
            );

            EmployeeCheckout::where('employee_id', $employeeId)
                ->where('date', $date)
                ->update([
                    'worked_hours' => $availability->hours,
                    'place' => $availability->place,
                ]);

            return $availability;
        });

        // Notun shift / time ba place bodlale employee ke mail (queue e, 2 min por, ek bar)
        try {
            SendShiftChangedMail::queueFor($before, $availability, route('shift.employee', ['start_date' => $date]));
        } catch (\Throwable $e) {
            report($e); // mail er somossa jeno shift save atkay na
        }

        // Employee er header bell e notification (notun shift / time-place bodlano)
        try {
            ShiftNotifier::record((int) $employeeId, $date, $availability->id, $before,
                $availability->only(['start_time', 'end_time', 'place']));
        } catch (\Throwable $e) {
            report($e);
        }

        // Recalculate total hours
        $totalHours = $this->calculateTotalHours($employeeId, $date);

        return response()->json([
            'message' => 'Shift saved successfully!',
            'hours' => $hours,
            'total_hours' => $totalHours,
            'start_time' => $availability->start_time,
            'end_time' => $availability->end_time,
            'user_start_time' => $availability->user_start_time,
            'user_end_time' => $availability->user_end_time,
            'place' => $availability->place,
            'year' => $year,
            'month' => $month,
            'success' => true
        ]);
    }
    public function delete(Request $request)
    {
        $av = EmployeeAvailability::where('employee_id', $request->employee_id)
            ->where('date', $request->date)
            ->first();

        if (!$av) {
            return response()->json(['success' => false, 'message' => 'No shift found']);
        }

        $av->delete();

        // Employee ekhono na dekha notun-shift / change notification theke eta bad
        try {
            ShiftNotifier::record((int) $av->employee_id, (string) $av->date, $av->id,
                $av->only(['start_time', 'end_time', 'place']), null);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['success' => true, 'message' => 'Shift deleted successfully']);
    }


    public function view($employeeId)
    {
        $shifts = ShiftAssignment::where('employee_id', $employeeId)->get();

        $lastMonthStart = now()->subMonth()->startOfMonth();
        $lastMonthEnd = now()->subMonth()->endOfMonth();

        $lastMonthHours = ShiftAssignment::where('employee_id', $employeeId)
            ->whereBetween('date', [$lastMonthStart, $lastMonthEnd])
            ->get()
            ->sum(function ($shift) {
                $start = Carbon::parse($shift->start_time);
                $end = Carbon::parse($shift->end_time);
                if ($end->lessThan($start)) {
                    $end->addDay();
                }
                return $end->floatDiffInHours($start);
            });

        $isFullTime = $lastMonthHours >= 160 ? 'Full Time' : 'Part Time';
        $note = EmployeeAvailability::where('employee_id', $employeeId)->latest()->value('note') ?? 'No note available';

        return view('backend.pages.shift.history', compact('shifts', 'isFullTime', 'lastMonthHours', 'note'));
    }


    public function ajaxLoad($date)
    {
        $selectedDate = $date;
        $users = User::with([
            'availabilities' => function ($q) use ($selectedDate) {
                $q->where('date', $selectedDate);
            }
        ])
            ->where('status', 1)
            ->orderBy('name', 'asc')
            ->get();


        foreach ($users as $user) {
            $user->total_hours = $this->calculateTotalHours($user->id, $selectedDate);
        }

        return view('backend.pages.shift.partials.shift-table', compact('users', 'selectedDate'));
    }

    // use উপরে আছে: use Carbon\Carbon; use App\Models\User;

    public function shiftShow(Request $request)
    {
        $selectedMonth = $request->get('month', now()->format('Y-m'));
        $startOfMonth = \Carbon\Carbon::parse($selectedMonth . '-01');
        $daysInMonth = $startOfMonth->daysInMonth;

        $users = \App\Models\User::with([
            'availabilities' => function ($q) use ($startOfMonth) {
                $q->whereYear('date', $startOfMonth->year)
                    ->whereMonth('date', $startOfMonth->month);
            }
        ])->get();

        // Daily totals
        $dailyTotals = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = $startOfMonth->copy()->day($d)->toDateString();
            $dailyTotals[$d] = round(\App\Models\EmployeeAvailability::where('date', $date)->sum('hours'), 2);
        }

        // Total hours
        $totalHoursAllUsers = $users->sum(function ($user) {
            return $user->availabilities->sum('hours');
        });

        $compact = compact('users', 'selectedMonth', 'startOfMonth', 'daysInMonth', 'dailyTotals', 'totalHoursAllUsers');

        if ($request->ajax()) {
            return view('backend.pages.shift.partials.shift_over_view_table', $compact)->render();
        }

        return view('backend.pages.shift.shift_show', $compact);
    }

    public function employeeShifts(Request $request)
    {
        $todayDate = Carbon::today()->toDateString();
        $startDate = Carbon::parse($request->get('start_date', $todayDate))
            ->startOfWeek(Carbon::MONDAY);
        $startDate = $startDate->toDateString();
        $endDate = Carbon::parse($startDate)->endOfWeek(Carbon::SUNDAY)->toDateString();

        $shifts = EmployeeAvailability::with(['employee', 'dayTask'])
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get()
            ->groupBy('date');

        // সাপ্তাহিক মোট ঘন্টা
        // $weeklyTotal = $shifts->flatten()->sum('hours');
        $weeklyTotal = $shifts->map(function ($dayShifts) {
            return $dayShifts->filter(function ($s) {
                return $s->employee_id == auth()->id() &&
                    ($s->hours ?? 0) > 0 &&
                    $s->start_time &&
                    $s->end_time &&
                    \Carbon\Carbon::parse($s->start_time)->format('H:i') != '00:00' &&
                    \Carbon\Carbon::parse($s->end_time)->format('H:i') != '00:00';
            })->sum('hours');
        })->sum();
        // সব মাসের জন্য সপ্তাহ ভাগ করা
        $monthStart = now()->startOfMonth();
        $weeks = $this->weeksForMonth($monthStart);
        // মাসিক মোট ঘন্টা
        $monthEnd = $monthStart->copy()->endOfMonth();
        $monthlyTotal = EmployeeAvailability::whereBetween('date', [$monthStart, $monthEnd])->sum('hours');

        if ($request->ajax()) {
            return view('backend.pages.shift.partials.my_shift_table', compact(
                'shifts',
                'startDate',
                'endDate',
                'weeklyTotal',
                'monthlyTotal',
                'todayDate'
            ))->render();
        }

        return view('backend.pages.shift.my_shift', compact(
            'shifts',
            'startDate',
            'endDate',
            'weeks',
            'weeklyTotal',
            'monthlyTotal',
            'todayDate'
        ));
    }
    //employee shift filter by month
    // public function employeeShiftsMonth(Request $request)
    // {
    //     $month = $request->get('month');
    //     $monthObj = Carbon::createFromFormat('Y-m', $month);

    //     // Week list generate
    //     $weeks = [];
    //     $monthStart = $monthObj->copy()->startOfMonth();

    //     for ($i = 0; $i < 5; $i++) {
    //         $weekStart = $monthStart->copy()->addDays($i * 7);
    //         $weekEnd   = $weekStart->copy()->addDays(6);
    //         $weeks[] = [
    //             'start' => $weekStart->toDateString(),
    //             'end'   => $weekEnd->toDateString(),
    //             'label' => $weekStart->format('d M') . ' - ' . $weekEnd->format('d M'),
    //         ];
    //     }

    //     // Default: first week load
    //     $startDate = $weeks[0]['start'];
    //     $endDate = Carbon::parse($startDate)->addDays(6)->toDateString();

    //     // get shifts for that week
    //     $shifts = EmployeeAvailability::with(['employee', 'dayTask'])
    //         ->whereBetween('date', [$startDate, $endDate])
    //         ->orderBy('date')
    //         ->get()
    //         ->groupBy('date');

    //     $weeklyTotal = $shifts->flatten()->sum('hours');

    //     $monthEnd = $monthObj->copy()->endOfMonth();
    //     $monthlyTotal = EmployeeAvailability::whereBetween('date', [$monthStart, $monthEnd])->sum('hours');

    //     return response()->json([
    //         // 'weeks_html' => view('backend.pages.shift.partials.my_shift_table', compact('weeks'))->render(),
    //         'table_html' => view('backend.pages.shift.partials.my_shift_table', compact('shifts', 'startDate', 'endDate', 'weeklyTotal', 'monthlyTotal'))->render(),
    //     ]);
    // }

    public function allShifts(Request $request)
    {
        $todayDate = Carbon::today()->toDateString();
        $startDate = Carbon::parse($request->get('start_date', $todayDate))
            ->startOfWeek(Carbon::MONDAY);
        $startDate = $startDate->toDateString();
        $endDate = Carbon::parse($startDate)->endOfWeek(Carbon::SUNDAY)->toDateString();

        $placeFilter = $request->get('place'); // filter by place

        $query = EmployeeAvailability::with(['employee', 'dayTask'])
            ->whereBetween('date', [$startDate, $endDate])
            ->whereNotNull('place')
            ->where('place', '<>', '')
            ->orderBy('date');

        if ($placeFilter) {
            $query->where('place', $placeFilter);
        }

        $shifts = $query->get()->groupBy('date');
        

        $weeklyTotal = $shifts->flatten()->sum('hours');

        $monthStart = now()->startOfMonth();
        $weeks = $this->weeksForMonth($monthStart);

        $monthEnd = $monthStart->copy()->endOfMonth();
        $monthlyTotal = EmployeeAvailability::whereBetween('date', [$monthStart, $monthEnd])->sum('hours');

        if ($request->ajax()) {
            return view('backend.pages.shift.partials.all_shift_table', compact(
                'shifts',
                'startDate',
                'endDate',
                'weeklyTotal',
                'monthlyTotal',
                'todayDate'
            ))->render();
        }

        return view('backend.pages.shift.all_shift', compact(
            'shifts',
            'startDate',
            'endDate',
            'weeks',
            'weeklyTotal',
            'monthlyTotal',
            'todayDate'
        ));
    }

    /**
     * Manager page "Download Excel": select kora mash er prottek week er jonno ekta tab
     * (Week 1, Week 2 ...), protita tab "All locations" schedule modal er moto, tarikh soho.
     */
    public function scheduleExcel(Request $request, WeeklyScheduleExporter $exporter)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month = Carbon::createFromFormat('Y-m-d', ($request->input('month') ?: now()->format('Y-m')) . '-01')->startOfDay();

        $book = $exporter->build($month);
        $tmp = tempnam(sys_get_temp_dir(), 'sched');

        // Temp file e likhi; kono stray output (warning / BOM) jeno file e na dhoke
        ob_start();
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($tmp);
        if (ob_get_clean() !== '') {
            logger()->warning('Schedule xlsx: stray output while writing');
        }
        $book->disconnectWorksheets();

        $fh = fopen($tmp, 'rb');
        $magic = fread($fh, 2);
        fclose($fh);
        abort_unless($magic === 'PK', 500, 'Excel file could not be generated.');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->download($tmp, $exporter->fileName($month), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache',
        ])->deleteFileAfterSend(true);
    }

    public function schedule(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'place' => ['nullable', 'in:andel,nusle,event'],
        ]);

        $startDate = Carbon::parse($validated['start_date'])
            ->startOfWeek(Carbon::MONDAY);
        $endDate = $startDate->copy()->endOfWeek(Carbon::SUNDAY);

        $shifts = EmployeeAvailability::with('employee')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereNotNull('place')
            ->where('place', '<>', '')
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<>', '00:00:00')
            ->where('end_time', '<>', '00:00:00')
            ->when($validated['place'] ?? null, function ($query, $place) {
                $query->where('place', $place);
            })
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->groupBy('date');
        $users = User::where('status', 1)->orderBy('name')->get();

        return view('backend.schedule', [
            'shifts' => $shifts,
            'users' => $users,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'place' => $validated['place'] ?? null,
        ]);
    }

    private function weeksForMonth(Carbon $month): array
    {
        $weekStart = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $monthEnd = $month->copy()->endOfMonth();
        $weeks = [];

        while ($weekStart->lte($monthEnd->copy()->addWeek())) {
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
            $weeks[] = [
                'start' => $weekStart->toDateString(),
                'end' => $weekEnd->toDateString(),
                'label' => $weekStart->format('d M') . ' - ' . $weekEnd->format('d M'),
            ];
            $weekStart->addWeek();
        }

        return $weeks;
    }

    public function weekOverview(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'branch' => ['required', 'in:nusle,andel'],
            'week_number' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);
        $branch = $validated['branch'];
        $weekNumber = $validated['week_number'];

        // 🔹 Get all shifts once
        $allShifts = EmployeeAvailability::with('employee')
            ->whereBetween('date', [$start, $end])
            ->get();

        // 🔹 Filtered shifts (for UI cards)
        $filteredShifts = $allShifts
            ->when($branch, function ($collection) use ($branch) {
                return $collection->where('place', $branch);
            })
            ->groupBy('date');

        // 🔹 Branch ভিত্তিক hours
        $hoursPerWeek = $allShifts
            ->where('place', $branch)
            ->groupBy(function ($item) {
                return optional($item->employee)->name ?? 'Unknown';
            })
            ->map(fn($items) => round($items->sum('hours'), 2));

        // 🔹 Total (both branch)
        $totalHoursPerWeek = $allShifts
            ->groupBy(function ($item) {
                return optional($item->employee)->name ?? 'Unknown';
            })
            ->map(fn($items) => round($items->sum('hours'), 2));

        // 🔹 Total week hours
        $totalWeekHours = round($allShifts->sum('hours'), 2);

        return view('backend.pages.shift.partials.week_overview_table', [
            'shifts' => $filteredShifts,
            'start' => $start,
            'end' => $end,
            'totalWeekHours' => $totalWeekHours,
            'hoursPerWeek' => $hoursPerWeek,
            'totalHoursPerWeek' => $totalHoursPerWeek,
            'weekNumber' => $weekNumber,
            'weekStart' => $start,
            'weekEnd' => $end,
            'branch' => $branch,
        ]);
    }
}
