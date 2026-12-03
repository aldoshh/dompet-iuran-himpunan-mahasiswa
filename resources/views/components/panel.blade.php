@props(['title' => null, 'description' => null])

<section class="rounded-xl border border-slate-200 bg-white shadow-sm">
    @if ($title)
        <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="shrink-0">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="p-4 sm:p-5">
        {{ $slot }}
    </div>
</section>
