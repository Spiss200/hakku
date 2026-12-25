<section>
    <header>
        <h2 class="font-display text-lg font-semibold text-ink">
            Informasi profil
        </h2>
        <p class="mt-1 text-sm text-ink2">
            Perbarui nama tampilan dan alamat email akun kamu.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama lengkap" class="text-ink2" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" class="text-ink2" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-ink2">
                        Alamat emailmu belum dikonfirmasi.
                        <button form="send-verification" class="underline text-sm text-ink hover:text-brass">
                            Kirim ulang email konfirmasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-emerald">
                            Tautan konfirmasi baru telah dikirim ke alamat emailmu.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                Simpan
            </button>

            @if (session('status') === 'profile-updated')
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
