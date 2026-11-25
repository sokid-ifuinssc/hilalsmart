@extends('layouts.app')

@section('title', 'Data Jurusan')
@section('page-title', 'Data Jurusan')
@section('page-subtitle', 'Master Data')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari kode / nama jurusan…" value="{{ request('q') }}">
                </div>
                <button class="btn btn-soft btn-sm"><i class="ri-search-line"></i> Cari</button>
                @if(request('q'))<a href="{{ route('admin.jurusan.index') }}" class="btn btn-ghost btn-sm">Reset</a>@endif
            </form>
            <div class="actions">
                <a href="{{ route('admin.jurusan.export', request()->query()) }}" class="btn btn-outline btn-sm"><i class="ri-file-excel-2-line"></i> <span class="hide-sm">Ekspor</span></a>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImportJurusan')"><i class="ri-upload-2-line"></i> <span class="hide-sm">Impor</span></button>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAddJurusan()">
                    <i class="ri-add-line"></i> Tambah Jurusan
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Kode</th>
                        <th>Nama Kompetensi Keahlian / Jurusan</th>
                        <th class="num">Kelas</th>
                        <th class="num">Mapel</th>
                        <th class="hide-sm">Keterangan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($jurusan as $i => $j)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td><span class="badge badge-blue mono">{{ $j->kode }}</span></td>
                        <td class="fw-600">{{ $j->nama }}</td>
                        <td class="num"><a href="{{ route('admin.kelas.index', ['jurusan' => $j->id]) }}" class="badge badge-green">{{ $j->kelas_count }} kelas</a></td>
                        <td class="num"><a href="{{ route('admin.mapel.index', ['jurusan' => $j->id]) }}" class="badge badge-yellow">{{ $j->mapel_count }} mapel</a></td>
                        <td class="hide-sm text-sm text-muted">{{ $j->keterangan ?: '–' }}</td>
                        <td class="text-right">
                            <div class="actions">
                                <button type="button" class="btn-icon" title="Edit"
                                        onclick='openEditJurusan(@json($j))'><i class="ri-edit-line"></i></button>
                                <form action="{{ route('admin.jurusan.destroy', $j) }}" method="POST"
                                      onsubmit="return confirm('Hapus jurusan {{ e($j->nama) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada data jurusan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <dialog class="modal" id="modalJurusan">
        <form id="formJurusan" method="POST" action="{{ route('admin.jurusan.store') }}">
            @csrf
            <input type="hidden" name="_method" id="jurusanMethod" value="POST">
            <div class="modal-header">
                <h3 id="jurusanModalTitle"><i class="ri-git-branch-line"></i> Tambah Jurusan</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="j_kode">Kode Jurusan <span class="req">*</span></label>
                    <input type="text" id="j_kode" name="kode" class="form-control mono" placeholder="Contoh: TKJ, TKRO, AKL" required maxlength="20">
                </div>
                <div class="form-group">
                    <label class="form-label" for="j_nama">Nama Jurusan <span class="req">*</span></label>
                    <input type="text" id="j_nama" name="nama" class="form-control" placeholder="Contoh: Teknik Komputer dan Jaringan" required maxlength="150">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label" for="j_ket">Keterangan</label>
                    <textarea id="j_ket" name="keterangan" class="form-control" rows="3" placeholder="Opsional"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-save-line"></i> Simpan</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal" id="modalImportJurusan">
        <form action="{{ route('admin.jurusan.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-upload-2-line"></i> Impor Jurusan dari Excel</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <label class="dropzone">
                    <i class="ri-file-excel-2-line"></i>
                    <div>Klik untuk memilih file <strong>.xlsx / .csv</strong></div>
                    <div class="fname"></div>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
                </label>
                <div class="form-hint mt-2">
                    Unduh template: <a href="{{ route('admin.jurusan.template') }}"><i class="ri-download-2-line"></i> Template Jurusan (.xlsx)</a>
                </div>
                <div class="form-hint">Kolom: <span class="code-tags" style="display: inline-flex;"><code>kode</code><code>nama</code><code>keterangan</code></span>.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-upload-2-line"></i> Impor</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    const storeUrl = @json(route('admin.jurusan.store'));
    const updateBase = @json(url('admin/jurusan'));

    function openAddJurusan() {
        document.getElementById('formJurusan').action = storeUrl;
        document.getElementById('jurusanMethod').value = 'POST';
        document.getElementById('jurusanModalTitle').innerHTML = '<i class="ri-git-branch-line"></i> Tambah Jurusan';
        document.getElementById('j_kode').value = '';
        document.getElementById('j_nama').value = '';
        document.getElementById('j_ket').value = '';
        openModal('modalJurusan');
    }

    function openEditJurusan(j) {
        document.getElementById('formJurusan').action = `${updateBase}/${j.id}`;
        document.getElementById('jurusanMethod').value = 'PUT';
        document.getElementById('jurusanModalTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Jurusan';
        document.getElementById('j_kode').value = j.kode || '';
        document.getElementById('j_nama').value = j.nama || '';
        document.getElementById('j_ket').value = j.keterangan || '';
        openModal('modalJurusan');
    }
</script>
@endpush

