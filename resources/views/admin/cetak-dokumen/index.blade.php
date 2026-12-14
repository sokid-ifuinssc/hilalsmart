@extends('layouts.app')

@section('title', 'Cetak Dokumen Ujian')
@section('page-title', 'Cetak Dokumen Ujian')
@section('page-subtitle', 'Pusat pencetakan Jadwal, Daftar Hadir, Berita Acara, Jadwal Pengawas, Daftar Hadir Pengawas & Kartu Ujian')

@push('styles')
<style>
    .doc-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 1rem;
    }
    .doc-card {
        background: #fff;
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transition: box-shadow .15s, border-color .15s;
    }
    .doc-card:hover {
        box-shadow: var(--shadow);
        border-color: var(--blue-200);
    }
    .doc-card-head {
        display: flex;
        align-items: flex-start;
        gap: .85rem;
        padding: 1.05rem 1.2rem .9rem;
        border-bottom: 1px solid var(--gray-100);
    }
    .doc-num-ico {
        position: relative;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .doc-num-ico.blue { background: var(--blue-100); color: var(--blue-700); }
    .doc-num-ico.green { background: var(--green-100); color: var(--green-700); }
    .doc-num-ico.yellow { background: var(--yellow-100); color: var(--yellow-700); }
    .doc-step {
        position: absolute;
        top: -6px;
        left: -6px;
        width: 20px;
        height: 20px;
        border-radius: 999px;
        background: var(--gray-900);
        color: #fff;
        font-size: .68rem;
        font-weight: 800;
        display: grid;
        place-items: center;
        border: 2px solid #fff;
    }
    .doc-card-body {
        padding: 1rem 1.2rem 1.15rem;
        display: flex;
        flex-direction: column;
        gap: .75rem;
        flex: 1;
    }
    .doc-card-foot {
        margin-top: auto;
        padding-top: .5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        flex-wrap: wrap;
    }
    @media (max-width: 560px) {
        .doc-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    @if($paketList->isEmpty())
        <div class="card card-accent">
            <div class="card-body">
                <div class="empty-state">
                    <i class="ri-printer-line"></i>
                    <h3>Belum Ada Paket Ujian</h3>
                    <p class="text-sm text-muted" style="max-width: 520px; margin: 0 auto 1.25rem;">
                        Buat <strong>Paket Ujian</strong> terlebih dahulu (mis. PTS Ganjil / PAS Genap) agar Panitia dapat mencetak Jadwal, Daftar Hadir Siswa, Berita Acara, Jadwal Pengawas, Daftar Hadir Pengawas, dan Kartu Peserta sekaligus.
                    </p>
                    <div class="flex items-center gap-2 wrap" style="justify-content: center;">
                        <a href="{{ route('admin.paket-ujian.index') }}" class="btn btn-primary"><i class="ri-stack-line"></i> Buka Paket Ujian</a>
                        <a href="{{ route('admin.cetak-dokumen.daftar-hadir', ['sumber' => 'kelas']) }}" target="_blank" class="btn btn-outline"><i class="ri-user-follow-line"></i> Cetak Daftar Hadir Per Kelas</a>
                        <a href="{{ route('admin.cetak-jadwal.index') }}" target="_blank" class="btn btn-soft"><i class="ri-calendar-event-line"></i> Cetak Jadwal per Jenis</a>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- Pemilihan Paket Ujian & Ringkasan Kesiapan Dokumen --}}
        <div class="card card-accent mb-3">
            <div class="tabs" role="tablist">
                @foreach($paketList as $p)
                    <a href="{{ route('admin.cetak-dokumen.index', ['paket_id' => $p->id]) }}" class="{{ $paket && $paket->id === $p->id ? 'active' : '' }}">
                        <i class="ri-stack-line"></i> {{ $p->nama }}
                        <span class="cnt">{{ $p->ujian_count }} mapel</span>
                    </a>
                @endforeach
            </div>

            <div class="card-header">
                <div>
                    <h2 style="margin:0; font-size: 1.05rem;">
                        <i class="ri-printer-line text-blue"></i> Paket Aktif: {{ $paket->nama }}
                    </h2>
                    <div class="sub">
                        TP {{ $pengaturan['tahun_ajaran'] }} &middot; Semester {{ $pengaturan['semester'] }} &middot;
                        Penandatangan: <strong>{{ $pengaturan['nama_panitia'] }}</strong>
                    </div>
                </div>
                <div class="actions">
                    <a href="{{ route('admin.pengaturan.index') }}" class="btn btn-outline btn-sm"><i class="ri-settings-3-line"></i> Atur Panitia / TTD</a>
                    <a href="{{ route('admin.paket-ujian.show', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-stack-line"></i> Kelola Paket</a>
                    <a href="{{ route('admin.paket-ujian.ruang.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-building-2-line"></i> Atur Ruang</a>
                    <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn btn-soft btn-sm"><i class="ri-user-star-line"></i> Atur Pengawas</a>
                </div>
            </div>

            <div class="card-toolbar">
                <div class="flex items-center gap-2 wrap text-xs">
                    <span class="badge badge-blue"><i class="ri-file-list-3-line"></i> {{ $paket->ujian_count }} Mapel Terjadwal</span>
                    <span class="badge badge-blue"><i class="ri-calendar-check-line"></i> {{ count($tanggalList) }} Hari Pelaksanaan</span>
                    <span class="badge {{ $ruangList->isNotEmpty() ? 'badge-green' : 'badge-yellow' }}"><i class="ri-building-2-line"></i> {{ $ruangList->count() }} Ruang</span>
                    <span class="badge {{ $totalPesertaRuang > 0 ? 'badge-green' : 'badge-yellow' }}"><i class="ri-group-line"></i> {{ $totalPesertaRuang }} Siswa di Ruang</span>
                    <span class="badge {{ $totalPengawasTerjadwal > 0 ? 'badge-green' : 'badge-yellow' }}"><i class="ri-user-star-line"></i> {{ $totalPengawasTerjadwal }} Penugasan Pengawas</span>
                    <span class="badge {{ $totalPengawasHadir > 0 ? 'badge-green' : 'badge-yellow' }}"><i class="ri-user-follow-line"></i> {{ $totalPengawasHadir }} Pengawas Hadir</span>
                </div>
                <div class="text-xs text-muted">
                    Seluruh dokumen di bawah langsung terbuka dalam format siap cetak A4 / PDF.
                </div>
            </div>
        </div>

        {{-- 6 Kartu Dokumen Resmi Panitia --}}
        <div class="doc-grid">
            {{-- 1. Jadwal Ujian --}}
            <div class="doc-card card-accent">
                <div class="doc-card-head">
                    <div class="doc-num-ico blue">
                        <span class="doc-step">1</span>
                        <i class="ri-calendar-event-line"></i>
                    </div>
                    <div style="min-width:0;">
                        <h3 class="mb-0">1. Jadwal Ujian</h3>
                        <div class="text-xs text-muted">Matriks jadwal resmi per hari, jam ke-, kompetensi keahlian &amp; jam istirahat lengkap dengan kop surat.</div>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.cetak-jadwal.index') }}" target="_blank" class="doc-card-body">
                    <input type="hidden" name="sumber" value="paket:{{ $paket->id }}">
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="jd_kelas">Filter Kelas</label>
                            <select id="jd_kelas" name="kelas_id" class="form-select">
                                <option value="">Semua Kelas</option>
                                @foreach($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="jd_tgl_surat">Tanggal Surat</label>
                            <input type="date" id="jd_tgl_surat" name="tanggal_surat" class="form-control" value="{{ now()->toDateString() }}">
                        </div>
                    </div>
                    <div class="text-xs text-muted">
                        Otomatis menyertakan mapel kelas reguler maupun mapel Eskul dalam 1 tabel menyatu.
                    </div>
                    <div class="doc-card-foot">
                        <a href="{{ route('admin.paket-ujian.show', $paket) }}" class="btn btn-ghost btn-sm"><i class="ri-time-line"></i> Atur Istirahat</a>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="ri-printer-line"></i> Cetak Jadwal Ujian</button>
                    </div>
                </form>
            </div>

            {{-- 2. Daftar Hadir Siswa --}}
            <div class="doc-card card-accent-green">
                <div class="doc-card-head">
                    <div class="doc-num-ico green">
                        <span class="doc-step">2</span>
                        <i class="ri-file-user-line"></i>
                    </div>
                    <div style="min-width:0;">
                        <h3 class="mb-0">2. Daftar Hadir Siswa</h3>
                        <div class="text-xs text-muted">Lembar presensi tanda tangan peserta ujian (1 halaman per ruang atau per kelas) beserta pengawas ruang.</div>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.cetak-dokumen.daftar-hadir') }}" target="_blank" class="doc-card-body">
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="dh_mode">Mode Cetak</label>
                            <select id="dh_mode" name="mode" class="form-select" onchange="toggleSumberDaftarHadir(this.value)">
                                <option value="per_ruang" @selected($ruangList->isNotEmpty())>Per Ruangan (1 Lembar/Ruang)</option>
                                <option value="rekap_semua">Rekapan Semua Ruangan</option>
                                <option value="per_kelas" @selected($ruangList->isEmpty())>Per Kelas ({{ $kelasList->count() }})</option>
                            </select>
                        </div>
                        <div class="form-group mb-0" id="wrapDhRuang" style="{{ $ruangList->isEmpty() ? 'display:none;' : '' }}">
                            <label class="form-label" for="dh_ruang">Pilih Ruang</label>
                            <select id="dh_ruang" name="ruang_id" class="form-select">
                                <option value="">Semua Ruang</option>
                                @foreach($ruangList as $r)
                                    <option value="{{ $r->id }}">{{ $r->nama }} ({{ $r->siswa_count }} siswa)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0" id="wrapDhKelas" style="{{ $ruangList->isNotEmpty() ? 'display:none;' : '' }}">
                            <label class="form-label" for="dh_kelas">Pilih Kelas</label>
                            <select id="dh_kelas" name="kelas_id" class="form-select">
                                <option value="">Semua Kelas</option>
                                @foreach($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="dh_tanggal">Hari / Tanggal</label>
                            <select id="dh_tanggal" name="tanggal" class="form-select">
                                @foreach($tanggalList as $tgl)
                                    <option value="{{ $tgl }}">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}</option>
                                @endforeach
                                <option value="kosong">Kosongkan tanggal (tulis manual)</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="dh_ujian">Mata Pelajaran</label>
                            <select id="dh_ujian" name="ujian_id" class="form-select">
                                <option value="">Semua Mapel Hari Tersebut (Per Kolom)</option>
                                @foreach($ujianList as $u)
                                    <option value="{{ $u->id }}">{{ $u->waktu_mulai?->format('d/m H:i') }} — {{ $u->mapel?->nama ?? $u->judul }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="doc-card-foot">
                        <a href="{{ route('admin.cetak-dokumen.rekap-kehadiran', ['paket_id' => $paket->id]) }}" class="btn btn-soft btn-sm"><i class="ri-table-line"></i> Rekapan Semua</a>
                        <button type="submit" class="btn btn-green btn-sm"><i class="ri-printer-line"></i> Cetak Daftar Hadir</button>
                    </div>
                </form>
            </div>

            {{-- 3. Berita Acara Ujian --}}
            <div class="doc-card card-accent-yellow">
                <div class="doc-card-head">
                    <div class="doc-num-ico yellow">
                        <span class="doc-step">3</span>
                        <i class="ri-file-text-line"></i>
                    </div>
                    <div style="min-width:0;">
                        <h3 class="mb-0">3. Berita Acara Ujian</h3>
                        <div class="text-xs text-muted">Berita acara harian tiap ruang (catatan kejadian, peserta hadir/tidak hadir, tanda tangan pengawas &amp; panitia).</div>
                    </div>
                </div>
                <form method="GET" onsubmit="return bukaCetakBeritaAcara(this)" class="doc-card-body"
                      data-url-template="{{ route('berita-acara.cetak', ['paket' => $paket, 'tanggal' => '__TGL__']) }}">
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="ba_tanggal">Tanggal Pelaksanaan</label>
                            @if(! empty($tanggalList))
                                <select id="ba_tanggal" name="tanggal" class="form-select" required>
                                    @foreach($tanggalList as $tgl)
                                        <option value="{{ $tgl }}">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('l, d M Y') }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="date" id="ba_tanggal" name="tanggal" class="form-control" value="{{ now()->toDateString() }}" required>
                            @endif
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="ba_ruang">Filter Ruang</label>
                            <select id="ba_ruang" name="ruang_id" class="form-select">
                                <option value="">Semua Ruang</option>
                                @foreach($ruangList as $r)
                                    <option value="{{ $r->id }}">{{ $r->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="check text-xs">
                        <input type="checkbox" name="semua_ruang" value="1" checked>
                        <span>Sertakan seluruh ruang ujian meskipun pengawas belum ditetapkan (formulir siap isi)</span>
                    </label>
                    <div class="doc-card-foot">
                        <a href="{{ route('admin.monitoring-ruangan.index', ['paket_id' => $paket->id]) }}" class="btn btn-ghost btn-sm"><i class="ri-radar-line"></i> Monitoring</a>
                        <button type="submit" class="btn btn-yellow btn-sm"><i class="ri-printer-line"></i> Cetak Berita Acara</button>
                    </div>
                </form>
            </div>

            {{-- 4. Jadwal Pengawas --}}
            <div class="doc-card card-accent">
                <div class="doc-card-head">
                    <div class="doc-num-ico blue">
                        <span class="doc-step">4</span>
                        <i class="ri-user-star-line"></i>
                    </div>
                    <div style="min-width:0;">
                        <h3 class="mb-0">4. Jadwal Pengawas</h3>
                        <div class="text-xs text-muted">Rencana jadwal tugas pengawas sebelum ujian (Matriks Hari &times; Ruang atau Rincian Per Hari) disertai rekap penjadwalan.</div>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.cetak-dokumen.jadwal-pengawas') }}" target="_blank" class="doc-card-body">
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="jp_format">Format Tampilan</label>
                            <select id="jp_format" name="format" class="form-select">
                                <option value="matriks">Matriks Semua Hari &times; Ruang</option>
                                <option value="rincian">Rincian Per Hari</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="jp_tgl_surat">Tanggal Surat</label>
                            <input type="date" id="jp_tgl_surat" name="tanggal_surat" class="form-control" value="{{ now()->toDateString() }}">
                        </div>
                    </div>
                    <div class="text-xs text-muted">
                        @if($totalPengawasTerjadwal > 0)
                            Tercatat <strong>{{ $totalPengawasTerjadwal }}</strong> penugasan pengawas di paket ini.
                        @else
                            <span class="text-yellow fw-600">Belum ada pengawas ditetapkan — silakan atur di menu Pengawas terlebih dahulu.</span>
                        @endif
                    </div>
                    <div class="doc-card-foot">
                        <a href="{{ route('admin.paket-ujian.pengawas.index', $paket) }}" class="btn btn-ghost btn-sm"><i class="ri-user-settings-line"></i> Atur Pengawas</a>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="ri-printer-line"></i> Cetak Jadwal Pengawas</button>
                    </div>
                </form>
            </div>

            {{-- 5. Daftar Hadir Pengawas --}}
            <div class="doc-card card-accent-green">
                <div class="doc-card-head">
                    <div class="doc-num-ico green">
                        <span class="doc-step">5</span>
                        <i class="ri-user-follow-line"></i>
                    </div>
                    <div style="min-width:0;">
                        <h3 class="mb-0">5. Daftar Hadir Pengawas</h3>
                        <div class="text-xs text-muted">Bukti kehadiran &amp; rekapan khusus pengawas yang sudah absen / menyimpan daftar hadir (terpisah dari yang belum absen/berhalangan).</div>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.cetak-dokumen.daftar-hadir-pengawas') }}" target="_blank" class="doc-card-body">
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="dhp_format">Format Tampilan</label>
                            <select id="dhp_format" name="format" class="form-select">
                                <option value="rincian">Daftar Hadir Per Hari</option>
                                <option value="matriks">Matriks Kehadiran Hari &times; Ruang</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="dhp_tanggal">Filter Tanggal</label>
                            <select id="dhp_tanggal" name="tanggal" class="form-select">
                                <option value="">Semua Hari</option>
                                @foreach($tanggalList as $t)
                                    <option value="{{ $t }}">{{ \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('D, d M Y') }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="dhp_tgl_surat">Tanggal Surat</label>
                            <input type="date" id="dhp_tgl_surat" name="tanggal_surat" class="form-control" value="{{ now()->toDateString() }}">
                        </div>
                        <div class="text-xs text-muted" style="align-self:end;padding-bottom:.35rem;">
                            Tercatat <strong>{{ $totalPengawasHadir }}</strong> hadir dari <strong>{{ $totalPengawasTerjadwal }}</strong> penugasan.
                        </div>
                    </div>
                    <div class="doc-card-foot">
                        <a href="{{ route('admin.monitoring-ruangan.index', ['paket_id' => $paket->id]) }}" class="btn btn-ghost btn-sm"><i class="ri-radar-line"></i> Monitoring</a>
                        <button type="submit" class="btn btn-green btn-sm"><i class="ri-printer-line"></i> Cetak Daftar Hadir Pengawas</button>
                    </div>
                </form>
            </div>

            {{-- 6. Cetak Kartu Ujian Peserta --}}
            <div class="doc-card card-accent-green">
                <div class="doc-card-head">
                    <div class="doc-num-ico green">
                        <span class="doc-step">6</span>
                        <i class="ri-id-card-line"></i>
                    </div>
                    <div style="min-width:0;">
                        <h3 class="mb-0">6. Cetak Kartu Ujian Peserta</h3>
                        <div class="text-xs text-muted">Satu kartu login untuk setiap peserta lengkap dengan NISN/NIS, Ruang/Kursi, Username, Password (maks. 6 digit), &amp; TTD Panitia.</div>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.kartu-ujian.index') }}" class="doc-card-body">
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <div class="grid grid-2" style="gap:.65rem;">
                        <div class="form-group mb-0">
                            <label class="form-label" for="ku_kelas">Filter Kelas</label>
                            <select id="ku_kelas" name="kelas_id" class="form-select">
                                <option value="">Semua Kelas Peserta</option>
                                @foreach($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->jurusan ? ' (' . $k->jurusan->kode . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="ku_ruang">Filter Ruang</label>
                            <select id="ku_ruang" name="ruang_id" class="form-select">
                                <option value="">Semua Ruang</option>
                                @foreach($ruangList as $r)
                                    <option value="{{ $r->id }}">{{ $r->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="check text-xs">
                        <input type="checkbox" name="semua_kelas" value="1">
                        <span>Tampilkan semua siswa aktif meskipun belum tertaut pada mapel paket</span>
                    </label>
                    <div class="doc-card-foot">
                        <a href="{{ route('admin.pengguna.index', ['role' => 'siswa']) }}" class="btn btn-ghost btn-sm"><i class="ri-key-2-line"></i> Password Siswa</a>
                        <button type="submit" class="btn btn-green btn-sm"><i class="ri-id-card-line"></i> Buka Cetak Kartu</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: toggleSumberDaftarHadir
     * Algoritma: Menampilkan dropdown Ruang saat mode `ruang` dipilih, atau dropdown Kelas saat mode `kelas` dipilih pada kartu Daftar Hadir.
     */
    function toggleSumberDaftarHadir(mode) {
        const isKelas = mode === 'per_kelas' || mode === 'kelas';
        const wrapRuang = document.getElementById('wrapDhRuang');
        const wrapKelas = document.getElementById('wrapDhKelas');
        if (wrapRuang) wrapRuang.style.display = isKelas ? 'none' : '';
        if (wrapKelas) wrapKelas.style.display = isKelas ? '' : 'none';
    }

    /**
     * Nama Fungsi: bukaCetakBeritaAcara
     * Algoritma:
     * 1. Ambil tanggal terpilih, ruang opsional, dan opsi `semua_ruang` dari form kartu Berita Acara.
     * 2. Susun URL rute `berita-acara.cetak` dengan mengganti placeholder `__TGL__` serta query string opsional.
     * 3. Buka halaman cetak Berita Acara pada tab baru dan batalkan submit GET standar agar path dinamis tetap valid.
     */
    function bukaCetakBeritaAcara(form) {
        const tmpl = form.dataset.urlTemplate;
        const tgl = form.querySelector('[name=tanggal]')?.value;
        if (!tmpl || !tgl) {
            alert('Pilih tanggal pelaksanaan terlebih dahulu.');
            return false;
        }
        let url = tmpl.replace('__TGL__', encodeURIComponent(tgl));
        const params = new URLSearchParams();
        const ruangId = form.querySelector('[name=ruang_id]')?.value;
        const semuaRuang = form.querySelector('[name=semua_ruang]')?.checked;
        if (ruangId) params.set('ruang_id', ruangId);
        if (semuaRuang) params.set('semua_ruang', '1');
        const qs = params.toString();
        if (qs) url += '?' + qs;
        window.open(url, '_blank');
        return false;
    }
</script>
@endpush
