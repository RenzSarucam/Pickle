<?php

namespace App\Livewire;

use App\Services\StatisticsService;
use Livewire\Component;

class Statistics extends Component
{
    use Concerns\WithStatisticsFilters;

    public string $search = '';

    public function render()
    {
        return view('livewire.statistics', ['stats' => app(StatisticsService::class)->players($this->filter())->filter(fn ($r) => mb_stripos($r['player']->full_name, $this->search) !== false)])->layout('components.layouts.app', ['title' => 'Statistics']);
    }
}
