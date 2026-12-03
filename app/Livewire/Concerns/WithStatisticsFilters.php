<?php

namespace App\Livewire\Concerns;

use App\Data\StatisticsFilter;

trait WithStatisticsFilters
{
    public string $period = 'all_time';

    public string $from = '';

    public string $to = '';

    public function updatedPeriod(): void
    {
        if ($this->period === 'custom') {
            $this->from = $this->from ?: now('Asia/Manila')->subDays(6)->format('Y-m-d');
            $this->to = $this->to ?: now('Asia/Manila')->format('Y-m-d');
        }
    }

    protected function filter(): StatisticsFilter
    {
        return StatisticsFilter::fromInput(['period' => $this->period, 'from' => $this->from ?: null, 'to' => $this->to ?: null]);
    }
}
