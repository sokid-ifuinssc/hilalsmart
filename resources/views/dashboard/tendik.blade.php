@extends('layouts.app')

@section('title', 'Dashboard Tendik')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Tenaga Kependidikan')

@section('content')
    <div class="hero">
        <h2>Selamat datang, {{ $user->name }} 👋</h2>
        <p>Anda masuk sebagai tenaga kependidikan SMK Plus Al Hilal.</p>
    </div>

    <div class="card card-accent-yellow">
        <div class="card-body">
            <div class="empty-state">
                <i class="ri-shield-user-line"></i>
                <div class="fw-700" style="color: var(--gray-900); font-size: 1rem; margin-bottom: .25rem;">Menu Admin Belum Diaktifkan</div>
                <p class="text-sm" style="max-width: 460px; margin: 0 auto;">Akun Tendik bisa diberi hak akses Admin oleh Superadmin untuk membantu mengelola pengguna, ruang ujian, kartu peserta, dan jadwal. Hubungi Superadmin jika Anda membutuhkannya.</p>
                <div class="flex gap-2 justify-center mt-3 wrap">
                    <a href="{{ route('profil') }}" class="btn btn-outline btn-sm"><i class="ri-user-settings-line"></i> Profil Saya</a>
                    <a href="{{ route('tentang') }}" class="btn btn-soft btn-sm"><i class="ri-information-line"></i> Panduan Aplikasi</a>
                </div>
            </div>
        </div>
    </div>
@endsection

