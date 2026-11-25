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
                <div class="fw-700" style="color: var(--gray-900); font-size: 1rem; margin-bottom: .25rem;">Akses admin belum diberikan</div>
                <p class="text-sm" style="max-width: 460px; margin: 0 auto;">Akun tendik dapat ditunjuk sebagai admin oleh superadmin untuk mengelola data pengguna, jurusan, kelas, mata pelajaran, dan ujian. Hubungi superadmin bila Anda memerlukan akses tersebut.</p>
                <a href="{{ route('profil') }}" class="btn btn-outline btn-sm mt-3"><i class="ri-user-settings-line"></i> Profil Saya</a>
            </div>
        </div>
    </div>
@endsection

