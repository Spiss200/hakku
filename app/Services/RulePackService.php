<?php

namespace App\Services;

use App\Models\RulePack;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use RuntimeException;

class RulePackService
{
    private const CACHE_KEY = 'hakku.rule_packs.all';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $memoryCache = null;

    public function __construct(
        private ?string $directory = null,
    ) {
        $this->directory = $directory ?? base_path('rulepacks');
    }

    /**
     * Ambil seluruh rule pack dari file JSON (di-cache).
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        if ($this->memoryCache !== null) {
            return $this->memoryCache;
        }

        try {
            $packs = Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->loadFromFiles());
        } catch (\Throwable) {
            // Jika cache store (mis. database) sedang tidak terjangkau, tetap baca langsung dari JSON lokal.
            $packs = $this->loadFromFiles();
        }

        return $this->memoryCache = is_array($packs) ? $packs : $this->loadFromFiles();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadFromFiles(): array
    {
        if (! File::isDirectory($this->directory)) {
            return [];
        }

        $packs = [];
        $files = File::glob($this->directory.DIRECTORY_SEPARATOR.'*.json') ?: [];
        sort($files);

        foreach ($files as $file) {
            $decoded = json_decode((string) File::get($file), true);
            if (! is_array($decoded) || empty($decoded['slug'])) {
                throw new RuntimeException("Format rule pack tidak valid: {$file}");
            }

            $packs[(string) $decoded['slug']] = $decoded;
            $this->validatePack($decoded, $file);
        }

        return $packs;
    }

    /**
     * Validasi provenans aturan H20.1 & H20.3:
     * - Setiap aturan wajib memiliki article, accessed_at, is_verbatim (bool), dan minimal satu sumber valid.
     * - Kutipan utuh (is_verbatim=true) wajib memiliki TIGA URL sumber resmi (primary, check_1, check_2).
     * - Sumber PDF yang memakai deep_link ber-fragment (#...) wajib menyertakan page_hint numerik >= 1.
     *
     * @param  array<string, mixed>  $pack
     */
    public function validatePack(array $pack, string $sourceLabel = 'rule_pack'): void
    {
        foreach ($pack['rules'] ?? [] as $rule) {
            if (! is_array($rule)) {
                throw new RuntimeException("Aturan tidak valid pada {$sourceLabel}.");
            }
            $this->validateRuleProvenance($rule, (string) ($pack['slug'] ?? $sourceLabel));
        }
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public function validateRuleProvenance(array $rule, string $packSlug = 'unknown'): void
    {
        $id = (string) ($rule['id'] ?? '?');
        $prefix = "Provenans tidak valid pada {$packSlug} [{$id}]:";

        if (trim((string) ($rule['article'] ?? '')) === '') {
            throw new RuntimeException("{$prefix} field 'article' wajib diisi.");
        }

        if (trim((string) ($rule['accessed_at'] ?? '')) === '') {
            throw new RuntimeException("{$prefix} field 'accessed_at' wajib diisi.");
        }

        if (! array_key_exists('is_verbatim', $rule) || ! is_bool($rule['is_verbatim'])) {
            throw new RuntimeException("{$prefix} field 'is_verbatim' wajib berupa boolean.");
        }

        $sourceKeys = ['source_primary', 'source_check_1', 'source_check_2'];
        $validUrls = 0;

        foreach ($sourceKeys as $key) {
            $src = $rule[$key] ?? null;
            if (! is_array($src)) {
                continue;
            }

            $url = trim((string) ($src['url'] ?? ''));
            if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                throw new RuntimeException("{$prefix} URL pada '{$key}' kosong atau tidak valid.");
            }

            $docType = (string) ($src['doc_type'] ?? '');
            if (! in_array($docType, ['html', 'pdf'], true)) {
                throw new RuntimeException("{$prefix} doc_type pada '{$key}' harus 'html' atau 'pdf'.");
            }

            $deepLink = trim((string) ($src['deep_link'] ?? ''));
            $pageHint = $src['page_hint'] ?? null;

            if ($docType === 'pdf' && $deepLink !== '' && $deepLink !== $url && str_contains($deepLink, '#')) {
                if (! is_int($pageHint) || $pageHint < 1) {
                    throw new RuntimeException("{$prefix} deep_link PDF ber-fragment pada '{$key}' wajib menyertakan page_hint >= 1.");
                }
            }

            if (! array_key_exists('link_verified', $src) || ! is_bool($src['link_verified'])) {
                throw new RuntimeException("{$prefix} field 'link_verified' pada '{$key}' wajib berupa boolean.");
            }

            $validUrls++;
        }

        if ($validUrls === 0) {
            throw new RuntimeException("{$prefix} wajib memiliki minimal satu sumber resmi.");
        }

        if ($rule['is_verbatim'] === true && $validUrls < 3) {
            throw new RuntimeException("{$prefix} aturan is_verbatim=true wajib memiliki 3 URL sumber resmi (ditemukan {$validUrls}).");
        }
    }

