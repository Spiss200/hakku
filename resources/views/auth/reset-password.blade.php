<x-guest-layout>
    <x-slot name="title">Atur ulang kata sandi</x-slot>
    <div class="mb-6">
        <p class="text-label uppercase text-brass">Keamanan akun</p>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress mt-1">Atur ulang kata sandi</h1>
        <p class="text-body text-ink2 mt-1">Pilih kata sandi baru yang kuat untuk akunmu.</p>
    </div>

    <div class="brass-rule mb-6" aria-hidden="true"></div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="Email" class="text-label uppercase text-ink2" />
            <x-text-input id="email" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi baru" class="text-label uppercase text-ink2" />
            <x-text-input id="password" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi baru" class="text-label uppercase text-ink2" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full min-h-[46px] rounded-ctrl border-line bg-card2 text-base md:text-sm text-ink focus:border-brass focus:ring-brass" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full min-h-[46px] px-5 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft transition-colors duration-150">
            Simpan kata sandi baru
        </button>
    </form>
</x-guest-layout>
