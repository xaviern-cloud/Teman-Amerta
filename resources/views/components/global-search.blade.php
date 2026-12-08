<div class="shop-header-search" x-data="websiteSearch(@js(route('website.search')))"
     x-on:click.outside="close(false)" x-on:keydown.escape.window="if (open) { $event.preventDefault(); close(true); }"
     x-on:keydown.window="shortcut($event)">
    <form method="GET" action="{{ route('website.search') }}" role="search" aria-label="Pencarian fitur dan halaman"
          x-on:submit="if (active >= 0 && results[active]) { $event.preventDefault(); const url = results[active].url; close(false); window.location.assign(url); } else { close(false); }">
        <label class="sr-only" for="website-search-input">Cari fitur atau halaman</label>
        <input id="website-search-input" x-ref="input" x-model="query" x-on:focus="show()" x-on:input.debounce.250ms="load()"
               x-on:keydown.arrow-down.prevent="select(1)" x-on:keydown.arrow-up.prevent="select(-1)"
               :aria-expanded="open.toString()" :aria-activedescendant="active >= 0 ? 'website-option-' + active : null"
               aria-controls="website-search-results" aria-autocomplete="list" role="combobox"
               type="search" name="q" maxlength="100" autocomplete="off" value="{{ request()->routeIs('website.search') && is_string(request()->query('q')) ? mb_substr(request()->query('q'), 0, 100) : '' }}" placeholder="Cari fitur atau halaman...">
        <button type="submit" aria-label="Cari fitur atau halaman">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 5 5" stroke-linecap="round"/></svg>
        </button>
    </form>
    <div x-cloak x-show="open" class="global-search-panel absolute right-0 z-50 mt-2 rounded-xl border-2 border-amerta-navy bg-white p-3 shadow-neo-sm">
        <div class="flex justify-between gap-2 border-b border-amerta-border pb-2">
            <span class="text-xs font-semibold" x-text="query.trim() ? 'Hasil pencarian' : 'Akses cepat'"></span>
            <div class="flex gap-3 text-xs font-bold text-amerta-primary">
                <a href="{{ route('website.search') }}" x-show="query" x-on:click.prevent="clear()">Hapus</a>
                <a href="{{ route('website.search') }}" x-on:click.prevent="close(true)">Tutup</a>
            </div>
        </div>
        <p x-show="loading" role="status" class="p-3 text-sm">Mencari halaman…</p>
        <p x-show="!loading && failed" role="status" class="p-3 text-sm">Pencarian gagal dimuat. Tekan Enter untuk membuka halaman pencarian.</p>
        <p x-show="!loading && !failed && !results.length" class="p-3 text-sm">Halaman tidak ditemukan.</p>
        <div id="website-search-results" role="listbox" aria-label="Hasil pencarian website" class="max-h-[min(50vh,22rem)] overflow-y-auto" x-show="!loading && results.length">
            <template x-for="(item, index) in results" :key="item.url">
                <div role="presentation">
                    <p x-show="index === 0 || item.category !== results[index - 1].category" class="px-2 pb-1 pt-3 text-xs font-bold uppercase tracking-wide" x-text="item.category"></p>
                    <a :id="'website-option-' + index" role="option" :aria-selected="(active === index).toString()" :href="item.url"
                       x-on:click="close(false)" x-on:mouseover="active = index" class="flex items-start gap-2 rounded-lg p-2 hover:bg-amerta-soft aria-[selected=true]:bg-amerta-soft">
                        <span class="shrink-0 font-bold text-amerta-primary" aria-hidden="true">↗</span>
                        <span class="min-w-0"><strong class="block break-words text-sm" x-text="item.title"></strong><span class="block break-words text-xs text-amerta-secondary-text" x-text="item.description"></span></span>
                    </a>
                </div>
            </template>
        </div>
    </div>
</div>
