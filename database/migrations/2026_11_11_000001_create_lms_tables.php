<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            // null = mapel umum (semua jurusan)
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        // Penugasan guru pengampu mapel
        Schema::create('mapel_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['mapel_id', 'user_id']);
        });

        // Bank soal: milik mapel, dapat dipakai di banyak ujian
        Schema::create('soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('tipe', ['pg', 'essay'])->index();
            $table->text('pertanyaan');
            $table->text('opsi_a')->nullable();
            $table->text('opsi_b')->nullable();
            $table->text('opsi_c')->nullable();
            $table->text('opsi_d')->nullable();
            $table->text('opsi_e')->nullable();
            $table->char('kunci', 1)->nullable();          // A-E untuk PG
            $table->text('kata_kunci')->nullable();         // dipisah koma untuk essay
            $table->unsignedSmallInteger('bobot')->default(1);
            $table->timestamps();
        });

        Schema::create('ujian', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('judul');
            $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis', 30)->index();           // UH, PTS, PAS, Tryout, Remedial, Lainnya
            $table->unsignedSmallInteger('durasi')->default(60); // menit
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai');
            $table->unsignedTinyInteger('kkm')->default(75);
            $table->boolean('is_active')->default(false);
            $table->boolean('acak_soal')->default(true);
            $table->boolean('acak_opsi')->default(false);
            $table->boolean('tampilkan_nilai')->default(true);
            $table->unsignedTinyInteger('max_pelanggaran')->default(3);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('ujian_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->unique(['ujian_id', 'kelas_id']);
        });

        Schema::create('ujian_soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->unique(['ujian_id', 'soal_id']);
        });

        Schema::create('ujian_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('mulai_at');
            $table->dateTime('batas_at');
            $table->dateTime('selesai_at')->nullable();
            $table->enum('status', ['berlangsung', 'selesai'])->default('berlangsung');
            $table->unsignedTinyInteger('pelanggaran')->default(0);
            $table->json('urutan_soal')->nullable();
            $table->decimal('nilai', 6, 2)->nullable();
            $table->string('catatan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->unique(['ujian_id', 'user_id']);
        });

        Schema::create('jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_peserta_id')->constrained('ujian_peserta')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->text('jawaban')->nullable();
            $table->boolean('is_benar')->nullable();
            $table->decimal('persen_kunci', 5, 2)->nullable(); // % kata kunci essay yang cocok
            $table->decimal('skor', 8, 2)->default(0);
            $table->boolean('skor_manual')->default(false);
            $table->timestamps();
            $table->unique(['ujian_peserta_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban');
        Schema::dropIfExists('ujian_peserta');
        Schema::dropIfExists('ujian_soal');
        Schema::dropIfExists('ujian_kelas');
        Schema::dropIfExists('ujian');
        Schema::dropIfExists('soal');
        Schema::dropIfExists('mapel_guru');
        Schema::dropIfExists('mapel');
    }
};

