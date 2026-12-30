<?php

namespace Database\Seeders;

use App\Models\Approval;
use App\Models\Complaint;
use App\Models\DisputeCase;
use App\Models\Escalation;
use App\Models\Evidence;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Illuminate\Database\Seeder;

class DisputeCaseSeeder extends Seeder
{
    public function run(): void
    {
        $demoUser = User::query()->where('email', 'demo@hakku.test')->firstOrFail();

        $cases = [
            [
                'case_number' => 'HK-2026-0001',
                'title' => 'Refund laptop fiktif rusak saat tiba di tujuan',
                'category' => 'refund_ecommerce',
                'rule_pack_slug' => 'refund-ecommerce',
                'status' => 'approval',
                'merchant_name' => 'Toko Elektronika Nusantara (Fiktif)',
                'claim_amount' => 4250000,
                'transaction_date' => '2026-12-10',
                'complaint_date' => '2026-12-15',
                'current_stage' => 'merchant',
                'deadline_at' => now()->addDays(3),
                'summary' => 'Pesanan laptop rekondisi diterima dalam kondisi layar retak. Penjual menolak refund meski video unboxing dan chat keluhan sudah dikirim.',
                'facts' => [
                    'order_id' => 'INV-FKT-90121',
                    'purchase_date' => '2026-12-10',
                    'issue' => 'Barang rusak saat diterima',
                ],
                'citations' => [
                    ['rule_id' => 'R3', 'ref' => 'UU 8/1999 Pasal 4 huruf h'],
                    ['rule_id' => 'R4', 'ref' => 'UU 8/1999 Pasal 19 ayat (1)–(3)'],
                ],
                'evidence' => [
                    ['kind' => 'receipt', 'title' => 'Invoice Pembelian #INV-FKT-90121', 'raw_text' => 'Invoice fiktif Rp4.250.000, email demo@hakku.test'],
                    ['kind' => 'photo', 'title' => 'Foto Layar Retak', 'raw_text' => 'Dokumentasi sudut kiri layar retak saat paket dibuka.'],
                    ['kind' => 'chat', 'title' => 'Chat Penjual Menolak Retur', 'raw_text' => 'Penjual menyatakan tidak menerima retur setelah status terkirim.'],
                ],
                'complaint' => [
                    'recipient_stage' => 'merchant',
                    'recipient_name' => 'CS Toko Elektronika Nusantara',
                    'subject' => 'Permintaan Pengembalian Dana Pesanan #INV-FKT-90121',
                    'body' => 'Dengan hormat, saya mengajukan pengembalian dana penuh sebesar Rp4.250.000 atas pesanan laptop #INV-FKT-90121 yang diterima dalam kondisi rusak. Berdasarkan UU 8/1999 Pasal 4 huruf h [R3] dan Pasal 19 [R4], mohon tindak lanjut dalam 7 hari kalender. Bukti pendukung terlampir: [B1] Invoice Pembelian #INV-FKT-90121; [B2] Foto Layar Retak; [B3] Chat Penjual Menolak Retur.',
                    'status' => 'verified',
                ],
            ],
            [
                'case_number' => 'HK-2026-0002',
                'title' => 'Saldo terdebet ganda saat bayar QRIS kedai kopi',
                'category' => 'failed_debit',
                'rule_pack_slug' => 'transaksi-gagal-terdebet',
                'status' => 'sent',
                'merchant_name' => 'Bank Digital Sinar Dummy',
                'claim_amount' => 145000,
                'transaction_date' => '2026-12-14',
                'complaint_date' => '2026-12-16',
                'current_stage' => 'bank',
                'deadline_at' => now()->addDays(5),
                'summary' => 'Pembayaran QRIS sempat timeout lalu berhasil pada percobaan kedua, namun mutasi menunjukkan dua kali pendebetan Rp145.000.',
                'facts' => [
                    'reference_no' => 'QR-FKT-33819',
                    'transaction_date' => '2026-12-14',
                    'issue' => 'Pendebetan ganda transaksi QRIS',
                    'step' => 1,
                ],
                'citations' => [
                    ['rule_id' => 'R3', 'ref' => 'POJK 22/2023 Pasal 75 ayat (1)–(4)'],
                    ['rule_id' => 'R4', 'ref' => 'PBI 23/6/PBI/2021 Pasal 199'],
                ],
                'evidence' => [
                    ['kind' => 'bank_statement', 'title' => 'Mutasi Rekening Dummy (Masked)', 'raw_text' => 'Rekening ****1234 terdebet dua kali sebesar Rp145.000.'],
                    ['kind' => 'receipt', 'title' => 'Struk QRIS Berhasil Kedua', 'raw_text' => 'Ref QR-FKT-33819 status BERHASIL.'],
                    ['kind' => 'chat', 'title' => 'Chat Tiket Pengaduan Bank', 'raw_text' => 'CS bank mencatat laporan pendebetan ganda Ref QR-FKT-33819 tanggal 2026-12-14.'],
                ],
                'complaint' => [
                    'recipient_stage' => 'bank',
                    'recipient_name' => 'Layanan Pengaduan Bank Digital Sinar Dummy',
                    'subject' => 'Koreksi Pendebetan Ganda QRIS Ref QR-FKT-33819',
                    'body' => 'Mohon dilakukan pengembalian dana Rp145.000 akibat pendebetan ganda pada transaksi QRIS Ref QR-FKT-33819 tanggal 14 Desember 2026 sesuai POJK 22/2023 [R3] dan PBI 23/6/PBI/2021 [R4]. Bukti pendukung terlampir: [B1] Mutasi Rekening Dummy (Masked); [B2] Struk QRIS Berhasil Kedua; [B3] Chat Tiket Pengaduan Bank.',
                    'status' => 'sent',
                    'sent_at' => now()->subDays(2),
                ],
                'approval' => [
                    'decision' => 'approved',
                    'consent_checked' => true,
                    'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim',
                    'decided_at' => now()->subDays(2),
                ],
            ],
            [
                'case_number' => 'HK-2026-0003',
                'title' => 'Auto-renew aplikasi produktivitas tanpa notifikasi',
                'category' => 'auto_renew_subscription',
                'rule_pack_slug' => 'langganan-auto-renew',
                'status' => 'drafting',
                'merchant_name' => 'AwanKerja SaaS (Fiktif)',
                'claim_amount' => 299000,
                'transaction_date' => '2026-12-18',
                'complaint_date' => '2026-12-20',
                'current_stage' => 'merchant',
                'deadline_at' => now()->addDays(4),
                'summary' => 'Langganan tahunan diperpanjang otomatis setelah masa uji coba tanpa pengingat email sebelumnya.',
                'facts' => [
                    'invoice_no' => 'SUB-FKT-77410',
                    'charge_date' => '2026-12-18',
                    'issue' => 'Perpanjangan otomatis tanpa pemberitahuan jelas',
                ],
                'citations' => [
                    ['rule_id' => 'R1', 'ref' => 'UU 8/1999 Pasal 4 huruf c'],
                    ['rule_id' => 'R2', 'ref' => 'UU 8/1999 Pasal 18 ayat (2)'],
                ],
                'evidence' => [
                    ['kind' => 'invoice', 'title' => 'Tagihan Auto-Renew SUB-FKT-77410', 'raw_text' => 'Biaya perpanjangan tahunan Rp299.000.'],
                    ['kind' => 'bank_statement', 'title' => 'Notifikasi Kartu Debit Dummy', 'raw_text' => 'Debit kartu ****5678 sebesar Rp299.000.'],
                ],
                'complaint' => [
                    'recipient_stage' => 'merchant',
                    'recipient_name' => 'Billing AwanKerja SaaS',
                    'subject' => 'Pembatalan & Refund Perpanjangan Otomatis SUB-FKT-77410',
                    'body' => 'Saya mengajukan pembatalan dan pengembalian dana sebesar Rp299.000 karena perpanjangan otomatis SUB-FKT-77410 dilakukan tanpa pemberitahuan jelas sebagaimana UU 8/1999 Pasal 4 huruf c [R1] dan Pasal 18 [R2]. Bukti terlampir: [B1] Tagihan Auto-Renew SUB-FKT-77410; [B2] Notifikasi Kartu Debit Dummy.',
                    'status' => 'draft',
                ],
            ],
            [
                'case_number' => 'HK-2026-0004',
                'title' => 'Klaim garansi kulkas ditolak dengan alasan tidak jelas',
                'category' => 'warranty_claim',
                'rule_pack_slug' => 'garansi-ditolak',
                'status' => 'escalate_ready',
                'merchant_name' => 'Prima Home Appliance (Fiktif)',
                'claim_amount' => 3100000,
                'transaction_date' => '2026-04-02',
                'complaint_date' => '2026-12-08',
                'current_stage' => 'platform',
                'deadline_at' => now()->subDay(),
                'summary' => 'Kompresor kulkas mati pada bulan ke-8 masa garansi resmi 2 tahun, namun pusat servis menolak perbaikan gratis tanpa bukti uji teknis.',
                'facts' => [
                    'warranty_card' => 'WR-FKT-2026-88',
                    'purchase_date' => '2026-04-02',
                    'issue' => 'Penolakan klaim garansi dalam masa berlaku',
                    'step' => 2,
                ],
                'citations' => [
                    ['rule_id' => 'R2', 'ref' => 'UU 8/1999 Pasal 25 ayat (1)–(2)'],
                    ['rule_id' => 'R5', 'ref' => 'UU 8/1999 Pasal 45'],
                ],
                'evidence' => [
                    ['kind' => 'receipt', 'title' => 'Nota Pembelian Kulkas', 'raw_text' => 'Pembelian 02 Apr 2026 Rp3.100.000, garansi resmi 24 bulan.'],
                    ['kind' => 'photo', 'title' => 'Foto Kartu Garansi WR-FKT-2026-88', 'raw_text' => 'Kartu garansi berstempel toko fiktif.'],
                    ['kind' => 'chat', 'title' => 'Riwayat Penolakan Servis', 'raw_text' => 'Admin servis menolak klaim tanpa laporan pemeriksaan tertulis.'],
                ],
                'complaint' => [
                    'recipient_stage' => 'platform',
                    'recipient_name' => 'Pusat Resolusi PasarDaring Dummy',
                    'subject' => 'Eskalasi Penolakan Klaim Garansi WR-FKT-2026-88',
                    'body' => 'Karena merchant melewati batas waktu SLA, saya mengeskalasi sengketa garansi WR-FKT-2026-88 senilai Rp3.100.000 ini berdasarkan UU 8/1999 Pasal 25 [R2] dan Pasal 45 [R5]. Bukti pendukung terlampir: [B1] Nota Pembelian Kulkas; [B2] Foto Kartu Garansi WR-FKT-2026-88; [B3] Riwayat Penolakan Servis.',
                    'status' => 'sent',
                    'sent_at' => now()->subDays(8),
                ],
                'approval' => [
                    'decision' => 'approved',
                    'consent_checked' => true,
                    'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim',
                    'decided_at' => now()->subDays(8),
                ],
                'escalations' => [
                    [
                        'stage' => 'merchant',
                        'level' => 1,
                        'recipient_name' => 'Prima Home Appliance',
                        'status' => 'sent',
                        'sla_due_at' => now()->subDays(3),
                        'sent_at' => now()->subDays(8),
                        'reply_summary' => 'Tidak ada balasan hingga melewati SLA.',
                    ],
                    [
                        'stage' => 'platform',
                        'level' => 2,
                        'recipient_name' => 'PasarDaring Dummy',
                        'status' => 'ready',
                        'sla_due_at' => now()->addDays(7),
                    ],
                ],
            ],
            [
                'case_number' => 'HK-2026-0005',
                'title' => 'Pesanan sepatu belum dikirim melewati estimasi',
                'category' => 'refund_ecommerce',
                'rule_pack_slug' => 'refund-ecommerce',
                'status' => 'need_evidence',
                'merchant_name' => 'LangkahKaki Official Dummy',
                'claim_amount' => 680000,
                'transaction_date' => '2026-12-11',
                'complaint_date' => '2026-12-21',
                'current_stage' => 'merchant',
                'deadline_at' => now()->addDays(6),
                'summary' => 'Status resi belum bergerak selama 9 hari. Bukti chat terakhir dan tangkapan layar foto paket belum dilengkapi.',
                'facts' => [
                    'order_id' => 'ORD-FKT-55102',
                    'purchase_date' => '2026-12-11',
                    'issue' => 'Barang belum dikirim',
                ],
                'citations' => [
                    ['rule_id' => 'R5', 'ref' => 'PP 80/2019 Pasal 71'],
                ],
                'evidence' => [
                    ['kind' => 'receipt', 'title' => 'Bukti Pembayaran ORD-FKT-55102', 'raw_text' => 'Total bayar Rp680.000 via virtual account dummy.'],
                    ['kind' => 'chat', 'title' => 'Chat Awal ke Penjual', 'raw_text' => 'Penjual menjanjikan pengiriman keesokan hari namun belum ada resi aktif.'],
                ],
            ],
            [
                'case_number' => 'HK-2026-0006',
                'title' => 'Transfer antarbank gagal tapi dana terpotong',
                'category' => 'failed_debit',
                'rule_pack_slug' => 'transaksi-gagal-terdebet',
                'status' => 'won',
                'merchant_name' => 'Bank Nusantara Jaya (Fiktif)',
                'claim_amount' => 1250000,
                'transaction_date' => '2026-12-05',
                'complaint_date' => '2026-12-08',
                'current_stage' => 'bank',
                'deadline_at' => now()->subDays(4),
                'resolved_at' => now()->subDays(2),
                'summary' => 'Setelah surat pengaduan resmi dikirim, bank mengembalikan dana Rp1.250.000 penuh ke rekening pengguna.',
                'facts' => [
                    'reference_no' => 'TRF-FKT-60911',
                    'issue' => 'Dana terpotong saat transfer gagal',
                    'step' => 1,
                ],
                'citations' => [
                    ['rule_id' => 'R2', 'ref' => 'UU 8/1999 Pasal 19 ayat (1)–(3)'],
                    ['rule_id' => 'R3', 'ref' => 'POJK 22/2023 Pasal 75 ayat (1)–(4)'],
                ],
                'evidence' => [
                    ['kind' => 'bank_statement', 'title' => 'Mutasi Pengurangan & Pengembalian', 'raw_text' => 'Debit Rp1.250.000 lalu kredit reversal Rp1.250.000.'],
                    ['kind' => 'receipt', 'title' => 'Bukti Status Transfer Gagal', 'raw_text' => 'Status aplikasi: Transaksi gagal diproses.'],
                    ['kind' => 'chat', 'title' => 'Konfirmasi CS Bank Nusantara Jaya', 'raw_text' => 'CS bank mengonfirmasi tiket reversal TRF-FKT-60911 telah diproses penuh.'],
                ],
                'complaint' => [
                    'recipient_stage' => 'bank',
                    'recipient_name' => 'Unit Resolusi Bank Nusantara Jaya',
                    'subject' => 'Permintaan Reversal Transfer Gagal TRF-FKT-60911',
                    'body' => 'Dana sebesar Rp1.250.000 terpotong pada transfer gagal TRF-FKT-60911. Mohon pengembalian sesuai UU 8/1999 Pasal 19 [R2] dan POJK 22/2023 [R3]. Bukti pendukung terlampir: [B1] Mutasi Pengurangan & Pengembalian; [B2] Bukti Status Transfer Gagal; [B3] Konfirmasi CS Bank Nusantara Jaya.',
                    'status' => 'sent',
                    'sent_at' => now()->subDays(9),
                ],
                'approval' => [
                    'decision' => 'approved',
                    'consent_checked' => true,
                    'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim',
                    'decided_at' => now()->subDays(9),
                ],
            ],
            [
                'case_number' => 'HK-2026-0007',
                'title' => 'Penolakan refund layanan streaming pasca trial',
                'category' => 'auto_renew_subscription',
                'rule_pack_slug' => 'langganan-auto-renew',
                'status' => 'lost',
                'merchant_name' => 'StreamLokal Plus (Fiktif)',
                'claim_amount' => 119000,
                'transaction_date' => '2026-11-28',
                'complaint_date' => '2026-12-01',
                'current_stage' => 'platform',
                'deadline_at' => now()->subDays(10),
                'resolved_at' => now()->subDays(6),
                'summary' => 'Merchant menunjukkan log persetujuan serta email pengingat 3 hari sebelum penagihan, sehingga permohonan refund ditutup.',
                'facts' => [
                    'invoice_no' => 'STR-FKT-11900',
                    'issue' => 'Perpanjangan otomatis disengketakan',
                    'step' => 2,
                ],
                'citations' => [
                    ['rule_id' => 'R1', 'ref' => 'UU 8/1999 Pasal 4 huruf c'],
                ],
                'evidence' => [
                    ['kind' => 'invoice', 'title' => 'Invoice StreamLokal STR-FKT-11900', 'raw_text' => 'Tagihan langganan bulanan Rp119.000.'],
                    ['kind' => 'chat', 'title' => 'Balasan CS StreamLokal', 'raw_text' => 'CS melampirkan bukti pengingat email H-3.'],
                ],
                'complaint' => [
                    'recipient_stage' => 'platform',
                    'recipient_name' => 'CS StreamLokal Plus',
                    'subject' => 'Keberatan Tagihan Auto-Renew STR-FKT-11900',
                    'body' => 'Mohon peninjauan ulang atas penagihan Rp119.000 (STR-FKT-11900) merujuk UU 8/1999 Pasal 4 huruf c [R1]. Bukti pendukung: [B1] Invoice StreamLokal STR-FKT-11900; [B2] Balasan CS StreamLokal.',
                    'status' => 'sent',
                    'sent_at' => now()->subDays(15),
                ],
                'approval' => [
                    'decision' => 'approved',
                    'consent_checked' => true,
                    'consent_text' => 'AI menyusun, saya yang menyetujui dan mengirim',
                    'decided_at' => now()->subDays(15),
                ],
            ],
            [
                'case_number' => 'HK-2026-0008',
                'title' => 'Claim garansi headphone nirkabel baterai drop',
                'category' => 'warranty_claim',
                'rule_pack_slug' => 'garansi-ditolak',
                'status' => 'need_evidence',
                'merchant_name' => 'SuaraJernih Audio Dummy',
                'claim_amount' => 890000,
                'transaction_date' => '2026-08-20',
                'complaint_date' => '2026-12-22',
                'current_stage' => 'merchant',
                'deadline_at' => now()->addDays(10),
                'summary' => 'Baterai hanya bertahan 20 menit setelah pemakaian 4 bulan. Perlu menambahkan foto kartu garansi dan nota asli.',
                'facts' => [
                    'purchase_date' => '2026-08-20',
                    'issue' => 'Penurunan drastis kapasitas baterai dalam masa garansi',
                ],
                'citations' => [
                    ['rule_id' => 'R2', 'ref' => 'UU 8/1999 Pasal 25 ayat (1)–(2)'],
                ],
                'evidence' => [
                    ['kind' => 'receipt', 'title' => 'Struk Digital Pembelian', 'raw_text' => 'Headphone nirkabel Rp890.000 tanggal 20 Agu 2026.'],
                    ['kind' => 'chat', 'title' => 'Tanya Jawab CS Garansi', 'raw_text' => 'CS meminta foto nomor seri pada unit.'],
                ],
            ],
        ];

        foreach ($cases as $data) {
            $evidenceItems = $data['evidence'] ?? [];
            $complaintData = $data['complaint'] ?? null;
            $approvalData = $data['approval'] ?? null;
            $escalationItems = $data['escalations'] ?? [];

            unset($data['evidence'], $data['complaint'], $data['approval'], $data['escalations']);

            $case = DisputeCase::query()->updateOrCreate(
                ['case_number' => $data['case_number']],
                array_merge($data, [
                    'user_id' => $demoUser->id,
                    'currency' => 'IDR',
                ])
            );

            foreach ($evidenceItems as $ev) {
                Evidence::query()->updateOrCreate(
                    [
                        'dispute_case_id' => $case->id,
                        'title' => $ev['title'],
                    ],
                    [
                        'user_id' => $demoUser->id,
                        'kind' => $ev['kind'],
                        'raw_text' => $ev['raw_text'],
                        'masked_text' => $ev['raw_text'],
                        'is_verified' => true,
                    ]
                );
            }

            if ($complaintData !== null) {
                $complaint = Complaint::query()->updateOrCreate(
                    [
                        'dispute_case_id' => $case->id,
                        'version' => 1,
                    ],
                    [
                        'user_id' => $demoUser->id,
                        'recipient_stage' => $complaintData['recipient_stage'],
                        'recipient_name' => $complaintData['recipient_name'],
                        'subject' => $complaintData['subject'],
                        'body' => $complaintData['body'],
                        'status' => $complaintData['status'],
                        'citations' => $case->citations,
                        'llm_provider' => 'fallback',
                        'llm_model' => 'rule-template',
                        'latency_ms' => 120,
                        'sent_at' => $complaintData['sent_at'] ?? null,
                    ]
                );

                // Verifikasi independen agar seed berstatus siap-approval/terkirim memiliki verdict resmi & is_verified akurat
                app(VerifierService::class)->verify($complaint, persist: true);

                if ($approvalData !== null) {
                    Approval::query()->updateOrCreate(
                        [
                            'dispute_case_id' => $case->id,
                            'complaint_id' => $complaint->id,
                            'user_id' => $demoUser->id,
                        ],
                        [
                            'decision' => $approvalData['decision'],
                            'consent_checked' => $approvalData['consent_checked'],
                            'consent_text' => $approvalData['consent_text'],
                            'decided_at' => $approvalData['decided_at'],
                        ]
                    );
                }

                // Catat ke sandbox outbox untuk surat yang sudah terkirim
                if (($complaintData['status'] ?? null) === 'sent' || ! empty($complaintData['sent_at'])) {
                    $replyStatus = match ($case->status) {
                        'won' => 'refunded',
                        'lost' => 'rejected',
                        default => 'waiting',
                    };
                    $channel = in_array($complaint->recipient_stage, OutboxMessage::CHANNELS, true)
                        ? $complaint->recipient_stage
                        : 'merchant';

                    OutboxMessage::query()->updateOrCreate(
                        [
                            'dispute_case_id' => $case->id,
                            'complaint_id' => $complaint->id,
                            'channel' => $channel,
                        ],
                        [
                            'user_id' => $demoUser->id,
                            'recipient_name' => $complaint->recipient_name,
                            'complaint_version' => $complaint->version,
                            'subject' => $complaint->subject,
                            'body_summary' => mb_substr(trim((string) preg_replace('/\s+/', ' ', (string) $complaint->body)), 0, 320),
                            'sla_due_at' => $case->deadline_at,
                            'sent_at' => $complaint->sent_at ?? now(),
                            'reply_status' => $replyStatus,
                            'replied_at' => in_array($replyStatus, ['refunded', 'rejected'], true) ? $case->resolved_at : null,
                            'reply_note' => match ($replyStatus) {
                                'refunded' => 'SIMULASI: Dana dikembalikan penuh ke rekening pengguna.',
                                'rejected' => 'SIMULASI: Pengaduan ditolak oleh penerima.',
                                default => null,
                            },
                            'is_simulated' => true,
                            'recovered_amount' => $replyStatus === 'refunded' ? (int) $case->claim_amount : null,
                        ]
                    );
                }
            }

            foreach ($escalationItems as $esc) {
                Escalation::query()->updateOrCreate(
                    [
                        'dispute_case_id' => $case->id,
                        'stage' => $esc['stage'],
                        'level' => $esc['level'],
                    ],
                    [
                        'user_id' => $demoUser->id,
                        'recipient_name' => $esc['recipient_name'],
                        'status' => $esc['status'],
                        'sla_due_at' => $esc['sla_due_at'],
                        'sent_at' => $esc['sent_at'] ?? null,
                        'reply_summary' => $esc['reply_summary'] ?? null,
                    ]
                );
            }
        }
    }
}
