@extends('layouts.app')

@section('title', 'Soal Ujian: ' . $ujian->judul)
@section('page-title', 'Kelola Soal Ujian')
@section('page-subtitle', $ujian->judul)

@php $bisaAtur = $ujian->bolehDiaturOleh(auth()->user()); @endphp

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
                <h2 class="mt-1 mb-0">{{ $ujian->judul }} — {{ $ujian->mapel?->nama ?? '-' }}</h2>
                <div class="text-xs text-muted">Kelas: {{ $ujian->kelas->pluck('nama')->join(', ') }} &middot; Durasi {{ $ujian->durasi }} menit</div>
            </div>
            <div class="actions">
                <a href="{{ route('ujian.preview', $ujian) }}" class="btn btn-soft btn-sm"><i class="ri-eye-line"></i> Pratinjau Ujian</a>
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

    <div class="grid grid-2" style="align-items: start;">
        {{-- Kiri: Soal Terpasang --}}
        <div class="card card-accent-green">
            <div class="card-header">
                <h2><i class="ri-checkbox-multiple-line"></i> Soal di Ujian Ini ({{ $ujian->soal->count() }})</h2>
                @if($ujian->soal->isNotEmpty())
                    <form action="{{ route('ujian.soal.detach-all', $ujian) }}" method="POST" onsubmit="return confirm('Lepas semua soal dari ujian ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-ghost btn-sm text-red"><i class="ri-close-circle-line"></i> Lepas Semua</button>
                    </form>
                @endif
            </div>
            <div class="card-body" style="max-height: 640px; overflow-y: auto;">
                @forelse($ujian->soal as $i => $s)
                    <div class="q-item">
                        <div class="q-head">
                            <div class="q-num">{{ $i + 1 }}</div>
                            <div class="q-text">
                                <div class="flex items-center gap-1 wrap mb-1">
                                    <span class="badge {{ $s->isPg() ? 'badge-green' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                    <span class="badge">Bobot {{ $s->bobot }}</span>
                                    @if($s->isPg())<span class="badge badge-blue">Kunci {{ $s->kunci }}</span>@endif
                                </div>
                                <div>{{ $s->pertanyaan }}</div>
                            </div>
                            <form action="{{ route('ujian.soal.detach', [$ujian, $s]) }}" method="POST">
                                @csrf @method('DELETE')
                                <button class="btn-icon danger" title="Lepas dari ujian"><i class="ri-subtract-line"></i></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <i class="ri-file-list-line"></i>
                        Belum ada soal dipasang. Pilih dari bank soal di sebelah kanan atau klik <strong>Ambil Soal Acak</strong>.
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
                        <div class="flex items-center justify-between mb-2">
                            <label class="check text-sm"><input type="checkbox" onclick="document.querySelectorAll('.bank-check').forEach(c=>c.checked=this.checked)"> Pilih semua</label>
                            <button class="btn btn-primary btn-sm"><i class="ri-add-line"></i> Pasang Soal Terpilih</button>
                        </div>
                    @endif
                    @forelse($bank as $s)
                        <label class="q-item" style="display: block; cursor: pointer;">
                            <div class="q-head">
                                <input type="checkbox" class="bank-check" name="ids[]" value="{{ $s->id }}" style="margin-top: 5px;">
                                <div class="q-text">
                                    <div class="flex items-center gap-1 wrap mb-1">
                                        <span class="badge {{ $s->isPg() ? 'badge-green' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                        <span class="badge">Bobot {{ $s->bobot }}</span>
                                        <span class="badge badge-blue">{{ $s->mapel?->nama ?? '-' }}</span>
                                    </div>
                                    <div>{{ $s->pertanyaan }}</div>
                                </div>
                            </div>
                        </label>
                    @empty
                        <div class="empty-state">
                            <i class="ri-inbox-line"></i>
                            Tidak ada soal tersisa di bank soal untuk filter ini.
                        </div>
                    @endforelse
                </div>
            </form>
        </div>
    </div>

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
                <h3><i class="ri-add-circle-line"></i> Buat Soal Baru & Pasang ke Ujian</h3>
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
                <button class="btn btn-green"><i class="ri-save-line"></i> Simpan & Pasang</button>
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
</script>
@endpush

