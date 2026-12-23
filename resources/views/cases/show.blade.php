<x-app-layout>
    <x-slot name="title">{{ $case->case_number }}</x-slot>
    <x-slot name="pageTitle">{{ $case->case_number }} — {{ \Illuminate\Support\Str::limit($case->title, 54) }}</x-slot>
    <x-slot name="pageSubtitle">{{ $case->merchant_name ?: 'Merchant belum diisi' }} · Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</x-slot>

    @php
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $deadlineWib = $case->deadline_at?->copy()->setTimezone($tz);
        $verdictData = is_array($latestComplaint?->verification_result) ? $latestComplaint->verification_result : null;
        $verdictIssues = is_array($verdictData['issues'] ?? null) ? $verdictData['issues'] : [];
        $hasUnsentDraft = $latestComplaint && $latestComplaint->sent_at === null;
        $canApprove = in_array($case->status, ['approval', 'escalate_ready'], true) && $hasUnsentDraft && $hasPassingVerdict;
        $ladderSteps = $rulePack['escalation_ladder'] ?? [];
        $currentStageIdx = -1;
        foreach ($ladderSteps as $i => $stepItem) {
            if (($stepItem['channel'] ?? $stepItem['stage'] ?? null) === ($case->current_stage ?: 'merchant')) {
                $currentStageIdx = $i;
                break;
            }
        }
        $hasNextStage = isset($ladderSteps[$currentStageIdx + 1]);
        $canEscalate = $case->status === 'sent' && $hasNextStage;
        $canReject = in_array($case->status, ['approval', 'escalate_ready'], true) && $hasUnsentDraft;
        $canSendOnly = $canApprove && $hasHumanApproval;
        $initialTab = request()->query('tab', $latestComplaint ? 'draf' : 'ringkasan');
        if (!in_array($initialTab, ['ringkasan', 'draf', 'log', 'bukti'], true)) {
            $initialTab = 'ringkasan';
        }
    @endphp

    <div x-data="{ tab: @js($initialTab) }" class="space-y-6">
        {{-- Header Action Strip --}}
        <section class="bg-card border border-line rounded-hakku p-5 shadow-soft flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-lg bg-deep text-brass3">{{ $case->case_number }}</span>
                    <x-badge-status :status="$case->status" />
                    <span class="font-mono text-xs px-2.5 py-1 rounded-lg bg-paper2 border border-line text-ink2">
                        Tahap: {{ strtoupper($case->current_stage ?: 'merchant') }}
                    </span>
                    @if ($deadlineWib)
                        <span class="font-mono text-xs px-2.5 py-1 rounded-lg border {{ $deadlineWib->isPast() && !in_array($case->status, ['won', 'lost']) ? 'bg-red/10 text-red border-red/30 font-semibold' : 'bg-card2 text-ink2 border-line' }}">
                            SLA s.d. {{ $deadlineWib->format('d M Y') }} WIB
                        </span>
                    @endif
                </div>
                <h2 class="font-display text-xl sm:text-2xl font-semibold text-ink break-words">{{ $case->title }}</h2>
                <p class="text-sm text-ink2">
                    Merchant: <span class="font-medium text-ink">{{ $case->merchant_name ?: '-' }}</span> ·
                    Nilai klaim: <span class="font-mono font-semibold text-ink">Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="$dispatch('open-drawer', 'case-drawer')"
                    class="px-3.5 py-2 rounded-xl border border-line bg-card2 text-xs sm:text-sm font-medium text-ink hover:bg-paper2 transition-colors"
                >
                    Ringkasan Cepat
                </button>

                <form method="POST" action="{{ route('cases.run', $case->case_number) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-deep text-brass3 text-xs sm:text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
                        Jalankan Agen
                    </button>
                </form>

                @if ($canEscalate)
                    <form method="POST" action="{{ route('cases.escalate', $case->case_number) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-plum text-white text-xs sm:text-sm font-semibold hover:opacity-90 shadow-soft transition-colors">
                            Siapkan Eskalasi
                        </button>
                    </form>
                @endif
            </div>
        </section>

        {{-- Tangga Eskalasi --}}
        <x-escalation-ladder
            :ladder="$rulePack['escalation_ladder'] ?? []"
            :currentStage="$case->current_stage ?: 'merchant'"
            :escalations="$case->escalations"
        />

        {{-- Panel Tinjau & Setujui Eskalasi (H9.1) --}}
        @if ($case->status === 'escalate_ready')
            <section class="bg-card border-2 border-plum/40 rounded-hakku p-5 shadow-soft flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-[11px] font-bold uppercase px-2 py-0.5 rounded bg-plum text-white">
                            Tinjau &amp; Setujui Eskalasi
                        </span>
                        <span class="font-mono text-xs px-2 py-0.5 rounded bg-paper2 border border-line text-ink">
                            Tahap: {{ strtoupper($case->current_stage ?: 'platform') }}
                        </span>
                        @if ($hasUnsentDraft)
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded-full {{ $hasPassingVerdict ? 'bg-emerald/15 text-emerald border border-emerald/30' : 'bg-red/15 text-red border border-red/30' }}">
                                Draf v{{ $latestComplaint->version }} · {{ $hasPassingVerdict ? 'VERDICT: LOLOS' : 'PERLU VERIFIKASI' }}
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-ink2">
                        @if ($hasUnsentDraft)
                            Draf eskalasi ke kanal <strong>{{ strtoupper($latestComplaint->recipient_stage) }}</strong> telah disiapkan. Tinjau isinya terlebih dahulu; pengiriman tetap membutuhkan persetujuan dan centang izin Anda.
                        @else
                            Kasus siap dieskalasi ke tahap <strong>{{ strtoupper($case->current_stage) }}</strong>, namun belum ada draf eskalasi baru yang belum dikirim. Jalankan agen untuk menyusun draf.
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="tab = 'draf'"
                        class="px-3.5 py-2 rounded-xl border border-line bg-card2 text-xs font-semibold text-ink hover:bg-paper2 transition-colors"
                    >
                        Lihat Draf
                    </button>
                    @if ($canReject)
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'reject-modal')"
                            class="px-3.5 py-2 rounded-xl border border-red/35 bg-red/10 text-xs font-semibold text-red hover:bg-red/20 transition-colors"
                        >
                            Tolak
                        </button>
                    @endif
                    @if ($canSendOnly)
                        <form method="POST" action="{{ route('cases.send', $case->case_number) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald text-white text-xs font-semibold hover:opacity-90 shadow-soft transition-colors">
                                Kirim Eskalasi
                            </button>
                        </form>
                    @elseif ($hasUnsentDraft)
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'approve-modal')"
                            @disabled(!$canApprove)
                            class="px-4 py-2 rounded-xl text-xs font-semibold shadow-soft transition-colors {{ $canApprove ? 'bg-deep text-brass3 hover:bg-deep2' : 'bg-paper2 text-ink3 border border-line cursor-not-allowed' }}"
                        >
                            Setujui &amp; Kirim
                        </button>
                    @endif
                </div>
            </section>
        @endif

        {{-- Simulasi Balasan Penerima (Sandbox Demo) --}}
        @if ($case->status === 'sent')
            <section class="bg-card2 border border-amber/35 rounded-hakku p-4 sm:p-5 shadow-soft flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber text-white">SIMULASI</span>
                        <h3 class="text-sm font-semibold text-ink">Simulasi Balasan Penerima (Sandbox)</h3>
                    </div>
                    <p class="text-xs text-ink2">
                        Hanya simulasi demo (bukan balasan nyata). <strong>Dana kembali</strong> menandai menang &amp; mencatat nominal pulih; <strong>Ditolak</strong> menyiapkan tahap eskalasi &amp; draf baru tanpa mengirim.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                        @csrf
                        <input type="hidden" name="outcome" value="ok">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald text-white text-xs font-semibold hover:opacity-90 transition-colors">
                            Dana Kembali
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cases.reply', $case->case_number) }}">
                        @csrf
                        <input type="hidden" name="outcome" value="no">
                        <button type="submit" class="px-3.5 py-2 rounded-xl border border-red/35 bg-red/10 text-red text-xs font-semibold hover:bg-red/20 transition-colors">
                            Ditolak
                        </button>
                    </form>
                </div>
            </section>
        @elseif ($case->status === 'won' && !empty($case->facts['recovered_amount']))
            <section class="bg-emerald/10 border border-emerald/35 rounded-hakku p-4 text-sm text-ink flex flex-wrap items-center justify-between gap-2">
                <p>
                    <span class="font-semibold text-emerald">Kasus selesai (menang)</span>
                    @if (!empty($case->facts['simulated_reply']['is_simulated']))
                        <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber/20 text-amber ml-1">SIMULASI</span>
                    @endif
                    — nominal pulih tercatat:
                </p>
                <span class="font-mono font-bold text-emerald text-base">
                    Rp{{ number_format((int) $case->facts['recovered_amount'], 0, ',', '.') }}
                </span>
            </section>
        @endif

        {{-- Tab Navigation --}}
        <div role="tablist" aria-label="Detail kasus" class="flex flex-wrap gap-2 border-b border-line pb-3">
            @foreach (['ringkasan' => 'Ringkasan', 'draf' => 'Draf & Persetujuan', 'log' => 'Log Agen', 'bukti' => 'Bukti ('.$case->evidence->count().')'] as $key => $label)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === '{{ $key }}'"
                    @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-deep text-brass3 border-deep shadow-soft' : 'bg-card text-ink2 border-line hover:bg-paper2 hover:text-ink'"
                    class="px-4 py-2 rounded-xl border text-xs sm:text-sm font-semibold transition-colors"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- TAB 1: RINGKASAN --}}
        <section x-show="tab === 'ringkasan'" x-cloak role="tabpanel" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-5">
                <div class="bg-card border border-line rounded-hakku p-5 shadow-soft">
                    <h3 class="font-display text-lg font-semibold text-ink mb-2">Kronologi Kasus</h3>
                    <p class="text-sm text-ink2 leading-relaxed whitespace-pre-line">{{ $case->summary ?: 'Belum ada ringkasan kronologi.' }}</p>
                </div>

                @if (!empty($case->facts['missing_proofs']))
                    <div class="bg-amber/10 border border-amber/35 rounded-hakku p-4 text-sm text-ink">
                        <p class="font-semibold text-amber mb-1">Bukti wajib masih kurang:</p>
                        <p class="font-mono text-xs">{{ implode(', ', (array) $case->facts['missing_proofs']) }}</p>
                        <button type="button" @click="tab = 'bukti'" class="mt-2 text-xs font-semibold text-deep underline">
                            Tambah bukti sekarang →
                        </button>
                    </div>
                @endif

                <div class="bg-card border border-line rounded-hakku p-5 shadow-soft">
                    <h3 class="font-display text-lg font-semibold text-ink mb-3">Riwayat Persetujuan Manusia</h3>
                    @if ($case->approvals->isEmpty())
                        <p class="text-sm text-ink3">Belum ada catatan persetujuan atau penolakan manusia. Agen tidak pernah menulis tabel persetujuan.</p>
                    @else
                        <ul class="space-y-2.5">
                            @foreach ($case->approvals->sortByDesc('created_at') as $approval)
                                <li class="p-3 rounded-xl border border-line2 bg-card2 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold uppercase {{ $approval->decision === 'approved' ? 'text-emerald' : 'text-red' }}">
                                            {{ $approval->decision === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                        </span>
                                        <span class="font-mono text-ink3">
                                            {{ $approval->decided_at?->copy()->setTimezone($tz)->format('d M Y H:i') }} WIB
                                        </span>
                                    </div>
                                    @if ($approval->consent_text)
                                        <p class="text-ink2 italic">"{{ $approval->consent_text }}"</p>
                                    @endif
                                    @if ($approval->notes)
                                        <p class="text-ink2">Catatan: {{ $approval->notes }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <aside class="space-y-5">
                <div class="bg-card border border-line rounded-hakku p-5 shadow-soft space-y-3">
                    <h3 class="font-display text-base font-semibold text-ink">Korpus Aturan Aktif</h3>
                    @if ($rulePack)
                        <p class="text-sm font-semibold text-deep2">{{ $rulePack['name'] }}</p>
                        <p class="text-xs text-ink2">{{ $rulePack['description'] ?? '' }}</p>
                        <div class="pt-2 border-t border-line2">
                            <p class="text-[11px] font-mono uppercase text-ink3 mb-1">Bukti Wajib</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($rulePack['required_proofs'] ?? [] as $rp)
                                    <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-paper2 border border-line text-ink2">{{ $rp }}</span>
                                @endforeach
                            </div>
                        </div>
                        <p class="text-[11px] text-ink3 italic pt-2">
                            Catatan: isi aturan adalah ringkasan internal, bukan kutipan verbatim UU.
                        </p>
                    @else
                        <p class="text-xs text-ink3">Belum diklasifikasikan ke rule pack.</p>
                    @endif
                </div>
            </aside>
        </section>

        {{-- TAB 2: DRAF & GERBANG PERSETUJUAN (H7.4) --}}
        <section x-show="tab === 'draf'" x-cloak role="tabpanel" class="space-y-5">
            @if (!$latestComplaint)
                <x-empty-state
                    title="Belum ada draf pengaduan"
                    message="Lengkapi bukti wajib kasus ini lalu jalankan HakKuAgent untuk menyusun draf surat pengaduan."
                />
            @else
                {{-- Badge Verdict JUJUR --}}
                <div class="rounded-hakku border p-4 sm:p-5 shadow-soft {{ $hasPassingVerdict ? 'bg-emerald/10 border-emerald/35' : 'bg-red/10 border-red/35' }}">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-full {{ $hasPassingVerdict ? 'bg-emerald text-white' : 'bg-red text-white' }}">
                                    {{ $hasPassingVerdict ? 'VERDICT: LOLOS' : 'VERDICT: DITOLAK / PERLU VERIFIKASI' }}
                                </span>
                                <span class="font-mono text-xs text-ink2">Draf v{{ $latestComplaint->version }}</span>
                                @if ($latestComplaint->llm_provider)
                                    <span class="font-mono text-[11px] text-ink3">· sumber: {{ $latestComplaint->llm_provider }}</span>
                                @endif
                            </div>
                            <p class="text-xs text-ink2 mt-1.5">
                                @if ($hasPassingVerdict)
                                    Seluruh kutipan aturan, rujukan bukti, sumber klaim, masking data sensitif, dan kebersihan tag thinking terverifikasi independen.
                                @else
                                    Draf ini belum memiliki verdict lulus yang berlaku untuk isi saat ini. Perbaiki atau jalankan verifikasi ulang sebelum menyetujui.
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('cases.verify', $case->case_number) }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-2 rounded-xl border border-ink/20 bg-card text-xs font-semibold text-ink hover:bg-paper2 transition-colors">
                                    Verifikasi Ulang
                                </button>
                            </form>
                        </div>
                    </div>

                    @if (!empty($verdictIssues))
                        <ul class="mt-3 pt-3 border-t border-line2 space-y-1.5">
                            @foreach ($verdictIssues as $issue)
                                <li class="text-xs flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                                    <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded w-fit {{ ($issue['severity'] ?? '') === 'blocker' ? 'bg-red text-white' : 'bg-amber text-white' }}">
                                        {{ $issue['code'] ?? 'issue' }}
                                    </span>
                                    <span class="text-ink">{{ $issue['message'] ?? '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Surat Draf dengan citation-chip aman --}}
                <x-letter
                    :subject="$latestComplaint->subject"
                    :body="$latestComplaint->body"
                    :recipientName="$latestComplaint->recipient_name ?: ($case->merchant_name ?: '-')"
                    :recipientStage="$latestComplaint->recipient_stage ?: ($case->current_stage ?: 'merchant')"
                    :version="$latestComplaint->version"
                    :rulesMap="$rulesMap"
                    :evidenceMap="$evidenceMap"
                />

                {{-- Gerbang Tindakan Manusia --}}
                <div class="bg-card border border-line rounded-hakku p-5 shadow-soft flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-ink2 space-y-0.5">
                        <p class="font-semibold text-ink text-sm">Gerbang Persetujuan Manusia</p>
                        <p>
                            Kanal tujuan: <span class="font-mono font-semibold text-ink">{{ strtoupper($latestComplaint->recipient_stage ?: ($case->current_stage ?: 'merchant')) }}</span> ·
                            SLA: <span class="font-mono font-semibold text-ink">{{ $activeSlaDays }} hari</span> ·
                            Nominal: <span class="font-mono font-semibold text-ink">Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="$dispatch('open-modal', 'edit-draft-modal')"
                            class="px-4 py-2 rounded-xl border border-line bg-card2 text-xs sm:text-sm font-semibold text-ink hover:bg-paper2 transition-colors"
                        >
                            Edit Draf
                        </button>

                        @if ($canReject)
                            <button
                                type="button"
                                @click="$dispatch('open-modal', 'reject-modal')"
                                class="px-4 py-2 rounded-xl border border-red/35 bg-red/10 text-xs sm:text-sm font-semibold text-red hover:bg-red/20 transition-colors"
                            >
                                Tolak
                            </button>
                        @endif

                        @if ($canSendOnly)
                            <form method="POST" action="{{ route('cases.send', $case->case_number) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald text-white text-xs sm:text-sm font-semibold hover:opacity-90 shadow-soft transition-colors">
                                    Kirim Sekarang
                                </button>
                            </form>
                        @else
                            <button
                                type="button"
                                @click="$dispatch('open-modal', 'approve-modal')"
                                @disabled(!$canApprove)
                                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold shadow-soft transition-colors {{ $canApprove ? 'bg-deep text-brass3 hover:bg-deep2' : 'bg-paper2 text-ink3 border border-line cursor-not-allowed' }}"
                            >
                                Setujui &amp; Kirim
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        {{-- TAB 3: LOG AGEN --}}
        <section x-show="tab === 'log'" x-cloak role="tabpanel">
            <x-agent-log :logs="$case->tool_log ?? []" />
        </section>

        {{-- TAB 4: BUKTI --}}
        <section x-show="tab === 'bukti'" x-cloak role="tabpanel" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-4">
                @if ($case->evidence->isEmpty())
                    <x-empty-state
                        title="Belum ada bukti terlampir"
                        message="Tambahkan struk, riwayat chat, foto, atau mutasi rekening agar agen dapat menyusun draf yang sah."
                    />
                @else
                    @foreach ($case->evidence->values() as $idx => $ev)
                        <x-evidence-card :evidence="$ev" :label="'B'.($idx + 1)" :caseNumber="$case->case_number" />
                    @endforeach
                @endif
            </div>

            <aside class="bg-card border border-line rounded-hakku p-5 shadow-soft h-fit">
                <h3 class="font-display text-base font-semibold text-ink mb-1">Tambah Bukti</h3>
                <p class="text-xs text-ink3 mb-4">Tersimpan privat di <span class="font-mono">storage/app/private</span>.</p>

                <form method="POST" action="{{ route('evidence.store', $case->case_number) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label for="ev-kind" class="block text-xs font-medium text-ink2 mb-1">Jenis Bukti *</label>
                        <select id="ev-kind" name="kind" required class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass">
                            <option value="receipt">Struk / Nota (receipt)</option>
                            <option value="chat">Riwayat Chat (chat)</option>
                            <option value="photo">Foto Bukti (photo)</option>
                            <option value="bank_statement">Mutasi Bank (bank_statement)</option>
                            <option value="invoice">Invoice (invoice)</option>
                        </select>
                    </div>
                    <div>
                        <label for="ev-title" class="block text-xs font-medium text-ink2 mb-1">Judul Bukti *</label>
                        <input id="ev-title" name="title" type="text" required placeholder="Contoh: Foto Paket Rusak" class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass">
                    </div>
                    <div>
                        <label for="ev-text" class="block text-xs font-medium text-ink2 mb-1">Teks / Ringkasan Bukti</label>
                        <textarea id="ev-text" name="raw_text" rows="3" placeholder="Teks bukti dummy..." class="w-full rounded-xl border-line bg-card2 font-mono text-xs text-ink focus:border-brass focus:ring-brass"></textarea>
                    </div>
                    <div>
                        <label for="ev-file" class="block text-xs font-medium text-ink2 mb-1">Berkas (opsional, maks. 5 MB)</label>
                        <input id="ev-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.txt" class="w-full text-xs text-ink2 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-deep file:text-brass3">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                        Simpan Bukti
                    </button>
                </form>
            </aside>
        </section>
    </div>

    {{-- Drawer Ringkasan Cepat --}}
    <x-drawer name="case-drawer" :title="$case->case_number" :subtitle="$case->title">
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <x-badge-status :status="$case->status" />
                <span class="font-mono text-xs px-2.5 py-1 rounded-full bg-paper2 border border-line text-ink2">
                    Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}
                </span>
            </div>
            <div class="p-4 rounded-xl bg-card2 border border-line2 text-sm text-ink2 leading-relaxed">
                {{ $case->summary }}
            </div>
            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-ink3 mb-2">Log Terbaru</h3>
                <x-agent-log :logs="$case->tool_log ?? []" />
            </div>
        </div>
    </x-drawer>

    {{-- Modal Konfirmasi Persetujuan (Checkbox WAJIB) --}}
    @if ($latestComplaint)
        <x-modal name="approve-modal" maxWidth="lg">
            <form
                method="POST"
                action="{{ route('cases.approve', $case->case_number) }}"
                x-data="{ consent: false }"
                class="p-6 space-y-5"
            >
                @csrf
                <input type="hidden" name="complaint_id" value="{{ $latestComplaint->id }}">
                <input type="hidden" name="and_send" value="1">

                <div>
                    <p class="font-mono text-[11px] uppercase tracking-wider text-brass font-semibold">Konfirmasi Pengiriman Manusia</p>
                    <h2 class="font-display text-xl font-semibold text-ink mt-1">Setujui &amp; Kirim Draf v{{ $latestComplaint->version }}</h2>
                    <p class="text-sm text-ink2 mt-1">
                        Pastikan Anda telah memeriksa seluruh isi surat, nominal klaim, dan chip rujukan aturan/bukti sebelum mengirim.
                    </p>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-xl bg-card2 border border-line text-xs">
                    <div>
                        <dt class="text-ink3">Kanal Tujuan</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">{{ strtoupper($latestComplaint->recipient_stage ?: ($case->current_stage ?: 'merchant')) }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">SLA Tahap Ini</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">{{ $activeSlaDays }} hari</dd>
                    </div>
                    <div>
                        <dt class="text-ink3">Nilai Klaim</dt>
                        <dd class="font-mono font-semibold text-ink mt-0.5">Rp{{ number_format((int) $case->claim_amount, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <label class="flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-colors" :class="consent ? 'border-emerald bg-emerald/10' : 'border-line bg-paper2/60'">
                    <input
                        type="checkbox"
                        name="consent"
                        value="1"
                        x-model="consent"
                        class="mt-0.5 rounded border-line text-emerald focus:ring-emerald"
                    >
                    <span class="text-sm font-semibold text-ink leading-snug">
                        AI menyusun, saya yang menyetujui dan mengirim.
                    </span>
                </label>

                <div>
                    <label for="approve-notes" class="block text-xs font-medium text-ink2 mb-1">Catatan (opsional)</label>
                    <input id="approve-notes" name="notes" type="text" placeholder="Catatan singkat untuk arsip persetujuan" class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass">
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-line2">
                    <button type="button" @click="$dispatch('close-modal', 'approve-modal')" class="px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="!consent"
                        :class="consent ? 'bg-emerald text-white hover:opacity-90 cursor-pointer' : 'bg-paper2 text-ink3 border border-line cursor-not-allowed'"
                        class="px-5 py-2 rounded-xl text-sm font-semibold shadow-soft transition-colors"
                    >
                        Konfirmasi Setujui &amp; Kirim
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Edit Draf (versi naik, verdict lama hangus) --}}
        <x-modal name="edit-draft-modal" maxWidth="2xl">
            <form method="POST" action="{{ route('cases.draft.update', $case->case_number) }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <h2 class="font-display text-xl font-semibold text-ink">Edit Draf Pengaduan</h2>
                    <p class="text-xs text-amber mt-1 font-medium">
                        Menyimpan perubahan akan menaikkan versi menjadi v{{ $latestComplaint->version + 1 }} dan membatalkan verdict lama (wajib verifikasi ulang).
                    </p>
                </div>
                <div>
                    <label for="draft-subject" class="block text-xs font-medium text-ink2 mb-1">Subjek Surat *</label>
                    <input id="draft-subject" name="subject" type="text" required value="{{ $latestComplaint->subject }}" class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass">
                </div>
                <div>
                    <label for="draft-body" class="block text-xs font-medium text-ink2 mb-1">Isi Surat *</label>
                    <textarea id="draft-body" name="body" rows="8" required class="w-full rounded-xl border-line bg-card2 font-mono text-xs text-ink focus:border-brass focus:ring-brass">{{ $latestComplaint->body }}</textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-line2">
                    <button type="button" @click="$dispatch('close-modal', 'edit-draft-modal')" class="px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2">
                        Simpan sebagai v{{ $latestComplaint->version + 1 }}
                    </button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Tolak Draf --}}
        <x-modal name="reject-modal" maxWidth="md">
            <form method="POST" action="{{ route('cases.reject', $case->case_number) }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink">Tolak Draf v{{ $latestComplaint->version }}</h2>
                    <p class="text-xs text-ink2 mt-1">Draf akan dikembalikan ke status Penyusunan Draf untuk diperbaiki.</p>
                </div>
                <div>
                    <label for="reject-notes" class="block text-xs font-medium text-ink2 mb-1">Alasan penolakan</label>
                    <textarea id="reject-notes" name="notes" rows="3" placeholder="Jelaskan bagian yang perlu diperbaiki..." class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-line2">
                    <button type="button" @click="$dispatch('close-modal', 'reject-modal')" class="px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-red text-white text-sm font-semibold hover:opacity-90">
                        Tolak Draf
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
