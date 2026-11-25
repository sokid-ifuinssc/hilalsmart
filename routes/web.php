<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru;
use App\Http\Controllers\KartuUjianController;
use App\Http\Controllers\NilaiController;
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
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'password'])->name('profil.password');

    // ======================= ADMIN (superadmin + guru/tendik admin) =======================
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        // Pengguna (guru, tendik, siswa)
        Route::get('pengguna/template/{jenis}', [Admin\PenggunaController::class, 'template'])->name('pengguna.template');
        Route::get('pengguna/export', [Admin\PenggunaController::class, 'export'])->name('pengguna.export');
        Route::post('pengguna/import', [Admin\PenggunaController::class, 'import'])->name('pengguna.import');
        Route::post('pengguna/generate-password', [Admin\PenggunaController::class, 'generatePasswordMassal'])->name('pengguna.generate-password');
        Route::delete('pengguna/bulk', [Admin\PenggunaController::class, 'bulkDestroy'])->name('pengguna.bulk-destroy');
        Route::put('pengguna/{pengguna}/reset-password', [Admin\PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password');
        Route::patch('pengguna/{pengguna}/toggle', [Admin\PenggunaController::class, 'toggleAktif'])->name('pengguna.toggle');
        Route::patch('pengguna/{pengguna}/toggle-izin-ujian', [Admin\PenggunaController::class, 'toggleIzinUjian'])->name('pengguna.toggle-izin-ujian');
        Route::resource('pengguna', Admin\PenggunaController::class)->except(['show'])
            ->parameters(['pengguna' => 'pengguna']);

        // Pembatasan Akses Ujian Siswa (Kendala Administrasi)
        Route::get('pembatasan-ujian', [Admin\PembatasanUjianController::class, 'index'])->name('pembatasan-ujian.index');
        Route::post('pembatasan-ujian', [Admin\PembatasanUjianController::class, 'store'])->name('pembatasan-ujian.store');
        Route::delete('pembatasan-ujian/{pembatasan}', [Admin\PembatasanUjianController::class, 'destroy'])->name('pembatasan-ujian.destroy');

        // Cetak Kartu Peserta Ujian
        Route::get('kartu-ujian', [KartuUjianController::class, 'index'])->name('kartu-ujian.index');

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
    });

    // ======================= PENGAJAR (admin + guru) =======================
    Route::middleware('role:pengajar')->group(function () {
        // Bank soal
        Route::get('soal/template/{tipe}', [SoalController::class, 'template'])->name('soal.template');
        Route::get('soal/export', [SoalController::class, 'export'])->name('soal.export');
        Route::post('soal/import', [SoalController::class, 'import'])->name('soal.import');
        Route::delete('soal/bulk', [SoalController::class, 'bulkDestroy'])->name('soal.bulk-destroy');
        Route::resource('soal', SoalController::class)->except(['show']);

        // Ujian
        Route::get('ujian/jadwal-serempak', [UjianController::class, 'jadwalSerempak'])->name('ujian.jadwal-serempak');
        Route::put('ujian/jadwal-serempak', [UjianController::class, 'updateJadwalSerempak'])->name('ujian.jadwal-serempak.update');
        Route::get('ujian/cetak-jadwal', [UjianController::class, 'cetakJadwal'])->name('ujian.cetak-jadwal');
        Route::patch('ujian/{ujian}/toggle', [UjianController::class, 'toggle'])->name('ujian.toggle');
        Route::get('ujian/{ujian}/preview', [UjianController::class, 'preview'])->name('ujian.preview');
        Route::get('ujian/{ujian}/soal', [UjianController::class, 'soal'])->name('ujian.soal');
        Route::post('ujian/{ujian}/soal', [UjianController::class, 'attachSoal'])->name('ujian.soal.attach');
        Route::post('ujian/{ujian}/soal/generate', [UjianController::class, 'generateSoal'])->name('ujian.soal.generate');
        Route::post('ujian/{ujian}/soal/baru', [UjianController::class, 'storeSoalBaru'])->name('ujian.soal.baru');
        Route::delete('ujian/{ujian}/soal/{soal}', [UjianController::class, 'detachSoal'])->name('ujian.soal.detach');
        Route::delete('ujian/{ujian}/soal', [UjianController::class, 'detachAll'])->name('ujian.soal.detach-all');
        Route::get('ujian/{ujian}/hasil', [UjianController::class, 'hasil'])->name('ujian.hasil');
        Route::get('ujian/{ujian}/hasil/export', [UjianController::class, 'exportHasil'])->name('ujian.hasil.export');
        Route::get('ujian/{ujian}/peserta/{peserta}', [UjianController::class, 'detailPeserta'])->name('ujian.peserta');
        Route::put('ujian/{ujian}/peserta/{peserta}/skor', [UjianController::class, 'updateSkor'])->name('ujian.peserta.skor');
        Route::delete('ujian/{ujian}/peserta/{peserta}', [UjianController::class, 'resetPeserta'])->name('ujian.peserta.reset');
        Route::resource('ujian', UjianController::class)->except(['show']);

        // Histori nilai seluruh ujian
        Route::get('nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::get('nilai/export', [NilaiController::class, 'export'])->name('nilai.export');
    });

    // ======================= GURU =======================
    Route::prefix('guru')->name('guru.')->middleware('role:guru')->group(function () {
        Route::get('mapel', [Guru\MapelSayaController::class, 'index'])->name('mapel.index');
        Route::put('mapel/{mapel}', [Guru\MapelSayaController::class, 'update'])->name('mapel.update');
    });

    // ======================= SISWA =======================
    Route::prefix('siswa')->name('siswa.')->middleware('role:siswa')->group(function () {
        Route::get('mapel', [Siswa\MapelController::class, 'index'])->name('mapel');
        Route::get('ujian', [Siswa\UjianController::class, 'index'])->name('ujian.index');
        Route::get('jadwal', [Siswa\UjianController::class, 'jadwal'])->name('ujian.jadwal');
        Route::get('nilai', [Siswa\NilaiController::class, 'index'])->name('nilai');
        Route::get('kartu-ujian', [KartuUjianController::class, 'siswa'])->name('kartu-ujian');

        Route::get('ujian/{ujian}', [Siswa\UjianController::class, 'konfirmasi'])->name('ujian.konfirmasi');
        Route::post('ujian/{ujian}/mulai', [Siswa\UjianController::class, 'mulai'])->name('ujian.mulai');
        Route::get('ujian/{ujian}/kerjakan', [Siswa\UjianController::class, 'kerjakan'])->name('ujian.kerjakan');
        Route::post('ujian/{ujian}/jawab', [Siswa\UjianController::class, 'jawab'])->name('ujian.jawab');
        Route::post('ujian/{ujian}/pelanggaran', [Siswa\UjianController::class, 'pelanggaran'])->name('ujian.pelanggaran');
        Route::post('ujian/{ujian}/selesai', [Siswa\UjianController::class, 'selesai'])->name('ujian.selesai');
        Route::get('ujian/{ujian}/hasil', [Siswa\UjianController::class, 'hasil'])->name('ujian.hasil');
    });
});
