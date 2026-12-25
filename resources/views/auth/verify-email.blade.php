<x-guest-layout>
    <div class="mb-4 text-sm text-ink2">
        Terima kasih sudah mendaftar! Sebelum mulai, silakan konfirmasi alamat emailmu lewat tautan yang kami kirim. Jika email belum masuk, kami bisa kirimkan ulang.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-emerald">
            Tautan konfirmasi baru sudah dikirim ke alamat email yang kamu daftarkan.
        </div>
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-deep text-brass3 text-sm font-semibold hover:bg-deep2 transition-colors">
                Kirim ulang email konfirmasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="min-h-[44px] px-3 underline text-sm text-ink2 hover:text-ink rounded-md">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
