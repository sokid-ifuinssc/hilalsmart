<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama Fungsi: up (Buat Tabel Pengaturan Sekolah & Kolom Semester Paket Ujian)
     * Algoritma:
     * 1. Membuat tabel key-value `pengaturan_sekolah` untuk menyimpan tahun ajaran, semester aktif, nama & NIP kepala sekolah, serta kota surat.
     * 2. Menambahkan kolom opsional `semester` pada `paket_ujian` bila belum ada.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pengaturan_sekolah')) {
            Schema::create('pengaturan_sekolah', function (Blueprint $table) {
                $table->id();
                $table->string('kunci', 80)->unique();
                $table->text('nilai')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('paket_ujian') && ! Schema::hasColumn('paket_ujian', 'semester')) {
            Schema::table('paket_ujian', function (Blueprint $table) {
                $table->string('semester', 15)->nullable()->after('tahun_ajaran');
            });
        }
    }

    /**
     * Nama Fungsi: down (Rollback Pengaturan Sekolah)
     * Algoritma: Menghapus kolom `semester` dari `paket_ujian` dan menghapus tabel `pengaturan_sekolah`.
     */
    public function down(): void
    {
        if (Schema::hasTable('paket_ujian') && Schema::hasColumn('paket_ujian', 'semester')) {
            Schema::table('paket_ujian', function (Blueprint $table) {
                $table->dropColumn('semester');
            });
        }

        Schema::dropIfExists('pengaturan_sekolah');
    }
};
