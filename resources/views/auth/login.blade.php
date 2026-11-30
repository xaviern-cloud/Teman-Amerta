<x-layouts.app title="Masuk · TemanAmerta">
    <section class="mx-auto max-w-md rounded-xl border border-amerta-border bg-amerta-surface p-6 shadow-neo-sm sm:p-8">
        <h1 class="font-display text-3xl font-bold">Masuk ke akun</h1>
        <p class="mt-2 text-sm leading-relaxed text-amerta-secondary-text">Masuk untuk memesan perlengkapan dan melihat pesananmu.</p>
        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <x-account-field name="email" type="email" label="Email" autocomplete="email" placeholder="nama@contoh.com" />
            <x-account-field name="password" type="password" label="Kata sandi" autocomplete="current-password" />
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="rounded border-amerta-border text-amerta-primary focus:ring-amerta-primary"> Ingat saya</label>
            <x-button type="submit" class="w-full">Masuk</x-button>
        </form>
        <p class="mt-6 border-t border-amerta-border pt-4 text-center text-sm">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-amerta-primary underline underline-offset-4">Daftar</a></p>
    </section>
</x-layouts.app>
