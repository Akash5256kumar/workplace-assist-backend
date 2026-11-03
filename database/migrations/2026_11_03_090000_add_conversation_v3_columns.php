<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Conversation v3: translations into the recipient's language, updates the
     * assistant must acknowledge, and who completed a request.
     */
    public function up(): void
    {
        Schema::table('request_messages', function (Blueprint $table) {
            $table->string('translation_language', 8)->nullable()->after('translated_text');
            $table->boolean('needs_ack')->default(false)->after('processing_error');
            $table->timestamp('acknowledged_at')->nullable()->after('needs_ack');
        });

        Schema::table('requests', function (Blueprint $table) {
            $table->text('instructions_translation')->nullable()->after('additional_note');
            $table->string('instructions_translation_language', 8)->nullable()->after('instructions_translation');
            $table->foreignId('completed_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_by');
            $table->dropColumn(['instructions_translation', 'instructions_translation_language']);
        });

        Schema::table('request_messages', function (Blueprint $table) {
            $table->dropColumn(['translation_language', 'needs_ack', 'acknowledged_at']);
        });
    }
};
