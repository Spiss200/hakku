<x-guest-layout>
    <x-slot name="title">Lupa kata sandi</x-slot>
    <div class="mb-6">
        <p class="text-label uppercase text-brass">Pemulihan akun</p>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress mt-1">Lupa kata sandi?</h1>
        <p class="text-body text-ink2 mt-1.5">
            Tidak masalah. Masukkan alamat email akunmu dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    <div class="brass-rule mb-6" aria-hidden="true"></div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" class="text-label uppercase text-ink2" />
            <x-text-input id="email" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[46px] px-5 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft transition-colors duration-150">
            Kirim tautan reset kata sandi
        </button>

        <p class="text-center text-sm text-ink2 pt-3 border-t border-hairline">
            <a href="{{ route('login') }}" class="underline hover:text-ink min-h-[44px] inline-flex items-center">Kembali ke halaman Masuk</a>
        </p>
    </form>
</x-guest-layout>
