@extends('layouts.app')

@section('title', 'Beranda')
@section('page-title', 'Beranda')
@section('page-subtitle', 'Siswa')

@section('content')
    <div class="hero">
        <h2>Halo, {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}! 👋</h2>
        <p>
            @if($user->kelas) Kelas {{ $user->kelas->nama }}{{ $user->kelas->jurusan ? ' · ' . $user->kelas->jurusan->nama : '' }}. @endif
            @if($stat['tersedia'] > 0) Ada <strong>{{ $stat['tersedia'] }} ujian</strong> yang menunggu kamu. Semangat!
            @else Belum ada ujian yang perlu dikerjakan saat ini. @endif
        </p>
        <div class="hero-actions">
            <a href="{{ route('siswa.ujian.index') }}" class="btn btn-yellow"><i class="ri-edit-box-line"></i> Lihat Ujian</a>
            <a href="{{ route('siswa.ujian.jadwal') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-calendar-event-line"></i> Jadwal Ujian</a>
            <a href="{{ route('siswa.kartu-ujian') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,.5); background: transparent; color: #fff;"><i class="ri-id-card-line"></i> Kartu Ujian Saya</a>
        </div>
    </div>

    @unless($user->kelas_id)
        <div class="alert alert-warn"><i class="ri-information-line"></i><div>Akun Anda belum terdaftar pada kelas mana pun, sehingga belum ada ujian yang tampil. Hubungi admin sekolah.</div></div>
    @endunless

    <div class="grid grid-4 mb-3">
        <div class="stat"><div class="stat-icon yellow"><i class="ri-time-line"></i></div><div><div class="stat-value">{{ $stat['tersedia'] }}</div><div class="stat-label">Ujian tersedia</div></div></div>
        <div class="stat"><div class="stat-icon"><i class="ri-checkbox-circle-line"></i></div><div><div class="stat-value">{{ $stat['diikuti'] }}</div><div class="stat-label">Ujian diikuti</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-bar-chart-2-line"></i></div><div><div class="stat-value">{{ $stat['rata'] ?? '–' }}</div><div class="stat-label">Rata-rata nilai</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-medal-line"></i></div><div><div class="stat-value">{{ $stat['tuntas'] }}</div><div class="stat-label">Tuntas (≥ KKM)</div></div></div>
    </div>

    <div class="card card-accent">
        <div class="card-header"><h2><i class="ri-edit-box-line"></i> Ujian untuk Kamu</h2><a href="{{ route('siswa.ujian.index') }}" class="btn btn-sm btn-outline">Semua ujian</a></div>
        <div class="card-body">
            @forelse($tersedia as $u)
                @php $a = $attempts->get($u->id); @endphp
                <div class="flex items-center justify-between gap-3 wrap" style="padding: .75rem 0; {{ ! $loop->last ? 'border-bottom: 1px solid var(--gray-200);' : '' }}">
                    <div style="min-width: 0;">
                        <div class="fw-700">{{ $u->judul }}</div>
                        <div class="text-sm text-muted">{{ $u->mapel?->nama ?? '-' }} · {{ $u->durasi }} menit · {{ $u->soal_count }} soal</div>
                        <div class="text-xs text-muted"><i class="ri-calendar-line"></i> {{ $u->waktu_mulai->translatedFormat('l, d M Y H:i') }} – {{ $u->waktu_selesai->format('H:i') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        @include('partials.status-ujian', ['ujian' => $u])
                        @if($a && ! $a->isSelesai())
                            <a href="{{ route('siswa.ujian.kerjakan', $u) }}" class="btn btn-sm btn-yellow"><i class="ri-play-line"></i> Lanjutkan</a>
                        @elseif($u->status_jadwal === 'berlangsung')
                            <a href="{{ route('siswa.ujian.konfirmasi', $u) }}" class="btn btn-sm btn-green"><i class="ri-play-circle-line"></i> Mulai</a>
                        @else
                            <a href="{{ route('siswa.ujian.konfirmasi', $u) }}" class="btn btn-sm btn-outline">Detail</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty-state"><i class="ri-emotion-happy-line"></i>Tidak ada ujian yang menunggu. Selamat belajar!</div>
            @endforelse
        </div>
    </div>

    <div class="card card-accent-green">
        <div class="card-header"><h2><i class="ri-award-line"></i> Nilai Terakhir</h2><a href="{{ route('siswa.nilai') }}" class="btn btn-sm btn-outline">Riwayat nilai</a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Ujian</th><th class="hide-sm">Mapel</th><th class="num">Nilai</th></tr></thead>
                <tbody>
                @forelse($riwayat as $r)
                    <tr>
                        <td><div class="fw-600">{{ $r->ujian?->judul ?? '-' }}</div><div class="text-xs text-muted">{{ $r->selesai_at?->translatedFormat('d M Y H:i') }}</div></td>
                        <td class="hide-sm">{{ $r->ujian?->mapel?->nama ?? '-' }}</td>
                        <td class="num">
                            @if($r->ujian?->tampilkan_nilai)
                                <span class="nilai-chip {{ $r->isTuntas() ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($r->nilai, 2, '.', ''), '0'), '.') }}</span>
                            @else <span class="text-muted text-xs">Disembunyikan</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada riwayat nilai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

