<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'password_plain')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('password_plain', 100)->nullable()->after('password');
            });
        }

        // Backfill password_plain untuk akun yang belum memiliki catatan password_plain
        DB::table('users')
            ->whereNull('password_plain')
            ->where('role', '!=', 'superadmin')
            ->update(['password_plain' => DB::raw('username')]);

        // Siswa tidak diizinkan mengubah password sendiri, sehingga tidak boleh dipaksa ganti password
        DB::table('users')
            ->where('role', 'siswa')
            ->where('must_change_password', true)
            ->update(['must_change_password' => false]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'password_plain')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_plain');
            });
        }
    }
};

