@extends('layouts.app')

@section('title', 'Rekap Nilai Ujian')
@section('page-title', 'Rekap Nilai Ujian')
@section('page-subtitle', 'Daftar & Ekspor Nilai Peserta Ujian')

@section('content')
    <div class="grid grid-3 mb-3">
        <div class="stat"><div class="stat-icon"><i class="ri-file-check-line"></i></div><div><div class="stat-value">{{ $ringkas['jumlah'] }}</div><div class="stat-label">Ujian Selesai (sesuai filter)</div></div></div>
        <div class="stat"><div class="stat-icon yellow"><i class="ri-bar-chart-2-line"></i></div><div><div class="stat-value">{{ $ringkas['rata'] ?? '–' }}</div><div class="stat-label">Rata-rata Nilai</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-medal-line"></i></div><div><div class="stat-value">{{ $ringkas['tuntas'] }}</div><div class="stat-label">Peserta Tuntas (≥ KKM)</div></div></div>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari nama / NIS siswa…" value="{{ request('q') }}">
                </div>
                <select name="mapel" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua mapel</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" @selected(request('mapel') == $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
                <select name="ujian" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua ujian</option>
                    @foreach($ujianList as $u)
                        <option value="{{ $u->id }}" @selected(request('ujian') == $u->id)>{{ $u->judul }}</option>
                    @endforeach
                </select>
                <select name="jenis" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    @foreach(\App\Models\Ujian::JENIS as $k => $v)
                        <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected(request('kelas') == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'mapel', 'ujian', 'jenis', 'kelas', 'status']))
                    <a href="{{ route('nilai.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <a href="{{ route('nilai.export', request()->query()) }}" class="btn btn-green btn-sm">
                <i class="ri-file-excel-2-line"></i> Ekspor Excel
            </a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Ujian & Mapel</th>
                        <th>Waktu</th>
                        <th class="num">Pelanggaran</th>
                        <th class="num">Nilai</th>
                        <th class="text-right">Detail</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($hasil as $p)
                    <tr>
                        <td>
                            <div class="fw-600">{{ $p->user?->name ?? '-' }}</div>
                            <div class="text-xs text-muted mono">{{ $p->user?->username ?? '-' }}</div>
                        </td>
                        <td>{{ $p->user?->kelas?->nama ?? '–' }}</td>
                        <td>
                            <div class="fw-600">{{ $p->ujian?->judul ?? '-' }}</div>
                            <div class="text-xs text-muted">{{ $p->ujian?->mapel?->nama ?? '-' }} &middot; <span class="badge badge-yellow">{{ $p->ujian?->jenis ?? '-' }}</span></div>
                        </td>
                        <td class="text-sm nowrap">{{ $p->selesai_at?->format('d/m/Y H:i') ?? 'Berlangsung' }}</td>
                        <td class="num"><span class="badge {{ $p->pelanggaran > 0 ? 'badge-red' : '' }}">{{ $p->pelanggaran }}x</span></td>
                        <td class="num">
                            @if($p->isSelesai())
                                <span class="nilai-chip {{ $p->isTuntas() ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($p->nilai, 2, '.', ''), '0'), '.') }}</span>
                            @else
                                <span class="badge badge-yellow">Mengerjakan</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($p->ujian)
                                <a href="{{ route('ujian.peserta', [$p->ujian, $p]) }}" class="btn btn-soft btn-sm"><i class="ri-eye-line"></i> Lembar</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada rekap nilai ujian yang sesuai filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $hasil->links() }}
    </div>
@endsection

