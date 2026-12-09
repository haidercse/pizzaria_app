<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;

/**
 * Settings > System: deploy er por terminal chara composer / cache command chalano.
 * Route e `can:settings.access` ache, tai sudhu super admin dekhbe.
 */
class SystemSettingsController extends Controller
{
    /** Header bell er notifications table er migration (alada kore chalanor jonno). */
    public const NOTIFICATIONS_MIGRATION = 'database/migrations/2026_12_09_003857_create_notifications_table.php';

    /**
     * Sob command er list (whitelist). Key chara onno kichu chalano jabe na.
     * default = toggle prothombar ON thakbe kina.
     */
    public const COMMANDS = [
        'composer' => [
            'title' => 'Composer Install',
            'command' => 'composer install --no-dev --optimize-autoloader',
            'description' => 'Installs the PHP packages from composer.lock (e.g. PhpSpreadsheet for the Excel download). Needs composer on the server; if it is missing, upload the vendor folder instead.',
            'icon' => 'fa-cubes',
            'tone' => 'purple',
            'default' => false,
        ],
        'composer-require' => [
            'title' => 'Install a Package',
            'command' => 'composer require <package>',
            'description' => 'Pick one package from the list and install only that one (e.g. PhpSpreadsheet when the Excel download says "Class not found"). Needs composer on the server.',
            'icon' => 'fa-download',
            'tone' => 'purple',
            'default' => false,
            'needs_package' => true,
        ],
        'optimize-clear' => [
            'title' => 'Clear All Cache',
            'command' => 'php artisan optimize:clear',
            'description' => 'Removes the old config, route, view and app cache so the newly uploaded files are used.',
            'icon' => 'fa-eraser',
            'tone' => 'orange',
            'default' => true,
        ],
        'config-cache' => [
            'title' => 'Config Cache',
            'command' => 'php artisan config:cache',
            'description' => 'Builds one cached config file from config/ and .env. Run it again after every .env change.',
            'icon' => 'fa-sliders',
            'tone' => 'blue',
            'default' => true,
        ],
        'route-cache' => [
            'title' => 'Route Cache',
            'command' => 'php artisan route:cache',
            'description' => 'Caches routes/web.php for faster page loads. New routes only work after this runs again.',
            'icon' => 'fa-random',
            'tone' => 'green',
            'default' => true,
        ],
        'view-cache' => [
            'title' => 'View Cache',
            'command' => 'php artisan view:cache',
            'description' => 'Compiles all Blade files in advance. Shows an error here if any view file is broken.',
            'icon' => 'fa-eye',
            'tone' => 'teal',
            'default' => true,
        ],
        'storage-link' => [
            'title' => 'Storage Link',
            'command' => 'php artisan storage:link',
            'description' => 'Creates the public/storage link so uploaded images can be shown. Only needed once per server.',
            'icon' => 'fa-link',
            'tone' => 'gray',
            'default' => false,
        ],
        'migrate' => [
            'title' => 'Database Migrate',
            'command' => 'php artisan migrate --force',
            'description' => 'Runs new migration files on the live database. Take a database backup first.',
            'icon' => 'fa-database',
            'tone' => 'red',
            'default' => false,
        ],
        'migrate-notifications' => [
            'title' => 'Create Notifications Table',
            'command' => 'php artisan migrate --path=' . self::NOTIFICATIONS_MIGRATION . ' --force',
            'description' => 'Runs ONLY the notifications table migration (for the header bell). Use this when "Database Migrate" stops on an older migration error.',
            'icon' => 'fa-table',
            'tone' => 'green',
            'default' => false,
        ],
        'queue-work' => [
            'title' => 'Run Queue Now',
            'command' => 'php artisan queue:work --stop-when-empty',
            'description' => 'Sends the waiting shift-change emails now. Not required: the website already runs the queue by itself after page visits (no cron needed). Use this to test or if emails seem stuck.',
            'icon' => 'fa-paper-plane',
            'tone' => 'blue',
            'default' => false,
        ],
        'queue-retry' => [
            'title' => 'Retry Failed Jobs',
            'command' => 'php artisan queue:retry all',
            'description' => 'Puts failed emails (e.g. wrong mail password) back in the queue. Fix the .env mail settings first, then run this and "Run Queue Now".',
            'icon' => 'fa-repeat',
            'tone' => 'orange',
            'default' => false,
        ],
        'mail-test' => [
            'title' => 'Send Test Email',
            'command' => 'mail → your login email',
            'description' => 'Sends a test email to your own address right now (no queue), to check the Tophost SMTP settings in .env. If it fails, the error is shown here.',
            'icon' => 'fa-envelope',
            'tone' => 'teal',
            'default' => false,
        ],
        'notify-check' => [
            'title' => 'Check Notifications',
            'command' => 'notification check',
            'description' => 'Shows why the header bell has no shift notifications: missing table, files not uploaded / old version, your saved shifts, and errors from the log.',
            'icon' => 'fa-bell',
            'tone' => 'blue',
            'default' => false,
        ],
        'notify-test' => [
            'title' => 'Send Test Notification',
            'command' => 'notification → your bell',
            'description' => 'Puts one test shift notification in YOUR header bell right now. Reload the page: if the bell shows it, the bell works and only the shift save side needs checking.',
            'icon' => 'fa-bell-o',
            'tone' => 'green',
            'default' => false,
        ],
    ];

