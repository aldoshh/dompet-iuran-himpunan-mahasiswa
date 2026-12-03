<?php

namespace App\Livewire\Members;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', [
    'role' => 'ketua',
    'active' => 'members',
    'title' => 'Data Anggota',
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => '/dashboard/ketua'],
        ['label' => 'Data Anggota', 'url' => null],
    ],
])]
class MemberIndex extends Component
{
    use AuthorizesAdmin, WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $walletFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, string|int|null> */
    public array $form = [];

    public bool $showDeactivateModal = false;

    public ?int $deactivatingId = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
        $this->form = $this->emptyForm();
    }

    public function render()
    {
        $this->authorizeAdmin();

        $members = Member::query()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('nim', 'like', $term);
                });
            })
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->walletFilter === 'connected', function ($query): void {
                $query->whereNotNull('wallet_address')->where('wallet_address', '!=', '');
            })
            ->when($this->walletFilter === 'not_connected', function ($query): void {
                $query->where(function ($query): void {
                    $query->whereNull('wallet_address')->orWhere('wallet_address', '');
                });
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.members.member-index', [
            'members' => $members,
            'deactivatingMember' => $this->deactivatingId !== null
                ? Member::query()->find($this->deactivatingId)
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

    public function updatedWalletFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->walletFilter = 'all';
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

    public function openEdit(int $memberId): void
    {
        $this->authorizeAdmin();

        $member = Member::query()->findOrFail($memberId);

        $this->editingId = $member->id;
        $this->form = [
            'member_code' => $member->member_code,
            'name' => $member->name,
            'nim' => $member->nim,
            'program_studi' => $member->program_studi,
            'angkatan' => $member->angkatan,
            'phone' => $member->phone,
            'status' => $member->status,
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

        if (($this->form['phone'] ?? '') === '') {
            $this->form['phone'] = null;
        }

        $rules = [
            'form.name' => ['required', 'string', 'max:255'],
            'form.nim' => [
                'required',
                'string',
                'max:50',
                Rule::unique('members', 'nim')->ignore($this->editingId),
            ],
            'form.program_studi' => ['required', 'string', 'max:100'],
            'form.angkatan' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'form.phone' => ['nullable', 'string', 'max:30'],
            'form.status' => ['required', 'in:active,inactive'],
        ];

        if ($this->editingId === null) {
            $rules['form.member_code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('members', 'member_code'),
            ];
        }

        $this->validate($rules, [
            'form.member_code.required' => 'Kode anggota wajib diisi.',
            'form.member_code.unique' => 'Kode anggota sudah digunakan.',
            'form.name.required' => 'Nama lengkap wajib diisi.',
            'form.nim.required' => 'NIM wajib diisi.',
            'form.nim.unique' => 'NIM sudah digunakan anggota lain.',
            'form.program_studi.required' => 'Program studi wajib diisi.',
            'form.angkatan.required' => 'Angkatan wajib diisi.',
            'form.angkatan.integer' => 'Angkatan harus berupa angka.',
            'form.angkatan.min' => 'Angkatan tidak valid.',
            'form.angkatan.max' => 'Angkatan tidak valid.',
            'form.phone.max' => 'Nomor HP terlalu panjang.',
            'form.status.in' => 'Status anggota tidak valid.',
        ]);

        $attributes = [
            'name' => (string) $this->form['name'],
            'nim' => (string) $this->form['nim'],
            'program_studi' => (string) $this->form['program_studi'],
            'angkatan' => (int) $this->form['angkatan'],
            'phone' => $this->form['phone'] !== null ? (string) $this->form['phone'] : null,
            'status' => (string) $this->form['status'],
        ];

        if ($this->editingId === null) {
            $attributes['member_code'] = (string) $this->form['member_code'];
            $attributes['wallet_address'] = null;
            $attributes['wallet_connected_at'] = null;

            DB::transaction(fn () => Member::query()->create($attributes));
            $message = 'Anggota berhasil ditambahkan.';
        } else {
            $member = Member::query()->findOrFail($this->editingId);

            DB::transaction(fn () => $member->update($attributes));
            $message = 'Data anggota berhasil diperbarui.';
        }

        session()->flash('status', $message);
        $this->closeForm();
    }

    public function confirmDeactivate(int $memberId): void
    {
        $this->authorizeAdmin();

        $member = Member::query()->findOrFail($memberId);

        if ($member->status !== 'active') {
            session()->flash('status', 'Anggota tersebut sudah nonaktif.');

            return;
        }

        $this->deactivatingId = $member->id;
        $this->showDeactivateModal = true;
    }

    public function cancelDeactivate(): void
    {
        $this->showDeactivateModal = false;
        $this->deactivatingId = null;
    }

    public function deactivate(): void
    {
        $this->authorizeAdmin();

        if ($this->deactivatingId === null) {
            return;
        }

        $member = Member::query()->findOrFail($this->deactivatingId);

        DB::transaction(fn () => $member->update(['status' => 'inactive']));

        session()->flash('status', 'Anggota berhasil dinonaktifkan.');
        $this->cancelDeactivate();
    }

    /**
     * @return array<string, string>
     */
    private function emptyForm(): array
    {
        return [
            'member_code' => '',
            'name' => '',
            'nim' => '',
            'program_studi' => '',
            'angkatan' => '',
            'phone' => '',
            'status' => 'active',
        ];
    }
}
