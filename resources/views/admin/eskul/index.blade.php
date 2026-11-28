@extends('layouts.app')

@section('title', 'Kelola Eskul')
@section('page-title', 'Kelola Eskul')
@section('page-subtitle', 'Grup ekstrakurikuler lintas kelas untuk peserta ujian & kartu/jadwal terpadu')

@section('content')
    <div class="alert alert-info mb-3">
        <i class="ri-information-line"></i>
        <div class="text-sm">
            Gunakan menu ini untuk mengelompokkan siswa dari <strong>berbagai kelas</strong> ke dalam satu ekstrakurikuler (misal Pramuka, Paskibra, Futsal, Rohis).
            Eskul dapat dipilih sebagai peserta ujian di <strong>Kelola Ujian</strong>, <strong>Paket Ujian</strong>, atau ditautkan langsung di <strong>Data Mapel</strong> &mdash; tetap memakai <strong>1 kartu login siswa</strong> dan <strong>Cetak Jadwal menyatu</strong>.
        </div>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <h2><i class="ri-medal-line"></i> Daftar Ekstrakurikuler ({{ $eskulList->count() }})</h2>
            <button type="button" class="btn btn-primary btn-sm" onclick="bukaTambahEskul()">
                <i class="ri-add-line"></i> Tambah Eskul
            </button>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Eskul</th>
                        <th>Pembina</th>
                        <th class="num">Anggota</th>
                        <th class="num">Ujian</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($eskulList as $e)
                    @php
                        $payload = [
                            'id' => $e->id,
                            'kode' => $e->kode,
                            'nama' => $e->nama,
                            'pembina_id' => $e->pembina_id,
                            'keterangan' => $e->keterangan,
                            'is_active' => $e->is_active,
                        ];
                    @endphp
                    <tr>
                        <td><span class="badge badge-blue mono">{{ $e->kode }}</span></td>
                        <td>
                            <div class="fw-700">{{ $e->nama }}</div>
                            @if($e->keterangan)
                                <div class="text-xs text-muted">{{ $e->keterangan }}</div>
                            @endif
                        </td>
                        <td>{{ $e->pembina?->name ?? '–' }}</td>
                        <td class="num">
                            <a href="{{ route('admin.eskul.show', $e) }}" class="badge badge-green">{{ $e->siswa_count }} siswa</a>
                        </td>
                        <td class="num"><span class="badge badge-yellow">{{ $e->ujian_count }}</span></td>
                        <td>
                            <span class="badge {{ $e->is_active ? 'badge-green' : 'badge-red' }}">
                                <span class="dot"></span>{{ $e->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right">
                            <div class="actions">
                                <a href="{{ route('admin.eskul.show', $e) }}" class="btn btn-soft btn-sm" title="Atur Anggota Siswa">
                                    <i class="ri-group-line"></i> Anggota
                                </a>
                                <button type="button" class="btn-icon" title="Edit Eskul" onclick='bukaEditEskul(@json($payload))'>
                                    <i class="ri-edit-line"></i>
                                </button>
                                <form action="{{ route('admin.eskul.destroy', $e) }}" method="POST" onsubmit="return confirm('Hapus eskul {{ e($e->nama) }}? Keanggotaan siswa di eskul ini ikut terhapus.')">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon danger" title="Hapus Eskul"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">
                            <i class="ri-medal-line" style="font-size:2rem;display:block;"></i>
                            Belum ada data eskul. Klik <strong>Tambah Eskul</strong> untuk memulai.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah / Edit Eskul --}}
    <dialog class="modal" id="modalEskul">
        <form id="formEskul" method="POST" action="{{ route('admin.eskul.store') }}">
            @csrf
            <input type="hidden" name="_method" id="eskulMethod" value="POST">
            <div class="modal-header">
                <h3 id="eskulModalTitle"><i class="ri-medal-line"></i> Tambah Eskul</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2" style="gap:.75rem;">
                    <div class="form-group">
                        <label class="form-label" for="e_kode">Kode Eskul <span class="req">*</span></label>
                        <input type="text" id="e_kode" name="kode" class="form-control mono" placeholder="Contoh: PRAMUKA, PASKIBRA" required maxlength="30">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="e_nama">Nama Eskul <span class="req">*</span></label>
                        <input type="text" id="e_nama" name="nama" class="form-control" placeholder="Contoh: Pramuka Wajib" required maxlength="150">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="e_pembina">Pembina (Opsional)</label>
                    <select id="e_pembina" name="pembina_id" class="form-select">
                        <option value="">— Pilih Pembina —</option>
                        @foreach($pembinaList as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->role_label }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="e_ket">Keterangan</label>
                    <textarea id="e_ket" name="keterangan" class="form-control" rows="2" placeholder="Deskripsi singkat kegiatan eskul (opsional)"></textarea>
                </div>
                <input type="hidden" name="is_active" value="0">
                <div class="switch-row mb-0">
                    <div><div class="t">Eskul aktif</div><div class="d">Eskul aktif dapat dipilih langsung sebagai peserta ujian.</div></div>
                    <label class="check"><input type="checkbox" id="e_aktif" name="is_active" value="1" checked></label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-save-line"></i> Simpan</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
@php
    $storeEskulUrl = route('admin.eskul.store');
    $updateEskulBase = url('admin/eskul');
@endphp
<script>
    const STORE_ESKUL_URL = @json($storeEskulUrl);
    const UPDATE_ESKUL_BASE = @json($updateEskulBase);

    /**
     * Nama Fungsi: bukaTambahEskul
     * Algoritma: Mereset form modal eskul ke mode tambah (`POST`) lalu membuka dialog.
     */
    function bukaTambahEskul() {
        document.getElementById('formEskul').action = STORE_ESKUL_URL;
        document.getElementById('eskulMethod').value = 'POST';
        document.getElementById('eskulModalTitle').innerHTML = '<i class="ri-medal-line"></i> Tambah Eskul';
        document.getElementById('e_kode').value = '';
        document.getElementById('e_nama').value = '';
        document.getElementById('e_pembina').value = '';
        document.getElementById('e_ket').value = '';
        document.getElementById('e_aktif').checked = true;
        openModal('modalEskul');
    }

    /**
     * Nama Fungsi: bukaEditEskul
     * Algoritma: Mengisi form modal dengan data eskul terpilih (`PUT`) lalu membuka dialog.
     */
    function bukaEditEskul(e) {
        document.getElementById('formEskul').action = `${UPDATE_ESKUL_BASE}/${e.id}`;
        document.getElementById('eskulMethod').value = 'PUT';
        document.getElementById('eskulModalTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Eskul';
        document.getElementById('e_kode').value = e.kode || '';
        document.getElementById('e_nama').value = e.nama || '';
        document.getElementById('e_pembina').value = e.pembina_id || '';
        document.getElementById('e_ket').value = e.keterangan || '';
        document.getElementById('e_aktif').checked = !!e.is_active;
        openModal('modalEskul');
    }
</script>
@endpush
