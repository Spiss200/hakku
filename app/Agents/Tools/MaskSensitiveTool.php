<?php

namespace App\Agents\Tools;

use App\Models\DisputeCase;

class MaskSensitiveTool implements AgentTool
{
    public function name(): string
    {
        return 'mask_sensitive';
    }

    public function description(): string
    {
        return 'Menyamarkan nomor kartu, nomor rekening/VA, NIK, dan kode OTP pada teks kerja tanpa mengubah bukti asli.';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];
        $evidences = $case->evidence()->orderBy('id')->get();
        $totalMasked = 0;

        foreach ($evidences as $evidence) {
            $raw = (string) ($evidence->raw_text ?? '');
            $res = $this->maskText($raw);
            $totalMasked += $res['count'];

            // Simpan HANYA ke masked_text; raw_text (bukti asli) TIDAK boleh diubah.
            $evidence->masked_text = $res['text'];
            $evidence->save();
        }

        $summaryMasked = $this->maskText((string) ($case->summary ?? ''));
        $totalMasked += $summaryMasked['count'];

        $case->masked_notes = $totalMasked > 0
            ? "Tersamarkan {$totalMasked} pola sensitif (kartu/rekening/NIK/OTP) pada teks kerja. Bukti asli tidak diubah."
            : 'Tidak ditemukan pola sensitif baru pada teks kerja.';
        $case->save();

        return [
            'ok' => true,
            'masked_count' => $totalMasked,
            'masked_summary' => $summaryMasked['text'],
            'provider' => 'internal',
            'summary' => $totalMasked > 0
                ? "{$totalMasked} pola sensitif disamarkan (bukti asli utuh)"
                : 'Tidak ada pola sensitif tambahan; bukti asli utuh',
        ];
    }

    /**
     * @return array{text: string, count: int}
     */
    private function maskText(string $text): array
    {
        $count = 0;

        // 1. OTP / PIN / kode verifikasi (4-8 digit setelah kata kunci)
        $text = preg_replace_callback(
            '/\b((?:kode\s+)?otp|kode\s+verifikasi|pin)\s*[:#\-]?\s*(\d{4,8})\b/i',
            static function (array $m) use (&$count): string {
                $count++;

                return $m[1].' [OTP-DISEMBUNYIKAN]';
            },
            $text
        ) ?? $text;

        // 2. Nomor kartu (13-19 digit dengan spasi/strip opsional)
        $text = preg_replace_callback(
            '/\b(?:\d[ -]?){13,18}\d\b/',
            static function (array $m) use (&$count): string {
                $digits = preg_replace('/\D/', '', $m[0]) ?? '';
                if (strlen($digits) < 13 || strlen($digits) > 19) {
                    return $m[0];
                }
                $count++;

                return '****-****-****-'.substr($digits, -4);
            },
            $text
        ) ?? $text;

        // 3. Nomor rekening / VA / NIK (dengan konteks kata kunci)
        $text = preg_replace_callback(
            '/\b(rekening|no\.?\s*rek(?:ening)?|rek|virtual\s+account|va|nik|ktp)\s*[:#\-]?\s*(\d{8,16})\b/i',
            static function (array $m) use (&$count): string {
                $count++;

                return $m[1].' ****'.substr($m[2], -4);
            },
            $text
        ) ?? $text;

        return ['text' => $text, 'count' => $count];
    }
}
