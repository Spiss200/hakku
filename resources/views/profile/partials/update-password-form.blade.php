<section>
    <header>
        <h2 class="font-display text-lg font-semibold text-ink">
            Ubah kata sandi
        </h2>
        <p class="mt-1 text-sm text-ink2">
            Gunakan kata sandi yang panjang dan unik agar akun tetap aman.
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="Kata sandi saat ini" class="text-ink2" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="Kata sandi baru" class="text-ink2" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Ulangi kata sandi baru" class="text-ink2" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                Simpan
            </button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-emerald"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
