{{-- Shared A4 print page: @include with $title, $docTitle, $content (section 'sheet') --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('print-title')</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <style>
        body { background: #eef1f5; font-size: 13px; color: #1d2533; }
        .sheet { background: #fff; max-width: 210mm; margin: 1rem auto; padding: 14mm 14mm 16mm; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        .doc-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; border-bottom: 3px solid #c9a227; padding-bottom: .6rem; margin-bottom: 1rem; }
        .doc-head .name { font-size: 1.25rem; font-weight: 700; color: #0f2a4a; }
        .doc-title { text-align: center; font-size: 1.15rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #0f2a4a; margin: .4rem 0 1rem; }
        table.lines { width: 100%; border-collapse: collapse; }
        table.lines th, table.lines td { border: 1px solid #ccd3dd; padding: 5px 8px; }
        table.lines th { background: #0f2a4a; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        table.lines tfoot td { font-weight: 700; background: #f1f3f6; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kv { display: grid; grid-template-columns: 150px 1fr; gap: .2rem .8rem; }
        .kv dt { color: #6b7686; font-weight: 500; } .kv dd { margin: 0; font-weight: 600; }
        .sign { display: flex; justify-content: space-between; gap: 2rem; margin-top: 3.5rem; }
        .sign div { flex: 1; border-top: 1px solid #444; padding-top: .3rem; text-align: center; font-size: .85rem; }
        .stamp { display: inline-block; border: 3px solid; border-radius: 8px; padding: .2rem .8rem; font-weight: 800; font-size: 1.1rem; transform: rotate(-8deg); letter-spacing: .08em; }
        .terms ol, .terms ul { padding-left: 1.3rem; } .terms p { margin-bottom: .5rem; }
        @page { size: A4; margin: 10mm; }
        @media print { body { background: #fff; } .no-print { display: none !important; } .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; } }
    </style>
</head>
<body>
<div class="text-center mt-3 no-print">
    <button onclick="window.print()" class="btn btn-primary">{{ __('Print / Save as PDF') }}</button>
    <button onclick="window.close()" class="btn btn-light">{{ __('Close') }}</button>
</div>
<div class="sheet">
    <div class="doc-head">
        <div class="d-flex align-items-center gap-2">
            @if(setting('company_logo'))<img src="{{ asset('uploads/' . setting('company_logo')) }}" style="height:48px" alt="">@endif
            <div><div class="name">{{ setting('company_name') }}</div><div class="text-muted small">{{ setting('company_address') }}</div><div class="text-muted small">{{ setting('company_phone') }} {{ setting('company_email') }}</div></div>
        </div>
        <div class="text-end small">@yield('head-right')</div>
    </div>
    @yield('sheet')
    <div class="text-muted small mt-4 pt-2 border-top d-flex justify-content-between"><span>{{ __('Printed') }}: {{ dt(now(), true) }} · {{ auth()->user()->name }}</span><span>{{ setting('company_name') }}</span></div>
</div>
</body>
</html>
