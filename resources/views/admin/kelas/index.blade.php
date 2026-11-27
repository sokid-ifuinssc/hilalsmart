@extends('layouts.app')

@section('title', 'Data Kelas')
@section('page-title', 'Data Kelas')
@section('page-subtitle', 'Master Data')

@php $tahunAjaranAktif = \App\Models\PengaturanSekolah::ambil('tahun_ajaran', date('Y') . '/' . (date('Y') + 1)); @endphp

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari nama kelas…" value="{{ request('q') }}">
                </div>
                <select name="tingkat" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua tingkat</option>
                    @foreach(\App\Models\Kelas::TINGKAT as $t)
                        <option value="{{ $t }}" @selected(request('tingkat') === $t)>Kelas {{ $t }}</option>
                    @endforeach
                </select>
                <select name="jurusan" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jurusan</option>
                    @foreach($jurusanList as $j)
                        <option value="{{ $j->id }}" @selected(request('jurusan') == $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'tingkat', 'jurusan']))
                    <a href="{{ route('admin.kelas.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <div class="actions">
                <a href="{{ route('admin.kelas.export', request()->query()) }}" class="btn btn-outline btn-sm"><i class="ri-file-excel-2-line"></i> <span class="hide-sm">Ekspor</span></a>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImportKelas')"><i class="ri-upload-2-line"></i> <span class="hide-sm">Impor</span></button>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAddKelas()">
                    <i class="ri-add-line"></i> Tambah Kelas
                </button>
            </div>
        </div>

        <form id="bulkForm" action="{{ route('admin.kelas.bulk-destroy') }}" method="POST" onsubmit="return confirm('Hapus kelas terpilih yang kosong?')">
            @csrf @method('DELETE')
            <div id="bulkBar" class="alert alert-info hidden" style="margin: 1rem 1.25rem 0;">
                <i class="ri-checkbox-multiple-line"></i><div><strong data-count>0</strong> kelas dipilih.</div>
                <button class="btn btn-danger btn-sm ml-auto"><i class="ri-delete-bin-line"></i> Hapus terpilih</button>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="sel"><input type="checkbox" data-check-all=".row-check" aria-label="Pilih semua"></th>
                        <th>Nama Kelas</th>
                        <th>Tingkat</th>
                        <th>Jurusan</th>
                        <th class="hide-sm">Tahun Ajaran</th>
                        <th class="num">Siswa</th>
                        <th class="hide-md">Keterangan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($kelas as $k)
                    <tr>
                        <td class="sel">
                            @if($k->siswa_count === 0)
                                <input type="checkbox" class="row-check" name="ids[]" value="{{ $k->id }}" form="bulkForm" aria-label="Pilih {{ $k->nama }}">
                            @endif
                        </td>
                        <td class="fw-700">{{ $k->nama }}</td>
                        <td><span class="badge badge-blue">{{ $k->tingkat }}</span></td>
                        <td>
                            @if($k->jurusan)
                                <span class="badge badge-green">{{ $k->jurusan->kode }}</span>
                                <span class="text-sm hide-sm">{{ $k->jurusan->nama }}</span>
                            @else
                                <span class="text-muted">–</span>
                            @endif
                        </td>
                        <td class="hide-sm">{{ $k->tahun_ajaran ?: '–' }}</td>
                        <td class="num">
                            <a href="{{ route('admin.pengguna.index', ['role' => 'siswa', 'kelas' => $k->id]) }}" class="badge badge-yellow">{{ $k->siswa_count }} siswa</a>
                        </td>
                        <td class="hide-md text-sm text-muted">{{ $k->keterangan ?: '–' }}</td>
                        <td class="text-right">
                            <div class="actions">
                                <button type="button" class="btn-icon" title="Edit" onclick='openEditKelas(@json($k))'><i class="ri-edit-line"></i></button>
                                <form action="{{ route('admin.kelas.destroy', $k) }}" method="POST" onsubmit="return confirm('Hapus kelas {{ e($k->nama) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Belum ada data kelas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $kelas->links() }}
    </div>

    <dialog class="modal" id="modalKelas">
        <form id="formKelas" method="POST" action="{{ route('admin.kelas.store') }}">
            @csrf
            <input type="hidden" name="_method" id="kelasMethod" value="POST">
            <div class="modal-header">
                <h3 id="kelasModalTitle"><i class="ri-community-line"></i> Tambah Kelas</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="k_nama">Nama Kelas <span class="req">*</span></label>
                        <input type="text" id="k_nama" name="nama" class="form-control" placeholder="Contoh: X TKJ 1" required maxlength="60">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="k_tingkat">Tingkat <span class="req">*</span></label>
                        <select id="k_tingkat" name="tingkat" class="form-select" required>
                            @foreach(\App\Models\Kelas::TINGKAT as $t)
                                <option value="{{ $t }}">Kelas {{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="k_jurusan">Jurusan</label>
                        <select id="k_jurusan" name="jurusan_id" class="form-select">
                            <option value="">— Pilih jurusan —</option>
                            @foreach($jurusanList as $j)
                                <option value="{{ $j->id }}">{{ $j->kode }} — {{ $j->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="k_ta">Tahun Ajaran</label>
                        <input type="text" id="k_ta" name="tahun_ajaran" class="form-control" placeholder="{{ $tahunAjaranAktif }}" value="{{ $tahunAjaranAktif }}" maxlength="20">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label" for="k_ket">Keterangan / Wali Kelas</label>
                    <input type="text" id="k_ket" name="keterangan" class="form-control" placeholder="Opsional" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-save-line"></i> Simpan</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal" id="modalImportKelas">
        <form action="{{ route('admin.kelas.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-upload-2-line"></i> Impor Kelas dari Excel</h3>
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
                    Unduh template: <a href="{{ route('admin.kelas.template') }}"><i class="ri-download-2-line"></i> Template Kelas (.xlsx)</a>
                </div>
                <div class="form-hint">Kolom: <span class="code-tags" style="display: inline-flex;"><code>nama</code><code>tingkat</code><code>jurusan</code><code>tahun_ajaran</code><code>keterangan</code></span>.</div>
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
    const storeKelasUrl = @json(route('admin.kelas.store'));
    const updateKelasBase = @json(url('admin/kelas'));
    const defaultTahunAjaran = @json($tahunAjaranAktif);

    function openAddKelas() {
        document.getElementById('formKelas').action = storeKelasUrl;
        document.getElementById('kelasMethod').value = 'POST';
        document.getElementById('kelasModalTitle').innerHTML = '<i class="ri-community-line"></i> Tambah Kelas';
        document.getElementById('k_nama').value = '';
        document.getElementById('k_tingkat').value = 'X';
        document.getElementById('k_jurusan').value = '';
        document.getElementById('k_ta').value = defaultTahunAjaran;
        document.getElementById('k_ket').value = '';
        openModal('modalKelas');
    }

    function openEditKelas(k) {
        document.getElementById('formKelas').action = `${updateKelasBase}/${k.id}`;
        document.getElementById('kelasMethod').value = 'PUT';
        document.getElementById('kelasModalTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Kelas';
        document.getElementById('k_nama').value = k.nama || '';
        document.getElementById('k_tingkat').value = k.tingkat || 'X';
        document.getElementById('k_jurusan').value = k.jurusan_id || '';
        document.getElementById('k_ta').value = k.tahun_ajaran || '';
        document.getElementById('k_ket').value = k.keterangan || '';
        openModal('modalKelas');
    }
</script>
@endpush

