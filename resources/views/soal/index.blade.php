@extends('layouts.app')

@section('title', 'Bank Soal')
@section('page-title', 'Bank Soal')
@section('page-subtitle', 'Pilihan Ganda & Essay')

@section('content')
    <div class="card card-accent">
        <div class="card-header">
            <form method="GET" class="filters">
                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="search" name="q" class="form-control" placeholder="Cari isi pertanyaan…" value="{{ request('q') }}">
                </div>
                <select name="mapel" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua mapel</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" @selected(request('mapel') == $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
                <select name="tipe" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua tipe</option>
                    <option value="pg" @selected(request('tipe') === 'pg')>Pilihan Ganda</option>
                    <option value="essay" @selected(request('tipe') === 'essay')>Essay</option>
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Filter</button>
                @if(request()->hasAny(['q', 'mapel', 'tipe']))
                    <a href="{{ route('soal.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
            <div class="actions">
                <a href="{{ route('soal.export', request()->query()) }}" class="btn btn-outline btn-sm"><i class="ri-file-excel-2-line"></i> <span class="hide-sm">Ekspor</span></a>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImportSoal')"><i class="ri-upload-2-line"></i> <span class="hide-sm">Impor Excel</span></button>
                <a href="{{ route('soal.create', array_filter(['mapel' => request('mapel'), 'tipe' => request('tipe')])) }}" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> Tambah Soal</a>
            </div>
        </div>

        <form id="bulkForm" action="{{ route('soal.bulk-destroy') }}" method="POST" onsubmit="return confirm('Hapus soal terpilih dari bank soal?')">
            @csrf @method('DELETE')
            <div id="bulkBar" class="alert alert-info hidden" style="margin: 1rem 1.25rem 0;">
                <i class="ri-checkbox-multiple-line"></i><div><strong data-count>0</strong> soal dipilih.</div>
                <button class="btn btn-danger btn-sm ml-auto"><i class="ri-delete-bin-line"></i> Hapus terpilih</button>
            </div>
        </form>

        <div class="card-body">
            <div class="flex items-center justify-between mb-2">
                <label class="check text-sm text-muted"><input type="checkbox" data-check-all=".row-check"> Pilih semua di halaman ini</label>
                <span class="text-xs text-muted">Total {{ $soal->total() }} soal</span>
            </div>

            @forelse($soal as $idx => $s)
                <div class="q-item">
                    <div class="q-head">
                        <input type="checkbox" class="row-check" name="ids[]" value="{{ $s->id }}" form="bulkForm" style="margin-top: 6px;" aria-label="Pilih soal">
                        <div class="q-num">{{ $soal->firstItem() + $idx }}</div>
                        <div class="q-text">
                            <div class="flex items-center gap-1 wrap mb-2">
                                <span class="badge badge-blue">{{ $s->mapel?->nama ?? '-' }}</span>
                                <span class="badge {{ $s->isPg() ? 'badge-green' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                <span class="badge">Bobot: {{ $s->bobot }}</span>
                                @if($s->isPg())<span class="badge badge-green">Kunci: {{ $s->kunci }}</span>@endif
                                @if($s->passage_id)<span class="badge badge-blue"><i class="ri-article-line"></i> Bacaan #{{ $s->passage_id }}</span>@endif
                                @if($s->image_path)<span class="badge badge-green"><i class="ri-image-line"></i> Gambar</span>@endif
                                @if($s->video_url)<span class="badge badge-red"><i class="ri-youtube-line"></i> Video</span>@endif
                            </div>
                            @if($s->passage)
                                <div class="text-xs text-muted mb-2" style="background: var(--gray-50); border-left: 3px solid var(--blue); padding: .5rem .75rem; border-radius: 6px; white-space: pre-line;">{{ $s->passage->content }}</div>
                            @endif
                            <div>{{ $s->pertanyaan }}</div>
                            @if($s->image_url)
                                <div class="mt-2">
                                    <img src="{{ $s->image_url }}" alt="Gambar soal" style="max-height: 180px; border-radius: 8px; border: 1px solid var(--gray-200);">
                                </div>
                            @endif
                            @if($s->youtube_embed_url)
                                <div class="mt-2" style="max-width: 420px; aspect-ratio: 16/9; border-radius: 8px; overflow: hidden; border: 1px solid var(--gray-200);">
                                    <iframe src="{{ $s->youtube_embed_url }}" title="Video soal" style="width:100%; height:100%; border:0;" allowfullscreen loading="lazy"></iframe>
                                </div>
                            @elseif($s->video_url)
                                <div class="mt-1 text-xs"><a href="{{ $s->video_url }}" target="_blank" rel="noopener"><i class="ri-youtube-line"></i> Lihat Video Soal</a></div>
                            @endif

                            @if($s->isPg())
                                <ul class="opt-list">
                                    @foreach($s->opsi() as $huruf => $teks)
                                        <li class="{{ strtoupper((string) $s->kunci) === $huruf ? 'correct' : '' }}">
                                            <strong>{{ $huruf }}.</strong> {{ $teks }}
                                            @if(strtoupper((string) $s->kunci) === $huruf) <i class="ri-checkbox-circle-fill"></i> @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="mt-1">
                                    <span class="text-xs text-muted">Kata kunci:</span>
                                    @forelse($s->daftarKataKunci() as $kw)
                                        <span class="kw hit">{{ $kw }}</span>
                                    @empty
                                        <span class="text-xs text-muted">koreksi manual</span>
                                    @endforelse
                                </div>
                            @endif
                        </div>
                        <div class="actions">
                            <a href="{{ route('soal.edit', $s) }}" class="btn-icon" title="Edit"><i class="ri-edit-line"></i></a>
                            <form action="{{ route('soal.destroy', $s) }}" method="POST" onsubmit="return confirm('Hapus soal ini dari bank soal?')">
                                @csrf @method('DELETE')
                                <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <i class="ri-questionnaire-line"></i>
                    Belum ada soal di bank soal. <a href="{{ route('soal.create', array_filter(['mapel' => request('mapel')])) }}">Tambah soal pertama</a>
                </div>
            @endforelse
        </div>
        {{ $soal->links() }}
    </div>

    <dialog class="modal" id="modalImportSoal">
        <form action="{{ route('soal.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-upload-2-line"></i> Impor Soal dari Excel</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="imp_mapel">Mata Pelajaran <span class="req">*</span></label>
                    <select id="imp_mapel" name="mapel_id" class="form-select" required>
                        <option value="">— Pilih mata pelajaran —</option>
                        @foreach($mapelList as $m)
                            <option value="{{ $m->id }}" @selected(request('mapel') == $m->id)>{{ $m->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipe Soal <span class="req">*</span></label>
                    <div class="seg">
                        <label><input type="radio" name="tipe" value="pg" checked><span>Pilihan Ganda</span></label>
                        <label><input type="radio" name="tipe" value="essay"><span>Essay</span></label>
                    </div>
                </div>
                <label class="dropzone">
                    <i class="ri-file-excel-2-line"></i>
                    <div>Klik untuk memilih file <strong>.xlsx / .csv</strong></div>
                    <div class="fname"></div>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
                </label>
                <div class="form-hint mt-2">
                    Unduh template:
                    <a href="{{ route('soal.template', 'pg') }}">Template Pilihan Ganda</a> &middot;
                    <a href="{{ route('soal.template', 'essay') }}">Template Essay</a>
                </div>
                <div class="form-hint">
                    Kolom PG: <span class="code-tags" style="display: inline-flex;"><code>pertanyaan</code><code>opsi_a</code><code>opsi_b</code><code>opsi_c</code><code>opsi_d</code><code>opsi_e</code><code>kunci</code><code>bobot</code><code>wacana</code></span>.<br>
                    Untuk soal bergambar atau video YouTube, impor teks soalnya terlebih dahulu sesuai template, lalu unggah gambar/link video secara manual melalui tombol <strong>Edit</strong> pada soal terkait.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-upload-2-line"></i> Impor Soal</button>
            </div>
        </form>
    </dialog>
@endsection

