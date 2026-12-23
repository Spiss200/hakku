<?php

namespace App\Services\Verification;

use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Services\AI\ThinkingGuard;
use App\Services\RulePackService;

class VerifierService
{
    /** @var array<string, string> */
    private const MONTH_MAP = [
        'januari' => '01', 'jan' => '01',
        'februari' => '02', 'feb' => '02',
        'maret' => '03', 'mar' => '03',
        'april' => '04', 'apr' => '04',
        'mei' => '05',
        'juni' => '06', 'jun' => '06',
        'juli' => '07', 'jul' => '07',
        'agustus' => '08', 'agu' => '08', 'aug' => '08',
        'september' => '09', 'sep' => '09',
        'oktober' => '10', 'okt' => '10', 'oct' => '10',
        'november' => '11', 'nov' => '11',
        'desember' => '12', 'des' => '12', 'dec' => '12',
    ];

    public function __construct(
        private RulePackService $rulePackService,
    ) {}

    /**
     * Hitung hash konten draf agar verdict terikat ketat pada isi + versi tertentu.
     */
    public static function contentHash(Complaint $complaint): string
    {
        $payload = json_encode([
            'subject' => (string) $complaint->subject,
            'body' => (string) $complaint->body,
            'citations' => $complaint->citations ?? [],
            'version' => (int) $complaint->version,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';

        return hash('sha256', $payload);
    }

    /**
     * Periksa apakah verdict yang tersimpan di DB masih valid dan lulus untuk versi & isi draf saat ini.
     */
    public static function hasPassingVerdict(Complaint $complaint): bool
    {
        if (! $complaint->exists || ! $complaint->is_verified) {
            return false;
        }

        $vr = $complaint->verification_result;
        if (! is_array($vr) || ($vr['passes'] ?? false) !== true) {
            return false;
        }

        if ((int) ($vr['complaint_id'] ?? -1) !== (int) $complaint->id) {
            return false;
        }

        if ((int) ($vr['version'] ?? -1) !== (int) $complaint->version) {
            return false;
        }

        if (($vr['content_hash'] ?? null) !== self::contentHash($complaint)) {
            return false;
        }

        return true;
    }

    /**
     * Verifikasi independen terhadap DB + korpus RulePackService.
     * TIDAK PERNAH mempercayai flag is_verified / verification_result yang ditulis agen.
     *
     * @param  array<int, string>  $extraEvidenceRefs  Opsional (hanya untuk kandidat draf yang belum tersimpan)
     */
    public function verify(
        Complaint $complaint,
        bool $persist = true,
        array $extraEvidenceRefs = [],
    ): Verdict {
        // Selalu muat ulang kasus & bukti dari DB agar tidak mempercayai state sementara agen
        $case = $complaint->dispute_case_id
            ? DisputeCase::query()->find($complaint->dispute_case_id)
            : $complaint->getRelationValue('disputeCase');

        if (! $case instanceof DisputeCase) {
            $verdict = new Verdict(
                passes: false,
                issues: [[
                    'code' => 'pack_match',
                    'severity' => 'blocker',
                    'message' => 'Kasus induk tidak ditemukan di database.',
                    'lokasi' => 'complaint.dispute_case_id',
                ]],
                citations_checked: [],
                evidence_refs_checked: [],
                checked_at: now((string) config('app.timezone', 'Asia/Jakarta'))->toIso8601String(),
                complaint_id: $complaint->exists ? (int) $complaint->id : null,
                version: (int) ($complaint->version ?: 1),
                content_hash: self::contentHash($complaint),
            );

            if ($persist && $complaint->exists) {
                $this->persistVerdict($complaint, $verdict);
            }

            return $verdict;
        }

        $issues = [];
        $slug = (string) ($case->rule_pack_slug ?? '');
        $pack = $slug !== '' ? $this->rulePackService->find($slug) : null;

        // Muat bukti resmi milik kasus ini langsung dari DB (strict ownership)
        $evidences = $case->evidence()
            ->where('user_id', $case->user_id)
            ->orderBy('id')
            ->get();

        $evidenceMap = [];
        foreach ($evidences->values() as $idx => $evidence) {
            $label = 'B'.($idx + 1);
            $evidenceMap[$label] = $evidence;
        }

        $subject = (string) ($complaint->subject ?? '');
        $body = (string) ($complaint->body ?? '');

        // 7. pack_match: pack harus ada dan cocok dengan kategori kasus
        if ($pack === null) {
            $issues[] = $this->issue(
                'pack_match',
                'blocker',
                "Rule pack '{$slug}' tidak ditemukan di korpus aturan.",
                'dispute_case.rule_pack_slug'
            );
        } elseif (
            ! empty($case->category)
            && ! empty($pack['category'])
            && $case->category !== $pack['category']
        ) {
            $issues[] = $this->issue(
                'pack_match',
                'blocker',
                "Rule pack '{$slug}' (kategori '{$pack['category']}') tidak sesuai dengan kategori kasus '{$case->category}'.",
                'dispute_case.category'
            );
        }

        // 6. required_proofs: bukti wajib pack harus tercukupi
        if ($pack !== null) {
            $required = $this->rulePackService->requiredProofs($slug);
            $present = $evidences->pluck('kind')->filter()->unique()->values()->all();
            $missing = array_values(array_diff($required, $present));

            if ($missing !== []) {
                $issues[] = $this->issue(
                    'required_proofs',
                    'blocker',
                    'Bukti wajib belum lengkap: '.implode(', ', $missing).'.',
                    'dispute_case.evidence'
                );
            }
        }

        // 1. citation_exists: tiap id R.. ada di korpus pack kasus
        $citationsChecked = $this->checkCitations($slug, $complaint->citations ?? [], $body, $issues);

        // 2. evidence_ref_exists: tiap B.. merujuk evidence yang benar-benar ada MILIK kasus ini
        $evidenceRefsChecked = $this->checkEvidenceRefs($evidenceMap, $body, $extraEvidenceRefs, $issues);

        // 3. claim_has_source: klaim material (nominal, tanggal, nomor pesanan/referensi) wajib terikat sumber fakta/bukti
        $this->checkClaimsHaveSource($case, $evidences->all(), $body, $issues);

        // 4. sensitive_masked: nomor kartu/rekening/NIK/OTP tidak boleh telanjang di body/subject draf
        $this->checkSensitiveMasked($subject, $body, $issues);

        // 5. thinking_clean: tidak ada <think>, </think>, atau preamble penalaran
        $this->checkThinkingClean($subject, $body, $issues);

        $hasBlocker = false;
        foreach ($issues as $issue) {
            if ($issue['severity'] === 'blocker') {
                $hasBlocker = true;
                break;
            }
        }

        $verdict = new Verdict(
            passes: ! $hasBlocker,
            issues: $issues,
            citations_checked: $citationsChecked,
            evidence_refs_checked: $evidenceRefsChecked,
            checked_at: now((string) config('app.timezone', 'Asia/Jakarta'))->toIso8601String(),
            complaint_id: $complaint->exists ? (int) $complaint->id : null,
            version: (int) ($complaint->version ?: 1),
            content_hash: self::contentHash($complaint),
        );

        if ($persist && $complaint->exists) {
            $this->persistVerdict($complaint, $verdict);
        }

        return $verdict;
    }

    private function persistVerdict(Complaint $complaint, Verdict $verdict): void
    {
        $complaint->verification_result = $verdict->toArray();
        $complaint->is_verified = $verdict->passes;
        $complaint->save();
    }

    /**
     * @param  array<int, mixed>  $citations
     * @param  array<int, array{code: string, severity: string, message: string, lokasi: string}>  $issues
     * @return array<int, array{rule_id: string, valid: bool, ref: string|null}>
     */
    private function checkCitations(string $slug, array $citations, string $body, array &$issues): array
    {
        $ruleIds = [];
        foreach ($citations as $cit) {
            if (is_array($cit) && ! empty($cit['rule_id'])) {
                $ruleIds[] = strtoupper(trim((string) $cit['rule_id']));
            }
        }
        if (preg_match_all('/\[(R\d+)\]/i', $body, $matches)) {
            foreach ($matches[1] as $match) {
                $ruleIds[] = strtoupper($match);
            }
        }
        $ruleIds = array_values(array_unique($ruleIds));

        if ($ruleIds === []) {
            $issues[] = $this->issue(
                'citation_exists',
                'blocker',
                'Draf tidak mencantumkan satu pun kutipan aturan korpus (R1..).',
                'complaint.citations'
            );

            return [];
        }

        $checked = [];
        foreach ($ruleIds as $ruleId) {
            $rule = $slug !== '' ? $this->rulePackService->getRule($slug, $ruleId) : null;
            $exists = $rule !== null;
            $checked[] = [
                'rule_id' => $ruleId,
                'valid' => $exists,
                'ref' => $rule['ref'] ?? null,
            ];

            if (! $exists) {
                $issues[] = $this->issue(
                    'citation_exists',
                    'blocker',
                    "Kutipan aturan '{$ruleId}' tidak ditemukan pada korpus '{$slug}'.",
                    "complaint.body:{$ruleId}"
                );
            }
        }

        return $checked;
    }

    /**
     * @param  array<string, \App\Models\Evidence>  $evidenceMap
     * @param  array<int, string>  $extraEvidenceRefs
     * @param  array<int, array{code: string, severity: string, message: string, lokasi: string}>  $issues
     * @return array<int, array{label: string, valid: bool, evidence_id: int|null}>
     */
    private function checkEvidenceRefs(
        array $evidenceMap,
        string $body,
        array $extraEvidenceRefs,
        array &$issues,
    ): array {
        $labels = array_map(static fn ($r): string => strtoupper(trim((string) $r)), $extraEvidenceRefs);
        if (preg_match_all('/\[(B\d+)\]/i', $body, $matches)) {
            foreach ($matches[1] as $match) {
                $labels[] = strtoupper($match);
            }
        }
        $labels = array_values(array_unique(array_filter($labels)));

        if ($labels === []) {
            $issues[] = $this->issue(
                'evidence_ref_exists',
                'blocker',
                'Draf tidak merujuk satu pun bukti milik kasus (B1..).',
                'complaint.body'
            );

            return [];
        }

        $checked = [];
        foreach ($labels as $label) {
            $evidence = $evidenceMap[$label] ?? null;
            $exists = $evidence !== null;
            $checked[] = [
                'label' => $label,
                'valid' => $exists,
                'evidence_id' => $evidence?->id,
            ];

            if (! $exists) {
                $issues[] = $this->issue(
                    'evidence_ref_exists',
                    'blocker',
                    "Rujukan bukti '{$label}' tidak ditemukan pada daftar bukti milik kasus ini.",
                    "complaint.body:{$label}"
                );
            }
        }

        return $checked;
    }

    /**
     * @param  array<int, \App\Models\Evidence>  $evidences
     * @param  array<int, array{code: string, severity: string, message: string, lokasi: string}>  $issues
     */
    private function checkClaimsHaveSource(DisputeCase $case, array $evidences, string $body, array &$issues): void
    {
        $sourceTexts = [
            (string) $case->case_number,
            (string) $case->title,
            (string) $case->summary,
            json_encode($case->facts ?? [], JSON_UNESCAPED_UNICODE) ?: '',
        ];

        foreach ($evidences as $ev) {
            $sourceTexts[] = (string) ($ev->title ?? '');
            $sourceTexts[] = (string) ($ev->raw_text ?? '');
            $sourceTexts[] = (string) ($ev->masked_text ?? '');
            $sourceTexts[] = json_encode($ev->facts ?? [], JSON_UNESCAPED_UNICODE) ?: '';
        }

        $sourceBlob = implode("\n", $sourceTexts);
        $sourceUpper = strtoupper($sourceBlob);

        // Kumpulkan nominal yang didukung DB
        $allowedAmounts = [];
        if ((int) $case->claim_amount > 0) {
            $allowedAmounts[(string) (int) $case->claim_amount] = true;
        }
        if (preg_match_all('/\bRp\.?\s*([\d]{1,3}(?:[.,]\d{3})+|\d+)/i', $sourceBlob, $srcAmtMatches)) {
            foreach ($srcAmtMatches[1] as $raw) {
                $norm = preg_replace('/\D/', '', $raw) ?? '';
                if ($norm !== '') {
                    $allowedAmounts[ltrim($norm, '0') ?: '0'] = true;
                }
            }
        }
        if (preg_match_all('/\b(\d{4,})\b/', $sourceBlob, $srcNumMatches)) {
            foreach ($srcNumMatches[1] as $raw) {
                $allowedAmounts[ltrim($raw, '0') ?: '0'] = true;
            }
        }

        // a) Cek nominal Rupiah di body
        if (preg_match_all('/\bRp\.?\s*([\d]{1,3}(?:[.,]\d{3})+|\d+)/i', $body, $bodyAmtMatches)) {
            foreach (array_unique($bodyAmtMatches[0]) as $idx => $fullMatch) {
                $digits = preg_replace('/\D/', '', $bodyAmtMatches[1][$idx] ?? $fullMatch) ?? '';
                $norm = ltrim($digits, '0') ?: '0';
                if ($norm !== '0' && ! isset($allowedAmounts[$norm])) {
                    $issues[] = $this->issue(
                        'claim_has_source',
                        'blocker',
                        "Klaim nominal '{$fullMatch}' tidak memiliki sumber pada nilai klaim, fakta, atau bukti kasus.",
                        'complaint.body:nominal'
                    );
                }
            }
        }

        // b) Cek nomor pesanan / invoice / referensi di body (mis. INV-FKT-90121, ORD-12345, HK-2026-0001)
        if (preg_match_all('/\b([A-Z]{2,5}-[A-Z0-9]{2,}(?:-[A-Z0-9]+)*)\b/', $body, $refMatches)) {
            foreach (array_unique($refMatches[1]) as $code) {
                // Wajib mengandung angka agar tidak salah menangkap singkatan/kata berstrip
                if (! preg_match('/\d/', $code)) {
                    continue;
                }
                if (! str_contains($sourceUpper, strtoupper($code))) {
                    $issues[] = $this->issue(
                        'claim_has_source',
                        'blocker',
                        "Nomor referensi/pesanan '{$code}' tidak ditemukan pada fakta atau bukti kasus.",
                        'complaint.body:referensi'
                    );
                }
            }
        }

        // c) Cek tanggal spesifik di body
        $allowedDates = $this->extractNormalizedDates($sourceBlob);
        if ($case->created_at) {
            $allowedDates[$case->created_at->copy()->setTimezone((string) config('app.timezone', 'Asia/Jakarta'))->toDateString()] = true;
        }
        if ($case->deadline_at) {
            $allowedDates[$case->deadline_at->copy()->setTimezone((string) config('app.timezone', 'Asia/Jakarta'))->toDateString()] = true;
        }

        $bodyDates = $this->extractNormalizedDates($body, withOriginals: true);
        foreach ($bodyDates as $normDate => $rawDate) {
            if (! isset($allowedDates[$normDate])) {
                $issues[] = $this->issue(
                    'claim_has_source',
                    'blocker',
                    "Klaim tanggal '{$rawDate}' ({$normDate}) tidak didukung fakta atau bukti kasus.",
                    'complaint.body:tanggal'
                );
            }
        }
    }

    /**
     * @param  array<int, array{code: string, severity: string, message: string, lokasi: string}>  $issues
     */
    private function checkSensitiveMasked(string $subject, string $body, array &$issues): void
    {
        $targets = [
            'complaint.subject' => $subject,
            'complaint.body' => $body,
        ];

        foreach ($targets as $lokasi => $text) {
            // 1. Nomor kartu (13-19 digit)
            if (preg_match('/\b(?:\d[ -]?){13,18}\d\b/', $text)) {
                $issues[] = $this->issue(
                    'sensitive_masked',
                    'blocker',
                    'Terdeteksi nomor kartu telanjang yang belum disamarkan.',
                    $lokasi
                );
            }

            // 2. Nomor rekening / virtual account
            if (preg_match('/\b(?:rekening|no\.?\s*rek(?:ening)?|rek|virtual\s+account|va)\s*[:#\-]?\s*\d{8,16}\b/i', $text)) {
                $issues[] = $this->issue(
                    'sensitive_masked',
                    'blocker',
                    'Terdeteksi nomor rekening atau virtual account yang belum disamarkan.',
                    $lokasi
                );
            }

            // 3. NIK / KTP
            if (preg_match('/\b(?:nik|ktp)\s*[:#\-]?\s*\d{16}\b/i', $text)) {
                $issues[] = $this->issue(
                    'sensitive_masked',
                    'blocker',
                    'Terdeteksi nomor NIK/KTP yang belum disamarkan.',
                    $lokasi
                );
            }

            // 4. Kode OTP / PIN
            if (preg_match('/\b(?:(?:kode\s+)?otp|kode\s+verifikasi|pin)\s*[:#\-]?\s*\d{4,8}\b/i', $text)) {
                $issues[] = $this->issue(
                    'sensitive_masked',
                    'blocker',
                    'Terdeteksi kode OTP atau PIN yang belum disamarkan.',
                    $lokasi
                );
            }
        }
    }

    /**
     * @param  array<int, array{code: string, severity: string, message: string, lokasi: string}>  $issues
     */
    private function checkThinkingClean(string $subject, string $body, array &$issues): void
    {
        $targets = [
            'complaint.subject' => $subject,
            'complaint.body' => $body,
        ];

        $preamblePatterns = [
            '/^\s*(?:okay|ok|alright|well|sure|hmm)[,\s]+(?:the\s+user|let\s+me|i\s+need\s+to|i\s+should|i\s+will)/i',
            '/\b(?:let\s+me\s+(?:think|analyze|check|draft|review|break\s+down|read)|as\s+an\s+ai\s+language\s+model|here(?:\'s|\s+is)\s+my\s+thought\s+process)\b/i',
        ];

        foreach ($targets as $lokasi => $text) {
            if (ThinkingGuard::hasLeak($text)) {
                $issues[] = $this->issue(
                    'thinking_clean',
                    'blocker',
                    'Draf mengandung tag <think> atau </think> yang belum dibersihkan.',
                    $lokasi
                );
                continue;
            }

            foreach ($preamblePatterns as $pattern) {
                if (preg_match($pattern, $text)) {
                    $issues[] = $this->issue(
                        'thinking_clean',
                        'blocker',
                        'Draf mengandung preamble penalaran internal LLM.',
                        $lokasi
                    );
                    break;
                }
            }
        }
    }

    /**
     * @return array<string, string|true>
     */
    private function extractNormalizedDates(string $text, bool $withOriginals = false): array
    {
        $found = [];

        if (preg_match_all('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $isoMatches, PREG_SET_ORDER)) {
            foreach ($isoMatches as $m) {
                $norm = "{$m[1]}-{$m[2]}-{$m[3]}";
                $found[$norm] = $withOriginals ? $m[0] : true;
            }
        }

        $months = implode('|', array_keys(self::MONTH_MAP));
        if (preg_match_all('/\b(\d{1,2})\s+('.$months.')\s+(\d{4})\b/i', $text, $idMatches, PREG_SET_ORDER)) {
            foreach ($idMatches as $m) {
                $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                $month = self::MONTH_MAP[strtolower($m[2])] ?? '01';
                $norm = "{$m[3]}-{$month}-{$day}";
                $found[$norm] = $withOriginals ? $m[0] : true;
            }
        }

        return $found;
    }

    /**
     * @return array{code: string, severity: string, message: string, lokasi: string}
     */
    private function issue(string $code, string $severity, string $message, string $lokasi): array
    {
        return [
            'code' => $code,
            'severity' => $severity,
            'message' => $message,
            'lokasi' => $lokasi,
        ];
    }
}
