@extends('layouts.ujian')

@section('title', 'Pratinjau Ujian: ' . $ujian->judul)

@section('content')
    <header class="exam-top">
        <div class="exam-top-inner">
            <div class="brand-duo sm">
                <img src="{{ asset('images/icon-hilalsmart.png') }}?v={{ @filemtime(public_path('images/icon-hilalsmart.png')) ?: 1 }}" alt="HilalSmart">
                <span class="brand-sep" aria-hidden="true"></span>
                <img src="{{ asset('images/logo-smk.png') }}?v={{ @filemtime(public_path('images/logo-smk.png')) ?: 1 }}" alt="SMK Plus Al Hilal">
            </div>
            <div class="exam-title">
                <div class="t">
                    <span class="badge badge-yellow" style="margin-right: .35rem;"><i class="ri-eye-line"></i> PRATINJAU UJIAN</span>
                    {{ $ujian->judul }}
                </div>
                <div class="s">{{ $ujian->mapel?->nama ?? '-' }} &middot; {{ $ujian->jenis_label }} &middot; Kelas: {{ $ujian->kelas->pluck('nama')->join(', ') ?: 'Belum diatur' }} &middot; KKM {{ $ujian->kkm }}</div>
            </div>
            <div class="flex items-center gap-1 wrap">
                <button type="button" id="btnToggleMode" class="btn btn-soft btn-sm" onclick="switchPreviewMode()">
                    <i class="ri-file-list-3-line"></i> <span id="modeLabel">Tampilkan Semua Sekaligus</span>
                </button>
                <button type="button" id="btnToggleKey" class="btn btn-outline btn-sm" onclick="toggleKunciPreview()">
                    <i class="ri-key-2-line"></i> <span id="keyLabel">Sembunyikan Kunci</span>
                </button>
                <div class="timer" id="timerBox" title="Timer ujian ({{ $ujian->durasi }} menit)">
                    <i class="ri-time-line"></i><span id="countdown">--:--:--</span>
                </div>
                <a href="{{ route('ujian.soal', $ujian) }}" class="btn btn-outline btn-sm">
                    <i class="ri-list-check-2"></i> Kelola Soal
                </a>
                <a href="{{ route('ujian.index') }}" class="btn btn-primary btn-sm">
                    <i class="ri-arrow-left-line"></i> Kembali
                </a>
            </div>
        </div>
        <div class="progress"><div id="progressBar" style="width: 0%;"></div></div>
    </header>

    @if($soalList->isEmpty())
        <div style="max-width: 720px; margin: 2rem auto; padding: 0 1rem;">
            <div class="card card-accent">
                <div class="card-body">
                    <div class="empty-state">
                        <i class="ri-questionnaire-line"></i>
                        <div class="fw-700" style="color: var(--gray-900); margin-bottom: .35rem;">Ujian ini belum memiliki soal</div>
                        <p class="text-sm text-muted">Silakan pasang soal dari bank soal terlebih dahulu untuk melihat tampilan ujian siswa.</p>
                        <div class="mt-2">
                            <a href="{{ route('ujian.soal', $ujian) }}" class="btn btn-primary"><i class="ri-add-line"></i> Pasang Soal Sekarang</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="exam-wrap">
            <div>
                <div class="alert alert-info mb-3">
                    <i class="ri-information-line"></i>
                    <div>
                        <strong>Pratinjau Ujian ({{ $soalList->count() }} soal &middot; {{ count($halamanList) }} halaman):</strong>
                        Halaman ini menampilkan soal, grup halaman, bacaan/wacana, gambar, dan video persis seperti tampilan lembar ujian siswa. Jawaban yang Anda klik di sini hanya uji coba dan tidak tersimpan.
                    </div>
                </div>

                @foreach($halamanList as $pIdx => $hal)
                    @php
                        $jmlDiHalaman = count($hal['items']);
                        $noAwal = $hal['items'][0]['nomor'];
                        $noAkhir = $hal['items'][$jmlDiHalaman - 1]['nomor'];
                        $prevPassageId = null;
                    @endphp
                    <div class="page-panel" id="page-{{ $pIdx }}" style="{{ $pIdx === 0 ? '' : 'display:none;' }}">
                        @if($jmlDiHalaman > 1)
                            <div class="alert alert-warn mb-3">
                                <i class="ri-pages-line"></i>
                                <div>
                                    <strong>Halaman {{ $pIdx + 1 }} &mdash; Soal No. {{ $noAwal }} s.d. {{ $noAkhir }}</strong>
                                    ({{ $jmlDiHalaman }} soal tampil bersamaan dalam satu halaman)
                                </div>
                            </div>
                        @endif

                        @foreach($hal['items'] as $item)
                            @php
                                $idx = $item['idx'];
                                $s = $item['soal'];
                            @endphp
                            <div class="question-card {{ $jmlDiHalaman > 1 ? 'mb-3' : '' }}" id="soal-card-{{ $idx }}">
                                <div class="qhead">
                                    <div class="flex items-center gap-2 wrap">
                                        <span class="qno">Soal No. {{ $item['nomor'] }} / {{ $soalList->count() }}</span>
                                        <span class="badge {{ $s->isPg() ? 'badge-blue' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                        @if($s->passage_id)
                                            <span class="badge badge-green"><i class="ri-article-line"></i> Bacaan #{{ $s->passage_id }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="badge">Bobot {{ $s->bobot }}</span>
                                        <a href="{{ route('soal.edit', $s) }}" class="btn btn-ghost btn-sm" title="Edit soal ini di Bank Soal">
                                            <i class="ri-edit-line"></i> Edit Soal
                                        </a>
                                        <label class="check text-xs">
                                            <input type="checkbox" onchange="toggleFlag({{ $idx }}, this.checked)"> Ragu-ragu
                                        </label>
                                    </div>
                                </div>

                                @if($s->passage && (int) $s->passage_id !== $prevPassageId)
                                    <div class="mb-3" style="background: var(--gray-50); border-left: 4px solid var(--blue); padding: .75rem 1rem; border-radius: 8px; font-size: .92rem; white-space: pre-line;">
                                        <div class="text-xs fw-700 text-blue mb-1"><i class="ri-book-open-line"></i> Wacana / Bacaan Soal:</div>
                                        {{ $s->passage->content }}
                                    </div>
                                    @php $prevPassageId = (int) $s->passage_id; @endphp
                                @endif

                                <div class="question-text">{{ $s->pertanyaan }}</div>

                                @if($s->image_url)
                                    <div class="mb-3">
                                        <img src="{{ $s->image_url }}" alt="Gambar soal" style="max-width: 100%; max-height: 340px; border-radius: 10px; border: 1px solid var(--gray-200);">
                                    </div>
                                @endif

                                @if($s->youtube_embed_url)
                                    <div class="mb-3" style="max-width: 560px; aspect-ratio: 16/9; border-radius: 10px; overflow: hidden; border: 1px solid var(--gray-200);">
                                        <iframe src="{{ $s->youtube_embed_url }}" title="Video soal" style="width:100%; height:100%; border:0;" allowfullscreen loading="lazy"></iframe>
                                    </div>
                                @elseif($s->video_url)
                                    <div class="mb-3 text-sm"><a href="{{ $s->video_url }}" target="_blank" rel="noopener"><i class="ri-youtube-line"></i> Buka Video Soal</a></div>
                                @endif

                                @if($s->isPg())
                                    <div class="options">
                                        @foreach($s->opsi() as $opt => $text)
                                            @php $isKunci = strtoupper((string) $s->kunci) === $opt; @endphp
                                            <label class="option" onclick="selectOption({{ $idx }}, {{ $s->id }}, '{{ $opt }}', this)">
                                                <input type="radio" name="jwb_{{ $s->id }}" value="{{ $opt }}">
                                                <span class="letter">{{ $opt }}</span>
                                                <span class="otext">
                                                    {{ $text }}
                                                    @if($isKunci)
                                                        <span class="badge badge-green key-indicator" style="margin-left: .5rem;"><i class="ri-check-line"></i> Kunci Jawaban</span>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <div>
                                        <label class="form-label" for="essay_{{ $s->id }}">Uji Coba Jawaban Essay Siswa:</label>
                                        <textarea id="essay_{{ $s->id }}" class="form-control essay-input"
                                                  placeholder="Ketik uji coba jawaban essay di sini…"
                                                  oninput="onEssayInput({{ $idx }}, {{ $s->id }}, this)"></textarea>
                                        <div class="mt-2 key-indicator">
                                            <span class="text-xs text-muted">Kata kunci penilaian otomatis:</span>
                                            @forelse($s->daftarKataKunci() as $kw)
                                                <span class="kw hit">{{ $kw }}</span>
                                            @empty
                                                <span class="text-xs text-muted">Koreksi manual oleh guru</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        <div class="qnav-btns nav-step-buttons" style="margin-top: .75rem;">
                            <div>
                                @if($pIdx > 0)
                                    <button type="button" class="btn btn-outline" onclick="goToPage({{ $pIdx - 1 }})">
                                        <i class="ri-arrow-left-line"></i> Halaman Sebelumnya
                                    </button>
                                @endif
                            </div>
                            <div>
                                @if($pIdx < count($halamanList) - 1)
                                    <button type="button" class="btn btn-primary" onclick="goToPage({{ $pIdx + 1 }})">
                                        Halaman Selanjutnya <i class="ri-arrow-right-line"></i>
                                    </button>
                                @else
                                    <a href="{{ route('ujian.soal', $ujian) }}" class="btn btn-green">
                                        <i class="ri-check-double-line"></i> Selesai Pratinjau
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="side-panel" id="sidePanel">
                <div class="flex items-center justify-between">
                    <h3 class="mb-0"><i class="ri-layout-grid-line text-blue"></i> Navigasi Soal</h3>
                    <span class="text-xs text-muted"><strong id="answeredCount">0</strong>/{{ $soalList->count() }} dicoba</span>
                </div>
                <div class="num-grid">
                    @foreach($soalList as $idx => $s)
                        <button type="button" id="num-{{ $idx }}"
                                class="num-btn {{ $idx === 0 ? 'current' : '' }}"
                                onclick="goToQuestion({{ $idx }}); closeDrawer();">
                            {{ $idx + 1 }}
                        </button>
                    @endforeach
                </div>
                <div class="legend">
                    <span class="l-ans">Dicoba</span>
                    <span class="l-flag">Ragu</span>
                    <span>Belum</span>
                </div>
                <div class="mt-3 text-xs text-muted" style="line-height: 1.5;">
                    <div><strong>Pengaturan Ujian:</strong></div>
                    <div>&bull; Acak soal: {{ $ujian->acak_soal ? 'Ya' : 'Tidak' }}</div>
                    <div>&bull; Acak opsi: {{ $ujian->acak_opsi ? 'Ya' : 'Tidak' }}</div>
                    <div>&bull; Tampilkan nilai: {{ $ujian->tampilkan_nilai ? 'Ya' : 'Tidak' }}</div>
                    <div>&bull; Maks. pelanggaran: {{ $ujian->max_pelanggaran }}x</div>
                </div>
                <a href="{{ route('ujian.soal', $ujian) }}" class="btn btn-outline btn-block mt-3">
                    <i class="ri-list-check-2"></i> Kembali ke Kelola Soal
                </a>
            </aside>
        </div>

        <button type="button" class="btn btn-primary mobile-nav-toggle" onclick="document.getElementById('sidePanel').classList.toggle('open')">
            <i class="ri-layout-grid-line"></i> Nomor Soal
        </button>
    @endif
