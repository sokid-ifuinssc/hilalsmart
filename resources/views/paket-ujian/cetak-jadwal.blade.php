<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $cfg = \App\Models\PengaturanSekolah::semua();
        $tahunAjaran = $cfg['tahun_ajaran'];
        $semester = $cfg['semester'];

        $jenisAktif = $jenisKode ?? ($paket?->jenis ?? null);
        $namaJenisLengkap = $jenisAktif ? (\App\Models\Ujian::JENIS[$jenisAktif] ?? $jenisAktif) : null;

        if ($jenisAktif === 'Lainnya' && $paket) {
            $judulInti = \App\Models\PengaturanSekolah::labelDenganSemester($paket->nama, $semester);
        } elseif ($namaJenisLengkap) {
            $judulInti = in_array($jenisAktif, ['PTS', 'PAS'], true)
                ? \App\Models\PengaturanSekolah::labelDenganSemester($namaJenisLengkap, $semester)
                : $namaJenisLengkap;
        } elseif ($paket) {
            $judulInti = \App\Models\PengaturanSekolah::labelDenganSemester($paket->nama, $semester);
        } else {
            $judulInti = 'Ujian CBT';
        }

        $judulDokumen = 'JADWAL ' . mb_strtoupper($judulInti);

        $labelPanitiaDefault = \App\Models\PengaturanSekolah::labelPanitiaUjian(
            $jenisAktif,
            $semester,
            $tahunAjaran,
            $paket?->nama
        );
        $teksPanitia = filled($jabatanPanitia ?? null) ? $jabatanPanitia : $labelPanitiaDefault;
        $namaPenandatangan = isset($namaPanitia)
            ? trim((string) $namaPanitia)
            : trim((string) ($cfg['nama_panitia'] ?? ''));

        $jurusanArr = $matriks['daftar_jurusan'] ?? [];
        if (count($jurusanArr) > 1) {
            $terakhir = array_pop($jurusanArr);
            $kompetensi = implode(', ', $jurusanArr) . ' DAN ' . $terakhir;
        } elseif (count($jurusanArr) === 1) {
            $kompetensi = $jurusanArr[0];
        } else {
            $kompetensi = 'TEKNIK KOMPUTER DAN JARINGAN, TEKNIK KENDARAAN RINGAN DAN PERBANKAN';
        }

        $grupTingkat = $matriks['grup_tingkat'] ?? [];
        $daftarHari = $matriks['hari'] ?? [];

        $tglSuratStr = $tanggalSurat ?? now()->toDateString();
        $tglSuratObj = \Carbon\Carbon::parse($tglSuratStr)->locale('id');

        $selectedSumber = $paket
            ? 'paket:' . $paket->id
            : ($jenisAktif ? 'jenis:' . $jenisAktif : '');
    @endphp
    <title>{{ $judulDokumen }} — SMK Plus Al Hilal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            margin: 0; padding: 18px; background: #f1f5f9; color: #000;
        }
        .sheet {
            max-width: 960px; margin: 0 auto; background: #fff;
            padding: 20px 26px; border-radius: 6px; box-shadow: 0 4px 16px rgba(0,0,0,.08);
        }
        .toolbar {
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin-bottom: 14px; padding: 12px 14px; border-radius: 8px;
            background: #f8fafc; border: 1px solid #cbd5e1;
        }
        .toolbar-top {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            flex-wrap: wrap;
        }
        .toolbar-filters {
            display: flex; align-items: flex-end; gap: 8px; flex-wrap: wrap;
            margin-top: 10px; padding-top: 10px; border-top: 1px dashed #cbd5e1;
        }
        .tb-field { display: flex; flex-direction: column; gap: 3px; font-size: 11px; color: #475569; font-weight: 600; }
        .tb-input, .tb-select {
            height: 32px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px;
            font-size: 12.5px; background: #fff; color: #0f172a;
        }
        .tb-tip { font-size: 11.5px; color: #475569; margin-top: 8px; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; height: 32px;
            border-radius: 6px; font-size: 12.5px; font-weight: 600; cursor: pointer;
            border: 1px solid #cbd5e1; background: #fff; color: #1e293b; text-decoration: none;
        }
        .btn-primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
        .btn-soft { background: #e2e8f0; border-color: #cbd5e1; color: #1e293b; }

        /* Kop Surat Resmi */
        .kop { display: flex; align-items: center; gap: 14px; padding-bottom: 6px; }
        .kop img { width: 82px; height: 82px; object-fit: contain; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; line-height: 1.2; }
        .kop-text .yayasan { font-size: 13.5px; font-weight: 600; letter-spacing: .02em; }
        .kop-text .sekolah { font-size: 20px; font-weight: 700; letter-spacing: .02em; margin-top: 2px; }
        .kop-text .akreditasi { font-size: 15px; font-weight: 700; margin-top: 1px; }
        .kop-text .keahlian { font-size: 10.5px; font-weight: 700; margin-top: 3px; }
        .kop-text .alamat { font-size: 9.5px; margin-top: 2px; }
        .kop-rule { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 5px; margin-bottom: 12px; }

        /* Judul Dokumen */
        .doc-title { text-align: center; margin-bottom: 12px; line-height: 1.26; }
        .doc-title .main { font-size: 13.5px; font-weight: 700; text-transform: uppercase; }

        /* Tabel Matriks Jadwal */
        .sched-table {
            width: 100%; border-collapse: collapse; margin-bottom: 12px;
            font-size: 10.5px; table-layout: fixed; page-break-inside: avoid;
        }
        .sched-table th, .sched-table td {
            border: 1px solid #000; padding: 2.5px 4px; text-align: center; vertical-align: middle;
            word-wrap: break-word; line-height: 1.22;
        }
        .sched-table th { font-weight: 700; background: #fff; }
        .sched-table .day-cell { font-size: 11px; font-weight: 700; }
        .sched-table .col-jam { width: 32px; }
        .sched-table .col-waktu { width: 82px; white-space: nowrap; }
        .sched-table td.istirahat-cell {
            background: #ffff00; font-weight: 400;
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }

        /* Tanda Tangan Panitia */
        .sign-wrap { display: flex; justify-content: flex-end; margin-top: 12px; page-break-inside: avoid; }
        .sign-box { min-width: 235px; font-size: 11.5px; line-height: 1.35; text-align: left; }
        .sign-space { height: 42px; }
        .sign-name { font-weight: 700; text-decoration: underline; }
        .sign-ttd { margin-top: 4px; }

        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
            .toolbar { display: none !important; }
            @page { size: 215mm 330mm portrait; margin: 8mm 10mm; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="toolbar">
        <div class="toolbar-top">
            <div style="font-weight:700;font-size:14px;color:#1e3a8a;">
                <i class="ri-calendar-event-line"></i> {{ $judulDokumen }}
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="ri-printer-line"></i> Cetak / Simpan PDF
                </button>
                @if(auth()->check() && auth()->user()->isAdmin() && \Illuminate\Support\Facades\Route::has('admin.cetak-dokumen.index'))
                    <a href="{{ route('admin.cetak-dokumen.index', $paket ? ['paket_id' => $paket->id] : []) }}" class="btn">
                        <i class="ri-printer-line"></i> Cetak Dokumen
                    </a>
                @endif
                <a href="{{ route('dashboard') }}" class="btn">
                    <i class="ri-arrow-left-line"></i> Dashboard
                </a>
            </div>
        </div>

        @if(! empty($tampilkanToolbarFilter))
            <form method="GET" action="{{ route('admin.cetak-jadwal.index') }}" class="toolbar-filters">
                <label class="tb-field">
                    <span>Sumber Jadwal (Paket / Jenis)</span>
                    <select name="sumber" class="tb-select" onchange="const j=this.form.querySelector('[name=jabatan_panitia]');if(j)j.value='';this.form.submit()">
                        @if(isset($paketList) && $paketList->isNotEmpty())
                            <optgroup label="Paket Ujian">
                                @foreach($paketList as $p)
                                    <option value="paket:{{ $p->id }}" @selected($selectedSumber === 'paket:' . $p->id)>
                                        {{ $p->nama }} ({{ $p->ujian_count }} mapel)
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if(isset($jenisList))
                            <optgroup label="Per Jenis Ujian">
                                @foreach($jenisList as $jk => $jl)
                                    <option value="jenis:{{ $jk }}" @selected($selectedSumber === 'jenis:' . $jk)>
                                        Semua {{ $jk }} — {{ $jl }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </label>

                @if(isset($kelasList))
                    <label class="tb-field">
                        <span>Filter Kelas</span>
                        <select name="kelas_id" class="tb-select" onchange="this.form.submit()">
                            <option value="">Semua Kelas (Matriks Lengkap)</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" @selected((int) ($kelas?->id ?? 0) === (int) $k->id)>
                                    {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif

                <label class="tb-field">
                    <span>Tanggal Surat</span>
                    <input type="date" name="tanggal_surat" class="tb-input" value="{{ $tglSuratStr }}">
                </label>

                <label class="tb-field">
                    <span>Istirahat Mulai (Opsional)</span>
                    <input type="time" name="istirahat_mulai" class="tb-input" value="{{ $istirahatMulai ?? '' }}">
                </label>

                <label class="tb-field">
                    <span>Istirahat Selesai</span>
                    <input type="time" name="istirahat_selesai" class="tb-input" value="{{ $istirahatSelesai ?? '' }}">
                </label>

                <label class="tb-field">
                    <span>Label Panitia</span>
                    <input type="text" name="jabatan_panitia" class="tb-input" value="{{ $teksPanitia }}" placeholder="{{ $labelPanitiaDefault }}" style="min-width:210px;">
                </label>

                <label class="tb-field">
                    <span>Nama Penandatangan (TTD)</span>
                    <input type="text" name="nama_panitia" class="tb-input" value="{{ $namaPenandatangan }}" placeholder="Kosongkan jika Ttd saja" style="min-width:190px;">
                </label>

                <button type="submit" class="btn btn-soft"><i class="ri-check-line"></i> Terapkan</button>
            </form>
            <div class="tb-tip">
                <i class="ri-information-line"></i>
                Tips Print: Saat jendela Print terbuka, centang <strong>Background graphics / Grafis latar belakang</strong> agar warna kuning pada baris <strong>Istirahat</strong> ikut tercetak. Nama panitia bawaan diatur di menu <em>Pengaturan Sekolah</em>.
            </div>
        @endif
    </div>

    <div class="kop">
        <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK Plus Al Hilal">
        <div class="kop-text">
            <div class="yayasan">YAYASAN AL HILAL CIREBON (YAC)</div>
            <div class="sekolah">SMK PLUS AL – HILAL ARJAWINANGUN</div>
            <div class="akreditasi">Terakreditasi : &ldquo;B&rdquo;</div>
            <div class="keahlian">KOMPETENSI KEAHLIAN : {{ $kompetensi }}</div>
            <div class="alamat">Jl. H. Manshur No.07 Lap Bima Rembes Tegalgubug Arjawinangun Cirebon 45162 HP 083807788828</div>
        </div>
    </div>
    <div class="kop-rule"></div>

    <div class="doc-title">
        <div class="main">{{ $judulDokumen }}</div>
        <div class="main">SMK PLUS AL HILAL ARJAWINANGUN</div>
        <div class="main">TAHUN AJARAN {{ $tahunAjaran }}</div>
        @if($kelas)
            <div class="main">KELAS {{ strtoupper($kelas->nama) }}</div>
        @endif
    </div>

    @forelse($daftarHari as $h)
        @php $tglObj = \Carbon\Carbon::parse($h['tanggal'])->locale('id'); @endphp
        <table class="sched-table">
            <thead>
                <tr>
                    <th colspan="2" class="day-cell">{{ $tglObj->translatedFormat('l, j F Y') }}</th>
                    @foreach($grupTingkat as $g)
                        <th colspan="{{ count($g['kolom']) }}" class="day-cell">{{ $g['label'] }}</th>
                    @endforeach
                </tr>
                <tr>
                    <th class="col-jam">JAM</th>
                    <th class="col-waktu">WAKTU</th>
                    @foreach($grupTingkat as $g)
                        @foreach($g['kolom'] as $kol)
                            <th>{{ $kol['kode'] }}</th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($h['baris'] as $slot)
                    <tr>
                        <td>{{ $slot['jam'] }}</td>
                        <td class="col-waktu">{{ $slot['waktu_label'] }}</td>
                        @if($slot['is_istirahat'])
                            @foreach($grupTingkat as $g)
                                <td colspan="{{ count($g['kolom']) }}" class="istirahat-cell">{{ $slot['label'] }}</td>
                            @endforeach
                        @else
                            @foreach($grupTingkat as $g)
                                @foreach(($slot['sel_per_tingkat'][$g['tingkat']] ?? []) as $sel)
                                    <td colspan="{{ $sel['colspan'] }}">{!! nl2br(e($sel['teks'])) !!}</td>
                                @endforeach
                            @endforeach
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="text-align:center;font-family:'Segoe UI',sans-serif;font-size:13px;color:#64748b;padding:24px 0;">
            Belum ada jadwal ujian untuk sumber yang dipilih. Tambahkan mapel ke Paket Ujian atau pilih Paket / Jenis Ujian lain di filter atas.
        </p>
    @endforelse

    <div class="sign-wrap">
        <div class="sign-box">
            <div>{{ $cfg['kota_surat'] }}, {{ $tglSuratObj->translatedFormat('j F Y') }}</div>
            <div>{{ $teksPanitia }}</div>
            @if($namaPenandatangan !== '')
                <div class="sign-space"></div>
                <div class="sign-name">{{ $namaPenandatangan }}</div>
                @if(! empty($cfg['nip_panitia']))
                    <div style="font-size: 10.5px;">NIP. {{ $cfg['nip_panitia'] }}</div>
                @endif
            @else
                <div class="sign-ttd">Ttd</div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
