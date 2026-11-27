@extends('layouts.app')

@section('title', 'Pengaturan Sekolah')
@section('page-title', 'Pengaturan Sekolah')
@section('page-subtitle', 'Tahun Ajaran, Semester Ganjil/Genap & Kepala Sekolah')

@push('styles')
    @include('partials.kartu-ujian-styles')
@endpush

@section('content')
    <div class="grid grid-2" style="align-items: start;">
        <div class="card card-accent">
            <div class="card-header">
                <h2><i class="ri-settings-3-line"></i> Tahun Ajaran, Semester &amp; Kepala Sekolah</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.pengaturan.update') }}">
                    @csrf @method('PUT')

                    <div class="form-group">
                        <label class="form-label" for="tahun_ajaran">Tahun Ajaran Aktif <span class="req">*</span></label>
                        <input type="text" id="tahun_ajaran" name="tahun_ajaran" class="form-control @error('tahun_ajaran') is-invalid @enderror"
                               value="{{ old('tahun_ajaran', $pengaturan['tahun_ajaran']) }}" required maxlength="20"
                               placeholder="Contoh: 2026/2027" oninput="perbaruiPratinjauPengaturan()">
                        <div class="form-hint">Otomatis tampil di Kartu Ujian dan Judul Jadwal Ujian.</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Semester Aktif <span class="req">*</span></label>
                        <div class="seg">
                            @foreach($semesterList as $val => $lbl)
                                <label>
                                    <input type="radio" name="semester" value="{{ $val }}"
                                           @checked(old('semester', $pengaturan['semester']) === $val)
                                           onchange="perbaruiPratinjauPengaturan()">
                                    <span>Semester {{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="form-hint">Kartu ujian otomatis menampilkan <strong>PTS Ganjil / PTS Genap</strong> (atau PAS/PAT sesuai paket).</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="kepala_sekolah">Nama Kepala Sekolah (untuk TTD Kartu) <span class="req">*</span></label>
                        <input type="text" id="kepala_sekolah" name="kepala_sekolah" class="form-control @error('kepala_sekolah') is-invalid @enderror"
                               value="{{ old('kepala_sekolah', $pengaturan['kepala_sekolah']) }}" required maxlength="150"
                               placeholder="Contoh: Drs. H. Ahmad Fauzi, M.Pd" oninput="perbaruiPratinjauPengaturan()">
                    </div>

                    <div class="grid grid-2" style="gap:.75rem;">
                        <div class="form-group">
                            <label class="form-label" for="nip_kepala_sekolah">NIP / NUPTK Kepala Sekolah (Opsional)</label>
                            <input type="text" id="nip_kepala_sekolah" name="nip_kepala_sekolah" class="form-control mono"
                                   value="{{ old('nip_kepala_sekolah', $pengaturan['nip_kepala_sekolah']) }}" maxlength="60"
                                   placeholder="Kosongkan jika tidak dicetak" oninput="perbaruiPratinjauPengaturan()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="kota_surat">Kota / Tempat Tanda Tangan <span class="req">*</span></label>
                            <input type="text" id="kota_surat" name="kota_surat" class="form-control"
                                   value="{{ old('kota_surat', $pengaturan['kota_surat']) }}" required maxlength="80"
                                   placeholder="Arjawinangun" oninput="perbaruiPratinjauPengaturan()">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="ri-save-line"></i> Simpan Pengaturan
                    </button>
                </form>
            </div>
        </div>

        <div class="card card-accent-green">
            <div class="card-header">
                <h2><i class="ri-id-card-line"></i> Pratinjau Tampilan Kartu Ujian</h2>
            </div>
            <div class="card-body">
                <div class="exam-card-print" style="max-width: 440px;">
                    <div class="ec-header">
                        <img src="{{ asset('images/logo-smk.png') }}" alt="Logo SMK" class="ec-logo">
                        <div class="ec-head-text">
                            <div class="ec-school">SMK PLUS AL HILAL ARJAWINANGUN</div>
                            <div class="ec-title" id="prevJudul">KARTU PESERTA PTS GANJIL</div>
                            <div class="ec-sub" id="prevSub">PENILAIAN TENGAH SEMESTER GANJIL &middot; TP 2026/2027</div>
                        </div>
                        <div style="width: 40px; flex-shrink: 0;" aria-hidden="true"></div>
                    </div>
                    <div class="ec-body">
                        <table class="ec-info-table">
                            <tr><td class="lbl">Nama Peserta</td><td class="sep">:</td><td class="val fw-700">Contoh Nama Siswa</td></tr>
                            <tr><td class="lbl">NISN / NIS</td><td class="sep">:</td><td class="val mono">0081234567</td></tr>
                            <tr><td class="lbl">Kelas / Jurusan</td><td class="sep">:</td><td class="val">X TKJT (TKJT)</td></tr>
                            <tr><td class="lbl">Ruang / Kursi</td><td class="sep">:</td><td class="val fw-700">Ruang 01 / No. 1</td></tr>
                        </table>
                    </div>
                    <div class="ec-footer">
                        <div class="ec-note">
                            * Bawalah kartu ini selama ujian berlangsung.<br>
                            * Kerahasiaan akun menjadi tanggung jawab peserta.
                        </div>
                        <div class="ec-sign">
                            <div id="prevKota">{{ $pengaturan['kota_surat'] }}, {{ now()->locale('id')->translatedFormat('d M Y') }}</div>
                            <div class="fw-600">Kepala Sekolah</div>
                            <div class="ec-sign-space"></div>
                            <div class="ec-sign-line" id="prevKepsek">{{ $pengaturan['kepala_sekolah'] }}</div>
                            <div style="font-size:.58rem;" id="prevNip">{{ $pengaturan['nip_kepala_sekolah'] ? 'NIP. ' . $pengaturan['nip_kepala_sekolah'] : '' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: perbaruiPratinjauPengaturan
     * Algoritma: Membaca nilai Tahun Ajaran, Semester, Nama Kepala Sekolah, NIP, dan Kota dari input form lalu memperbarui pratinjau kartu ujian secara langsung.
     */
    function perbaruiPratinjauPengaturan() {
        const ta = document.getElementById('tahun_ajaran')?.value.trim() || '2026/2027';
        const sem = document.querySelector('input[name="semester"]:checked')?.value || 'Ganjil';
        const kepsek = document.getElementById('kepala_sekolah')?.value.trim() || 'Kepala SMK Plus Al Hilal';
        const nip = document.getElementById('nip_kepala_sekolah')?.value.trim() || '';
        const kota = document.getElementById('kota_surat')?.value.trim() || 'Arjawinangun';

        document.getElementById('prevJudul').textContent = `KARTU PESERTA PTS ${sem.toUpperCase()}`;
        document.getElementById('prevSub').textContent = `PENILAIAN TENGAH SEMESTER ${sem.toUpperCase()} · TP ${ta}`;
        document.getElementById('prevKepsek').textContent = kepsek;
        document.getElementById('prevNip').textContent = nip ? `NIP. ${nip}` : '';
        document.getElementById('prevKota').textContent = `${kota}, {{ now()->locale('id')->translatedFormat('d M Y') }}`;
    }
    perbaruiPratinjauPengaturan();
</script>
@endpush
