@extends('layouts.app')

@section('title', $paket->nama)
@section('page-title', $paket->nama)
@section('page-subtitle', 'Atur mapel, jadwal & jam istirahat')

@section('content')
    <div class="flex gap-2 mb-3 wrap">
        <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Semua paket</a>
        <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-building-line"></i> Ruang</a>
        <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-user-star-line"></i> Pengawas</a>
        <a href="{{ route('admin.paket-ujian.cetak-jadwal', $paket) }}" target="_blank" class="btn btn-outline btn-sm"><i class="ri-calendar-event-line"></i> Cetak Jadwal</a>
        <a href="{{ route('admin.kartu-ujian.index', ['paket_id' => $paket->id]) }}" class="btn btn-primary btn-sm"><i class="ri-id-card-line"></i> Cetak Kartu</a>
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Jadwal Mapel ({{ $paket->ujian->count() }})</strong></div>
        <form method="POST" action="{{ route('admin.paket-ujian.jadwal', $paket) }}">
            @csrf @method('PUT')
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Mapel</th><th>Kelas</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th><th></th></tr></thead>
                    <tbody>
                    @forelse($paket->ujian as $u)
                        <tr>
                            <td><strong>{{ $u->mapel?->nama ?? $u->judul }}</strong><div class="text-xs text-muted">{{ $u->judul }}</div></td>
                            <td class="text-xs">{{ $u->kelas->pluck('nama')->implode(', ') ?: '-' }}</td>
                            <td><input type="date" class="form-control" name="jadwal[{{ $u->id }}][tanggal]" value="{{ $u->waktu_mulai->toDateString() }}" required></td>
                            <td><input type="time" class="form-control" name="jadwal[{{ $u->id }}][mulai]" value="{{ $u->waktu_mulai->format('H:i') }}" required></td>
                            <td><input type="time" class="form-control" name="jadwal[{{ $u->id }}][selesai]" value="{{ $u->waktu_selesai->format('H:i') }}" required></td>
                            <td><button type="submit" form="detach{{ $u->id }}" class="btn btn-ghost btn-sm" onclick="return confirm('Keluarkan mapel dari paket?')">Keluarkan</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada mapel. Tambahkan dari daftar di bawah.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($paket->ujian->isNotEmpty())
                <div class="card-body"><button class="btn btn-primary"><i class="ri-save-line"></i> Simpan Jadwal</button></div>
            @endif
        </form>
        @foreach($paket->ujian as $u)
            <form id="detach{{ $u->id }}" method="POST" action="{{ route('admin.paket-ujian.detach', [$paket, $u]) }}">@csrf @method('DELETE')</form>
        @endforeach
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Pengaturan Paket &amp; Jam Istirahat</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.update', $paket) }}">
                @csrf @method('PUT')
                <div class="filters" style="gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
                    <input type="text" name="nama" class="form-control" value="{{ $paket->nama }}" required style="min-width:260px;">
                    <select name="jenis" class="form-select">
                        @foreach($jenisList as $kode => $label)
                            <option value="{{ $kode }}" @selected($paket->jenis === $kode)>{{ $kode }} — {{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="tahun_ajaran" class="form-control" value="{{ $paket->tahun_ajaran }}" placeholder="2026/2027" style="max-width:160px;">
                </div>
                <div class="text-xs text-muted mb-1">Istirahat otomatis disisipkan di jadwal cetak bila jamnya jatuh di antara dua mapel pada hari yang sama.</div>
                @php $ist = array_pad($paket->istirahat ?? [], 3, ['label' => '', 'mulai' => '', 'selesai' => '']); @endphp
                @foreach($ist as $i => $r)
                    <div class="filters" style="gap:.5rem;margin-bottom:.5rem;">
                        <input type="text" class="form-control" name="istirahat[{{ $i }}][label]" value="{{ $r['label'] ?? '' }}" placeholder="Istirahat" style="max-width:200px;">
                        <input type="time" class="form-control" name="istirahat[{{ $i }}][mulai]" value="{{ $r['mulai'] ?? '' }}">
                        <span>s/d</span>
                        <input type="time" class="form-control" name="istirahat[{{ $i }}][selesai]" value="{{ $r['selesai'] ?? '' }}">
                    </div>
                @endforeach
                <button class="btn btn-primary mt-2"><i class="ri-save-line"></i> Simpan Pengaturan</button>
            </form>
        </div>
    </div>

    <div class="card card-accent">
        <div class="card-header"><strong>Tambah Mapel ke Paket</strong></div>
        <form method="POST" action="{{ route('admin.paket-ujian.attach', $paket) }}">
            @csrf
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="sel"><input type="checkbox" data-check-all=".pick" aria-label="Pilih semua"></th><th>Ujian</th><th>Kelas</th><th>Paket Saat Ini</th></tr></thead>
                    <tbody>
                    @forelse($tersedia as $u)
                        <tr>
                            <td class="sel"><input type="checkbox" class="pick" name="ujian_ids[]" value="{{ $u->id }}"></td>
                            <td><strong>{{ $u->mapel?->nama ?? '-' }}</strong><div class="text-xs text-muted">{{ $u->judul }}</div></td>
                            <td class="text-xs">{{ $u->kelas->pluck('nama')->implode(', ') ?: '-' }}</td>
                            <td class="text-xs">{{ $u->paket?->nama ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Semua ujian sudah ada di paket ini. Buat ujian per mapel di menu Kelola Ujian.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($tersedia->isNotEmpty())
                <div class="card-body"><button class="btn btn-primary"><i class="ri-add-line"></i> Tambahkan ke Paket</button></div>
            @endif
        </form>
    </div>

    <form method="POST" action="{{ route('admin.paket-ujian.destroy', $paket) }}" class="mt-3" onsubmit="return confirm('Hapus paket? Ujian tidak ikut terhapus.')">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-sm"><i class="ri-delete-bin-line"></i> Hapus Paket</button>
    </form>
@endsection
