<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru;
use App\Http\Controllers\KartuUjianController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SimulasiRoleController;
use App\Http\Controllers\Siswa;
use App\Http\Controllers\SoalController;
use App\Http\Controllers\UjianController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'account'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/superadmin/simulasi-role', [SimulasiRoleController::class, 'switch'])->name('superadmin.simulasi-role');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::view('/tentang', 'tentang')->name('tentang');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'password'])->name('profil.password');

    // Notifikasi perubahan sistem & keamanan (topbar + halaman daftar)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/ringkas', [NotifikasiController::class, 'ringkas'])->name('notifikasi.ringkas');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.baca');

    // ======================= ADMIN (superadmin + guru/tendik admin) =======================
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        // Pengguna (guru, tendik, siswa)
        Route::get('pengguna/template/{jenis}', [Admin\PenggunaController::class, 'template'])->name('pengguna.template');
        Route::get('pengguna/export', [Admin\PenggunaController::class, 'export'])->name('pengguna.export');
        Route::post('pengguna/import', [Admin\PenggunaController::class, 'import'])->name('pengguna.import');
        Route::post('pengguna/generate-password', [Admin\PenggunaController::class, 'generatePasswordMassal'])->name('pengguna.generate-password');
        Route::post('pengguna/reset-password-bulk', [Admin\PenggunaController::class, 'resetPasswordTerpilih'])->name('pengguna.reset-password-bulk');
        Route::delete('pengguna/bulk', [Admin\PenggunaController::class, 'bulkDestroy'])->name('pengguna.bulk-destroy');
        Route::put('pengguna/{pengguna}/reset-password', [Admin\PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password');
        Route::patch('pengguna/{pengguna}/toggle', [Admin\PenggunaController::class, 'toggleAktif'])->name('pengguna.toggle');
        Route::patch('pengguna/{pengguna}/toggle-izin-ujian', [Admin\PenggunaController::class, 'toggleIzinUjian'])->name('pengguna.toggle-izin-ujian');
        Route::resource('pengguna', Admin\PenggunaController::class)->except(['show'])
            ->parameters(['pengguna' => 'pengguna']);

        // Pembatasan Akses Ujian Siswa (Kendala Administrasi)
        Route::get('pembatasan-ujian', [Admin\PembatasanUjianController::class, 'index'])->name('pembatasan-ujian.index');
        Route::post('pembatasan-ujian/bulk', [Admin\PembatasanUjianController::class, 'bulkStatus'])->name('pembatasan-ujian.bulk');
        Route::post('pembatasan-ujian', [Admin\PembatasanUjianController::class, 'store'])->name('pembatasan-ujian.store');
        Route::patch('pembatasan-ujian/{siswa}/status', [Admin\PembatasanUjianController::class, 'setStatus'])->name('pembatasan-ujian.set-status');
        Route::delete('pembatasan-ujian/{pembatasan}', [Admin\PembatasanUjianController::class, 'destroy'])->name('pembatasan-ujian.destroy');

        // Cetak Dokumen Panitia, Kartu Peserta Ujian & Jadwal Ujian
        Route::get('cetak-dokumen', [Admin\CetakDokumenController::class, 'index'])->name('cetak-dokumen.index');
        Route::get('cetak-dokumen/daftar-hadir', [Admin\CetakDokumenController::class, 'daftarHadir'])->name('cetak-dokumen.daftar-hadir');
        Route::get('cetak-dokumen/rekap-kehadiran', [Admin\CetakDokumenController::class, 'rekapKehadiran'])->name('cetak-dokumen.rekap-kehadiran');
        Route::post('cetak-dokumen/rekap-kehadiran', [Admin\CetakDokumenController::class, 'simpanKehadiranAdmin'])->name('cetak-dokumen.simpan-kehadiran');
        Route::get('cetak-dokumen/jadwal-pengawas', [Admin\CetakDokumenController::class, 'jadwalPengawas'])->name('cetak-dokumen.jadwal-pengawas');
        Route::get('cetak-dokumen/daftar-hadir-pengawas', [Admin\CetakDokumenController::class, 'daftarHadirPengawas'])->name('cetak-dokumen.daftar-hadir-pengawas');
        Route::get('kartu-ujian', [KartuUjianController::class, 'index'])->name('kartu-ujian.index');
        Route::get('cetak-jadwal', [Admin\PaketUjianController::class, 'cetakJadwalUmum'])->name('cetak-jadwal.index');

        // Paket Ujian (PTS/PAS/dst): banyak mapel, jadwal, ruang, pengawas
        Route::get('paket-ujian', [Admin\PaketUjianController::class, 'index'])->name('paket-ujian.index');
        Route::post('paket-ujian', [Admin\PaketUjianController::class, 'store'])->name('paket-ujian.store');
        Route::get('paket-ujian/{paket}', [Admin\PaketUjianController::class, 'show'])->name('paket-ujian.show');
        Route::put('paket-ujian/{paket}', [Admin\PaketUjianController::class, 'update'])->name('paket-ujian.update');
        Route::delete('paket-ujian/{paket}', [Admin\PaketUjianController::class, 'destroy'])->name('paket-ujian.destroy');
        Route::delete('paket-ujian/{paket}/ujian/{ujian}', [Admin\PaketUjianController::class, 'detach'])->name('paket-ujian.detach');
        Route::put('paket-ujian/{paket}/jadwal', [Admin\PaketUjianController::class, 'updateJadwal'])->name('paket-ujian.jadwal');
        Route::put('paket-ujian/{paket}/ujian/{ujian}/jadwal', [Admin\PaketUjianController::class, 'updateJadwalSatu'])->name('paket-ujian.jadwal.satu');
        Route::get('paket-ujian/{paket}/cetak-jadwal', [Admin\PaketUjianController::class, 'cetakJadwal'])->name('paket-ujian.cetak-jadwal');

        Route::get('ruang-ujian', [Admin\RuangUjianController::class, 'masuk'])->name('ruang-ujian.index');
        Route::get('paket-ujian/{paket}/ruang', [Admin\RuangUjianController::class, 'index'])->name('paket-ujian.ruang.index');
        Route::post('paket-ujian/{paket}/ruang', [Admin\RuangUjianController::class, 'store'])->name('paket-ujian.ruang.store');
        Route::get('paket-ujian/{paket}/ruang/{ruang}', [Admin\RuangUjianController::class, 'show'])->name('paket-ujian.ruang.show');
        Route::put('paket-ujian/{paket}/ruang/{ruang}', [Admin\RuangUjianController::class, 'update'])->name('paket-ujian.ruang.update');
        Route::delete('paket-ujian/{paket}/ruang/{ruang}', [Admin\RuangUjianController::class, 'destroy'])->name('paket-ujian.ruang.destroy');
        Route::post('paket-ujian/{paket}/ruang/{ruang}/siswa', [Admin\RuangUjianController::class, 'attachSiswa'])->name('paket-ujian.ruang.siswa.attach');
        Route::delete('paket-ujian/{paket}/ruang/{ruang}/siswa', [Admin\RuangUjianController::class, 'detachSiswa'])->name('paket-ujian.ruang.siswa.detach');

        Route::get('paket-ujian/{paket}/pengawas', [Admin\PengawasController::class, 'index'])->name('paket-ujian.pengawas.index');
        Route::post('paket-ujian/{paket}/pengawas', [Admin\PengawasController::class, 'store'])->name('paket-ujian.pengawas.store');

        // Monitoring Ruangan & Log Keamanan
        Route::get('monitoring-ruangan', [Admin\MonitoringRuanganController::class, 'index'])->name('monitoring-ruangan.index');
        Route::get('monitoring-ruangan/data', [Admin\MonitoringRuanganController::class, 'data'])->name('monitoring-ruangan.data');
        Route::get('log-keamanan', [Admin\LogKeamananController::class, 'index'])->name('log-keamanan.index');
        Route::get('log-keamanan/export', [Admin\LogKeamananController::class, 'export'])->name('log-keamanan.export');
        Route::delete('log-keamanan/bersihkan', [Admin\LogKeamananController::class, 'bersihkan'])->name('log-keamanan.bersihkan');

        // Backup & Restore Database
        Route::get('backup-database', [Admin\BackupDatabaseController::class, 'index'])->name('backup-database.index');
        Route::post('backup-database/export', [Admin\BackupDatabaseController::class, 'export'])->name('backup-database.export');
        Route::post('backup-database/import', [Admin\BackupDatabaseController::class, 'import'])->name('backup-database.import');
        Route::get('backup-database/{berkas}/download', [Admin\BackupDatabaseController::class, 'download'])
            ->where('berkas', '[A-Za-z0-9_\-.]+')->name('backup-database.download');
        Route::post('backup-database/{berkas}/restore', [Admin\BackupDatabaseController::class, 'restore'])
            ->where('berkas', '[A-Za-z0-9_\-.]+')->name('backup-database.restore');
        Route::delete('backup-database/{berkas}', [Admin\BackupDatabaseController::class, 'destroy'])
            ->where('berkas', '[A-Za-z0-9_\-.]+')->name('backup-database.destroy');

        // Pengaturan Tahun Ajaran, Semester & Panitia Ujian
        Route::get('pengaturan', [Admin\PengaturanSekolahController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [Admin\PengaturanSekolahController::class, 'update'])->name('pengaturan.update');

        // Jurusan
        Route::get('jurusan/template', [Admin\JurusanController::class, 'template'])->name('jurusan.template');
        Route::get('jurusan/export', [Admin\JurusanController::class, 'export'])->name('jurusan.export');
        Route::post('jurusan/import', [Admin\JurusanController::class, 'import'])->name('jurusan.import');
        Route::resource('jurusan', Admin\JurusanController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['jurusan' => 'jurusan']);

        // Kelas
        Route::get('kelas/template', [Admin\KelasController::class, 'template'])->name('kelas.template');
        Route::get('kelas/export', [Admin\KelasController::class, 'export'])->name('kelas.export');
        Route::post('kelas/import', [Admin\KelasController::class, 'import'])->name('kelas.import');
        Route::delete('kelas/bulk', [Admin\KelasController::class, 'bulkDestroy'])->name('kelas.bulk-destroy');
        Route::resource('kelas', Admin\KelasController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kelas' => 'kelas']);

        // Mata pelajaran
        Route::get('mapel/template', [Admin\MapelController::class, 'template'])->name('mapel.template');
        Route::get('mapel/export', [Admin\MapelController::class, 'export'])->name('mapel.export');
        Route::post('mapel/import', [Admin\MapelController::class, 'import'])->name('mapel.import');
        Route::delete('mapel/bulk', [Admin\MapelController::class, 'bulkDestroy'])->name('mapel.bulk-destroy');
        Route::resource('mapel', Admin\MapelController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['mapel' => 'mapel']);

        // Kelola Eskul (grup peserta lintas kelas)
        Route::post('eskul/{eskul}/siswa', [Admin\EskulController::class, 'attachSiswa'])->name('eskul.siswa.attach');
        Route::delete('eskul/{eskul}/siswa', [Admin\EskulController::class, 'detachSiswa'])->name('eskul.siswa.detach');
        Route::resource('eskul', Admin\EskulController::class)->only(['index', 'store', 'show', 'update', 'destroy'])
            ->parameters(['eskul' => 'eskul']);
    });

    // ======================= PENGAJAR (admin + guru) =======================
    Route::middleware('role:pengajar')->group(function () {
        // Bank soal
        Route::get('soal/template/{tipe}', [SoalController::class, 'template'])->name('soal.template');
        Route::get('soal/export', [SoalController::class, 'export'])->name('soal.export');
        Route::post('soal/import', [SoalController::class, 'import'])->name('soal.import');
        Route::delete('soal/bulk', [SoalController::class, 'bulkDestroy'])->name('soal.bulk-destroy');
        Route::resource('soal', SoalController::class)->except(['show']);

        // Ujian (daftar lengkap + pengaturan jadwal terpadu)
        Route::put('ujian/jadwal-serempak', [UjianController::class, 'updateJadwalSerempak'])->name('ujian.jadwal-serempak.update');
        Route::put('ujian/{ujian}/jadwal-satu', [UjianController::class, 'updateJadwalSatu'])->name('ujian.jadwal-satu.update');
        Route::post('ujian/bulk-status', [UjianController::class, 'bulkStatus'])->name('ujian.bulk-status');
        Route::delete('ujian/bulk', [UjianController::class, 'bulkDestroy'])->name('ujian.bulk-destroy');
        Route::patch('ujian/{ujian}/toggle', [UjianController::class, 'toggle'])->name('ujian.toggle');
        Route::get('ujian/{ujian}/preview', [UjianController::class, 'preview'])->name('ujian.preview');
        Route::get('ujian/{ujian}/soal', [UjianController::class, 'soal'])->name('ujian.soal');
        Route::post('ujian/{ujian}/soal', [UjianController::class, 'attachSoal'])->name('ujian.soal.attach');
        Route::post('ujian/{ujian}/soal/generate', [UjianController::class, 'generateSoal'])->name('ujian.soal.generate');
        Route::post('ujian/{ujian}/soal/baru', [UjianController::class, 'storeSoalBaru'])->name('ujian.soal.baru');
        Route::post('ujian/{ujian}/soal/import', [UjianController::class, 'importSoal'])->name('ujian.soal.import');
        Route::get('ujian/{ujian}/soal/export', [UjianController::class, 'exportSoal'])->name('ujian.soal.export');
        Route::put('ujian/{ujian}/soal/urutan', [UjianController::class, 'updateUrutanSoal'])->name('ujian.soal.urutan');
        Route::put('ujian/{ujian}/soal/gabung-halaman', [UjianController::class, 'gabungHalaman'])->name('ujian.soal.gabung-halaman');
        Route::delete('ujian/{ujian}/soal/{soal}', [UjianController::class, 'detachSoal'])->name('ujian.soal.detach');
        Route::delete('ujian/{ujian}/soal', [UjianController::class, 'detachAll'])->name('ujian.soal.detach-all');
        Route::get('ujian/{ujian}/hasil', [UjianController::class, 'hasil'])->name('ujian.hasil');
        Route::get('ujian/{ujian}/hasil/export', [UjianController::class, 'exportHasil'])->name('ujian.hasil.export');
        Route::get('ujian/{ujian}/peserta/{peserta}', [UjianController::class, 'detailPeserta'])->name('ujian.peserta');
        Route::put('ujian/{ujian}/peserta/{peserta}/skor', [UjianController::class, 'updateSkor'])->name('ujian.peserta.skor');
        Route::post('ujian/{ujian}/peserta-reset-massal', [UjianController::class, 'resetPesertaMassal'])->name('ujian.peserta.reset-massal');
        Route::delete('ujian/{ujian}/peserta/{peserta}', [UjianController::class, 'resetPeserta'])->name('ujian.peserta.reset');
        Route::resource('ujian', UjianController::class)->except(['show']);

        // Histori nilai seluruh ujian
        Route::get('nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::get('nilai/export', [NilaiController::class, 'export'])->name('nilai.export');
    });

    // Berita acara harian (admin: semua ruang; guru: ruang yang diawasi) - otorisasi di controller
    Route::get('paket-ujian/{paket}/berita-acara/{tanggal}', [\App\Http\Controllers\BeritaAcaraController::class, 'cetak'])
        ->name('berita-acara.cetak');

    // ======================= GURU & TENDIK (pengawasan ujian) =======================
    Route::prefix('guru')->name('guru.')->middleware('role:guru,tendik')->group(function () {
        Route::get('pengawasan', [Guru\PengawasanController::class, 'index'])->name('pengawasan.index');
        Route::post('pengawasan/{jadwal}/absen', [Guru\PengawasanController::class, 'absen'])->name('pengawasan.absen');
        Route::post('pengawasan/{jadwal}/berhalangan', [Guru\PengawasanController::class, 'berhalangan'])->name('pengawasan.berhalangan');
        Route::post('pengawasan/{jadwal}/berita-acara', [Guru\PengawasanController::class, 'beritaAcara'])->name('pengawasan.berita-acara');
        Route::post('pengawasan/{jadwal}/kehadiran', [Guru\PengawasanController::class, 'simpanKehadiran'])->name('pengawasan.kehadiran');
        Route::get('pengawasan/{jadwal}/daftar-hadir', [Guru\PengawasanController::class, 'cetakDaftarHadir'])->name('pengawasan.daftar-hadir');

        Route::middleware('role:guru')->group(function () {
            Route::get('mapel', [Guru\MapelSayaController::class, 'index'])->name('mapel.index');
            Route::put('mapel/{mapel}', [Guru\MapelSayaController::class, 'update'])->name('mapel.update');
        });
    });

    // ======================= SISWA =======================
    Route::prefix('siswa')->name('siswa.')->middleware('role:siswa')->group(function () {
        Route::get('mapel', [Siswa\MapelController::class, 'index'])->name('mapel');
        Route::get('ujian', [Siswa\UjianController::class, 'index'])->name('ujian.index');
        Route::get('jadwal', [Siswa\UjianController::class, 'jadwal'])->name('ujian.jadwal');
        Route::get('nilai', [Siswa\NilaiController::class, 'index'])->name('nilai');
        Route::get('kartu-ujian', [KartuUjianController::class, 'siswa'])->name('kartu-ujian');
        Route::get('paket-ujian/{paket}/jadwal', [KartuUjianController::class, 'jadwalSiswa'])->name('paket-ujian.jadwal');

        Route::get('ujian/{ujian}', [Siswa\UjianController::class, 'konfirmasi'])->name('ujian.konfirmasi');
        Route::post('ujian/{ujian}/mulai', [Siswa\UjianController::class, 'mulai'])->name('ujian.mulai');
        Route::get('ujian/{ujian}/kerjakan', [Siswa\UjianController::class, 'kerjakan'])->name('ujian.kerjakan');
        Route::get('ujian/{ujian}/versi', [Siswa\UjianController::class, 'versi'])->name('ujian.versi');
        Route::post('ujian/{ujian}/jawab', [Siswa\UjianController::class, 'jawab'])->name('ujian.jawab');
        Route::post('ujian/{ujian}/pelanggaran', [Siswa\UjianController::class, 'pelanggaran'])->name('ujian.pelanggaran');
        Route::post('ujian/{ujian}/selesai', [Siswa\UjianController::class, 'selesai'])->name('ujian.selesai');
        Route::get('ujian/{ujian}/hasil', [Siswa\UjianController::class, 'hasil'])->name('ujian.hasil');
    });
});
