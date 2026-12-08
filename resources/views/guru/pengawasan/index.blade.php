@extends('layouts.app')

@section('title', 'Tugas Pengawasan')
@section('page-title', 'Tugas Pengawasan Ujian')
@section('page-subtitle', 'Pantau peserta ruangan, absen pengawas, daftar hadir & berita acara')

@section('content')
    @forelse($jadwal as $j)
        @php
            $hariIni = $j->tanggal->isToday();
            $ba = $acara[$j->ruang_ujian_id . '|' . $j->tanggal->toDateString()] ?? null;
            $dataRuang = $pantauan[$j->id] ?? ['kolom' => [], 'baris' => [], 'ringkasan' => []];
            $kolomMapel = $dataRuang['kolom'];
            $barisSiswa = $dataRuang['baris'];
            $ringkasan = $dataRuang['ringkasan'];
            $daftarTidakHadir = $ringkasan['daftar_tidak_hadir'] ?? [];
            $bisaEditHadir = $bisaSimpanKehadiran && ($hariIni || $j->tanggal->isPast());
        @endphp
        <div class="card card-accent mb-3">
            <div class="card-header">
                <div>
                    <strong>{{ $j->paket?->nama ?? '-' }} — {{ $j->ruang?->nama ?? '-' }}</strong>
                    <div class="text-xs text-muted">{{ $j->tanggal->translatedFormat('l, d F Y') }} · {{ $j->ruang?->siswa_count ?? 0 }} peserta
                        @if($j->pengawasSemula) · menggantikan {{ $j->pengawasSemula->name }} @endif
                    </div>
                </div>
                <div class="actions">
                    <span class="badge {{ $j->status === 'hadir' ? 'badge-green' : ($j->status === 'tidak_hadir' ? 'badge-red' : 'badge-yellow') }}">
                        {{ \App\Models\PengawasJadwal::STATUS[$j->status] ?? $j->status }}
                    </span>
                    <a href="{{ route('guru.pengawasan.daftar-hadir', $j) }}" target="_blank" class="btn btn-green btn-sm">
                        <i class="ri-file-user-line"></i> Cetak Daftar Hadir
                    </a>
                    <a href="{{ route('berita-acara.cetak', [$j->paket_ujian_id, $j->tanggal->toDateString(), 'ruang_id' => $j->ruang_ujian_id]) }}" target="_blank" class="btn btn-outline btn-sm">
                        <i class="ri-printer-line"></i> Berita Acara
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($j->status !== 'hadir')
                    <form method="POST" action="{{ route('guru.pengawasan.absen', $j) }}" style="display:inline">
                        @csrf
                        <button class="btn btn-primary btn-sm" @disabled(! $hariIni)><i class="ri-check-line"></i> Absen Hadir Mengawas</button>
                    </form>
                    @unless($hariIni)<span class="text-xs text-muted">Absen dibuka pada hari pelaksanaan.</span>@endunless
                @else
                    <span class="text-sm text-green fw-600"><i class="ri-checkbox-circle-line"></i> Hadir mengawas pukul {{ $j->absen_at?->format('H:i') }}.</span>
                @endif

                @if($j->tanggal->gte(now()->startOfDay()) && $j->status !== 'tidak_hadir')
                    <form method="POST" action="{{ route('guru.pengawasan.berhalangan', $j) }}" class="filters mt-2" style="gap:.5rem;">
                        @csrf
                        <input type="text" name="catatan" class="form-control" placeholder="Alasan berhalangan (admin akan menunjuk pengganti)" required style="flex:1 1 240px; max-width:420px;">
                        <button class="btn btn-ghost btn-sm">Saya Berhalangan</button>
                    </form>
                @endif

                {{-- Pantauan Live Peserta & Daftar Hadir Ruangan --}}
                <hr>
                <div class="flex items-center justify-between gap-2 wrap mb-2">
                    <div>
                        <div class="text-sm fw-700"><i class="ri-radar-line text-blue"></i> Pantauan Peserta &amp; Daftar Hadir {{ $j->ruang?->nama ?? '' }}</div>
                        <div class="text-xs text-muted">Status <strong>Hadir</strong> otomatis tercatat saat siswa mulai/selesai ujian. Anda juga dapat menyesuaikan <em>Sakit / Izin / Alfa / Hadir</em> secara manual.</div>
                    </div>
                    <div class="actions">
                        <span class="badge badge-blue">Total: {{ $ringkasan['total_siswa'] ?? 0 }}</span>
                        <span class="badge badge-green">Hadir: {{ $ringkasan['hadir'] ?? 0 }}</span>
                        <span class="badge badge-yellow">Mengerjakan: {{ $ringkasan['sedang_mengerjakan'] ?? 0 }}</span>
                        <span class="badge badge-green">Selesai: {{ $ringkasan['sudah_selesai'] ?? 0 }}</span>
                        <span class="badge {{ ($ringkasan['belum_hadir'] ?? 0) > 0 ? 'badge-red' : '' }}">Belum Hadir: {{ $ringkasan['belum_hadir'] ?? 0 }}</span>
                        <a href="{{ route('guru.pengawasan.index') }}" class="btn btn-soft btn-sm" title="Muat ulang status peserta"><i class="ri-refresh-line"></i> Muat Ulang</a>
                    </div>
                </div>

                @if(! empty($barisSiswa))
                    <form method="POST" action="{{ route('guru.pengawasan.kehadiran', $j) }}">
                        @csrf
                        <div class="table-wrap" style="border: 1px solid var(--gray-200); border-radius: var(--radius-sm);">
                            <table class="table table-compact">
                                <thead>
                                    <tr>
                                        <th rowspan="3" style="width: 40px; text-align: center;">NO</th>
                                        <th rowspan="3" style="min-width: 170px;">Nama</th>
                                        <th rowspan="3" style="min-width: 90px;">Kelas</th>
                                        <th rowspan="3" style="min-width: 100px;">Ruangan</th>
                                        <th colspan="{{ max(count($kolomMapel), 1) }}" style="text-align: center;">
                                            {{ $j->tanggal->locale('id')->translatedFormat('l, d F Y') }}
                                        </th>
                                    </tr>
                                    <tr>
                                        <th colspan="{{ max(count($kolomMapel), 1) }}" style="text-align: center;">Mata Pelajaran</th>
                                    </tr>
                                    <tr>
                                        @forelse($kolomMapel as $km)
                                            <th style="text-align: center; min-width: 120px;">
                                                {{ $km['label'] }}
                                                @if(! empty($km['waktu_mulai']))
                                                    <div class="text-xs text-muted" style="font-weight: 500;">{{ $km['waktu_mulai'] }}–{{ $km['waktu_selesai'] }}</div>
                                                @endif
                                            </th>
                                        @empty
                                            <th style="text-align: center;">Belum ada mapel pada tanggal ini</th>
                                        @endforelse
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($barisSiswa as $idx => $row)
                                    <tr>
                                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="fw-600">{{ $row['siswa']->name }}</div>
                                            <div class="text-xs text-muted mono">{{ $row['siswa']->nisn ?: $row['siswa']->username }}</div>
                                        </td>
                                        <td>{{ $row['kelas_nama'] }}</td>
                                        <td>
                                            <span class="badge">{{ $row['ruang_nama'] }}</span>
                                            @if($row['no_kursi'])
                                                <span class="text-xs text-muted">#{{ $row['no_kursi'] }}</span>
                                            @endif
                                        </td>
                                        @forelse($kolomMapel as $km)
                                            @php $cell = $row['sel'][$km['key']] ?? null; @endphp
                                            <td class="text-center">
                                                @if(! $cell || ! $cell['wajib'])
                                                    <span class="text-muted">–</span>
                                                @else
                                                    <div class="flex items-center gap-1 wrap" style="justify-content: center;">
                                                        @if($cell['live'] === 'selesai')
                                                            <span class="badge badge-green" title="Siswa sudah selesai mengerjakan">{{ $cell['label'] }} (Selesai)</span>
                                                        @elseif($cell['live'] === 'mengerjakan')
                                                            <span class="badge badge-yellow" title="Siswa sedang mengerjakan">{{ $cell['label'] }} (Aktif)</span>
                                                        @else
                                                            <span class="badge {{ $cell['status'] === 'hadir' ? 'badge-green' : ($cell['status'] === 'alfa' ? 'badge-red' : 'badge-blue') }}">
                                                                {{ $cell['label'] }}
                                                            </span>
                                                        @endif
                                                        @if($bisaEditHadir && $cell['ujian_id'])
                                                            <select name="status[{{ $row['siswa']->id }}][{{ $cell['ujian_id'] }}]" class="form-select" style="width: auto; min-width: 92px; min-height: 28px; font-size: .74rem; padding: .15rem 1.4rem .15rem .4rem;">
                                                                <option value="otomatis" @selected($cell['manual'] === null)>Otomatis</option>
                                                                @foreach(\App\Models\KehadiranUjian::STATUS as $stKey => $stLbl)
                                                                    <option value="{{ $stKey }}" @selected($cell['manual'] === $stKey)>{{ $stLbl }}</option>
                                                                @endforeach
                                                            </select>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                        @empty
                                            <td class="text-center text-muted">–</td>
                                        @endforelse
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($bisaEditHadir && ! empty($kolomMapel))
                            <div class="flex items-center justify-between gap-2 wrap mt-2">
                                <span class="text-xs text-muted">Hasil penyesuaian status otomatis masuk ke lembar <strong>Cetak Daftar Hadir</strong> ruangan ini &amp; rekapan Admin/Superadmin.</span>
                                <button type="submit" class="btn btn-green btn-sm"><i class="ri-save-line"></i> Simpan Daftar Hadir</button>
                            </div>
                        @endif
                    </form>
                @else
                    <div class="text-xs text-muted">Belum ada siswa yang ditempatkan ke ruangan ini.</div>
                @endif

                @php $logPel = $pelanggaran[$j->id] ?? collect(); @endphp
                <hr>
                <details @if($logPel->isNotEmpty() && $hariIni) open @endif>
                    <summary class="text-sm fw-700" style="cursor:pointer;">
                        <i class="ri-shield-alert-line"></i> Detail Pelanggaran Peserta
                        <span class="badge {{ $logPel->isNotEmpty() ? 'badge-red' : '' }}">{{ $logPel->count() }}</span>
                    </summary>
                    @if($logPel->isEmpty())
                        <div class="text-xs text-muted mt-2">Belum ada pelanggaran tercatat pada tanggal ini.</div>
                    @else
                        <div class="table-wrap mt-2">
                            <table class="table">
                                <thead><tr><th>Waktu</th><th>Siswa</th><th>Keterangan</th><th class="hide-sm">Perangkat / Browser</th><th class="hide-sm">IP</th><th>Level</th></tr></thead>
                                <tbody>
                                @foreach($logPel as $lg)
                                    <tr>
                                        <td class="text-sm">{{ $lg->created_at?->format('H:i:s') }}</td>
                                        <td><div class="fw-600">{{ $lg->nama_pengguna }}</div><div class="text-xs text-muted mono">{{ $lg->username }}</div></td>
                                        <td class="text-sm">{{ $lg->deskripsi }}</td>
                                        <td class="hide-sm text-xs">{{ trim(($lg->perangkat ?? '-') . ' · ' . ($lg->sistem_operasi ?? '') . ' · ' . ($lg->browser ?? ''), ' ·') }}</td>
                                        <td class="hide-sm text-xs mono">{{ $lg->ip_address }}</td>
                                        <td><span class="badge {{ $lg->level === 'bahaya' ? 'badge-red' : 'badge-yellow' }}">{{ ucfirst($lg->level) }}</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </details>

                @if($j->status === 'hadir' || $hariIni || $j->tanggal->isPast())
                    <hr>
                    <form method="POST" action="{{ route('guru.pengawasan.berita-acara', $j) }}">
                        @csrf
                        <div class="flex items-center justify-between gap-2 wrap mb-2">
                            <div class="text-sm fw-700">Berita Acara Ruangan</div>
                            @if(! empty($barisSiswa))
                                <button type="button" class="btn btn-soft btn-sm"
                                        data-jumlah="{{ count($daftarTidakHadir) }}"
                                        data-nama="{{ implode(', ', $daftarTidakHadir) }}"
                                        onclick="isiOtomatisTidakHadir(this)">
                                    <i class="ri-magic-line"></i> Isi Otomatis Siswa Belum Hadir ({{ count($daftarTidakHadir) }})
                                </button>
                            @endif
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jumlah peserta tidak hadir (dari {{ $j->ruang?->siswa_count ?? 0 }})</label>
                            <input type="number" min="0" name="jumlah_tidak_hadir" class="form-control" style="max-width:140px;" value="{{ $ba?->jumlah_tidak_hadir ?? count($daftarTidakHadir) }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama peserta tidak hadir</label>
                            <textarea name="nama_tidak_hadir" class="form-control" rows="2">{{ $ba?->nama_tidak_hadir ?? implode(', ', $daftarTidakHadir) }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Catatan / kejadian selama ujian</label>
                            <textarea name="catatan" class="form-control" rows="2">{{ $ba?->catatan }}</textarea>
                        </div>
                        <button class="btn btn-primary btn-sm"><i class="ri-save-line"></i> Simpan Berita Acara</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card card-accent"><div class="card-body"><div class="empty-state">
            <i class="ri-user-star-line"></i>
            <div class="fw-700">Belum ada tugas mengawas</div>
            <p class="text-sm text-muted">Jadwal pengawasan ditetapkan oleh Admin.</p>
        </div></div></div>
    @endforelse
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: isiOtomatisTidakHadir
     * Algoritma: Mengisi kolom `jumlah_tidak_hadir` dan `nama_tidak_hadir` pada form Berita Acara dari hasil pantauan live peserta ruangan.
     */
    function isiOtomatisTidakHadir(btn) {
        const form = btn.closest('form');
        if (!form) return;
        const jmlInput = form.querySelector('[name=jumlah_tidak_hadir]');
        const namaInput = form.querySelector('[name=nama_tidak_hadir]');
        if (jmlInput) jmlInput.value = btn.dataset.jumlah || '0';
        if (namaInput) namaInput.value = btn.dataset.nama || '';
    }
</script>
@endpush
