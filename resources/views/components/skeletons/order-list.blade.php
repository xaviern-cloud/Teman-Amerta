<div class="grid gap-6 lg:grid-cols-12" aria-hidden="true">
    <div class="space-y-3 lg:col-span-8">
        @for ($i = 0; $i < 3; $i++)
            <div class="skeleton-card flex items-center gap-4 p-4">
                <div class="skeleton-box h-20 w-20 shrink-0"></div>
                <div class="flex-1 space-y-2">
                    <div class="skeleton-text h-4 w-3/5"></div>
                    <div class="skeleton-text h-3.5 w-2/5"></div>
                    <div class="flex items-center gap-2 pt-1">
                        <span class="skeleton-pill h-6 w-20"></span>
                        <span class="skeleton-pill h-6 w-24"></span>
                    </div>
                </div>
                <div class="skeleton-box h-9 w-20 shrink-0"></div>
            </div>
        @endfor
    </div>
    <div class="lg:col-span-4">
        <div class="skeleton-card space-y-4 p-5">
            <div class="skeleton-text h-5 w-1/2"></div>
            <div class="space-y-2">
                <div class="skeleton-text h-3.5 w-full"></div>
                <div class="skeleton-text h-3.5 w-4/5"></div>
            </div>
            <div class="skeleton-text h-7 w-2/3"></div>
            <div class="skeleton-box h-11 w-full"></div>
        </div>
    </div>
</div>
