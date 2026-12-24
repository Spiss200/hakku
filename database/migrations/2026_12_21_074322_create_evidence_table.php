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
        Schema::create('evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_case_id')->constrained('dispute_cases')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind')->index();
            $table->string('title');
            $table->string('original_filename')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('file_path')->nullable();
            $table->text('raw_text')->nullable();
            $table->text('masked_text')->nullable();
            $table->json('facts')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->index(['dispute_case_id', 'kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evidence');
    }
};
