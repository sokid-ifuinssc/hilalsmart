<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mapel_jurusan')) {
            Schema::create('mapel_jurusan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
                $table->foreignId('jurusan_id')->constrained('jurusan')->cascadeOnDelete();
                $table->unique(['mapel_id', 'jurusan_id']);
            });
        }

        if (! Schema::hasTable('mapel_kelas')) {
            Schema::create('mapel_kelas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->unique(['mapel_id', 'kelas_id']);
            });
        }

        // Salin jurusan_id lama di tabel mapel ke pivot mapel_jurusan agar kompatibel
        $rows = DB::table('mapel')->whereNotNull('jurusan_id')->get(['id', 'jurusan_id']);
        foreach ($rows as $r) {
            DB::table('mapel_jurusan')->insertOrIgnore([
                'mapel_id' => $r->id,
                'jurusan_id' => $r->jurusan_id,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel_kelas');
        Schema::dropIfExists('mapel_jurusan');
    }
};

