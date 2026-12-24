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
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_case_id')->constrained('dispute_cases')->cascadeOnDelete();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel')->index();
            $table->string('recipient_name')->nullable();
            $table->unsignedInteger('complaint_version')->default(1);
            $table->string('subject');
            $table->text('body_summary');
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->timestamp('sent_at')->index();
            $table->string('reply_status')->default('waiting')->index();
            $table->timestamp('replied_at')->nullable();
            $table->text('reply_note')->nullable();
            $table->boolean('is_simulated')->default(true);
            $table->unsignedBigInteger('recovered_amount')->nullable();
            $table->timestamps();

            $table->unique(['dispute_case_id', 'complaint_id', 'channel'], 'outbox_unique_case_complaint_channel');
            $table->index(['user_id', 'channel']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
    }
};
