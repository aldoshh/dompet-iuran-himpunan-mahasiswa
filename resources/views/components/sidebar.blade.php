@props(['role' => 'ketua', 'active' => ''])

@php
    $items = \App\Support\DashboardNavigation::forRole($role);
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 text-slate-300 transition-transform duration-200 ease-in-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-500 text-white">
            <x-icon name="wallet" class="h-5 w-5" />
        </div>
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-white">Dompet Iuran</p>
            <p class="truncate text-[11px] text-slate-400">Himpunan Mahasiswa</p>
        </div>
        <button @click="sidebarOpen = false"
            class="ml-auto rounded-md p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="Tutup menu">
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($items as $item)
            @if ($item['route'])
                <a href="{{ route($item['route']) }}"
                    class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ $active === $item['active'] ? 'bg-emerald-500 text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @else
                <span class="group flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-500"
                    title="Segera hadir">
                    <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                    <span class="truncate">{{ $item['label'] }}</span>
                    <span class="ml-auto rounded bg-white/5 px-1.5 py-0.5 text-[10px] uppercase tracking-wide text-slate-500">Soon</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        <div class="rounded-lg bg-white/5 p-3 text-xs text-slate-400">
            <p class="font-medium text-slate-200">{{ $role === 'ketua' ? 'Mode Ketua' : 'Mode Anggota' }}</p>
            <p class="mt-1 leading-relaxed">Integrasi MetaMask &amp; smart contract tersedia pada tahap berikutnya.</p>
        </div>
    </div>
</aside>
