<div class="space-y-6">
    @if (! $member)
        <x-panel title="Dashboard Anggota">
            <x-empty-state title="Data anggota tidak tersedia" description="Belum ada data anggota pada database."
                icon="users" />
        </x-panel>
    @else
        @php
            $statusMap = [
                'lunas' => 'Lunas',
                'menunggu_konfirmasi' => 'Menunggu',
                'belum_bayar' => 'Belum Bayar',
                'gagal' => 'Gagal',
                'tidak_ada_periode' => 'Tidak Ada',
            ];
            $statusLabel = $statusMap[$summary['payment_status']] ?? ucfirst($summary['payment_status']);
        @endphp

        <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-sky-700 px-5 py-6 text-white shadow-sm sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <span
                        class="flex h-14 w-14 items-center justify-center rounded-full bg-white/10 text-lg font-semibold">{{ strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-sky-200">Dashboard Anggota</p>
                        <h2 class="text-xl font-semibold sm:text-2xl">{{ $member->name }}</h2>
                        <p class="text-sm text-slate-200">{{ $member->member_code }} &middot; {{ $member->nim }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$member->status" />
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs">
                        <x-icon name="wallet" class="h-4 w-4" />
                        {{ $member->wallet_address ? 'Wallet terhubung' : 'Wallet belum terhubung' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total Iuran Dibayar" :value="'Rp '.number_format($summary['total_paid'], 0, ',', '.')"
                icon="arrow-trending-up" tone="emerald" />
            <x-stat-card label="Periode Lunas" :value="$summary['paid_periods'].' periode'" icon="check-circle"
                tone="sky" />
            <x-stat-card label="Iuran Periode Aktif" :value="'Rp '.number_format($summary['amount_due'], 0, ',', '.')"
                icon="credit-card" tone="slate" :hint="$summary['active_period']?->name" />
            <x-stat-card label="Status Periode Aktif" :value="$statusLabel" icon="clock" tone="amber" />
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <x-panel title="Informasi Anggota">
                <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Nama</dt>
                        <dd class="font-medium text-slate-800">{{ $member->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">NIM</dt>
                        <dd class="font-medium text-slate-800">{{ $member->nim }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Program Studi</dt>
                        <dd class="font-medium text-slate-800">{{ $member->program_studi }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Angkatan</dt>
                        <dd class="font-medium text-slate-800">{{ $member->angkatan }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Telepon</dt>
                        <dd class="font-medium text-slate-800">{{ $member->phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Status Keanggotaan</dt>
                        <dd><x-status-badge :status="$member->status" /></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Wallet Address</dt>
                        <dd class="mt-1 break-all font-mono text-xs text-slate-700">
                            {{ $member->wallet_address ?: 'Wallet belum terhubung' }}</dd>
                    </div>
                </dl>
            </x-panel>

            <x-panel title="Periode Iuran Aktif">
                @if ($summary['active_period'])
                    <div class="space-y-3">
                        <p class="text-sm font-semibold text-slate-800">{{ $summary['active_period']->name }}</p>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Nominal Iuran</dt>
                                <dd class="font-medium text-slate-800">
                                    {{ 'Rp '.number_format($summary['amount_due'], 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Batas Akhir</dt>
                                <dd class="text-slate-700">
                                    {{ $summary['active_period']->end_date?->locale('id')->translatedFormat('d M Y') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Status Pembayaran</dt>
                                <dd><x-status-badge :status="$summary['payment_status']" /></dd>
                            </div>
                        </dl>
                        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                            Pembayaran melalui blockchain/MetaMask akan tersedia pada tahap integrasi berikutnya.
                            Tidak ada tombol pembayaran pada tahap ini.
                        </p>
                    </div>
                @else
                    <x-empty-state title="Tidak ada periode aktif" icon="calendar" />
                @endif
            </x-panel>
        </div>

        <x-panel title="Riwayat Pembayaran" description="Daftar pembayaran iuran Anda.">
            @if ($transactions->isEmpty())
                <x-empty-state title="Belum ada riwayat pembayaran" icon="document-text" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-400">
                                <th class="py-2 pr-4 font-medium">Periode</th>
                                <th class="py-2 pr-4 font-medium">Nominal</th>
                                <th class="py-2 pr-4 font-medium">Tanggal</th>
                                <th class="py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach ($transactions as $trx)
                                <tr>
                                    <td class="py-2.5 pr-4 text-slate-700">{{ $trx->paymentPeriod?->name ?? '—' }}</td>
                                    <td class="py-2.5 pr-4 font-medium text-slate-800">
                                        {{ 'Rp '.number_format($trx->amount_rupiah, 0, ',', '.') }}</td>
                                    <td class="py-2.5 pr-4 text-slate-600">
                                        {{ $trx->created_at?->locale('id')->translatedFormat('d M Y') }}</td>
                                    <td class="py-2.5"><x-status-badge :status="$trx->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>
    @endif
</div>
