<x-admin-layout>
    <x-slot name="title">Pengguna - TemanAmerta</x-slot>
    <x-slot name="header">Pengguna</x-slot>

    <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
        <div class="border-b border-amerta-border px-5 py-4">
            <h2 class="font-display text-lg font-bold text-amerta-navy">Daftar pengguna</h2>
            <p class="mt-1 text-sm text-amerta-muted">{{ $penggunaList->count() }} akun terdaftar</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama</th>
                        <th class="px-5 py-3 font-semibold">Email</th>
                        <th class="px-5 py-3 font-semibold">Nomor telepon</th>
                        <th class="px-5 py-3 font-semibold">Peran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amerta-border">
                    @forelse ($penggunaList as $user)
                        <tr>
                            <td class="px-5 py-3 font-medium text-amerta-navy">{{ $user->nama }}</td>
                            <td class="px-5 py-3 text-amerta-secondary-text">{{ $user->email }}</td>
                            <td class="px-5 py-3 text-amerta-secondary-text">{{ $user->no_hp ?: '—' }}</td>
                            <td class="px-5 py-3"><span class="rounded-full bg-amerta-surface px-2.5 py-1 text-xs font-semibold text-amerta-navy">{{ ucfirst(strtolower($user->peran)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-amerta-muted">Belum ada pengguna terdaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-admin-layout>
