@php
    /** @var \App\Models\User $siswa */
    /** @var \App\Models\PaketUjian $paket */
    $cfg = \App\Models\PengaturanSekolah::semua();
    $semester = $cfg['semester'];
    $tahunAjaran = $cfg['tahun_ajaran'];
    $judulKartu = \App\Models\PengaturanSekolah::labelDenganSemester($paket->nama, $semester);
    $labelPanitia = \App\Models\PengaturanSekolah::labelPanitiaUjian($paket->jenis, $semester, $tahunAjaran, $paket->nama);
    $infoRuang = ($ruangSiswa ?? [])[$siswa->id] ?? null;
@endphp

<div class="exam-card-print">
    <div class="ec-header">
        <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK" class="ec-logo">
        <div class="ec-head-text">
            <div class="ec-school">SMK PLUS AL HILAL ARJAWINANGUN</div>
            <div class="ec-title">KARTU PESERTA {{ strtoupper($judulKartu) }}</div>
            <div class="ec-sub">{{ strtoupper($paket->jenis_label . ' ' . $semester) }} &middot; TP {{ $tahunAjaran }}</div>
        </div>
        <div style="width: 40px; flex-shrink: 0;" aria-hidden="true"></div>
    </div>

    <div class="ec-body">
        <table class="ec-info-table">
            <tr>
                <td class="lbl">Nama Peserta</td><td class="sep">:</td>
                <td class="val fw-700">{{ $siswa->name }}</td>
            </tr>
            <tr>
                <td class="lbl">NISN / NIS</td><td class="sep">:</td>
                <td class="val mono">{{ $siswa->nisn ?: '-' }}</td>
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
    </div>

    <div class="ec-footer">
        <div class="ec-note">
            * Bawalah kartu ini selama ujian berlangsung.<br>
            * Kerahasiaan akun menjadi tanggung jawab peserta.
        </div>
        <div class="ec-sign">
            <div>{{ $cfg['kota_surat'] }}, {{ now()->locale('id')->translatedFormat('d M Y') }}</div>
            <div class="fw-600">{{ $labelPanitia }}</div>
            <div class="ec-sign-space"></div>
            <div class="ec-sign-line">{{ $cfg['nama_panitia'] }}</div>
            @if(! empty($cfg['nip_panitia']))
                <div style="font-size: .58rem;">NIP. {{ $cfg['nip_panitia'] }}</div>
            @endif
        </div>
    </div>
</div>
