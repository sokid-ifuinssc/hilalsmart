@extends('layouts.app')

@php
    $edit = $ujian->exists;
    $isAdminUser = auth()->user()->isAdmin();
    $daftarJenis = $jenisOptions ?? \App\Models\Ujian::jenisTersediaUntuk(auth()->user());
    $terpilih = collect(old('kelas_ids', $kelasTerpilih ?? []))->map(fn ($v) => (int) $v)->all();
    $eskulTerpilihIds = collect(old('eskul_ids', $eskulTerpilih ?? []))->map(fn ($v) => (int) $v)->all();
    $siswaTerpilihIds = collect(old('siswa_ids', $siswaTerpilih ?? []))->map(fn ($v) => (int) $v)->all();
    $jenisKunci = $jenisKunci ?? null;
    $terjadwalJenis = $terjadwalJenis ?? [];
    $terjadwalPaket = $terjadwalPaket ?? [];
    $judulDefault = ['PTS' => 'Penilaian Tengah Semester (PTS) Ganjil', 'PAS' => 'Penilaian Akhir Semester (PAS) Ganjil', 'PAT' => 'Penilaian Akhir Tahun (PAT)', 'UH' => 'Ulangan Harian'];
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
                            <label class="form-label" for="jenis">Jenis Ujian <span class="req">*</span></label>
                            <select id="jenis" name="jenis" class="form-select" required onchange="onJenisChange(this.value)">
                                @foreach($daftarJenis as $k => $v)
                                    <option value="{{ $k }}" @selected(old('jenis', $ujian->jenis) === $k)>{{ $k }} — {{ $v }}</option>
                                @endforeach
                            </select>
                            @if($jenisKunci && ! $edit)
                                <div class="form-hint"><i class="ri-lock-line"></i> Terkunci ke <strong>{{ $jenisKunci }}</strong> sesuai tab yang dipilih. <a href="{{ route('ujian.create') }}">Ganti jenis ujian</a></div>
                            @endif
                            @unless($isAdminUser)
                                <div class="form-hint">PTS, PAS, PAT &amp; ujian paket diatur oleh Admin/Panitia dan tampil otomatis di Kelola Ujian.</div>
                            @endunless
                        </div>
                    </div>

                    @if($isAdminUser && ($paketList ?? collect())->isNotEmpty())
                        <div class="form-group">
                            <label class="form-label" for="paket_ujian_id">Masukkan ke Paket Ujian (Opsional)</label>
                            <select id="paket_ujian_id" name="paket_ujian_id" class="form-select" onchange="onPaketChange(this)">
                                <option value="">— Tidak masuk Paket Ujian (Ujian terpisah) —</option>
                                @foreach($paketList as $pk)
                                    <option value="{{ $pk->id }}" data-jenis="{{ $pk->jenis }}" data-nama="{{ $pk->nama }}" @selected((string) old('paket_ujian_id', $ujian->paket_ujian_id) === (string) $pk->id)>
                                        {{ $pk->nama }} ({{ $pk->jenis }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-hint">Pilih paket jika ujian ini bagian dari kegiatan resmi/terpaket agar otomatis masuk ke Cetak Jadwal &amp; Kartu Ujian paket tersebut.</div>
                        </div>
                    @endif

                    <div class="form-group">
                        <label class="form-label" for="judul">Judul Ujian <span class="req">*</span></label>
                        <input type="text" id="judul" name="judul" class="form-control" value="{{ old('judul', $ujian->judul ?: ($judulDefault[$jenisKunci ?? ''] ?? ($isAdminUser ? 'Penilaian Tengah Semester (PTS) Ganjil' : 'Ulangan Harian'))) }}" placeholder="{{ $isAdminUser ? 'Contoh: Penilaian Tengah Semester (PTS) Ganjil 2026/2027' : 'Contoh: Ulangan Harian Bab 1' }}" required maxlength="255">
                        <div class="form-hint">Jika memilih lebih dari satu mata pelajaran, nama mapel otomatis ditambahkan di belakang judul.</div>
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
                            <label class="form-label" for="max_pelanggaran">Batas Keluar Layar <span class="req">*</span></label>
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
                                <div class="text-xs text-muted">Bisa pilih 1 atau beberapa mata pelajaran sekaligus.</div>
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
                                    <label class="chip-check blue mapel-item-box" data-nama="{{ strtolower($m->nama . ' ' . $m->kode . ' ' . $m->jurusan_label) }}" data-jenis-terjadwal='@json($terjadwalJenis[$m->id] ?? [])' data-paket-terjadwal='@json($terjadwalPaket[$m->id] ?? [])'>
                                        <input type="checkbox" class="mapel-check" name="mapel_ids[]" value="{{ $m->id }}" {{ in_array($m->id, $mapelTerpilihIds, true) ? 'checked' : '' }} onchange="updateMapelCount()" data-awal="{{ in_array($m->id, $mapelTerpilihIds, true) ? 1 : 0 }}">
                                        <span><strong>{{ $m->nama }}</strong> <small style="opacity: .75;">({{ $m->kode }} &middot; {{ $m->jurusan_label }})</small></span>
                                    </label>
                                @empty
                                    <span class="text-sm text-muted">Tidak ada mata pelajaran.</span>
                                @endforelse
                            </div>
                            @error('mapel_ids')<div class="invalid mt-1">{{ $message }}</div>@enderror
                            <div class="flex items-center justify-between text-xs text-muted mt-2">
                                <span id="mapelCountLabel"><strong id="totalMapelTerpilih">{{ count($mapelTerpilihIds) }}</strong> mata pelajaran dipilih</span>
                                @unless($edit)
                                    <label class="check text-xs" title="Mapel yang sudah dijadwalkan pada jenis/paket ini disembunyikan agar tidak terbuat ganda">
                                        <input type="checkbox" id="tampilTerjadwal" onchange="refreshMapel()">
                                        <span>Tampilkan mapel yang sudah dijadwalkan (<strong id="jmlTerjadwal">0</strong>)</span>
                                    </label>
                                @endunless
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
                        <div>
                            <h2><i class="ri-community-line"></i> Target Peserta Ujian <span class="req">*</span></h2>
                            <div class="text-xs text-muted">Pilih Kelas, grup Eskul (lintas kelas), dan/atau Siswa Perorangan (minimal 1 sumber terisi).</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="flex items-center justify-between mb-1">
                            <div class="text-sm fw-700">1. Per Kelas</div>
                            <div class="actions">
                                <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAllKelas(true)">Pilih semua</button>
                                <button type="button" class="btn btn-ghost btn-sm" onclick="toggleAllKelas(false)">Reset</button>
                            </div>
                        </div>
                        <div class="check-grid mb-3" style="max-height: 170px; overflow-y: auto;">
                            @forelse($kelasList as $k)
                                <label class="chip-check green">
                                    <input type="checkbox" class="kelas-check" name="kelas_ids[]" value="{{ $k->id }}" {{ in_array($k->id, $terpilih, true) ? 'checked' : '' }}>
                                    <span>{{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}</span>
                                </label>
                            @empty
                                <span class="text-sm text-muted">Belum ada kelas terdaftar.</span>
                            @endforelse
                        </div>
                        @error('kelas_ids')<div class="invalid mb-2">{{ $message }}</div>@enderror

                        @if(($eskulList ?? collect())->isNotEmpty())
                            <div class="flex items-center justify-between mb-1">
                                <div class="text-sm fw-700">2. Per Eskul <span class="text-xs text-muted">(lintas kelas)</span></div>
                                <div class="actions">
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.eskul-check').forEach(b=>b.checked=true)">Pilih semua</button>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.eskul-check').forEach(b=>b.checked=false)">Reset</button>
                                </div>
                            </div>
                            <div class="check-grid mb-3" style="max-height: 150px; overflow-y: auto;">
                                @foreach($eskulList as $es)
                                    <label class="chip-check blue">
                                        <input type="checkbox" class="eskul-check" name="eskul_ids[]" value="{{ $es->id }}" {{ in_array($es->id, $eskulTerpilihIds, true) ? 'checked' : '' }}>
                                        <span>{{ $es->nama }} <small style="opacity:.75;">({{ $es->siswa_count }} siswa)</small></span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        @if(\App\Models\Ujian::punyaTabelUjianSiswa())
                            <div class="flex items-center justify-between gap-1 wrap mb-1">
                                <div class="text-sm fw-700">3. Perorangan (Pilih Siswa) <span class="badge badge-yellow" id="badgeSiswaTerpilih">{{ count($siswaTerpilihIds) }} dipilih</span></div>
                                <div class="actions">
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="toggleVisibleSiswa(true)">Pilih tampil</button>
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="toggleVisibleSiswa(false)">Reset</button>
                                </div>
                            </div>
                            <div class="grid grid-2 mb-2" style="gap:.5rem;">
                                <select id="filterKelasSiswa" class="form-select" onchange="filterSiswaPeserta()">
                                    <option value="">Semua kelas siswa</option>
                                    @foreach($kelasList as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                    @endforeach
                                </select>
                                <div class="search">
                                    <i class="ri-search-line"></i>
                                    <input type="text" id="cariSiswaPeserta" class="form-control" placeholder="Cari nama / NIS siswa…" oninput="filterSiswaPeserta()">
                                </div>
                            </div>
                            <div class="check-grid" style="max-height: 185px; overflow-y: auto; border:1px solid var(--gray-200); border-radius:8px; padding:.5rem;">
                                @forelse($siswaList as $sw)
                                    <label class="chip-check siswa-item-box" data-kelas-id="{{ $sw->kelas_id }}" data-nama="{{ strtolower($sw->name . ' ' . $sw->username . ' ' . ($sw->kelas?->nama ?? '')) }}">
                                        <input type="checkbox" class="siswa-peserta-check" name="siswa_ids[]" value="{{ $sw->id }}" {{ in_array($sw->id, $siswaTerpilihIds, true) ? 'checked' : '' }} onchange="updateSiswaCount()">
                                        <span>{{ $sw->name }} <small style="opacity:.75;">({{ $sw->kelas?->nama ?? '-' }})</small></span>
                                    </label>
                                @empty
                                    <span class="text-xs text-muted">Belum ada data siswa aktif.</span>
                                @endforelse
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card card-accent-yellow">
                    <div class="card-header"><h2><i class="ri-shield-check-line"></i> Pengaturan Ujian</h2></div>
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

    function filterMapelBoxes() { refreshMapel(); }

    /** Tampilkan mapel sesuai pencarian; sembunyikan yang sudah dijadwalkan (jenis/paket terpilih) kecuali diminta. */
    function refreshMapel() {
        const q = (document.getElementById('cariMapelInput')?.value || '').trim().toLowerCase();
        const jenis = document.getElementById('jenis')?.value || '';
        const paket = parseInt(document.getElementById('paket_ujian_id')?.value || '0', 10);
        const modeBuat = !!document.getElementById('tampilTerjadwal');
        const tampil = modeBuat ? document.getElementById('tampilTerjadwal').checked : true;
        let jml = 0;
        document.querySelectorAll('.mapel-item-box').forEach(el => {
            const txt = el.getAttribute('data-nama') || '';
            let terjadwal = false;
            if (modeBuat) {
                const dJenis = JSON.parse(el.dataset.jenisTerjadwal || '[]');
                const dPaket = JSON.parse(el.dataset.paketTerjadwal || '[]');
                const cb = el.querySelector('.mapel-check');
                terjadwal = (paket ? dPaket.includes(paket) : dJenis.includes(jenis)) && !(cb && cb.dataset.awal === '1');
                if (terjadwal) { jml++; if (!tampil && cb) cb.checked = false; }
            }
            el.style.display = (txt.includes(q) && (tampil || !terjadwal)) ? '' : 'none';
        });
        const j = document.getElementById('jmlTerjadwal'); if (j) j.textContent = jml;
        updateMapelCount();
    }
    document.addEventListener('DOMContentLoaded', refreshMapel);

    function onJenisChange(val) {
        refreshMapel();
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

    /**
     * Nama Fungsi: onPaketChange
     * Algoritma: Saat Admin memilih Paket Ujian, otomatis sesuaikan dropdown Jenis Ujian dan (pada pembuatan baru) isi awal Judul Ujian mengikuti nama paket.
     */
    function onPaketChange(sel) {
        const opt = sel?.options?.[sel.selectedIndex];
        if (!opt || !opt.value) return;

        const jenis = opt.dataset.jenis;
        const nama = opt.dataset.nama;
        const jenisEl = document.getElementById('jenis');
        if (jenisEl && jenis) {
            jenisEl.value = jenis;
        }
        const judulEl = document.getElementById('judul');
        const isEdit = {{ $edit ? 'true' : 'false' }};
        if (judulEl && nama && !isEdit) {
            judulEl.value = nama;
        }
        refreshMapel();
    }
    /**
     * Nama Fungsi: filterSiswaPeserta
     * Algoritma: Menyaring daftar siswa peserta perorangan berdasarkan pilihan kelas dan kata pencarian nama/username.
     */
    function filterSiswaPeserta() {
        const kelasId = document.getElementById('filterKelasSiswa')?.value || '';
        const q = (document.getElementById('cariSiswaPeserta')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.siswa-item-box').forEach(el => {
            const cocokKelas = !kelasId || el.dataset.kelasId === kelasId;
            const cocokNama = !q || (el.dataset.nama || '').includes(q);
            el.style.display = (cocokKelas && cocokNama) ? '' : 'none';
        });
    }

    /**
     * Nama Fungsi: toggleVisibleSiswa
     * Algoritma: Mencabang atau mengosongkan seluruh checkbox siswa perorangan yang sedang tampil pada filter saat ini.
     */
    function toggleVisibleSiswa(state) {
        document.querySelectorAll('.siswa-item-box').forEach(el => {
            if (el.style.display !== 'none') {
                const cb = el.querySelector('.siswa-peserta-check');
                if (cb) cb.checked = state;
            }
        });
        updateSiswaCount();
    }

    /**
     * Nama Fungsi: updateSiswaCount
     * Algoritma: Menghitung jumlah siswa perorangan yang dicentang dan memperbarui teks badge `#badgeSiswaTerpilih`.
     */
    function updateSiswaCount() {
        const cnt = document.querySelectorAll('.siswa-peserta-check:checked').length;
        const badge = document.getElementById('badgeSiswaTerpilih');
        if (badge) badge.textContent = `${cnt} dipilih`;
    }
</script>
@endpush
