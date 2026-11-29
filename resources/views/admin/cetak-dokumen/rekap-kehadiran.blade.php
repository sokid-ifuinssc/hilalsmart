@extends('layouts.app')

@section('title', 'Rekap Kehadiran Semua Ruangan')
@section('page-title', 'Rekap Daftar Hadir Semua Ruangan')
@section('page-subtitle', $paket ? $paket->nama : 'Rekapitulasi Kehadiran Peserta Ujian')

@section('content')
    @if(! $paket)
        <div class="card card-accent">
            <div class="card-body">
                <div class="empty-state">
                    <i class="ri-table-line"></i>
                    <h3>Belum Ada Paket Ujian</h3>
                    <p class="text-sm text-muted">Buat Paket Ujian dan atur ruangan peserta terlebih dahulu.</p>
                    <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-primary mt-2"><i class="ri-stack-line"></i> Buka Paket Ujian</a>
                </div>
            </div>
        </div>
    @else
        @php
            $kolomMapel = $rekap['kolom_semua'] ?? [];
            $barisSemua = $rekap['baris_semua'] ?? [];
            $ringkasan = $rekap['ringkasan_semua'] ?? ['total_siswa' => 0, 'hadir' => 0, 'sedang_mengerjakan' => 0, 'sudah_selesai' => 0, 'belum_hadir' => 0];
            $tglObj = $tanggal !== '' ? \Carbon\Carbon::parse($tanggal)->locale('id') : null;
        @endphp

        <div class="grid grid-4 mb-3">
            <div class="stat"><div class="stat-icon"><i class="ri-group-line"></i></div><div><div class="stat-value">{{ $ringkasan['total_siswa'] }}</div><div class="stat-label">Total Peserta Ruang</div></div></div>
            <div class="stat"><div class="stat-icon green"><i class="ri-user-follow-line"></i></div><div><div class="stat-value">{{ $ringkasan['hadir'] }}</div><div class="stat-label">Peserta Hadir</div></div></div>
            <div class="stat"><div class="stat-icon yellow"><i class="ri-time-line"></i></div><div><div class="stat-value">{{ $ringkasan['sedang_mengerjakan'] }}</div><div class="stat-label">Sedang Mengerjakan</div></div></div>
            <div class="stat"><div class="stat-icon green"><i class="ri-checkbox-circle-line"></i></div><div><div class="stat-value">{{ $ringkasan['sudah_selesai'] }}</div><div class="stat-label">Selesai · ({{ $ringkasan['belum_hadir'] }} Alfa)</div></div></div>
        </div>

        <div class="card card-accent">
            <div class="card-header">
                <form method="GET" action="{{ route('admin.cetak-dokumen.rekap-kehadiran') }}" class="filters">
                    <select name="paket_id" class="form-select" onchange="this.form.submit()">
                        @foreach($paketList as $p)
                            <option value="{{ $p->id }}" @selected($paket->id === $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </select>
                    <select name="tanggal" class="form-select" onchange="this.form.submit()">
                        @foreach($tanggalList as $tgl)
                            <option value="{{ $tgl }}" @selected($tanggal === $tgl)>{{ \Carbon\Carbon::parse($tgl)->translatedFormat('l, d M Y') }}</option>
                        @endforeach
                    </select>
                    <select name="ruang_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Ruangan ({{ $ruangList->count() }})</option>
                        @foreach($ruangList as $r)
                            <option value="{{ $r->id }}" @selected($ruangId === $r->id)>{{ $r->nama }} ({{ $r->siswa_count }})</option>
                        @endforeach
                    </select>
                    <button class="btn btn-soft btn-sm"><i class="ri-refresh-line"></i> Muat Ulang</button>
                </form>
                <div class="actions">
                    <a href="{{ route('admin.cetak-dokumen.index', ['paket_id' => $paket->id]) }}" class="btn btn-outline btn-sm">
                        <i class="ri-arrow-left-line"></i> Pusat Cetak Dokumen
                    </a>
                </div>
            </div>

            <div class="card-toolbar">
                <div class="text-xs text-muted">
                    Menampilkan rekapan seluruh ruangan &amp; seluruh mata pelajaran pada tanggal <strong>{{ $tglObj?->translatedFormat('l, d M Y') ?? '-' }}</strong>.
                </div>
                <div class="actions">
                    <a href="{{ route('admin.cetak-dokumen.daftar-hadir', array_filter(['paket_id' => $paket->id, 'mode' => 'per_ruang', 'ruang_id' => $ruangId, 'tanggal' => $tanggal])) }}" target="_blank" class="btn btn-green btn-sm">
                        <i class="ri-printer-line"></i> Cetak Per Ruangan (1 Lembar/Ruang)
                    </a>
                    <a href="{{ route('admin.cetak-dokumen.daftar-hadir', array_filter(['paket_id' => $paket->id, 'mode' => 'rekap_semua', 'ruang_id' => $ruangId, 'tanggal' => $tanggal])) }}" target="_blank" class="btn btn-primary btn-sm">
                        <i class="ri-printer-line"></i> Cetak Rekapan Semua Ruangan
                    </a>
                </div>
            </div>

            @if(empty($barisSemua))
                <div class="card-body">
                    <div class="empty-state">
                        <i class="ri-building-2-line"></i>
                        <div class="fw-700">Belum Ada Siswa di Ruang Ujian</div>
                        <p class="text-sm text-muted">Tempatkan siswa ke ruang ujian paket ini melalui menu <strong>Kelola Ruangan</strong>.</p>
                        <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-primary btn-sm mt-2"><i class="ri-building-2-line"></i> Kelola Ruangan</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('admin.cetak-dokumen.simpan-kehadiran') }}">
                    @csrf
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th rowspan="3" style="width: 42px; text-align: center;">NO</th>
                                    <th rowspan="3" style="min-width: 170px;">Nama</th>
                                    <th rowspan="3" style="min-width: 85px;">Kelas</th>
                                    <th rowspan="3" style="min-width: 100px;">Ruangan</th>
                                    <th colspan="{{ max(count($kolomMapel), 1) }}" style="text-align: center;">
                                        {{ $tglObj ? 'Hari ' . $tglObj->translatedFormat('l, j F Y') : 'Jadwal Ujian' }}
                                    </th>
                                </tr>
                                <tr>
                                    <th colspan="{{ max(count($kolomMapel), 1) }}" style="text-align: center;">Mata Pelajaran</th>
                                </tr>
                                <tr>
                                    @forelse($kolomMapel as $km)
                                        <th style="text-align: center; min-width: 120px;">
                                            {{ $km['label'] }}
                                            @if(! empty($km['waktu_mulai']))
                                                <div class="text-xs text-muted" style="font-weight: 500;">{{ $km['waktu_mulai'] }}–{{ $km['waktu_selesai'] }}</div>
                                            @endif
                                        </th>
                                    @empty
                                        <th style="text-align: center;">Belum ada mapel</th>
                                    @endforelse
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($barisSemua as $idx => $row)
                                <tr>
                                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-600">{{ $row['siswa']->name }}</div>
                                        <div class="text-xs text-muted mono">{{ $row['siswa']->nisn ?: $row['siswa']->username }}</div>
                                    </td>
                                    <td>{{ $row['kelas_nama'] }}</td>
                                    <td><span class="badge">{{ $row['ruang_nama'] }}</span></td>
                                    @forelse($kolomMapel as $km)
                                        @php $cell = $row['sel'][$km['key']] ?? null; @endphp
                                        <td class="text-center">
                                            @if(! $cell || ! $cell['wajib'])
                                                <span class="text-muted">–</span>
                                            @else
                                                <div class="flex items-center gap-1 wrap" style="justify-content: center;">
                                                    @if($cell['live'] === 'selesai')
                                                        <span class="badge badge-green">{{ $cell['label'] }} (Selesai)</span>
                                                    @elseif($cell['live'] === 'mengerjakan')
                                                        <span class="badge badge-yellow">{{ $cell['label'] }} (Aktif)</span>
                                                    @else
                                                        <span class="badge {{ $cell['status'] === 'hadir' ? 'badge-green' : ($cell['status'] === 'alfa' ? 'badge-red' : 'badge-blue') }}">{{ $cell['label'] }}</span>
                                                    @endif
                                                    @if($bisaSimpanKehadiran && $cell['ujian_id'])
                                                        <select name="status[{{ $row['siswa']->id }}][{{ $cell['ujian_id'] }}]" class="form-select" style="width: auto; min-width: 90px; min-height: 28px; font-size: .74rem; padding: .15rem 1.4rem .15rem .4rem;">
                                                            <option value="otomatis" @selected($cell['manual'] === null)>Otomatis</option>
                                                            @foreach(\App\Models\KehadiranUjian::STATUS as $stKey => $stLbl)
                                                                <option value="{{ $stKey }}" @selected($cell['manual'] === $stKey)>{{ $stLbl }}</option>
                                                            @endforeach
                                                        </select>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    @empty
                                        <td class="text-center text-muted">–</td>
                                    @endforelse
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($bisaSimpanKehadiran && ! empty($kolomMapel))
                        <div class="card-body flex items-center justify-between gap-2 wrap" style="background: var(--gray-50); border-top: 1px solid var(--gray-200);">
                            <span class="text-xs text-muted">Perubahan status langsung memperbarui hasil cetak Daftar Hadir Per Ruangan dan Rekapan Semua Ruangan.</span>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="ri-save-line"></i> Simpan Penyesuaian Kehadiran</button>
                        </div>
                    @endif
                </form>
            @endif
        </div>
    @endif
@endsection
