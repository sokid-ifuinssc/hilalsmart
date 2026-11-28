<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('eskul')) {
            Schema::create('eskul', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama', 150);
                $table->foreignId('pembina_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('keterangan')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('eskul_siswa')) {
            Schema::create('eskul_siswa', function (Blueprint $table) {
                $table->id();
                $table->foreignId('eskul_id')->constrained('eskul')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['eskul_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('ujian_eskul')) {
            Schema::create('ujian_eskul', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
                $table->foreignId('eskul_id')->constrained('eskul')->cascadeOnDelete();
                $table->unique(['ujian_id', 'eskul_id']);
            });
        }

        if (! Schema::hasTable('ujian_siswa')) {
            Schema::create('ujian_siswa', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unique(['ujian_id', 'user_id']);
            });
        }

        if (Schema::hasTable('mapel') && ! Schema::hasColumn('mapel', 'eskul_id')) {
            Schema::table('mapel', function (Blueprint $table) {
                $table->foreignId('eskul_id')->nullable()->after('jurusan_id')->constrained('eskul')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mapel') && Schema::hasColumn('mapel', 'eskul_id')) {
            Schema::table('mapel', function (Blueprint $table) {
                $table->dropConstrainedForeignId('eskul_id');
            });
        }

        Schema::dropIfExists('ujian_siswa');
        Schema::dropIfExists('ujian_eskul');
        Schema::dropIfExists('eskul_siswa');
        Schema::dropIfExists('eskul');
    }
};
