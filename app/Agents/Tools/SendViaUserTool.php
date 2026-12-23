<?php

namespace App\Agents\Tools;

use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;

class SendViaUserTool implements AgentTool
{
    public function name(): string
    {
        return 'send_via_user';
    }

    public function description(): string
    {
        return 'Gerbang pengiriman: HANYA mengizinkan kirim jika ada approval manusia (approved + consent_checked) untuk versi draf ini. Tidak pernah membuat approval.';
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

        // INVARIAN KERAS: read-only check ke approvals; agen DILARANG membuat/menulis record approvals.
        $hasHumanApproval = Approval::query()
            ->where('dispute_case_id', $case->id)
            ->where('complaint_id', $complaint->id)
            ->where('user_id', $case->user_id)
            ->where('decision', 'approved')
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
            'summary' => "Approval manusia terkonfirmasi untuk draf v{$complaint->version}; siap dikirim oleh pengguna.",
        ];
    }
}
