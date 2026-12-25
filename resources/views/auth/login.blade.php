<x-guest-layout>
    <div class="mb-5">
        <h1 class="font-display text-xl font-semibold text-ink">Masuk</h1>
        <p class="text-xs text-ink3 mt-1">Masuk untuk melanjutkan laporan hak konsumen kamu.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" class="text-ink2" />
            <x-text-input id="email" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" class="text-ink2" />
            <x-text-input id="password" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-2 pt-1">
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

        <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
            Masuk
        </button>

        @if (Route::has('register'))
            <p class="text-center text-sm text-ink2 pt-2 border-t border-line2">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-brass hover:underline">Daftar</a>
            </p>
        @endif
    </form>
</x-guest-layout>
