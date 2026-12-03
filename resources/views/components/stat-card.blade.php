@props(['label', 'value', 'icon' => 'chart-bar', 'tone' => 'slate', 'hint' => null])

@php
    $tones = [
        'slate' => 'bg-slate-100 text-slate-700',
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'amber' => 'bg-amber-100 text-amber-700',
        'sky' => 'bg-sky-100 text-sky-700',
        'rose' => 'bg-rose-100 text-rose-700',
    ];
    $toneClass = $tones[$tone] ?? $tones['slate'];
@endphp

<div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $toneClass }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>
    <p class="mt-3 text-xl font-semibold text-slate-900 sm:text-2xl">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
