<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kehadiran_ujian')) {
            Schema::create('kehadiran_ujian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('paket_ujian_id')->nullable()->constrained('paket_ujian')->nullOnDelete();
                $table->foreignId('ruang_ujian_id')->nullable()->constrained('ruang_ujian')->nullOnDelete();
                $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('tanggal');
                $table->string('status', 20)->default('hadir');
                $table->string('catatan', 255)->nullable();
                $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['ujian_id', 'user_id']);
                $table->index(['paket_ujian_id', 'tanggal']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kehadiran_ujian');
    }
};
