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

        /* ===== Top hours (last month): theme card er style ===== */
        .top-workers-sub {
            opacity: .85;
        }

        .top-workers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 12px;
        }

        /* Ager mash e kono shift nei */
        .worker-card.no-shifts {
            background: #f8f9fa;
        }

        .worker-card.no-shifts .worker-avatar {
            background: #f1f3f5;
            color: #adb5bd;
            border-color: #dee2e6;
        }

        .worker-card.no-shifts .worker-hours {
            color: #adb5bd;
        }

        .worker-card {
            position: relative;
            padding: 16px 12px 14px;
            border: 1px solid #e3e6ea;
            border-radius: 10px;
            background: #fff;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
            animation: workerIn .45s ease both;
            animation-delay: var(--delay);
        }

        .worker-card:hover {
            transform: translateY(-3px);
            border-color: #28a745;
            box-shadow: 0 8px 20px rgba(40, 167, 69, .14);
        }

        .worker-card.rank-1 {
            border-color: #28a745;
        }

        @keyframes workerIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .worker-rank {
            position: absolute;
            top: 8px;
            left: 8px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f1f3f5;
            color: #495057;
            font-size: .72rem;
            font-weight: 700;
        }

        /* Trophy icon er rong: sona / rupa / bronze */
        .rank-1 .worker-rank .fa { color: #f0b400; }
        .rank-2 .worker-rank .fa { color: #9aa3ad; }
        .rank-3 .worker-rank .fa { color: #c8792b; }

        .worker-avatar {
            width: 48px;
            height: 48px;
            margin: 8px auto 8px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9f7ef;
            color: #28a745;
            font-size: 1.2rem;
            font-weight: 700;
            border: 2px solid #28a745;
        }

        .rank-1 .worker-avatar {
            background: #28a745;
            color: #fff;
        }

        .worker-name {
            font-weight: 600;
            color: #343a40;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .worker-hours {
            margin-top: 4px;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.1;
            color: #212529;
            font-variant-numeric: tabular-nums;
        }

        .worker-hours span {
            margin-left: 2px;
            font-size: .85rem;
            font-weight: 600;
            color: #6c757d;
        }

        .worker-shifts {
            font-size: .78rem;
            color: #6c757d;
        }

        .worker-bar {
            height: 5px;
            margin-top: 10px;
            border-radius: 999px;
            background: #e9ecef;
            overflow: hidden;
        }

        .worker-bar span {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: #28a745;
        }

        .top-workers-empty {
            padding: 16px;
            text-align: center;
            color: #6c757d;
        }

        /* Tablet / mobile: ek line e choto card, baam theke dane scroll */
        @media (max-width: 991.98px) {
            .top-workers-grid {
                display: flex;
                flex-wrap: nowrap;
                gap: 10px;
                overflow-x: auto;
                padding: 2px 2px 8px;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
            }

            .worker-card {
                flex: 0 0 132px;
                padding: 12px 8px 10px;
                scroll-snap-align: start;
            }

            .worker-card:hover {
                transform: none;
            }

            .worker-avatar {
                width: 38px;
                height: 38px;
                margin: 10px auto 6px;
                font-size: 1rem;
            }

            .worker-hours {
                font-size: 1.2rem;
            }

            .worker-rank {
                top: 6px;
                left: 6px;
                padding: 1px 6px;
                font-size: .66rem;
            }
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

        <!-- Top workers (last month) Start -->
        <div class="card shadow-sm top-workers mt-5">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="fa fa-trophy"></i> Employee Hours ({{ $topWorkersMonth->format('F Y') }})</h4>
                <small class="top-workers-sub">Shift hours of all employees last month, most hours first</small>
            </div>
            <div class="card-body">
            @if ($topWorkers->isEmpty())
                <div class="top-workers-empty">No active employees.</div>
            @else
                <div class="top-workers-grid">
                    @foreach ($topWorkers as $worker)
                        <div class="worker-card {{ $worker['rank'] ? 'rank-' . $worker['rank'] : 'no-shifts' }}" style="--delay: {{ min($loop->index, 12) * 50 }}ms">
                            @if ($worker['rank'])
                                <div class="worker-rank">
                                    @if ($worker['rank'] <= 3)
                                        <i class="fa fa-trophy" aria-hidden="true"></i>
                                    @endif
                                    #{{ $worker['rank'] }}
                                </div>
                            @endif

                            <div class="worker-avatar" aria-hidden="true">{{ $worker['initial'] }}</div>
                            <div class="worker-name" title="{{ $worker['name'] }}">{{ $worker['name'] }}</div>

                            <div class="worker-hours">
                                {{ rtrim(rtrim(number_format($worker['hours'], 1), '0'), '.') }}<span>h</span>
                            </div>
                            <div class="worker-shifts">{{ $worker['shifts'] }} {{ $worker['shifts'] === 1 ? 'shift' : 'shifts' }}</div>

                            <div class="worker-bar" role="img" aria-label="{{ $worker['percent'] }}% of top">
                                <span style="width: {{ $worker['percent'] }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            </div>
        </div>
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
