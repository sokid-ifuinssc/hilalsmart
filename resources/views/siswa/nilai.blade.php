@extends('layouts.app')

@section('title', 'Riwayat Nilai')
@section('page-title', 'Riwayat Nilai Ujian')
@section('page-subtitle', 'Daftar Nilai Ujian Saya')

@section('content')
    <div class="grid grid-4 mb-3">
        <div class="stat"><div class="stat-icon"><i class="ri-file-check-line"></i></div><div><div class="stat-value">{{ $ringkas['jumlah'] }}</div><div class="stat-label">Ujian Selesai</div></div></div>
        <div class="stat"><div class="stat-icon yellow"><i class="ri-bar-chart-2-line"></i></div><div><div class="stat-value">{{ $ringkas['rata'] ?? '–' }}</div><div class="stat-label">Rata-rata Nilai</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-medal-line"></i></div><div><div class="stat-value">{{ $ringkas['tuntas'] }}</div><div class="stat-label">Ujian Tuntas (≥ KKM)</div></div></div>
        <div class="stat"><div class="stat-icon green"><i class="ri-trophy-line"></i></div><div><div class="stat-value">{{ $ringkas['tertinggi'] ?? '–' }}</div><div class="stat-label">Nilai Tertinggi</div></div></div>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <select name="mapel" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua mata pelajaran</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" @selected(request('mapel') == $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
                <select name="jenis" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jenis ujian</option>
                    @foreach(\App\Models\Ujian::JENIS as $k => $v)
                        <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $k }} — {{ $v }}</option>
                    @endforeach
                </select>
                @if(request()->hasAny(['mapel', 'jenis']))
                    <a href="{{ route('siswa.nilai') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ujian</th>
                        <th>Mata Pelajaran</th>
                        <th>Waktu Selesai</th>
                        <th class="num">KKM</th>
                        <th class="num">Nilai</th>
                        <th>Status</th>
                        <th class="text-right">Detail</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($hasil as $p)
                    <tr>
                        <td>
                            <div class="fw-600">{{ $p->ujian?->judul ?? '-' }}</div>
                            <span class="badge badge-yellow">{{ $p->ujian?->jenis_label ?? '-' }}</span>
                        </td>
                        <td>{{ $p->ujian?->mapel?->nama ?? '-' }}</td>
                        <td class="nowrap text-sm">{{ $p->selesai_at?->translatedFormat('d M Y, H:i') }}</td>
                        <td class="num">{{ $p->ujian?->kkm ?? '-' }}</td>
                        <td class="num">
                            @if($p->ujian?->tampilkan_nilai)
                                <span class="nilai-chip {{ $p->isTuntas() ? 'ok' : 'no' }}">{{ rtrim(rtrim(number_format($p->nilai, 2, '.', ''), '0'), '.') }}</span>
                            @else
                                <span class="text-xs text-muted">Disembunyikan</span>
                            @endif
                        </td>
                        <td>
                            @if(! $p->ujian?->tampilkan_nilai)
                                <span class="badge">Menunggu rilis</span>
                            @elseif($p->isTuntas())
                                <span class="badge badge-green">Tuntas</span>
                            @else
                                <span class="badge badge-red">Belum Tuntas</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($p->ujian)
                                <a href="{{ route('siswa.ujian.hasil', $p->ujian) }}" class="btn btn-soft btn-sm"><i class="ri-eye-line"></i> Ringkasan</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada riwayat nilai ujian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

