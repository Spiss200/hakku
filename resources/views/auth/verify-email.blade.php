<x-guest-layout>
    <x-slot name="title">Konfirmasi email</x-slot>
    <div class="mb-6">
        <p class="text-label uppercase text-brass">Konfirmasi email</p>
        <h1 class="font-display text-h1 font-semibold text-ink letterpress mt-1">Cek email kamu</h1>
        <p class="text-body text-ink2 mt-1.5">
            Terima kasih sudah mendaftar! Sebelum mulai, silakan konfirmasi alamat emailmu lewat tautan yang kami kirim. Jika email belum masuk, kami bisa kirimkan ulang.
        </p>
    </div>

    <div class="brass-rule mb-6" aria-hidden="true"></div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-3.5 rounded-ctrl bg-emerald/10 border border-emerald/30 font-medium text-sm text-emerald">
            Tautan konfirmasi baru sudah dikirim ke alamat email yang kamu daftarkan.
        </div>
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="min-h-[46px] px-5 py-3 rounded-ctrl bg-brass2 text-brassInk text-sm font-semibold hover:bg-brass3 shadow-soft transition-colors duration-150">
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
