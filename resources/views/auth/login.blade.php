<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>
    <div class="mb-6">
        <p class="text-label uppercase text-brass">Akses akun</p>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress mt-1">Masuk</h1>
        <p class="text-body text-ink2 mt-1">Masuk untuk melanjutkan laporan hak konsumen kamu.</p>
    </div>

    <div class="brass-rule mb-6" aria-hidden="true"></div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div class="hakku-field-group">
            <x-input-label for="email" value="Email" class="hakku-field-label text-label uppercase text-ink2" />
            <x-text-input id="email" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="hakku-field-group">
            <x-input-label for="password" value="Kata sandi" class="hakku-field-label text-label uppercase text-ink2" />
            <x-text-input id="password" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <label for="remember_me" class="inline-flex items-center min-h-[44px] cursor-pointer">
                <input id="remember_me" type="checkbox" class="w-4 h-4 rounded border-line text-deep shadow-sm focus:ring-brass" name="remember">
                <span class="ms-2 text-sm text-ink2">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="underline text-sm text-ink2 hover:text-ink rounded-md min-h-[44px] inline-flex items-center" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <button type="submit" class="hakku-btn-primary w-full min-h-[46px] px-5 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft">
            Masuk
        </button>

        @if (Route::has('register'))
            <p class="text-center text-sm text-ink2 pt-4 border-t border-hairline">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-brass hover:underline">Daftar</a>
            </p>
        @endif
    </form>
</x-guest-layout>
