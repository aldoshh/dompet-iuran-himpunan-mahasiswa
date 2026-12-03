<?php

namespace App\Livewire\PaymentPeriods;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\PaymentPeriod;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', [
    'role' => 'ketua',
    'active' => 'periods',
    'title' => 'Periode Iuran',
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => '/dashboard/ketua'],
        ['label' => 'Periode Iuran', 'url' => null],
    ],
])]
class PaymentPeriodIndex extends Component
{
    use AuthorizesAdmin, WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, string|int|null> */
    public array $form = [];

    public bool $showCloseModal = false;

    public ?int $closingId = null;

    public bool $showDetailModal = false;

    public ?int $detailId = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
        $this->form = $this->emptyForm();
    }

    public function render()
    {
        $this->authorizeAdmin();

        $periods = $this->periodQuery()
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('payment_periods.name', 'like', $term)
                        ->orWhere('payment_periods.description', 'like', $term);
                });
            })
            ->when($this->statusFilter !== 'all', fn (Builder $query) => $query->where('payment_periods.status', $this->statusFilter))
            ->orderByDesc('payment_periods.start_date')
            ->orderByDesc('payment_periods.id')
            ->paginate(10);

        return view('livewire.payment-periods.payment-period-index', [
            'periods' => $periods,
            'editingHasTransactions' => $this->editingId !== null
                && PaymentPeriod::query()->find($this->editingId)?->transactions()->exists(),
            'closingPeriod' => $this->closingId !== null
                ? PaymentPeriod::query()->find($this->closingId)
                : null,
            'detailPeriod' => $this->detailId !== null
                ? $this->periodQuery()->find($this->detailId)
                : null,
        ]);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeAdmin();
        $this->editingId = null;
        $this->form = $this->emptyForm();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $periodId): void
    {
        $this->authorizeAdmin();

        $period = PaymentPeriod::query()->findOrFail($periodId);

        $this->editingId = $period->id;
        $this->form = [
            'name' => $period->name,
            'description' => $period->description,
            'amount_rupiah' => $period->amount_rupiah,
            'start_date' => $period->start_date?->format('Y-m-d'),
            'end_date' => $period->end_date?->format('Y-m-d'),
            'status' => $period->status,
        ];
        $this->resetValidation();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->form = $this->emptyForm();
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $this->form = array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            $this->form
        );

        if (($this->form['description'] ?? '') === '') {
            $this->form['description'] = null;
        }

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:255'],
            'form.description' => ['nullable', 'string', 'max:1000'],
            'form.amount_rupiah' => ['required', 'integer', 'min:1'],
            'form.start_date' => ['required', 'date'],
            'form.end_date' => ['required', 'date', 'after_or_equal:form.start_date'],
            'form.status' => ['required', 'in:active,closed'],
        ], [
            'form.name.required' => 'Nama periode wajib diisi.',
            'form.amount_rupiah.required' => 'Nominal iuran wajib diisi.',
            'form.amount_rupiah.integer' => 'Nominal iuran harus berupa angka.',
            'form.amount_rupiah.min' => 'Nominal iuran harus lebih dari nol.',
            'form.start_date.required' => 'Tanggal mulai wajib diisi.',
            'form.start_date.date' => 'Tanggal mulai tidak valid.',
            'form.end_date.required' => 'Tanggal berakhir wajib diisi.',
            'form.end_date.date' => 'Tanggal berakhir tidak valid.',
            'form.end_date.after_or_equal' => 'Tanggal berakhir harus sama dengan atau setelah tanggal mulai.',
            'form.status.in' => 'Status periode tidak valid.',
        ]);

        $amount = (int) $validated['form']['amount_rupiah'];

        if ($this->editingId !== null) {
            $period = PaymentPeriod::query()->findOrFail($this->editingId);

            if ($period->transactions()->exists() && $amount !== (int) $period->amount_rupiah) {
                $this->addError(
                    'form.amount_rupiah',
                    'Nominal tidak dapat diubah karena periode ini sudah memiliki transaksi.'
                );

                return;
            }
        }

        $attributes = [
            'name' => (string) $validated['form']['name'],
            'description' => $validated['form']['description'],
            'amount_rupiah' => $amount,
            'start_date' => (string) $validated['form']['start_date'],
            'end_date' => (string) $validated['form']['end_date'],
            'status' => (string) $validated['form']['status'],
        ];

        if ($this->editingId === null) {
            DB::transaction(fn () => PaymentPeriod::query()->create($attributes));
            $message = 'Periode iuran berhasil ditambahkan.';
        } else {
            $period = PaymentPeriod::query()->findOrFail($this->editingId);

            DB::transaction(fn () => $period->update($attributes));
            $message = 'Periode iuran berhasil diperbarui.';
        }

        session()->flash('status', $message);
        $this->closeForm();
    }

    public function confirmClose(int $periodId): void
    {
        $this->authorizeAdmin();

        $period = PaymentPeriod::query()->findOrFail($periodId);

        if ($period->status === 'closed') {
            session()->flash('status', 'Periode tersebut sudah ditutup.');

            return;
        }

        $this->closingId = $period->id;
        $this->showCloseModal = true;
    }

    public function cancelClose(): void
    {
        $this->showCloseModal = false;
        $this->closingId = null;
    }

    public function closePeriod(): void
    {
        $this->authorizeAdmin();

        if ($this->closingId === null) {
            return;
        }

        $period = PaymentPeriod::query()->findOrFail($this->closingId);

        DB::transaction(fn () => $period->update(['status' => 'closed']));

        session()->flash('status', 'Periode iuran berhasil ditutup.');
        $this->cancelClose();
    }

    public function showDetail(int $periodId): void
    {
        $this->authorizeAdmin();

        $this->detailId = $periodId;
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->detailId = null;
    }

    /**
     * Build the period listing query with payment aggregates.
     */
    private function periodQuery(): Builder
    {
        return PaymentPeriod::query()
            ->select('payment_periods.*')
            ->addSelect([
                'paid_members_count' => Transaction::query()
                    ->selectRaw('count(distinct member_id)')
                    ->whereColumn('payment_period_id', 'payment_periods.id')
                    ->where('transaction_type', 'contribution')
                    ->where('status', 'confirmed')
                    ->whereNotNull('member_id'),
                'paid_total' => Transaction::query()
                    ->selectRaw('coalesce(sum(amount_rupiah), 0)')
                    ->whereColumn('payment_period_id', 'payment_periods.id')
                    ->where('transaction_type', 'contribution')
                    ->where('status', 'confirmed'),
            ]);
    }

    /**
     * @return array<string, string|int|null>
     */
    private function emptyForm(): array
    {
        return [
            'name' => '',
            'description' => '',
            'amount_rupiah' => '',
            'start_date' => '',
            'end_date' => '',
            'status' => 'active',
        ];
    }
}
