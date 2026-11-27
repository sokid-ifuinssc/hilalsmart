@extends('layouts.app')

@section('title', 'Mapel Saya')
@section('page-title', 'Mata Pelajaran yang Ditugaskan')
@section('page-subtitle', 'Guru Pengampu')

@section('content')
    <div class="card card-accent mb-3">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari mapel saya…" value="{{ request('q') }}">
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
                    <option value="">Semua jurusan</option>
                    <option value="umum" @selected(request('jurusan') === 'umum')>Muatan Umum</option>
                    @foreach($jurusanList as $j)
                        <option value="{{ $j->id }}" @selected((string) request('jurusan') === (string) $j->id)>{{ $j->kode }} — {{ $j->nama }}</option>
                    @endforeach
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'kelas', 'jurusan']))
                    <a href="{{ route('guru.mapel.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <span class="text-xs text-muted">{{ $mapel->count() }} mata pelajaran</span>
        </div>
    </div>

    @if($mapel->isEmpty())
        <div class="card card-accent">
            <div class="card-body">
                <div class="empty-state">
                    <i class="ri-book-open-line"></i>
                    <div class="fw-700" style="color: var(--gray-900); margin-bottom: .25rem;">Tidak ada mata pelajaran yang ditemukan</div>
                    <p class="text-sm" style="max-width: 440px; margin: 0 auto;">Hubungi admin sekolah untuk menugaskan mata pelajaran yang Anda ampu atau ubah filter pencarian.</p>
                </div>
            </div>
        </div>
    @else
        <div class="card-list">
            @foreach($mapel as $m)
                <div class="mapel-card">
                    <div class="head">
                        <div class="flex items-center gap-2">
                            <div class="mapel-ico"><i class="ri-book-2-line"></i></div>
                            <div>
                                <div class="title">{{ $m->nama }}</div>
                                <div class="mk"><span class="mono">{{ $m->kode }}</span> &middot; {{ $m->jurusan_label }}</div>
                            </div>
                        </div>
                        <span class="badge badge-green">{{ $m->jurusan_label }}</span>
                    </div>

                    @if($m->kelas->isNotEmpty())
                        <div class="text-xs text-muted">Kelas: {{ $m->kelas->pluck('nama')->join(', ') }}</div>
                    @endif

                    <div class="desc">{{ $m->deskripsi ?: 'Belum ada deskripsi mata pelajaran.' }}</div>

                    <div class="exam-meta">
                        <div><i class="ri-questionnaire-line"></i> {{ $m->soal_count }} soal di bank</div>
                        <div><i class="ri-file-list-3-line"></i> {{ $m->ujian_count }} ujian dibuat</div>
                    </div>

                    <div class="flex gap-1 wrap" style="margin-top: auto; padding-top: .5rem; border-top: 1px solid var(--gray-100);">
                        @php $deskPayload = ['id' => $m->id, 'nama' => $m->nama, 'deskripsi' => $m->deskripsi]; @endphp
                        <a href="{{ route('soal.index', ['mapel' => $m->id]) }}" class="btn btn-soft btn-sm"><i class="ri-questionnaire-line"></i> Bank Soal</a>
                        <a href="{{ route('ujian.index', ['mapel' => $m->id]) }}" class="btn btn-outline btn-sm"><i class="ri-file-list-3-line"></i> Ujian</a>
                        <a href="{{ route('ujian.create', ['mapel' => $m->id]) }}" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> Buat Ujian</a>
                        <button type="button" class="btn btn-ghost btn-sm ml-auto" title="Edit deskripsi"
                                onclick='openDeskMapel(@json($deskPayload))'>
                            <i class="ri-edit-line"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <dialog class="modal" id="modalDeskMapel">
        <form id="formDeskMapel" method="POST">
            @csrf @method('PUT')
            <div class="modal-header">
                <h3 id="deskTitle"><i class="ri-book-open-line"></i> Deskripsi Mapel</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label class="form-label" for="gm_desc">Deskripsi / Ringkasan Kompetensi</label>
                    <textarea id="gm_desc" name="deskripsi" class="form-control" rows="4" placeholder="Tuliskan deskripsi singkat mata pelajaran untuk siswa…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-save-line"></i> Simpan</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    const guruMapelBase = @json(url('guru/mapel'));
    function openDeskMapel(m) {
        document.getElementById('formDeskMapel').action = `${guruMapelBase}/${m.id}`;
        document.getElementById('deskTitle').innerHTML = `<i class="ri-book-open-line"></i> ${m.nama}`;
        document.getElementById('gm_desc').value = m.deskripsi || '';
        openModal('modalDeskMapel');
    }
</script>
@endpush
