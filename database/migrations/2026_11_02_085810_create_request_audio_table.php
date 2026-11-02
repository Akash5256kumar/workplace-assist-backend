<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('request_audio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('requests')->cascadeOnDelete();
            $table->string('audio_path')->nullable();
            $table->text('script_text');
            $table->string('audio_language', 16)->default('hinglish');
            $table->string('audio_provider', 32)->nullable();
            $table->string('processing_status', 16);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_audio');
    }
};