    /**
     * Dropdown e je package gula install kora jabe (whitelist).
     * class = installed kina check korar jonno ekta class er naam.
     */
    public const PACKAGES = [
        'phpoffice/phpspreadsheet' => [
            'label' => 'PhpSpreadsheet (Excel / xlsx download)',
            'version' => '^5.12',
            'class' => 'PhpOffice\\PhpSpreadsheet\\Spreadsheet',
        ],
        'spatie/laravel-permission' => [
            'label' => 'Laravel Permission (roles & permissions)',
            'version' => '^6.21',
            'class' => 'Spatie\\Permission\\PermissionServiceProvider',
        ],
    ];

    public function index()
    {
        return view('backend.pages.settings.system', [
            'commands' => self::COMMANDS,
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'extensions' => collect(['gd', 'zip', 'mbstring', 'xml'])
                ->mapWithKeys(fn ($ext) => [$ext => extension_loaded($ext)]),
            'packages' => collect(self::PACKAGES)->map(fn ($p) => $p + ['installed' => class_exists($p['class'])]),
            'cached' => [
                'config' => app()->configurationIsCached(),
                'routes' => app()->routesAreCached(),
            ],
            'queue' => $this->queueStatus(),
        ]);
    }

    /** Queue / mail er obostha: koyta mail opekkha korche, koyta fail. */
    private function queueStatus(): array
    {
        $status = ['driver' => config('queue.default'), 'mailer' => config('mail.default'), 'pending' => null, 'failed' => null];
        try {
            $status['pending'] = DB::table(config('queue.connections.database.table', 'jobs'))->count();
            $status['failed'] = DB::table(config('queue.failed.table', 'failed_jobs'))->count();
        } catch (\Throwable $e) {
            // jobs table na thakle (migrate hoy nai) chip e "?" dekhabe
        }

        return $status;
    }

    /** Ekta command chalay, JSON e output dey. */
    public function run(Request $request)
    {
        $data = $request->validate([
            'command' => 'required|string|in:' . implode(',', array_keys(self::COMMANDS)),
            // package sudhu whitelist theke (dropdown), onno kichu na
            'package' => 'required_if:command,composer-require|nullable|string|in:' . implode(',', array_keys(self::PACKAGES)),
        ]);

        $package = $data['package'] ?? null;
        [$ok, $output] = $this->execute($data['command'], $package);

        $shown = $data['command'] === 'composer-require'
            ? 'composer require ' . $package . ':' . self::PACKAGES[$package]['version']
            : self::COMMANDS[$data['command']]['command'];

        return response()->json([
            'ok' => $ok,
            'command' => $shown,
            'output' => $output !== '' ? $output : 'Done.',
        ], $ok ? 200 : 500);
    }

