<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\LlmProvider;
use App\Services\AI\LlmResult;
use App\Services\AI\ThinkingGuard;
use App\Services\RulePackService;

class FallbackDriver implements LlmProvider
{
    public function __construct(
        private RulePackService $rulePackService,
    ) {}

    public function name(): string
    {
        return 'fallback';
    }

    public function supportsTools(): bool
    {
        return false;
    }

    /**
     * Deterministik tanpa jaringan. Selalu menghasilkan content sah (dan JSON sah bila opts.json=true).
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $opts
     */
    public function chat(array $messages, array $opts = []): LlmResult
    {
        $startedAt = hrtime(true);
        $guardedMessages = ThinkingGuard::ensureNoThinkSuffix($messages);
        $combinedText = $this->extractUserText($guardedMessages);
        $pack = $this->detectRulePack($combinedText);

        $rules = array_slice($pack['rules'] ?? [], 0, 2);
        $citations = array_map(
            static fn (array $rule): array => [
                'rule_id' => (string) ($rule['id'] ?? 'R1'),
                'ref' => (string) ($rule['ref'] ?? 'UU 8/1999'),
                'text' => (string) ($rule['text'] ?? ''),
            ],
            $rules
        );

        $ruleSummary = implode(' ', array_map(
            static fn (array $c): string => "[{$c['rule_id']}] {$c['ref']}: {$c['text']}",
            $citations
        ));

        $firstStage = $pack['escalation_ladder'][0] ?? ['channel' => 'merchant', 'sla_days' => 7];
        $slaDays = (int) ($firstStage['sla_days'] ?? 7);
        $packName = (string) ($pack['name'] ?? 'Perlindungan Konsumen');

        if (! empty($opts['json'])) {
            $content = json_encode([
                'mode' => 'fallback',
                'rule_pack_slug' => $pack['slug'] ?? 'refund-ecommerce',
                'subject' => "Pengaduan Konsumen — {$packName}",
                'body' => "Dengan hormat, melalui surat ini saya menyampaikan pengaduan terkait {$packName}. {$ruleSummary} Mohon tindak lanjut dalam {$slaDays} hari kalender sejak pengaduan ini diterima.",
                'citations' => array_map(
                    static fn (array $c): array => [
                        'rule_id' => $c['rule_id'],
                        'ref' => $c['ref'],
                    ],
                    $citations
                ),
                'sla_days' => $slaDays,
                'summary' => "Draf deterministik fallback berbasis korpus {$packName} (tanpa jaringan).",
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        } elseif ($this->isPingPrompt($combinedText)) {
            $content = 'OK';
        } else {
            $content = implode("\n\n", array_filter([
                "Dengan hormat,",
                "Melalui surat ini saya menyampaikan pengaduan konsumen terkait kategori {$packName}.",
                $ruleSummary !== '' ? "Dasar rujukan (ringkasan korpus internal HAKKU): {$ruleSummary}" : null,
                "Mohon tanggapan dan penyelesaian dalam batas waktu {$slaDays} hari kalender sesuai tahapan penanganan.",
                "Hormat saya,\n[Nama Konsumen]\n(Draf deterministik mode fallback — tinjau dan setujui sebelum dikirim.)",
            ]));
        }

        $stripped = ThinkingGuard::extractAndStrip($content);
        $latencyMs = max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000));

        return new LlmResult(
            content: $stripped['content'],
            thinking: $stripped['thinking'],
            toolCalls: [],
            provider: $this->name(),
            model: 'deterministic-template',
            latencyMs: $latencyMs,
            promptTokens: 0,
            evalTokens: 0,
            raw: [
                'deterministic' => true,
                'rule_pack_slug' => $pack['slug'] ?? null,
                'network_used' => false,
            ],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     */
    private function extractUserText(array $messages): string
    {
        $parts = [];
        foreach ($messages as $message) {
            if (($message['role'] ?? null) === 'user') {
                $parts[] = (string) ($message['content'] ?? '');
            }
        }

        return trim(implode("\n", $parts));
    }

    private function isPingPrompt(string $text): bool
    {
        return (bool) preg_match('/\bbalas\s*:\s*ok\b/i', $text);
    }

    /**
     * @return array<string, mixed>
     */
    private function detectRulePack(string $text): array
    {
        $lower = mb_strtolower($text);

        foreach ($this->rulePackService->all() as $slug => $pack) {
            if (str_contains($lower, $slug) || str_contains($lower, mb_strtolower((string) ($pack['category'] ?? '')))) {
                return $pack;
            }
        }

        $keywords = [
            'transaksi-gagal-terdebet' => ['qris', 'terdebet', 'debet', 'transfer gagal', 'saldo terpotong', 'bank'],
            'langganan-auto-renew' => ['auto-renew', 'auto renew', 'langganan', 'subscription', 'perpanjangan otomatis'],
            'garansi-ditolak' => ['garansi', 'warranty', 'klaim servis', 'purna jual'],
            'refund-ecommerce' => ['refund', 'e-commerce', 'ecommerce', 'marketplace', 'barang rusak', 'pesanan'],
        ];

        foreach ($keywords as $slug => $terms) {
            foreach ($terms as $term) {
                if (str_contains($lower, $term)) {
                    $found = $this->rulePackService->find($slug);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        return $this->rulePackService->find('refund-ecommerce') ?? [];
    }
}
