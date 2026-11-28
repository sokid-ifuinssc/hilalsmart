@extends('layouts.app')

@section('title', 'Mata Pelajaran Saya')
@section('page-title', 'Mata Pelajaran Saya')
@section('page-subtitle', $user->kelas ? 'Kelas ' . $user->kelas->nama . ($user->kelas->jurusan ? ' · ' . $user->kelas->jurusan->nama : '') : 'SMK Plus Al Hilal')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari mata pelajaran saya…" value="{{ request('q') }}">
                </div>
                <button class="btn btn-soft btn-sm"><i class="ri-search-line"></i> Cari</button>
                @if(request()->filled('q'))
                    <a href="{{ route('siswa.mapel') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <span class="text-xs text-muted">{{ $mapel->count() }} mata pelajaran</span>
        </div>
    </div>

    <div class="card-list">
        @forelse($mapel as $m)
            @php $jmlUjian = (int) ($ujianPerMapel[$m->id] ?? 0); @endphp
            <div class="mapel-card">
                <div class="head">
                    <div class="flex items-center gap-2">
                        <div class="mapel-ico"><i class="ri-book-2-line"></i></div>
                        <div>
                            <div class="title">{{ $m->nama }}</div>
                            <div class="mk"><span class="mono">{{ $m->kode }}</span> &middot; {{ \App\Models\Mapel::punyaKolomEskul() && \App\Models\Eskul::punyaTabel() && $m->eskul ? 'Eskul: ' . $m->eskul->nama : $m->jurusan_label }}</div>
                        </div>
                    </div>
                    @if(\App\Models\Mapel::punyaKolomEskul() && \App\Models\Eskul::punyaTabel() && $m->eskul)
                        <span class="badge badge-blue"><i class="ri-medal-line"></i> Eskul: {{ $m->eskul->nama }}</span>
                    @else
                        <span class="badge {{ $m->daftar_kode_jurusan ? 'badge-green' : 'badge-blue' }}">{{ $m->jurusan_label }}</span>
                    @endif
                </div>

                @if($m->kelas->isNotEmpty())
                    <div class="text-xs text-muted">Kelas: {{ $m->kelas->pluck('nama')->join(', ') }}</div>
                @endif

                @if($m->deskripsi)
                    <div class="desc">{{ $m->deskripsi }}</div>
                @endif

                <div class="guru-list">
                    <i class="ri-user-star-line"></i>
                    Guru: {{ $m->guru->isNotEmpty() ? $m->guru->pluck('name')->join(', ') : 'Tim Pengajar' }}
                </div>

                <div class="flex items-center justify-between" style="margin-top: auto; padding-top: .5rem; border-top: 1px solid var(--gray-100);">
                    <span class="text-xs text-muted">{{ $jmlUjian }} ujian aktif</span>
                    @if($jmlUjian > 0)
                        <a href="{{ route('siswa.ujian.index', ['mapel' => $m->id]) }}" class="btn btn-soft btn-sm"><i class="ri-edit-box-line"></i> Lihat Ujian</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="card span-2"><div class="card-body"><div class="empty-state"><i class="ri-book-read-line"></i>Belum ada mata pelajaran untuk kelas atau eskul Anda.</div></div></div>
        @endforelse
    </div>
@endsection