    /** /settings/deploy: default ON command gula ek sathe, plain text e. */
    public function deploy(Request $request)
    {
        // /settings/deploy?migrate=1 → default command er sathe database migrate o chole
        $withMigrate = $request->boolean('migrate');

        $log = [];
        foreach (self::COMMANDS as $key => $cmd) {
            if (! $cmd['default'] && $key !== 'composer' && ! ($withMigrate && $key === 'migrate')) {
                continue;
            }
            [$ok, $output] = $this->execute($key);
            $log[] = '$ ' . $cmd['command'] . "\n" . $output . "\n=> " . ($ok ? 'OK' : 'FAILED');
        }

        // Server PHP file cache (OPcache) e purono code thakle notun upload kora file chole na
        if (function_exists('opcache_reset')) {
            $log[] = '$ opcache_reset()' . "\n=> " . (@opcache_reset() ? 'OK' : 'not allowed on this server');
        }

        $log[] = $this->notificationCheck();

        return response(implode("\n\n", $log))->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** Header bell notification live e keno dekhay na — ek jaygay sob check. */
    private function notificationCheck(): string
    {
        $mark = fn ($ok) => $ok ? '[OK]  ' : '[NO]  ';
        $has = fn (string $file, string $needle) => is_file($file) && str_contains((string) file_get_contents($file), $needle);
        $lines = ['===== NOTIFICATION CHECK ====='];

        try {
            $table = \Illuminate\Support\Facades\Schema::hasTable('notifications');
            $lines[] = $mark($table) . 'notifications table exists' . ($table ? '' : '  → click "Create Notifications Table"');
            $lines[] = $mark(class_exists(\App\Services\ShiftNotifier::class)) . 'app/Services/ShiftNotifier.php uploaded';
            $lines[] = $mark(class_exists(NotificationController::class)) . 'app/Http/Controllers/admin/NotificationController.php uploaded';
            $lines[] = $mark($has(app_path('Http/Controllers/admin/ShiftManagerController.php'), 'ShiftNotifier::record'))
                . 'ShiftManagerController.php is the new version';
            $lines[] = $mark($has(resource_path('views/backend/layouts/partials/header.blade.php'), 'ShiftNotifier'))
                . 'header.blade.php is the new version';
            $lines[] = $mark(\Illuminate\Support\Facades\Route::has('notifications.open')) . 'routes/web.php has notification routes';
            $lines[] = '      server today = ' . today()->toDateString() . ' (only shifts on/after this date notify)';

            $user = auth()->user();
            if ($table && $user) {
                $lines[] = '';
                $lines[] = "Your account: #{$user->id} {$user->name}";
                $lines[] = '  notifications: ' . $user->notifications()->count() . ' (unread ' . $user->unreadNotifications()->count() . ')';
                foreach ($user->notifications()->latest('updated_at')->limit(3)->get() as $n) {
                    $lines[] = "  - {$n->type}  {$n->updated_at}  " . ($n->read_at ? 'read' : 'UNREAD');
                }
                $lines[] = '  your last saved shifts:';
                foreach (\App\Models\EmployeeAvailability::where('employee_id', $user->id)->latest('updated_at')->limit(3)->get() as $s) {
                    $lines[] = "  - date {$s->date}  {$s->start_time}-{$s->end_time} {$s->place}  saved {$s->updated_at}";
                }
            }

            // Notification save er somoy error hole log e lekha thake
            $logFile = storage_path('logs/laravel.log');
            if (is_file($logFile)) {
                $errors = collect(preg_split('/\R/', (string) file_get_contents($logFile, false, null, max(0, filesize($logFile) - 300000))))
                    ->filter(fn ($l) => preg_match('/^\[\d{4}-.*\.ERROR/', $l) && preg_match('/notif|ShiftNotifier/i', $l))
                    ->take(-3)->map(fn ($l) => '  ' . mb_strimwidth($l, 0, 400, '…'));
                $lines[] = '';
                $lines[] = 'Last notification errors in laravel.log: ' . ($errors->isEmpty() ? 'none' : '');
                array_push($lines, ...$errors->all());
            }
        } catch (\Throwable $e) {
            $lines[] = 'Check failed: ' . $e->getMessage();
        }

        return implode("\n", $lines);
    }

    /** @return array{0: bool, 1: string} */
    private function execute(string $key, ?string $package = null): array
    {
        @set_time_limit(900);

        try {
            if ($key === 'composer') {
                return $this->composer('install --no-dev --optimize-autoloader --no-interaction');
            }

            if ($key === 'mail-test') {
                return $this->sendTestMail();
            }

            if ($key === 'notify-check') {
                $report = $this->notificationCheck();

                return [! str_contains($report, '[NO]') && ! str_contains($report, 'Check failed'), $report];
            }

            if ($key === 'notify-test') {
                return $this->sendTestNotification();
            }

            if ($key === 'composer-require') {
                if (! isset(self::PACKAGES[$package])) {
                    return [false, 'Select a package first.'];
                }
                $spec = escapeshellarg($package . ':' . self::PACKAGES[$package]['version']);

                return $this->composer("require {$spec} --update-no-dev --optimize-autoloader --no-interaction -W");
            }

            $map = [
                'optimize-clear' => ['optimize:clear', []],
                'config-cache' => ['config:cache', []],
                'route-cache' => ['route:cache', []],
                'view-cache' => ['view:cache', []],
                'storage-link' => ['storage:link', []],
                'migrate' => ['migrate', ['--force' => true]],
                'migrate-notifications' => ['migrate', ['--path' => self::NOTIFICATIONS_MIGRATION, '--force' => true]],
                'queue-work' => ['queue:work', ['--stop-when-empty' => true, '--max-time' => 60, '--tries' => 3]],
                'queue-retry' => ['queue:retry', ['id' => ['all']]],
            ];
            [$name, $args] = $map[$key];
            $code = Artisan::call($name, $args);

            return [$code === 0, $this->clean(Artisan::output())];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }

    /** Nijer bell e ekta test notification (shift save chara), bell kaj kore kina dekhar jonno. */
    private function sendTestNotification(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [false, 'Not logged in.'];
        }
        if (! \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            return [false, 'notifications table is missing. Run "Database Migrate" first.'];
        }

        \Illuminate\Notifications\DatabaseNotification::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Services\ShiftNotifier::CHANGED,
            'notifiable_type' => get_class($user),
            'notifiable_id' => $user->id,
            'data' => [
                'availability_id' => null,
                'date' => today()->toDateString(),
                'old' => ['start' => '11:00', 'end' => '16:00', 'place' => 'test'],
                'new' => ['start' => '15:00', 'end' => '22:00', 'place' => 'test'],
            ],
        ]);

