<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama Fungsi: up (Migrasi Tabel Keamanan & Notifikasi)
     * Algoritma:
     * 1. Membuat tabel `log_keamanan` untuk mencatat setiap aktivitas, login, akses IP, ISP, lokasi, dan perangkat.
     * 2. Membuat tabel `notifikasi_sistem` untuk menyampaikan pemberitahuan perubahan & peringatan keamanan kepada admin/pengguna.
     */
    public function up(): void
    {
        if (! Schema::hasTable('log_keamanan')) {
            Schema::create('log_keamanan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('username', 100)->nullable();
                $table->string('nama_pengguna', 150)->nullable();
                $table->string('role', 30)->nullable();
                $table->foreignId('impersonator_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 80)->index();
                $table->string('kategori', 40)->index(); // autentikasi, perubahan_data, ujian, pengawasan, keamanan, navigasi
                $table->string('level', 20)->default('info')->index(); // info, peringatan, bahaya
                $table->string('deskripsi', 500);
                $table->string('method', 10)->default('GET');
                $table->string('url', 500);
                $table->string('route_name', 120)->nullable();
                $table->unsignedSmallInteger('status_code')->nullable();
                $table->string('ip_address', 45)->nullable()->index();
                $table->string('isp', 150)->nullable();
                $table->string('as_org', 150)->nullable();
                $table->string('lokasi', 180)->nullable();
                $table->string('negara_kode', 10)->nullable();
                $table->boolean('is_proxy')->default(false);
                $table->string('perangkat', 40)->nullable();
                $table->string('sistem_operasi', 80)->nullable();
                $table->string('browser', 80)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('referer', 500)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('notifikasi_sistem')) {
            Schema::create('notifikasi_sistem', function (Blueprint $table) {
                $table->id();
                $table->string('target_role', 30)->nullable()->index();
                $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('aktor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aktor_nama', 150)->nullable();
                $table->string('judul', 160);
                $table->string('pesan', 500);
                $table->string('tipe', 20)->default('info'); // info, success, warning, danger
                $table->string('kategori', 40)->default('perubahan')->index();
                $table->string('url', 500)->nullable();
                $table->foreignId('log_keamanan_id')->nullable()->constrained('log_keamanan')->nullOnDelete();
                $table->json('dibaca_oleh')->nullable();
                $table->timestamps();

                $table->index(['target_role', 'created_at']);
                $table->index(['target_user_id', 'created_at']);
            });
        }
    }

    /**
     * Nama Fungsi: down (Rollback Tabel Keamanan & Notifikasi)
     * Algoritma: Menghapus tabel anak `notifikasi_sistem` terlebih dahulu baru `log_keamanan`.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi_sistem');
        Schema::dropIfExists('log_keamanan');
    }
};
