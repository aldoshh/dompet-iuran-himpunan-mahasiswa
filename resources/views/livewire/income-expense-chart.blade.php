@php
    $hasData = collect($chart['income'])->sum() > 0 || collect($chart['expense'])->sum() > 0;
@endphp

<section class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Arus Kas 6 Bulan Terakhir</h2>
            <p class="mt-0.5 text-xs text-slate-500">Pemasukan iuran dibanding pengeluaran dana (Rupiah).</p>
        </div>
        <div class="flex items-center gap-4 text-xs text-slate-500">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Pemasukan</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Pengeluaran</span>
        </div>
    </header>

    <div class="p-4 sm:p-5">
        <div class="relative h-72 w-full" wire:ignore>
            <canvas x-data="{ chartData: @js($chart) }" x-init="
                    let attempts = 0;
                    const draw = () => {
                        if (!window.Chart) {
                            attempts++;
                            if (attempts > 120) return;
                            setTimeout(draw, 50);
                            return;
                        }
                        new window.Chart($el, {
                            type: 'bar',
                            data: {
                                labels: chartData.labels,
                                datasets: [
                                    { label: 'Pemasukan', data: chartData.income, backgroundColor: 'rgba(16,185,129,0.85)', borderRadius: 6, maxBarThickness: 28 },
                                    { label: 'Pengeluaran', data: chartData.expense, backgroundColor: 'rgba(245,158,11,0.85)', borderRadius: 6, maxBarThickness: 28 }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: function (ctx) {
                                                return ctx.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(ctx.parsed.y);
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: '#64748b' } },
                                    y: {
                                        beginAtZero: true,
                                        grid: { color: 'rgba(148,163,184,0.2)' },
                                        ticks: {
                                            color: '#64748b',
                                            callback: function (value) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(value); }
                                        }
                                    }
                                }
                            }
                        });
                    };
                    draw();
                "></canvas>
        </div>

        @if (! $hasData)
            <p class="mt-3 text-center text-xs text-slate-400">Belum ada data transaksi yang dapat ditampilkan pada grafik.</p>
        @endif
    </div>
</section>