        return [true, "Test notification added for {$user->name}. Reload the page and open the bell (top right). Click it to mark it read."];
    }

    /** @return array{0: bool, 1: string} */
    private function sendTestMail(): array
    {
        $to = auth()->user()?->email;
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Your account has no valid email address.'];
        }

        $mailer = config('mail.default');
        Mail::raw(
            "This is a test email from " . config('app.name') . ".\nIf you can read this, the mail settings work and shift-change emails can be sent.",
            fn ($m) => $m->to($to)->subject('Test email – ' . config('app.name'))
        );

        $how = $mailer === 'smtp'
            ? 'via ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port')
            : "with MAIL_MAILER={$mailer} (not real email — check storage/logs/laravel.log)";

        return [true, "Test email sent to {$to} {$how}, from " . config('mail.from.address') . '.'];
    }

    /** @return array{0: bool, 1: string} */
    private function composer(string $args): array
    {
        $result = Process::path(base_path())
            ->timeout(840)
            ->env([
                'COMPOSER_HOME' => storage_path('app/composer'),
                'COMPOSER_ALLOW_SUPERUSER' => '1',
            ])
            ->run(env('COMPOSER_BIN', 'composer') . ' ' . $args . ' 2>&1');

        return [$result->successful(), $this->clean($result->output() . $result->errorOutput())];
    }

    /** Terminal er rong er code (ANSI) bad dey. */
    private function clean(string $text): string
    {
        return trim(preg_replace('/\e\[[\d;]*m/', '', $text));
    }
}
