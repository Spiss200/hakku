<?php

namespace Tests\Unit;

use App\Services\AI\ThinkingGuard;
use PHPUnit\Framework\TestCase;

class ThinkingGuardTest extends TestCase
{
    public function test_extract_and_strip_removes_single_and_multiline_think_tags(): void
    {
        $raw = "<think>\nAnalisis langkah 1.\nLangkah 2.\n</think>\n\nOK, ini jawaban bersih.\n<THINK>catatan lain</THINK>\nSelesai.";

        $result = ThinkingGuard::extractAndStrip($raw);

        $this->assertStringNotContainsString('<think', strtolower($result['content']));
        $this->assertStringNotContainsString('</think', strtolower($result['content']));
        $this->assertStringContainsString('OK, ini jawaban bersih.', $result['content']);
        $this->assertStringContainsString('Selesai.', $result['content']);
        $this->assertStringContainsString('Analisis langkah 1.', $result['thinking']);
        $this->assertStringContainsString('catatan lain', $result['thinking']);
    }

    public function test_extract_and_strip_handles_unclosed_think_tag_and_existing_thinking(): void
    {
        $raw = 'Jawaban awal.<think>pikiran belum tertutup';

        $result = ThinkingGuard::extractAndStrip($raw, 'pikiran lama');

        $this->assertSame('Jawaban awal.', $result['content']);
        $this->assertStringNotContainsString('<think', strtolower($result['content']));
        $this->assertStringContainsString('pikiran lama', $result['thinking']);
        $this->assertStringContainsString('pikiran belum tertutup', $result['thinking']);
    }

    public function test_ensure_no_think_suffix_always_appends_to_system_messages_without_duplicating(): void
    {
        $messages = [
            ['role' => 'system', 'content' => 'Kamu asisten hak konsumen.'],
            ['role' => 'user', 'content' => 'Halo'],
            ['role' => 'system', 'content' => 'Jawab ringkas. /no_think'],
        ];

        $guarded = ThinkingGuard::ensureNoThinkSuffix($messages, '/no_think');

        $this->assertSame('Kamu asisten hak konsumen. /no_think', $guarded[0]['content']);
        $this->assertSame('Halo', $guarded[1]['content']);
        $this->assertSame('Jawab ringkas. /no_think', $guarded[2]['content']);
        $this->assertSame(1, substr_count($guarded[2]['content'], '/no_think'));
    }

    public function test_extract_and_strip_handles_closing_think_tag_without_opening(): void
    {
        $raw = "Baik, saya harus menjawab ringkas sesuai instruksi.\n</think>\nOK, jawaban bersih.";

        $result = ThinkingGuard::extractAndStrip($raw);

        $this->assertSame('OK, jawaban bersih.', $result['content']);
        $this->assertStringNotContainsString('<think', strtolower($result['content']));
        $this->assertStringNotContainsString('</think', strtolower($result['content']));
        $this->assertStringContainsString('Baik, saya harus menjawab ringkas', $result['thinking']);

        // Kasus multiple </think> tanpa pembuka: ambil substring setelah </think> TERAKHIR
        $multi = "draft pikiran 1</think>draft pikiran 2</think>\n  Jawaban final.  ";
        $multiResult = ThinkingGuard::extractAndStrip($multi);

        $this->assertSame('Jawaban final.', $multiResult['content']);
        $this->assertStringContainsString('draft pikiran 1', $multiResult['thinking']);
        $this->assertStringContainsString('draft pikiran 2', $multiResult['thinking']);

        // Kasus campuran: blok lengkap diikuti penalaran orphan + </think>
        $mixed = "<think>awal</think>penalaran lanjutan</think>Hasil akhir.";
        $mixedResult = ThinkingGuard::extractAndStrip($mixed);

        $this->assertSame('Hasil akhir.', $mixedResult['content']);
        $this->assertStringContainsString('awal', $mixedResult['thinking']);
        $this->assertStringContainsString('penalaran lanjutan', $mixedResult['thinking']);
    }

    public function test_has_leak_detects_think_tags_case_insensitively(): void
    {
        $this->assertTrue(ThinkingGuard::hasLeak('halo <think>bocoran</think>'));
        $this->assertTrue(ThinkingGuard::hasLeak('<THINK>unclosed'));
        $this->assertTrue(ThinkingGuard::hasLeak('stray </think>'));
        $this->assertFalse(ThinkingGuard::hasLeak('OK, jawaban bersih tanpa tag berpikir.'));
    }
}
