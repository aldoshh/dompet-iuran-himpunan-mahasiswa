<?php

namespace App\Livewire\Members;

use App\Models\Member;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', [
    'role' => 'anggota',
    'active' => 'profile',
    'title' => 'Profil Saya',
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => '/dashboard/anggota'],
        ['label' => 'Profil Saya', 'url' => null],
    ],
])]
class MyProfile extends Component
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

        return view('livewire.members.my-profile', [
            'member' => $member,
            'summary' => $this->service->memberSummary($member),
            'periods' => $this->service->memberPeriodOverview($member),
            'transactions' => $this->service->memberTransactions($member, 50),
        ]);
    }
}
