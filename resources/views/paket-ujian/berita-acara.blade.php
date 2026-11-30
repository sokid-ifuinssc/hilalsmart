@extends('layouts.print')

@section('title', 'Berita Acara ' . $paket->nama)
@section('toolbar-title', 'Berita Acara ' . $paket->nama . ' — ' . \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y'))

@section('body')
    @php
        $cfg = \App\Models\PengaturanSekolah::semua();
        $labelPanitia = \App\Models\PengaturanSekolah::labelPanitiaUjian($paket->jenis, $cfg['semester'], $cfg['tahun_ajaran'], $paket->nama);
    @endphp
    @forelse($jadwal as $j)
        @php
            $ba = $acara[$j->ruang_ujian_id] ?? null;
            $siswaRuang = $j->ruang?->siswa ?? collect();
            $total = $siswaRuang->count();
            $siswaIdsRuang = $siswaRuang->pluck('id');
            $kelasRuang = $siswaRuang->pluck('kelas_id')->filter()->unique();
            $mapelRuang = $ujianHari
                ->filter(fn ($u) => $u->diikutiOlehKelompok($siswaIdsRuang, $kelasRuang))
                ->sortBy('waktu_mulai');
            $tidakHadir = $ba?->jumlah_tidak_hadir;
        @endphp
        <div class="page">
            @include('partials.kop-surat-resmi', ['kompetensi' => $kompetensi ?? app(\App\Services\DaftarHadirService::class)->daftarKompetensiKeahlian()])

            <div class="doc-title">
                <h2>BERITA ACARA PELAKSANAAN {{ strtoupper($paket->nama) }}</h2>
                <div class="meta">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</div>
            </div>

            <table class="noborder" style="margin-bottom: 10px;">
                <tr><td style="width: 170px;">Ruang</td><td style="width: 10px;">:</td><td><strong>{{ $j->ruang?->nama ?? '-' }}</strong></td></tr>
                <tr><td>Pengawas</td><td>:</td><td>
                    @if($j->pengawas)
                        <strong>{{ $j->pengawas->name }}</strong>
                        @if($j->pengawasSemula) <em>(menggantikan {{ $j->pengawasSemula->name }})</em> @endif
                    @else
                        ................................................
                    @endif
                </td></tr>
                <tr><td>Status Kehadiran Pengawas</td><td>:</td><td>{{ $j->pengawas ? (\App\Models\PengawasJadwal::STATUS[$j->status] ?? $j->status) . ($j->absen_at ? ' (' . $j->absen_at->format('H:i') . ')' : '') : '................................................' }}</td></tr>
                <tr><td>Jumlah Peserta</td><td>:</td><td>{{ $total }} siswa</td></tr>
                <tr><td>Hadir</td><td>:</td><td>{{ $ba ? max($total - (int) $tidakHadir, 0) . ' siswa' : '.......... siswa' }}</td></tr>
                <tr><td>Tidak Hadir</td><td>:</td><td>{{ $ba ? ((int) $tidakHadir) . ' siswa' : '.......... siswa' }}</td></tr>
            </table>

            <table style="margin-bottom: 10px;">
                <thead><tr><th style="width: 40px;">No</th><th style="width: 130px;">Waktu</th><th>Mata Pelajaran</th></tr></thead>
                <tbody>
                @forelse($mapelRuang->values() as $i => $u)
                    <tr>
                        <td style="text-align: center;">{{ $i + 1 }}</td>
                        <td style="text-align: center;">{{ $u->waktu_mulai?->format('H:i') ?? '-' }} – {{ $u->waktu_selesai?->format('H:i') ?? '-' }}</td>
                        <td>{{ $u->mapel?->nama ?? $u->judul }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align: center;">Tidak ada mapel pada hari ini</td></tr>
                @endforelse
                </tbody>
            </table>

            <table class="noborder">
                <tr><td style="width: 170px; vertical-align: top;">Peserta Tidak Hadir</td><td style="width: 10px; vertical-align: top;">:</td><td>{!! $ba?->nama_tidak_hadir ? nl2br(e($ba->nama_tidak_hadir)) : ($j->pengawas ? '-' : '........................................................................................................') !!}</td></tr>
                <tr><td style="vertical-align: top;">Catatan / Kejadian</td><td style="vertical-align: top;">:</td><td>{!! $ba?->catatan ? nl2br(e($ba->catatan)) : ($j->pengawas ? 'Ujian berjalan dengan tertib.' : '........................................................................................................') !!}</td></tr>
            </table>

            <div class="sign-row">
                <div class="sign-box">
                    <div>&nbsp;</div><div>{{ $labelPanitia }}</div>
                    <div class="sign-space"></div>
                    <div class="sign-line">{{ $cfg['nama_panitia'] }}</div>
                    @if(! empty($cfg['nip_panitia']))
                        <div style="font-size: 9pt;">NIP. {{ $cfg['nip_panitia'] }}</div>
                    @endif
                </div>
                <div class="sign-box">
                    <div>{{ $cfg['kota_surat'] }}, {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</div><div>Pengawas</div>
                    <div class="sign-space"></div>
                    <div class="sign-line">{{ $j->pengawas?->name ?: '........................................' }}</div>
                </div>
            </div>
        </div>
    @empty
        <p style="text-align: center; color: #6b7280;">Belum ada pengawas yang dijadwalkan pada tanggal ini.</p>
    @endforelse
@endsection
