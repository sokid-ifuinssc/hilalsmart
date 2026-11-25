@php
    /** @var \App\Models\User $siswa */
    /** @var \Illuminate\Support\Collection $daftarUjian */
    $ujianKelasIni = $daftarUjian->filter(fn ($u) => $u->kelas->contains('id', $siswa->kelas_id))->values();
    if ($ujianKelasIni->isEmpty()) {
        $ujianKelasIni = $daftarUjian;
    }
    $tahunAjaran = $siswa->kelas?->tahun_ajaran ?: (date('Y') . '/' . (date('Y') + 1));
    $jenisLabelLengkap = $jenisTerpilih ? (\App\Models\Ujian::JENIS[$jenisTerpilih] ?? $jenisTerpilih) : 'Ujian Berbasis Komputer';
@endphp

<div class="exam-card-print">
    <div class="ec-header">
        <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK" class="ec-logo">
        <div class="ec-head-text">
            <div class="ec-school">SMK PLUS AL HILAL ARJAWINANGUN</div>
            <div class="ec-title">KARTU PESERTA UJIAN {{ strtoupper($jenisTerpilih ?: 'CBT') }}</div>
            <div class="ec-sub">{{ strtoupper($jenisLabelLengkap) }} &middot; TP {{ $tahunAjaran }}</div>
        </div>
        <img src="{{ asset('images/icon-hilalsmart.png') }}" alt="HilalSmart" class="ec-logo">
    </div>

    <div class="ec-body">
        <table class="ec-info-table">
            <tr>
                <td class="lbl">Nama Peserta</td>
                <td class="sep">:</td>
                <td class="val fw-700">{{ $siswa->name }}</td>
            </tr>
            <tr>
                <td class="lbl">NIS / No. Induk</td>
                <td class="sep">:</td>
                <td class="val mono">{{ $siswa->username }}</td>
            </tr>
            <tr>
                <td class="lbl">Kelas / Jurusan</td>
                <td class="sep">:</td>
                <td class="val">{{ $siswa->kelas?->nama ?? '-' }}{{ $siswa->kelas?->jurusan ? ' (' . $siswa->kelas->jurusan->kode . ')' : '' }}</td>
            </tr>
        </table>

        <div class="ec-cred-box">
            <div class="ec-cred-title"><i class="ri-key-2-line"></i> KREDENSIAL LOGIN CBT HILALSMART</div>
            <div class="ec-cred-grid">
                <div class="ec-cred-item">
                    <span class="k">USERNAME</span>
                    <span class="v mono">{{ $siswa->username }}</span>
                </div>
                <div class="ec-cred-item">
                    <span class="k">PASSWORD</span>
                    <span class="v mono">{{ $siswa->password_plain ?: $siswa->username }}</span>
                </div>
            </div>
        </div>

        @if($ujianKelasIni->isNotEmpty())
            <div class="ec-schedule">
                <div class="ec-sched-title">Mata Pelajaran Ujian ({{ $jenisTerpilih }}):</div>
                <div class="ec-sched-tags">
                    @foreach($ujianKelasIni->take(8) as $u)
                        <span class="ec-tag">{{ $u->mapel?->nama ?? $u->judul }} ({{ $u->waktu_mulai->format('d/m') }})</span>
                    @endforeach
                    @if($ujianKelasIni->count() > 8)
                        <span class="ec-tag">+{{ $ujianKelasIni->count() - 8 }} mapel lainnya</span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="ec-footer">
        <div class="ec-note">
            * Bawalah kartu ini selama ujian berlangsung.<br>
            * Kerahasiaan akun menjadi tanggung jawab peserta.
        </div>
        <div class="ec-sign">
            <div>Arjawinangun, {{ now()->translatedFormat('d M Y') }}</div>
            <div class="fw-600">Panitia Ujian</div>
            <div class="ec-sign-space"></div>
            <div class="ec-sign-line">SMK Plus Al Hilal</div>
        </div>
    </div>
</div>

