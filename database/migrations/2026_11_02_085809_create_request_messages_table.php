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
        Schema::create('request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users');
            $table->string('sender_role', 32);
            $table->string('kind', 16);
            $table->text('text')->nullable();
            $table->string('quick_reply_key', 64)->nullable();
            $table->json('quick_reply_text')->nullable();
            $table->string('audio_path')->nullable();
            $table->unsignedInteger('audio_duration_ms')->nullable();
            $table->text('transcription')->nullable();
            $table->text('translated_text')->nullable();
            $table->string('source_language', 8)->nullable();
            $table->string('processing_status', 16);
            $table->text('processing_error')->nullable();
            $table->timestamp('recipient_notified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_messages');
    }
};
