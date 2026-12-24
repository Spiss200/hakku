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
        Schema::create('escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_case_id')->constrained('dispute_cases')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('stage')->index();
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('recipient_name')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->text('reply_summary')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['dispute_case_id', 'status']);
            $table->index(['status', 'sla_due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('escalations');
    }
};
