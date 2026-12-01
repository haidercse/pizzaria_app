@extends('backend.layouts.master')
@section('title', 'Catering Events')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <style>
        .flatpickr-input.form-control[readonly] { background-color: #fff; cursor: pointer; }
    </style>
@endpush

@section('admin-content')
    <div class="container my-4">
        <h3 class="mb-4 text-success fw-bold text-center">Catering Events</h3>

        <!-- Form -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">Add New Event(s)</div>
            <div class="card-body">
                <form id="eventForm">
                    @csrf
                    <input type="hidden" id="event_id" name="event_id">

                    <div id="eventInputs">
                        <div class="row mb-2 eventRow">
                            <div class="col-md-4">
                                <label>Date</label>
                                <input type="text" name="event_date[]" class="form-control event-date"
                                    placeholder="DD/MM/YYYY" required>
                            </div>
                            <div class="col-md-6">
                                <label>Note</label>
                                <input type="text" name="note[]" class="form-control" placeholder="Event details"
                                    required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="button" class="btn btn-danger removeRow w-100">Remove</button>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="addRow" class="btn btn-info btn-sm mb-3">+ Add More</button>
                    <button type="submit" class="btn btn-success w-100">Save All</button>
                </form>
            </div>
        </div>

        <!-- Search -->
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <input type="text" id="searchDate" class="form-control" placeholder="Search by date (DD/MM/YYYY)">
            </div>
        </div>

        <!-- Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">Events List</div>
            <div class="card-body">
                <table class="table table-bordered text-center" id="eventsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th>Note</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($events as $event)
                            @php $ymd = \Carbon\Carbon::parse($event->event_date)->format('Y-m-d'); @endphp
                            <tr id="row-{{ $event->id }}" data-date="{{ $ymd }}">
                                <td>{{ \Carbon\Carbon::parse($event->event_date)->format('d/m/Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($event->event_date)->format('l') }}</td>
                                <td>{{ $event->note }}</td>
                                <td>
                                    <button class="btn btn-warning btn-sm editBtn" data-id="{{ $event->id }}"
                                        data-date="{{ $ymd }}" data-note="{{ $event->note }}">Edit</button>
                                    <button class="btn btn-danger btn-sm deleteBtn"
                                        data-id="{{ $event->id }}">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script>
        $(document).ready(function() {

            // Date picker: shows DD/MM/YYYY, sends YYYY-MM-DD to server
            const pickerOptions = {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true,
                locale: { firstDayOfWeek: 1 }
            };

            function initDatePickers(scope) {
                $(scope || document).find('input.event-date').each(function() {
                    if (!this._flatpickr) flatpickr(this, pickerOptions);
                });
            }

            function rowHtml(withLabels, date = '', note = '') {
                return `
            <div class="row mb-2 eventRow">
                <div class="col-md-4">
                    ${withLabels ? '<label>Date</label>' : ''}
                    <input type="text" name="event_date[]" class="form-control event-date" placeholder="DD/MM/YYYY" value="${date}" required>
                </div>
                <div class="col-md-6">
                    ${withLabels ? '<label>Note</label>' : ''}
                    <input type="text" name="note[]" class="form-control" placeholder="Event details" value="${note}" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger removeRow w-100">Remove</button>
                </div>
            </div>`;
            }

            // YYYY-MM-DD -> DD/MM/YYYY
            function toDmy(ymd) {
                let [y, m, d] = String(ymd).substring(0, 10).split('-');
                return `${d}/${m}/${y}`;
            }

            initDatePickers();

            // Add More Rows
            $('#addRow').on('click', function() {
                let row = $(rowHtml(false));
                $('#eventInputs').append(row);
                initDatePickers(row);
            });

            // Remove Row
            $(document).on('click', '.removeRow', function() {
                $(this).closest('.eventRow').remove();
            });

            // Store or Update Multiple Events
            $('#eventForm').on('submit', function(e) {
                e.preventDefault();

                let id = $('#event_id').val();
                let url = id ? '/admin/events/' + id : '/admin/events';

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: $(this).serialize() + (id ? '&_method=PUT' : ''),
                    success: function(res) {
                        if (res.success) {
                            alert(res.message);

                            if (id) {
                                // update row
                                let e = res.event;
                                let ymd = String(e.event_date).substring(0, 10);
                                let row = `
                <tr id="row-${e.id}" data-date="${ymd}">
                    <td>${toDmy(ymd)}</td>
                    <td>${e.day}</td>
                    <td>${e.note}</td>
                    <td>
                        <button class="btn btn-warning btn-sm editBtn"
                            data-id="${e.id}"
                            data-date="${ymd}"
                            data-note="${e.note}">Edit</button>
                        <button class="btn btn-danger btn-sm deleteBtn" data-id="${e.id}">Delete</button>
                    </td>
                </tr>`;
                                $('#row-' + e.id).replaceWith(row);
                            } else {
                                // for store, reload page
                                location.reload();
                            }

                            $('#event_id').val('');
                            $('#eventInputs').html(rowHtml(true));
                            initDatePickers('#eventInputs');
                        } else if (res.message) {
                            alert(res.message);
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            alert(Object.values(xhr.responseJSON.errors).flat().join("\n"));
                        }
                    }
                });

            });

            // Edit
            $(document).on('click', '.editBtn', function() {
                let id = $(this).data('id');
                let date = String($(this).data('date')).substring(0, 10);
                let note = $(this).data('note');

                $('#event_id').val(id);
                $('#eventInputs').html(rowHtml(true, date, note));
                initDatePickers('#eventInputs');
            });

            // Delete
            $(document).on('click', '.deleteBtn', function() {
                if (confirm('Are you sure to delete?')) {
                    let id = $(this).data('id');
                    $.ajax({
                        url: '/admin/events/' + id,
                        method: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(res) {
                            if (res.success) {
                                alert(res.message);
                                $('#row-' + id).remove();
                            }
                        }
                    });

                }
            });

            // Search by date (DD/MM/YYYY)
            flatpickr('#searchDate', {
                dateFormat: 'd/m/Y',
                allowInput: true,
                locale: { firstDayOfWeek: 1 },
                onChange: function(selected, dateStr) { filterByDate(dateStr); }
            });
            $('#searchDate').on('keyup', function() { filterByDate($(this).val()); });

            function filterByDate(val) {
                val = (val || '').trim();
                $("#eventsTable tbody tr").each(function() {
                    $(this).toggle($(this).find("td:first").text().indexOf(val) > -1);
                });
            }

        });
    </script>
@endpush
