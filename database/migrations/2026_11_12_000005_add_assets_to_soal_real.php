<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            if (!Schema::hasColumn('soal', 'image_path')) {
                $table->string('image_path')->nullable()->after('bobot');
            }
            if (!Schema::hasColumn('soal', 'video_url')) {
                $table->string('video_url')->nullable()->after('image_path');
            }
            if (!Schema::hasColumn('soal', 'passage_id')) {
                $table->foreignId('passage_id')->nullable()->constrained('passages')->nullOnDelete()->after('video_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            if (Schema::hasColumn('soal', 'passage_id')) {
                $table->dropForeign(['passage_id']);
                $table->dropColumn('passage_id');
            }
            if (Schema::hasColumn('soal', 'video_url')) {
                $table->dropColumn('video_url');
            }
            if (Schema::hasColumn('soal', 'image_path')) {
                $table->dropColumn('image_path');
            }
        });
    }
};
?>
