<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server e cron / supervisor chara queue chalanor upay.
 *
 * Website e je kono page open hole, response browser e chole jaoar PORE (terminate),
 * jodi `jobs` table e somoy hoye jaoa job thake, sheta chaliye dey. User kichu wait kore na.
 * Ek minute e sorbochcho ekbar check kore, ar ek somoy e ekta worker-i chole (lock).
 *
 * Pore server e cron dile (php artisan schedule:run), routes/console.php er schedule o chalabe —
 * dui ta eksathe thakleo somossa nai.
 */
class RunDueQueueJobs
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (config('queue.default') !== 'database') {
            return; // sync / redis hole eta lagbe na
        }

        try {
            // Minute e ekbar-i check (protita request e DB query na)
            if (! Cache::add('queue-kick:checked', 1, 60)) {
                return;
            }

            $table = config('queue.connections.database.table', 'jobs');
            $due = DB::table($table)->whereNull('reserved_at')
                ->where('available_at', '<=', now()->getTimestamp())->exists();
            if (! $due) {
                return;
            }

            $lock = Cache::lock('queue-kick:worker', 120);
            if (! $lock->get()) {
                return; // onno request already chalacche
            }

            try {
                @set_time_limit(90);
                ignore_user_abort(true);
                Artisan::call('queue:work', [
                    '--stop-when-empty' => true,
                    '--max-time' => 50,
                    '--tries' => 3,
                ]);
            } finally {
                $lock->release();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
