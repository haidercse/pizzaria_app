<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSheetExporter;
use App\Models\User;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AttendanceExportController extends Controller
{
    public function __construct(private AttendanceSheetExporter $exporter)
    {
    }

    /** Pizza Punk: HPP + DPP P */
    public function pizzaPunk(Request $request)
    {
        return view('backend.pages.HPP_DPP.pizza-punk', $this->editorData($request, 'pizza-punk'));
    }

    /** Vintage Pizza: DPP */
    public function vintage(Request $request)
    {
        return view('backend.pages.HPP_DPP.vintage', $this->editorData($request, 'vintage'));
    }

    /** View theke pathano data diye xlsx banie download (DB te kichu save hoy na) */
    public function download(Request $request)
    {
        $data = $request->validate([
            'restaurant' => 'required|in:' . implode(',', array_keys(AttendanceSheetExporter::RESTAURANTS)),
            'month'      => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'payload'    => 'required|json|max:500000',
        ]);

        [$year, $month] = array_map('intval', explode('-', $data['month']));
        $sheets  = AttendanceSheetExporter::RESTAURANTS[$data['restaurant']]['sheets'];
        $payload = json_decode($data['payload'], true) ?: [];
        $input   = [];

        foreach (array_keys($sheets) as $key) {
            $columns = [];
            foreach (array_slice($payload[$key]['columns'] ?? [], 0, 40) as $col) {
                $values = [];
                foreach ((array) ($col['values'] ?? []) as $day => $value) {
                    $day = (int) $day;
                    if ($day >= 1 && $day <= 31 && is_scalar($value)) {
                        $values[$day] = mb_substr((string) $value, 0, 10);
                    }
                }
                $columns[] = [
                    'name'   => mb_substr((string) ($col['name'] ?? ''), 0, 100),
                    // Rate sob DPP employee er jonno fixed (400 Kč/h), Users page er salary dhora hoy na
                    'rate'   => AttendanceSheetExporter::DEFAULT_RATE,
                    'values' => $values,
                ];
            }

            $types = [];
            foreach ((array) ($payload[$key]['types'] ?? []) as $day => $type) {
                if (in_array((int) $type, [1, 2, 3], true)) {
                    $types[(int) $day] = (int) $type;
                }
            }

            $input[$key] = ['columns' => $columns, 'types' => $types];
        }

        $book     = $this->exporter->build($data['restaurant'], $year, $month, $input);
        $fileName = $this->exporter->fileName($data['restaurant'], $year, $month);

        // Age temp file e likhi, tarpor pathai. Server e PHP warning / notice / faka space
        // output e print hole file noshto ("file format is not valid") hoto; ekhon ta hoy na.
        $tmp = tempnam(sys_get_temp_dir(), 'att');
        ob_start();
        try {
            $writer = new Xlsx($book);
            $writer->setPreCalculateFormulas(true); // cached value: phone / preview app eo total dekhabe
            $writer->save($tmp);
        } finally {
            $stray = ob_get_clean(); // save er somoy je kichu print hoyeche, sob bad
        }
        $book->disconnectWorksheets();

        if ($stray !== '' && $stray !== false) {
            logger()->warning('Attendance xlsx: stray output while writing', ['output' => mb_substr($stray, 0, 500)]);
        }

        // Thik xlsx (zip) file kina check: shuru te "PK"
        $head = @file_get_contents($tmp, false, null, 0, 2);
        if ($head !== 'PK') {
            @unlink($tmp);
            abort(500, 'Excel file could not be created. Check storage/logs/laravel.log.');
        }

        // Ager je kono output buffer (faka space, BOM) muche dei
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->download($tmp, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache',
        ])->deleteFileAfterSend(true);
    }

    private function editorData(Request $request, string $restaurant): array
    {
        $monthParam = $request->query('month');
        if (! is_string($monthParam) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)) {
            $monthParam = now()->format('Y-m');
        }
        [$year, $month] = array_map('intval', explode('-', $monthParam));

        $days = collect(AttendanceSheetExporter::monthDays($year, $month))
            ->map(fn ($info, $d) => [
                'd'       => $d,
                'label'   => $info['date']->format('j/n/Y'),
                'dow'     => ['', 'Po', 'Út', 'St', 'Čt', 'Pá', 'So', 'Ne'][(int) $info['date']->format('N')],
                'n'       => (int) $info['date']->format('N'),
                'weekend' => $info['weekend'],
                'type'    => $info['type'],
            ])->values();

        $users = User::orderBy('name')->get()
            ->map(fn ($u) => [
                'id'   => $u->id,
                'name' => $u->name,
            ])->values();

        return [
            'restaurant' => $restaurant,
            'config'     => AttendanceSheetExporter::RESTAURANTS[$restaurant],
            'monthParam' => $monthParam,
            'year'       => $year,
            'month'      => $month,
            'days'       => $days,
            'users'      => $users,
            'rules'      => array_merge([
                'maxHours' => AttendanceSheetExporter::DPP_MAX_HOURS,
                'maxPay'   => AttendanceSheetExporter::DPP_MAX_PAY,
                'minShift' => 3,
                'defaultRate' => AttendanceSheetExporter::DEFAULT_RATE,
            ], AttendanceSheetExporter::RESTAURANTS[$restaurant]['dpp_rules']),
        ];
    }
}
