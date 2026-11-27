@php
    /** @var \App\Models\User $siswa */
    /** @var \App\Models\PaketUjian $paket */
    $ujianKelasIni = $daftarUjian->filter(fn ($u) => $u->kelas->contains('id', $siswa->kelas_id))
        ->sortBy('waktu_mulai')->values();
    $tahunAjaran = $paket->tahun_ajaran ?: ($siswa->kelas?->tahun_ajaran ?: (date('Y') . '/' . (date('Y') + 1)));
    $infoRuang = ($ruangSiswa ?? [])[$siswa->id] ?? null;
@endphp

<div class="exam-card-print">
    <div class="ec-header">
        <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK" class="ec-logo">
        <div class="ec-head-text">
            <div class="ec-school">SMK PLUS AL HILAL ARJAWINANGUN</div>
            <div class="ec-title">KARTU PESERTA {{ strtoupper($paket->nama) }}</div>
            <div class="ec-sub">{{ strtoupper($paket->jenis_label) }} &middot; TP {{ $tahunAjaran }}</div>
        </div>
        <img src="{{ asset('images/icon-hilalsmart.png') }}" alt="HilalSmart" class="ec-logo">
    </div>

    <div class="ec-body">
        <table class="ec-info-table">
            <tr>
                <td class="lbl">Nama Peserta</td><td class="sep">:</td>
                <td class="val fw-700">{{ $siswa->name }}</td>
            </tr>
            <tr>
                <td class="lbl">NIS / No. Induk</td><td class="sep">:</td>
                <td class="val mono">{{ $siswa->username }}</td>
            </tr>
            <tr>
                <td class="lbl">Kelas / Jurusan</td><td class="sep">:</td>
                <td class="val">{{ $siswa->kelas?->nama ?? '-' }}{{ $siswa->kelas?->jurusan ? ' (' . $siswa->kelas->jurusan->kode . ')' : '' }}</td>
            </tr>
            <tr>
                <td class="lbl">Ruang / Kursi</td><td class="sep">:</td>
                <td class="val fw-700">{{ $infoRuang ? $infoRuang['ruang'] . ($infoRuang['kursi'] ? ' / No. ' . $infoRuang['kursi'] : '') : 'Belum ditentukan' }}</td>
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
                <div class="ec-sched-title">Jadwal Mata Pelajaran ({{ $ujianKelasIni->count() }} mapel):</div>
                <table class="ec-mapel-table">
                    <thead><tr><th>Hari / Tanggal</th><th>Jam</th><th>Mata Pelajaran</th></tr></thead>
                    <tbody>
                    @foreach($ujianKelasIni as $u)
                        <tr>
                            <td>{{ $u->waktu_mulai->translatedFormat('D, d/m/Y') }}</td>
                            <td>{{ $u->waktu_mulai->format('H:i') }}–{{ $u->waktu_selesai->format('H:i') }}</td>
                            <td>{{ $u->mapel?->nama ?? $u->judul }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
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
