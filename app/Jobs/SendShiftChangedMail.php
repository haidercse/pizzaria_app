<?php

namespace App\Jobs;

use App\Mail\ShiftChangedMail;
use App\Models\EmployeeAvailability;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Manager shift notun dile ba time / place bodlale employee ke mail.
 *
 * Manager page protita field change e auto-save kore (start, end, place = 3 bar save).
 * Tai mail sathe sathe na pathiye DELAY minute por pathai; er moddhe abar edit hole
 * timer notun kore shuru hoy, ar employee ekta-i mail pay — prothom obostha → shesh obostha.
 */
class SendShiftChangedMail implements ShouldQueue
{
    use Queueable;

    public const DELAY_MINUTES = 2;

    public int $tries = 3;
    public int $backoff = 120;

    public function __construct(
        public int $availabilityId,
        public string $token,
        public string $link,
    ) {}

    /**
     * save() theke call hoy. $before = save er age shift er time/place (na thakle null).
     * Shudhu time ba place bodlale queue kore; onno kichu bodlale (note, tips) kichu kore na.
     */
    public static function queueFor(?array $before, EmployeeAvailability $after, string $link): void
    {
        if (self::snapshot($before) === self::snapshot($after->only(['start_time', 'end_time', 'place']))) {
            return;
        }

        $key = self::cacheKey($after->id);
        $pending = Cache::get($key);
        $token = (string) Str::uuid();

        // Age theke pending mail thakle, employee je obostha jane (prothom ta) seta-i rakhi
        Cache::put($key, [
            'old' => $pending ? $pending['old'] : self::snapshot($before),
            'token' => $token,
        ], now()->addDay());

        self::dispatch($after->id, $token, $link)->delay(now()->addMinutes(self::DELAY_MINUTES));
    }

    public function handle(): void
    {
        $key = self::cacheKey($this->availabilityId);
        $pending = Cache::get($key);

        // Er pore aro edit hoyeche → shei job ta mail pathabe
        if (! $pending || $pending['token'] !== $this->token) {
            return;
        }

        $shift = EmployeeAvailability::with('employee')->find($this->availabilityId);
        $new = $shift ? self::snapshot($shift->only(['start_time', 'end_time', 'place'])) : null;
        $email = $shift?->employee?->email;

        // Shift muche geche / time khali / email nai / ager motoi fire esheche → mail lagbe na
        if (! $new || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $new === $pending['old']) {
            Cache::forget($key);

            return;
        }

        Mail::to($email)->send(new ShiftChangedMail($shift, $pending['old'], $new, $this->link));

        Cache::forget($key);
    }

    /** Database er time column theke tulona-jogyo rup; start/end na thakle shift "nai" (null) */
    public static function snapshot(?array $row): ?array
    {
        if (! $row) {
            return null;
        }
        $time = function ($t) {
            $t = trim((string) $t);

            return ($t === '' || str_starts_with($t, '00:00')) ? null : substr($t, 0, 5);
        };
        $start = $time($row['start_time'] ?? null);
        $end = $time($row['end_time'] ?? null);

        if (! $start || ! $end) {
            return null;
        }

        $place = trim((string) ($row['place'] ?? ''));

        return ['start' => $start, 'end' => $end, 'place' => $place === '' ? null : $place];
    }

    private static function cacheKey(int $id): string
    {
        return "shift-notice:{$id}";
    }
}
