@props(['module', 'label' => 'Impor data'])

<div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
    <x-button href="{{ route('admin.import.index', ['modul' => $module]) }}">{{ $label }}</x-button>
    <a class="underline" href="{{ route('admin.import.download', [$module, 'csv']) }}">Template CSV</a>
    <a class="underline" href="{{ route('admin.import.download', [$module, 'xlsx']) }}">Template Excel</a>
</div>
