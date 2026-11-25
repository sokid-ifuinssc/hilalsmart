<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'izin_ujian')) {
                $table->boolean('izin_ujian')->default(true)->after('is_active');
            }
            if (! Schema::hasColumn('users', 'alasan_blokir_ujian')) {
                $table->string('alasan_blokir_ujian', 500)->nullable()->after('izin_ujian');
            }
        });

        if (! Schema::hasTable('ujian_pembatasan')) {
            Schema::create('ujian_pembatasan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('jenis_ujian', 30)->nullable();
                $table->foreignId('mapel_id')->nullable()->constrained('mapel')->nullOnDelete();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('alasan', 500)->default('Belum menyelesaikan administrasi ujian.');
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_pembatasan');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'alasan_blokir_ujian')) {
                $table->dropColumn('alasan_blokir_ujian');
            }
            if (Schema::hasColumn('users', 'izin_ujian')) {
                $table->dropColumn('izin_ujian');
            }
        });
    }
};
