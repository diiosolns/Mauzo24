<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Barcode labels') }} · {{ __('Mauzo24') }}</title>
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <style>
        /* Labels always print black on white, whatever theme the app uses. */
        html, body { background: #fff; color: #000; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; }
        .toolbar { position: sticky; top: 0; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 12px 16px; background: #f5f6fa; border-bottom: 1px solid #e1e3ea; }
        .toolbar h1 { font-size: 16px; margin: 0; }
        .toolbar .muted { color: #555; font-size: 13px; }
        .toolbar a, .toolbar button { font: 600 14px Arial, sans-serif; border-radius: 8px; padding: 8px 14px; border: 1px solid #c9ccd8; background: #fff; color: #222; text-decoration: none; cursor: pointer; }
        .toolbar button.primary { background: #5f38f9; border-color: #5f38f9; color: #fff; }
        .label-sheet { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; padding: 10px; }
        @media (max-width: 760px) { .label-sheet { grid-template-columns: repeat(2, 1fr); } }
        .label { padding: 5px; text-align: left; page-break-inside: avoid; break-inside: avoid; }
        .label .bars { height: 40px; display: flex; align-items: flex-end; }
        .label .bars svg { display: block; height: 40px; width: auto; max-width: 100%; }
        .label .missing { height: 40px; display: flex; align-items: center; font-size: 10px; color: #666; border: 1px dashed #bbb; padding: 0 8px; }
        .barcode-text { font-size: 9px; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .empty { padding: 40px 16px; text-align: center; color: #555; }
        @media print {
            .toolbar { display: none; }
            body { margin: 0; }
            .label-sheet { grid-template-columns: repeat(4, 1fr); }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <h1>{{ __('Barcode labels') }}</h1>
            <span class="muted">{{ trans_choice('{0} No products|{1} 1 product|[2,*] :count products', $labels->count(), ['count' => number_format($labels->count())]) }}</span>
        </div>
        <div>
            <a href="{{ route('product.index') }}">{{ __('Back to products') }}</a>
            <button type="button" class="primary" onclick="window.print()">{{ __('Print') }}</button>
        </div>
    </div>

    @if ($labels->isEmpty())
        <p class="empty">{{ __('There are no active products to print labels for.') }}</p>
    @else
        <div class="label-sheet">
            @foreach ($labels as $label)
                <div class="label">
                    @if ($label['svg'])
                        <div class="bars" role="img" aria-label="{{ __('Barcode') }} {{ $label['code'] }}">{!! $label['svg'] !!}</div>
                    @else
                        <div class="missing">{{ $label['code'] === '' ? __('No barcode') : __('Barcode cannot be printed') }}</div>
                    @endif
                    <div class="barcode-text">{{ $label['code'] }}{{ $label['code'] !== '' ? ' - ' : '' }}{{ \Illuminate\Support\Str::limit($label['name'], 25) }}</div>
                </div>
            @endforeach
        </div>
    @endif
</body>
</html>
