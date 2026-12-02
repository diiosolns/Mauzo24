@extends('layouts.business')
@php use App\Support\Prefs; @endphp
@section('title', $title)
@section('breadcrumbs')<li class="breadcrumb-item"><a href="{{ $back[0] }}">{{ $back[1] }}</a></li>@endsection
@section('subtitle', __('Add many records at once from a spreadsheet: download the template, fill it in (Excel, Google Sheets or LibreOffice), save it as CSV and upload it.'))
@section('actions')<a href="{{ $back[0] }}" class="btn btn-light btn-sm"><em class="icon ni ni-arrow-left"></em><span>{{ $back[1] }}</span></a>@endsection

@section('content')
@php
    $labels = [
        'products' => __('products'), 'new_categories' => __('new categories'), 'stock_value' => __('opening stock value'),
        'sales' => __('sales'), 'purchases' => __('purchases'), 'lines' => __('lines'), 'total' => __('total amount'),
        'new_customers' => __('new customers'), 'new_suppliers' => __('new suppliers'), 'held_for_approval' => __('held for approval'),
    ];
@endphp

@if ($result)
    @if ($result['ok'] && ! $result['dry_run'])
        <div class="alert alert-success d-flex gap-2"><em class="icon ni ni-check-circle fs-4"></em><div>
            <b>{{ __('Import complete: :v1', ['v1' => $result['file']]) }}</b>
            <div>@foreach ($result['summary'] as $k => $v)<span class="me-3">{{ in_array($k, ['total', 'stock_value'], true) ? Prefs::number($v) : Prefs::number($v) }} {{ $labels[$k] ?? $k }}</span>@endforeach</div>
            @if (($result['summary']['held_for_approval'] ?? 0) > 0)<div class="small mt-1">{{ __('Some sales need a manager\'s approval before they are posted (Sales → Approvals).') }}</div>@endif
        </div></div>
    @elseif ($result['ok'])
        <div class="alert alert-info d-flex gap-2"><em class="icon ni ni-info fs-4"></em><div>
            <b>{{ __('The file is ready to import: :v1', ['v1' => $result['file']]) }}</b>
            <div>@foreach ($result['summary'] as $k => $v)<span class="me-3">{{ Prefs::number($v) }} {{ $labels[$k] ?? $k }}</span>@endforeach</div>
            <div class="small mt-1">{{ __('Nothing has been saved yet. Choose the same file again and press Import.') }}</div>
        </div></div>
    @else
        <div class="alert alert-danger"><b>{{ __('Nothing was imported. Correct these problems in the file and upload it again:') }}</b> <span class="small">({{ $result['file'] }})</span></div>
        <div class="card mb-3"><div class="table-responsive" style="max-height:340px"><table class="table table-sm mb-0">
            <thead class="table-light"><tr><th style="width:90px">{{ __('Line') }}</th><th>{{ __('Problem') }}</th></tr></thead>
            <tbody>@foreach (array_slice($result['errors'], 0, 200) as $e)<tr><td>{{ $e['line'] ?? '—' }}</td><td>{{ $e['message'] }}</td></tr>@endforeach</tbody>
        </table></div>
        @if (count($result['errors']) > 200)<div class="card-body small text-soft">{{ __('…and :v1 more.', ['v1' => count($result['errors']) - 200]) }}</div>@endif
        </div>
    @endif
@endif

<div class="row g-gs">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h6 class="mb-3"><span class="badge rounded-pill text-bg-primary me-1">1</span> {{ __('Download the template') }}</h6>
            <a href="{{ route('imports.template', $type) }}" class="btn btn-light w-100 mb-4"><em class="icon ni ni-download"></em><span>{{ __('Download CSV template') }}</span></a>

            <h6 class="mb-2"><span class="badge rounded-pill text-bg-primary me-1">2</span> {{ __('Fill it in') }}</h6>
            <ul class="small text-soft ps-3 mb-4">
                <li>{{ __('One row per :v1. Keep the first row (the column names).', ['v1' => $type === 'products' ? __('product') : __('product line')]) }}</li>
                @if ($type !== 'products')<li>{{ __('Rows with the same reference become one :v1 with several lines.', ['v1' => $type === 'sales' ? __('sale') : __('purchase')]) }}</li>@endif
                <li>{{ __('Rows starting with # are ignored: replace the example row with your data.') }}</li>
                <li>{{ __('Save as "CSV (comma delimited)". Up to :v1 rows and :v2 MB per file.', ['v1' => number_format(\App\Services\Imports\CsvImport::MAX_ROWS), 'v2' => \App\Services\Imports\CsvImport::MAX_KB / 1024]) }}</li>
            </ul>

            <h6 class="mb-2"><span class="badge rounded-pill text-bg-primary me-1">3</span> {{ __('Upload') }}</h6>
            <form method="POST" action="{{ route('imports.run', $type) }}" enctype="multipart/form-data">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv" class="form-control mb-2 @error('file') is-invalid @enderror" required>
                @error('file')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                <div class="d-flex gap-2">
                    <button name="action" value="check" class="btn btn-light flex-grow-1"><em class="icon ni ni-check-circle"></em><span>{{ __('Check file') }}</span></button>
                    <button name="action" value="import" class="btn btn-primary flex-grow-1"><em class="icon ni ni-upload"></em><span>{{ __('Import') }}</span></button>
                </div>
                <p class="form-note mt-2 mb-0">{{ __('Every row is checked first. If any row has a problem nothing is saved, so you can fix the file and try again.') }}</p>
            </form>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0">{{ __('Columns') }}</h6></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>{{ __('Column') }}</th><th>{{ __('Meaning') }}</th><th>{{ __('Example') }}</th></tr></thead>
                <tbody>
                @foreach ($columns as $key => [$label, $required, $help, $example])
                    <tr>
                        <td class="text-nowrap"><code>{{ $key }}</code>@if ($required) <span class="text-danger" title="{{ __('Required') }}">*</span>@endif</td>
                        <td><span class="fw-medium">{{ __($label) }}</span>@if ($help)<div class="small text-soft">{{ __($help) }}</div>@endif</td>
                        <td class="small">{{ $example }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="card-body small text-soft"><span class="text-danger">*</span> {{ __('Required') }}</div>
        </div>
    </div>
</div>
@endsection
