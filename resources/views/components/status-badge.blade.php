@props(['status'])

@php
    $map = [
        'pending' => ['Menunggu', 'bg-amber-100 text-amber-700 ring-amber-200'],
        'confirmed' => ['Terkonfirmasi', 'bg-emerald-100 text-emerald-700 ring-emerald-200'],
        'failed' => ['Gagal', 'bg-rose-100 text-rose-700 ring-rose-200'],
        'active' => ['Aktif', 'bg-emerald-100 text-emerald-700 ring-emerald-200'],
        'inactive' => ['Nonaktif', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'closed' => ['Ditutup', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'lunas' => ['Lunas', 'bg-emerald-100 text-emerald-700 ring-emerald-200'],
        'belum_bayar' => ['Belum Bayar', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'bg-amber-100 text-amber-700 ring-amber-200'],
        'tidak_ada_periode' => ['Tidak Ada Periode', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'gagal' => ['Gagal', 'bg-rose-100 text-rose-700 ring-rose-200'],
    ];

    [$text, $class] = $map[$status] ?? [ucfirst((string) $status), 'bg-slate-100 text-slate-600 ring-slate-200'];
@endphp

<span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $class }}">
    {{ $text }}
</span>
