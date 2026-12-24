<x-guest-layout>
    <div class="mb-4">
        <h1 class="font-display text-xl font-semibold text-ink">Lupa kata sandi?</h1>
        <p class="text-sm text-ink2 mt-1">
            Tidak masalah. Masukkan alamat email akunmu dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" class="text-ink2" />
            <x-text-input id="email" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
            Kirim tautan reset kata sandi
        </button>

        <p class="text-center text-sm text-ink2">
            <a href="{{ route('login') }}" class="underline hover:text-ink">Kembali ke halaman Masuk</a>
        </p>
    </form>
</x-guest-layout>
