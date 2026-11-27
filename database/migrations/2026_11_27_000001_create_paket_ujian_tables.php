<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paket Ujian = satu kegiatan ujian (mis. PTS Ganjil 2026/2027) yang berisi banyak mapel.
        Schema::create('paket_ujian', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jenis', 30)->index();
            $table->string('tahun_ajaran', 20)->nullable();
            $table->json('istirahat')->nullable(); // [{label, mulai: "HH:MM", selesai: "HH:MM"}]
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('ujian', function (Blueprint $table) {
            $table->foreignId('paket_ujian_id')->nullable()->after('mapel_id')
                ->constrained('paket_ujian')->nullOnDelete();
        });

        Schema::create('ruang_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_ujian_id')->constrained('paket_ujian')->cascadeOnDelete();
            $table->string('nama', 60);
            $table->unsignedSmallInteger('kapasitas')->default(0);
            $table->timestamps();

            $table->unique(['paket_ujian_id', 'nama']);
        });

        // Satu siswa hanya boleh berada di satu ruang dalam satu paket ujian.
        Schema::create('ruang_ujian_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruang_ujian_id')->constrained('ruang_ujian')->cascadeOnDelete();
            $table->foreignId('paket_ujian_id')->constrained('paket_ujian')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('no_kursi')->nullable();
            $table->timestamps();

            $table->unique(['paket_ujian_id', 'user_id']);
        });

        // Pengawas per ruang per hari. Satu ruang = satu pengawas/hari; satu pengawas = satu ruang/hari.
        Schema::create('pengawas_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_ujian_id')->constrained('paket_ujian')->cascadeOnDelete();
            $table->foreignId('ruang_ujian_id')->constrained('ruang_ujian')->cascadeOnDelete();
            $table->date('tanggal');
            $table->foreignId('pengawas_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pengawas_semula_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('belum'); // belum | hadir | tidak_hadir
            $table->dateTime('absen_at')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamps();

            $table->unique(['ruang_ujian_id', 'tanggal']);
            $table->unique(['paket_ujian_id', 'tanggal', 'pengawas_id']);
        });

        Schema::create('berita_acara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_ujian_id')->constrained('paket_ujian')->cascadeOnDelete();
            $table->foreignId('ruang_ujian_id')->constrained('ruang_ujian')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('jumlah_tidak_hadir')->default(0);
            $table->text('nama_tidak_hadir')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ruang_ujian_id', 'tanggal']);
        });

        // Backfill: ujian lama dikelompokkan menjadi satu paket per jenis agar langsung tampil.
        $jenisList = DB::table('ujian')->whereNull('paket_ujian_id')->distinct()->pluck('jenis');
        foreach ($jenisList as $jenis) {
            $paketId = DB::table('paket_ujian')->insertGetId([
                'nama' => $jenis . ' ' . date('Y') . '/' . (date('Y') + 1),
                'jenis' => $jenis,
                'tahun_ajaran' => date('Y') . '/' . (date('Y') + 1),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('ujian')->where('jenis', $jenis)->whereNull('paket_ujian_id')
                ->update(['paket_ujian_id' => $paketId]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_acara');
        Schema::dropIfExists('pengawas_jadwal');
        Schema::dropIfExists('ruang_ujian_siswa');
        Schema::dropIfExists('ruang_ujian');
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paket_ujian_id');
        });
        Schema::dropIfExists('paket_ujian');
    }
};
