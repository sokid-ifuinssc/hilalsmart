<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Ujian {{ $jenisTerpilih }} — SMK Plus Al Hilal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8fafc;
            color: #111827;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 25px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,.06);
        }
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
        }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-outline { background: #fff; color: #374151; border-color: #d1d5db; }
        .kop {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            border-bottom: 3px double #1e3a8a;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .kop img { width: 55px; height: 55px; object-fit: contain; }
        .kop-text { text-align: center; flex: 1; }
        .kop-text .org { font-size: 13px; font-weight: 600; letter-spacing: .05em; color: #4b5563; }
        .kop-text .inst { font-size: 18px; font-weight: 800; color: #1e3a8a; text-transform: uppercase; }
        .kop-text .sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .doc-title {
            text-align: center;
            margin: 15px 0 20px;
        }
        .doc-title h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #111827;
            letter-spacing: .03em;
        }
        .doc-title .meta {
            font-size: 13px;
            color: #4b5563;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th, td {
            border: 1px solid #374151;
            padding: 8px 10px;
            vertical-align: middle;
        }
        th {
            background: #f3f4f6;
            font-weight: 700;
            text-align: center;
        }
        .badge {
            display: inline-block;
            background: #e5e7eb;
            color: #374151;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin: 1px;
        }
        .footer-sign {
            display: flex;
            justify-content: flex-end;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .sign-box {
            text-align: center;
            min-width: 200px;
            font-size: 13px;
        }
        .sign-space { height: 60px; }
        .sign-line { border-top: 1px solid #111827; font-weight: 700; padding-top: 4px; }

        @media print {
            body { background: #fff; padding: 0; }
            .container { box-shadow: none; padding: 0; max-width: 100%; }
            .toolbar { display: none; }
            @page { margin: 12mm 15mm; size: A4 portrait; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="toolbar">
            <div style="font-weight: 700; font-size: 15px; color: #1e3a8a;">
                <i class="ri-calendar-event-line"></i> Jadwal Pelaksanaan {{ $jenisList[$jenisTerpilih] ?? $jenisTerpilih }} ({{ $jenisTerpilih }})
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="ri-printer-line"></i> Cetak Jadwal
                </button>
                <button type="button" class="btn btn-outline" onclick="window.close()">Tutup</button>
            </div>
        </div>

        <div class="kop">
            <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK">
            <div class="kop-text">
                <div class="org">YAYASAN AL HILAL ARJAWINANGUN</div>
                <div class="inst">SMK PLUS AL HILAL ARJAWINANGUN</div>
                <div class="sub">Jl. Kebon Melati No. 1 Arjawinangun &middot; Cirebon &middot; Jawa Barat</div>
            </div>
            <img src="{{ asset('images/icon-hilalsmart.png') }}" alt="HilalSmart">
        </div>

        <div class="doc-title">
            <h2>JADWAL PELAKSANAAN {{ strtoupper($jenisList[$jenisTerpilih] ?? $jenisTerpilih) }} ({{ strtoupper($jenisTerpilih) }})</h2>
            <div class="meta">
                Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}
                @if($kelasAktif) &middot; Kelas {{ $kelasAktif->nama }} @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 35px;">No</th>
                    <th style="width: 110px;">Hari, Tanggal</th>
                    <th style="width: 110px;">Waktu (WIB)</th>
                    <th>Mata Pelajaran</th>
                    <th style="width: 70px;">Durasi</th>
                    <th>Kelas Peserta</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ujianList as $idx => $u)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td style="white-space: nowrap; font-weight: 600;">
                            {{ $u->waktu_mulai->translatedFormat('l, d M Y') }}
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            {{ $u->waktu_mulai->format('H:i') }} - {{ $u->waktu_selesai->format('H:i') }}
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #1e3a8a;">{{ $u->mapel->nama }}</div>
                            <div style="font-size: 11px; color: #6b7280;">{{ $u->judul }}</div>
                        </td>
                        <td style="text-align: center;">{{ $u->durasi }} mnt</td>
                        <td>
                            @foreach($u->kelas as $k)
                                <span class="badge">{{ $k->nama }}</span>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 25px; color: #6b7280;">
                            Belum ada jadwal ujian pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-sign">
            <div class="sign-box">
                <div>Arjawinangun, {{ now()->translatedFormat('d F Y') }}</div>
                <div style="margin-top: 4px; font-weight: 600;">Panitia Pelaksana Ujian</div>
                <div class="sign-space"></div>
                <div class="sign-line">SMK Plus Al Hilal</div>
            </div>
        </div>
    </div>
</body>
</html>
