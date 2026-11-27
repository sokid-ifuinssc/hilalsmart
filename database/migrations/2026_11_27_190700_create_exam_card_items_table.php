<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_card_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_card_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('seat_number')->nullable();
            $table->timestamps();

            $table->foreign('exam_card_id')->references('id')->on('exam_cards')->onDelete('cascade');
            $table->foreign('mapel_id')->references('id')->on('mapels')->onDelete('cascade');
            $table->foreign('room_id')->references('id')->on('rooms')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_card_items');
    }
};
