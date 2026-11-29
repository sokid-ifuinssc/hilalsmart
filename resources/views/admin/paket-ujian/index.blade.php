@extends('layouts.app')

@section('title', 'Paket Ujian')
@section('page-title', 'Paket Ujian')
@section('page-subtitle', 'Buat & atur paket kegiatan ujian (PTS / PAS / PAT / Simulasi), ruang, pengawas & cetak')

@section('content')
    <div class="card card-accent mb-3">
        <div class="card-header"><strong>Buat Paket Ujian Baru</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.paket-ujian.store') }}" class="filters" style="gap:.75rem;flex-wrap:wrap;">
                @csrf
                <input type="text" name="nama" class="form-control" placeholder="Nama, mis. PTS Ganjil 2026/2027" required style="flex:1 1 220px; max-width:340px;">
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
                    @php
                        $editPaket = [
                            'url' => route('admin.paket-ujian.update', $p),
                            'nama' => $p->nama,
                            'jenis' => $p->jenis,
                            'tahun_ajaran' => $p->tahun_ajaran ?: ($pengaturan['tahun_ajaran'] ?? ''),
                            'semester' => $p->semester ?: ($pengaturan['semester'] ?? 'Ganjil'),
                        ];
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $p->nama }}</strong>
                            <div class="text-xs text-muted">
                                TP {{ $p->tahun_ajaran ?: '-' }}{{ $p->semester ? ' · Semester ' . $p->semester : '' }}
                            </div>
                        </td>
                        <td>{{ $p->jenis }}</td>
                        <td class="num">{{ $p->ujian_count }}</td>
                        <td class="num">{{ $p->ruang_count }}</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <div class="actions">
                                <a class="btn btn-primary btn-sm" href="{{ route('ujian.index', ['paket' => $p->id]) }}" title="Kelola ujian dalam paket ini"><i class="ri-file-list-3-line"></i> Kelola Ujian</a>
                                <a class="btn btn-soft btn-sm" href="{{ route('admin.paket-ujian.show', $p) }}" title="Pengaturan paket &amp; jam istirahat">Pengaturan</a>
                                <a class="btn btn-soft btn-sm" href="{{ route('admin.paket-ujian.ruang.index', $p) }}">Ruang</a>
                                <a class="btn btn-soft btn-sm" href="{{ route('admin.paket-ujian.pengawas.index', $p) }}">Pengawas</a>
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.paket-ujian.cetak-jadwal', $p) }}" target="_blank"><i class="ri-calendar-event-line"></i> Cetak Jadwal</a>
                                <a class="btn btn-yellow btn-sm" href="{{ route('admin.kartu-ujian.index', ['paket_id' => $p->id]) }}">Kartu</a>
                                <button type="button" class="btn-icon" title="Edit Paket Ujian" onclick='bukaModalEditPaket(@json($editPaket))'>
                                    <i class="ri-edit-line"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.paket-ujian.destroy', $p) }}" onsubmit="return confirm('Hapus paket {{ e($p->nama) }} beserta seluruh jadwal ujian di dalamnya? (Soal di Bank Soal tetap aman)')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon danger" title="Hapus Paket Ujian">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada paket ujian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <dialog class="modal" id="modalEditPaket">
        <form id="formEditPaket" method="POST" action="">
            @csrf @method('PUT')
            <div class="modal-header">
                <h3><i class="ri-edit-line"></i> Edit Paket Ujian</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="ep_nama">Nama Paket Ujian <span class="req">*</span></label>
                    <input type="text" id="ep_nama" name="nama" class="form-control" required maxlength="150" placeholder="Misal: PTS Ganjil 2026/2027">
                </div>
                <div class="form-group">
                    <label class="form-label" for="ep_jenis">Jenis Ujian <span class="req">*</span></label>
                    <select id="ep_jenis" name="jenis" class="form-select" required>
                        @foreach($jenisList as $kode => $label)
                            <option value="{{ $kode }}">{{ $kode }} — {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-2" style="gap:.75rem;">
                    <div class="form-group mb-0">
                        <label class="form-label" for="ep_tahun">Tahun Ajaran</label>
                        <input type="text" id="ep_tahun" name="tahun_ajaran" class="form-control" maxlength="20" placeholder="2026/2027">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label" for="ep_semester">Semester</label>
                        <select id="ep_semester" name="semester" class="form-select">
                            @foreach(\App\Models\PengaturanSekolah::SEMESTER as $sk => $sl)
                                <option value="{{ $sk }}">Semester {{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-save-line"></i> Simpan Perubahan</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: bukaModalEditPaket
     * Algoritma: Mengisi action form dan nilai nama, jenis, tahun ajaran, serta semester pada modal edit paket ujian lalu menampilkannya.
     */
    function bukaModalEditPaket(data) {
        document.getElementById('formEditPaket').action = data.url;
        document.getElementById('ep_nama').value = data.nama || '';
        document.getElementById('ep_jenis').value = data.jenis || 'PTS';
        document.getElementById('ep_tahun').value = data.tahun_ajaran || '';
        document.getElementById('ep_semester').value = data.semester || 'Ganjil';
        openModal('modalEditPaket');
    }
</script>
@endpush
