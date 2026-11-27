@extends('layouts.app')

@section('title', 'Paket Ujian')
@section('page-title', 'Paket Ujian')
@section('page-subtitle', 'PTS / PAS / PAT: banyak mapel dalam satu kegiatan')

@section('content')
    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Buat Paket Ujian Baru</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.store') }}" class="filters" style="gap:.75rem;flex-wrap:wrap;">
                @csrf
                <input type="text" name="nama" class="form-control" placeholder="Nama, mis. PTS Ganjil 2026/2027" required style="min-width:260px;">
                <select name="jenis" class="form-select" required>
                    @foreach($jenisList as $kode => $label)
                        <option value="{{ $kode }}" @selected($kode === 'PTS')>{{ $kode }} — {{ $label }}</option>
                    @endforeach
                </select>
                <input type="text" name="tahun_ajaran" class="form-control" value="{{ $pengaturan['tahun_ajaran'] ?? '' }}" placeholder="Tahun ajaran 2026/2027" style="max-width:170px;">
                <select name="semester" class="form-select" style="max-width:150px;">
                    @foreach(\App\Models\PengaturanSekolah::SEMESTER as $sk => $sl)
                        <option value="{{ $sk }}" @selected(($pengaturan['semester'] ?? 'Ganjil') === $sk)>Semester {{ $sl }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary"><i class="ri-add-line"></i> Buat Paket</button>
            </form>
        </div>
    </div>

    <div class="card card-accent">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama Paket</th><th>Jenis</th><th class="num">Mapel</th><th class="num">Ruang</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                @forelse($paketList as $p)
                    <tr>
                        <td><strong>{{ $p->nama }}</strong><div class="text-xs text-muted">TP {{ $p->tahun_ajaran ?: '-' }}</div></td>
                        <td>{{ $p->jenis }}</td>
                        <td class="num">{{ $p->ujian_count }}</td>
                        <td class="num">{{ $p->ruang_count }}</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <a class="btn btn-soft btn-sm" href="{{ route('admin.paket-ujian.show', $p) }}">Mapel &amp; Jadwal</a>
                            <a class="btn btn-soft btn-sm" href="{{ route('admin.paket-ujian.ruang.index', $p) }}">Ruang</a>
                            <a class="btn btn-soft btn-sm" href="{{ route('admin.paket-ujian.pengawas.index', $p) }}">Pengawas</a>
                            <a class="btn btn-outline btn-sm" href="{{ route('admin.paket-ujian.cetak-jadwal', $p) }}" target="_blank"><i class="ri-calendar-event-line"></i> Cetak Jadwal</a>
                            <a class="btn btn-primary btn-sm" href="{{ route('admin.kartu-ujian.index', ['paket_id' => $p->id]) }}">Kartu</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada paket ujian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
