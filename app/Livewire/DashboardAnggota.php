<?php

namespace App\Livewire;

use App\Models\Member;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', [
    'role' => 'anggota',
    'active' => 'dashboard',
    'title' => 'Dashboard Anggota',
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => null],
    ],
])]
class DashboardAnggota extends Component
{
    private DashboardService $service;

    public function boot(DashboardService $service): void
    {
        $this->service = $service;
    }

    public function render()
    {
        $member = Auth::guard('member')->user();

        if (! $member instanceof Member) {
            abort(403, 'Sesi anggota tidak valid. Silakan login kembali.');
        }

        return view('livewire.dashboard-anggota', [
            'member' => $member,
            'summary' => $this->service->memberSummary($member),
            'transactions' => $this->service->memberTransactions($member),
        ]);
    }
}
