@extends('backend.layouts.master')

@section('title')
    Dashboard-page
@endsection

@push('styles')
    <style>
        .catering-day {
            border-radius: 10px;
            overflow: hidden;
        }

        .catering-day.is-today {
            border-color: #28a745 !important;
            box-shadow: inset 0 0 0 1px #28a745;
            background: #f3fbf5;
        }

        .catering-day.is-past {
            opacity: .55;
        }

        .catering-event {
            display: block;
            width: 100%;
            max-width: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.3;
            text-align: center;
        }

        .catering-event-text {
            display: block;
            max-width: 100%;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        /* ===== Quick links (My Shifts / All Shifts) ===== */
        .dash-quick {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .dash-quick-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border: 1px solid #28a745;
            border-radius: 999px;
            background: #fff;
            color: #28a745;
            font-size: .9rem;
            font-weight: 600;
            line-height: 1.2;
            box-shadow: 0 2px 6px rgba(40, 167, 69, .10);
            transition: background .2s ease, color .2s ease, transform .2s ease, box-shadow .2s ease;
        }

        .dash-quick-btn .fa {
            font-size: 1rem;
        }

        .dash-quick-btn:hover,
        .dash-quick-btn:focus {
            background: #28a745;
            color: #fff;
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(40, 167, 69, .22);
        }

        .dash-quick-btn:focus-visible {
            outline: 0;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, .3);
        }

        @media (max-width: 575.98px) {
            .dash-quick-btn {
                flex: 1 1 0;
                justify-content: center;
            }
        }

        /* ===== Employee hours: "stat card" style (white card, tinted icon tile) ===== */
        .hours-panel {
            padding: 18px 20px;
            border-radius: 18px;
            background: #f3f7fa;
        }

        .hours-panel__head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }

        .hours-panel__title {
            margin: 0 0 4px;
            font-size: 1.35rem;
            font-weight: 800;
            color: #111827;
            letter-spacing: -.3px;
        }

        .hours-panel__sub {
            margin: 0;
            color: #6b7280;
            font-size: .98rem;
        }

        .hours-panel__meta {
            color: #6b7280;
            font-size: .85rem;
            font-weight: 600;
        }

        .top-workers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 12px;
        }

        .worker-card {
            display: flex;
            flex-direction: column;
            padding: 14px 14px 12px;
            border: 1px solid #e8edf2;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .04);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
            animation: workerIn .4s ease both;
            animation-delay: var(--delay);
        }

        .worker-card:hover {
            transform: translateY(-2px);
            border-color: #dbe3ea;
            box-shadow: 0 10px 24px rgba(16, 24, 40, .08);
        }

        @keyframes workerIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .worker-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 8px;
        }

        .worker-name {
            min-width: 0;
            padding-top: 2px;
            color: #4b5563;
            font-size: .85rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Tinted icon tile (screenshot er moto) */
        .worker-icon {
            flex: 0 0 34px;
            height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .9rem;
            font-weight: 700;
            background: var(--tile-bg, #eef2ff);
            color: var(--tile-fg, #4f6bed);
        }

        .tone-0 { --tile-bg: #eef2ff; --tile-fg: #4f6bed; }   /* blue */
        .tone-1 { --tile-bg: #f3eeff; --tile-fg: #7c4dff; }   /* purple */
        .tone-2 { --tile-bg: #e8f7ef; --tile-fg: #1f9d55; }   /* green */
        .tone-3 { --tile-bg: #e6f6fb; --tile-fg: #0e8fb8; }   /* teal */
        .tone-4 { --tile-bg: #fff1e6; --tile-fg: #e8590c; }   /* orange */
        .rank-1 { --tile-bg: #fff6d9; --tile-fg: #d89b00; }   /* gold */
        .rank-2 { --tile-bg: #eef1f4; --tile-fg: #7a8691; }   /* silver */
        .rank-3 { --tile-bg: #fbeee2; --tile-fg: #b8661f; }   /* bronze */
        .no-shifts { --tile-bg: #f3f4f6; --tile-fg: #9ca3af; }

        .worker-hours {
            color: #111827;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .worker-hours span {
            margin-left: 2px;
            color: #6b7280;
            font-size: .95rem;
            font-weight: 500;
        }

        .no-shifts .worker-hours { color: #9ca3af; }

        .worker-shifts {
            margin-top: 4px;
            color: #6b7280;
            font-size: .78rem;
        }

        .worker-shifts strong {
            color: var(--tile-fg);
            font-weight: 700;
        }

        .worker-bar {
            height: 4px;
            margin-top: 10px;
            border-radius: 999px;
            background: #eef1f4;
            overflow: hidden;
        }

        .worker-bar span {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: var(--tile-fg);
        }

        .top-workers-empty {
            padding: 16px;
            text-align: center;
            color: #6b7280;
        }

        /* Tablet / mobile: ek line e card, baam theke dane scroll */
        @media (max-width: 991.98px) {
            .hours-panel { padding: 18px 14px; }
            .hours-panel__title { font-size: 1.3rem; }

            .top-workers-grid {
                display: flex;
                flex-wrap: nowrap;
                gap: 12px;
                overflow-x: auto;
                padding: 2px 2px 10px;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
            }

            .worker-card {
                flex: 0 0 132px;
                padding: 12px 10px 10px;
                scroll-snap-align: start;
            }

            .worker-card:hover { transform: none; }
            .worker-icon { flex-basis: 30px; height: 30px; font-size: .8rem; }
            .worker-hours { font-size: 1.2rem; }
            .worker-hours span { font-size: .8rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            .worker-card {
                animation: none;
                transition: none;
            }
        }
    </style>
@endpush

@section('admin-content')
    <div class="main-content">

    @section('page-title', 'Dashboard')
    @section('breadcrumb-home_route', route('admin.dashboard'))
    @section('breadcrumb-home_title', 'Main Page')
    @section('breadcrumb-current', 'Home')

    <div class="main-content-inner">

        <!-- Quick links: My Shifts / All Shifts -->
        <div class="dash-quick mt-5">
            <a href="{{ route('shift.employee') }}" class="dash-quick-btn">
                <i class="fa fa-user-circle-o" aria-hidden="true"></i>
                <span>My Shifts</span>
            </a>
            <a href="{{ route('all.shifts') }}" class="dash-quick-btn">
                <i class="fa fa-calendar" aria-hidden="true"></i>
                <span>All Shifts</span>
            </a>
        </div>

        <!-- Employee hours (last month) Start -->
        <section class="hours-panel mt-3">
            <div class="hours-panel__head">
                <div>
                    <h3 class="hours-panel__title">Employee hours</h3>
                    <p class="hours-panel__sub">{{ $topWorkersMonth->format('F Y') }} · Shift hours of all employees, most hours first</p>
                </div>
                <span class="hours-panel__meta">
                    {{ rtrim(rtrim(number_format($topWorkers->sum('hours'), 1), '0'), '.') ?: 0 }} h total ·
                    {{ $topWorkers->sum('shifts') }} shifts
                </span>
            </div>

            @if ($topWorkers->isEmpty())
                <div class="top-workers-empty">No active employees.</div>
            @else
                <div class="top-workers-grid">
                    @foreach ($topWorkers as $worker)
                        @php
                            $tone = $worker['rank'] && $worker['rank'] <= 3
                                ? 'rank-' . $worker['rank']
                                : ($worker['rank'] ? 'tone-' . ($loop->index % 5) : 'no-shifts');
                        @endphp
                        <div class="worker-card {{ $tone }}" style="--delay: {{ min($loop->index, 12) * 50 }}ms">
                            <div class="worker-head">
                                <div class="worker-name" title="{{ $worker['name'] }}">{{ $worker['name'] }}</div>
                                <div class="worker-icon" aria-hidden="true">
                                    @if ($worker['rank'] && $worker['rank'] <= 3)
                                        <i class="fa fa-trophy"></i>
                                    @else
                                        {{ $worker['initial'] }}
                                    @endif
                                </div>
                            </div>

                            <div class="worker-hours">
                                {{ rtrim(rtrim(number_format($worker['hours'], 1), '0'), '.') ?: 0 }}<span>h</span>
                            </div>
                            <div class="worker-shifts">
                                {{ $worker['shifts'] }} {{ $worker['shifts'] === 1 ? 'shift' : 'shifts' }} last month
                                @if ($worker['rank'])
                                    · <strong>#{{ $worker['rank'] }}</strong>
                                @endif
                            </div>

                            <div class="worker-bar" role="img" aria-label="{{ $worker['percent'] }}% of top">
                                <span style="width: {{ $worker['percent'] }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
        <!-- Top workers End -->

        <!-- Catering Calendar Start -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0">Catering Calendar ({{ now()->format('F Y') }})</h4>
                    </div>
                    <div class="card-body">
                        @php
                            // Shudhu ei maser je tarikh e event ache, age er tarikh age
                            $monthStart = now()->startOfMonth();
                            $monthEnd = now()->endOfMonth();
                            $todayStr = now()->toDateString();
                            $eventDays = $events
                                ->filter(fn ($e) => filled($e->event_date) && filled($e->note))
                                ->filter(fn ($e) => \Carbon\Carbon::parse($e->event_date)->between($monthStart, $monthEnd))
                                ->groupBy(fn ($e) => \Carbon\Carbon::parse($e->event_date)->toDateString())
                                ->sortKeys();
                        @endphp

                        @if ($eventDays->isEmpty())
                            <div class="text-center text-muted py-3">No catering events this month.</div>
                        @else
                            <div class="row g-2 text-center">
                                @foreach ($eventDays as $day => $dayEvents)
                                    @php $date = \Carbon\Carbon::parse($day); @endphp
                                    <div class="col-6 col-sm-4 col-md-3 col-lg-2 border p-2 catering-day {{ $day === $todayStr ? 'is-today' : ($day < $todayStr ? 'is-past' : '') }}">
                                        <h6 class="fw-bold">
                                            {{ $date->format('d D') }}
                                            @if ($day === $todayStr)
                                                <span class="badge badge-success ml-1">Today</span>
                                            @endif
                                        </h6>
                                        @foreach ($dayEvents as $event)
                                            <div class="badge bg-info text-dark mt-2 catering-event">
                                                <span class="catering-event-text">{{ $event->note }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <!-- Catering Calendar End -->

        {{-- Dough Stats Cards (comment kora: dashboard e ar dekhabe na)
        <div class="sales-report-area mt-5 mb-5">
            <div class=" bg-success text-white">
                <h4 class="mb-0">Dough Stats</h4>
            </div>
            <div class="row g-3">
                @foreach ($weekDays as $dough)
                    <div class="col-12 col-sm-6 col-md-4">
                        <div class="single-report h-100 p-3 shadow-sm rounded"
                            style="border:2px solid rgb(204,229,245);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h4 class="mb-0">{{ $dough['dough_litter'] ?: '❌' }} L</h4>
                                <p class="mb-0">{{ $dough['day'] }}</p>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <h5>{{ $dough['dough_total_weight'] ?: '0' }} kg</h5>
                                <span>{{ $dough['dough_num_of_cajas'] ?: '0' }} cajas</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        Dough Stats End --}}



    </div>
</div>
@endsection
