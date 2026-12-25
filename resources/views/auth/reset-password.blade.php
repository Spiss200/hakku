<x-guest-layout>
    <div class="mb-5">
        <h1 class="font-display text-xl font-semibold text-ink">Atur ulang kata sandi</h1>
        <p class="text-xs text-ink3 mt-1">Pilih kata sandi baru yang kuat untuk akunmu.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="Email" class="text-ink2" />
            <x-text-input id="email" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi baru" class="text-ink2" />
            <x-text-input id="password" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi baru" class="text-ink2" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 shadow-soft transition-colors">
            Simpan kata sandi baru
        </button>
    </form>
</x-guest-layout>
