<?php

namespace App\Livewire;

use App\Services\DashboardService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', [
    'role' => 'ketua',
    'active' => 'dashboard',
    'title' => 'Dashboard Ketua Himpunan',
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => null],
    ],
])]
class DashboardKetua extends Component
{
    private DashboardService $service;

    public function boot(DashboardService $service): void
    {
        $this->service = $service;
    }

    public function render()
    {
        return view('livewire.dashboard-ketua', [
            'statistics' => $this->service->ketuaStatistics(),
            'activePeriod' => $this->service->activePeriod(),
            'recentContributions' => $this->service->recentContributions(),
            'recentFundUsages' => $this->service->recentFundUsages(),
        ]);
    }
}
