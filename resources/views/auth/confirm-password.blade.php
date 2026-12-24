<x-guest-layout>
    <div class="mb-4 text-sm text-ink2">
        Ini area aman di aplikasi. Masukkan kembali kata sandi kamu sebelum melanjutkan.
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" value="Kata sandi" class="text-ink2" />
            <x-text-input id="password" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end">
            <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
                Lanjutkan
            </button>
        </div>
    </form>
</x-guest-layout>
