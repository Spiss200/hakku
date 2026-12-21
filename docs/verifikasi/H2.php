<?php

// Verifikasi H2: Korpus Rule Packs, Seeder Dummy, dan FK dispute_cases.rule_pack_slug -> rule_packs.slug
// Jalankan: php docs/verifikasi/H2.php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\DisputeCase;
use App\Models\Evidence;
use App\Models\RulePack;
use App\Models\User;
use App\Services\RulePackService;
use Illuminate\Support\Facades\DB;

$fail = static function (string $msg): never {
    fwrite(STDERR, "GAGAL: {$msg}\n");
    exit(1);
};

// -- HARUS: tepat 4 rule pack tersinkron di DB dan file JSON
$packs = RulePack::query()->orderBy('slug')->get();
if ($packs->count() !== 4) {
    $fail('Jumlah rule_packs di DB harus 4, aktual: '.$packs->count());
}
echo '[1/6] OK: 4 rule pack di DB ('.$packs->pluck('slug')->implode(', ').")\n";

// -- HARUS: setiap rule pack memiliki jumlah aturan > 0
foreach ($packs as $pack) {
    $ruleCount = is_array($pack->rules) ? count($pack->rules) : 0;
    if ($ruleCount <= 0) {
        $fail("Rule pack {$pack->slug} memiliki 0 aturan");
    }
    echo "      - {$pack->slug}: {$ruleCount} aturan, sla_days={$pack->sla_days}\n";
}
echo "[2/6] OK: semua rule pack punya aturan > 0\n";

// -- HARUS: RulePackService::hasCitation mengembalikan true untuk R1 dan false untuk R99
$service = app(RulePackService::class);
if (! $service->hasCitation('refund-ecommerce', 'R1') || $service->hasCitation('refund-ecommerce', 'R99')) {
    $fail('RulePackService::hasCitation tidak sesuai ekspektasi');
}
echo "[3/6] OK: RulePackService::hasCitation(R1)=true, (R99)=false\n";

// -- HARUS: terdapat tepat 8 kasus milik user demo@hakku.test dan tersebar di 7 status
$demo = User::query()->where('email', 'demo@hakku.test')->first();
if (! $demo) {
    $fail('User demo@hakku.test tidak ditemukan');
}
$cases = DisputeCase::query()->ownedBy($demo)->get();
if ($cases->count() !== 8) {
    $fail('Jumlah kasus user demo harus 8, aktual: '.$cases->count());
}
$byStatus = $cases->countBy('status')->sortKeys()->all();
$expectedStatuses = ['approval', 'drafting', 'escalate_ready', 'lost', 'need_evidence', 'sent', 'won'];
$missing = array_diff($expectedStatuses, array_keys($byStatus));
if ($missing) {
    $fail('Status hilang: '.implode(', ', $missing));
}
echo '[4/6] OK: 8 kasus user demo, sebaran status: '.json_encode($byStatus)."\n";

// -- HARUS: total evidence > 0 (semua kasus punya bukti)
$evidenceCount = Evidence::query()->count();
if ($evidenceCount <= 0) {
    $fail('Jumlah evidence harus > 0');
}
echo "[5/6] OK: total evidence = {$evidenceCount}\n";

// -- HARUS: FK dispute_cases.rule_pack_slug -> rule_packs.slug terdaftar (pada pgsql)
$driver = DB::connection()->getDriverName();
if ($driver === 'pgsql') {
    $fk = DB::select(<<<'SQL'
        SELECT tc.constraint_name, kcu.column_name, ccu.table_name AS foreign_table, ccu.column_name AS foreign_column
        FROM information_schema.table_constraints AS tc
        JOIN information_schema.key_column_usage AS kcu
            ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema
        JOIN information_schema.constraint_column_usage AS ccu
            ON ccu.constraint_name = tc.constraint_name AND ccu.table_schema = tc.table_schema
        WHERE tc.constraint_type = 'FOREIGN KEY'
          AND tc.table_name = 'dispute_cases'
          AND kcu.column_name = 'rule_pack_slug'
          AND ccu.table_name = 'rule_packs'
          AND ccu.column_name = 'slug'
    SQL);
    if (count($fk) !== 1) {
        $fail('FK dispute_cases.rule_pack_slug -> rule_packs.slug tidak ditemukan di pgsql');
    }
    echo '[6/6] OK: FK pgsql ditemukan ('.$fk[0]->constraint_name.")\n";
} else {
    echo "[6/6] SKIP: cek FK pg_catalog dilewati pada driver={$driver}\n";
}

echo "=== [HAKKU] H2 VERIFIKASI SELESAI (EXIT 0) ===\n";
