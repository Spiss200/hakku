<section class="space-y-5">
    <header>
        <h2 class="font-display text-lg font-semibold text-ink">
            Hapus akun
        </h2>
        <p class="mt-1 text-sm text-ink2">
            Jika akun dihapus, seluruh laporan dan data di dalamnya akan dihapus permanen.
        </p>
    </header>

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="min-h-[44px] px-4 py-2 rounded-xl bg-red text-white text-sm font-semibold hover:opacity-90 transition-colors"
    >
        Hapus akun
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 space-y-4">
            @csrf
            @method('delete')

            <h2 class="font-display text-lg font-semibold text-ink">
                Yakin ingin menghapus akun kamu?
            </h2>

            <p class="text-sm text-ink2">
                Masukkan kata sandi kamu untuk mengonfirmasi penghapusan akun secara permanen.
            </p>

            <div>
                <x-input-label for="password" value="Kata sandi" class="sr-only" />
                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full min-h-[44px] border-line bg-card2 text-ink focus:border-brass focus:ring-brass"
                    placeholder="Kata sandi"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-line2">
                <button type="button" x-on:click="$dispatch('close')" class="min-h-[44px] px-4 py-2 rounded-xl border border-line bg-card2 text-sm font-medium text-ink2 hover:bg-paper2">
                    Batal
                </button>
                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-red text-white text-sm font-semibold hover:opacity-90">
                    Hapus akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
