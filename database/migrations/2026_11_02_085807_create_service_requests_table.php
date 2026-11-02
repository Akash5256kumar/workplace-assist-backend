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
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 32)->unique();
            $table->foreignId('employee_id')->constrained('users');
            $table->foreignId('assistant_id')->constrained('users');
            $table->foreignId('category_id')->constrained('request_categories');
            $table->foreignId('location_id')->nullable()->constrained('employee_locations')->nullOnDelete();
            $table->json('employee_snapshot');
            $table->text('additional_note')->nullable();
            $table->string('status', 16)->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('decline_reason', 32)->nullable();
            $table->text('decline_note')->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamp('assistant_notified_at')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'idempotency_key']);
            $table->index(['assistant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};
