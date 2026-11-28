@extends('layouts.app')

@section('title', 'Data Mata Pelajaran')
@section('page-title', 'Data Mata Pelajaran')
@section('page-subtitle', 'Master Data, Kelas/Jurusan & Guru Pengampu')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari kode / nama mapel…" value="{{ request('q') }}">
                </div>
                <select name="kelas" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kelas') === (string) $k->id)>
                            Kelas {{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <select name="jurusan" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jurusan / kelompok</option>
                    <option value="umum" @selected(request('jurusan') === 'umum')>Muatan Umum (Semua Jurusan)</option>
                    @foreach($jurusanList as $j)
                        <option value="{{ $j->id }}" @selected((string) request('jurusan') === (string) $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'jurusan', 'kelas']))
                    <a href="{{ route('admin.mapel.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <div class="actions">
                <a href="{{ route('admin.mapel.export', request()->query()) }}" class="btn btn-outline btn-sm">
                    <i class="ri-file-excel-2-line"></i> <span class="hide-sm">Ekspor</span>
                </a>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImportMapel')">
                    <i class="ri-upload-2-line"></i> <span class="hide-sm">Impor</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAddMapel()">
                    <i class="ri-add-line"></i> Tambah Mapel
                </button>
            </div>
        </div>

        <form id="bulkForm" action="{{ route('admin.mapel.bulk-destroy') }}" method="POST" onsubmit="return confirm('Hapus mata pelajaran terpilih beserta soal & ujiannya?')">
            @csrf @method('DELETE')
            <div id="bulkBar" class="alert alert-info hidden" style="margin: 1rem 1.25rem 0;">
                <i class="ri-checkbox-multiple-line"></i>
                <div><strong data-count>0</strong> mata pelajaran dipilih.</div>
                <button class="btn btn-danger btn-sm ml-auto"><i class="ri-delete-bin-line"></i> Hapus terpilih</button>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="sel"><input type="checkbox" data-check-all=".row-check" aria-label="Pilih semua"></th>
                        <th>Kode</th>
                        <th>Mata Pelajaran</th>
                        <th>Jurusan &amp; Kelas</th>
                        <th>Guru Pengampu</th>
                        <th class="num">Bank Soal</th>
                        <th class="num">Ujian</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($mapel as $m)
                    @php
                        $jurIds = $m->jurusanList->pluck('id')->all();
                        if ($m->jurusan_id && ! in_array($m->jurusan_id, $jurIds, true)) {
                            $jurIds[] = $m->jurusan_id;
                        }
                        $payload = [
                            'id' => $m->id,
                            'kode' => $m->kode,
                            'nama' => $m->nama,
                            'jurusan_id' => $m->jurusan_id,
                            'eskul_id' => \App\Models\Mapel::punyaKolomEskul() ? $m->eskul_id : null,
                            'jurusan_ids' => array_values($jurIds),
                            'kelas_ids' => $m->kelas->pluck('id')->all(),
                            'deskripsi' => $m->deskripsi,
                            'guru_ids' => $m->guru->pluck('id')->all(),
                        ];
                        $kodesJur = $m->daftar_kode_jurusan;
                    @endphp
                    <tr>
                        <td class="sel">
                            <input type="checkbox" class="row-check" name="ids[]" value="{{ $m->id }}" form="bulkForm" aria-label="Pilih {{ $m->nama }}">
                        </td>
                        <td><span class="badge badge-blue mono">{{ $m->kode }}</span></td>
                        <td>
                            <div class="fw-600">{{ $m->nama }}</div>
                            @if($m->deskripsi)<div class="text-xs text-muted clamp">{{ $m->deskripsi }}</div>@endif
                        </td>
                        <td>
                            <div class="flex gap-1 wrap">
                                @if(\App\Models\Mapel::punyaKolomEskul() && \App\Models\Eskul::punyaTabel() && $m->eskul)
                                    <span class="badge badge-blue"><i class="ri-medal-line"></i> Eskul: {{ $m->eskul->nama }}</span>
                                @endif
                                @forelse($kodesJur as $kj)
                                    <span class="badge badge-green">{{ $kj }}</span>
                                @empty
                                    @unless(\App\Models\Mapel::punyaKolomEskul() && \App\Models\Eskul::punyaTabel() && $m->eskul)
                                        <span class="badge">Umum (Semua Jurusan)</span>
                                    @endunless
                                @endforelse
                            </div>
                            @if($m->kelas->isNotEmpty())
                                <div class="text-xs text-muted mt-1">
                                    Kelas: {{ $m->kelas->pluck('nama')->join(', ') }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @forelse($m->guru as $g)
                                <span class="badge badge-yellow" style="margin: 1px;">{{ $g->name }}</span>
                            @empty
                                <span class="text-xs text-muted">Belum ditugaskan</span>
                            @endforelse
                        </td>
                        <td class="num"><a href="{{ route('soal.index', ['mapel' => $m->id]) }}" class="badge badge-blue">{{ $m->soal_count }} soal</a></td>
                        <td class="num"><a href="{{ route('ujian.index', ['mapel' => $m->id]) }}" class="badge badge-green">{{ $m->ujian_count }} ujian</a></td>
                        <td class="text-right">
                            <div class="actions">
                                <button type="button" class="btn-icon" title="Edit & tugaskan" onclick='openEditMapel(@json($payload))'><i class="ri-edit-line"></i></button>
                                <form action="{{ route('admin.mapel.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus mapel {{ e($m->nama) }} beserta soal & ujiannya?')">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Tidak ada mata pelajaran yang cocok dengan filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $mapel->links() }}
    </div>

    {{-- Modal tambah/edit mapel --}}
    <dialog class="modal modal-lg" id="modalMapel">
        <form id="formMapel" method="POST" action="{{ route('admin.mapel.store') }}">
            @csrf
            <input type="hidden" name="_method" id="mapelMethod" value="POST">
            <div class="modal-header">
                <h3 id="mapelModalTitle"><i class="ri-book-read-line"></i> Tambah Mata Pelajaran</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="m_kode">Kode Mapel <span class="req">*</span></label>
                        <input type="text" id="m_kode" name="kode" class="form-control mono" placeholder="Contoh: BIND-X, INF-XI" required maxlength="30">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="m_nama">Nama Mata Pelajaran <span class="req">*</span></label>
                        <input type="text" id="m_nama" name="nama" class="form-control" placeholder="Contoh: Bahasa Indonesia X / Informatika" required maxlength="255">
                    </div>
                </div>

                <div class="form-group">
                    <div class="flex items-center justify-between">
                        <label class="form-label mb-0">Jurusan yang Mengajarkan Mapel Ini</label>
                        <span class="text-xs text-muted">Kosongkan semua jika merupakan <strong>Muatan Umum</strong> (berlaku di seluruh jurusan)</span>
                    </div>
                    <div class="check-grid" style="padding: .35rem 0;">
                        @foreach($jurusanList as $j)
                            <label class="chip-check">
                                <input type="checkbox" class="jurusan-check" name="jurusan_ids[]" value="{{ $j->id }}">
                                <span><strong>{{ $j->kode }}</strong> — {{ $j->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="form-group">
                    <div class="flex items-center justify-between">
                        <label class="form-label mb-0">Kelas Spesifik yang Diajarkan (Opsional)</label>
                        <span class="text-xs text-muted">Pilih kelas (misal X TKJ 1, X AKL 1, X TO 1) atau kosongkan agar berlaku untuk semua kelas pada jurusan terpilih</span>
                    </div>
                    <div class="check-grid" style="max-height: 150px; overflow-y: auto; padding: .35rem 0;">
                        @forelse($kelasList as $k)
                            <label class="chip-check">
                                <input type="checkbox" class="kelas-check" name="kelas_ids[]" value="{{ $k->id }}">
                                <span>{{ $k->nama }} @if($k->jurusan)<small style="opacity:.75;">({{ $k->jurusan->kode }})</small>@endif</span>
                            </label>
                        @empty
                            <span class="text-xs text-muted">Belum ada kelas terdaftar.</span>
                        @endforelse
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="m_eskul">Grup Eskul Terkait (Opsional)</label>
                    <select id="m_eskul" name="eskul_id" class="form-select">
                        <option value="">— Bukan Mapel Eskul / Umum —</option>
                        @foreach(($eskulList ?? collect()) as $es)
                            <option value="{{ $es->id }}">{{ $es->nama }} ({{ $es->kode }})</option>
                        @endforeach
                    </select>
                    <div class="form-hint">Jika dipilih, saat menambah ujian atau memasukkan mapel ke Paket Ujian, peserta eskul lintas kelas otomatis ikut tertaut.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="m_desc">Deskripsi Singkat</label>
                    <textarea id="m_desc" name="deskripsi" class="form-control" rows="2" placeholder="Pokok bahasan / kompetensi mata pelajaran (opsional)"></textarea>
                </div>

                <div class="form-group mb-0">
                    <label class="form-label">Guru Pengampu yang Ditugaskan</label>
                    <div class="check-grid" style="max-height: 170px; overflow-y: auto; padding: .25rem 0;">
                        @forelse($guruList as $g)
                            <label class="chip-check green">
                                <input type="checkbox" class="guru-check" name="guru_ids[]" value="{{ $g->id }}">
                                <span>{{ $g->name }} <small style="opacity: .75;">({{ $g->username }})</small></span>
                            </label>
                        @empty
                            <span class="text-sm text-muted">Belum ada akun guru aktif. <a href="{{ route('admin.pengguna.create', ['role' => 'guru']) }}">Tambah guru</a></span>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-save-line"></i> Simpan</button>
            </div>
        </form>
    </dialog>

    {{-- Modal impor mapel dari Excel/CSV --}}
    <dialog class="modal" id="modalImportMapel">
        <form action="{{ route('admin.mapel.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-upload-2-line"></i> Impor Mata Pelajaran dari Excel</h3>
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
                    Unduh template: <a href="{{ route('admin.mapel.template') }}"><i class="ri-download-2-line"></i> Template Mata Pelajaran (.xlsx)</a>
                </div>
                <div class="form-hint">
                    Kolom: <span class="code-tags" style="display: inline-flex;"><code>kode</code><code>nama</code><code>jurusan</code><code>kelas</code><code>guru_pengampu</code><code>deskripsi</code></span>.
                    Kolom <code>jurusan</code> bisa diisi lebih dari satu kode jurusan dipisah koma (misal <code>TKJ, AKL, TO</code>) atau dikosongkan untuk Muatan Umum. Kolom <code>kelas</code> (opsional) dapat diisi daftar kelas dipisah koma.
                </div>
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
    const storeMapelUrl = @json(route('admin.mapel.store'));
    const updateMapelBase = @json(url('admin/mapel'));

    function openAddMapel() {
        document.getElementById('formMapel').action = storeMapelUrl;
        document.getElementById('mapelMethod').value = 'POST';
        document.getElementById('mapelModalTitle').innerHTML = '<i class="ri-book-read-line"></i> Tambah Mata Pelajaran';
        document.getElementById('m_kode').value = '';
        document.getElementById('m_nama').value = '';
        document.getElementById('m_eskul').value = '';
        document.getElementById('m_desc').value = '';
        document.querySelectorAll('.jurusan-check').forEach(c => c.checked = false);
        document.querySelectorAll('.kelas-check').forEach(c => c.checked = false);
        document.querySelectorAll('.guru-check').forEach(c => c.checked = false);
        openModal('modalMapel');
    }

    function openEditMapel(m) {
        document.getElementById('formMapel').action = `${updateMapelBase}/${m.id}`;
        document.getElementById('mapelMethod').value = 'PUT';
        document.getElementById('mapelModalTitle').innerHTML = '<i class="ri-edit-line"></i> Edit Mata Pelajaran';
        document.getElementById('m_kode').value = m.kode || '';
        document.getElementById('m_nama').value = m.nama || '';
        document.getElementById('m_eskul').value = m.eskul_id || '';
        document.getElementById('m_desc').value = m.deskripsi || '';
        const jurIds = (m.jurusan_ids || []).map(Number);
        document.querySelectorAll('.jurusan-check').forEach(c => c.checked = jurIds.includes(Number(c.value)));
        const klsIds = (m.kelas_ids || []).map(Number);
        document.querySelectorAll('.kelas-check').forEach(c => c.checked = klsIds.includes(Number(c.value)));
        const gIds = (m.guru_ids || []).map(Number);
        document.querySelectorAll('.guru-check').forEach(c => c.checked = gIds.includes(Number(c.value)));
        openModal('modalMapel');
    }
</script>
@endpush
