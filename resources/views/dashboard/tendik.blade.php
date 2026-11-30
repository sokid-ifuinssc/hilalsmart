@extends('layouts.app')

@section('title', 'Dashboard Tendik')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Tenaga Kependidikan')

@section('content')
    <div class="hero">
        <h2>Selamat datang, {{ $user->name }} 👋</h2>
        <p>Anda masuk sebagai tenaga kependidikan SMK Plus Al Hilal.</p>
        @if(($tugasPengawasan ?? collect())->isNotEmpty())
            <div class="hero-actions">
                <a href="{{ route('guru.pengawasan.index') }}" class="btn btn-yellow">
                    <i class="ri-user-star-line"></i> Buka Tugas Pengawasan ({{ $tugasPengawasan->count() }})
                </a>
            </div>
        @endif
    </div>

    @if(($tugasPengawasan ?? collect())->isNotEmpty())
        <div class="card card-accent mb-3">
            <div class="card-header">
                <h2><i class="ri-user-star-line"></i> Tugas Pengawasan Ujian Saya</h2>
                <a href="{{ route('guru.pengawasan.index') }}" class="btn btn-primary btn-sm">
                    <i class="ri-arrow-right-line"></i> Kelola Pengawasan
                </a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Paket Ujian</th>
                            <th>Ruang</th>
                            <th>Status</th>
                            <th style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($tugasPengawasan as $j)
                        <tr>
                            <td class="nowrap">
                                <div class="fw-600">{{ $j->tanggal->translatedFormat('l, d M Y') }}</div>
                                @if($j->tanggal->isToday())
                                    <span class="badge badge-blue">Hari Ini</span>
                                @endif
                            </td>
                            <td>{{ $j->paket?->nama ?? '-' }}</td>
                            <td class="fw-600">{{ $j->ruang?->nama ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $j->status === 'hadir' ? 'badge-green' : ($j->status === 'tidak_hadir' ? 'badge-red' : 'badge-yellow') }}">
                                    {{ \App\Models\PengawasJadwal::STATUS[$j->status] ?? $j->status }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('guru.pengawasan.index') }}" class="btn btn-soft btn-sm">Buka</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card card-accent-yellow">
        <div class="card-body">
            <div class="empty-state">
                <i class="ri-shield-user-line"></i>
                <div class="fw-700" style="color: var(--gray-900); font-size: 1rem; margin-bottom: .25rem;">Menu Admin Belum Diaktifkan</div>
                <p class="text-sm" style="max-width: 460px; margin: 0 auto;">Akun Tendik bisa diberi hak akses Admin oleh Superadmin untuk membantu mengelola pengguna, ruang ujian, kartu peserta, dan jadwal. Hubungi Superadmin jika Anda membutuhkannya.</p>
                <div class="flex gap-2 justify-center mt-3 wrap">
                    <a href="{{ route('guru.pengawasan.index') }}" class="btn btn-primary btn-sm"><i class="ri-user-star-line"></i> Tugas Pengawasan</a>
                    <a href="{{ route('profil') }}" class="btn btn-outline btn-sm"><i class="ri-user-settings-line"></i> Profil Saya</a>
                    <a href="{{ route('tentang') }}" class="btn btn-soft btn-sm"><i class="ri-information-line"></i> Panduan Aplikasi</a>
                </div>
            </div>
        </div>
    </div>
@endsection
