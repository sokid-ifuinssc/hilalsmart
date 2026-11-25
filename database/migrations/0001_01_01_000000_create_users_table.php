<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jurusan & kelas dibuat lebih dulu karena direferensikan oleh users
        Schema::create('jurusan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();            // contoh: X TKJ 1
            $table->string('tingkat', 5)->index();           // X / XI / XII
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete();
            $table->string('tahun_ajaran', 20)->nullable();  // contoh: 2026/2027
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();        // NIS (siswa), NIP/NUPTK (guru/tendik), atau username
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->char('jenis_kelamin', 1)->nullable();    // L / P
            $table->enum('role', ['superadmin', 'guru', 'tendik', 'siswa'])->default('siswa')->index();
            $table->boolean('is_admin')->default(false);     // guru/tendik yang ditunjuk sebagai admin
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('password');
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('jurusan');
    }
};
