@extends('layouts.app')

@section('title', 'Mata Pelajaran')
@section('page-title', 'Semua Mata Pelajaran')
@section('page-subtitle', 'SMK Plus Al Hilal')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari mata pelajaran…" value="{{ request('q') }}">
                </div>
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kelas') === (string) $k->id)>
                            Kelas {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <select name="jurusan" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelompok mapel</option>
                    <option value="umum" @selected(request('jurusan') === 'umum')>Muatan Umum</option>
                    @foreach($jurusanList as $j)
                        <option value="{{ $j->id }}" @selected((string) request('jurusan') === (string) $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if($user->kelas_id && (string) request('kelas') !== (string) $user->kelas_id)
                    <a href="{{ route('siswa.mapel', ['kelas' => $user->kelas_id]) }}" class="btn btn-outline btn-sm">
                        <i class="ri-community-line"></i> Mapel Kelas Saya ({{ $user->kelas->nama }})
                    </a>
                @endif
                @if(request()->hasAny(['q', 'jurusan', 'kelas']))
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
                            <div class="mk"><span class="mono">{{ $m->kode }}</span> &middot; {{ $m->jurusan_label }}</div>
                        </div>
                    </div>
                    <span class="badge {{ $m->daftar_kode_jurusan ? 'badge-green' : 'badge-blue' }}">{{ $m->jurusan_label }}</span>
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
                    <span class="text-xs text-muted">{{ $jmlUjian }} ujian kelas kamu</span>
                    @if($jmlUjian > 0)
                        <a href="{{ route('siswa.ujian.index', ['mapel' => $m->id]) }}" class="btn btn-soft btn-sm"><i class="ri-edit-box-line"></i> Lihat Ujian</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="card span-2"><div class="card-body"><div class="empty-state"><i class="ri-book-read-line"></i>Tidak ada mata pelajaran ditemukan.</div></div></div>
        @endforelse
    </div>
@endsection
