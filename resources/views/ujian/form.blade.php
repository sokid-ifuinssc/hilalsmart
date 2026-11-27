@extends('layouts.app')

@php
    $edit = $ujian->exists;
    $isAdminUser = auth()->user()->isAdmin();
    $daftarJenis = $jenisOptions ?? \App\Models\Ujian::jenisTersediaUntuk(auth()->user());
    $terpilih = collect(old('kelas_ids', $kelasTerpilih ?? []))->map(fn ($v) => (int) $v)->all();
    $mapelTerpilihIds = collect(old('mapel_ids', $mapelTerpilih ?? ($ujian->mapel_id ? [$ujian->mapel_id] : [])))->map(fn ($v) => (int) $v)->all();
@endphp

@section('title', $edit ? 'Edit Ujian' : 'Buat Ujian')
@section('page-title', $edit ? 'Edit Ujian' : 'Buat Ujian Baru')
@section('page-subtitle', 'Kelola Ujian')

@section('content')
    @if($mapelList->isEmpty())
        <div class="alert alert-warn mb-3">
            <i class="ri-information-line"></i>
            <div>Anda belum memiliki mata pelajaran yang ditugaskan. Silakan hubungi Admin/Operator untuk menugaskan mata pelajaran kepada akun Anda sebelum membuat ujian.</div>
        </div>
    @endif

    <form action="{{ $edit ? route('ujian.update', $ujian) : route('ujian.store') }}" method="POST">
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="grid grid-2" style="align-items: start;">
            <div class="card card-accent">
                <div class="card-header">
                    <h2><i class="ri-file-list-3-line"></i> Informasi & Jadwal Ujian</h2>
                </div>
                <div class="card-body">
                    <div class="grid grid-2" style="gap: .75rem;">
                        <div class="form-group">
                            <label class="form-label" for="kode">Kode Ujian {{ ! $edit ? '(Opsional)' : '' }}</label>
                            <input type="text" id="kode" name="kode" class="form-control mono" value="{{ old('kode', $ujian->kode) }}" placeholder="Otomatis jika dikosongkan" maxlength="30">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="jenis">Jenis Pelaksanaan Ujian <span class="req">*</span></label>
                            <select id="jenis" name="jenis" class="form-select" required onchange="onJenisChange(this.value)">
                                @foreach($daftarJenis as $k => $v)
                                    <option value="{{ $k }}" @selected(old('jenis', $ujian->jenis) === $k)>{{ $k }} — {{ $v }}</option>
                                @endforeach
                            </select>
                            @unless($isAdminUser)
                                <div class="form-hint">PTS, PAS, PAT &amp; ujian paket diatur oleh Admin/Panitia dan tampil otomatis di Kelola Ujian.</div>
                            @endunless
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="judul">Judul Ujian / Pelaksanaan <span class="req">*</span></label>
                        <input type="text" id="judul" name="judul" class="form-control" value="{{ old('judul', $ujian->judul ?: ($isAdminUser ? 'Penilaian Tengah Semester (PTS) Ganjil' : 'Ulangan Harian')) }}" placeholder="{{ $isAdminUser ? 'Contoh: Penilaian Tengah Semester (PTS) Ganjil 2026/2027' : 'Contoh: Ulangan Harian Bab 1' }}" required maxlength="255">
                        <div class="form-hint">Jika memilih banyak mata pelajaran di samping, nama mata pelajaran otomatis disematkan pada setiap ujian.</div>
                    </div>

                    @if($edit)
                        <div class="form-group">
                            <label class="form-label" for="mapel_id">Mata Pelajaran <span class="req">*</span></label>
                            <select id="mapel_id" name="mapel_id" class="form-select" required>
                                @foreach($mapelList as $m)
                                    <option value="{{ $m->id }}" @selected(old('mapel_id', $ujian->mapel_id) == $m->id)>{{ $m->nama }} ({{ $m->jurusan_label }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-2" style="gap: .75rem;">
                        <div class="form-group">
                            <label class="form-label" for="waktu_mulai">Waktu Mulai <span class="req">*</span></label>
                            <input type="datetime-local" id="waktu_mulai" name="waktu_mulai" class="form-control" value="{{ old('waktu_mulai', optional($ujian->waktu_mulai)->format('Y-m-d\TH:i')) }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="waktu_selesai">Waktu Selesai <span class="req">*</span></label>
                            <input type="datetime-local" id="waktu_selesai" name="waktu_selesai" class="form-control" value="{{ old('waktu_selesai', optional($ujian->waktu_selesai)->format('Y-m-d\TH:i')) }}" required>
                        </div>
                    </div>

                    <div class="grid grid-3" style="gap: .75rem;">
                        <div class="form-group">
                            <label class="form-label" for="durasi">Durasi (menit) <span class="req">*</span></label>
                            <input type="number" id="durasi" name="durasi" class="form-control" value="{{ old('durasi', $ujian->durasi ?: 60) }}" min="1" max="600" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="kkm">KKM (0–100) <span class="req">*</span></label>
                            <input type="number" id="kkm" name="kkm" class="form-control" value="{{ old('kkm', $ujian->kkm ?? 75) }}" min="0" max="100" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="max_pelanggaran">Batas Pindah Tab <span class="req">*</span></label>
                            <input type="number" id="max_pelanggaran" name="max_pelanggaran" class="form-control" value="{{ old('max_pelanggaran', $ujian->max_pelanggaran ?: 3) }}" min="1" max="10" required>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label" for="keterangan">Petunjuk / Keterangan Ujian</label>
                        <textarea id="keterangan" name="keterangan" class="form-control" rows="2" placeholder="Petunjuk tambahan untuk peserta ujian (opsional)">{{ old('keterangan', $ujian->keterangan) }}</textarea>
                    </div>
                </div>
            </div>

            <div>
                @unless($edit)
                    <div class="card card-accent-blue mb-3">
                        <div class="card-header">
                            <div>
                                <h2><i class="ri-book-read-line"></i> Pilih Pelajaran yang Diujikan <span class="req">*</span></h2>
                                <div class="text-xs text-muted">Bisa pilih 1 mapel atau banyak mapel serempak (misal PTS / PAS).</div>
                            </div>
                            <div class="actions">
                                <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAllMapel(true)">Pilih semua</button>
                                <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAllMapel(false)">Reset</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="search mb-2">
                                <i class="ri-search-line"></i>
                                <input type="text" id="cariMapelInput" class="form-control" placeholder="Cari mata pelajaran…" oninput="filterMapelBoxes(this.value)">
                            </div>
                            <div class="check-grid" style="max-height: 260px; overflow-y: auto;">
                                @forelse($mapelList as $m)
                                    <label class="chip-check blue mapel-item-box" data-nama="{{ strtolower($m->nama . ' ' . $m->kode . ' ' . $m->jurusan_label) }}">
                                        <input type="checkbox" class="mapel-check" name="mapel_ids[]" value="{{ $m->id }}" {{ in_array($m->id, $mapelTerpilihIds, true) ? 'checked' : '' }} onchange="updateMapelCount()">
                                        <span><strong>{{ $m->nama }}</strong> <small style="opacity: .75;">({{ $m->kode }} &middot; {{ $m->jurusan_label }})</small></span>
                                    </label>
                                @empty
                                    <span class="text-sm text-muted">Tidak ada mata pelajaran.</span>
                                @endforelse
                            </div>
                            @error('mapel_ids')<div class="invalid mt-1">{{ $message }}</div>@enderror
                            <div class="flex items-center justify-between text-xs text-muted mt-2">
                                <span id="mapelCountLabel"><strong id="totalMapelTerpilih">{{ count($mapelTerpilihIds) }}</strong> mata pelajaran dipilih</span>
                                <label class="check text-xs">
                                    <input type="checkbox" name="sesuaikan_kelas_mapel" value="1" checked>
                                    <span>Sesuaikan kelas kejuruan otomatis</span>
                                </label>
                            </div>
                        </div>
                    </div>
                @endunless

                <div class="card card-accent-green mb-3">
                    <div class="card-header">
                        <h2><i class="ri-community-line"></i> Kelas Tujuan <span class="req">*</span></h2>
                        <div class="actions">
                            <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAllKelas(true)">Pilih semua</button>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAllKelas(false)">Reset</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="check-grid" style="max-height: 200px; overflow-y: auto;">
                            @forelse($kelasList as $k)
                                <label class="chip-check green">
                                    <input type="checkbox" class="kelas-check" name="kelas_ids[]" value="{{ $k->id }}" {{ in_array($k->id, $terpilih, true) ? 'checked' : '' }}>
                                    <span>{{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}</span>
                                </label>
                            @empty
                                <span class="text-sm text-muted">Belum ada kelas terdaftar.</span>
                            @endforelse
                        </div>
                        @error('kelas_ids')<div class="invalid mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card card-accent-yellow">
                    <div class="card-header"><h2><i class="ri-shield-check-line"></i> Pengaturan & Keamanan CBT</h2></div>
                    <div class="card-body">
                        <div class="switch-row mb-2">
                            <div><div class="t">Acak Urutan Soal</div><div class="d">Setiap siswa mendapat urutan nomor soal yang berbeda.</div></div>
                            <label class="check"><input type="checkbox" name="acak_soal" value="1" {{ old('acak_soal', $ujian->acak_soal ?? true) ? 'checked' : '' }}></label>
                        </div>
                        <div class="switch-row">
                            <div><div class="t">Tampilkan Nilai ke Siswa</div><div class="d">Siswa dapat melihat nilai akhir segera setelah menyelesaikan ujian.</div></div>
                            <label class="check"><input type="checkbox" name="tampilkan_nilai" value="1" {{ old('tampilkan_nilai', $ujian->tampilkan_nilai ?? true) ? 'checked' : '' }}></label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-2 wrap mt-3">
            <button type="submit" class="btn btn-primary btn-lg"><i class="ri-save-line"></i> {{ $edit ? 'Simpan Perubahan' : 'Buat Ujian & Jadwal' }}</button>
            <a href="{{ route('ujian.index') }}" class="btn btn-outline btn-lg">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    function toggleAllKelas(state = null) {
        const boxes = document.querySelectorAll('.kelas-check');
        const next = state !== null ? state : !Array.from(boxes).every(b => b.checked);
        boxes.forEach(b => b.checked = next);
    }

    function toggleAllMapel(state) {
        document.querySelectorAll('.mapel-check').forEach(b => {
            const parent = b.closest('.mapel-item-box');
            if (parent && parent.style.display !== 'none') {
                b.checked = state;
            }
        });
        updateMapelCount();
    }

    function updateMapelCount() {
        const cnt = document.querySelectorAll('.mapel-check:checked').length;
        const el = document.getElementById('totalMapelTerpilih');
        if (el) el.textContent = cnt;
    }

    function filterMapelBoxes(val) {
        const q = val.trim().toLowerCase();
        document.querySelectorAll('.mapel-item-box').forEach(el => {
            const txt = el.getAttribute('data-nama') || '';
            el.style.display = txt.includes(q) ? '' : 'none';
        });
    }

    function onJenisChange(val) {
        const judulEl = document.getElementById('judul');
        if (judulEl && !judulEl.value.includes('—')) {
            const labelMap = {
                'PTS': 'Penilaian Tengah Semester (PTS) Ganjil',
                'PAS': 'Penilaian Akhir Semester (PAS) Ganjil',
                'PAT': 'Penilaian Akhir Tahun (PAT)',
                'UH': 'Ulangan Harian',
                'Tryout': 'Tryout CBT',
                'Remedial': 'Remedial Ujian',
            };
            if (labelMap[val]) {
                judulEl.value = labelMap[val];
            }
        }
    }
</script>
@endpush

