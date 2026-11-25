@extends('layouts.app')

@php
    $edit = $soal->exists;
    $tipeNow = old('tipe', $soal->tipe ?: 'pg');
@endphp

@section('title', $edit ? 'Edit Soal' : 'Tambah Soal')
@section('page-title', $edit ? 'Edit Soal' : 'Tambah Soal Baru')
@section('page-subtitle', 'Bank Soal')

@section('content')
    <form action="{{ $edit ? route('soal.update', $soal) : route('soal.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="card card-accent">
            <div class="card-header">
                <h2><i class="ri-questionnaire-line"></i> Detail Soal</h2>
                <a href="{{ route('soal.index', array_filter(['mapel' => $soal->mapel_id])) }}" class="btn btn-outline btn-sm"><i class="ri-arrow-left-line"></i> Kembali</a>
            </div>
            <div class="card-body">
                <div class="grid grid-3" style="gap: .75rem;">
                    <div class="form-group">
                        <label class="form-label" for="mapel_id">Mata Pelajaran <span class="req">*</span></label>
                        <select id="mapel_id" name="mapel_id" class="form-select @error('mapel_id') is-invalid @enderror" required onchange="filterPassages()">
                            <option value="">— Pilih mapel —</option>
                            @foreach($mapelList as $m)
                                <option value="{{ $m->id }}" @selected(old('mapel_id', $soal->mapel_id) == $m->id)>{{ $m->nama }} ({{ $m->kode }})</option>
                            @endforeach
                        </select>
                        @if(auth()->user()->isGuru())
                            <div class="form-hint">Hanya menampilkan mata pelajaran yang ditugaskan kepada Anda ({{ $mapelList->count() }} mapel).</div>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipe Soal <span class="req">*</span></label>
                        <div class="seg">
                            <label><input type="radio" name="tipe" value="pg" {{ $tipeNow === 'pg' ? 'checked' : '' }} onchange="toggleTipe()"><span>Pilihan Ganda</span></label>
                            <label><input type="radio" name="tipe" value="essay" {{ $tipeNow === 'essay' ? 'checked' : '' }} onchange="toggleTipe()"><span>Essay</span></label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="bobot">Bobot Poin <span class="req">*</span></label>
                        <input type="number" id="bobot" name="bobot" class="form-control" value="{{ old('bobot', $soal->bobot ?: 1) }}" min="1" max="100" required>
                    </div>
                </div>

                {{-- Bacaan / Wacana Bersama (untuk soal Bahasa Indonesia / Inggris dll.) --}}
                <div class="form-group" style="background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: 10px; padding: .85rem 1rem;">
                    <label class="form-label" for="passage_id"><i class="ri-article-line text-blue"></i> Bacaan / Wacana Bersama (Opsional — untuk beberapa soal dengan paragraf yang sama)</label>
                    <select id="passage_id" name="passage_id" class="form-select mb-2" onchange="toggleWacanaBaru()">
                        <option value="">— Tanpa bacaan / tulis bacaan baru di bawah —</option>
                        @foreach($passageList ?? [] as $p)
                            <option value="{{ $p->id }}" data-mapel="{{ $p->mapel_id }}" @selected(old('passage_id', $soal->passage_id) == $p->id)>
                                [Bacaan #{{ $p->id }}] {{ $p->cuplikan }}
                            </option>
                        @endforeach
                    </select>
                    <div id="boxWacanaBaru">
                        <textarea name="wacana_baru" id="wacana_baru" class="form-control" rows="3" placeholder="Ketik teks bacaan/paragraf baru di sini jika soal ini memiliki wacana baru (bacaan ini otomatis dapat dipilih kembali untuk soal berikutnya)…">{{ old('wacana_baru') }}</textarea>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="pertanyaan">Pertanyaan <span class="req">*</span></label>
                    <textarea id="pertanyaan" name="pertanyaan" class="form-control @error('pertanyaan') is-invalid @enderror" rows="4" required placeholder="Tuliskan pertanyaan soal secara lengkap…">{{ old('pertanyaan', $soal->pertanyaan) }}</textarea>
                </div>

                {{-- Media Soal: Gambar & Video YouTube (diunggah manual setelah impor / saat buat soal) --}}
                <div class="grid grid-2" style="gap: .75rem; background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: 10px; padding: .85rem 1rem; margin-bottom: 1rem;">
                    <div class="form-group mb-0">
                        <label class="form-label" for="image"><i class="ri-image-add-line text-green"></i> Gambar Pendukung Soal (Opsional)</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                        <div class="form-hint">Format JPG, PNG, WEBP, GIF (maks. 4 MB).</div>
                        @if($soal->image_url)
                            <div class="mt-2 flex items-center gap-2 wrap">
                                <img src="{{ $soal->image_url }}" alt="Gambar soal" style="max-height: 90px; border-radius: 8px; border: 1px solid var(--gray-200);">
                                <label class="check text-xs text-red">
                                    <input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar saat disimpan
                                </label>
                            </div>
                        @endif
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label" for="video_url"><i class="ri-youtube-line text-red"></i> Link Video YouTube (Opsional)</label>
                        <input type="url" id="video_url" name="video_url" class="form-control" value="{{ old('video_url', $soal->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
                        <div class="form-hint">Tempel link YouTube jika soal menyertakan tayangan video.</div>
                    </div>
                </div>

                <div id="sectionPg">
                    <div class="grid grid-2" style="gap: .75rem;">
                        @foreach(['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E (Opsional)'] as $key => $label)
                            <div class="form-group">
                                <label class="form-label" for="opsi_{{ $key }}">Opsi {{ $label }} @if($key !== 'e')<span class="req">*</span>@endif</label>
                                <input type="text" id="opsi_{{ $key }}" name="opsi_{{ $key }}" class="form-control" value="{{ old('opsi_'.$key, $soal->{'opsi_'.$key}) }}" placeholder="Pilihan {{ strtoupper($key) }}">
                            </div>
                        @endforeach
                        <div class="form-group">
                            <label class="form-label">Kunci Jawaban Benar <span class="req">*</span></label>
                            <div class="seg">
                                @foreach(\App\Models\Soal::HURUF as $h)
                                    <label><input type="radio" name="kunci" value="{{ $h }}" {{ strtoupper((string) old('kunci', $soal->kunci ?: 'A')) === $h ? 'checked' : '' }}><span>{{ $h }}</span></label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div id="sectionEssay" class="hidden">
                    <div class="form-group mb-0">
                        <label class="form-label" for="kata_kunci">Kata Kunci Jawaban Essay (dipisah koma)</label>
                        <textarea id="kata_kunci" name="kata_kunci" class="form-control" rows="3" placeholder="Contoh: router, jaringan, paket data, alamat ip">{{ old('kata_kunci', $soal->kata_kunci) }}</textarea>
                        <div class="form-hint">Sistem menghitung skor essay awal secara otomatis berdasarkan persentase kata kunci yang muncul di jawaban siswa. Guru tetap dapat menyesuaikan skor manual.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-2 wrap">
            <button type="submit" class="btn btn-primary btn-lg"><i class="ri-save-line"></i> Simpan Soal</button>
            @unless($edit)
                <button type="submit" name="tambah_lagi" value="1" class="btn btn-green btn-lg"><i class="ri-add-circle-line"></i> Simpan & Tambah Lagi</button>
            @endunless
            <a href="{{ route('soal.index', array_filter(['mapel' => $soal->mapel_id])) }}" class="btn btn-outline btn-lg">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    function toggleTipe() {
        const tipe = document.querySelector('input[name=tipe]:checked')?.value || 'pg';
        document.getElementById('sectionPg').classList.toggle('hidden', tipe !== 'pg');
        document.getElementById('sectionEssay').classList.toggle('hidden', tipe !== 'essay');
    }
    function filterPassages() {
        const mapelId = document.getElementById('mapel_id')?.value || '';
        const sel = document.getElementById('passage_id');
        if (!sel) return;
        Array.from(sel.options).forEach(opt => {
            if (!opt.value) return;
            const match = !mapelId || String(opt.dataset.mapel) === String(mapelId);
            opt.hidden = !match;
            if (!match && opt.selected) sel.value = '';
        });
        toggleWacanaBaru();
    }
    function toggleWacanaBaru() {
        const hasExisting = Boolean(document.getElementById('passage_id')?.value);
        const box = document.getElementById('boxWacanaBaru');
        if (box) box.classList.toggle('hidden', hasExisting);
    }
    toggleTipe();
    filterPassages();
</script>
@endpush
