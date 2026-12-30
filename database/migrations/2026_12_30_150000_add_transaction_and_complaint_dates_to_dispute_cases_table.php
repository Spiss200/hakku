<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahan additive H20.2: simpan tanggal transaksi dan tanggal pengaduan
     * agar rujukan UU 8/1999 Pasal 19 ayat (3) (7 hari sejak tanggal transaksi)
     * tidak tertukar dengan tanggal pengaduan.
     */
    public function up(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            if (! Schema::hasColumn('dispute_cases', 'transaction_date')) {
                $table->date('transaction_date')->nullable()->after('claim_amount');
            }
            if (! Schema::hasColumn('dispute_cases', 'complaint_date')) {
                $table->date('complaint_date')->nullable()->after('transaction_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['transaction_date', 'complaint_date'],
                fn (string $c): bool => Schema::hasColumn('dispute_cases', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
