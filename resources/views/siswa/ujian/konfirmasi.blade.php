@extends('layouts.app')

@section('title', 'Konfirmasi Ujian')
@section('page-title', 'Konfirmasi Ujian')
@section('page-subtitle', $ujian->judul)

@section('content')
    <div class="grid grid-2" style="align-items: start;">
        <div class="card card-accent">
            <div class="card-header">
                <h2><i class="ri-file-info-line"></i> Detail Ujian</h2>
                @include('partials.status-ujian', ['ujian' => $ujian])
            </div>
            <div class="card-body">
                <table class="table">
                    <tbody>
                        <tr><th style="width: 150px;">Judul Ujian</th><td class="fw-700">{{ $ujian->judul }}</td></tr>
                        <tr><th>Mata Pelajaran</th><td>{{ $ujian->mapel?->nama ?? '-' }} ({{ $ujian->mapel?->kode ?? '-' }})</td></tr>
                        <tr><th>Jenis</th><td><span class="badge badge-yellow">{{ $ujian->jenis_label }}</span></td></tr>
                        <tr><th>Jumlah Soal</th><td>{{ $ujian->soal_count }} butir soal</td></tr>
                        <tr><th>Durasi</th><td>{{ $ujian->durasi }} menit</td></tr>
                        <tr><th>KKM</th><td>{{ $ujian->kkm }}</td></tr>
                        <tr><th>Waktu Dibuka</th><td>{{ $ujian->waktu_mulai->translatedFormat('l, d M Y H:i') }} WIB</td></tr>
                        <tr><th>Waktu Ditutup</th><td>{{ $ujian->waktu_selesai->translatedFormat('l, d M Y H:i') }} WIB</td></tr>
                    </tbody>
                </table>
                @if($ujian->keterangan)
                    <div class="alert alert-info mt-3 mb-0"><i class="ri-information-line"></i><div>{{ $ujian->keterangan }}</div></div>
                @endif
            </div>
        </div>

        <div class="card card-accent-yellow">
            <div class="card-header"><h2><i class="ri-shield-check-line"></i> Tata Tertib & Keamanan Ujian</h2></div>
            <div class="card-body">
                <ul style="padding-left: 1.15rem; margin: 0 0 1.25rem; color: var(--gray-700);">
                    <li>Waktu ujian berjalan otomatis sejak tombol <strong>Mulai Ujian</strong> ditekan.</li>
                    <li>Jawaban tersimpan otomatis setiap kali memilih opsi atau mengetik jawaban essay.</li>
                    <li><strong>Jangan berpindah tab, membuka aplikasi lain, atau meminimalkan jendela ujian.</strong></li>
                    <li>Batas toleransi keluar layar adalah <strong>{{ $ujian->max_pelanggaran }} kali</strong>. Jika melewati batas, ujian dihentikan otomatis.</li>
                    <li>Junjung tinggi kejujuran: <em>Semangat Belajar, Maksimal Mengerjakan, Aktif Berpikir, Raih Prestasi, Tawadhu.</em></li>
                </ul>

                @if($attempt && ! $attempt->isSelesai())
                    <a href="{{ route('siswa.ujian.kerjakan', $ujian) }}" class="btn btn-yellow btn-block btn-lg">
                        <i class="ri-play-line"></i> Lanjutkan Mengerjakan Ujian
                    </a>
                @elseif($ujian->bisaDikerjakan())
                    <form action="{{ route('siswa.ujian.mulai', $ujian) }}" method="POST">
                        @csrf
                        <button class="btn btn-green btn-block btn-lg">
                            <i class="ri-play-circle-line"></i> Mulai Kerjakan Sekarang
                        </button>
                    </form>
                @else
                    <button class="btn btn-outline btn-block btn-lg" disabled>
                        Ujian belum dimulai atau sudah ditutup
                    </button>
                @endif

                <a href="{{ route('siswa.ujian.index') }}" class="btn btn-ghost btn-block mt-2"><i class="ri-arrow-left-line"></i> Kembali ke Daftar Ujian</a>
            </div>
        </div>
    </div>
@endsection

