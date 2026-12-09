<div id="amerta-route-skeleton" data-active-variant="catalog" aria-hidden="true">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 pb-28 sm:px-6 md:pb-12 lg:px-8 lg:py-12">
        {{-- Home Skeleton --}}
        <div data-skeleton-panel="home" class="space-y-8">
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-7">
                    <span class="skeleton-pill h-6 w-44"></span>
                    <div class="skeleton-text h-10 w-4/5"></div>
                    <div class="skeleton-text h-10 w-3/5"></div>
                    <div class="skeleton-text h-4 w-full"></div>
                    <div class="flex gap-3 pt-2">
                        <div class="skeleton-box h-11 w-44"></div>
                        <div class="skeleton-box h-11 w-40"></div>
                    </div>
                </div>
                <div class="lg:col-span-5">
                    <div class="skeleton-card space-y-4 p-5">
                        <span class="skeleton-pill h-6 w-28"></span>
                        <div class="skeleton-text h-6 w-3/4"></div>
                        <div class="skeleton-box h-16 w-full"></div>
                        <div class="skeleton-box h-3 w-full"></div>
                    </div>
                </div>
            </div>
            <div class="skeleton-card flex flex-wrap items-center justify-between gap-4 p-4">
                <div class="flex-1 space-y-2">
                    <div class="skeleton-text h-5 w-52"></div>
                    <div class="skeleton-box h-2.5 w-full"></div>
                </div>
                <div class="skeleton-box h-10 w-40"></div>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <x-skeletons.product-card />
                @endfor
            </div>
        </div>

        {{-- Catalog Skeleton --}}
        <div data-skeleton-panel="catalog" class="space-y-6">
            <div class="skeleton-card flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="flex flex-wrap gap-2">
                    <div class="skeleton-box h-10 w-36"></div>
                    <div class="skeleton-box h-10 w-36"></div>
                    <div class="skeleton-box h-10 w-36"></div>
                </div>
                <div class="skeleton-box h-10 w-32"></div>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @for ($i = 0; $i < 8; $i++)
                    <x-skeletons.product-card />
                @endfor
            </div>
        </div>

        {{-- Product Detail Skeleton --}}
        <div data-skeleton-panel="detail">
            <x-skeletons.product-detail />
        </div>

        {{-- Cart / Order / Track Skeleton --}}
        <div data-skeleton-panel="order" class="space-y-6">
            <div class="skeleton-text h-8 w-56"></div>
            <x-skeletons.order-list />
        </div>

        {{-- Guide / Custom & FAQ Skeleton --}}
        <div data-skeleton-panel="guide" class="space-y-4">
            <div class="skeleton-text h-8 w-64"></div>
            <div class="skeleton-text h-4 w-96 max-w-full"></div>
            @for ($i = 0; $i < 4; $i++)
                <div class="skeleton-card space-y-2 p-5">
                    <div class="skeleton-text h-5 w-2/3"></div>
                    <div class="skeleton-text h-3.5 w-full"></div>
                </div>
            @endfor
        </div>

        {{-- Admin Skeleton --}}
        <div data-skeleton-panel="admin" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <div class="skeleton-card space-y-2 p-4">
                        <div class="skeleton-text h-3.5 w-24"></div>
                        <div class="skeleton-text h-7 w-16"></div>
                    </div>
                @endfor
            </div>
            <div class="skeleton-card space-y-3 p-5">
                @for ($i = 0; $i < 5; $i++)
                    <div class="skeleton-text h-10 w-full"></div>
                @endfor
            </div>
        </div>
    </div>
</div>
