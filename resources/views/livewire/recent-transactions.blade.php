<div>
    @if ($transactions->isEmpty())
        <x-empty-state title="Belum ada transaksi" icon="arrows-right-left" />
    @else
        <ul class="divide-y divide-slate-50">
            @foreach ($transactions as $trx)
                <li class="flex items-center gap-3 py-3">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $trx->transaction_type === 'contribution' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        <x-icon :name="$trx->transaction_type === 'contribution' ? 'arrow-trending-up' : 'arrow-trending-down'"
                            class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">
                            {{ $trx->description ?: ucfirst($trx->transaction_type) }}</p>
                        <p class="text-xs text-slate-400">
                            {{ $trx->created_at?->locale('id')->translatedFormat('d M Y') }} &middot;
                            {{ $trx->member?->name ?? 'Kas himpunan' }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p
                            class="text-sm font-semibold {{ $trx->transaction_type === 'contribution' ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $trx->transaction_type === 'contribution' ? '+' : '-' }}Rp
                            {{ number_format($trx->amount_rupiah, 0, ',', '.') }}
                        </p>
                        <x-status-badge :status="$trx->status" />
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
