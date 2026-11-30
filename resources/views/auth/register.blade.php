<x-layouts.app title="Daftar · TemanAmerta">
    <section class="mx-auto max-w-md rounded-xl border border-amerta-border bg-amerta-surface p-6 shadow-neo-sm sm:p-8">
        <h1 class="font-display text-3xl font-bold">Buat akun</h1>
        <p class="mt-2 text-sm leading-relaxed text-amerta-secondary-text">Daftar untuk memesan perlengkapan AMERTA.</p>
        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            <x-account-field name="nama" label="Nama lengkap" autocomplete="name" maxlength="150" />
            <x-account-field name="email" type="email" label="Email" autocomplete="email" placeholder="nama@contoh.com" />
            <x-account-field name="no_hp" type="tel" label="Nomor WhatsApp" autocomplete="tel" maxlength="15" />
            <x-account-field name="password" type="password" label="Kata sandi" autocomplete="new-password" hint="Minimal 8 karakter, termasuk huruf besar, huruf kecil, angka, dan simbol." />
            <x-account-field name="password_confirmation" type="password" label="Ulangi kata sandi" autocomplete="new-password" />
            <x-button type="submit" class="w-full">Buat akun</x-button>
        </form>
        <p class="mt-6 border-t border-amerta-border pt-4 text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-amerta-primary underline underline-offset-4">Masuk</a></p>
    </section>
</x-layouts.app>
