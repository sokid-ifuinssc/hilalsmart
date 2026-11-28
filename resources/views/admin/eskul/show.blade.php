@extends('layouts.app')

@section('title', 'Anggota Eskul: ' . $eskul->nama)
@section('page-title', $eskul->nama)
@section('page-subtitle', 'Kelola Anggota Siswa Lintas Kelas')

@section('content')
    <div class="flex items-center justify-between gap-2 wrap mb-3">
        <div class="flex items-center gap-2 wrap">
            <a href="{{ route('admin.eskul.index') }}" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Semua Eskul</a>
            <span class="badge badge-blue mono">{{ $eskul->kode }}</span>
            <span class="badge badge-green">{{ $eskul->siswa->count() }} Anggota</span>
            @if($eskul->pembina)
                <span class="badge badge-yellow"><i class="ri-user-star-line"></i> Pembina: {{ $eskul->pembina->name }}</span>
            @endif
        </div>
    </div>

    <div class="grid grid-2" style="align-items:start;">
        {{-- Kiri: Anggota Eskul Saat Ini --}}
        <div class="card card-accent">
            <div class="card-header">
                <h2><i class="ri-group-line"></i> Anggota Terdaftar ({{ $eskul->siswa->count() }})</h2>
                @if($eskul->siswa->isNotEmpty())
                    <button type="button" class="btn btn-danger btn-sm" onclick="keluarkanTerpilihEskul()">
                        <i class="ri-user-unfollow-line"></i> Keluarkan Terpilih
                    </button>
                @endif
            </div>
            <form id="formKeluarkanEskul" action="{{ route('admin.eskul.siswa.detach', $eskul) }}" method="POST">
                @csrf @method('DELETE')
                <div class="table-wrap" style="max-height:540px;overflow:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th class="sel"><input type="checkbox" onclick="document.querySelectorAll('.anggota-check').forEach(c=>c.checked=this.checked)" aria-label="Pilih semua anggota"></th>
                                <th>Siswa</th>
                                <th>Kelas</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($eskul->siswa as $s)
                            <tr>
                                <td class="sel"><input type="checkbox" class="anggota-check" name="user_ids[]" value="{{ $s->id }}"></td>
                                <td>
                                    <div class="fw-600">{{ $s->name }}</div>
                                    <div class="text-xs text-muted mono">{{ $s->username }}</div>
                                </td>
                                <td><span class="badge badge-blue">{{ $s->kelas?->nama ?? '-' }}</span></td>
                                <td class="text-right">
                                    <button type="submit" form="detachSatuEskul{{ $s->id }}" class="btn-icon danger" title="Keluarkan dari eskul" onclick="return confirm('Keluarkan {{ e($s->name) }} dari eskul {{ e($eskul->nama) }}?')">
                                        <i class="ri-close-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">
                                    <i class="ri-user-add-line" style="font-size:1.75rem;display:block;"></i>
                                    Belum ada siswa terdaftar. Pilih siswa dari berbagai kelas di sebelah kanan.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
            @foreach($eskul->siswa as $s)
                <form id="detachSatuEskul{{ $s->id }}" action="{{ route('admin.eskul.siswa.detach', $eskul) }}" method="POST" class="hidden">
                    @csrf @method('DELETE')
                    <input type="hidden" name="user_id" value="{{ $s->id }}">
                </form>
            @endforeach
        </div>

        {{-- Kanan: Pilih Siswa dari Berbagai Kelas --}}
        <div class="card card-accent-green">
            <div class="card-header">
                <h2><i class="ri-user-add-line"></i> Tambah Siswa ({{ $calonSiswa->count() }})</h2>
                <form method="GET" class="filters">
                    <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" @selected((string) request('kelas_id') === (string) $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                    <div class="search">
                        <i class="ri-search-line"></i>
                        <input type="search" name="q" class="form-control" placeholder="Cari nama / NIS…" value="{{ request('q') }}">
                    </div>
                    <button class="btn btn-soft btn-sm"><i class="ri-search-line"></i></button>
                </form>
            </div>

            <form action="{{ route('admin.eskul.siswa.attach', $eskul) }}" method="POST">
                @csrf
                <div class="card-body" style="max-height:540px;overflow-y:auto;">
                    @if($calonSiswa->isNotEmpty())
                        <div class="flex items-center justify-between gap-1 wrap mb-2">
                            <label class="check text-sm">
                                <input type="checkbox" onclick="document.querySelectorAll('.calon-check').forEach(c=>c.checked=this.checked)"> Pilih semua
                            </label>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="ri-add-line"></i> Tambahkan ke Eskul
                            </button>
                        </div>
                    @endif
                    @forelse($calonSiswa as $cs)
                        <label class="q-item" style="display:flex;align-items:center;gap:.65rem;cursor:pointer;padding:.55rem .75rem;">
                            <input type="checkbox" class="calon-check" name="user_ids[]" value="{{ $cs->id }}">
                            <div style="flex:1;min-width:0;">
                                <div class="fw-600 text-sm">{{ $cs->name }}</div>
                                <div class="text-xs text-muted mono">{{ $cs->username }} &middot; {{ $cs->kelas?->nama ?? '-' }}</div>
                            </div>
                            <span class="badge badge-blue">{{ $cs->kelas?->nama ?? '-' }}</span>
                        </label>
                    @empty
                        <div class="empty-state">
                            <i class="ri-checkbox-circle-line"></i>
                            Semua siswa pada filter ini sudah terdaftar di eskul {{ $eskul->nama }}.
                        </div>
                    @endforelse
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: keluarkanTerpilihEskul
     * Algoritma: Memastikan minimal 1 checkbox `.anggota-check` dicentang, meminta konfirmasi, lalu mengirim form `#formKeluarkanEskul`.
     */
    function keluarkanTerpilihEskul() {
        const jml = document.querySelectorAll('.anggota-check:checked').length;
        if (!jml) {
            alert('Centang minimal 1 anggota siswa yang ingin dikeluarkan.');
            return;
        }
        if (!confirm(`Keluarkan ${jml} siswa terpilih dari eskul ini?`)) return;
        document.getElementById('formKeluarkanEskul').submit();
    }
</script>
@endpush
