<table class="table table-bordered table-striped" id="shiftTable" data-date="{{ $selectedDate }}">
    <thead>
        <tr>
            <th>Name</th>
            <th>Preferred Time</th>
            <th>Start</th>
            <th>End</th>
            <th>Predefined Shift</th>
            <th>Employee Availability (Start to End)</th>
            <th>Hours</th>
            <th>Total Hours</th>
            <th>Place</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($users as $emp)
            @php
                $shift = \App\Models\ShiftAssignment::where('employee_id', $emp->id)
                    ->where('date', $selectedDate)
                    ->first();
                $availability = \App\Models\EmployeeAvailability::where('employee_id', $emp->id)
                    ->where('date', $selectedDate)
                    ->first();
            @endphp
            <tr>
                <td>{{ $emp->name }}</td>
                <td>{{ $availability?->preferred_time ?? 'N/A' }}</td>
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
                <td class="assigned-time">
                    @if ($availability)
                        {{ $availability->user_start_time }} - {{ $availability->user_end_time }}
                    @else
                        00:00 - N/A
                    @endif
                </td>
                <td class="hours">0</td>
                <td class="total_hours">{{ $emp->total_hours }}</td>
                <td>
                    <select name="place" class="form-select place place-{{ $availability?->place ?? 'nusle' }}" required>
                        <option value="nusle" {{ $availability?->place == 'nusle' ? 'selected' : '' }}>Nusle</option>
                        <option value="andel" {{ $availability?->place == 'andel' ? 'selected' : '' }}>Andel</option>
                        <option value="event" {{ $availability?->place == 'event' ? 'selected' : '' }}>Event</option>
                    </select>
                </td>
                <td>
                    <button style="display:none " class="btn btn-sm btn-success save-shift"
                        data-id="{{ $emp->id }}">Update</button>
                    <button class="btn btn-sm btn-danger delete-shift" data-id="{{ $emp->id }}"
                        data-date="{{ $selectedDate }}">Delete</button>
                    {{-- <button class="btn btn-sm btn-info view-shift" data-id="{{ $emp->id }}"
                        data-date="{{ $selectedDate }}">View</button> --}}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
<script>
    $(document).ready(function() {
        function highlightAssignedRows() {
            $('#shiftTable tbody tr').each(function() {
                let row = $(this);
                let start = row.find('.start-time').val();
                let end = row.find('.end-time').val();

                if (start !== "00:00" || end !== "00:00") {
                    row.css('background-color', '#d4edda'); // Light green
                } else {
                    row.css('background-color', ''); // Normal
                }
            });
        }
        highlightAssignedRows();
    })
</script>
