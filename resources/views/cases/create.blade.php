<x-app-layout>
    <x-slot name="title">Lapor masalah</x-slot>
    <x-slot name="pageTitle">Lapor masalah</x-slot>
    <x-slot name="pageSubtitle">Ceritakan masalahnya dengan data contoh (dummy) saja, tanpa data pribadi asli.</x-slot>

    <div class="max-w-3xl">
        <form method="POST" action="{{ route('cases.store') }}" enctype="multipart/form-data" class="surface-l1 p-5 sm:p-7 space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-medium text-ink mb-1">Judul masalah *</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        required
                        value="{{ old('title') }}"
                        placeholder="Contoh: Minta uang kembali karena layar laptop retak"
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                </div>

                <div>
                    <label for="category" class="block text-sm font-medium text-ink mb-1">Jenis masalah *</label>
                    <select
                        id="category"
                        name="category"
                        required
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                        <option value="">-- Pilih jenis --</option>
                        @foreach ($rulePacks as $pack)
                            <option value="{{ $pack['category'] }}" @selected(old('category') === $pack['category'])>
                                {{ $pack['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="claim_amount" class="block text-sm font-medium text-ink mb-1">Jumlah uang yang diminta (Rp) *</label>
                    <input
                        id="claim_amount"
                        name="claim_amount"
                        type="number"
                        min="1000"
                        required
                        value="{{ old('claim_amount') }}"
                        placeholder="850000"
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 font-mono text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                </div>

                <div>
                    <label for="merchant_name" class="block text-sm font-medium text-ink mb-1">Nama penjual / bank / platform *</label>
                    <input
                        id="merchant_name"
                        name="merchant_name"
                        type="text"
                        required
                        value="{{ old('merchant_name') }}"
                        placeholder="Contoh: Toko Nusantara (Fiktif)"
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                </div>

                <div>
                    <label for="order_ref" class="block text-sm font-medium text-ink mb-1">Nomor pesanan / transaksi</label>
                    <input
                        id="order_ref"
                        name="order_ref"
                        type="text"
                        value="{{ old('order_ref') }}"
                        placeholder="Contoh: INV-FKT-12345"
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 font-mono text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                </div>

                <div>
                    <label for="transaction_date" class="block text-sm font-medium text-ink mb-1">Tanggal transaksi</label>
                    <input
                        id="transaction_date"
                        name="transaction_date"
                        type="date"
                        value="{{ old('transaction_date') }}"
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 font-mono text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                    <p class="text-[11px] text-ink3 mt-1">Acuan 7 hari UU 8/1999 Pasal 19 ayat (3) dihitung dari tanggal ini.</p>
                </div>

                <div>
                    <label for="complaint_date" class="block text-sm font-medium text-ink mb-1">Tanggal pengaduan</label>
                    <input
                        id="complaint_date"
                        name="complaint_date"
                        type="date"
                        value="{{ old('complaint_date', now('Asia/Jakarta')->toDateString()) }}"
                        class="w-full min-h-[44px] rounded-xl border-line bg-card2 font-mono text-sm text-ink focus:border-brass focus:ring-brass"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="summary" class="block text-sm font-medium text-ink mb-1">Ceritakan kronologinya *</label>
                    <textarea
                        id="summary"
                        name="summary"
                        rows="4"
                        required
                        placeholder="Jelaskan apa yang terjadi secara singkat dan jelas..."
                        class="w-full rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                    >{{ old('summary') }}</textarea>
                </div>
            </div>

            <div class="pt-5 border-t border-line2 space-y-4">
                <div>
                    <h2 class="font-display text-base font-semibold text-ink">Bukti awal (opsional)</h2>
                    <p class="text-xs text-ink3">Berkas disimpan secara privat dan hanya bisa dibuka oleh kamu sendiri.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="evidence_kind" class="block text-xs font-medium text-ink2 mb-1">Jenis bukti</label>
                        <select
                            id="evidence_kind"
                            name="evidence_kind"
                            class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                        >
                            <option value="">-- Pilih jenis bukti --</option>
                            <option value="receipt" @selected(old('evidence_kind') === 'receipt')>Struk / Nota</option>
                            <option value="chat" @selected(old('evidence_kind') === 'chat')>Tangkapan chat</option>
                            <option value="photo" @selected(old('evidence_kind') === 'photo')>Foto barang</option>
                            <option value="bank_statement" @selected(old('evidence_kind') === 'bank_statement')>Mutasi bank</option>
                            <option value="invoice" @selected(old('evidence_kind') === 'invoice')>Tagihan / Invoice</option>
                        </select>
                    </div>

                    <div>
                        <label for="evidence_title" class="block text-xs font-medium text-ink2 mb-1">Nama bukti</label>
                        <input
                            id="evidence_title"
                            name="evidence_title"
                            type="text"
                            value="{{ old('evidence_title') }}"
                            placeholder="Contoh: Nota pembelian"
                            class="w-full min-h-[44px] rounded-xl border-line bg-card2 text-sm text-ink focus:border-brass focus:ring-brass"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <label for="evidence_text" class="block text-xs font-medium text-ink2 mb-1">Isi bukti (tempel teksnya)</label>
                        <textarea
                            id="evidence_text"
                            name="evidence_text"
                            rows="3"
                            placeholder="Tempel teks bukti contoh (nomor sensitif otomatis disamarkan saat surat disusun)."
                            class="w-full rounded-xl border-line bg-card2 font-mono text-xs text-ink focus:border-brass focus:ring-brass"
                        >{{ old('evidence_text') }}</textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="evidence_file" class="block text-xs font-medium text-ink2 mb-1">Unggah berkas (PDF / JPG / PNG / TXT, maks. 5 MB)</label>
                        <input
                            id="evidence_file"
                            name="evidence_file"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.txt"
                            class="w-full min-h-[44px] text-xs text-ink2 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-deep file:text-brass3 hover:file:bg-deep2"
                        >
                    </div>
                </div>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-line2">
                <a href="{{ route('cases.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                    Batal
                </a>
                <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
                    Simpan laporan
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
