@extends('layouts.app')

@section('title', 'Kartu Ujian Saya')
@section('page-title', 'Kartu Peserta Ujian Saya')
@section('page-subtitle', $user->kelas?->nama ?? 'Siswa')

@push('styles')
    @include('partials.kartu-ujian-styles')
@endpush

@section('content')
    @if(empty($jenisTersedia))
        <div class="card card-accent no-print">
            <div class="card-body">
                <div class="empty-state" style="padding: 2rem 1rem;">
                    <i class="ri-id-card-line" style="font-size: 2.75rem; color: var(--blue-600);"></i>
                    <div class="fw-700 mt-2 mb-1">Belum Ada Jadwal Ujian untuk Kelas Anda</div>
                    <p class="text-sm text-muted" style="max-width: 460px; margin: 0 auto;">
                        Kartu peserta ujian akan otomatis tersedia untuk dilihat dan dicetak begitu jadwal ujian (seperti PTS, PAS, PAT, atau Ulangan Harian) dibuat oleh Guru/Panitia untuk kelas <strong>{{ $user->kelas?->nama ?? '-' }}</strong>.
                    </p>
                </div>
            </div>
        </div>
    @else
        <div class="card card-accent mb-3 no-print">
            <div class="tabs" role="tablist">
                @foreach($jenisTersedia as $kode => $info)
                    <a href="{{ route('siswa.kartu-ujian', ['jenis' => $kode]) }}"
                       class="{{ $jenisTerpilih === $kode ? 'active' : '' }}">
                        <i class="ri-id-card-line"></i>
                        Kartu {{ $kode }} — {{ $info['label'] }}
                        <span class="cnt">{{ $info['jumlah_ujian'] }} mapel</span>
                    </a>
                @endforeach
            </div>
            <div class="card-header">
                <div class="text-sm text-muted">
                    <i class="ri-information-line text-blue"></i>
                    Kartu ujian cadangan ini dapat Anda cetak apabila kartu fisik Anda tertinggal atau hilang. Username &amp; password dikelola oleh Admin.
                </div>
                <div class="actions">
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="ri-printer-line"></i> Cetak Kartu Ujian {{ $jenisTerpilih }}
                    </button>
                </div>
            </div>
        </div>

        <div style="max-width: 480px;">
            @include('partials.kartu-ujian-item', [
                'siswa' => $user,
                'daftarUjian' => $ujianAktif,
                'jenisTerpilih' => $jenisTerpilih,
            ])
        </div>
    @endif
@endsection

