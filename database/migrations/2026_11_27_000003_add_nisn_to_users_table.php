<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama Fungsi: up (Tambah Kolom NISN / NIS Siswa)
     * Algoritma: Menambahkan kolom `nisn` (nullable, terindeks) tepat setelah kolom `username` pada tabel `users`.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'nisn')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nisn', 50)->nullable()->index()->after('username');
            });
        }
    }

    /**
     * Nama Fungsi: down (Rollback Kolom NISN / NIS Siswa)
     * Algoritma: Menghapus kolom `nisn` apabila tersedia di tabel `users`.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'nisn')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('nisn');
            });
        }
    }
};
