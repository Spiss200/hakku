<x-guest-layout>
    <div class="mb-5">
        <h1 class="font-display text-xl font-semibold text-ink">Daftar</h1>
        <p class="text-xs text-ink3 mt-1">Buat akun untuk menyimpan laporan dan surat pengaduanmu.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" value="Nama lengkap" class="text-ink2" />
            <x-text-input id="name" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email" class="text-ink2" />
            <x-text-input id="email" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" class="text-ink2" />
            <x-text-input id="password" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" class="text-ink2" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
            Daftar
        </button>

        <p class="text-center text-sm text-ink2 pt-2 border-t border-line2">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-brass hover:underline">Masuk</a>
        </p>
    </form>
</x-guest-layout>
