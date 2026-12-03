@props(['title' => 'Belum ada data', 'description' => null, 'icon' => 'inbox'])

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50/50 px-6 py-10 text-center">
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-slate-400 shadow-sm">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <p class="mt-3 text-sm font-medium text-slate-700">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $description }}</p>
    @endif
</div>
