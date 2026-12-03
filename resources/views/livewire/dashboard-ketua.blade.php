<div class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-700 px-5 py-6 text-white shadow-sm sm:px-6">
        <p class="text-xs font-medium uppercase tracking-wider text-emerald-200">Dashboard Ketua Himpunan</p>
        <h2 class="mt-1 text-xl font-semibold sm:text-2xl">Ringkasan Kas dan Iuran Himpunan</h2>
        <p class="mt-2 max-w-2xl text-sm text-slate-200">Seluruh statistik di bawah dihitung langsung dari database.
            Pembayaran melalui blockchain belum diaktifkan pada tahap ini.</p>

        @if ($activePeriod)
            <div class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs">
                <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                Periode aktif: {{ $activePeriod->name }} &middot;
                {{ 'Rp '.number_format($activePeriod->amount_rupiah, 0, ',', '.') }}
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat-card label="Total Anggota" :value="$statistics['total_members']" icon="users" tone="sky" />
        <x-stat-card label="Anggota Aktif" :value="$statistics['active_members']" icon="user-check" tone="emerald" />
        <x-stat-card label="Total Pemasukan" :value="'Rp '.number_format($statistics['total_income'], 0, ',', '.')"
            icon="arrow-trending-up" tone="emerald" />
        <x-stat-card label="Total Pengeluaran" :value="'Rp '.number_format($statistics['total_expense'], 0, ',', '.')"
            icon="arrow-trending-down" tone="amber" />
        <x-stat-card label="Saldo Kas" :value="'Rp '.number_format($statistics['balance'], 0, ',', '.')" icon="wallet"
            tone="slate" hint="Pemasukan dikurangi pengeluaran" />
    </div>

    <livewire:income-expense-chart />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-panel title="Pembayaran Iuran Terbaru" description="Lima transaksi kontribusi terakhir.">
                @if ($recentContributions->isEmpty())
                    <x-empty-state title="Belum ada pembayaran" description="Pembayaran iuran akan tampil di sini."
                        icon="credit-card" />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-400">
                                    <th class="py-2 pr-4 font-medium">Anggota</th>
                                    <th class="py-2 pr-4 font-medium">Periode</th>
                                    <th class="py-2 pr-4 font-medium">Nominal</th>
                                    <th class="py-2 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach ($recentContributions as $trx)
                                    <tr>
                                        <td class="py-2.5 pr-4">
                                            <p class="font-medium text-slate-800">{{ $trx->member?->name ?? 'Tanpa anggota' }}</p>
                                            <p class="text-xs text-slate-400">{{ $trx->member?->nim ?? '—' }}</p>
                                        </td>
                                        <td class="py-2.5 pr-4 text-slate-600">{{ $trx->paymentPeriod?->name ?? '—' }}</td>
                                        <td class="py-2.5 pr-4 font-medium text-slate-800">
                                            {{ 'Rp '.number_format($trx->amount_rupiah, 0, ',', '.') }}</td>
                                        <td class="py-2.5"><x-status-badge :status="$trx->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>

        <div>
            <x-panel title="Periode Iuran Aktif">
                @if ($activePeriod)
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $activePeriod->name }}</p>
                            <p class="text-xs text-slate-500">{{ $activePeriod->description ?: 'Tanpa deskripsi' }}</p>
                        </div>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Nominal</dt>
                                <dd class="font-medium text-slate-800">
                                    {{ 'Rp '.number_format($activePeriod->amount_rupiah, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Mulai</dt>
                                <dd class="text-slate-700">
                                    {{ $activePeriod->start_date?->locale('id')->translatedFormat('d M Y') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Selesai</dt>
                                <dd class="text-slate-700">
                                    {{ $activePeriod->end_date?->locale('id')->translatedFormat('d M Y') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Status</dt>
                                <dd><x-status-badge :status="$activePeriod->status" /></dd>
                            </div>
                        </dl>
                    </div>
                @else
                    <x-empty-state title="Tidak ada periode aktif" icon="calendar" />
                @endif
            </x-panel>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-panel title="Penggunaan Dana Terbaru" description="Catatan pengeluaran dana himpunan.">
            @if ($recentFundUsages->isEmpty())
                <x-empty-state title="Belum ada penggunaan dana" icon="wallet" />
            @else
                <ul class="divide-y divide-slate-50">
                    @foreach ($recentFundUsages as $usage)
                        <li class="flex items-start gap-3 py-3">
                            <span
                                class="mt-0.5 flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                <x-icon name="wallet" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $usage->description }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $usage->created_at?->locale('id')->translatedFormat('d M Y') }}</p>
                            </div>
                            <span
                                class="text-sm font-semibold text-slate-800">{{ 'Rp '.number_format($usage->amount_rupiah, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        <x-panel title="Ringkasan Transaksi Terbaru" description="Kontribusi dan pengeluaran terakhir.">
            <livewire:recent-transactions />
        </x-panel>
    </div>
</div>
