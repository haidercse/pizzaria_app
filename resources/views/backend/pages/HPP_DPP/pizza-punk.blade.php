@extends('backend.layouts.master')

@section('title', 'Docházka - Pizza Punk')
@section('page-title', 'Docházka - Pizza Punk')
@section('breadcrumb-home_route', route('attendance.pizza-punk'))
@section('breadcrumb-home_title', 'Docházka')
@section('breadcrumb-current', 'Pizza Punk')

@section('admin-content')
<div class="main-content">

    <script>
        window.ATT_CONFIG = {
            restaurant: @json($restaurant),
            month: @json($monthParam),
            days: @json($days),
            users: @json($users),
            rules: @json($rules),
        };
    </script>

    <div class="att-toolbar">
        <div>
            <h5 class="mb-1">Mzdová rekapitulace za měsíc {{ $month }}/{{ $year }} {{ $config['title'] }}</h5>
            <small class="text-muted">Mash select korun, naam / ghonta edit korun, tarpor Excel download. Kichu DB te save hoy na (sudhu ei browser e mone rakhe).</small>
        </div>

        <div class="d-flex align-items-end" style="gap:8px">
            <div>
                <label for="attMonth" class="mb-1 small">Mash</label>
                <input type="month" id="attMonth" class="form-control form-control-sm" value="{{ $monthParam }}">
            </div>

            <button type="button" id="attClearMonth" class="btn btn-sm btn-outline-danger">Ei maser value muchun</button>

            <form id="attDownloadForm" method="POST" action="{{ route('attendance.download') }}" class="m-0">
                @csrf
                <input type="hidden" name="restaurant" value="{{ $restaurant }}">
                <input type="hidden" name="month" value="{{ $monthParam }}">
                <input type="hidden" name="payload" value="">
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="fa fa-file-excel-o"></i> Excel download
                </button>
            </form>
        </div>
    </div>

    @include('backend.pages.HPP_DPP.partials._sheet-editor', ['sheetKey' => 'hpp', 'sheetType' => 'hpp', 'sheetTitle' => 'HPP'])
    @include('backend.pages.HPP_DPP.partials._sheet-editor', ['sheetKey' => 'dpp', 'sheetType' => 'dpp', 'sheetTitle' => 'DPP P'])
</div>
@endsection
