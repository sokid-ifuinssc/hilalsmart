<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — SMK Plus Al Hilal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', -apple-system, Roboto, sans-serif; margin: 0; padding: 20px; background: #f8fafc; color: #111827; }
        .container { max-width: 900px; margin: 0 auto; background: #fff; padding: 25px 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,.06); }
        .toolbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #e5e7eb; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; border: 1px solid transparent; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-outline { background: #fff; color: #374151; border-color: #d1d5db; }
        .kop { display: flex; align-items: center; justify-content: space-between; gap: 15px; border-bottom: 3px double #1e3a8a; padding-bottom: 12px; margin-bottom: 15px; }
        .kop img { width: 55px; height: 55px; object-fit: contain; }
        .kop-text { text-align: center; flex: 1; }
        .kop-text .inst { font-size: 18px; font-weight: 800; color: #1e3a8a; text-transform: uppercase; }
        .kop-text .sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .doc-title { text-align: center; margin: 15px 0 18px; }
        .doc-title h2 { margin: 0; font-size: 16px; font-weight: 800; letter-spacing: .03em; }
        .doc-title .meta { font-size: 13px; color: #4b5563; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #374151; padding: 7px 10px; vertical-align: middle; }
        th { background: #f3f4f6; font-weight: 700; text-align: center; }
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .sign-row { display: flex; justify-content: space-between; margin-top: 28px; page-break-inside: avoid; font-size: 13px; }
        .sign-box { text-align: center; min-width: 200px; }
        .sign-space { height: 60px; }
        .sign-line { border-top: 1px solid #111827; font-weight: 700; padding-top: 4px; }
        .noborder td { border: none; padding: 3px 6px; }
        @media print {
            body { background: #fff; padding: 0; }
            .container { box-shadow: none; padding: 0; max-width: 100%; }
            .toolbar { display: none; }
            @page { margin: 10mm 12mm; size: 215mm 330mm portrait; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="toolbar">
        <div style="font-weight: 700; font-size: 15px; color: #1e3a8a;">@yield('toolbar-title')</div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-primary" onclick="window.print()"><i class="ri-printer-line"></i> Cetak</button>
            @if(auth()->check() && auth()->user()->isAdmin() && \Illuminate\Support\Facades\Route::has('admin.cetak-dokumen.index'))
                <a href="{{ route('admin.cetak-dokumen.index') }}" class="btn btn-outline"><i class="ri-arrow-left-line"></i> Cetak Dokumen</a>
            @endif
            <button type="button" class="btn btn-outline" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <div class="kop">
        <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK">
        <div class="kop-text">
            <div class="inst">SMK Plus Al Hilal Arjawinangun</div>
            <div class="sub">Ujian Berbasis Komputer · HilalSmart</div>
        </div>
        <img src="{{ asset('images/icon-hilalsmart.png') }}" alt="HilalSmart">
    </div>

    @yield('body')
</div>
</body>
</html>
