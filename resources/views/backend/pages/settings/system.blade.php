@extends('backend.layouts.master')

@section('title', 'System & Cache')
@section('page-title', 'System & Cache')
@section('breadcrumb-home_route', route('admin.dashboard'))
@section('breadcrumb-home_title', 'Home')
@section('breadcrumb-current', 'System & Cache')

@push('styles')
    <style>
        .sys-wrap { max-width: 1100px; margin: 30px auto 110px; }

        /* ===== Header ===== */
        .sys-hero {
            display: flex; align-items: center; gap: 18px;
            padding: 22px 26px; border-radius: 14px;
            background: linear-gradient(135deg, #2f3542, #3d4454);
            color: #fff; box-shadow: 0 8px 24px rgba(47, 53, 66, .18);
        }
        .sys-hero-icon {
            flex: 0 0 56px; height: 56px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, .1); font-size: 1.6rem;
        }
        .sys-hero h3 { margin: 0 0 4px; color: #fff; font-weight: 700; font-size: 1.45rem; }
        .sys-hero p { margin: 0; opacity: .85; }
        .sys-hero-badge {
            margin-left: auto; white-space: nowrap;
            padding: 6px 14px; border-radius: 999px;
            background: rgba(255, 255, 255, .12); font-size: .78rem; font-weight: 700; letter-spacing: .3px;
        }

        /* ===== Server info chips ===== */
        .sys-info { display: flex; flex-wrap: wrap; gap: 8px; margin: 16px 2px; }
        .sys-chip {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 999px; font-size: .8rem; font-weight: 600;
            background: #f1f3f5; color: #495057;
        }
        .sys-chip.ok { background: #e6f6ec; color: #1e7e34; }
        .sys-chip.bad { background: #fdecea; color: #c0392b; }
        .sys-chip.info { background: #e8f1fd; color: #1c64d1; }
        .sys-chip.run { background: #fff4e0; color: #b26a00; }

        /* ===== Command list ===== */
        .sys-list { background: #fff; border-radius: 14px; border: 1px solid #edf0f3; box-shadow: 0 2px 10px rgba(0, 0, 0, .03); overflow: hidden; }
        .sys-row { display: flex; align-items: center; gap: 20px; padding: 24px 28px; border-bottom: 1px solid #f0f2f5; transition: background .2s; }
        .sys-row:last-child { border-bottom: 0; }
        .sys-row.is-running { background: #fffbf2; }

        .sys-icon {
            flex: 0 0 56px; height: 56px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
        }
        .tone-purple .sys-icon { background: #efeaff; color: #7048e8; }
        .tone-orange .sys-icon { background: #fff1e3; color: #e8590c; }
        .tone-blue   .sys-icon { background: #e7f0ff; color: #1c64d1; }
        .tone-green  .sys-icon { background: #e6f6ec; color: #2b8a3e; }
        .tone-teal   .sys-icon { background: #e3f8f6; color: #0c8599; }
        .tone-gray   .sys-icon { background: #f1f3f5; color: #495057; }
        .tone-red    .sys-icon { background: #fdecea; color: #c92a2a; }

        .sys-body { flex: 1; min-width: 0; }
        .sys-body h5 { margin: 0 0 6px; font-weight: 600; font-size: 1.15rem; color: #212529; }
        .sys-body p { margin: 0 0 10px; color: #6c757d; line-height: 1.6; }
        .sys-cmd {
            display: inline-block; margin-right: 6px; padding: 3px 10px; border-radius: 6px;
            background: #f8f9fa; border: 1px solid #e9ecef; color: #343a40;
            font-family: SFMono-Regular, Consolas, monospace; font-size: .78rem;
        }
        .sys-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .sys-pkg-wrap { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 0 0 12px; }
        .sys-pkg-label { margin: 0; font-weight: 600; font-size: .85rem; color: #495057; }
        .sys-package {
            min-width: 260px; max-width: 100%; height: 38px; padding: 0 36px 0 12px;
            border: 1px solid #d0d7de; border-radius: 8px; background: #fff; color: #212529; font-size: .9rem;
            appearance: none; -webkit-appearance: none; cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath fill='none' stroke='%237048e8' stroke-width='2' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 12px center;
            transition: border-color .2s, box-shadow .2s;
        }
        .sys-package:focus { outline: 0; border-color: #7048e8; box-shadow: 0 0 0 3px rgba(112, 72, 232, .18); }

        .sys-run-one {
            border: 0; background: #e8f1fd; color: #1c64d1; cursor: pointer;
            padding: 4px 12px; border-radius: 999px; font-size: .8rem; font-weight: 600;
        }
        .sys-run-one:hover { background: #d4e5fc; }
        .sys-run-one:disabled { opacity: .5; cursor: not-allowed; }

        .sys-output {
            display: none; margin-top: 12px; max-height: 260px; overflow: auto;
            padding: 12px 14px; border-radius: 8px; background: #1f2430; color: #d8dee9;
            font-family: SFMono-Regular, Consolas, monospace; font-size: .78rem; white-space: pre-wrap; word-break: break-word;
        }
        .sys-output.show { display: block; }
        .sys-output.fail { border-left: 4px solid #e03131; }
        .sys-output.pass { border-left: 4px solid #2f9e44; }

        /* ===== Toggle ===== */
        .sys-toggle { flex: 0 0 auto; display: flex; align-items: center; gap: 12px; cursor: pointer; margin: 0; user-select: none; }
        .sys-toggle input { position: absolute; opacity: 0; pointer-events: none; }
        .sys-switch {
            position: relative; width: 78px; height: 44px; border-radius: 999px;
            background: #e9ecef; border: 2px solid #dee2e6; transition: background .25s, border-color .25s;
        }
        .sys-switch::after {
            content: ''; position: absolute; top: 3px; left: 3px; width: 34px; height: 34px; border-radius: 50%;
            background: #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .2); transition: transform .25s ease;
        }
        .sys-toggle input:checked + .sys-switch { background: #2f9e44; border-color: #2b8a3e; }
        .sys-toggle input:checked + .sys-switch::after { transform: translateX(34px); }
        .sys-toggle input:focus-visible + .sys-switch { box-shadow: 0 0 0 3px rgba(47, 158, 68, .3); }
        .sys-toggle-label { width: 30px; font-weight: 700; font-size: .85rem; color: #212529; }

        /* ===== Bottom action bar ===== */
        .sys-actionbar {
            position: sticky; bottom: 16px; z-index: 5; margin-top: 18px;
            display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
            padding: 14px 20px; border-radius: 14px; background: #fff;
            border: 1px solid #edf0f3; box-shadow: 0 8px 24px rgba(0, 0, 0, .08);
        }
        .sys-actionbar .sys-summary { color: #495057; }
        .sys-run-all {
            margin-left: auto; border: 0; cursor: pointer;
            padding: 10px 22px; border-radius: 10px; background: #2f9e44; color: #fff; font-weight: 700;
        }
        .sys-run-all:hover { background: #2b8a3e; }
        .sys-run-all:disabled { background: #adb5bd; cursor: not-allowed; }

        .sys-spin { display: inline-block; width: 12px; height: 12px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: sysSpin .7s linear infinite; }
        @keyframes sysSpin { to { transform: rotate(360deg); } }

        @media (max-width: 767.98px) {
            .sys-hero { flex-wrap: wrap; padding: 18px; }
            .sys-hero-badge { margin-left: 0; }
            .sys-row { flex-wrap: wrap; padding: 18px; gap: 14px; }
            .sys-icon { flex-basis: 46px; height: 46px; font-size: 1.15rem; }
            .sys-body { flex-basis: calc(100% - 60px); }
            .sys-toggle { margin-left: 60px; }
            .sys-run-all { margin-left: 0; width: 100%; }
        }
    </style>
@endpush

@section('admin-content')
<div class="main-content">
    <div class="sys-wrap">

        <div class="sys-hero">
            <div class="sys-hero-icon"><i class="fa fa-cog" aria-hidden="true"></i></div>
            <div>
                <h3>System &amp; Cache</h3>
                <p>Install packages and clear the cache after an upload, without opening a terminal.</p>
            </div>
            <span class="sys-hero-badge"><i class="fa fa-lock"></i> SUPER ADMIN ONLY</span>
        </div>

        <div class="sys-info">
            <span class="sys-chip info"><i class="fa fa-code"></i> PHP {{ $phpVersion }}</span>
            <span class="sys-chip info"><i class="fa fa-cube"></i> Laravel {{ $laravelVersion }}</span>
            @foreach ($extensions as $ext => $loaded)
                <span class="sys-chip {{ $loaded ? 'ok' : 'bad' }}">
                    <i class="fa {{ $loaded ? 'fa-check-circle' : 'fa-times-circle' }}"></i> ext-{{ $ext }}
                </span>
            @endforeach
            <span class="sys-chip {{ $cached['config'] ? 'ok' : '' }}">Config {{ $cached['config'] ? 'cached' : 'not cached' }}</span>
            <span class="sys-chip {{ $cached['routes'] ? 'ok' : '' }}">Routes {{ $cached['routes'] ? 'cached' : 'not cached' }}</span>
            <span class="sys-chip {{ $queue['mailer'] === 'smtp' ? 'ok' : 'run' }}" title="MAIL_MAILER in .env">
                <i class="fa fa-envelope"></i> Mail: {{ $queue['mailer'] }}
            </span>
            <span class="sys-chip {{ $queue['pending'] === null ? 'bad' : 'info' }}" title="Jobs waiting in the queue (shift emails wait 2 min before sending)">
                <i class="fa fa-clock-o"></i> Queue ({{ $queue['driver'] }}): {{ $queue['pending'] ?? '?' }} waiting
            </span>
            <span class="sys-chip {{ $queue['failed'] ? 'bad' : 'ok' }}" title="Failed jobs — use Retry Failed Jobs">
                <i class="fa fa-exclamation-triangle"></i> {{ $queue['failed'] ?? '?' }} failed
            </span>
            @foreach ($packages as $name => $pkg)
                <span class="sys-chip {{ $pkg['installed'] ? 'ok' : 'bad' }}" title="{{ $pkg['label'] }}">
                    <i class="fa {{ $pkg['installed'] ? 'fa-check-circle' : 'fa-times-circle' }}"></i>
                    {{ $name }} {{ $pkg['installed'] ? 'installed' : 'missing' }}
                </span>
            @endforeach
        </div>

        <div class="sys-list">
            @foreach ($commands as $key => $cmd)
                <div class="sys-row tone-{{ $cmd['tone'] }}" data-key="{{ $key }}" data-title="{{ $cmd['title'] }}">
                    <div class="sys-icon"><i class="fa {{ $cmd['icon'] }}" aria-hidden="true"></i></div>

                    <div class="sys-body">
                        <h5>{{ $cmd['title'] }}</h5>
                        <p>{{ $cmd['description'] }}</p>
                        @if (!empty($cmd['needs_package']))
                            <div class="sys-pkg-wrap">
                                <label for="sysPackage-{{ $key }}" class="sys-pkg-label">Package</label>
                                <select id="sysPackage-{{ $key }}" class="sys-package">
                                    <option value="">Select a package…</option>
                                    @foreach ($packages as $name => $pkg)
                                        <option value="{{ $name }}" data-version="{{ $pkg['version'] }}"
                                            {{ !$pkg['installed'] && $loop->first ? 'selected' : '' }}>
                                            {{ $pkg['label'] }} — {{ $name }} {{ $pkg['installed'] ? '(installed)' : '(missing)' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="sys-meta">
                            <span class="sys-cmd" data-base="{{ $cmd['command'] }}">{{ $cmd['command'] }}</span>
                            <span class="sys-chip sys-state"></span>
                            <button type="button" class="sys-run-one"><i class="fa fa-play"></i> Run now</button>
                        </div>
                        <pre class="sys-output"></pre>
                    </div>

                    <label class="sys-toggle" title="Include in “Run selected”">
                        <input type="checkbox" class="sys-check" data-default="{{ $cmd['default'] ? 1 : 0 }}">
                        <span class="sys-switch"></span>
                        <span class="sys-toggle-label">OFF</span>
                    </label>
                </div>
            @endforeach
        </div>

        <div class="sys-actionbar">
            <span class="sys-summary"><strong class="sys-count">0</strong> commands selected, they run from top to bottom.</span>
            <span class="sys-result"></span>
            <button type="button" class="sys-run-all"><i class="fa fa-bolt"></i> Run selected</button>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const RUN_URL = @json(route('settings.system.run'));
    const STORE_KEY = 'sys-settings-toggles';
    const saved = JSON.parse(localStorage.getItem(STORE_KEY) || '{}');
    let busy = false;

    const $rows = $('.sys-row');

    // Toggle er state: localStorage theke, na thakle default
    $rows.each(function () {
        const key = $(this).data('key');
        const $check = $(this).find('.sys-check');
        $check.prop('checked', key in saved ? !!saved[key] : $check.data('default') == 1);
        paintRow($(this));
    });

    function paintRow($row) {
        const on = $row.find('.sys-check').is(':checked');
        $row.find('.sys-toggle-label').text(on ? 'ON' : 'OFF');
        if (!$row.data('status')) {
            setState($row, on ? 'ok' : '', on
                ? '<i class="fa fa-check-circle"></i> ON: runs with “Run selected”'
                : '<i class="fa fa-eye-slash"></i> OFF: skipped');
        }
    }

    function setState($row, cls, html) {
        $row.find('.sys-state').attr('class', 'sys-chip sys-state ' + cls).html(html);
    }

    function updateCount() {
        const n = $('.sys-check:checked').length;
        $('.sys-count').text(n);
        $('.sys-run-all').prop('disabled', busy || n === 0);
    }

    function setBusy(b) {
        busy = b;
        $('.sys-run-one').prop('disabled', b);
        updateCount();
    }

    $('.sys-check').on('change', function () {
        const $row = $(this).closest('.sys-row');
        saved[$row.data('key')] = $(this).is(':checked') ? 1 : 0;
        localStorage.setItem(STORE_KEY, JSON.stringify(saved));
        $row.removeData('status');
        paintRow($row);
        updateCount();
    });

    // Dropdown change hole command text ta update (composer require pkg:version)
    function syncPackageCmd($row) {
        const $sel = $row.find('.sys-package');
        if (!$sel.length) return;
        const $opt = $sel.find('option:selected');
        const $cmd = $row.find('.sys-cmd');
        $cmd.text($sel.val()
            ? 'composer require ' + $sel.val() + ':' + $opt.data('version')
            : $cmd.data('base'));
    }
    $('.sys-package').on('change', function () { syncPackageCmd($(this).closest('.sys-row')); })
        .each(function () { syncPackageCmd($(this).closest('.sys-row')); });

    function confirmRisky(keys) {
        const $pkgRow = $rows.filter('[data-key="composer-require"]');
        if (keys.includes('composer-require') && !$pkgRow.find('.sys-package').val()) {
            alert('Select a package in “Install a Package” first.');
            $pkgRow.find('.sys-package').trigger('focus');
            return false;
        }
        if (keys.includes('migrate')) {
            return confirm('Database Migrate will change the live database.\nDid you take a backup? Continue?');
        }
        return true;
    }

    // Ekta command chalay; Promise resolve kore true/false
    function runRow($row) {
        const $out = $row.find('.sys-output');
        $row.addClass('is-running').data('status', 'running');
        setState($row, 'run', '<span class="sys-spin"></span> Running…');
        $out.removeClass('show pass fail').text('');

        return $.ajax({
            url: RUN_URL,
            method: 'POST',
            data: {
                command: $row.data('key'),
                package: $row.find('.sys-package').val() || '',
                _token: $('meta[name="csrf-token"]').attr('content'),
            },
            timeout: 900000,
        }).then(function (res) {
            return { ok: true, res: res };
        }, function (xhr) {
            const res = xhr.responseJSON || {};
            return { ok: false, res: { output: res.output || res.message || ('HTTP ' + xhr.status + ' ' + (xhr.statusText || 'error')) } };
        }).then(function (r) {
            const time = new Date().toLocaleTimeString();
            $row.removeClass('is-running').data('status', r.ok ? 'done' : 'failed');
            setState($row, r.ok ? 'ok' : 'bad', r.ok
                ? '<i class="fa fa-check-circle"></i> Done at ' + time
                : '<i class="fa fa-times-circle"></i> Failed at ' + time);
            $out.text(r.res.output || '').addClass('show ' + (r.ok ? 'pass' : 'fail'));
            return r.ok;
        });
    }

    $('.sys-run-one').on('click', function () {
        const $row = $(this).closest('.sys-row');
        if (busy || !confirmRisky([$row.data('key')])) return;
        setBusy(true);
        runRow($row).always(function () { setBusy(false); });
    });

    $('.sys-run-all').on('click', async function () {
        const $selected = $rows.filter(function () { return $(this).find('.sys-check').is(':checked'); });
        const keys = $selected.map(function () { return $(this).data('key'); }).get();
        if (busy || !keys.length || !confirmRisky(keys)) return;

        setBusy(true);
        let failed = 0;
        for (const row of $selected.toArray()) {
            if (!(await runRow($(row)))) failed++;
        }
        setBusy(false);

        $('.sys-result').html(failed
            ? '<strong class="text-danger">' + failed + ' failed.</strong> Open the red output boxes to see why.'
            : '<strong class="text-success">All ' + keys.length + ' commands finished.</strong>');
    });

    updateCount();
});
</script>
@endpush
