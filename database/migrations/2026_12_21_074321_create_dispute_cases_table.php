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
        Schema::create('dispute_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('case_number')->unique();
            $table->string('title');
            $table->string('category')->nullable()->index();
            $table->string('rule_pack_slug')->nullable()->index();
            $table->string('status')->default('need_evidence')->index();
            $table->string('merchant_name')->nullable();
            $table->unsignedBigInteger('claim_amount')->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->text('summary')->nullable();
            $table->json('facts')->nullable();
            $table->json('citations')->nullable();
            $table->json('tool_log')->nullable();
            $table->text('masked_notes')->nullable();
            $table->string('current_stage')->default('merchant');
            $table->timestamp('deadline_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'deadline_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispute_cases');
    }
};
