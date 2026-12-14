<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $cfg = $pengaturan;
        $tahunAjaran = $cfg['tahun_ajaran'];
        $semester = $cfg['semester'];
        $judulPaket = $paket
            ? \App\Models\PengaturanSekolah::labelDenganSemester($paket->nama, $semester)
            : 'UJIAN';
        $labelPanitia = $paket
            ? \App\Models\PengaturanSekolah::labelPanitiaUjian($paket->jenis, $semester, $tahunAjaran, $paket->nama)
            : 'Panitia Ujian';
        $tglSuratObj = \Carbon\Carbon::parse($tanggalSurat)->locale('id');
        $isLandscape = $format === 'matriks' && $ruangList->count() > 5;
    @endphp
    <title>Jadwal Pengawas {{ $judulPaket }} — SMK Plus Al Hilal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Times New Roman', Times, serif; margin: 0; padding: 18px; background: #f1f5f9; color: #000; }
        .sheet {
            max-width: {{ $isLandscape ? '1140px' : '960px' }}; margin: 0 auto; background: #fff;
            padding: 20px 26px; border-radius: 6px; box-shadow: 0 4px 16px rgba(0,0,0,.08);
        }
        .toolbar {
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin-bottom: 14px; padding: 12px 14px; border-radius: 8px;
            background: #f8fafc; border: 1px solid #cbd5e1;
        }
        .toolbar-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .toolbar-filters { display: flex; align-items: flex-end; gap: 8px; flex-wrap: wrap; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #cbd5e1; }
        .tb-field { display: flex; flex-direction: column; gap: 3px; font-size: 11px; color: #475569; font-weight: 600; }
        .tb-input, .tb-select { height: 32px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12.5px; background: #fff; color: #0f172a; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; height: 32px; border-radius: 6px; font-size: 12.5px; font-weight: 600; cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; text-decoration: none; }
        .btn-primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
        .btn-soft { background: #e2e8f0; border-color: #cbd5e1; color: #1e293b; }

        /* Kop Surat Resmi */
        .kop { display: flex; align-items: center; gap: 14px; padding-bottom: 6px; }
        .kop img { width: 80px; height: 80px; object-fit: contain; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; line-height: 1.2; }
        .kop-text .yayasan { font-size: 13.5px; font-weight: 600; }
        .kop-text .sekolah { font-size: 20px; font-weight: 700; margin-top: 2px; }
        .kop-text .akreditasi { font-size: 15px; font-weight: 700; margin-top: 1px; }
        .kop-text .keahlian { font-size: 10.5px; font-weight: 700; margin-top: 3px; }
        .kop-text .alamat { font-size: 9.5px; margin-top: 2px; }
        .kop-rule { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 5px; margin-bottom: 12px; }

        .doc-title { text-align: center; margin-bottom: 12px; line-height: 1.26; }
        .doc-title .main { font-size: 13.5px; font-weight: 700; text-transform: uppercase; }

        .sched-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11px; }
        .sched-table th, .sched-table td { border: 1px solid #000; padding: 5px 6px; vertical-align: middle; line-height: 1.28; }
        .sched-table th { font-weight: 700; text-align: center; background: #f8fafc; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sched-table .tc { text-align: center; }

        .day-heading { font-size: 12px; font-weight: 700; margin: 10px 0 4px; }
        .rekap-title { font-size: 12px; font-weight: 700; margin: 12px 0 5px; }

        .sign-wrap { display: flex; justify-content: flex-end; margin-top: 14px; page-break-inside: avoid; }
        .sign-box { min-width: 235px; font-size: 11.5px; line-height: 1.35; text-align: left; }
        .sign-space { height: 46px; }
        .sign-name { font-weight: 700; text-decoration: underline; }

        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
            .toolbar { display: none !important; }
            @page { size: 215mm 330mm {{ $isLandscape ? 'landscape' : 'portrait' }}; margin: 9mm 11mm; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="toolbar">
        <div class="toolbar-top">
            <div style="font-weight:700;font-size:14px;color:#1e3a8a;">
                <i class="ri-user-star-line"></i> JADWAL PENGAWAS — {{ strtoupper($judulPaket) }}
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                @if($paket)
                    <a href="{{ route('admin.cetak-dokumen.daftar-hadir-pengawas', ['paket_id' => $paket->id]) }}" class="btn">
                        <i class="ri-user-follow-line"></i> Daftar Hadir Pengawas ({{ $totalHadir ?? 0 }})
                    </a>
                    <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn">
                        <i class="ri-user-settings-line"></i> Atur Pengawas
                    </a>
                @endif
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="ri-printer-line"></i> Cetak / Simpan PDF
                </button>
                <a href="{{ route('admin.cetak-dokumen.index', $paket ? ['paket_id' => $paket->id] : []) }}" class="btn">
                    <i class="ri-arrow-left-line"></i> Pusat Cetak Dokumen
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.cetak-dokumen.jadwal-pengawas') }}" class="toolbar-filters">
            @if($paketList->isNotEmpty())
                <label class="tb-field">
                    <span>Paket Ujian</span>
                    <select name="paket_id" class="tb-select" onchange="this.form.submit()">
                        @foreach($paketList as $p)
                            <option value="{{ $p->id }}" @selected($paket && $paket->id === $p->id)>{{ $p->nama }} ({{ $p->pengawas_jadwal_count }} tugas)</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="tb-field">
                <span>Format Tampilan</span>
                <select name="format" class="tb-select" onchange="this.form.submit()">
                    <option value="matriks" @selected($format === 'matriks')>Matriks Semua Hari &times; Ruang</option>
                    <option value="rincian" @selected($format === 'rincian')>Rincian Per Hari</option>
                </select>
            </label>
            <label class="tb-field">
                <span>Tanggal Surat</span>
                <input type="date" name="tanggal_surat" class="tb-input" value="{{ $tanggalSurat }}">
            </label>
            <label class="tb-field">
                <span>Nama Penandatangan Panitia</span>
                <input type="text" name="nama_panitia" class="tb-input" value="{{ $namaPanitia }}" placeholder="Kosongkan jika Ttd saja" style="min-width:190px;">
            </label>
            <button type="submit" class="btn btn-soft"><i class="ri-check-line"></i> Terapkan</button>
        </form>
    </div>

    @include('partials.kop-surat-resmi', ['kompetensi' => $kompetensi])

    <div class="doc-title">
        <div class="main">JADWAL PENGAWAS RUANG {{ strtoupper($judulPaket) }}</div>
        <div class="main">SMK PLUS AL HILAL ARJAWINANGUN</div>
        <div class="main">TAHUN AJARAN {{ $tahunAjaran }} &middot; SEMESTER {{ strtoupper($semester) }}</div>
    </div>

    @if(! $paket || $ruangList->isEmpty() || empty($tanggalList))
        <p style="text-align:center;font-family:'Segoe UI',sans-serif;font-size:13px;color:#64748b;padding:24px 0;">
            Belum ada jadwal mapel atau ruang ujian pada paket ini. Pastikan ruang dan jadwal ujian sudah dibuat.
        </p>
    @elseif($format === 'matriks')
        <table class="sched-table">
            <thead>
                <tr>
                    <th style="width: 32px;">No</th>
                    <th style="width: 148px;">Hari / Tanggal</th>
                    <th style="width: 96px;">Waktu</th>
                    @foreach($ruangList as $r)
                        <th>{{ $r->nama }}<br><span style="font-weight:400;font-size:9.5px;">({{ $r->siswa_count }} siswa)</span></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @foreach($tanggalList as $idx => $tgl)
                @php
                    $tglObj = \Carbon\Carbon::parse($tgl)->locale('id');
                    $infoJam = $jamPerHari[$tgl] ?? null;
                @endphp
                <tr>
                    <td class="tc">{{ $idx + 1 }}</td>
                    <td><strong>{{ $tglObj->translatedFormat('l') }}</strong><br>{{ $tglObj->translatedFormat('j F Y') }}</td>
                    <td class="tc" style="white-space:nowrap;">{{ $infoJam ? $infoJam['rentang'] : '-' }}</td>
                    @foreach($ruangList as $r)
                        @php $j = $matriks[$tgl][$r->id] ?? null; @endphp
                        <td class="tc">
                            @if($j?->pengawas)
                                <strong>{{ $j->pengawas->name }}</strong>
                                @if($j->pengawasSemula)
                                    <div style="font-size:9.5px;color:#475569;">(ganti {{ $j->pengawasSemula->name }})</div>
                                @endif
                            @else
                                <span style="color:#94a3b8;">–</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    @else
        @foreach($tanggalList as $tgl)
            @php
                $tglObj = \Carbon\Carbon::parse($tgl)->locale('id');
                $infoJam = $jamPerHari[$tgl] ?? null;
            @endphp
            <div class="day-heading">
                {{ $tglObj->translatedFormat('l, j F Y') }}
                @if($infoJam) &middot; Waktu: {{ $infoJam['rentang'] }} WIB ({{ $infoJam['jumlah_mapel'] }} mapel) @endif
            </div>
            <table class="sched-table">
                <thead>
                    <tr>
                        <th style="width:34px;">No</th>
                        <th style="width:120px;">Ruang</th>
                        <th style="width:74px;">Peserta</th>
                        <th>Nama Pengawas</th>
                        <th style="width:180px;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($ruangList as $idx => $r)
                    @php $j = $matriks[$tgl][$r->id] ?? null; @endphp
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        <td><strong>{{ $r->nama }}</strong></td>
                        <td class="tc">{{ $r->siswa_count }}</td>
                        <td>
                            @if($j?->pengawas)
                                <strong>{{ $j->pengawas->name }}</strong>
                                @if($j->pengawasSemula) <em>(menggantikan {{ $j->pengawasSemula->name }})</em> @endif
                            @else
                                <span style="color:#94a3b8;">Belum ditentukan</span>
                            @endif
                        </td>
                        <td>{{ $j?->pengawasSemula ? 'Pengganti ' . $j->pengawasSemula->name : '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endforeach
    @endif

    @if($rekapPengawas->isNotEmpty())
        <div class="rekap-title">Rekapitulasi Penjadwalan Tugas Mengawas</div>
        <div style="font-size:10px;color:#475569;margin-bottom:5px;">
            Catatan: Data di bawah adalah rencana penjadwalan tugas mengawas (sebelum/selama ujian). Realisasi kehadiran dicetak terpisah pada menu <strong>Daftar Hadir Pengawas</strong>.
        </div>
        <table class="sched-table" style="font-size:10.5px;">
            <thead>
                <tr>
                    <th style="width:34px;">No</th>
                    <th>Nama Pengawas</th>
                    <th style="width:130px;">Jumlah Dijadwalkan</th>
                    <th>Ruang Tugas</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rekapPengawas as $i => $rk)
                <tr>
                    <td class="tc">{{ $i + 1 }}</td>
                    <td>{{ $rk['nama'] }}</td>
                    <td class="tc"><strong>{{ $rk['jumlah_hari'] }}</strong> hari/sesi</td>
                    <td>{{ implode(', ', $rk['daftar_ruang']) ?: '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <div class="sign-wrap">
        <div class="sign-box">
            <div>{{ $cfg['kota_surat'] }}, {{ $tglSuratObj->translatedFormat('j F Y') }}</div>
            <div>{{ $labelPanitia }}</div>
            @if($namaPanitia !== '')
                <div class="sign-space"></div>
                <div class="sign-name">{{ $namaPanitia }}</div>
                @if(! empty($cfg['nip_panitia']))
                    <div style="font-size: 10.5px;">NIP. {{ $cfg['nip_panitia'] }}</div>
                @endif
            @else
                <div style="margin-top:4px;">Ttd</div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
