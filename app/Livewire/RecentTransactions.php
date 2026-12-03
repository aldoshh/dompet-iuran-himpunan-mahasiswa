<?php

namespace App\Livewire;

use App\Services\DashboardService;
use Livewire\Component;

class RecentTransactions extends Component
{
    private DashboardService $service;

    public function boot(DashboardService $service): void
    {
        $this->service = $service;
    }

    public function render()
    {
        return view('livewire.recent-transactions', [
            'transactions' => $this->service->recentTransactions(),
        ]);
    }
}
