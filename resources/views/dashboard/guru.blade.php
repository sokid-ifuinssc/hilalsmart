@extends('layouts.app')

@section('title', 'Dashboard Guru')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Guru')

@section('content')
    <div class="hero">
        <h2>Selamat datang, {{ $user->name }} 👋</h2>
        <p>Kelola bank soal &amp; ujian mandiri Anda. Ujian resmi dari Panitia (PTS/PAS/PAT) otomatis muncul di menu Kelola Ujian.</p>
        <div class="hero-actions">
            <a href="{{ route('ujian.index') }}" class="btn btn-yellow"><i class="ri-file-list-3-line"></i> Kelola Ujian</a>
            <a href="{{ route('soal.create') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-questionnaire-line"></i> Tambah Soal</a>
            <a href="{{ route('ujian.create') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-add-circle-line"></i> Buat Ujian Mandiri</a>
        </div>
    </div>

    <div class="grid grid-4 mb-3">
        <a href="{{ route('guru.mapel.index') }}" class="stat"><div class="stat-icon green"><i class="ri-book-open-line"></i></div><div><div class="stat-value">{{ $stat['mapel'] }}</div><div class="stat-label">Mapel Saya</div></div></a>
        <a href="{{ route('ujian.index') }}" class="stat"><div class="stat-icon"><i class="ri-file-list-3-line"></i></div><div><div class="stat-value">{{ $stat['ujian'] }}</div><div class="stat-label">Total Ujian</div></div></a>
        <a href="{{ route('ujian.index', ['status' => 'berlangsung']) }}" class="stat"><div class="stat-icon yellow"><i class="ri-broadcast-line"></i></div><div><div class="stat-value">{{ $stat['ujian_aktif'] }}</div><div class="stat-label">Sedang Berlangsung</div></div></a>
        <a href="{{ route('nilai.index') }}" class="stat"><div class="stat-icon green"><i class="ri-team-line"></i></div><div><div class="stat-value">{{ $stat['peserta'] }}</div><div class="stat-label">Hasil Ujian Masuk</div></div></a>
    </div>

    @if($mapel->isEmpty())
        <div class="alert alert-warn"><i class="ri-information-line"></i><div>Anda belum ditugaskan pada mata pelajaran apa pun. Hubungi admin untuk penugasan mapel.</div></div>
    @endif

    <div class="grid grid-2" style="align-items: start;">
        <div class="card card-accent">
            <div class="card-header"><h2><i class="ri-calendar-event-line"></i> Ujian Mapel Saya</h2><a href="{{ route('ujian.index') }}" class="btn btn-sm btn-outline">Semua Ujian</a></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Ujian</th><th>Jadwal</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($ujianTerbaru as $u)
                        <tr>
                            <td>
                                <a href="{{ route('ujian.hasil', $u) }}" class="fw-600">{{ $u->judul }}</a>
                                @unless($u->bolehDiaturOleh($user))
                                    <span class="badge badge-blue" style="margin-left: .25rem; font-size: .68rem;">Diatur Panitia</span>
                                @endunless
                                <div class="text-xs text-muted">{{ $u->mapel?->nama ?? '-' }} · {{ $u->soal_count }} soal · {{ $u->peserta_count }} peserta</div>
                                <div class="flex gap-1 wrap mt-1">
                                    <a href="{{ route('ujian.soal', $u) }}" class="btn btn-soft btn-sm" style="padding: .15rem .45rem; font-size: .72rem;">Kelola Soal</a>
                                    <a href="{{ route('ujian.preview', $u) }}" class="btn btn-ghost btn-sm" style="padding: .15rem .45rem; font-size: .72rem;">Pratinjau</a>
                                    <a href="{{ route('ujian.hasil', $u) }}" class="btn btn-ghost btn-sm" style="padding: .15rem .45rem; font-size: .72rem;">Hasil</a>
                                </div>
                            </td>
                            <td class="nowrap text-sm">{{ $u->waktu_mulai->translatedFormat('d M Y') }}<div class="text-xs text-muted">{{ $u->waktu_mulai->format('H:i') }}</div></td>
                            <td>@include('partials.status-ujian', ['ujian' => $u])</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">Belum ada ujian untuk mapel Anda.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-accent-green">
            <div class="card-header"><h2><i class="ri-award-line"></i> Nilai Terbaru Siswa</h2><a href="{{ route('nilai.index') }}" class="btn btn-sm btn-outline">Rekap Nilai</a></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Siswa</th><th>Ujian</th><th class="num">Nilai</th></tr></thead>
                    <tbody>
                    @forelse($hasilTerbaru as $h)
                        <tr>
                            <td><div class="fw-600">{{ $h->user?->name ?? '-' }}</div><div class="text-xs text-muted">{{ $h->user?->kelas?->nama ?? '-' }}</div></td>
                            <td class="text-sm">{{ $h->ujian?->judul ?? '-' }}<div class="text-xs text-muted">{{ $h->ujian?->mapel?->nama ?? '-' }}</div></td>
                            <td class="num"><span class="nilai-chip {{ $h->isTuntas() ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($h->nilai, 2, '.', ''), '0'), '.') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">Belum ada nilai ujian yang masuk.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

