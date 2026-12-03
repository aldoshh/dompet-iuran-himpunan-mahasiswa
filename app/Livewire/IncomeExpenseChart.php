<?php

namespace App\Livewire;

use App\Services\DashboardService;
use Livewire\Component;

class IncomeExpenseChart extends Component
{
    private DashboardService $service;

    public function boot(DashboardService $service): void
    {
        $this->service = $service;
    }

    public function render()
    {
        return view('livewire.income-expense-chart', [
            'chart' => $this->service->monthlyCashflow(),
        ]);
    }
}
