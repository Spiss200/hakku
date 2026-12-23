<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Ajukan Kasus Baru</h2></x-slot>
    <div class="py-8 max-w-2xl mx-auto px-4">
        <form action="{{ route('cases.store') }}" method="POST" enctype="multipart/form-data" class="bg-white border rounded-xl p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium">Judul</label>
                <input type="text" name="title" value="{{ old('title') }}" class="w-full rounded border-gray-300" required>
                @error('title') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Jenis Sengketa</label>
                <select name="category" class="w-full rounded border-gray-300">
                    @foreach ($rulePacks as $pack)
                        <option value="{{ $pack['category'] }}">{{ $pack['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Merchant / Penyedia</label>
                <input type="text" name="merchant_name" value="{{ old('merchant_name') }}" class="w-full rounded border-gray-300" required>
            </div>
            <div>
                <label class="block text-sm font-medium">Nominal Klaim (Rp)</label>
                <input type="number" name="claim_amount" value="{{ old('claim_amount') }}" class="w-full rounded border-gray-300" required>
            </div>
            <div>
                <label class="block text-sm font-medium">Kronologi</label>
                <textarea name="summary" rows="3" class="w-full rounded border-gray-300" required>{{ old('summary') }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium">Jenis Bukti Awal</label>
                <select name="evidence_kind" class="w-full rounded border-gray-300">
                    <option value="">(Kosongkan jika menyusul)</option>
                    <option value="receipt">Struk / Invoice</option>
                    <option value="chat">Chat / Email</option>
                    <option value="photo">Foto Bukti</option>
                    <option value="bank_statement">Mutasi Rekening</option>
                    <option value="invoice">Tagihan Langganan</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Judul Bukti</label>
                <input type="text" name="evidence_title" value="{{ old('evidence_title') }}" class="w-full rounded border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium">Teks Bukti</label>
                <textarea name="evidence_text" rows="2" class="w-full rounded border-gray-300">{{ old('evidence_text') }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium">Berkas Bukti (opsional)</label>
                <input type="file" name="evidence_file" class="w-full text-sm">
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-900 text-white rounded text-sm">Simpan Kasus</button>
        </form>
    </div>
</x-app-layout>
