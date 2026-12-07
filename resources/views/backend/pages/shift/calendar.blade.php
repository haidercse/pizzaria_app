@extends('backend.layouts.master')

@push('styles')
    <style>
        .week-overview-modal.branch-nusle .modal-header {
            background: #198754;
            color: #fff;
        }

        .week-overview-modal.branch-nusle .hours-summary {
            background: linear-gradient(135deg, #198754, #146c43);
        }

        .week-overview-modal.branch-nusle .shift-row {
            background: #d1e7dd;
        }

        .week-overview-modal.branch-andel .modal-header {
            background: #ffc107;
            color: #212529;
        }

        .week-overview-modal.branch-andel .hours-summary {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            color: #212529;
        }

        .week-overview-modal.branch-andel .shift-row {
            background: #fff3cd;
        }

        /* ===== Shift pattern: name hover tooltip + modal ===== */
        .emp-name {
            cursor: help;
            font-weight: 600;
            border-bottom: 1px dashed #94a3b8;
            transition: color .15s ease, border-color .15s ease;
        }

        .emp-name:hover,
        .emp-name:focus {
            outline: none;
            color: #198754;
            border-bottom-color: #198754;
        }

        .emp-pattern-tip {
            position: absolute;
            z-index: 1080;
            width: 250px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            color: #1f2937;
            font-size: .8rem;
            box-shadow: 0 12px 32px rgba(15, 23, 42, .16);
            opacity: 0;
            visibility: hidden;
            transform: translateY(4px);
            transition: opacity .16s ease, transform .16s ease, visibility .16s;
            pointer-events: none;
        }

        .emp-pattern-tip.is-visible {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .tip-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 8px;
        }

        .tip-head strong {
            font-size: .86rem;
        }

        .tip-head small,
        .tip-empty {
            color: #64748b;
        }

        .tip-row {
            margin-top: 7px;
        }

        .tip-row-label {
            display: flex;
            justify-content: space-between;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }

        .tip-bar,
        .pattern-bar {
            height: 6px;
            margin-top: 4px;
            border-radius: 999px;
            background: #eef2f6;
            overflow: hidden;
        }

        .tip-bar span,
        .pattern-bar span {
            display: block;
            height: 100%;
            border-radius: 999px;
        }

        .pattern-open-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border: 0;
            border-radius: 999px;
            background: linear-gradient(135deg, #198754, #0f766e);
            color: #fff;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(25, 135, 84, .25);
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .pattern-open-btn:hover,
        .pattern-open-btn:focus {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(25, 135, 84, .32);
        }

        .pattern-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .pattern-open-btn.pattern-open-current {
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            box-shadow: 0 4px 12px rgba(37, 99, 235, .25);
        }

        .pattern-open-btn.pattern-open-current:hover,
        .pattern-open-btn.pattern-open-current:focus {
            box-shadow: 0 6px 16px rgba(37, 99, 235, .32);
        }

        .pattern-open-btn.pattern-excel-btn {
            background: linear-gradient(135deg, #1d6f42, #107c41);
            box-shadow: 0 4px 12px rgba(16, 124, 65, .25);
        }

        .pattern-open-btn.pattern-excel-btn:hover,
        .pattern-open-btn.pattern-excel-btn:focus {
            color: #fff;
            text-decoration: none;
            box-shadow: 0 6px 16px rgba(16, 124, 65, .32);
        }

        .pattern-modal-header.is-current {
            background: linear-gradient(135deg, #2563eb, #4f46e5);
        }

        .pattern-open-month {
            opacity: .85;
            font-weight: 500;
        }

        .pattern-modal-dialog {
            max-width: 1100px;
            width: 95vw;
        }

        .pattern-modal-content {
            border: 0;
            border-radius: 16px;
            overflow: hidden;
        }

        .pattern-modal-header {
            background: linear-gradient(135deg, #198754, #0f766e);
            color: #fff;
            border-bottom: 0;
        }

        .pattern-modal-header .close {
            color: #fff;
            opacity: .85;
            text-shadow: none;
        }

        .pattern-subtitle {
            opacity: .85;
        }

        .pattern-modal-body {
            max-height: 72vh;
            overflow: auto;
            background: #f8fafc;
        }

        .pattern-table {
            width: 100%;
            min-width: 760px;
            border-collapse: separate;
            border-spacing: 0;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            font-size: .84rem;
        }

        .pattern-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            padding: 10px 8px;
            background: #f1f5f9;
            color: #475569;
            font-size: .74rem;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: .03em;
            white-space: nowrap;
            border-bottom: 1px solid #e2e8f0;
        }

        .pattern-table th:first-child,
        .pattern-table td:first-child {
            text-align: left;
            padding-left: 14px;
        }

        .pattern-shift-pill {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            text-transform: none;
            letter-spacing: 0;
            font-variant-numeric: tabular-nums;
        }

        .pattern-table td {
            padding: 9px 8px;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            transition: background-color .15s ease;
        }

        .pattern-table tbody tr:hover td {
            filter: brightness(.97);
        }

        .pattern-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .pattern-emp {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            white-space: nowrap;
        }

        .pattern-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .pattern-pct {
            display: block;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .pattern-count {
            display: block;
            font-size: .7rem;
            opacity: .75;
        }

        .pattern-zero {
            color: #cbd5e1;
        }

        .pattern-top {
            box-shadow: inset 0 0 0 2px rgba(15, 23, 42, .18);
            border-radius: 8px;
        }

        .pattern-total {
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .pattern-total small {
            display: block;
            font-weight: 500;
            color: #64748b;
        }

        .pattern-msg {
            padding: 40px 10px;
            text-align: center;
            color: #64748b;
        }

        @media (prefers-reduced-motion: reduce) {
            .emp-pattern-tip,
            .pattern-open-btn {
                transition: none;
            }
        }

        /* Start / End / Predefined Shift dropdown: smooth design */
        #shiftTable td {
            vertical-align: middle;
        }

        #shiftTable select.start-time,
        #shiftTable select.end-time,
        #shiftTable select.predefined-shift {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            width: 100%;
            min-width: 96px;
            height: 36px;
            padding: 6px 32px 6px 12px;
            border: 1px solid #d5dbe3;
            border-radius: 10px;
            background-color: #fff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='none' stroke='%2364748b' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round' d='M3 4.5l3 3 3-3'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 11px center;
            background-size: 12px;
            color: #1f2937;
            font-size: .875rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            line-height: 1.4;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease, transform .18s ease;
        }

        #shiftTable select.predefined-shift {
            min-width: 140px;
            font-weight: 500;
            color: #475569;
        }

        #shiftTable select.start-time:hover,
        #shiftTable select.end-time:hover,
        #shiftTable select.predefined-shift:hover {
            border-color: #94a3b8;
            box-shadow: 0 2px 6px rgba(15, 23, 42, .08);
        }

        #shiftTable select.start-time:focus,
        #shiftTable select.end-time:focus,
        #shiftTable select.predefined-shift:focus {
            outline: none;
            border-color: #198754;
            box-shadow: 0 0 0 3px rgba(25, 135, 84, .18);
        }

        /* Save hocche / save hoye geche feedback */
        #shiftTable tr.is-saving select.start-time,
        #shiftTable tr.is-saving select.end-time,
        #shiftTable tr.is-saving select.predefined-shift {
            background-color: #f8fafc;
            opacity: .75;
            cursor: progress;
        }

        #shiftTable tr.is-saved select.start-time,
        #shiftTable tr.is-saved select.end-time {
            animation: shiftSavedFlash 1.1s ease;
        }

        @keyframes shiftSavedFlash {
            0% {
                border-color: #198754;
                box-shadow: 0 0 0 4px rgba(25, 135, 84, .28);
                background-color: #ecfdf3;
            }

            100% {
                border-color: #d5dbe3;
                box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
                background-color: #fff;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #shiftTable select.start-time,
            #shiftTable select.end-time,
            #shiftTable select.predefined-shift {
                transition: none;
            }

            #shiftTable tr.is-saved select.start-time,
            #shiftTable tr.is-saved select.end-time {
                animation: none;
            }
        }

        /* Preferred time badge: unavailable = lal, baki = sobuj */
        #shiftTable td.pref-cell {
            vertical-align: middle;
            white-space: nowrap;
        }

        #shiftTable td.pref-unavailable-cell {
            background-color: #fff1f0 !important;
        }

        .pref-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-size: .8rem;
            font-weight: 600;
            line-height: 1.2;
            letter-spacing: .01em;
        }

        .pref-badge.pref-available {
            background: #dcfce7;
            border-color: #86efac;
            color: #166534;
        }

        .pref-badge.pref-unavailable {
            background: #fee2e2;
            border-color: #f87171;
            color: #b91c1c;
            text-transform: uppercase;
            font-size: .74rem;
            letter-spacing: .04em;
        }

        .pref-badge.pref-none {
            background: #f1f3f5;
            border-color: #dee2e6;
            color: #6c757d;
        }

        /* All Shifts page er "View schedule" modal er moto size */
        .schedule-modal-dialog {
            max-width: 1400px;
            width: 95vw;
        }

        .schedule-modal-content {
            height: 80vh;
        }

        .schedule-modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            padding: .6rem;
        }

        @media (max-width: 767.98px) {
            #weekModal .schedule-modal-dialog {
                height: 100%;
                margin: 0;
                max-width: none;
                width: 100%;
            }

            #weekModal .schedule-modal-content {
                border: 0;
                border-radius: 0;
                height: 100vh;
                height: 100dvh;
            }

            #weekModal .modal-header {
                flex: 0 0 auto;
                padding: .5rem .75rem;
            }

            #weekModal .schedule-modal-body {
                padding: .35rem;
            }
        }
    </style>
