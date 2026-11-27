@extends('layouts.app')

@section('title', 'Ruang Ujian — ' . $paket->nama)
@section('page-title', 'Ruang Ujian')
@section('page-subtitle', $paket->nama)

@section('content')
    <div class="flex items-center justify-between gap-2 mb-3 wrap">
        <div class="flex gap-2 wrap">
            <a href="{{ route('admin.paket-ujian.show', $paket) }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Paket Ujian</a>
            <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-user-star-line"></i> Atur Pengawas</a>
            <a href="{{ route('admin.monitoring-ruangan.index', ['paket_id' => $paket->id]) }}" class="btn btn-outline btn-sm"><i class="ri-radar-line"></i> Monitoring Ruangan</a>
        </div>
        @if(($paketList ?? collect())->count() > 1)
            <form method="GET" action="{{ route('admin.ruang-ujian.index') }}" class="filters">
                <select name="paket_id" class="form-select" onchange="this.form.submit()">
                    @foreach($paketList as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $paket->id)>Paket: {{ $p->nama }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Tambah Ruang</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.ruang.store', $paket) }}" class="filters" style="gap:.75rem;">
                @csrf
                <input type="text" name="nama" class="form-control" placeholder="Ruang 01" required>
                <input type="number" name="kapasitas" class="form-control" placeholder="Kapasitas (0 = bebas)" min="0" style="max-width:200px;">
                <button class="btn btn-primary"><i class="ri-add-line"></i> Tambah</button>
            </form>
        </div>
    </div>

    <div class="card card-accent">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Ruang</th><th class="num">Peserta</th><th class="num">Kapasitas</th><th>Kelas</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                @forelse($ruang as $r)
                    <tr>
                        <td><strong>{{ $r->nama }}</strong></td>
                        <td class="num">{{ $r->siswa->count() }}</td>
                        <td class="num">{{ $r->kapasitas ?: '∞' }}</td>
                        <td class="text-xs">{{ $r->siswa->pluck('kelas.nama')->unique()->filter()->implode(', ') ?: '-' }}</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <a class="btn btn-primary btn-sm" href="{{ route('admin.paket-ujian.ruang.show', [$paket, $r]) }}">Atur Siswa</a>
                            <form method="POST" action="{{ route('admin.paket-ujian.ruang.destroy', [$paket, $r]) }}" style="display:inline" onsubmit="return confirm('Hapus ruang?')">
                                @csrf @method('DELETE') <button class="btn btn-ghost btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada ruang.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body text-xs text-muted">{{ $sudahDitempatkan }} siswa sudah ditempatkan di ruang.</div>
    </div>
@endsection
