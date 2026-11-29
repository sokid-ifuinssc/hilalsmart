@extends('layouts.app')

@section('title', 'Soal Ujian: ' . $ujian->judul)
@section('page-title', 'Kelola Soal Ujian')
@section('page-subtitle', $ujian->judul)

@php
    $bisaAtur = $ujian->bolehDiaturOleh(auth()->user());
    $namaMapel = $ujian->mapel?->nama ?? '-';
    $judulHeader = \Illuminate\Support\Str::contains(mb_strtolower($ujian->judul), mb_strtolower($namaMapel))
        ? $ujian->judul
        : $ujian->judul . ' — ' . $namaMapel;
    $punyaHalaman = $punyaKolomHalaman ?? \App\Models\Ujian::punyaKolomHalaman();
    $adaGrupHalaman = $punyaHalaman && $ujian->soal->contains(fn ($s) => ! empty($s->pivot?->halaman));
@endphp

@push('styles')
<style>
    .soal-sort-toolbar {
        padding: .65rem 1rem;
        background: var(--gray-50);
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        flex-direction: column;
        gap: .5rem;
    }
    .soal-item-drag {
        transition: background .15s, border-color .15s, opacity .15s;
    }
    .soal-item-drag.dragging {
        opacity: .48;
        background: #eff6ff;
        border-color: var(--blue-600);
    }
    .soal-item-drag.drag-over {
        border-top: 3px solid var(--blue-600);
    }
    .drag-handle {
        cursor: grab;
        color: var(--gray-400);
        font-size: 1.1rem;
        padding: 2px 3px;
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
    }
    .drag-handle:hover { color: var(--blue-600); }
    .drag-handle:active { cursor: grabbing; }
    @media (max-width: 1080px) {
        .soal-split-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div class="card card-accent">
        <div class="card-body flex items-center justify-between gap-2 wrap">
            <div>
                <div class="flex items-center gap-1 wrap">
                    <span class="badge badge-blue mono">{{ $ujian->kode }}</span>
                    <span class="badge badge-yellow">{{ $ujian->jenis_label }}</span>
                    @unless($bisaAtur)
                        <span class="badge badge-blue"><i class="ri-shield-user-line"></i> Diatur Admin/Panitia</span>
                    @endunless
                    @include('partials.status-ujian', ['ujian' => $ujian])
                </div>
                <h2 class="mt-1 mb-0">{{ $judulHeader }}</h2>
                <div class="text-xs text-muted">{{ $namaMapel }} &middot; Kelas: {{ $ujian->kelas->pluck('nama')->join(', ') ?: '-' }} &middot; Durasi {{ $ujian->durasi }} menit</div>
            </div>
            <div class="actions">
                <a href="{{ route('ujian.preview', $ujian) }}" class="btn btn-soft btn-sm"><i class="ri-eye-line"></i> Pratinjau Ujian</a>
                <a href="{{ route('ujian.soal.export', $ujian) }}" class="btn btn-outline btn-sm"><i class="ri-file-excel-2-line"></i> Ekspor Excel</a>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImportSoalUjian')"><i class="ri-upload-2-line"></i> Impor Excel</button>
                <button type="button" class="btn btn-yellow btn-sm" onclick="openModal('modalGenerate')"><i class="ri-shuffle-line"></i> Ambil Soal Acak</button>
                <button type="button" class="btn btn-green btn-sm" onclick="openModal('modalSoalBaru')"><i class="ri-add-line"></i> Buat Soal Baru</button>
                @if($bisaAtur)
                    <form action="{{ route('ujian.toggle', $ujian) }}" method="POST">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm {{ $ujian->is_active ? 'btn-outline' : 'btn-primary' }}">
                            <i class="{{ $ujian->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }}"></i>
                            {{ $ujian->is_active ? 'Nonaktifkan' : 'Aktifkan Ujian' }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('ujian.index') }}" class="btn btn-outline btn-sm"><i class="ri-arrow-left-line"></i> Kembali</a>
            </div>
        </div>
    </div>

    <div class="grid grid-2 soal-split-grid" style="align-items: start;">
        {{-- Kiri: Soal Terpasang (Atur Urutan & Gabung Halaman) --}}
        <div class="card card-accent-green">
            <div class="card-header">
                <h2><i class="ri-checkbox-multiple-line"></i> Soal di Ujian Ini ({{ $ujian->soal->count() }})</h2>
                @if($ujian->soal->isNotEmpty())
                    <form action="{{ route('ujian.soal.detach-all', $ujian) }}" method="POST" onsubmit="return confirm('Lepas semua soal dari ujian ini? (Soal tetap tersimpan di Bank Soal)')">
                        @csrf @method('DELETE')
                        <button class="btn btn-ghost btn-sm text-red"><i class="ri-close-circle-line"></i> Lepas Semua</button>
                    </form>
                @endif
            </div>

            @if($ujian->soal->isNotEmpty())
                <div class="soal-sort-toolbar">
                    <div class="flex items-center justify-between gap-2 wrap text-xs">
                        <span class="text-muted"><i class="ri-draggable text-blue"></i> Tarik soal ke atas/bawah atau klik panah <strong>&uarr;/&darr;</strong> untuk mengatur urutan.</span>
                        <span id="statusUrutanSoal" class="fw-600 text-muted"></span>
                    </div>

                    @if($punyaHalaman && $ujian->soal->count() >= 2)
                        <div class="flex items-center gap-2 wrap" style="padding-top: .35rem; border-top: 1px dashed var(--gray-200);">
                            <form action="{{ route('ujian.soal.gabung-halaman', $ujian) }}" method="POST" class="flex items-center gap-1 wrap">
                                @csrf @method('PUT')
                                <input type="hidden" name="aksi" value="gabung_rentang">
                                <span class="text-xs fw-600">Gabung 1 Halaman:</span>
                                <span class="text-xs text-muted">No.</span>
                                <input type="number" name="dari" class="form-control" value="1" min="1" max="{{ $ujian->soal->count() }}" style="width: 60px; min-height: 30px; padding: .2rem .4rem; font-size: .8rem;" required>
                                <span class="text-xs text-muted">s.d.</span>
                                <input type="number" name="sampai" class="form-control" value="{{ min(5, $ujian->soal->count()) }}" min="1" max="{{ $ujian->soal->count() }}" style="width: 60px; min-height: 30px; padding: .2rem .4rem; font-size: .8rem;" required>
                                <button type="submit" class="btn btn-soft btn-sm" style="min-height: 30px; padding: .25rem .6rem; font-size: .78rem;">
                                    <i class="ri-pages-line"></i> Gabung
                                </button>
                            </form>

                            <form id="formGabungTercentang" action="{{ route('ujian.soal.gabung-halaman', $ujian) }}" method="POST" class="flex items-center gap-1 wrap ml-auto">
                                @csrf @method('PUT')
                                <input type="hidden" name="aksi" id="aksiGabungInput" value="gabung_pilih">
                                <div id="hiddenGabungIds"></div>
                                <button type="button" class="btn btn-outline btn-sm" style="min-height: 30px; padding: .25rem .55rem; font-size: .76rem;" onclick="kirimAksiGabungTercentang('gabung_pilih')">
                                    Gabung Tercentang
                                </button>
                                <button type="button" class="btn btn-ghost btn-sm" style="min-height: 30px; padding: .25rem .55rem; font-size: .76rem;" onclick="kirimAksiGabungTercentang('pisah_pilih')">
                                    Pisah
                                </button>
                                @if($adaGrupHalaman)
                                    <button type="button" class="btn btn-ghost btn-sm text-red" style="min-height: 30px; padding: .25rem .55rem; font-size: .76rem;" onclick="kirimAksiGabungSemuaPisah()">
                                        Pisah Semua
                                    </button>
                                @endif
                            </form>
                        </div>
                    @elseif(! $punyaHalaman && $ujian->soal->count() >= 2)
                        <div class="text-xs text-muted">
                            <i class="ri-information-line"></i> Jalankan <code>php artisan migrate --force</code> di server untuk mengaktifkan fitur Gabung Soal 1 Halaman.
                        </div>
                    @endif
                </div>
            @endif

            <div class="card-body" id="daftarSoalTerpasang" data-urutan-url="{{ route('ujian.soal.urutan', $ujian) }}" style="max-height: 640px; overflow-y: auto;">
                @forelse($ujian->soal as $i => $s)
                    <div class="q-item soal-item-drag" draggable="true" data-soal-id="{{ $s->id }}">
                        <div class="q-head">
                            <span class="drag-handle" title="Tarik ke atas atau ke bawah"><i class="ri-draggable"></i></span>
                            @if($punyaHalaman && $ujian->soal->count() >= 2)
                                <input type="checkbox" class="gabung-check" value="{{ $s->id }}" style="margin-top: 5px; flex-shrink: 0;" title="Pilih untuk gabung/pisah halaman" aria-label="Pilih soal {{ $i + 1 }}">
                            @endif
                            <div class="q-num">{{ $i + 1 }}</div>
                            <div class="q-text">
                                <div class="flex items-center gap-1 wrap mb-1">
                                    <span class="badge {{ $s->isPg() ? 'badge-green' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                    <span class="badge">Bobot {{ $s->bobot }}</span>
                                    @if($s->isPg())<span class="badge badge-blue">Kunci {{ $s->kunci }}</span>@endif
                                    @if($punyaHalaman && ! empty($s->pivot?->halaman))
                                        <span class="badge badge-blue"><i class="ri-pages-line"></i> Gabung Halaman #{{ $s->pivot->halaman }}</span>
                                    @endif
                                </div>
                                <div>{{ $s->pertanyaan }}</div>
                            </div>
                            <div class="actions" style="flex-shrink: 0;">
                                <button type="button" class="btn-icon btn-naik" onclick="geserSoal(this, -1)" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>
                                <button type="button" class="btn-icon btn-turun" onclick="geserSoal(this, 1)" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>
                                <form action="{{ route('ujian.soal.detach', [$ujian, $s]) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button class="btn-icon danger" title="Lepas dari ujian"><i class="ri-subtract-line"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <i class="ri-file-list-line"></i>
                        Belum ada soal dipasang. Pilih dari bank soal di sebelah kanan, klik <strong>Impor Excel</strong>, atau klik <strong>Ambil Soal Acak</strong>.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Kanan: Bank Soal Tersedia --}}
        <div class="card card-accent">
            <div class="card-header">
                <h2><i class="ri-database-2-line"></i> Pilih dari Bank Soal ({{ $bank->count() }})</h2>
                <form method="GET" class="filters">
                    <select name="mapel" class="form-select" onchange="this.form.submit()">
                        @foreach($mapelList as $m)
                            <option value="{{ $m->id }}" @selected((string) $selectedMapel === (string) $m->id)>{{ $m->nama }} ({{ $m->soal_count }})</option>
                        @endforeach
                        <option value="all" @selected($selectedMapel === 'all')>Semua mapel saya</option>
                    </select>
                    <select name="tipe" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua tipe</option>
                        <option value="pg" @selected(request('tipe') === 'pg')>PG</option>
                        <option value="essay" @selected(request('tipe') === 'essay')>Essay</option>
                    </select>
                </form>
            </div>
            <form action="{{ route('ujian.soal.attach', $ujian) }}" method="POST">
                @csrf
                <div class="card-body" style="max-height: 560px; overflow-y: auto;">
                    @if($bank->isNotEmpty())
                        <div class="flex items-center justify-between gap-1 wrap mb-2">
                            <label class="check text-sm"><input type="checkbox" onclick="document.querySelectorAll('.bank-check').forEach(c=>c.checked=this.checked)"> Pilih semua</label>
                            <div class="flex items-center gap-1 wrap">
                                <button type="button" class="btn btn-danger btn-sm" onclick="hapusBankSoalTerpilih()"><i class="ri-delete-bin-line"></i> Hapus Terpilih</button>
                                <button type="submit" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> Pasang Soal Terpilih</button>
                            </div>
                        </div>
                    @endif
                    @forelse($bank as $s)
                        <div class="q-item">
                            <div class="q-head">
                                <label style="display: flex; align-items: flex-start; gap: .6rem; flex: 1; min-width: 0; cursor: pointer;">
                                    <input type="checkbox" class="bank-check" name="ids[]" value="{{ $s->id }}" style="margin-top: 5px;">
                                    <div class="q-text">
                                        <div class="flex items-center gap-1 wrap mb-1">
                                            <span class="badge {{ $s->isPg() ? 'badge-green' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                            <span class="badge">Bobot {{ $s->bobot }}</span>
                                            <span class="badge badge-blue">{{ $s->mapel?->nama ?? '-' }}</span>
                                        </div>
                                        <div>{{ $s->pertanyaan }}</div>
                                    </div>
                                </label>
                                <div class="actions" style="flex-shrink: 0;">
                                    <a href="{{ route('soal.edit', $s) }}" class="btn-icon" title="Edit soal di Bank Soal"><i class="ri-edit-line"></i></a>
                                    <button type="button" class="btn-icon danger" data-delete-url="{{ route('soal.destroy', $s) }}" onclick="hapusSatuBankSoal(this)" title="Hapus permanen dari Bank Soal"><i class="ri-delete-bin-line"></i></button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="ri-inbox-line"></i>
                            Tidak ada soal tersisa di bank soal untuk filter ini.
                        </div>
                    @endforelse
                </div>
            </form>
            <form id="formHapusBankTerpilih" action="{{ route('soal.bulk-destroy') }}" method="POST" class="hidden">
                @csrf @method('DELETE')
                <div id="hiddenHapusBankIds"></div>
            </form>
            <form id="formHapusBankSatu" method="POST" class="hidden">
                @csrf @method('DELETE')
            </form>
        </div>
    </div>

    {{-- Modal Impor Soal Excel Langsung ke Ujian --}}
    <dialog class="modal" id="modalImportSoalUjian">
        <form action="{{ route('ujian.soal.import', $ujian) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-upload-2-line"></i> Impor Soal Excel ({{ $namaMapel }})</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tipe Soal Bawaan <span class="req">*</span></label>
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
                <div class="form-group mt-2 mb-0">
                    <label class="check text-sm">
                        <input type="checkbox" name="pasang_ke_ujian" value="1" checked>
                        <span>Langsung pasang semua soal hasil impor ke ujian ini</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-upload-2-line"></i> Impor Soal</button>
            </div>
        </form>
    </dialog>

    {{-- Modal Generate Acak --}}
    <dialog class="modal" id="modalGenerate">
        <form action="{{ route('ujian.soal.generate', $ujian) }}" method="POST">
            @csrf
            <input type="hidden" name="mapel_id" value="{{ $targetMapelId }}">
            <div class="modal-header">
                <h3><i class="ri-shuffle-line"></i> Ambil Soal Acak dari Bank Soal</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group mb-0">
                        <label class="form-label" for="jumlah_pg">Jumlah Soal PG (tersedia {{ $sisaPg }})</label>
                        <input type="number" id="jumlah_pg" name="jumlah_pg" class="form-control" value="{{ min(10, $sisaPg) }}" min="0" max="{{ $sisaPg }}">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label" for="jumlah_essay">Jumlah Soal Essay (tersedia {{ $sisaEssay }})</label>
                        <input type="number" id="jumlah_essay" name="jumlah_essay" class="form-control" value="{{ min(2, $sisaEssay) }}" min="0" max="{{ $sisaEssay }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-shuffle-line"></i> Ambil &amp; Pasang Soal</button>
            </div>
        </form>
    </dialog>

    {{-- Modal Buat Soal Baru --}}
    <dialog class="modal modal-lg" id="modalSoalBaru">
        <form action="{{ route('ujian.soal.baru', $ujian) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-add-circle-line"></i> Buat Soal Baru &amp; Pasang ke Ujian</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label">Tipe Soal</label>
                        <div class="seg">
                            <label><input type="radio" name="tipe" value="pg" checked onchange="toggleModalTipe(this.value)"><span>Pilihan Ganda</span></label>
                            <label><input type="radio" name="tipe" value="essay" onchange="toggleModalTipe(this.value)"><span>Essay</span></label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bobot Poin</label>
                        <input type="number" name="bobot" class="form-control" value="1" min="1" max="100" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Pertanyaan <span class="req">*</span></label>
                    <textarea name="pertanyaan" class="form-control" rows="3" required></textarea>
                </div>
                <div class="grid grid-2" style="gap: .6rem; margin-bottom: .75rem;">
                    <div class="form-group mb-0">
                        <label class="form-label">Gambar Soal (Opsional)</label>
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Link Video YouTube (Opsional)</label>
                        <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    </div>
                </div>
                <div id="mPgBox">
                    <div class="grid grid-2" style="gap: .6rem;">
                        <div class="form-group"><label class="form-label">Opsi A *</label><input type="text" name="opsi_a" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Opsi B *</label><input type="text" name="opsi_b" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Opsi C *</label><input type="text" name="opsi_c" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Opsi D *</label><input type="text" name="opsi_d" class="form-control"></div>
                        <div class="form-group"><label class="form-label">Opsi E (Opsional)</label><input type="text" name="opsi_e" class="form-control"></div>
                        <div class="form-group">
                            <label class="form-label">Kunci Jawaban</label>
                            <select name="kunci" class="form-select">
                                @foreach(\App\Models\Soal::HURUF as $h)<option value="{{ $h }}">Opsi {{ $h }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div id="mEssayBox" class="hidden">
                    <div class="form-group mb-0">
                        <label class="form-label">Kata Kunci Essay (dipisah koma)</label>
                        <input type="text" name="kata_kunci" class="form-control" placeholder="kata1, kata2, kata3">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-green"><i class="ri-save-line"></i> Simpan &amp; Pasang</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    function toggleModalTipe(val) {
        document.getElementById('mPgBox').classList.toggle('hidden', val !== 'pg');
        document.getElementById('mEssayBox').classList.toggle('hidden', val !== 'essay');
    }

    /**
     * Nama Fungsi: perbaruiNomorVisualSoal
     * Algoritma: Memperbarui nomor urut tampilan (1..N) pada semua kartu soal serta menonaktifkan tombol Naik pada item pertama dan Turun pada item terakhir.
     */
    function perbaruiNomorVisualSoal() {
        const list = document.getElementById('daftarSoalTerpasang');
        if (!list) return;
        const items = list.querySelectorAll('.soal-item-drag');
        items.forEach((el, idx) => {
            const num = el.querySelector('.q-num');
            if (num) num.textContent = idx + 1;
            const btnUp = el.querySelector('.btn-naik');
            const btnDown = el.querySelector('.btn-turun');
            if (btnUp) btnUp.disabled = idx === 0;
            if (btnDown) btnDown.disabled = idx === items.length - 1;
        });
    }

    /**
     * Nama Fungsi: simpanUrutanSoalOtomatis
     * Algoritma:
     * 1. Kumpulkan urutan ID soal terbaru dari DOM `#daftarSoalTerpasang`.
     * 2. Kirim PUT JSON ke endpoint `data-urutan-url` dan tampilkan status "Urutan tersimpan".
     */
    async function simpanUrutanSoalOtomatis() {
        const list = document.getElementById('daftarSoalTerpasang');
        const statusEl = document.getElementById('statusUrutanSoal');
        if (!list) return;
        const url = list.dataset.urutanUrl;
        const order = Array.from(list.querySelectorAll('.soal-item-drag')).map(el => Number(el.dataset.soalId));
        if (!url || !order.length) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        if (statusEl) {
            statusEl.className = 'fw-600 text-blue';
            statusEl.textContent = 'Menyimpan urutan…';
        }

        try {
            const res = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ order })
            });
            const d = await res.json().catch(() => ({}));
            if (res.ok && d.ok) {
                if (statusEl) {
                    statusEl.className = 'fw-600 text-green';
                    statusEl.innerHTML = '<i class="ri-checkbox-circle-line"></i> Urutan tersimpan';
                }
            } else if (statusEl) {
                statusEl.className = 'fw-600 text-red';
                statusEl.textContent = d.message || 'Gagal menyimpan urutan.';
            }
        } catch (e) {
            if (statusEl) {
                statusEl.className = 'fw-600 text-red';
                statusEl.textContent = 'Gagal terhubung ke server.';
            }
        }
    }

    /**
     * Nama Fungsi: geserSoal
     * Algoritma: Memindahkan kartu soal ke atas (`arah = -1`) atau ke bawah (`arah = 1`), lalu memperbarui nomor dan menyimpan ke server.
     */
    function geserSoal(btn, arah) {
        const item = btn.closest('.soal-item-drag');
        const list = document.getElementById('daftarSoalTerpasang');
        if (!item || !list) return;

        if (arah < 0 && item.previousElementSibling?.classList.contains('soal-item-drag')) {
            list.insertBefore(item, item.previousElementSibling);
        } else if (arah > 0 && item.nextElementSibling?.classList.contains('soal-item-drag')) {
            list.insertBefore(item.nextElementSibling, item);
        } else {
            return;
        }

        perbaruiNomorVisualSoal();
        simpanUrutanSoalOtomatis();
    }

    /**
     * Nama Fungsi: inisialisasiDragSoal
     * Algoritma: Mengatur event `dragstart`, `dragover`, `drop`, dan `dragend` pada kartu soal sehingga soal dapat ditarik ke posisi mana pun.
     */
    (function inisialisasiDragSoal() {
        const list = document.getElementById('daftarSoalTerpasang');
        if (!list) return;
        let dragged = null;

        list.addEventListener('dragstart', e => {
            const item = e.target.closest('.soal-item-drag');
            if (!item) return;
            dragged = item;
            item.classList.add('dragging');
            if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
        });

        list.addEventListener('dragover', e => {
            e.preventDefault();
            const target = e.target.closest('.soal-item-drag');
            list.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
            if (!target || target === dragged) return;
            target.classList.add('drag-over');
        });

        list.addEventListener('drop', e => {
            e.preventDefault();
            const target = e.target.closest('.soal-item-drag');
            list.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
            if (!dragged || !target || target === dragged) return;

            const rect = target.getBoundingClientRect();
            const after = (e.clientY - rect.top) > (rect.height / 2);
            if (after) {
                target.after(dragged);
            } else {
                list.insertBefore(dragged, target);
            }
            perbaruiNomorVisualSoal();
            simpanUrutanSoalOtomatis();
        });

        list.addEventListener('dragend', () => {
            if (dragged) dragged.classList.remove('dragging');
            list.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
            dragged = null;
        });

        perbaruiNomorVisualSoal();
    })();

    /**
     * Nama Fungsi: kirimAksiGabungTercentang
     * Algoritma: Mengumpulkan ID soal yang dicentang (`.gabung-check`), menyisipkan ke form `#formGabungTercentang`, dan mengirim permintaan gabung/pisah halaman.
     */
    function kirimAksiGabungTercentang(aksi) {
        const checked = Array.from(document.querySelectorAll('.gabung-check:checked')).map(c => c.value);
        if (aksi === 'gabung_pilih' && checked.length < 2) {
            alert('Centang minimal 2 soal yang ingin digabung dalam 1 halaman.');
            return;
        }
        if (aksi === 'pisah_pilih' && checked.length < 1) {
            alert('Centang minimal 1 soal yang ingin dipisah dari grup halaman.');
            return;
        }

        const box = document.getElementById('hiddenGabungIds');
        box.innerHTML = '';
        checked.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'soal_ids[]';
            inp.value = id;
            box.appendChild(inp);
        });
        document.getElementById('aksiGabungInput').value = aksi;
        document.getElementById('formGabungTercentang').submit();
    }

    /**
     * Nama Fungsi: kirimAksiGabungSemuaPisah
     * Algoritma: Mengirim perintah `pisah_semua` setelah konfirmasi agar seluruh soal kembali tampil 1 soal per halaman.
     */
    function kirimAksiGabungSemuaPisah() {
        if (!confirm('Pisahkan semua grup halaman agar tiap soal tampil terpisah?')) return;
        document.getElementById('hiddenGabungIds').innerHTML = '';
        document.getElementById('aksiGabungInput').value = 'pisah_semua';
        document.getElementById('formGabungTercentang').submit();
    }

    /**
     * Nama Fungsi: hapusBankSoalTerpilih
     * Algoritma:
     * 1. Kumpulkan semua checkbox `.bank-check:checked`; jika kosong tampilkan peringatan.
     * 2. Minta konfirmasi penghapusan permanen dari Bank Soal.
     * 3. Isi `#hiddenHapusBankIds` dengan input `ids[]` lalu submit `#formHapusBankTerpilih`.
     */
    function hapusBankSoalTerpilih() {
        const checked = Array.from(document.querySelectorAll('.bank-check:checked')).map(c => c.value);
        if (!checked.length) {
            alert('Centang minimal 1 soal dari Bank Soal yang ingin dihapus.');
            return;
        }
        if (!confirm(`Hapus permanen ${checked.length} soal terpilih dari Bank Soal? Soal yang dihapus tidak dapat dikembalikan.`)) return;

        const box = document.getElementById('hiddenHapusBankIds');
        box.innerHTML = '';
        checked.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            box.appendChild(inp);
        });
        document.getElementById('formHapusBankTerpilih').submit();
    }

    /**
     * Nama Fungsi: hapusSatuBankSoal
     * Algoritma: Meminta konfirmasi penghapusan permanen satu soal dari Bank Soal lalu mengirim form `#formHapusBankSatu` ke URL pada `data-delete-url`.
     */
    function hapusSatuBankSoal(btn) {
        const url = btn?.dataset?.deleteUrl;
        if (!url) return;
        if (!confirm('Hapus permanen soal ini dari Bank Soal? Soal yang dihapus tidak dapat dikembalikan.')) return;
        const form = document.getElementById('formHapusBankSatu');
        form.action = url;
        form.submit();
    }
</script>
@endpush
