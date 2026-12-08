@extends('layouts.app')

@section('title', 'Monitoring Ruangan Ujian')
@section('page-title', 'Monitoring Ruangan Ujian')
@section('page-subtitle', $paket ? $paket->nama : 'Pantauan Langsung Ruangan & Pengawas')

@section('content')
    @if($paketList->isEmpty())
        <div class="card card-accent">
            <div class="card-body">
                <div class="empty-state">
                    <i class="ri-radar-line"></i>
                    <h3>Belum Ada Paket Ujian</h3>
                    <p class="text-sm text-muted">Buat Paket Ujian, tambahkan ruang, dan tetapkan jadwal pengawas untuk memantau pelaksanaan ujian secara langsung.</p>
                    <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-primary mt-2"><i class="ri-add-line"></i> Buka Paket Ujian</a>
                </div>
            </div>
        </div>
    @else
        {{-- Filter Bar & Kontrol Live --}}
        <div class="card card-accent mb-3">
            <div class="card-header">
                <form method="GET" action="{{ route('admin.monitoring-ruangan.index') }}" class="filters" id="formFilterMonitor">
                    <select name="paket_id" class="form-select" onchange="this.form.submit()">
                        @foreach($paketList as $p)
                            <option value="{{ $p->id }}" @selected($paket && $paket->id === $p->id)>
                                {{ $p->nama }} ({{ $p->ruang_count }} ruang · {{ $p->ujian_count }} mapel)
                            </option>
                        @endforeach
                    </select>

                    @if(! empty($ringkasan['tanggal_list']))
                        <select name="tanggal" class="form-select" onchange="this.form.submit()">
                            @foreach($ringkasan['tanggal_list'] as $tgl)
                                <option value="{{ $tgl }}" @selected($ringkasan['tanggal_aktif'] === $tgl)>
                                    {{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    @if($ringkasan && $ringkasan['ujian_hari']->isNotEmpty())
                        <select name="ujian_id" class="form-select" onchange="this.form.submit()">
                            <option value="" @selected(! request()->filled('ujian_id'))>Otomatis sesuai jam ujian</option>
                            <option value="semua" @selected(request('ujian_id') === 'semua')>Semua Mapel Hari Ini ({{ $ringkasan['ujian_hari']->count() }})</option>
                            @foreach($ringkasan['ujian_hari'] as $u)
                                <option value="{{ $u->id }}" @selected($ringkasan['ujian_terpilih_id'] === $u->id)>
                                    {{ $u->waktu_mulai?->format('H:i') ?? '-' }} — {{ $u->mapel?->nama ?? $u->judul }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <select id="filterKotakStatus" class="form-select" onchange="terapkanFilterKotakRuangan()">
                        <option value="semua">Semua Ruangan</option>
                        <option value="hijau">Kotak Hijau (Ada Pengawas)</option>
                        <option value="merah">Kotak Merah (Belum Ada / Berhalangan)</option>
                        <option value="kosong">Ruangan Kosong (0 Siswa)</option>
                    </select>
                </form>
            </div>

            <div class="card-toolbar">
                <label class="check text-xs">
                    <input type="checkbox" id="toggleLiveRefresh" checked>
                    <span>Perbarui otomatis (15 dtk)</span>
                </label>

                <div class="actions">
                    <button type="button" class="btn btn-soft btn-sm" onclick="ambilDataMonitoringLive()">
                        <i class="ri-refresh-line"></i> Muat Ulang (<span id="lastSyncClock">{{ $ringkasan['diperbarui_pada'] ?? '-' }}</span>)
                    </button>
                    <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-outline btn-sm">
                        <i class="ri-building-line"></i> Atur Ruang
                    </a>
                    <a href="{{ route('admin.paket-ujian.pengawas.index', ['paket' => $paket, 'tanggal' => $ringkasan['tanggal_aktif'] ?? null]) }}" class="btn btn-primary btn-sm">
                        <i class="ri-user-star-line"></i> Atur Pengawas
                    </a>
                </div>
            </div>
        </div>

        @php
            $g = $ringkasan['global'];
            $dg = $g['diagram'];
        @endphp

        {{-- Ringkasan Diagram Persentase + KPI Global --}}
        <div class="monitor-hero-grid mb-3">
            <div class="card card-accent mb-0">
                <div class="card-header">
                    <h2><i class="ri-pie-chart-2-line"></i> Diagram Kehadiran &amp; Progres Peserta</h2>
                    <span class="badge badge-blue">{{ \Carbon\Carbon::parse($ringkasan['tanggal_aktif'])->translatedFormat('l, d M Y') }}</span>
                </div>
                <div class="card-body">
                    <div class="monitor-donut-wrap">
                        <div class="donut-chart" id="globalDonut"
                             style="--c1: {{ $dg['stop_selesai'] }}%; --c2: {{ $dg['stop_mengerjakan'] }}%;">
                            <div class="donut-inner">
                                <div class="donut-pct" id="globalPctHadir">{{ $dg['pct_hadir'] }}%</div>
                                <div class="donut-lbl">Hadir</div>
                            </div>
                        </div>

                        <div class="donut-legend">
                            <div class="legend-row">
                                <span class="lg-dot s-done"></span>
                                <span class="lg-name">Sudah Selesai</span>
                                <strong class="lg-val" id="gSelesai">{{ $g['sudah_selesai'] }} ({{ $dg['pct_selesai'] }}%)</strong>
                            </div>
                            <div class="legend-row">
                                <span class="lg-dot s-run"></span>
                                <span class="lg-name">Sedang Mengerjakan</span>
                                <strong class="lg-val" id="gMengerjakan">{{ $g['sedang_mengerjakan'] }} ({{ $dg['pct_mengerjakan'] }}%)</strong>
                            </div>
                            <div class="legend-row">
                                <span class="lg-dot s-wait"></span>
                                <span class="lg-name">Belum Mulai / Belum Masuk</span>
                                <strong class="lg-val" id="gBelumMulai">{{ $g['belum_mulai'] }} ({{ $dg['pct_belum_mulai'] }}%)</strong>
                            </div>
                            <div class="legend-row" style="border-top:1px dashed var(--gray-200);padding-top:.4rem;margin-top:.2rem;">
                                <span class="lg-dot s-warn"></span>
                                <span class="lg-name">Total Belum Selesai</span>
                                <strong class="lg-val" id="gBelumSelesai">{{ $g['belum_selesai'] }} ({{ $dg['pct_belum_selesai'] }}%)</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-3" style="align-content:start;">
                <div class="stat">
                    <div class="stat-icon"><i class="ri-building-2-line"></i></div>
                    <div>
                        <div class="stat-value" id="kpiTotalRuang">{{ $g['total_ruangan'] }}</div>
                        <div class="stat-label">Total Ruangan (<span id="kpiRuangKosong">{{ $g['ruangan_kosong'] }}</span> kosong)</div>
                    </div>
                </div>
                <div class="stat" style="border-color: var(--green-300); background: var(--green-50);">
                    <div class="stat-icon green"><i class="ri-shield-check-line"></i></div>
                    <div>
                        <div class="stat-value text-green" id="kpiRuangHijau">{{ $g['ruangan_berpengawas'] }}</div>
                        <div class="stat-label">Ada Pengawas (<span id="kpiPengawasHadir">{{ $g['pengawas_hadir'] }}</span> absen)</div>
                    </div>
                </div>
                <div class="stat" style="border-color: #efb4b4; background: var(--red-50);">
                    <div class="stat-icon" style="background:#fadbd8;color:var(--red-600);"><i class="ri-alarm-warning-line"></i></div>
                    <div>
                        <div class="stat-value text-red" id="kpiRuangMerah">{{ $g['ruangan_tanpa_pengawas'] }}</div>
                        <div class="stat-label">Tanpa Pengawas / Berhalangan</div>
                    </div>
                </div>
                <div class="stat">
                    <div class="stat-icon green"><i class="ri-user-follow-line"></i></div>
                    <div>
                        <div class="stat-value" id="kpiHadir">{{ $g['hadir'] }} <span class="text-xs text-muted">/ <span id="kpiTotalSiswa">{{ $g['total_siswa'] }}</span></span></div>
                        <div class="stat-label">Peserta Hadir Mengikuti Ujian</div>
                    </div>
                </div>
                <div class="stat">
                    <div class="stat-icon"><i class="ri-edit-2-line"></i></div>
                    <div>
                        <div class="stat-value text-blue" id="kpiMengerjakan">{{ $g['sedang_mengerjakan'] }}</div>
                        <div class="stat-label">Sedang Mengerjakan Saat Ini</div>
                    </div>
                </div>
                <div class="stat">
                    <div class="stat-icon yellow"><i class="ri-checkbox-multiple-line"></i></div>
                    <div>
                        <div class="stat-value" id="kpiSelesai">{{ $g['sudah_selesai'] }} <span class="text-xs text-muted">selesai</span></div>
                        <div class="stat-label"><span id="kpiBelumSelesai">{{ $g['belum_selesai'] }}</span> belum selesai · <span id="kpiPelanggaran">{{ $g['total_pelanggaran'] }}</span> pelanggaran</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Legend Warna Kotak --}}
        <div class="flex items-center justify-between wrap gap-2 mb-2 text-xs text-muted">
            <div class="flex items-center gap-3 wrap">
                <span><strong class="badge badge-green">Kotak Hijau</strong> Ruangan sudah memiliki pengawas aktif</span>
                <span><strong class="badge badge-red">Kotak Merah</strong> Belum ada pengawas atau pengawas berhalangan hadir</span>
                <span><strong class="badge badge-yellow">Ruangan Kosong</strong> Belum ada siswa yang ditempatkan</span>
            </div>
            <div>Klik <strong>Lihat Peserta</strong> pada tiap ruangan untuk melihat siapa saja yang hadir, mengerjakan, selesai, atau belum mulai.</div>
        </div>

        {{-- Grid Kotak Ruangan --}}
        <div class="room-monitor-grid" id="roomMonitorGrid">
            @forelse($ringkasan['ruangan'] as $r)
                @php
                    $isHijau = $r['status_kotak']['warna'] === 'hijau';
                    $dr = $r['diagram'];
                @endphp
                <div class="room-card {{ $isHijau ? 'room-box-green' : 'room-box-red' }}"
                     data-room-id="{{ $r['id'] }}"
                     data-warna="{{ $r['status_kotak']['warna'] }}"
                     data-kosong="{{ $r['status_kotak']['is_kosong'] ? '1' : '0' }}">
                    <div class="room-card-top">
                        <div>
                            <div class="room-title">{{ $r['nama'] }}</div>
                            <div class="text-xs text-muted">
                                Kelas: {{ $r['kelas_ringkas'] ?: 'Belum diisi siswa' }} · Kapasitas: {{ $r['kapasitas'] ?: '∞' }}
                            </div>
                        </div>
                        <div class="flex gap-1 wrap">
                            @if($r['status_kotak']['is_kosong'])
                                <span class="badge badge-yellow"><i class="ri-inbox-line"></i> Kosong</span>
                            @endif
                            <span class="badge {{ $isHijau ? 'badge-green' : 'badge-red' }}">
                                <span class="dot"></span> {{ $r['status_kotak']['label'] }}
                            </span>
                        </div>
                    </div>

                    <div class="room-pengawas-box {{ $isHijau ? 'ok' : 'bad' }}">
                        @if($r['pengawas'])
                            <div>
                                <i class="ri-user-star-line"></i>
                                <strong>Pengawas: {{ $r['pengawas']['nama'] }}</strong>
                                @if($r['pengawas']['pengganti_dari'])
                                    <span class="text-xs text-muted">(menggantikan {{ $r['pengawas']['pengganti_dari'] }})</span>
                                @endif
                            </div>
                            <div class="text-xs">
                                @if($r['pengawas']['status'] === 'hadir')
                                    <span class="text-green fw-600">Hadir absen pukul {{ $r['pengawas']['absen_at'] ?? '-' }}</span>
                                @elseif($r['pengawas']['status'] === 'tidak_hadir')
                                    <span class="text-red fw-700">Berhalangan: {{ $r['pengawas']['catatan'] ?? '-' }} — segera ganti!</span>
                                @else
                                    <span class="text-yellow fw-600">Terjadwal (menunggu absen hari-H)</span>
                                @endif
                            </div>
                        @else
                            <div class="text-red fw-700">
                                <i class="ri-error-warning-line"></i> Belum ada pengawas ditugaskan untuk hari ini!
                            </div>
                        @endif
                    </div>

                    <div class="room-chart-row">
                        <div class="donut-chart sm" style="--c1: {{ $dr['stop_selesai'] }}%; --c2: {{ $dr['stop_mengerjakan'] }}%;">
                            <div class="donut-inner">
                                <div class="donut-pct">{{ $dr['pct_hadir'] }}%</div>
                                <div class="donut-lbl">Hadir</div>
                            </div>
                        </div>

                        <div class="room-bars">
                            <div class="stacked-bar" title="Selesai {{ $dr['pct_selesai'] }}% | Mengerjakan {{ $dr['pct_mengerjakan'] }}% | Belum Mulai {{ $dr['pct_belum_mulai'] }}%">
                                <div class="sb-done" style="width: {{ $dr['pct_selesai'] }}%"></div>
                                <div class="sb-run" style="width: {{ $dr['pct_mengerjakan'] }}%"></div>
                                <div class="sb-wait" style="width: {{ $dr['pct_belum_mulai'] }}%"></div>
                            </div>
                            <div class="room-metrics">
                                <span><strong class="text-green">{{ $r['hadir'] }}</strong>/{{ $r['total_siswa'] }} Hadir</span>
                                <span><strong class="text-blue">{{ $r['sedang_mengerjakan'] }}</strong> Mengerjakan</span>
                                <span><strong class="text-yellow">{{ $r['belum_selesai'] }}</strong> Blm Selesai</span>
                                <span><strong class="text-green">{{ $r['sudah_selesai'] }}</strong> Selesai</span>
                            </div>
                        </div>
                    </div>

                    <div class="room-card-foot">
                        <span class="text-xs text-muted">
                            @if($r['total_pelanggaran'] > 0)
                                <span class="text-red fw-600"><i class="ri-alert-line"></i> {{ $r['total_pelanggaran'] }} pelanggaran</span>
                            @else
                                <i class="ri-shield-check-line text-green"></i> 0 pelanggaran
                            @endif
                        </span>
                        <div class="actions">
                            <a href="{{ route('admin.paket-ujian.pengawas.index', ['paket' => $paket, 'tanggal' => $ringkasan['tanggal_aktif']]) }}" class="btn btn-ghost btn-sm">Ganti Pengawas</a>
                            <button type="button" class="btn btn-primary btn-sm" onclick="bukaModalDetailRuang({{ $r['id'] }})">
                                <i class="ri-group-line"></i> Lihat Peserta ({{ $r['total_siswa'] }})
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card card-accent" style="grid-column: 1 / -1;">
                    <div class="card-body">
                        <div class="empty-state">
                            <i class="ri-building-line"></i>
                            <div class="fw-700">Belum ada ruang ujian pada paket {{ $paket->nama }}</div>
                            <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-primary btn-sm mt-2">Buat Ruang Ujian</a>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Modal Detail Peserta per Ruangan --}}
        <dialog class="modal modal-lg" id="modalDetailRuang">
            <div class="modal-header">
                <div>
                    <h3 id="modalRuangTitle"><i class="ri-building-2-line"></i> Detail Peserta Ruangan</h3>
                    <div class="text-xs text-muted" id="modalRuangSub">-</div>
                </div>
                <button type="button" class="btn-icon" onclick="document.getElementById('modalDetailRuang').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="filters mb-2" style="justify-content:space-between;">
                    <div class="seg" id="modalStatusTabs">
                        <label><input type="radio" name="mstatus" value="semua" checked onchange="filterTabelPesertaModal()"><span>Semua (<b id="cntSemua">0</b>)</span></label>
                        <label><input type="radio" name="mstatus" value="sedang_mengerjakan" onchange="filterTabelPesertaModal()"><span>Mengerjakan (<b id="cntRun">0</b>)</span></label>
                        <label><input type="radio" name="mstatus" value="sudah_selesai" onchange="filterTabelPesertaModal()"><span>Selesai (<b id="cntDone">0</b>)</span></label>
                        <label><input type="radio" name="mstatus" value="belum_mulai" onchange="filterTabelPesertaModal()"><span>Belum Mulai (<b id="cntWait">0</b>)</span></label>
                    </div>
                    <div class="search" style="min-width:210px;">
                        <i class="ri-search-line"></i>
                        <input type="search" id="modalCariSiswa" class="form-control" placeholder="Cari nama / NIS…" oninput="filterTabelPesertaModal()">
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kursi</th>
                                <th>Nama Peserta</th>
                                <th>Kelas</th>
                                <th>Status</th>
                                <th>Mapel</th>
                                <th>Mulai / Selesai</th>
                                <th class="num">Pelanggaran</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody id="modalRuangTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('modalDetailRuang').close()">Tutup</button>
            </div>
        </dialog>
    @endif
@endsection

@if($paket)
@php
    $ruanganJson = $ringkasan['ruangan'] ?? [];
    $monitoringDataUrl = route('admin.monitoring-ruangan.data', array_filter([
        'paket_id' => $paket->id,
        'tanggal' => $ringkasan['tanggal_aktif'] ?? null,
        'ujian_id' => $ringkasan['ujian_terpilih_id'] ?? (request('ujian_id') === 'semua' ? 'semua' : null),
    ]));
    $pengawasEditUrl = route('admin.paket-ujian.pengawas.index', array_filter([
        'paket' => $paket,
        'tanggal' => $ringkasan['tanggal_aktif'] ?? null,
    ]));
@endphp
@push('scripts')
<script>
    window.__monitoringData = @json($ruanganJson);
    const MONITORING_DATA_URL = @json($monitoringDataUrl);
    const PENGAWAS_EDIT_URL = @json($pengawasEditUrl);
    let modalRuangAktifId = null;

    /**
     * Nama Fungsi: escapeHtmlMonitor
     * Algoritma: Menetralkan karakter HTML berbahaya sebelum data JSON dimasukkan ke innerHTML.
     */
    function escapeHtmlMonitor(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    /**
     * Nama Fungsi: terapkanFilterKotakRuangan
     * Algoritma: Menyaring elemen `.room-card` di grid berdasarkan warna kotak (`hijau`/`merah`) atau status `kosong`.
     */
    function terapkanFilterKotakRuangan() {
        const val = document.getElementById('filterKotakStatus')?.value || 'semua';
        document.querySelectorAll('#roomMonitorGrid .room-card').forEach(el => {
            const warna = el.dataset.warna;
            const kosong = el.dataset.kosong === '1';
            let tampil = true;
            if (val === 'hijau') tampil = warna === 'hijau';
            else if (val === 'merah') tampil = warna === 'merah';
            else if (val === 'kosong') tampil = kosong;
            el.style.display = tampil ? '' : 'none';
        });
    }

    /**
     * Nama Fungsi: bukaModalDetailRuang
     * Algoritma:
     * 1. Temukan objek ruangan di `window.__monitoringData` berdasarkan ID ruangan.
     * 2. Perbarui judul, ringkasan, penghitung tab status, dan isi baris peserta lewat `filterTabelPesertaModal()`.
     */
    function bukaModalDetailRuang(ruangId) {
        const ruang = (window.__monitoringData || []).find(r => Number(r.id) === Number(ruangId));
        if (!ruang) return;
        modalRuangAktifId = ruang.id;

        document.getElementById('modalRuangTitle').innerHTML = `<i class="ri-building-2-line"></i> ${escapeHtmlMonitor(ruang.nama)}`;
        const pNama = ruang.pengawas ? ruang.pengawas.nama : 'Belum ada pengawas';
        document.getElementById('modalRuangSub').textContent =
            `Pengawas: ${pNama} · Hadir ${ruang.hadir}/${ruang.total_siswa} · Sedang Mengerjakan ${ruang.sedang_mengerjakan} · Selesai ${ruang.sudah_selesai} · Belum Selesai ${ruang.belum_selesai}`;

        document.getElementById('cntSemua').textContent = ruang.total_siswa;
        document.getElementById('cntRun').textContent = ruang.sedang_mengerjakan;
        document.getElementById('cntDone').textContent = ruang.sudah_selesai;
        document.getElementById('cntWait').textContent = ruang.belum_mulai;

        filterTabelPesertaModal();
        openModal('modalDetailRuang');
    }

    /**
     * Nama Fungsi: filterTabelPesertaModal
     * Algoritma:
     * 1. Ambil status tab terpilih dan kata kunci pencarian nama/NIS.
     * 2. Saring daftar peserta ruangan aktif, lalu render baris tabel HTML dengan badge status yang sesuai.
     */
    function filterTabelPesertaModal() {
        const ruang = (window.__monitoringData || []).find(r => Number(r.id) === Number(modalRuangAktifId));
        if (!ruang) return;
        const statusFilter = document.querySelector('input[name="mstatus"]:checked')?.value || 'semua';
        const q = (document.getElementById('modalCariSiswa')?.value || '').trim().toLowerCase();

        const daftar = (ruang.peserta || []).filter(p => {
            if (statusFilter !== 'semua' && p.status !== statusFilter) return false;
            if (q && !p.name.toLowerCase().includes(q) && !p.username.toLowerCase().includes(q)) return false;
            return true;
        });

        const tbody = document.getElementById('modalRuangTbody');
        if (!daftar.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="empty">Tidak ada peserta pada filter ini.</td></tr>';
            return;
        }

        tbody.innerHTML = daftar.map(p => {
            const cls = p.status === 'sudah_selesai' ? 'badge-green' : (p.status === 'sedang_mengerjakan' ? 'badge-blue' : 'badge-yellow');
            const waktu = p.status === 'sudah_selesai'
                ? `${p.mulai_at || '-'} – ${p.selesai_at || '-'}`
                : (p.status === 'sedang_mengerjakan' ? `Mulai ${p.mulai_at || '-'} (sisa ~${p.sisa_menit ?? 0} mnt)` : 'Belum login/mulai');
            const pel = p.pelanggaran > 0 ? `<span class="badge badge-red">${p.pelanggaran}x</span>` : '<span class="text-muted">0</span>';
            return `<tr>
                <td class="mono">${escapeHtmlMonitor(p.no_kursi)}</td>
                <td><strong>${escapeHtmlMonitor(p.name)}</strong><div class="text-xs text-muted mono">${escapeHtmlMonitor(p.username)}</div></td>
                <td class="text-xs">${escapeHtmlMonitor(p.kelas)}</td>
                <td><span class="badge ${cls}">${escapeHtmlMonitor(p.status_label)}</span></td>
                <td class="text-xs">${escapeHtmlMonitor(p.mapel)}</td>
                <td class="text-xs">${escapeHtmlMonitor(waktu)}</td>
                <td class="num">${pel}</td>
                <td class="text-xs mono">${escapeHtmlMonitor(p.ip_address || '-')}</td>
            </tr>`;
        }).join('');
    }

    /**
     * Nama Fungsi: renderKartuRuanganHtml
     * Algoritma: Membangun ulang markup HTML kartu kotak hijau/merah setiap ruangan dari payload JSON terbaru.
     */
    function renderKartuRuanganHtml(r) {
        const isHijau = r.status_kotak.warna === 'hijau';
        const dr = r.diagram;
        let pengawasHtml = '';
        if (r.pengawas) {
            let stHtml = '';
            if (r.pengawas.status === 'hadir') {
                stHtml = `<span class="text-green fw-600">Hadir absen pukul ${escapeHtmlMonitor(r.pengawas.absen_at || '-')}</span>`;
            } else if (r.pengawas.status === 'tidak_hadir') {
                stHtml = `<span class="text-red fw-700">Berhalangan: ${escapeHtmlMonitor(r.pengawas.catatan || '-')} — segera ganti!</span>`;
            } else {
                stHtml = `<span class="text-yellow fw-600">Terjadwal (menunggu absen hari-H)</span>`;
            }
            const ganti = r.pengawas.pengganti_dari ? `<span class="text-xs text-muted">(menggantikan ${escapeHtmlMonitor(r.pengawas.pengganti_dari)})</span>` : '';
            pengawasHtml = `<div><i class="ri-user-star-line"></i> <strong>Pengawas: ${escapeHtmlMonitor(r.pengawas.nama)}</strong> ${ganti}</div><div class="text-xs">${stHtml}</div>`;
        } else {
            pengawasHtml = `<div class="text-red fw-700"><i class="ri-error-warning-line"></i> Belum ada pengawas ditugaskan untuk hari ini!</div>`;
        }

        const badgeKosong = r.status_kotak.is_kosong ? `<span class="badge badge-yellow"><i class="ri-inbox-line"></i> Kosong</span>` : '';
        const pelHtml = r.total_pelanggaran > 0
            ? `<span class="text-red fw-600"><i class="ri-alert-line"></i> ${r.total_pelanggaran} pelanggaran</span>`
            : `<i class="ri-shield-check-line text-green"></i> 0 pelanggaran`;

        return `<div class="room-card ${isHijau ? 'room-box-green' : 'room-box-red'}" data-room-id="${r.id}" data-warna="${r.status_kotak.warna}" data-kosong="${r.status_kotak.is_kosong ? '1' : '0'}">
            <div class="room-card-top">
                <div>
                    <div class="room-title">${escapeHtmlMonitor(r.nama)}</div>
                    <div class="text-xs text-muted">Kelas: ${escapeHtmlMonitor(r.kelas_ringkas || 'Belum diisi siswa')} · Kapasitas: ${r.kapasitas || '∞'}</div>
                </div>
                <div class="flex gap-1 wrap">${badgeKosong}<span class="badge ${isHijau ? 'badge-green' : 'badge-red'}"><span class="dot"></span> ${escapeHtmlMonitor(r.status_kotak.label)}</span></div>
            </div>
            <div class="room-pengawas-box ${isHijau ? 'ok' : 'bad'}">${pengawasHtml}</div>
            <div class="room-chart-row">
                <div class="donut-chart sm" style="--c1: ${dr.stop_selesai}%; --c2: ${dr.stop_mengerjakan}%;">
                    <div class="donut-inner"><div class="donut-pct">${dr.pct_hadir}%</div><div class="donut-lbl">Hadir</div></div>
                </div>
                <div class="room-bars">
                    <div class="stacked-bar">
                        <div class="sb-done" style="width: ${dr.pct_selesai}%"></div>
                        <div class="sb-run" style="width: ${dr.pct_mengerjakan}%"></div>
                        <div class="sb-wait" style="width: ${dr.pct_belum_mulai}%"></div>
                    </div>
                    <div class="room-metrics">
                        <span><strong class="text-green">${r.hadir}</strong>/${r.total_siswa} Hadir</span>
                        <span><strong class="text-blue">${r.sedang_mengerjakan}</strong> Mengerjakan</span>
                        <span><strong class="text-yellow">${r.belum_selesai}</strong> Blm Selesai</span>
                        <span><strong class="text-green">${r.sudah_selesai}</strong> Selesai</span>
                    </div>
                </div>
            </div>
            <div class="room-card-foot">
                <span class="text-xs text-muted">${pelHtml}</span>
                <div class="actions">
                    <a href="${PENGAWAS_EDIT_URL}" class="btn btn-ghost btn-sm">Ganti Pengawas</a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="bukaModalDetailRuang(${r.id})"><i class="ri-group-line"></i> Lihat Peserta (${r.total_siswa})</button>
                </div>
            </div>
        </div>`;
    }

    /**
     * Nama Fungsi: ambilDataMonitoringLive
     * Algoritma:
     * 1. Panggil endpoint JSON `monitoring-ruangan/data`.
     * 2. Perbarui diagram donut global, 6 kartu KPI, dan grid kotak ruangan.
     * 3. Jika modal peserta sedang terbuka, perbarui pula isi tabel modal secara langsung.
     */
    async function ambilDataMonitoringLive() {
        try {
            const res = await fetch(MONITORING_DATA_URL, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const d = await res.json();
            if (!d.ok) return;

            const g = d.global, dg = g.diagram;
            const donut = document.getElementById('globalDonut');
            if (donut) {
                donut.style.setProperty('--c1', dg.stop_selesai + '%');
                donut.style.setProperty('--c2', dg.stop_mengerjakan + '%');
            }
            document.getElementById('lastSyncClock').textContent = d.diperbarui_pada;
            document.getElementById('globalPctHadir').textContent = dg.pct_hadir + '%';
            document.getElementById('gSelesai').textContent = `${g.sudah_selesai} (${dg.pct_selesai}%)`;
            document.getElementById('gMengerjakan').textContent = `${g.sedang_mengerjakan} (${dg.pct_mengerjakan}%)`;
            document.getElementById('gBelumMulai').textContent = `${g.belum_mulai} (${dg.pct_belum_mulai}%)`;
            document.getElementById('gBelumSelesai').textContent = `${g.belum_selesai} (${dg.pct_belum_selesai}%)`;

            document.getElementById('kpiTotalRuang').textContent = g.total_ruangan;
            document.getElementById('kpiRuangKosong').textContent = g.ruangan_kosong;
            document.getElementById('kpiRuangHijau').textContent = g.ruangan_berpengawas;
            document.getElementById('kpiPengawasHadir').textContent = g.pengawas_hadir;
            document.getElementById('kpiRuangMerah').textContent = g.ruangan_tanpa_pengawas;
            document.getElementById('kpiHadir').innerHTML = `${g.hadir} <span class="text-xs text-muted">/ <span id="kpiTotalSiswa">${g.total_siswa}</span></span>`;
            document.getElementById('kpiMengerjakan').textContent = g.sedang_mengerjakan;
            document.getElementById('kpiSelesai').innerHTML = `${g.sudah_selesai} <span class="text-xs text-muted">selesai</span>`;
            document.getElementById('kpiBelumSelesai').textContent = g.belum_selesai;
            document.getElementById('kpiPelanggaran').textContent = g.total_pelanggaran;

            window.__monitoringData = d.ruangan || [];
            if (window.__monitoringData.length) {
                document.getElementById('roomMonitorGrid').innerHTML = window.__monitoringData.map(renderKartuRuanganHtml).join('');
                terapkanFilterKotakRuangan();
            }
            const dlg = document.getElementById('modalDetailRuang');
            if (dlg && dlg.open && modalRuangAktifId) {
                const r = window.__monitoringData.find(x => Number(x.id) === Number(modalRuangAktifId));
                if (r) {
                    document.getElementById('cntSemua').textContent = r.total_siswa;
                    document.getElementById('cntRun').textContent = r.sedang_mengerjakan;
                    document.getElementById('cntDone').textContent = r.sudah_selesai;
                    document.getElementById('cntWait').textContent = r.belum_mulai;
                    filterTabelPesertaModal();
                }
            }
        } catch (e) { /* abaikan gangguan jaringan sementara */ }
    }

    setInterval(() => {
        if (document.getElementById('toggleLiveRefresh')?.checked && document.visibilityState === 'visible') {
            ambilDataMonitoringLive();
        }
    }, 15000);
</script>
@endpush
@endif
