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
        $tglPelaksanaanObj = $tanggal !== '' ? \Carbon\Carbon::parse($tanggal)->locale('id') : null;
        $judulHari = $tglPelaksanaanObj
            ? 'Hari ' . $tglPelaksanaanObj->translatedFormat('l, j F Y')
            : 'Hari ........, ............ ' . date('Y');
        $maksKolom = $mode === 'rekap_semua'
            ? count($kolomSemua)
            : max(array_merge([count($kolomSemua)], array_map(fn ($h) => count($h['kolom'] ?? []), $halamanList)));
        $isLandscape = $maksKolom > 5;
        $jumlahHalaman = $mode === 'rekap_semua' ? (empty($barisSemua) ? 0 : 1) : count($halamanList);
    @endphp
    <title>Daftar Hadir Peserta {{ $judulPaket }} — SMK Plus Al Hilal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon-hilalsmart.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Times New Roman', Times, serif; margin: 0; padding: 18px; background: #f1f5f9; color: #000; }
        .sheet {
            max-width: {{ $isLandscape ? '1140px' : '960px' }}; margin: 0 auto 20px; background: #fff;
            padding: 20px 26px; border-radius: 6px; box-shadow: 0 4px 16px rgba(0,0,0,.08);
        }
        .toolbar {
            max-width: {{ $isLandscape ? '1140px' : '960px' }}; margin: 0 auto 14px;
            font-family: 'Segoe UI', system-ui, sans-serif;
            padding: 12px 14px; border-radius: 8px;
            background: #fff; border: 1px solid #cbd5e1; box-shadow: 0 2px 8px rgba(0,0,0,.05);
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
        .kop img { width: 76px; height: 76px; object-fit: contain; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; line-height: 1.2; }
        .kop-text .yayasan { font-size: 13px; font-weight: 600; }
        .kop-text .sekolah { font-size: 19px; font-weight: 700; margin-top: 2px; }
        .kop-text .akreditasi { font-size: 14px; font-weight: 700; margin-top: 1px; }
        .kop-text .keahlian { font-size: 10px; font-weight: 700; margin-top: 3px; }
        .kop-text .alamat { font-size: 9.5px; margin-top: 2px; }
        .kop-rule { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 5px; margin-bottom: 10px; }

        .doc-title { text-align: center; margin-bottom: 10px; line-height: 1.25; }
        .doc-title .main { font-size: 13.5px; font-weight: 700; text-transform: uppercase; }
        .doc-title .sub { font-size: 11.5px; font-weight: 700; text-transform: uppercase; }

        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 20px; font-size: 11.5px; margin-bottom: 10px; }
        .meta-table { width: 100%; border-collapse: collapse; }
        .meta-table td { padding: 2px 3px; vertical-align: top; }
        .meta-table .lbl { width: 116px; font-weight: 600; }
        .meta-table .sep { width: 10px; }

        .att-table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .att-table th, .att-table td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; line-height: 1.25; }
        .att-table th { font-weight: 700; text-align: center; background: #f8fafc; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .att-table .col-no { width: 34px; text-align: center; }
        .att-table .col-nama { min-width: 155px; }
        .att-table .col-kls { width: 82px; text-align: center; white-space: nowrap; }
        .att-table .col-ruang { width: 92px; text-align: center; white-space: nowrap; }
        .att-table .col-mapel { min-width: 68px; text-align: center; }
        .att-table .st-hadir { font-weight: 700; }
        .att-table .st-alfa { color: #b91c1c; font-weight: 600; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .att-table .st-izin { color: #1d4ed8; font-weight: 600; }

        .recap-sign { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-top: 12px; font-size: 11.5px; page-break-inside: avoid; }
        .recap-box { border: 1px solid #000; padding: 6px 10px; min-width: 245px; }
        .recap-box table { width: 100%; border-collapse: collapse; font-size: 11px; }
        .recap-box td { padding: 2px 4px; }
        .sign-group { display: flex; gap: 28px; }
        .sign-box { min-width: 195px; line-height: 1.35; }
        .sign-space { height: 46px; }
        .sign-name { font-weight: 700; text-decoration: underline; }

        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; margin: 0; max-width: 100%; border-radius: 0; }
            @page { size: 215mm 330mm {{ $isLandscape ? 'landscape' : 'portrait' }}; margin: 9mm 11mm; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <div class="toolbar-top">
        <div style="font-weight:700;font-size:14px;color:#1e3a8a;">
            <i class="ri-file-user-line"></i> Cetak Daftar Hadir Siswa — {{ $judulPaket }}
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            @if(! $modePengawas && $paket)
                <a href="{{ route('admin.cetak-dokumen.rekap-kehadiran', ['paket_id' => $paket->id, 'tanggal' => $tanggal]) }}" class="btn">
                    <i class="ri-table-line"></i> Rekapan Live
                </a>
            @endif
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="ri-printer-line"></i> Cetak / Simpan PDF ({{ $jumlahHalaman }} halaman)
            </button>
            <a href="{{ $kembaliUrl }}" class="btn">
                <i class="ri-arrow-left-line"></i> Kembali
            </a>
        </div>
    </div>

    @unless($modePengawas)
        <form method="GET" action="{{ route('admin.cetak-dokumen.daftar-hadir') }}" class="toolbar-filters">
            @if($paketList->isNotEmpty())
                <label class="tb-field">
                    <span>Paket Ujian</span>
                    <select name="paket_id" class="tb-select" onchange="this.form.submit()">
                        @foreach($paketList as $p)
                            <option value="{{ $p->id }}" @selected($paket && $paket->id === $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="tb-field">
                <span>Mode Cetak</span>
                <select name="mode" class="tb-select" onchange="this.form.submit()">
                    <option value="per_ruang" @selected($mode === 'per_ruang')>Per Ruangan (1 Lembar/Ruang)</option>
                    <option value="rekap_semua" @selected($mode === 'rekap_semua')>Rekapan Semua Ruangan (Gabung)</option>
                    <option value="per_kelas" @selected($mode === 'per_kelas')>Per Kelas</option>
                </select>
            </label>
            @if($mode !== 'per_kelas')
                <label class="tb-field">
                    <span>Ruang</span>
                    <select name="ruang_id" class="tb-select" onchange="this.form.submit()">
                        <option value="">Semua Ruang ({{ $ruangList->count() }})</option>
                        @foreach($ruangList as $r)
                            <option value="{{ $r->id }}" @selected($ruangId === $r->id)>{{ $r->nama }} ({{ $r->siswa_count }})</option>
                        @endforeach
                    </select>
                </label>
            @else
                <label class="tb-field">
                    <span>Kelas</span>
                    <select name="kelas_id" class="tb-select" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" @selected($kelasId === $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="tb-field">
                <span>Tanggal Ujian</span>
                <select name="tanggal" class="tb-select" onchange="this.form.submit()">
                    @foreach($tanggalList as $tgl)
                        <option value="{{ $tgl }}" @selected($tanggal === $tgl)>{{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}</option>
                    @endforeach
                    <option value="kosong" @selected(! empty($tanggalKosong))>Kosongkan Tanggal (Tulis Manual)</option>
                </select>
            </label>
            <label class="tb-field">
                <span>Mata Pelajaran</span>
                <select name="ujian_id" class="tb-select" onchange="this.form.submit()">
                    <option value="">Semua Mapel Hari Ini</option>
                    @foreach($ujianPaket as $u)
                        <option value="{{ $u->id }}" @selected($ujianId === $u->id)>{{ $u->waktu_mulai?->format('d/m H:i') }} — {{ $u->mapel?->nama ?? $u->judul }}</option>
                    @endforeach
                </select>
            </label>
            <label class="tb-field">
                <span>Tanggal TTD</span>
                <input type="date" name="tanggal_surat" class="tb-input" value="{{ $tanggalSurat }}">
            </label>
            <button type="submit" class="btn btn-soft"><i class="ri-check-line"></i> Terapkan</button>
        </form>
    @endunless
</div>

@if($mode === 'rekap_semua')
    @if(empty($barisSemua))
        <div class="sheet">
            <p style="text-align:center;font-family:'Segoe UI',sans-serif;font-size:13px;color:#64748b;padding:24px 0;">
                Belum ada peserta yang ditempatkan di ruang ujian paket ini. Atur ruangan peserta di <strong>Kelola Ruangan</strong> terlebih dahulu.
            </p>
        </div>
    @else
        <div class="sheet page">
            @include('partials.kop-surat-resmi', ['kompetensi' => $kompetensi])

            <div class="doc-title">
                <div class="main">REKAPAN DAFTAR HADIR PESERTA {{ strtoupper($judulPaket) }}</div>
                <div class="sub">SELURUH RUANGAN &middot; TAHUN AJARAN {{ $tahunAjaran }}</div>
            </div>

            <div class="meta-grid">
                <table class="meta-table">
                    <tr><td class="lbl">Hari / Tanggal</td><td class="sep">:</td><td>{{ $tglPelaksanaanObj ? $tglPelaksanaanObj->translatedFormat('l, j F Y') : '........................................' }}</td></tr>
                    <tr><td class="lbl">Jumlah Ruangan</td><td class="sep">:</td><td><strong>{{ count($halamanList) }}</strong> ruangan</td></tr>
                </table>
                <table class="meta-table">
                    <tr><td class="lbl">Jumlah Mata Pelajaran</td><td class="sep">:</td><td>{{ count($kolomSemua) }} mapel</td></tr>
                    <tr><td class="lbl">Total Peserta</td><td class="sep">:</td><td><strong>{{ count($barisSemua) }}</strong> siswa</td></tr>
                </table>
            </div>

            <table class="att-table">
                <thead>
                    <tr>
                        <th rowspan="3" class="col-no">NO</th>
                        <th rowspan="3" class="col-nama">Nama</th>
                        <th rowspan="3" class="col-kls">Kelas</th>
                        <th rowspan="3" class="col-ruang">Ruangan</th>
                        <th colspan="{{ max(count($kolomSemua), 1) }}">{{ $judulHari }}</th>
                    </tr>
                    <tr>
                        <th colspan="{{ max(count($kolomSemua), 1) }}">Mata Pelajaran</th>
                    </tr>
                    <tr>
                        @forelse($kolomSemua as $km)
                            <th class="col-mapel">{{ $km['label'] }}</th>
                        @empty
                            <th class="col-mapel">Mapel</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                @foreach($barisSemua as $idx => $row)
                    <tr>
                        <td class="col-no">{{ $idx + 1 }}</td>
                        <td class="col-nama">{{ $row['siswa']->name }}</td>
                        <td class="col-kls">{{ $row['kelas_nama'] }}</td>
                        <td class="col-ruang">{{ $row['ruang_nama'] }}</td>
                        @forelse($kolomSemua as $km)
                            @php $cell = $row['sel'][$km['key']] ?? null; @endphp
                            <td class="col-mapel {{ $cell && $cell['wajib'] ? ($cell['status'] === 'hadir' ? 'st-hadir' : ($cell['status'] === 'alfa' ? 'st-alfa' : 'st-izin')) : '' }}">
                                {{ $cell ? $cell['label'] : '–' }}
                            </td>
                        @empty
                            <td class="col-mapel">–</td>
                        @endforelse
                    </tr>
                @endforeach
                </tbody>
            </table>

            <div class="recap-sign">
                <div class="recap-box">
                    <div style="font-weight:700;margin-bottom:4px;border-bottom:1px solid #000;padding-bottom:2px;">Rekap Kehadiran Keseluruhan</div>
                    <table>
                        <tr><td>Total Peserta</td><td style="width:10px;">:</td><td style="text-align:right;font-weight:700;">{{ $ringkasanSemua['total_siswa'] ?? 0 }} siswa</td></tr>
                        <tr><td>Hadir (Minimal 1 Mapel)</td><td>:</td><td style="text-align:right;font-weight:700;">{{ $ringkasanSemua['hadir'] ?? 0 }} siswa</td></tr>
                        <tr><td>Belum Hadir / Alfa</td><td>:</td><td style="text-align:right;">{{ $ringkasanSemua['belum_hadir'] ?? 0 }} siswa</td></tr>
                    </table>
                </div>
                <div class="sign-group">
                    <div class="sign-box">
                        <div>{{ $cfg['kota_surat'] }}, {{ $tglSuratObj->translatedFormat('j F Y') }}</div>
                        <div>{{ $labelPanitia }}</div>
                        <div class="sign-space"></div>
                        <div class="sign-name">{{ $cfg['nama_panitia'] }}</div>
                        @if(! empty($cfg['nip_panitia']))
                            <div style="font-size:10px;">NIP. {{ $cfg['nip_panitia'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
@else
    @forelse($halamanList as $hal)
        @php
            $isKelas = $mode === 'per_kelas';
            $unitJudul = $isKelas ? ($hal['kelas']?->nama ?? '-') : ($hal['ruang']?->nama ?? '-');
            $pengawasJadwal = $isKelas ? null : ($hal['pengawas'] ?? null);
            $kolomMapel = $hal['kolom'] ?? [];
            $barisSiswa = $hal['baris'] ?? [];
            $ringkasan = $hal['ringkasan'] ?? ['total_siswa' => 0, 'hadir' => 0, 'belum_hadir' => 0];
        @endphp
        <div class="sheet page">
            @include('partials.kop-surat-resmi', ['kompetensi' => $kompetensi])

            <div class="doc-title">
                <div class="main">DAFTAR HADIR PESERTA {{ strtoupper($judulPaket) }}</div>
                <div class="sub">{{ $isKelas ? 'KELAS ' . strtoupper($unitJudul) : strtoupper($unitJudul) }} &middot; TAHUN AJARAN {{ $tahunAjaran }}</div>
            </div>

            <div class="meta-grid">
                <table class="meta-table">
                    <tr><td class="lbl">{{ $isKelas ? 'Kelas' : 'Ruangan' }}</td><td class="sep">:</td><td><strong>{{ $unitJudul }}</strong></td></tr>
                    <tr><td class="lbl">Hari / Tanggal</td><td class="sep">:</td><td>{{ $tglPelaksanaanObj ? $tglPelaksanaanObj->translatedFormat('l, j F Y') : '........................................' }}</td></tr>
                </table>
                <table class="meta-table">
                    <tr><td class="lbl">Pengawas Ruang</td><td class="sep">:</td><td>{{ $pengawasJadwal?->pengawas?->name ?? '........................................' }}</td></tr>
                    <tr><td class="lbl">Jumlah Peserta</td><td class="sep">:</td><td><strong>{{ count($barisSiswa) }}</strong> siswa ({{ count($kolomMapel) }} mapel)</td></tr>
                </table>
            </div>

            <table class="att-table">
                <thead>
                    <tr>
                        <th rowspan="3" class="col-no">NO</th>
                        <th rowspan="3" class="col-nama">Nama</th>
                        <th rowspan="3" class="col-kls">Kelas</th>
                        <th rowspan="3" class="col-ruang">Ruangan</th>
                        <th colspan="{{ max(count($kolomMapel), 1) }}">{{ $judulHari }}</th>
                    </tr>
                    <tr>
                        <th colspan="{{ max(count($kolomMapel), 1) }}">Mata Pelajaran</th>
                    </tr>
                    <tr>
                        @forelse($kolomMapel as $km)
                            <th class="col-mapel">{{ $km['label'] }}</th>
                        @empty
                            <th class="col-mapel">Mapel</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                @forelse($barisSiswa as $idx => $row)
                    <tr>
                        <td class="col-no">{{ $idx + 1 }}</td>
                        <td class="col-nama">{{ $row['siswa']->name }}</td>
                        <td class="col-kls">{{ $row['kelas_nama'] }}</td>
                        <td class="col-ruang">{{ $isKelas ? '-' : $unitJudul }}</td>
                        @forelse($kolomMapel as $km)
                            @php $cell = $row['sel'][$km['key']] ?? null; @endphp
                            <td class="col-mapel {{ $cell && $cell['wajib'] ? ($cell['status'] === 'hadir' ? 'st-hadir' : ($cell['status'] === 'alfa' ? 'st-alfa' : 'st-izin')) : '' }}">
                                {{ $cell ? $cell['label'] : '–' }}
                            </td>
                        @empty
                            <td class="col-mapel">–</td>
                        @endforelse
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + max(count($kolomMapel), 1) }}" style="text-align:center;color:#64748b;padding:16px;">
                            Belum ada siswa pada {{ $isKelas ? 'kelas' : 'ruangan' }} ini.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

            <div class="recap-sign">
                <div class="recap-box">
                    <div style="font-weight:700;margin-bottom:4px;border-bottom:1px solid #000;padding-bottom:2px;">Rekapitulasi Kehadiran</div>
                    <table>
                        <tr><td>Peserta Terdaftar</td><td style="width:10px;">:</td><td style="text-align:right;font-weight:700;">{{ $ringkasan['total_siswa'] ?? 0 }} siswa</td></tr>
                        <tr><td>Hadir</td><td>:</td><td style="text-align:right;font-weight:700;">{{ $ringkasan['hadir'] ?? 0 }} siswa</td></tr>
                        <tr><td>Belum Hadir / Alfa</td><td>:</td><td style="text-align:right;">{{ $ringkasan['belum_hadir'] ?? 0 }} siswa</td></tr>
                    </table>
                </div>

                <div class="sign-group">
                    <div class="sign-box">
                        <div>&nbsp;</div>
                        <div>{{ $labelPanitia }}</div>
                        <div class="sign-space"></div>
                        <div class="sign-name">{{ $cfg['nama_panitia'] }}</div>
                        @if(! empty($cfg['nip_panitia']))
                            <div style="font-size:10px;">NIP. {{ $cfg['nip_panitia'] }}</div>
                        @endif
                    </div>
                    <div class="sign-box">
                        <div>{{ $cfg['kota_surat'] }}, {{ $tglSuratObj->translatedFormat('j F Y') }}</div>
                        <div>Pengawas Ruang,</div>
                        <div class="sign-space"></div>
                        @if($pengawasJadwal?->pengawas)
                            <div class="sign-name">{{ $pengawasJadwal->pengawas->name }}</div>
                        @else
                            <div>( ...................................... )</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="sheet">
            <p style="text-align:center;font-family:'Segoe UI',sans-serif;font-size:13px;color:#64748b;padding:24px 0;">
                Belum ada data ruang/kelas untuk dicetak. Silakan atur Ruang Ujian pada Paket atau ubah mode ke <strong>Per Kelas</strong> di toolbar atas.
            </p>
        </div>
    @endforelse
@endif
</body>
</html>
