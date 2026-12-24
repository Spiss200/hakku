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
        Schema::table('dispute_cases', function (Blueprint $table) {
            $table->foreign('rule_pack_slug')
                ->references('slug')
                ->on('rule_packs')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            $table->dropForeign(['rule_pack_slug']);
        });
    }
};
