<nav class="flex flex-wrap gap-2" aria-label="Pengalaman pelanggan">
    @foreach (['overview' => 'Ringkasan', 'reviews' => 'Ulasan produk', 'feedback' => 'Feedback layanan'] as $page => $label)
        <a href="{{ route('admin.pengalaman.'.$page) }}" @if(request()->routeIs('admin.pengalaman.'.$page)) aria-current="page" @endif
            class="rounded-lg border border-amerta-border px-3 py-2 text-sm font-semibold hover:bg-amerta-soft aria-[current=page]:bg-amerta-soft aria-[current=page]:text-amerta-primary">{{ $label }}</a>
    @endforeach
    <a href="{{ route('admin.produk.analytics') }}" class="rounded-lg border border-amerta-border px-3 py-2 text-sm font-semibold hover:bg-amerta-soft">Analitik produk</a>
</nav>
@if (session('success'))<p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('success') }}</p>@endif
@if ($errors->any())<p class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>@endif