@endpush

@section('admin-content')

    <div class="container">
        <h3 class="mb-4">Shift Manager</h3>
        <div class="mb-3">
            <label for="monthFilter">Select Month:</label>
            <input type="month" id="monthFilter" class="form-control" value="{{ $selectedMonth }}">
            <input type="hidden" id="selectedMonth" value="{{ $selectedMonth }}">
            <div class="pattern-btn-group mt-2">
                <button type="button" class="btn btn-sm pattern-open-btn" data-period="last">
                    <i class="fa fa-pie-chart"></i>
                    Last month shift pattern
                    <span class="pattern-open-month">({{ \Carbon\Carbon::parse($selectedMonth . '-01')->subMonthNoOverflow()->format('M Y') }})</span>
                </button>
                <button type="button" class="btn btn-sm pattern-open-btn pattern-open-current" data-period="current">
                    <i class="fa fa-calendar-check-o"></i>
                    This month shift pattern
                    <span class="pattern-open-month">({{ \Carbon\Carbon::parse($selectedMonth . '-01')->format('M Y') }})</span>
                </button>
                <a href="{{ route('shift-manager.schedule-excel', ['month' => $selectedMonth]) }}"
                    class="btn btn-sm pattern-open-btn pattern-excel-btn" id="scheduleExcelBtn"
                    title="Every week of the selected month as its own Excel tab">
                    <i class="fa fa-file-excel-o"></i>
                    Download Excel
                    <span class="pattern-open-month" id="scheduleExcelMonth">({{ \Carbon\Carbon::parse($selectedMonth . '-01')->format('M Y') }})</span>
                </a>
            </div>
            <script>
                // Date picker e ja select ache sei mash er Excel download hobe
                document.getElementById('scheduleExcelBtn').addEventListener('click', function (e) {
                    var m = document.getElementById('monthFilter').value || document.getElementById('selectedMonth').value;
                    if (m) {
                        e.preventDefault();
                        window.location.href = "{{ route('shift-manager.schedule-excel') }}?month=" + encodeURIComponent(m);
                    }
                });
                document.getElementById('monthFilter').addEventListener('change', function () {
                    var p = (this.value || '').split('-');
                    if (p.length === 2) {
                        var names = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                        document.getElementById('scheduleExcelMonth').textContent = '(' + names[+p[1] - 1] + ' ' + p[0] + ')';
                    }
                });
            </script>
        </div>
        <div class="mb-3">
            <div id="weekButtons" class="d-flex flex-wrap gap-2"></div>
        </div>
        @php

            $startOfMonth = \Carbon\Carbon::parse($selectedMonth . '-01');
            $daysInMonth = $startOfMonth->daysInMonth;
        @endphp

        <div class="mb-3 date-badges-container">
            @for ($i = 0; $i < $daysInMonth; $i++)
                @php
                    $date = $startOfMonth->copy()->addDays($i);
                    $isSelected = $date->toDateString() == $selectedDate;
                @endphp
                <span class="badge {{ $isSelected ? 'bg-warning text-dark' : 'bg-secondary' }} date-badge rounded-pill"
                    style="cursor: pointer; padding: 8px 12px; margin: 2px; transition: all 0.3s; font-size: 14px; background: {{ $isSelected ? '#ffeb3b' : '#6c757d' }}; color: {{ $isSelected ? '#212529' : '#fff' }}"
                    data-date="{{ $date->toDateString() }}" onclick="loadShifts('{{ $date->toDateString() }}')">
                    {{ $date->format('d') }} <br>
                    <small>{{ $date->format('D') }}</small>
                </span>
            @endfor
        </div>


        {{-- Search Bar --}}
        <input type="text" id="searchUser" class="form-control mb-3" placeholder="Search user...">

        {{-- Table --}}
        <table class="table table-bordered table-striped" id="shiftTable" data-date="{{ $selectedDate }}">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Preferred Time</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Predefined Shift</th>
                    <th>Hours</th>
                    <th>Total Hours</th>
                    <th>Place</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $emp)
                    @php
                        $availability = $emp
                            ->availabilities()
                            ->where('date', $selectedDate) // je date select kora ache
                            ->first();
                    @endphp
                    <tr>
                        <td><span class="emp-name" tabindex="0" data-id="{{ $emp->id }}">{{ $emp->name }}</span></td>
                        @include('backend.pages.shift.partials.preferred-time', ['availability' => $availability])
                        <td>
                            <select name="start_time[]" class="form-select start-time" data-id="{{ $emp->id }}">
                                @for ($h = 0; $h < 24; $h++)
                                    @for ($m = 0; $m < 60; $m += 30)
                                        @php
                                            $time = sprintf('%02d:%02d', $h, $m);
                                            $dbStartTime = substr($availability?->start_time, 0, 5);
                                        @endphp
                                        <option value="{{ $time }}" {{ $dbStartTime == $time ? 'selected' : '' }}>
                                            {{ $time }}
                                        </option>
                                    @endfor
                                @endfor
                            </select>
                        </td>
                        <td>
                            <select name="end_time[]" class="form-select end-time" data-id="{{ $emp->id }}">
                                @for ($h = 0; $h < 24; $h++)
                                    @for ($m = 0; $m < 60; $m += 30)
                                        @php
                                            $time = sprintf('%02d:%02d', $h, $m);
                                            $dbEndTime = substr($availability?->end_time, 0, 5);
                                        @endphp
                                        <option value="{{ $time }}" {{ $dbEndTime == $time ? 'selected' : '' }}>
                                            {{ $time }}
                                        </option>
                                    @endfor
                                @endfor
                            </select>
                        </td>
                        <td>
                            <select class="form-select predefined-shift">
                                <option value="">Select Shift</option>
                                <option value="11:00-16:00">11:00 - 16:00</option>
                                <option value="15:00-22:00">15:00 - 22:00</option>
                                <option value="16:00-22:00">16:00 - 22:00</option>
                                <option value="11:00-22:00">11:00 - 22:00</option>
                                <option value="11:30-22:00">11:30 - 22:00</option>
                            </select>
                        </td>
                        <td class="hours">{{ $availability?->hours ?? 0 }}</td>
                        <td class="total-hours">{{ $emp->total_hours ?? 0 }}</td>
                        <td>
                            <select name="place" class="form-select place place-{{ $availability?->place ?? 'nusle' }}" required>

                                <option value="nusle" {{ $availability?->place == 'nusle' ? 'selected' : '' }}>Nusle
                                </option>
                                <option value="andel" {{ $availability?->place == 'andel' ? 'selected' : '' }}>Andel
                                </option>
                                <option value="event" {{ $availability?->place == 'event' ? 'selected' : '' }}>Event
                                </option>
                            </select>
                        </td>
                        <td>
                            <button style="display: none" class="btn btn-sm btn-success save-shift"
                                data-id="{{ $emp->id }}">Update</button>
                            <button class="btn btn-sm btn-danger delete-shift"
                                data-id="{{ $emp->id }}">Delete</button>

                            {{-- <button class="btn btn-sm btn-info view-shift" data-id="{{ $emp->id }}"
                                data-date="{{ $selectedDate }}">View</button> --}}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Modal --}}
    <div class="modal fade" id="shiftModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Shift Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="shiftModalBody">
                    <!-- Modal content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    {{-- Last month shift pattern (predefined shift onujayi %) --}}
    <div class="modal fade" id="patternModal" tabindex="-1" role="dialog" aria-labelledby="patternModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered pattern-modal-dialog" role="document">
            <div class="modal-content pattern-modal-content">
                <div class="modal-header pattern-modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="patternModalTitle">Shift pattern</h5>
                        <small class="pattern-subtitle">Koto % shift kon predefined time e hoyeche</small>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body pattern-modal-body">
                    <input type="text" id="patternSearch" class="form-control form-control-sm mb-3" placeholder="Search employee...">
                    <div id="patternModalContent"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Name hover tooltip --}}
    <div id="empPatternTip" class="emp-pattern-tip" role="tooltip" aria-hidden="true"></div>

    <div class="modal fade" id="weekModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered schedule-modal-dialog">
            <div class="modal-content week-overview-modal schedule-modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Weekly Overview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body schedule-modal-body">

                    <div class="mb-3 text-center">
                        <button class="btn btn-primary branch-btn" data-branch="">All locations</button>
                        <button class="btn btn-success branch-btn" data-branch="nusle">Nusle</button>
                        <button class="btn btn-warning branch-btn" data-branch="andel">Andel</button>
                        <button class="btn btn-info branch-btn" data-branch="event">Event</button>
                    </div>

                    <div id="weekOverviewContent">
                        <div class="text-center">Select branch...</div>
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <style>
        #shiftTable select.place {
            min-width: 120px;
            border-radius: 999px;
            border: 1.5px solid transparent;
            border-left-width: 6px;
            padding: .3rem 2rem .3rem .85rem;
            font-weight: 600;
            font-size: .875rem;
            letter-spacing: .2px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .06);
            transition: background-color .2s, border-color .2s, box-shadow .2s;
            cursor: pointer;
        }
        #shiftTable select.place:hover { box-shadow: 0 2px 6px rgba(0, 0, 0, .12); }
        #shiftTable select.place:focus { outline: none; }

        #shiftTable select.place.place-nusle {
            background-color: #fdecee; color: #b02a37; border-color: #f5c2c7; border-left-color: #dc3545;
        }
        #shiftTable select.place.place-nusle:focus { box-shadow: 0 0 0 .2rem rgba(220, 53, 69, .2); }

        #shiftTable select.place.place-andel {
            background-color: #fff8e1; color: #8a6100; border-color: #ffe69c; border-left-color: #ffc107;
        }
        #shiftTable select.place.place-andel:focus { box-shadow: 0 0 0 .2rem rgba(255, 193, 7, .25); }

        #shiftTable select.place.place-event {
            background-color: #e8f6fd; color: #1b6a8f; border-color: #b6e0f5; border-left-color: #5bc0eb;
        }
        #shiftTable select.place.place-event:focus { box-shadow: 0 0 0 .2rem rgba(91, 192, 235, .25); }

        #shiftTable select.place option {
            font-weight: 600;
            font-size: .9rem;
            padding: 6px 10px;
        }
        #shiftTable select.place option[value="nusle"] { background-color: #fdecee; color: #b02a37; }
        #shiftTable select.place option[value="andel"] { background-color: #fff3cd; color: #7a5600; }
        #shiftTable select.place option[value="event"] { background-color: #e3f4fc; color: #155d7e; }
        #shiftTable select.place option:checked { font-weight: 700; }
    </style>
    <script>
        $(document).ready(function() {

            // Place color (Nusle red, Andel yellow, Event light blue)
            $(document).on('change', '#shiftTable .place', function() {
                $(this).removeClass('place-nusle place-andel place-event').addClass('place-' + $(this).val());
            });

            // 🔥 IMPORTANT: moment.js check
            if (typeof moment === 'undefined') {
                console.error('Moment.js not loaded!');
            }

            let selectedMonth = $('#selectedMonth').val();
            generateWeekButtons(selectedMonth);

            // =============================
            // Load shifts for a specific date
            // =============================
            window.loadShifts = function(date) {
                $('.date-badge').removeClass('bg-warning text-dark').addClass('bg-secondary');
                $(`.date-badge[data-date="${date}"]`).removeClass('bg-secondary').addClass(
                    'bg-warning text-dark');

                $('#shiftTable').html(`
                <tbody>
                    <tr>
                        <td colspan="9" class="text-center">
                            <div class="spinner-border text-primary"></div>
                            Loading shifts...
                        </td>
                    </tr>
                </tbody>
            `);

                $.get("{{ url('shift-manager/ajax') }}/" + date, function(data) {
                    $('#shiftTable').replaceWith(data);
                    updateHours();
                    highlightAssignedRows();
                }).fail(function() {
                    $('#shiftTable').html(`
                    <tbody>
                        <tr>
                            <td colspan="9" class="text-center text-danger">Error loading shifts</td>
                        </tr>
                    </tbody>
                `);
                });
            };

            // =============================
            // Hours calculation (ALL rows)
            // =============================
            function updateHours() {
                $('#shiftTable tbody tr').each(function() {
                    updateHoursForRow($(this));
                });
            }

            // =============================
            // Single row hours calculation
            // =============================
            function updateHoursForRow(row) {
                let startTime = row.find('.start-time').val();
                let endTime = row.find('.end-time').val();
                let hoursCell = row.find('.hours');

                if (startTime && endTime) {
                    let [sh, sm] = startTime.split(':').map(Number);
                    let [eh, em] = endTime.split(':').map(Number);

                    let startMinutes = sh * 60 + sm;
                    let endMinutes = eh * 60 + em;

                    let diffMinutes = endMinutes - startMinutes;
                    if (diffMinutes < 0) diffMinutes += 24 * 60;

                    let hours = (diffMinutes / 60).toFixed(2);
                    hoursCell.text(hours);
                } else {
                    hoursCell.text('0');
                }
            }

            // =============================
            // Change trigger (auto save)
            // =============================
            $(document).on('change', '#shiftTable .start-time, #shiftTable .end-time, #shiftTable .place',
                function() {
                    let row = $(this).closest('tr');
                    updateHoursForRow(row);
                    row.find('.save-shift').trigger('click');
                });

            // =============================
            // Save shift
            // =============================
            $(document).on('click', '.save-shift', function() {
                let row = $(this).closest('tr');
                let employeeId = $(this).data('id');

                row.removeClass('is-saved').addClass('is-saving');

                $.ajax({
                    url: "{{ route('shift.save') }}",
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        employee_id: employeeId,
                        start_time: row.find('.start-time').val(),
                        end_time: row.find('.end-time').val(),
                        preferred_time: (row.find('.pref-cell').attr('data-preferred') || row.find('td:nth-child(2)').text()).trim(),
                        hours: row.find('.hours').text(),
                        date: row.closest('table').data('date'),
                        place: row.find('.place').val(),
                        selected_month: $('#selectedMonth').val()
                    },
                    success: function(res) {
                        if (res.success) {
                            row.find('.hours').text(res.hours);
                            // Mash er total (server theke, save er sathe sathe)
                            row.find('.total-hours').text(formatHours(res.total_hours));
                            row.find('.start-time').val(res.start_time);
                            row.find('.end-time').val(res.end_time);
                            row.find('.place').val(res.place)
                                .removeClass('place-nusle place-andel place-event')
                                .addClass('place-' + res.place);
                            highlightAssignedRows();

                            // chhoto sobuj flash: save hoye geche
                            void row[0].offsetWidth;
                            row.addClass('is-saved');
                            setTimeout(function() { row.removeClass('is-saved'); }, 1200);
                        }
                    },
                    complete: function() {
                        row.removeClass('is-saving');
                    }
                });
            });

            // 11.00 -> 11, 7.50 -> 7.5
            function formatHours(value) {
                const n = parseFloat(value);
                return Number.isFinite(n) ? String(Math.round(n * 100) / 100) : '0';
            }

            // =============================
            // Delete shift
            // =============================
            $(document).on('click', '.delete-shift', function() {
                if (!confirm("Are you sure?")) return;

                $.post("{{ route('shift.delete') }}", {
                    _token: "{{ csrf_token() }}",
                    employee_id: $(this).data('id'),
                    date: $('#shiftTable').data('date')
                }, function(res) {
                    if (res.success) {
                        alert(res.message);
                        loadShifts($('#shiftTable').data('date'));
                    }
                });
            });

            // =============================
            // Predefined shift
            // =============================
            $(document).on('change', '.predefined-shift', function() {
                let row = $(this).closest('tr');
                let value = $(this).val();

                if (value) {
                    let [start, end] = value.split('-');

                    row.find('.start-time').val(start);
                    row.find('.end-time').val(end);

                    updateHoursForRow(row);
                    row.find('.save-shift').trigger('click');
                }
            });

            // =============================
            // Search
            // =============================
            $('#searchUser').on('keyup', function() {
                let value = $(this).val().toLowerCase();
                $("#shiftTable tbody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // =============================
            // Month change
            // =============================
            $('#monthFilter').on('change', function() {
                let month = $(this).val();
                window.location.href = '{{ route('shift-manager.index') }}?month=' + month;
            });

            // =============================
            // Highlight rows
            // =============================
            function highlightAssignedRows() {
                $('#shiftTable tbody tr').each(function() {
                    let row = $(this);
                    let start = row.find('.start-time').val();
                    let end = row.find('.end-time').val();

                    if (start !== "00:00" || end !== "00:00") {
                        row.css('background-color', '#d4edda');
                    } else {
                        row.css('background-color', '');
                    }
                });
            }

            updateHours();
            highlightAssignedRows();

            // =============================
            // LAST MONTH SHIFT PATTERN (hover tooltip + modal)
            // Ek request e sob employee er data; mash onujayi browser e cache,
            // tai hover korle protibar server e jay na.
            // =============================
            const PATTERN_URL = @json(route('shift-manager.pattern'));
            // Prottek predefined shift er alada soft rong (hue)
            const PATTERN_HUES = {
                '11:00-16:00': 38,
                '15:00-22:00': 228,
                '16:00-22:00': 268,
                '11:00-22:00': 160,
                '11:30-22:00': 199,
                'Other': 215
            };
            const patternCache = {};

            function escHtml(s) {
                return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            }

            function shiftLabel(key) {
                return key === 'Other' ? 'Other' : key.replace('-', ' - ');
            }

            function hueOf(key) {
                return PATTERN_HUES[key] ?? 215;
            }

            // period: 'last' = ager mash (hover tooltip o eta), 'current' = date picker er mash
            function loadPattern(force, period) {
                period = period || 'last';
                const month = $('#selectedMonth').val();
                const key = month + ':' + period;
                if (force || !patternCache[key]) {
                    patternCache[key] = $.getJSON(PATTERN_URL, { month: month, period: period });
                    patternCache[key].fail(function() { delete patternCache[key]; });
                }
                return patternCache[key];
            }

            // ---- Hover tooltip ----
            const tip = $('#empPatternTip');
            let tipTarget = null;

            function positionTip(el) {
                const r = el.getBoundingClientRect();
                const tipW = tip.outerWidth();
                let left = r.left + window.scrollX;
                left = Math.min(left, window.scrollX + document.documentElement.clientWidth - tipW - 12);
                tip.css({ top: r.bottom + window.scrollY + 8, left: Math.max(12, left) });
            }

            function renderTip(emp, label) {
                let html = `<div class="tip-head"><strong>${escHtml(emp.name)}</strong><small>${escHtml(label)}</small></div>`;
                if (!emp.total) {
                    return html + '<div class="tip-empty">No shifts last month</div>';
                }
                html += `<small class="tip-empty">${emp.total} shifts · ${emp.hours} h</small>`;
                Object.keys(emp.counts)
                    .filter(k => emp.counts[k] > 0)
                    .sort((a, b) => emp.counts[b] - emp.counts[a])
                    .forEach(k => {
                        const p = emp.percents[k];
                        html += `<div class="tip-row">
                            <div class="tip-row-label"><span>${shiftLabel(k)}</span><span>${p}% <small class="text-muted">(${emp.counts[k]})</small></span></div>
                            <div class="tip-bar"><span style="width:${p}%;background:hsl(${hueOf(k)},70%,55%)"></span></div>
                        </div>`;
                    });
                return html;
            }

            function showTip(el) {
                tipTarget = el;
                const id = String($(el).data('id'));
                tip.html('<div class="tip-empty"><span class="spinner-border spinner-border-sm"></span> Loading...</div>');
                positionTip(el);
                tip.addClass('is-visible').attr('aria-hidden', 'false');

                loadPattern(false).done(function(res) {
                    if (tipTarget !== el) return;
                    const emp = res.employees.find(e => String(e.id) === id);
                    tip.html(emp ? renderTip(emp, res.label) : '<div class="tip-empty">No data</div>');
                    positionTip(el);
                }).fail(function() {
                    if (tipTarget === el) tip.html('<div class="tip-empty">Could not load data</div>');
                });
            }

            function hideTip() {
                tipTarget = null;
                tip.removeClass('is-visible').attr('aria-hidden', 'true');
            }

            $(document).on('mouseenter focus', '.emp-name', function() { showTip(this); });
            $(document).on('mouseleave blur', '.emp-name', hideTip);
            $(window).on('scroll resize', hideTip);

            // ---- Modal table ----
            function renderPatternTable(res) {
                const keys = res.shifts;
                let head = '<tr><th>Employee</th>';
                keys.forEach(k => {
                    const h = hueOf(k);
                    head += `<th><span class="pattern-shift-pill" style="background:hsl(${h},75%,93%);color:hsl(${h},55%,30%)">${shiftLabel(k)}</span></th>`;
                });
                head += '<th>Total</th><th>Most often</th></tr>';

                let body = '';
                res.employees.forEach(emp => {
                    const topKey = emp.total
                        ? keys.reduce((best, k) => (emp.counts[k] > emp.counts[best] ? k : best), keys[0])
                        : null;

                    body += `<tr data-name="${escHtml(emp.name.toLowerCase())}">
                        <td><div class="pattern-emp"><span class="pattern-dot" style="background:${escHtml(emp.color)}"></span>${escHtml(emp.name)}</div></td>`;

                    keys.forEach(k => {
                        const p = emp.percents[k];
                        const c = emp.counts[k];
                        const h = hueOf(k);
                        if (!c) {
                            body += '<td><span class="pattern-zero">–</span></td>';
                            return;
                        }
                        // Percent onujayi rong gara hoy (smooth)
                        const alpha = (0.12 + (p / 100) * 0.55).toFixed(2);
                        body += `<td style="background:hsla(${h},70%,55%,${alpha});color:hsl(${h},60%,${p >= 60 ? 18 : 25}%)">
                            <div class="${k === topKey ? 'pattern-top' : ''}">
                                <span class="pattern-pct">${p}%</span>
                                <span class="pattern-count">${c} shift${c > 1 ? 's' : ''}</span>
                            </div>
                        </td>`;
                    });

                    body += `<td class="pattern-total">${emp.total}<small>${emp.hours} h</small></td>`;
                    body += topKey
                        ? `<td><span class="pattern-shift-pill" style="background:hsl(${hueOf(topKey)},70%,45%);color:#fff">${shiftLabel(topKey)} (${emp.percents[topKey]}%)</span></td>`
                        : '<td><span class="pattern-zero">No shifts</span></td>';
                    body += '</tr>';
                });

                return `<div class="table-responsive"><table class="pattern-table"><thead>${head}</thead><tbody>${body}</tbody></table></div>`;
            }

            // Sudhu shift pattern button (data-period ache) modal khulbe; Download Excel shudhu download
            $('.pattern-open-btn[data-period]').on('click', function() {
                const period = $(this).data('period') === 'current' ? 'current' : 'last';

                $('#patternSearch').val('');
                $('.pattern-modal-header').toggleClass('is-current', period === 'current');
                $('#patternModalTitle').text(period === 'current' ? 'This month shift pattern' : 'Last month shift pattern');
                $('#patternModalContent').html('<div class="pattern-msg"><div class="spinner-border text-success" role="status"></div></div>');
                $('#patternModal').modal('show');

                // Modal khulle sob somoy fresh data
                loadPattern(true, period).done(function(res) {
                    $('#patternModalTitle').text((period === 'current' ? 'This month' : 'Last month') + ' shift pattern — ' + res.label);
                    $('#patternModalContent').html(res.employees.length
                        ? renderPatternTable(res)
                        : '<div class="pattern-msg">No active employees.</div>');
                }).fail(function() {
                    $('#patternModalContent').html('<div class="alert alert-danger mb-0">Could not load the shift pattern. Please try again.</div>');
                });
            });

            $('#patternSearch').on('input', function() {
                const q = $(this).val().toLowerCase().trim();
                $('#patternModalContent tbody tr').each(function() {
                    $(this).toggle(!q || String($(this).data('name')).indexOf(q) > -1);
                });
            });

            // =============================
            // WEEK BUTTON CLICK
            // =============================
            let selectedWeek = {
                start: null,
                end: null,
                number: null
            };

            $(document).on('click', '.week-btn', function() {
                selectedWeek.start = $(this).data('start');
                selectedWeek.end = $(this).data('end');
                selectedWeek.number = $(this).data('week-number');

                $('.week-overview-modal').removeClass('branch-nusle branch-andel');
                $('#weekModal .modal-title').text('Week ' + selectedWeek.number + ' Schedule');
                $('#weekOverviewContent').html('<div class="text-center">Select branch...</div>');
                $('#weekModal').modal('show');
            });

            // =============================
            // Branch click
            // =============================
            $(document).on('click', '.branch-btn', function() {

                if (!selectedWeek.start || !selectedWeek.end) {
                    alert('Please select a week first!');
                    return;
                }

                let branch = String($(this).data('branch') || '');
                let branchLabel = branch ? branch.charAt(0).toUpperCase() + branch.slice(1) : 'All Locations';
                $('.week-overview-modal')
                    .removeClass('branch-nusle branch-andel')
                    .addClass(branch ? 'branch-' + branch : '');
                $('#weekModal .modal-title').text(
                    branchLabel + ' Schedule — Week ' + selectedWeek.number + ' (' +
                    moment(selectedWeek.start).format('DD MMM') + ' - ' + moment(selectedWeek.end).format('DD MMM') + ')'
                );

                $('#weekOverviewContent').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>');

                // All Shifts page er "View schedule" er eki Excel-style view
                $.get("{{ route('shift.schedule') }}", {
                    start_date: selectedWeek.start,
                    place: branch
                }, function(res) {
                    $('#weekOverviewContent').html(res);
                }).fail(function() {
                    $('#weekOverviewContent').html('<div class="alert alert-danger mb-0">Could not load the schedule. Please try again.</div>');
                });
            });

        });

        // =============================
        // Generate week buttons
        // =============================
        function generateWeekButtons(month) {
            let start = moment(month + "-01").startOf('month');
            let end = moment(month + "-01").endOf('month');

            let container = $('#weekButtons');
            container.empty();

            // Mash er 1 tarikh je week e pore tar Monday theke shuru (ISO week: Monday - Sunday),
            // jate Sunday diye shuru howa mash er prothom din o kono week e pore
            let current = start.clone().startOf('isoWeek');

            let weekIndex = 1;

            while (current.isSameOrBefore(end, 'day')) {
                let weekStart = current.clone();
                let weekEnd = current.clone().add(6, 'days');

                let label = weekStart.format('DD MMM') + ' - ' + weekEnd.format('DD MMM');

                container.append(`
                <button class="btn btn-sm btn-primary week-btn"
                    data-start="${weekStart.format('YYYY-MM-DD')}"
                    data-end="${weekEnd.format('YYYY-MM-DD')}"
                    data-week-number="${weekIndex}">
                    Week ${weekIndex}<br>${label}
                </button>
            `);

                current.add(7, 'days');
                weekIndex++;
            }
        }
    </script>
@endpush
