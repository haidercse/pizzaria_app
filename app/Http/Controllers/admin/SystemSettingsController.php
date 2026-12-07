<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;

/**
 * Settings > System: deploy er por terminal chara composer / cache command chalano.
 * Route e `can:settings.access` ache, tai sudhu super admin dekhbe.
 */
class SystemSettingsController extends Controller
{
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
    ];

    public function index()
    {
        return view('backend.pages.settings.system', [
            'commands' => self::COMMANDS,
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'extensions' => collect(['gd', 'zip', 'mbstring', 'xml'])
                ->mapWithKeys(fn ($ext) => [$ext => extension_loaded($ext)]),
            'cached' => [
                'config' => app()->configurationIsCached(),
                'routes' => app()->routesAreCached(),
            ],
        ]);
    }

    /** Ekta command chalay, JSON e output dey. */
    public function run(Request $request)
    {
        $data = $request->validate([
            'command' => 'required|string|in:' . implode(',', array_keys(self::COMMANDS)),
        ]);

        [$ok, $output] = $this->execute($data['command']);

        return response()->json([
            'ok' => $ok,
            'command' => self::COMMANDS[$data['command']]['command'],
            'output' => $output !== '' ? $output : 'Done.',
        ], $ok ? 200 : 500);
    }

    /** /settings/deploy: default ON command gula ek sathe, plain text e. */
    public function deploy()
    {
        $log = [];
        foreach (self::COMMANDS as $key => $cmd) {
            if (! $cmd['default'] && $key !== 'composer') {
                continue;
            }
            [$ok, $output] = $this->execute($key);
            $log[] = '$ ' . $cmd['command'] . "\n" . $output . "\n=> " . ($ok ? 'OK' : 'FAILED');
        }

        return response(implode("\n\n", $log))->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** @return array{0: bool, 1: string} */
    private function execute(string $key): array
    {
        @set_time_limit(900);

        try {
            if ($key === 'composer') {
                $result = Process::path(base_path())
                    ->timeout(840)
                    ->env([
                        'COMPOSER_HOME' => storage_path('app/composer'),
                        'COMPOSER_ALLOW_SUPERUSER' => '1',
                    ])
                    ->run(env('COMPOSER_BIN', 'composer') . ' install --no-dev --optimize-autoloader --no-interaction 2>&1');

                return [$result->successful(), trim($result->output() . $result->errorOutput())];
            }

            $map = [
                'optimize-clear' => ['optimize:clear', []],
                'config-cache' => ['config:cache', []],
                'route-cache' => ['route:cache', []],
                'view-cache' => ['view:cache', []],
                'storage-link' => ['storage:link', []],
                'migrate' => ['migrate', ['--force' => true]],
            ];
            [$name, $args] = $map[$key];
            $code = Artisan::call($name, $args);

            return [$code === 0, $this->clean(Artisan::output())];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }

    /** Terminal er rong er code (ANSI) bad dey. */
    private function clean(string $text): string
    {
        return trim(preg_replace('/\e\[[\d;]*m/', '', $text));
    }
}
