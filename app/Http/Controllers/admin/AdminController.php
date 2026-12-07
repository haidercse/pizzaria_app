<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\DoughList;
use App\Models\EmployeeAvailability;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{

    public function index()
    {
        if (!Auth::check()) {
            return redirect('login');
        }
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek   = Carbon::now()->endOfWeek();

        // সপ্তাহের সব doughlist আনো
        $doughs = DoughList::whereBetween('date', [$startOfWeek, $endOfWeek])->get();

        // (Mon → Sun)
        $weekDays = collect();
        $current = $startOfWeek->copy();
        while ($current->lte($endOfWeek)) {

            $dayData = $doughs->firstWhere('day', $current->format('l'));

            $weekDays->push([
                'day'   => $current->format('l'),    // Monday, Tuesday, ...
                'dough_litter' => $dayData->dough_litter ?? 0,
                'dough_total_weight' => $dayData->dough_total_weight ?? 0,
                'dough_num_of_cajas' => $dayData->dough_num_of_cajas ?? 0,
            ]);

            $current->addDay();
        }

        $events = Event::orderBy('event_date', 'asc')->get(); // Collection thakbe

        [$topWorkers, $topWorkersMonth] = $this->topWorkersLastMonth();

        return view('backend.pages.dashboard.index', compact('weekDays', 'events', 'topWorkers', 'topWorkersMonth'));
    }

    /**
     * Ager mash e SOB active employee er shift ghonta, beshi theke kom.
     * Je kono shift kore nai se o thake (0 h, list er sheshe, rank chara).
     * Sudhu manager er assign kora shift (place ache, hours > 0).
     */
    private function topWorkersLastMonth(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonthNoOverflow();
        $end = $start->copy()->endOfMonth();

        $rows = EmployeeAvailability::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('place')
            ->where('place', '<>', '')
            ->where('hours', '>', 0)
            ->selectRaw('employee_id, SUM(hours) as total_hours, COUNT(*) as shifts')
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $users = User::where('status', 1)->orderBy('name')->get(['id', 'name', 'color']);

        $rank = 0;
        $top = $users
            ->map(function ($user) use ($rows) {
                $row = $rows->get($user->id);

                return [
                    'name' => $user->name,
                    'initial' => mb_strtoupper(mb_substr(trim($user->name), 0, 1)),
                    'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $user->color) ? $user->color : '#4a90d9',
                    'hours' => round((float) ($row->total_hours ?? 0), 1),
                    'shifts' => (int) ($row->shifts ?? 0),
                ];
            })
            // beshi ghonta age; soman hole naam er order (sortBy stable)
            ->sortByDesc('hours')
            ->values()
            ->map(function ($w) use (&$rank) {
                return $w + ['rank' => $w['hours'] > 0 ? ++$rank : null];
            });

        $max = (float) ($top->max('hours') ?: 1);
        $top = $top->map(fn ($w) => $w + ['percent' => (int) round($w['hours'] * 100 / $max)]);

        return [$top, $start];
    }
}
