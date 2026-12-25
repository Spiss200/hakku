<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom additive approvals.source ('human' | 'sample') untuk memisahkan
     * persetujuan manusia asli dari fixture data contoh.
     */
    public function up(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->enum('source', ['human', 'sample'])
                ->default('human')
                ->after('decision')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};