@endsection

@php
    $soalPageMap = $soalKeHalaman ?? [];
    $modeIsAll = $mode === 'all';
    $keyInit = (bool) $tampilkanKunci;
@endphp
@push('scripts')
<script>
    const totalSoal = {{ $soalList->count() }};
    const totalPages = {{ count($halamanList) }};
    let currentPage = 0;
    let sisaDetik = {{ (int) $ujian->durasi * 60 }};
    const soalToPage = @json($soalPageMap);
    let showAllMode = @json($modeIsAll);
    let showKey = @json($keyInit);

    function closeDrawer() { document.getElementById('sidePanel')?.classList.remove('open'); }

    function goToPage(pIdx, focusSoalIdx = null) {
        if (pIdx < 0 || pIdx >= totalPages) return;
        document.getElementById(`page-${currentPage}`)?.setAttribute('style', 'display:none;');
        currentPage = pIdx;
        const pageEl = document.getElementById(`page-${currentPage}`);
        if (pageEl) pageEl.setAttribute('style', '');

        if (focusSoalIdx === null) {
            const firstIdx = Object.keys(soalToPage).map(Number).find(k => soalToPage[k] === pIdx);
            document.querySelectorAll('.num-btn').forEach(b => b.classList.remove('current'));
            if (firstIdx !== undefined) document.getElementById(`num-${firstIdx}`)?.classList.add('current');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            document.getElementById(`soal-card-${focusSoalIdx}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function goToQuestion(idx) {
        if (idx < 0 || idx >= totalSoal) return;
        document.querySelectorAll('.num-btn').forEach(b => b.classList.remove('current'));
        document.getElementById(`num-${idx}`)?.classList.add('current');
        if (showAllMode) {
            document.getElementById(`soal-card-${idx}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        const targetPage = soalToPage[idx] ?? 0;
        goToPage(targetPage, idx);
    }

    function switchPreviewMode() {
        showAllMode = !showAllMode;
        applyPreviewMode();
    }

    function applyPreviewMode() {
        const panels = document.querySelectorAll('.page-panel');
        const navBtns = document.querySelectorAll('.nav-step-buttons');
        const lbl = document.getElementById('modeLabel');
        if (showAllMode) {
            panels.forEach(p => { p.style.display = ''; p.style.marginBottom = '1.25rem'; });
            navBtns.forEach(b => b.style.display = 'none');
            if (lbl) lbl.textContent = 'Mode Per Halaman (Interaktif)';
        } else {
            panels.forEach((p, i) => { p.style.display = i === currentPage ? '' : 'none'; p.style.marginBottom = ''; });
            navBtns.forEach(b => b.style.display = '');
            if (lbl) lbl.textContent = 'Tampilkan Semua Sekaligus';
        }
    }

    function toggleKunciPreview() {
        showKey = !showKey;
        applyKeyVisibility();
    }

    function applyKeyVisibility() {
        document.querySelectorAll('.key-indicator').forEach(el => {
            el.style.display = showKey ? '' : 'none';
        });
        const lbl = document.getElementById('keyLabel');
        if (lbl) lbl.textContent = showKey ? 'Sembunyikan Kunci' : 'Tampilkan Kunci';
    }

    function toggleFlag(idx, flagged) {
        document.getElementById(`num-${idx}`)?.classList.toggle('flag', flagged);
    }

    function selectOption(idx, soalId, val, labelEl) {
        labelEl.closest('.options').querySelectorAll('.option').forEach(o => o.classList.remove('selected'));
        labelEl.classList.add('selected');
        labelEl.querySelector('input').checked = true;
        document.getElementById(`num-${idx}`)?.classList.add('answered');
        updateProgress();
    }

    function onEssayInput(idx, soalId, el) {
        document.getElementById(`num-${idx}`)?.classList.toggle('answered', el.value.trim().length > 0);
        updateProgress();
    }

    function updateProgress() {
        const n = document.querySelectorAll('.num-btn.answered').length;
        const cntEl = document.getElementById('answeredCount');
        const barEl = document.getElementById('progressBar');
        if (cntEl) cntEl.textContent = n;
        if (barEl) barEl.style.width = (totalSoal > 0 ? Math.round(n / totalSoal * 100) : 0) + '%';
    }

    (function startTimer() {
        const el = document.getElementById('countdown');
        if (!el) return;
        function tick() {
            if (sisaDetik <= 0) { el.textContent = '00:00:00'; return; }
            const h = Math.floor(sisaDetik / 3600), m = Math.floor((sisaDetik % 3600) / 60), s = sisaDetik % 60;
            const p = v => String(v).padStart(2, '0');
            el.textContent = `${p(h)}:${p(m)}:${p(s)}`;
            sisaDetik--;
        }
        tick();
        setInterval(tick, 1000);
    })();

    applyPreviewMode();
    applyKeyVisibility();
</script>
@endpush
