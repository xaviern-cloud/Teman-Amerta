<x-layouts.app title="Profil - TemanAmerta">
    <section class="mx-auto max-w-3xl space-y-6">
        <header>
            <h1 class="font-display text-3xl font-bold text-amerta-navy">Pengaturan profil</h1>
            <p class="mt-2 text-sm text-amerta-muted">Perbarui informasi akun dan kata sandimu.</p>
        </header>

        @if (session('status') === 'profile-updated')
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">Profil berhasil diperbarui.</div>
        @elseif (session('status') === 'password-updated')
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">Kata sandi berhasil diperbarui.</div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            @csrf
            @method('PATCH')
            <div>
                <h2 class="font-display text-lg font-bold text-amerta-navy">Informasi akun</h2>
                <p class="mt-1 text-sm text-amerta-muted">Data ini digunakan untuk mengenali akunmu.</p>
            </div>

            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Nama lengkap</span>
                <input name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="150" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                @error('nama')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                @error('email')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Nomor telepon</span>
                <input name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" required maxlength="15" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                @error('no_hp')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>
            <x-button type="submit">Simpan profil</x-button>
        </form>

        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            @csrf
            @method('PUT')
            <div>
                <h2 class="font-display text-lg font-bold text-amerta-navy">Ubah kata sandi</h2>
                <p class="mt-1 text-sm text-amerta-muted">Gunakan minimal 8 karakter.</p>
            </div>
            @if ($errors->updatePassword->any())
                <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $errors->updatePassword->first() }}</div>
            @endif
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Kata sandi saat ini</span>
                <input type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
            </label>
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Kata sandi baru</span>
                <input type="password" name="password" required autocomplete="new-password" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
            </label>
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Konfirmasi kata sandi baru</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
            </label>
            <x-button type="submit">Perbarui kata sandi</x-button>
        </form>

        <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-4 rounded-xl border border-red-200 bg-white p-5 sm:p-6">
            @csrf
            @method('DELETE')
            <div>
                <h2 class="font-display text-lg font-bold text-red-700">Hapus akun</h2>
                <p class="mt-1 text-sm text-amerta-muted">Tindakan ini menghapus akunmu dan mengeluarkanmu dari aplikasi.</p>
            </div>
            @if ($errors->userDeletion->any())
                <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $errors->userDeletion->first() }}</div>
            @endif
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Konfirmasi kata sandi</span>
                <input type="password" name="password" required autocomplete="current-password" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-red-500 focus:outline-none focus:ring-[3px] focus:ring-red-500/10">
            </label>
            <button type="submit" onclick="return confirm('Hapus akun ini?')" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">Hapus akun</button>
        </form>
    </section>
</x-layouts.app>
