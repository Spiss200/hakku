<x-guest-layout>
    <x-slot name="title">Daftar</x-slot>
    <div class="mb-6">
        <p class="text-label uppercase text-brass">Akun baru</p>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress mt-1">Daftar</h1>
        <p class="text-body text-ink2 mt-1">Buat akun untuk menyimpan laporan dan surat pengaduanmu.</p>
    </div>

    <div class="brass-rule mb-6" aria-hidden="true"></div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" value="Nama lengkap" class="text-label uppercase text-ink2" />
            <x-text-input id="name" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email" class="text-label uppercase text-ink2" />
            <x-text-input id="email" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" class="text-label uppercase text-ink2" />
            <x-text-input id="password" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" class="text-label uppercase text-ink2" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[46px] px-5 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft transition-colors duration-150">
            Daftar
        </button>

        <p class="text-center text-sm text-ink2 pt-4 border-t border-hairline">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-brass hover:underline">Masuk</a>
        </p>
    </form>
</x-guest-layout>
