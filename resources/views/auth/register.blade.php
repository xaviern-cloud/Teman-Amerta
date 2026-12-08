<x-layouts.app title="Daftar · TemanAmerta">
    <section class="mx-auto max-w-md rounded-xl border border-amerta-border bg-amerta-surface p-6 shadow-neo-sm sm:p-8">
        <h1 class="font-display text-3xl font-bold">Buat akun</h1>
        <p class="mt-2 text-sm leading-relaxed text-amerta-secondary-text">Daftar untuk memesan perlengkapan AMERTA.</p>
        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4"
            x-data="{
                pw: '',
                confirm: '',
                get rules() {
                    return [
                        { label: 'Minimal 8 karakter', ok: this.pw.length >= 8 },
                        { label: 'Huruf besar (A–Z)', ok: /[A-Z]/.test(this.pw) },
                        { label: 'Huruf kecil (a–z)', ok: /[a-z]/.test(this.pw) },
                        { label: 'Angka (0–9)', ok: /[0-9]/.test(this.pw) },
                        { label: 'Simbol (!@#$...)', ok: /[^A-Za-z0-9]/.test(this.pw) },
                    ];
                },
                get passedCount() {
                    return this.rules.filter(r => r.ok).length;
                },
                get allValid() {
                    return this.passedCount === this.rules.length;
                },
                get matchesConfirm() {
                    return this.confirm.length > 0 && this.pw === this.confirm;
                }
            }">
            @csrf
            <x-account-field name="nama" label="Nama lengkap" autocomplete="name" maxlength="150" />
            <x-account-field name="email" type="email" label="Email" autocomplete="email" placeholder="nama@contoh.com" />
            <x-account-field name="no_hp" type="tel" label="Nomor WhatsApp" autocomplete="tel" maxlength="15" />
            <x-account-field name="password" type="password" label="Kata sandi" autocomplete="new-password" x-model="pw" />

            <div class="rounded-lg border border-amerta-border bg-white p-3.5 text-xs space-y-2.5" aria-live="polite">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-amerta-navy">Syarat kata sandi</span>
                    <span class="font-bold transition-colors"
                        :class="allValid ? 'text-emerald-700' : 'text-amerta-muted'"
                        x-text="allValid ? 'Semua syarat terpenuhi ✓' : passedCount + '/5 terpenuhi'"></span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-amerta-surface">
                    <div class="h-full rounded-full transition-all duration-300"
                        :class="allValid ? 'bg-emerald-600' : (passedCount >= 3 ? 'bg-amber-500' : 'bg-amerta-primary')"
                        :style="'width: ' + (passedCount * 20) + '%'"></div>
                </div>
                <ul class="grid grid-cols-1 gap-1 sm:grid-cols-2">
                    <template x-for="rule in rules" :key="rule.label">
                        <li class="flex items-center gap-1.5 transition-colors"
                            :class="rule.ok ? 'font-semibold text-emerald-700' : 'text-amerta-muted'">
                            <span aria-hidden="true" x-text="rule.ok ? '✓' : '○'"></span>
                            <span x-text="rule.label"></span>
                        </li>
                    </template>
                </ul>
            </div>

            <x-account-field name="password_confirmation" type="password" label="Ulangi kata sandi" autocomplete="new-password" x-model="confirm" />
            <p x-show="confirm.length > 0" x-cloak class="text-xs font-semibold"
                :class="matchesConfirm ? 'text-emerald-700' : 'text-red-700'"
                x-text="matchesConfirm ? 'Konfirmasi kata sandi cocok ✓' : 'Konfirmasi kata sandi belum cocok'"></p>

            <x-button type="submit" class="w-full">Buat akun</x-button>
        </form>
        <p class="mt-6 border-t border-amerta-border pt-4 text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-amerta-primary underline underline-offset-4">Masuk</a></p>
    </section>
</x-layouts.app>
