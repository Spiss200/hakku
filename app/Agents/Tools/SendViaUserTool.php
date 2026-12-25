<?php

namespace App\Agents\Tools;

use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Services\Verification\VerifierService;

class SendViaUserTool implements AgentTool
{
    public function name(): string
    {
        return 'send_via_user';
    }

    public function description(): string
    {
        return 'Gerbang pengiriman: wajib lulus verdict VerifierService untuk versi draf ini DAN ada approval manusia (approved + consent_checked). Tidak pernah membuat approval.';
    }

    public function handle(array $args): array
    {
        /** @var DisputeCase $case */
        $case = $args['case'];
        $complaint = $args['complaint'] ?? null;

        if (! $complaint instanceof Complaint) {
            return [
                'ok' => false,
                'sent' => false,
                'blocked' => true,
                'provider' => 'internal',
                'reason' => 'Pengiriman diblokir: belum ada versi draf pengaduan yang siap dikirim.',
                'summary' => 'Diblokir: draf belum tersedia',
            ];
        }

        // Gerbang #1: verdict VerifierService untuk versi & isi draf ini wajib LOLOS
        if (! VerifierService::hasPassingVerdict($complaint)) {
            return [
                'ok' => false,
                'sent' => false,
                'blocked' => true,
                'provider' => 'internal',
                'reason' => "Pengiriman diblokir: draf v{$complaint->version} belum memiliki verdict Verifier yang valid/lulus.",
                'summary' => "Diblokir: draf v{$complaint->version} belum lulus verifikasi",
            ];
        }

        // Gerbang #2 (INVARIAN KERAS): read-only check ke approvals; agen DILARANG membuat/menulis record approvals.
        $hasHumanApproval = Approval::query()
            ->where('dispute_case_id', $case->id)
            ->where('complaint_id', $complaint->id)
            ->where('user_id', $case->user_id)
            ->where('decision', 'approved')
            ->where('source', Approval::SOURCE_HUMAN)
            ->where('consent_checked', true)
            ->exists();

        if (! $hasHumanApproval) {
            return [
                'ok' => false,
                'sent' => false,
                'blocked' => true,
                'provider' => 'internal',
                'reason' => "Pengiriman diblokir: draf v{$complaint->version} belum memiliki persetujuan manusia (approval + centang izin).",
                'summary' => "Diblokir: menunggu approval manusia untuk draf v{$complaint->version}",
            ];
        }

        return [
            'ok' => true,
            'sent' => true,
            'blocked' => false,
            'provider' => 'internal',
            'summary' => "Verdict lulus & approval manusia terkonfirmasi untuk draf v{$complaint->version}; siap dikirim oleh pengguna.",
        ];
    }
}
