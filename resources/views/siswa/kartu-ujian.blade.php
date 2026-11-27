@extends('layouts.app')

@section('title', 'Kartu Ujian Saya')
@section('page-title', 'Kartu Peserta Ujian Saya')
@section('page-subtitle', $user->kelas?->nama ?? 'Siswa')

@push('styles')
    @include('partials.kartu-ujian-styles')
@endpush

@section('content')
    @if($paketList->isEmpty())
        <div class="card card-accent no-print">
            <div class="card-body">
                <div class="empty-state" style="padding: 2rem 1rem;">
                    <i class="ri-id-card-line" style="font-size: 2.75rem; color: var(--blue-600);"></i>
                    <div class="fw-700 mt-2 mb-1">Belum Ada Jadwal Ujian untuk Kelas Anda</div>
                    <p class="text-sm text-muted" style="max-width: 460px; margin: 0 auto;">
                        Kartu peserta akan tersedia setelah panitia membuat paket ujian untuk kelas <strong>{{ $user->kelas?->nama ?? '-' }}</strong>.
                    </p>
                </div>
            </div>
        </div>
    @else
        <div class="card card-accent mb-3 no-print">
            <div class="tabs" role="tablist">
                @foreach($paketList as $p)
                    <a href="{{ route('siswa.kartu-ujian', ['paket_id' => $p->id]) }}" class="{{ $paket->id === $p->id ? 'active' : '' }}">
                        <i class="ri-id-card-line"></i> {{ $p->nama }}
                    </a>
                @endforeach
            </div>
            <div class="card-header">
                <div class="text-sm text-muted">
                    <i class="ri-information-line text-blue"></i>
                    Satu kartu ini berlaku untuk semua mapel pada {{ $paket->nama }} (jadwal dicetak terpisah). Username &amp; password dibuat Admin dan tidak bisa diubah.
                </div>
                <div class="actions">
                    <a href="{{ route('siswa.paket-ujian.jadwal', $paket) }}" target="_blank" class="btn btn-outline btn-sm">
                        <i class="ri-calendar-event-line"></i> Cetak Jadwal
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="ri-printer-line"></i> Cetak Kartu
                    </button>
                </div>
            </div>
        </div>

        <div style="max-width: 480px;">
            @include('partials.kartu-ujian-item', [
                'siswa' => $user,
                'paket' => $paket,
                'ruangSiswa' => $ruangSiswa,
            ])
        </div>
    @endif
@endsection
