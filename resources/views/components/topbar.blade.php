@props(['title' => '', 'breadcrumbs' => [], 'role' => 'ketua'])

@php
    $user = auth()->user();
    $isMember = $user instanceof \App\Models\Member;
    $displayName = $user?->name ?? 'Pengguna';
    $subtitle = match (true) {
        $isMember => 'Anggota',
        $user?->role === 'ketua' => 'Ketua Himpunan',
        $user?->role === 'admin' => 'Administrator',
        default => 'Pengguna',
    };
    $initials = collect(explode(' ', $displayName))
        ->filter()
        ->map(fn ($word) => mb_substr($word, 0, 1))
        ->take(2)
        ->implode('');
    $initials = $initials !== '' ? mb_strtoupper($initials) : 'DI';
    $logoutRoute = $role === 'anggota' ? 'logout.member' : 'logout';
@endphp

<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/80 backdrop-blur">
    <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button @click="sidebarOpen = !sidebarOpen"
            class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 lg:hidden" aria-label="Buka menu">
            <x-icon name="menu" class="h-5 w-5" />
        </button>

        <div class="min-w-0 flex-1">
            <h1 class="truncate text-base font-semibold text-slate-900 sm:text-lg">{{ $title }}</h1>
            @if (! empty($breadcrumbs))
                <nav class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                    @foreach ($breadcrumbs as $crumb)
                        @if (! $loop->first)
                            <span class="text-slate-300">/</span>
                        @endif
                        @if (! empty($crumb['url']))
                            <a href="{{ $crumb['url'] }}" class="hover:text-slate-700">{{ $crumb['label'] }}</a>
                        @else
                            <span class="{{ $loop->last ? 'font-medium text-slate-700' : '' }}">{{ $crumb['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif
        </div>

        <div class="flex items-center gap-1 sm:gap-2">
            <button type="button"
                class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                aria-label="Notifikasi">
                <x-icon name="bell" class="h-5 w-5" />
                <span class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-emerald-500 ring-2 ring-white"></span>
            </button>

            <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 sm:px-3">
                <span
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white">{{ $initials }}</span>
                <div class="hidden min-w-0 sm:block">
                    <p class="truncate text-sm font-medium text-slate-800">{{ $displayName }}</p>
                    <p class="truncate text-[11px] text-slate-500">{{ $subtitle }}</p>
                </div>
            </div>

            @if ($user)
                <form method="POST" action="{{ route($logoutRoute) }}">
                    @csrf
                    <button type="submit"
                        class="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                        title="Keluar" aria-label="Keluar">
                        <x-icon name="logout" class="h-5 w-5" />
                    </button>
                </form>
            @endif
        </div>
    </div>
</header>
