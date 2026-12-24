<?php

namespace App\Agents\Tools;

use App\Models\DisputeCase;
use App\Services\RulePackService;

class ClassifyDisputeTool implements AgentTool
{
    public function __construct(
        private RulePackService $rulePackService,
    ) {}

    public function name(): string
    {
        return 'classify_dispute';
    }

    public function description(): string
    {
        return 'Mengklasifikasikan kasus ke salah satu korpus aturan resmi yang tersedia di RulePackService.';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];

        // Jika slug sudah valid di korpus, pertahankan.
        if (! empty($case->rule_pack_slug) && ($existing = $this->rulePackService->find($case->rule_pack_slug)) !== null) {
            return [
                'ok' => true,
                'rule_pack_slug' => $existing['slug'],
                'category' => $existing['category'],
                'confidence' => 1.0,
                'provider' => 'internal',
                'summary' => "Klasifikasi terkonfirmasi: {$existing['slug']} ({$existing['category']})",
            ];
        }

        $haystack = mb_strtolower(implode(' ', array_filter([
            $case->title,
            $case->summary,
            $case->category,
            json_encode($case->facts ?? [], JSON_UNESCAPED_UNICODE),
        ])));

        $keywords = [
            'transaksi-gagal-terdebet' => ['qris', 'terdebet', 'debet', 'transfer gagal', 'saldo terpotong', 'bank'],
            'langganan-auto-renew' => ['auto-renew', 'auto renew', 'langganan', 'subscription', 'perpanjangan otomatis'],
            'garansi-ditolak' => ['garansi', 'warranty', 'klaim servis', 'purna jual', 'kompresor'],
            'refund-ecommerce' => ['refund', 'e-commerce', 'ecommerce', 'marketplace', 'barang rusak', 'pesanan', 'retur'],
        ];

        $bestSlug = 'refund-ecommerce';
        $bestScore = 0;

        foreach ($keywords as $slug => $terms) {
            $score = 0;
            foreach ($terms as $term) {
                if (str_contains($haystack, $term)) {
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestSlug = $slug;
            }
        }

        $pack = $this->rulePackService->find($bestSlug);
        $category = (string) ($pack['category'] ?? 'refund_ecommerce');
        $confidence = $bestScore > 0 ? min(0.95, 0.55 + ($bestScore * 0.15)) : 0.45;

        return [
            'ok' => $pack !== null,
            'rule_pack_slug' => $bestSlug,
            'category' => $category,
            'confidence' => round($confidence, 2),
            'provider' => 'internal',
            'summary' => "Terklasifikasi sebagai {$bestSlug} (skor kata kunci: {$bestScore})",
        ];
    }
}
