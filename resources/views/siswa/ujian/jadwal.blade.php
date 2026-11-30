@extends('layouts.app')

@section('title', 'Jadwal Ujian Saya')
@section('page-title', 'Jadwal Ujian')
@section('page-subtitle', $user->kelas?->nama ?? 'Siswa')

@push('styles')
<style>
    @media print {
        @page { size: 215mm 330mm portrait; margin: 12mm 15mm; }
        body { background: #fff !important; }
        .sidebar, .topbar, .site-footer, .bottom-nav, .sim-banner, .no-print, .alert { display: none !important; }
        .app, .main, .content { display: block !important; padding: 0 !important; margin: 0 !important; width: 100% !important; }
        .jadwal-print-wrapper { box-shadow: none !important; border: none !important; padding: 0 !important; }
        .kop-print { display: flex !important; }
    }
    .kop-print {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        border-bottom: 3px double #1e3a8a;
        padding-bottom: 12px;
        margin-bottom: 15px;
    }
    .kop-print img { width: 50px; height: 50px; object-fit: contain; }
    .kop-text { text-align: center; flex: 1; }
    .kop-text .org { font-size: 12px; font-weight: 600; color: #4b5563; }
    .kop-text .inst { font-size: 17px; font-weight: 800; color: #1e3a8a; }
    .kop-text .sub { font-size: 11px; color: #6b7280; }
</style>
@endpush

@section('content')
    @php
        $alasanBlokir = $user->alasanDibatasiUjian();
    @endphp

    @if($alasanBlokir)
        <div class="alert alert-danger mb-3 no-print">
            <i class="ri-error-warning-line"></i>
            <div>
                <strong>Pemberitahuan Pembatasan Ujian:</strong>
                <div class="mt-1">{{ $alasanBlokir }}</div>
            </div>
        </div>
    @endif

    @if(empty($jenisList))
        <div class="card card-accent no-print">
            <div class="card-body">
                <div class="empty-state">
                    <i class="ri-calendar-line"></i>
                    <div class="fw-700">Belum Ada Jadwal Ujian untuk Kelas Anda</div>
                    <p class="text-sm text-muted">Jadwal ujian akan muncul di sini segera setelah diterbitkan oleh Panitia / Guru.</p>
                </div>
            </div>
        </div>
    @else
        <div class="card card-accent mb-3 no-print">
            <div class="tabs" role="tablist">
                @foreach($jenisList as $k => $info)
                    <a href="{{ route('siswa.ujian.jadwal', ['jenis' => $k]) }}" class="{{ $jenisTerpilih === $k ? 'active' : '' }}">
                        <i class="ri-calendar-event-line"></i> Jadwal {{ $k }} — {{ $info['label'] }}
                        <span class="cnt">{{ $info['count'] }} mapel</span>
                    </a>
                @endforeach
            </div>

            <div class="card-header">
                <div class="text-sm text-muted">
                    <i class="ri-information-line text-blue"></i>
                    Jadwal pelaksanaan <strong>{{ \App\Models\Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih }} ({{ $jenisTerpilih }})</strong> untuk Kelas <strong>{{ $user->kelas?->nama ?? '-' }}</strong>.
                </div>
                <div class="actions">
                    <a href="{{ route('siswa.kartu-ujian') }}" class="btn btn-outline btn-sm">
                        <i class="ri-id-card-line"></i> Kartu Ujian Saya
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="ri-printer-line"></i> Cetak Jadwal {{ $jenisTerpilih }}
                    </button>
                </div>
            </div>
        </div>

        @php $cfgJadwalSiswa = \App\Models\PengaturanSekolah::semua(); @endphp
        <div class="card card-accent jadwal-print-wrapper">
            <div class="kop-print">
                <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK">
                <div class="kop-text">
                    <div class="org">SMK PLUS AL HILAL ARJAWINANGUN</div>
                    <div class="inst">JADWAL {{ strtoupper(\App\Models\Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih) }} ({{ strtoupper($jenisTerpilih) }})</div>
                    <div class="sub">Kelas: {{ $user->kelas?->nama ?? '-' }} &middot; Semester {{ $cfgJadwalSiswa['semester'] }} &middot; Tahun Ajaran {{ $cfgJadwalSiswa['tahun_ajaran'] }}</div>
                </div>
                <div style="width: 50px; flex-shrink: 0;" aria-hidden="true"></div>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 35px; text-align: center;">No</th>
                            <th style="width: 140px;">Hari &amp; Tanggal</th>
                            <th style="width: 130px; text-align: center;">Waktu (WIB)</th>
                            <th>Mata Pelajaran &amp; Keterangan</th>
                            <th style="width: 90px; text-align: center;">Durasi</th>
                            <th style="width: 70px; text-align: center;">KKM</th>
                            <th class="no-print text-right" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ujianList as $idx => $u)
                            @php
                                $dibatasi = $user->alasanDibatasiUjian($u);
                            @endphp
                            <tr>
                                <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                <td class="nowrap fw-600">
                                    {{ $u->waktu_mulai->translatedFormat('l, d M Y') }}
                                </td>
                                <td class="nowrap text-center text-sm">
                                    <span class="badge badge-blue mono">{{ $u->waktu_mulai->format('H:i') }} - {{ $u->waktu_selesai->format('H:i') }}</span>
                                </td>
                                <td>
                                    <div class="fw-700" style="color: var(--blue-700);">{{ $u->mapel?->nama ?? '-' }}</div>
                                    <div class="text-xs text-muted">{{ $u->judul }} &middot; <span class="mono">{{ $u->kode }}</span></div>
                                    @if($dibatasi)
                                        <div class="text-xs text-red fw-600 mt-1"><i class="ri-forbid-line"></i> Dibatasi: {{ $dibatasi }}</div>
                                    @endif
                                </td>
                                <td class="text-center nowrap">{{ $u->durasi }} menit</td>
                                <td class="text-center"><span class="badge">{{ $u->kkm }}</span></td>
                                <td class="no-print text-right">
                                    @if($dibatasi)
                                        <span class="badge badge-red" title="{{ $dibatasi }}">Dibatasi</span>
                                    @elseif(! $u->is_active)
                                        <span class="badge" title="Ujian dijadwalkan, menunggu diaktifkan oleh Panitia/Guru">Menunggu Aktif</span>
                                    @elseif($u->bisaDikerjakan())
                                        <a href="{{ route('siswa.ujian.konfirmasi', $u) }}" class="btn btn-green btn-sm">
                                            <i class="ri-play-circle-line"></i> Kerjakan
                                        </a>
                                    @else
                                        <a href="{{ route('siswa.ujian.konfirmasi', $u) }}" class="btn btn-outline btn-sm">
                                            Detail
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty">Tidak ada jadwal ujian pada kategori ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer no-print flex items-center justify-between text-xs text-muted" style="padding: .75rem 1.25rem;">
                <div>Total <strong>{{ $ujianList->count() }}</strong> mata pelajaran terjadwal pada <strong>{{ $jenisTerpilih }}</strong>.</div>
                <div><a href="{{ route('siswa.ujian.index') }}" class="text-blue fw-600"><i class="ri-arrow-left-line"></i> Kembali ke Menu Ujian</a></div>
            </div>
        </div>
    @endif
@endsection
