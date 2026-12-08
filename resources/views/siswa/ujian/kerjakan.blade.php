@extends('layouts.ujian')

@section('title', $ujian->judul)

@section('content')
    <header class="exam-top">
        <div class="exam-top-inner">
            <div class="brand-duo sm">
                <img src="{{ asset('images/icon-hilalsmart.png') }}?v={{ @filemtime(public_path('images/icon-hilalsmart.png')) ?: 1 }}" alt="HilalSmart">
                <span class="brand-sep" aria-hidden="true"></span>
                <img src="{{ asset('images/logo-smk.png') }}?v={{ @filemtime(public_path('images/logo-smk.png')) ?: 1 }}" alt="SMK Plus Al Hilal">
            </div>
            <div class="exam-title">
                <div class="t">{{ $ujian->judul }}</div>
                <div class="s">{{ $ujian->mapel?->nama ?? '-' }} &middot; {{ auth()->user()->name }} ({{ auth()->user()->username }})</div>
            </div>
            <span class="save-state" id="saveState"><i class="ri-checkbox-circle-fill text-green"></i> <span class="hide-sm">Tersimpan</span></span>
            <span class="violation-pill {{ $attempt->pelanggaran > 0 ? 'on' : '' }}" id="violationPill">
                <i class="ri-shield-alert-line"></i> {{ $attempt->pelanggaran }}/{{ $ujian->max_pelanggaran }}
            </span>
            <div class="timer" id="timerBox"><i class="ri-time-line"></i><span id="countdown">--:--:--</span></div>
            <button type="button" class="btn btn-green btn-sm" onclick="openFinishModal()">
                <i class="ri-check-double-line"></i> <span class="btn-text-sm">Selesai</span>
            </button>
        </div>
        <div class="progress"><div id="progressBar" style="width: 0%;"></div></div>
    </header>

    <div class="exam-wrap">
        <div>
            @foreach($halamanList as $pIdx => $hal)
                @php
                    $jmlDiHalaman = count($hal['items']);
                    $noAwal = $hal['items'][0]['nomor'];
                    $noAkhir = $hal['items'][$jmlDiHalaman - 1]['nomor'];
                    $prevPassageId = null;
                @endphp
                <div class="page-panel" id="page-{{ $pIdx }}" style="{{ $pIdx === 0 ? '' : 'display:none;' }}">
                    @if($jmlDiHalaman > 1)
                        <div class="alert alert-info mb-3">
                            <i class="ri-pages-line"></i>
                            <div>
                                <strong>Halaman {{ $pIdx + 1 }} &mdash; Soal No. {{ $noAwal }} s.d. {{ $noAkhir }}</strong>
                                ({{ $jmlDiHalaman }} soal ditampilkan bersamaan dalam satu halaman)
                            </div>
                        </div>
                    @endif

                    @foreach($hal['items'] as $item)
                        @php
                            $idx = $item['idx'];
                            $s = $item['soal'];
                            $ans = $jawaban->get($s->id);
                        @endphp
                        <div class="question-card {{ $jmlDiHalaman > 1 ? 'mb-3' : '' }}" id="soal-card-{{ $idx }}">
                            <div class="qhead">
                                <div class="flex items-center gap-2">
                                    <span class="qno">Soal No. {{ $item['nomor'] }} / {{ $soalList->count() }}</span>
                                    <span class="badge {{ $s->isPg() ? 'badge-blue' : 'badge-yellow' }}">{{ $s->tipe_label }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="badge">Bobot {{ $s->bobot }}</span>
                                    <label class="check text-xs">
                                        <input type="checkbox" onchange="toggleFlag({{ $idx }}, this.checked)"> Ragu-ragu
                                    </label>
                                </div>
                            </div>

                            @if($s->passage && (int) $s->passage_id !== $prevPassageId)
                                <div class="mb-3" style="background: var(--gray-50); border-left: 4px solid var(--blue); padding: .75rem 1rem; border-radius: 8px; font-size: .92rem; white-space: pre-line;">{{ $s->passage->content }}</div>
                                @php $prevPassageId = (int) $s->passage_id; @endphp
                            @endif

                            <div class="question-text">{{ $s->pertanyaan }}</div>

                            @if($s->image_url)
                                <div class="mb-3">
                                    <img src="{{ $s->image_url }}" alt="Gambar soal" style="max-width: 100%; max-height: 320px; border-radius: 10px; border: 1px solid var(--gray-200);">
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
                                        @php $checked = strtoupper((string) $ans) === $opt; @endphp
                                        <label class="option {{ $checked ? 'selected' : '' }}" onclick="selectOption({{ $idx }}, {{ $s->id }}, '{{ $opt }}', this)">
                                            <input type="radio" name="jwb_{{ $s->id }}" value="{{ $opt }}" {{ $checked ? 'checked' : '' }}>
                                            <span class="letter">{{ $opt }}</span>
                                            <span class="otext">{{ $text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div>
                                    <label class="form-label" for="essay_{{ $s->id }}">Jawaban Essay Anda:</label>
                                    <textarea id="essay_{{ $s->id }}" class="form-control essay-input"
                                              placeholder="Ketik jawaban lengkap di sini…"
                                              oninput="onEssayInput({{ $idx }}, {{ $s->id }}, this)">{{ $ans }}</textarea>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="qnav-btns" style="margin-top: .75rem;">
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
                                <button type="button" class="btn btn-green" onclick="openFinishModal()">
                                    <i class="ri-check-double-line"></i> Selesai &amp; Kirim Ujian
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <aside class="side-panel" id="sidePanel">
            <div class="flex items-center justify-between">
                <h3 class="mb-0"><i class="ri-layout-grid-line text-blue"></i> Navigasi Soal</h3>
                <span class="text-xs text-muted"><strong id="answeredCount">0</strong>/{{ $soalList->count() }} terjawab</span>
            </div>
            <div class="num-grid">
                @foreach($soalList as $idx => $s)
                    @php $terisi = trim((string) $jawaban->get($s->id)) !== ''; @endphp
                    <button type="button" id="num-{{ $idx }}"
                            class="num-btn {{ $idx === 0 ? 'current' : '' }} {{ $terisi ? 'answered' : '' }}"
                            onclick="goToQuestion({{ $idx }}); closeDrawer();">
                        {{ $idx + 1 }}
                    </button>
                @endforeach
            </div>
            <div class="legend">
                <span class="l-ans">Dijawab</span>
                <span class="l-flag">Ragu</span>
                <span>Belum</span>
            </div>
            <button type="button" class="btn btn-green btn-block mt-3" onclick="openFinishModal()">
                <i class="ri-check-double-line"></i> Kumpulkan Jawaban
            </button>
        </aside>
    </div>

    <button type="button" class="btn btn-primary mobile-nav-toggle" onclick="document.getElementById('sidePanel').classList.toggle('open')">
        <i class="ri-layout-grid-line"></i> Nomor Soal
    </button>

    {{-- Modal Konfirmasi Selesai --}}
    <dialog class="modal" id="modalFinish">
        <form id="formFinishExam" action="{{ route('siswa.ujian.selesai', $ujian) }}" method="POST">
            @csrf
            <div id="fallbackInputs"></div>
            <div class="modal-header">
                <h3><i class="ri-checkbox-circle-line"></i> Kumpulkan Jawaban Ujian?</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Pastikan seluruh jawaban telah diperiksa. Setelah dikumpulkan, Anda tidak dapat mengubah jawaban lagi.</p>
                <div class="grid grid-2" style="text-align: center; background: var(--gray-50); padding: .9rem; border-radius: 12px;">
                    <div><div class="text-xs text-muted">Sudah Dijawab</div><div class="fw-700 text-green" style="font-size: 1.4rem;" id="mAns">0</div></div>
                    <div><div class="text-xs text-muted">Belum Dijawab</div><div class="fw-700 text-red" style="font-size: 1.4rem;" id="mUnans">0</div></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Kembali Periksa</button>
                <button type="submit" class="btn btn-green" onclick="isSubmitting=true; attachFallbackInputs();"><i class="ri-check-double-line"></i> Ya, Kumpulkan</button>
            </div>
        </form>
    </dialog>

    {{-- Overlay Peringatan Anti-Curang --}}
    <div class="warning-overlay" id="warnOverlay">
        <div class="warning-box">
            <div class="ic"><i class="ri-shield-alert-fill"></i></div>
            <h3>Terdeteksi Keluar dari Halaman Ujian!</h3>
            <p class="text-sm text-muted">Perpindahan tab / aplikasi dicatat oleh sistem pengawas ujian.</p>
            <div class="count" id="warnCount">1 / {{ $ujian->max_pelanggaran }}</div>
            <button type="button" class="btn btn-primary btn-block mt-2" onclick="document.getElementById('warnOverlay').classList.remove('show')">
                Saya Mengerti, Lanjutkan Ujian
            </button>
        </div>
    </div>
@endsection

@php
    $jawabUrl = route('siswa.ujian.jawab', $ujian);
    $pelanggaranUrl = route('siswa.ujian.pelanggaran', $ujian);
    $soalPageMap = $soalKeHalaman ?? [];
@endphp
@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const totalSoal = {{ $soalList->count() }};
    const totalPages = {{ count($halamanList) }};
    let currentPage = 0;
    let sisaDetik = {{ $attempt->sisaDetik() }};
    const maxPelanggaran = {{ $ujian->max_pelanggaran }};
    let isSubmitting = false;
    let debounceTimer = null;
    const currentAnswers = @json($jawaban);
    const soalToPage = @json($soalPageMap);
    const JAWAB_URL = @json($jawabUrl);
    const PELANGGARAN_URL = @json($pelanggaranUrl);

    function closeDrawer() { document.getElementById('sidePanel').classList.remove('open'); }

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
        const targetPage = soalToPage[idx] ?? 0;
        goToPage(targetPage, idx);
    }

    function toggleFlag(idx, flagged) {
        document.getElementById(`num-${idx}`)?.classList.toggle('flag', flagged);
    }

    function selectOption(idx, soalId, val, labelEl) {
        labelEl.closest('.options').querySelectorAll('.option').forEach(o => o.classList.remove('selected'));
        labelEl.classList.add('selected');
        labelEl.querySelector('input').checked = true;
        currentAnswers[soalId] = val;
        document.getElementById(`num-${idx}`)?.classList.add('answered');
        updateProgress();
        saveAnswer(soalId, val);
    }

    function onEssayInput(idx, soalId, el) {
        currentAnswers[soalId] = el.value;
        document.getElementById(`num-${idx}`)?.classList.toggle('answered', el.value.trim().length > 0);
        updateProgress();
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => saveAnswer(soalId, el.value), 650);
    }

    function saveAnswer(soalId, val) {
        const st = document.getElementById('saveState');
        st.className = 'save-state saving';
        st.innerHTML = '<i class="ri-loader-4-line"></i> <span class="hide-sm">Menyimpan…</span>';

        fetch(JAWAB_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ soal_id: soalId, jawaban: val })
        })
        .then(r => r.json())
        .then(d => {
            if (d.selesai && d.redirect) { isSubmitting = true; window.location.href = d.redirect; return; }
            st.className = 'save-state';
            st.innerHTML = '<i class="ri-checkbox-circle-fill text-green"></i> <span class="hide-sm">Tersimpan</span>';
        })
        .catch(() => {
            st.className = 'save-state err';
            st.innerHTML = '<i class="ri-wifi-off-line"></i> <span class="hide-sm">Offline</span>';
        });
    }

    function updateProgress() {
        const n = document.querySelectorAll('.num-btn.answered').length;
        document.getElementById('answeredCount').textContent = n;
        document.getElementById('progressBar').style.width = (totalSoal > 0 ? Math.round(n / totalSoal * 100) : 0) + '%';
    }
    updateProgress();

    function attachFallbackInputs() {
        const box = document.getElementById('fallbackInputs');
        box.innerHTML = '';
        Object.entries(currentAnswers).forEach(([id, val]) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = `jawaban[${id}]`;
            inp.value = val ?? '';
            box.appendChild(inp);
        });
    }

    function openFinishModal() {
        const n = document.querySelectorAll('.num-btn.answered').length;
        document.getElementById('mAns').textContent = n;
        document.getElementById('mUnans').textContent = totalSoal - n;
        document.getElementById('modalFinish').showModal();
    }

    // Countdown timer
    (function startTimer() {
        const el = document.getElementById('countdown');
        const box = document.getElementById('timerBox');
        function tick() {
            if (sisaDetik <= 0) {
                el.textContent = '00:00:00';
                if (!isSubmitting) {
                    isSubmitting = true;
                    attachFallbackInputs();
                    const f = document.getElementById('formFinishExam');
                    const a = document.createElement('input');
                    a.type = 'hidden'; a.name = 'alasan'; a.value = 'waktu';
                    f.appendChild(a);
                    f.submit();
                }
                return;
            }
            const h = Math.floor(sisaDetik / 3600), m = Math.floor((sisaDetik % 3600) / 60), s = sisaDetik % 60;
            const p = v => String(v).padStart(2, '0');
            el.textContent = `${p(h)}:${p(m)}:${p(s)}`;
            if (sisaDetik <= 60) box.className = 'timer danger';
            else if (sisaDetik <= 300) box.className = 'timer warn';
            sisaDetik--;
        }
        tick();
        setInterval(tick, 1000);
    })();

    // Deteksi keluar tab
    let lastViolationAt = 0;
    function laporPelanggaran() {
        const now = Date.now();
        if (isSubmitting || now - lastViolationAt < 1500) return;
        lastViolationAt = now;

        fetch(PELANGGARAN_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => {
            if (d.selesai && d.redirect) {
                isSubmitting = true;
                window.location.href = d.redirect;
                return;
            }
            const pill = document.getElementById('violationPill');
            pill.className = 'violation-pill on';
            pill.innerHTML = `<i class="ri-shield-alert-line"></i> ${d.pelanggaran}/${d.max}`;
            document.getElementById('warnCount').textContent = `${d.pelanggaran} / ${d.max}`;
            document.getElementById('warnOverlay').classList.add('show');
        })
        .catch(() => {});
    }
    document.addEventListener('visibilitychange', () => { if (document.hidden) laporPelanggaran(); });

    // Sinkronisasi soal: bila guru/admin mengubah soal, muat ulang otomatis (jawaban sudah tersimpan)
    (function pantauPerubahanSoal() {
        let versi = @json($versiSoal ?? null);
        const key = 'ujian_{{ $ujian->id }}_hal';
        const saved = parseInt(sessionStorage.getItem(key) ?? '', 10);
        if (!isNaN(saved)) { sessionStorage.removeItem(key); if (saved > 0) goToPage(Math.min(saved, totalPages - 1)); }
        setInterval(() => {
            if (isSubmitting || document.hidden) return;
            fetch(@json(route('siswa.ujian.versi', $ujian)), { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
                .then(r => r.ok ? r.json() : null)
                .then(d => {
                    if (!d || !d.versi || !versi || d.versi === versi) return;
                    versi = d.versi;
                    // beri waktu autosave essay yang sedang diketik sebelum memuat ulang
                    const tunda = debounceTimer || (document.activeElement && document.activeElement.tagName === 'TEXTAREA') ? 2500 : 0;
                    sessionStorage.setItem(key, currentPage);
                    setTimeout(() => { if (!isSubmitting) location.reload(); }, tunda);
                })
                .catch(() => {});
        }, 30000);
    })();
</script>
@endpush
