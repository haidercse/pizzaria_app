<?php

namespace App\Services;

use App\Jobs\SendShiftChangedMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Header er bell e employee ke shift notification.
 *
 *  - shift.new     : notun shift. Ek mash er sob notun shift EKTA notification e ("5 new shifts – January 2027"),
 *                    tai manager pura agami mash er schedule dileo employee 30 ta notification pay na.
 *  - shift.changed : ager shift er time / place bodlano (protita shift er jonno ekta).
 *
 * Manager page protita field e auto-save kore (start, end, place = 3 bar), tai employee
 * na pora porjonto (unread) ekoi notification update hoy, notun toiri hoy na.
 * Shudhu aj ba samner tarikh er shift; purono tarikh thik korle notification jay na.
 */
class ShiftNotifier
{
    public const NEW = 'shift.new';
    public const CHANGED = 'shift.changed';

    /**
     * $before / $after = database row (start_time, end_time, place) ba null (shift nai / muche geche).
     */
    public static function record(int $employeeId, string $date, ?int $availabilityId, ?array $before, ?array $after): void
    {
        $old = SendShiftChangedMail::snapshot($before);
        $new = SendShiftChangedMail::snapshot($after);
        $date = Carbon::parse($date)->toDateString();

        if ($old === $new || $date < today()->toDateString()) {
            return;
        }

        $unread = DatabaseNotification::where('notifiable_type', User::class)
            ->where('notifiable_id', $employeeId)
            ->whereIn('type', [self::NEW, self::CHANGED])
            ->whereNull('read_at')
            ->get();

        $month = substr($date, 0, 7);
        $newGroup = $unread->first(fn ($n) => $n->type === self::NEW && ($n->data['month'] ?? null) === $month);

        // Employee ekhono dekhe nai emon "notun shift" er moddhe ei din ta ache → okhanei update
        if ($newGroup && isset($newGroup->data['dates'][$date])) {
            self::putDate($newGroup, $date, $new);

            return;
        }

        $changed = $availabilityId
            ? $unread->first(fn ($n) => $n->type === self::CHANGED && ($n->data['availability_id'] ?? null) === $availabilityId)
            : null;

        if ($changed) {
            $first = $changed->data['old'];
            // Abar ager motoi kore dile / muche dile notification-er dorkar nai
            if (! $new || $new === $first) {
                $changed->delete();
            } else {
                $changed->data = [...$changed->data, 'new' => $new];
                $changed->touch();
                $changed->save();
            }

            return;
        }

        if (! $new) {
            return; // shift muche fela — eta niye notification dei na
        }

        if (! $old) {
            $newGroup ??= new DatabaseNotification([
                'id' => (string) Str::uuid(),
                'type' => self::NEW,
                'notifiable_type' => User::class,
                'notifiable_id' => $employeeId,
                'data' => ['month' => $month, 'dates' => []],
            ]);
            self::putDate($newGroup, $date, $new);

            return;
        }

        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => self::CHANGED,
            'notifiable_type' => User::class,
            'notifiable_id' => $employeeId,
            'data' => ['availability_id' => $availabilityId, 'date' => $date, 'old' => $old, 'new' => $new],
        ]);
    }

    /** Notun shift er group e ek din jog / bodlano / bad deoa; khali hole notification muche jay. */
    private static function putDate(DatabaseNotification $n, string $date, ?array $shift): void
    {
        $data = $n->data;
        if ($shift) {
            $data['dates'][$date] = $shift;
            ksort($data['dates']);
        } else {
            unset($data['dates'][$date]);
        }

        if (! $data['dates']) {
            $n->exists && $n->delete();

            return;
        }

        $n->data = $data;
        $n->exists && $n->touch();
        $n->save();
    }

    /**
     * Header er jonno: shesh 10 ta notification + unread koyta.
     * notifications table na thakle (live e migrate hoy nai) page jeno na bhange.
     *
     * @return array{0: Collection<int, array>, 1: int}
     */
    public static function forHeader(?User $user): array
    {
        if (! $user) {
            return [collect(), 0];
        }

        try {
            $base = DatabaseNotification::where('notifiable_type', User::class)
                ->where('notifiable_id', $user->id)
                ->whereIn('type', [self::NEW, self::CHANGED]);

            $unread = (clone $base)->whereNull('read_at')->count();
            $items = $base->orderByDesc('updated_at')->limit(10)->get()->map(fn ($n) => self::present($n));

            return [$items, $unread];
        } catch (\Throwable $e) {
            report($e);

            return [collect(), 0];
        }
    }

    /** Notification theke header e dekhanor lekha. */
    public static function present(DatabaseNotification $n): array
    {
        $data = $n->data;
        $fmt = fn (array $s) => $s['start'] . '–' . $s['end'] . ($s['place'] ? ' · ' . ucfirst($s['place']) : '');

        if ($n->type === self::NEW) {
            $dates = array_keys($data['dates']);
            $count = count($dates);
            $days = collect($dates)->take(6)->map(fn ($d) => Carbon::parse($d)->format('D d'))->implode(', ');

            return [
                'id' => $n->id,
                'unread' => ! $n->read_at,
                'icon' => 'ti-calendar',
                'color' => 'btn-success',
                'title' => $count === 1
                    ? 'New shift – ' . Carbon::parse($dates[0])->format('D, d M')
                    : "{$count} new shifts – " . Carbon::parse($data['month'] . '-01')->format('F Y'),
                'text' => $count === 1 ? $fmt($data['dates'][$dates[0]]) : $days . ($count > 6 ? ' …' : ''),
                'time' => $n->updated_at?->diffForHumans(),
            ];
        }

        return [
            'id' => $n->id,
            'unread' => ! $n->read_at,
            'icon' => 'ti-reload',
            'color' => 'btn-primary',
            'title' => 'Shift changed – ' . Carbon::parse($data['date'])->format('D, d M'),
            'text' => $fmt($data['old']) . ' → ' . $fmt($data['new']),
            'time' => $n->updated_at?->diffForHumans(),
        ];
    }

    /** Notification e click korle kon week er "My Shift" page e jabe. */
    public static function targetDate(DatabaseNotification $n): ?string
    {
        return $n->type === self::NEW ? array_key_first($n->data['dates'] ?? []) : ($n->data['date'] ?? null);
    }
}