    /**
     * Format label SLA dengan satuan eksplisit (hari kerja vs hari kalender).
     *
     * @param  array<string, mixed>  $step
     */
    public static function formatSlaStep(array $step): string
    {
        $days = (int) ($step['sla_days'] ?? 7);
        $unit = (($step['sla_unit'] ?? 'calendar') === 'business') ? 'hari kerja' : 'hari kalender';

        return "{$days} {$unit}";
    }

    /**
     * Cari rule pack berdasarkan slug.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * Cari rule pack pertama yang cocok dengan kategori kasus.
     *
     * @return array<string, mixed>|null
     */
    public function forCategory(string $category): ?array
    {
        foreach ($this->all() as $pack) {
            if (($pack['category'] ?? null) === $category) {
                return $pack;
            }
        }

        return null;
    }

    /**
     * Sinkronisasi file JSON rulepacks ke tabel rule_packs (idempoten).
     */
    public function syncToDatabase(): int
    {
        $this->invalidateCache();
        $packs = $this->all();
        $count = 0;

        foreach ($packs as $pack) {
            $firstSla = $pack['escalation_ladder'][0]['sla_days']
                ?? config('hakku.sla.by_type_days.'.($pack['category'] ?? ''), config('hakku.sla.default_days', 7));

            RulePack::query()->updateOrCreate(
                ['slug' => $pack['slug']],
                [
                    'name' => $pack['name'],
                    'version' => (string) ($pack['version'] ?? $pack['verified_at'] ?? '1.0'),
                    'category' => $pack['category'],
                    'description' => $pack['description'] ?? null,
                    'required_proofs' => $pack['required_proofs'] ?? [],
                    'rules' => $pack['rules'] ?? [],
                    'escalation_ladder' => $pack['escalation_ladder'] ?? [],
                    'sla_days' => (int) $firstSla,
                    'is_active' => true,
                ]
            );
            $count++;
        }

        $this->invalidateCache();

        return $count;
    }

    /**
     * Periksa apakah ruleId (mis. "R1") benar-benar ada di korpus slug tersebut.
     */
    public function hasCitation(string $slug, string $ruleId): bool
    {
        return $this->getRule($slug, $ruleId) !== null;
    }

    /**
     * Ambil detail aturan berdasarkan slug dan ruleId.
     *
     * @return array<string, mixed>|null
     */
    public function getRule(string $slug, string $ruleId): ?array
    {
        $pack = $this->find($slug);
        if ($pack === null) {
            return null;
        }

        $needle = strtoupper(trim($ruleId));
        foreach ($pack['rules'] ?? [] as $rule) {
            if (strtoupper((string) ($rule['id'] ?? '')) === $needle) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * Daftar bukti wajib untuk suatu rule pack.
     *
     * @return array<int, string>
     */
    public function requiredProofs(string $slug): array
    {
        $pack = $this->find($slug);

        return array_values($pack['required_proofs'] ?? []);
    }

    public function invalidateCache(): void
    {
        $this->memoryCache = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Abaikan bila cache store sedang tidak tersedia.
        }
    }
}
