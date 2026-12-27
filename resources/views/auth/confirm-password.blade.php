<x-guest-layout>
    <x-slot name="title">Konfirmasi kata sandi</x-slot>
    <div class="mb-6">
        <p class="text-label uppercase text-brass">Verifikasi keamanan</p>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress mt-1">Konfirmasi kata sandi</h1>
        <p class="text-body text-ink2 mt-1.5">
            Ini area aman di aplikasi. Masukkan kembali kata sandi kamu sebelum melanjutkan.
        </p>
    </div>

    <div class="brass-rule mb-6" aria-hidden="true"></div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" value="Kata sandi" class="text-label uppercase text-ink2" />
            <x-text-input id="password" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[46px] px-5 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft transition-colors duration-150">
            Lanjutkan
        </button>
    </form>
</x-guest-layout>
