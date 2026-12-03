<?php

namespace App\Livewire\Members;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Member;
use App\Services\DashboardService;
use App\Support\EthereumAddress;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app', [
    'role' => 'ketua',
    'active' => 'members',
    'title' => 'Detail Anggota',
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => '/dashboard/ketua'],
        ['label' => 'Data Anggota', 'url' => '/anggota'],
        ['label' => 'Detail Anggota', 'url' => null],
    ],
])]
class MemberDetail extends Component
{
    use AuthorizesAdmin;

    #[Locked]
    public Member $member;

    public string $walletAddress = '';

    public bool $confirmReplace = false;

    public bool $showWalletForm = false;

    private DashboardService $service;

    public function boot(DashboardService $service): void
    {
        $this->service = $service;
    }

    public function mount(Member $member): void
    {
        $this->authorizeAdmin();

        $this->member = $member;
        $this->showWalletForm = $member->wallet_address === null;
    }

    public function render()
    {
        $this->authorizeAdmin();

        return view('livewire.members.member-detail', [
            'summary' => $this->service->memberSummary($this->member),
            'transactions' => $this->service->memberTransactions($this->member, 50),
        ]);
    }

    public function startReplace(): void
    {
        $this->authorizeAdmin();

        $this->walletAddress = '';
        $this->confirmReplace = false;
        $this->showWalletForm = true;
        $this->resetValidation();
    }

    public function cancelWalletForm(): void
    {
        if ($this->member->wallet_address === null) {
            return;
        }

        $this->walletAddress = '';
        $this->confirmReplace = false;
        $this->showWalletForm = false;
        $this->resetValidation();
    }

    public function connectWallet(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'walletAddress' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
        ], [
            'walletAddress.required' => 'Wallet address wajib diisi.',
            'walletAddress.regex' => 'Format wallet tidak valid. Gunakan alamat Ethereum 0x diikuti 40 karakter heksadesimal.',
        ]);

        $wallet = EthereumAddress::normalize($this->walletAddress);
        $current = $this->member->wallet_address !== null
            ? EthereumAddress::normalize((string) $this->member->wallet_address)
            : null;

        $usedByAnother = Member::query()
            ->whereRaw('LOWER(wallet_address) = ?', [$wallet])
            ->whereKeyNot($this->member->getKey())
            ->exists();

        if ($usedByAnother) {
            $this->addError('walletAddress', 'Wallet address sudah digunakan oleh anggota lain.');

            return;
        }

        if ($current === $wallet) {
            session()->flash('status', 'Wallet tersebut sudah terdaftar untuk anggota ini.');

            $this->resetWalletForm();

            return;
        }

        if ($current !== null && ! $this->confirmReplace) {
            $this->addError('confirmReplace', 'Centang konfirmasi untuk mengganti wallet yang sudah terdaftar.');

            return;
        }

        DB::transaction(function () use ($wallet): void {
            $this->member->update([
                'wallet_address' => $wallet,
                'wallet_connected_at' => now(),
            ]);
        });

        $this->member->refresh();

        session()->flash(
            'status',
            $current === null
                ? 'Wallet berhasil dihubungkan.'
                : 'Wallet berhasil diganti.'
        );

        $this->resetWalletForm();
    }

    private function resetWalletForm(): void
    {
        $this->walletAddress = '';
        $this->confirmReplace = false;
        $this->showWalletForm = false;
        $this->resetValidation();
    }
}
