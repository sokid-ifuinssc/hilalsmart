@extends('layouts.app')

@section('title', $ruang->nama . ' — ' . $paket->nama)
@section('page-title', $ruang->nama)
@section('page-subtitle', $paket->nama . ' · ' . $ruang->siswa->count() . ($ruang->kapasitas ? '/' . $ruang->kapasitas : '') . ' peserta')

@section('content')
    <div class="flex gap-2 mb-3 wrap">
        <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Semua ruang</a>
    </div>

    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Peserta di {{ $ruang->nama }}</strong></div>
        <form method="POST" action="{{ route('admin.paket-ujian.ruang.siswa.detach', [$paket, $ruang]) }}" onsubmit="return confirm('Keluarkan siswa terpilih dari ruang?')">
            @csrf @method('DELETE')
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="sel"><input type="checkbox" data-check-all=".in-room" aria-label="Pilih semua"></th><th>Kursi</th><th>Nama</th><th>NIS</th><th>Kelas</th></tr></thead>
                    <tbody>
                    @forelse($ruang->siswa as $s)
                        <tr>
                            <td class="sel"><input type="checkbox" class="in-room" name="user_ids[]" value="{{ $s->id }}"></td>
                            <td>{{ $s->pivot->no_kursi }}</td>
                            <td>{{ $s->name }}</td>
                            <td class="mono">{{ $s->username }}</td>
                            <td>{{ $s->kelas?->nama }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Ruang masih kosong.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($ruang->siswa->isNotEmpty())
                <div class="card-body"><button class="btn btn-danger btn-sm"><i class="ri-user-unfollow-line"></i> Keluarkan terpilih</button></div>
            @endif
        </form>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="">— Pilih kelas untuk menambah siswa —</option>
                    @foreach($kelasPeserta as $k)
                        <option value="{{ $k->id }}" @selected($kelasId === $k->id)>{{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        @if($kelasId)
            <form method="POST" action="{{ route('admin.paket-ujian.ruang.siswa.attach', [$paket, $ruang]) }}">
                @csrf
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th class="sel"><input type="checkbox" data-check-all=".cand" aria-label="Pilih semua"></th><th>Nama</th><th>NIS</th></tr></thead>
                        <tbody>
                        @forelse($calon as $s)
                            <tr><td class="sel"><input type="checkbox" class="cand" name="user_ids[]" value="{{ $s->id }}"></td><td>{{ $s->name }}</td><td class="mono">{{ $s->username }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">Semua siswa kelas ini sudah punya ruang.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($calon->isNotEmpty())
                    <div class="card-body"><button class="btn btn-primary"><i class="ri-user-add-line"></i> Masukkan ke {{ $ruang->nama }}</button></div>
                @endif
            </form>
        @endif
    </div>
@endsection
