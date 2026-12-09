@props(['mode' => 'grid'])

<div @class([
    'skeleton-card flex h-full min-w-0 flex-col overflow-hidden p-3 sm:p-4',
    'flex-row gap-3 sm:gap-4' => $mode === 'list',
]) aria-hidden="true">
    @if ($mode !== 'compact')
        <div @class([
            'skeleton-box aspect-square w-full shrink-0',
            '!w-20 sm:!w-36' => $mode === 'list',
        ])></div>
    @endif
    <div class="mt-3 flex flex-1 flex-col gap-2.5">
        <div class="flex items-center justify-between gap-2">
            <span class="skeleton-pill h-4 w-20"></span>
            <span class="skeleton-pill h-4 w-12"></span>
        </div>
        <div class="space-y-1.5">
            <div class="skeleton-text w-4/5"></div>
            <div class="skeleton-text w-3/5"></div>
        </div>
        <span class="skeleton-pill h-5 w-20"></span>
        <div class="mt-auto space-y-1.5 pt-2">
            <div class="skeleton-text h-3 w-16"></div>
            <div class="skeleton-text h-5 w-28"></div>
        </div>
        <span class="skeleton-pill h-5 w-24"></span>
        <div class="skeleton-text h-3.5 w-24"></div>
    </div>
</div>
