<x-app-layout>
    <x-slot name="title">Profil</x-slot>
    <x-slot name="pageTitle">Profil akun</x-slot>
    <x-slot name="pageSubtitle">Kelola nama, alamat email, dan kata sandi akun kamu.</x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="p-5 sm:p-6 bg-card border border-line rounded-hakku shadow-soft">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-5 sm:p-6 bg-card border border-line rounded-hakku shadow-soft">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-5 sm:p-6 bg-card border border-line rounded-hakku shadow-soft">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
