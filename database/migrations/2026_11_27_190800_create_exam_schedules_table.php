<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ujian_id');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedBigInteger('break_before_id')->nullable();
            $table->unsignedBigInteger('break_after_id')->nullable();
            $table->timestamps();

            $table->foreign('ujian_id')->references('id')->on('ujians')->onDelete('cascade');
            $table->foreign('break_before_id')->references('id')->on('breaks')->onDelete('set null');
            $table->foreign('break_after_id')->references('id')->on('breaks')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_schedules');
    }
};
