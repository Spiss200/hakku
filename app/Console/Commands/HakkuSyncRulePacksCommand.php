<?php

namespace App\Console\Commands;

use App\Services\RulePackService;
use Illuminate\Console\Command;

class HakkuSyncRulePacksCommand extends Command
{
    protected $signature = 'hakku:sync-rulepacks';

    protected $description = 'Sinkronisasi idempoten file JSON rulepacks/*.json ke tabel rule_packs saja (aman untuk produksi)';

    public function handle(RulePackService $service): int
    {
        $count = $service->syncToDatabase();

        $this->info("OK: {$count} paket dasar hukum berhasil disinkronkan ke tabel rule_packs.");
        $this->line('Catatan: perintah ini hanya memperbarui rule_packs dan tidak mengubah kasus, bukti, surat, maupun persetujuan.');

        return self::SUCCESS;
    }
}
